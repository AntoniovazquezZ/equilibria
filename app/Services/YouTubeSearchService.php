<?php

namespace App\Services;

use App\Models\YoutubeChannel;
use App\Models\YoutubeVideo;
use Carbon\Carbon;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeSearchService
{
    private string $apiKey;
    private string $baseUrl = 'https://www.googleapis.com/youtube/v3';
    private const DAILY_QUOTA = 10000;
    private const QUOTA_WARNING_THRESHOLD = 500;
    private const SEARCH_COST = 100;
    private const VIDEOS_COST = 1;
    private const CHANNELS_COST = 1;
    private const VIDEO_TTL_HOURS = 24;
    private const CHANNEL_TTL_HOURS = 48;

    public function __construct()
    {
        $this->apiKey = config('services.youtube.api_key');
    }

    /**
     * Buscar videos por keywords con filtros avanzados.
     * Máximo 3 keywords para preservar cuota de API.
     */
    public function searchVideos(array $keywords, array $filters = [], int $maxResults = 50): Collection
    {
        $this->checkQuota(self::SEARCH_COST);

        $keywords = array_slice($keywords, 0, 3);
        $videoIds = [];

        foreach ($keywords as $keyword) {
            $ids = $this->searchByKeyword($keyword, $filters, $maxResults);
            $videoIds = array_merge($videoIds, $ids);
        }

        $videoIds = array_unique($videoIds);

        if (empty($videoIds)) {
            return collect();
        }

        $videos = $this->fetchVideoDetails($videoIds);
        $videos = $this->applyFilters($videos, $filters);

        $channelIds = $videos->pluck('channel_id')->unique()->values()->all();
        $channelData = $this->fetchChannelsData($channelIds);

        return $videos->map(function ($video) use ($channelData) {
            $channel = $channelData[$video['channel_id']] ?? null;
            $video['channel_subscribers'] = $channel['subscriber_count'] ?? null;
            $video['channel_average_views'] = $channel['average_views'] ?? 0;
            $video['channel_videos'] = $channel['recent_videos'] ?? [];

            $analyticsService = app(VideoAnalyticsService::class);
            $metrics = $analyticsService->calculateAllMetrics($video, [
                'average_views' => $video['channel_average_views'],
                'videos' => collect($video['channel_videos']),
            ]);

            $video['velocity'] = $metrics['velocity'];
            $video['outlier'] = $metrics['outlier'];
            $video['ranking'] = $metrics['ranking'];

            return $video;
        })->sortByDesc('outlier')->values();
    }

    /**
     * Obtener estadísticas detalladas de un video con datos de canal.
     */
    public function getVideoDetails(string $videoId): array
    {
        $cached = YoutubeVideo::where('youtube_video_id', $videoId)
            ->where('fetched_at', '>=', now()->subHours(self::VIDEO_TTL_HOURS))
            ->first();

        if ($cached) {
            $video = $cached->toArray();
        } else {
            $this->trackQuota(self::VIDEOS_COST);
            $response = Http::get("{$this->baseUrl}/videos", [
                'key' => $this->apiKey,
                'id' => $videoId,
                'part' => 'snippet,statistics,contentDetails',
            ]);

            $items = $response->json('items', []);
            if (empty($items)) {
                return [];
            }

            $video = $this->parseVideoItem($items[0]);
            $this->cacheVideo($video);
        }

        $channelData = $this->getChannelAnalytics($video['channel_id']);
        $analyticsService = app(VideoAnalyticsService::class);
        $metrics = $analyticsService->calculateAllMetrics($video, $channelData);

        $video['velocity'] = $metrics['velocity'];
        $video['outlier'] = $metrics['outlier'];
        $video['ranking'] = $metrics['ranking'];
        $video['channel_data'] = $channelData;

        return $video;
    }

    /**
     * Obtener analytics de un canal con los últimos 30 videos.
     */
    public function getChannelAnalytics(string $channelId): array
    {
        $cached = YoutubeChannel::where('youtube_channel_id', $channelId)
            ->where('fetched_at', '>=', now()->subHours(self::CHANNEL_TTL_HOURS))
            ->first();

        if ($cached) {
            $channelInfo = $cached->toArray();
        } else {
            $this->trackQuota(self::CHANNELS_COST);
            $response = Http::get("{$this->baseUrl}/channels", [
                'key' => $this->apiKey,
                'id' => $channelId,
                'part' => 'snippet,statistics',
            ]);

            $items = $response->json('items', []);
            if (empty($items)) {
                return [];
            }

            $item = $items[0];
            $stats = $item['statistics'] ?? [];
            $channelInfo = [
                'youtube_channel_id' => $channelId,
                'title' => $item['snippet']['title'] ?? '',
                'subscriber_count' => (int) ($stats['subscriberCount'] ?? 0),
                'video_count' => (int) ($stats['videoCount'] ?? 0),
                'total_view_count' => (int) ($stats['viewCount'] ?? 0),
                'thumbnail_url' => $item['snippet']['thumbnails']['default']['url'] ?? null,
                'country' => $item['snippet']['country'] ?? null,
            ];
        }

        $recentVideos = $this->getChannelVideos($channelId, 30);
        $averageViews = $recentVideos->avg('view_count') ?? 0;

        $channelInfo['average_views'] = (int) $averageViews;
        $channelInfo['recent_videos'] = $recentVideos->toArray();

        YoutubeChannel::updateOrCreate(
            ['youtube_channel_id' => $channelId],
            array_merge($channelInfo, ['fetched_at' => now()])
        );

        return $channelInfo;
    }

    /**
     * Obtener los últimos N videos de un canal.
     */
    public function getChannelVideos(string $channelId, int $limit = 30): Collection
    {
        $this->trackQuota(self::SEARCH_COST + ($limit * self::VIDEOS_COST));

        $searchResponse = Http::get("{$this->baseUrl}/search", [
            'key' => $this->apiKey,
            'channelId' => $channelId,
            'part' => 'id',
            'type' => 'video',
            'order' => 'date',
            'maxResults' => min($limit, 50),
        ]);

        $videoIds = collect($searchResponse->json('items', []))
            ->pluck('id.videoId')
            ->filter()
            ->values()
            ->all();

        if (empty($videoIds)) {
            return collect();
        }

        return $this->fetchVideoDetails($videoIds);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function searchByKeyword(string $keyword, array $filters, int $maxResults): array
    {
        $params = [
            'key' => $this->apiKey,
            'q' => $keyword,
            'part' => 'id',
            'type' => 'video',
            'maxResults' => min($maxResults, 50),
            'order' => $filters['order'] ?? 'viewCount',
        ];

        if (!empty($filters['language']) && $filters['language'] !== 'all') {
            $params['relevanceLanguage'] = $filters['language'];
        }

        if (!empty($filters['published_after'])) {
            $params['publishedAfter'] = Carbon::parse($filters['published_after'])->toRfc3339String();
        }

        if (!empty($filters['published_before'])) {
            $params['publishedBefore'] = Carbon::parse($filters['published_before'])->toRfc3339String();
        }

        if (!empty($filters['video_type']) && $filters['video_type'] === 'shorts') {
            $params['videoDuration'] = 'short';
        } elseif (!empty($filters['video_type']) && $filters['video_type'] === 'long') {
            $params['videoDuration'] = 'long';
        } elseif (!empty($filters['video_type']) && $filters['video_type'] === 'medium') {
            $params['videoDuration'] = 'medium';
        }

        $this->trackQuota(self::SEARCH_COST);

        $response = Http::get("{$this->baseUrl}/search", $params);

        if ($response->failed()) {
            $errorReason = $response->json('error.errors.0.reason') ?? '';
            if ($response->status() === 403 && $errorReason === 'quotaExceeded') {
                throw new \RuntimeException('Cuota de YouTube API agotada. Se resetea a medianoche hora del Pacífico.');
            }
            Log::error('YouTube search failed', ['keyword' => $keyword, 'status' => $response->status(), 'body' => $response->body()]);
            throw new \RuntimeException('Error al conectar con YouTube API: ' . ($response->json('error.message') ?? $response->status()));
        }

        return collect($response->json('items', []))
            ->pluck('id.videoId')
            ->filter()
            ->values()
            ->all();
    }

    private function fetchVideoDetails(array $videoIds): Collection
    {
        $result = collect();
        $toFetch = [];

        foreach ($videoIds as $id) {
            $cached = YoutubeVideo::where('youtube_video_id', $id)
                ->where('fetched_at', '>=', now()->subHours(self::VIDEO_TTL_HOURS))
                ->first();

            if ($cached) {
                $result->push($cached->toArray());
            } else {
                $toFetch[] = $id;
            }
        }

        foreach (array_chunk($toFetch, 50) as $chunk) {
            $this->trackQuota(count($chunk) * self::VIDEOS_COST);

            $response = Http::get("{$this->baseUrl}/videos", [
                'key' => $this->apiKey,
                'id' => implode(',', $chunk),
                'part' => 'snippet,statistics,contentDetails',
            ]);

            if ($response->failed()) {
                Log::error('YouTube videos.list failed', ['status' => $response->status()]);
                continue;
            }

            foreach ($response->json('items', []) as $item) {
                $video = $this->parseVideoItem($item);
                $this->cacheVideo($video);
                $result->push($video);
            }
        }

        return $result;
    }

    /**
     * Fetch channel stats in batch using only channels.list (1 unit per 50 channels).
     * Avoids calling search API per channel to preserve quota.
     * Uses total_view_count / video_count as average_views approximation.
     */
    private function fetchChannelsData(array $channelIds): array
    {
        $result = [];
        $toFetch = [];

        // Use cached data when available — no extra API calls
        foreach ($channelIds as $channelId) {
            $cached = YoutubeChannel::where('youtube_channel_id', $channelId)
                ->where('fetched_at', '>=', now()->subHours(self::CHANNEL_TTL_HOURS))
                ->first();

            if ($cached) {
                $data = $cached->toArray();
                $data['recent_videos'] = [];
                $result[$channelId] = $data;
            } else {
                $toFetch[] = $channelId;
            }
        }

        // Batch-fetch uncached channels: 1 unit per chunk of 50
        foreach (array_chunk($toFetch, 50) as $chunk) {
            $this->trackQuota(count($chunk) * self::CHANNELS_COST);

            $response = Http::get("{$this->baseUrl}/channels", [
                'key'  => $this->apiKey,
                'id'   => implode(',', $chunk),
                'part' => 'snippet,statistics',
            ]);

            if ($response->failed()) {
                continue;
            }

            foreach ($response->json('items', []) as $item) {
                $id    = $item['id'];
                $stats = $item['statistics'] ?? [];

                $totalViews = (int) ($stats['viewCount'] ?? 0);
                $videoCount = max(1, (int) ($stats['videoCount'] ?? 1));

                $channelInfo = [
                    'youtube_channel_id' => $id,
                    'title'              => $item['snippet']['title'] ?? '',
                    'subscriber_count'   => (int) ($stats['subscriberCount'] ?? 0),
                    'video_count'        => $videoCount,
                    'total_view_count'   => $totalViews,
                    'average_views'      => (int) ($totalViews / $videoCount),
                    'thumbnail_url'      => $item['snippet']['thumbnails']['default']['url'] ?? null,
                    'country'            => $item['snippet']['country'] ?? null,
                    'recent_videos'      => [],
                ];

                YoutubeChannel::updateOrCreate(
                    ['youtube_channel_id' => $id],
                    array_merge($channelInfo, ['fetched_at' => now()])
                );

                $result[$id] = $channelInfo;
            }
        }

        return $result;
    }

    private function parseVideoItem(array $item): array
    {
        $snippet = $item['snippet'] ?? [];
        $stats = $item['statistics'] ?? [];
        $content = $item['contentDetails'] ?? [];

        $duration = $this->parseDuration($content['duration'] ?? 'PT0S');
        $publishedAt = Carbon::parse($snippet['publishedAt'] ?? now());

        return [
            'youtube_video_id' => $item['id'],
            'title' => $snippet['title'] ?? '',
            'channel_id' => $snippet['channelId'] ?? '',
            'channel_title' => $snippet['channelTitle'] ?? '',
            'channel_subscribers' => null,
            'published_at' => $publishedAt->toDateTimeString(),
            'duration_seconds' => $duration,
            'view_count' => (int) ($stats['viewCount'] ?? 0),
            'like_count' => isset($stats['likeCount']) ? (int) $stats['likeCount'] : null,
            'comment_count' => isset($stats['commentCount']) ? (int) $stats['commentCount'] : null,
            'thumbnail_url' => $snippet['thumbnails']['medium']['url']
                ?? $snippet['thumbnails']['default']['url']
                ?? '',
            'language' => $snippet['defaultAudioLanguage'] ?? $snippet['defaultLanguage'] ?? null,
            'tags' => $snippet['tags'] ?? null,
            'fetched_at' => now()->toDateTimeString(),
        ];
    }

    private function cacheVideo(array $video): void
    {
        YoutubeVideo::updateOrCreate(
            ['youtube_video_id' => $video['youtube_video_id']],
            $video
        );
    }

    private function applyFilters(Collection $videos, array $filters): Collection
    {
        return $videos->filter(function ($video) use ($filters) {
            if (!empty($filters['min_views']) && $video['view_count'] < $filters['min_views']) {
                return false;
            }

            if (!empty($filters['max_views']) && $video['view_count'] > $filters['max_views']) {
                return false;
            }

            $subs = $video['channel_subscribers'] ?? null;
            if (!empty($filters['min_channel_size']) && $subs !== null && $subs < $filters['min_channel_size']) {
                return false;
            }

            if (!empty($filters['max_channel_size']) && $subs !== null && $subs > $filters['max_channel_size']) {
                return false;
            }

            $duration = $video['duration_seconds'] ?? 0;
            $type = $filters['video_type'] ?? 'all';

            if ($type === 'shorts' && $duration >= 180) {
                return false;
            }

            if ($type === 'normal' && $duration < 180) {
                return false;
            }

            if ($type === 'medium' && ($duration < 240 || $duration > 1200)) {
                return false;
            }

            if ($type === 'long' && $duration <= 1200) {
                return false;
            }

            return true;
        })->values();
    }

    private function parseDuration(string $iso8601): int
    {
        preg_match('/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/', $iso8601, $matches);
        $hours = (int) ($matches[1] ?? 0);
        $minutes = (int) ($matches[2] ?? 0);
        $seconds = (int) ($matches[3] ?? 0);
        return $hours * 3600 + $minutes * 60 + $seconds;
    }

    private function trackQuota(int $units): void
    {
        $key = 'youtube_api_quota_' . now()->format('Y-m-d');
        Cache::increment($key, $units);
    }

    private function checkQuota(int $requiredUnits): void
    {
        $key = 'youtube_api_quota_' . now()->format('Y-m-d');
        $used = Cache::get($key, 0);
        $remaining = self::DAILY_QUOTA - $used;

        if ($remaining < self::QUOTA_WARNING_THRESHOLD) {
            $resetTime = now()->timezone('America/Los_Angeles')->endOfDay()->setTimezone(config('app.timezone'));
            throw new \RuntimeException(
                "Cuota de YouTube API agotada. Se resetea a medianoche hora del Pacífico ({$resetTime->format('H:i')} hora local)."
            );
        }
    }

    public function getRemainingQuota(): int
    {
        $key = 'youtube_api_quota_' . now()->format('Y-m-d');
        $used = Cache::get($key, 0);
        return max(0, self::DAILY_QUOTA - $used);
    }
}
