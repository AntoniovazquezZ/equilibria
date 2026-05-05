<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeService
{
    protected string $apiKey;
    protected string $baseUrl = 'https://www.googleapis.com/youtube/v3';

    public function __construct()
    {
        $this->apiKey = config('services.youtube.api_key');
    }

    /**
     * Parse search query and extract video type
     */
    public function parseSearchQuery(string $input): array
    {
        $lowerInput = strtolower($input);
        $keyword = null;
        $cleanedInput = $input;

        // Extract video type from query
        if (preg_match('/\b(shorts?)\b/i', $input)) {
            $keyword = 'short';
            $cleanedInput = preg_replace('/\b(shorts?)\b/i', '', $input);
        } elseif (preg_match('/\bmedium\b/i', $input)) {
            $keyword = 'medium';
            $cleanedInput = preg_replace('/\bmedium\b/i', '', $input);
        } elseif (preg_match('/\blong\b/i', $input)) {
            $keyword = 'long';
            $cleanedInput = preg_replace('/\blong\b/i', '', $input);
        }

        return [
            'query' => trim($cleanedInput),
            'type' => $keyword,
        ];
    }

    /**
     * Search for videos on YouTube
     */
    public function searchVideos(string $query, ?string $type = null, int $maxResults = 50): array
    {
        try {
            $params = [
                'part' => 'snippet',
                'maxResults' => $maxResults,
                'order' => 'viewCount',
                'publishedAfter' => now()->subDays(7)->startOfDay()->toIso8601String(),
                'publishedBefore' => now()->toIso8601String(),
                'q' => $query,
                'type' => 'video',
                'key' => $this->apiKey,
            ];

            // Add video duration filter if type is specified
            if ($type) {
                $params['videoDuration'] = $type;
            }

            $response = Http::get("{$this->baseUrl}/search", $params);

            if ($response->failed()) {
                Log::error('YouTube Search API failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return [];
            }

            $data = $response->json();
            $videoIds = collect($data['items'] ?? [])
                ->pluck('id.videoId')
                ->filter()
                ->toArray();

            return $videoIds;
        } catch (\Exception $e) {
            Log::error('YouTube search exception', [
                'message' => $e->getMessage(),
                'query' => $query,
            ]);
            return [];
        }
    }

    /**
     * Get detailed video data for multiple video IDs
     */
    public function getVideoDetails(array $videoIds): array
    {
        if (empty($videoIds)) {
            return [];
        }

        try {
            $response = Http::get("{$this->baseUrl}/videos", [
                'part' => 'snippet,statistics,contentDetails',
                'id' => implode(',', $videoIds),
                'key' => $this->apiKey,
            ]);

            if ($response->failed()) {
                Log::error('YouTube Videos API failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return [];
            }

            $data = $response->json();
            $videos = [];

            foreach ($data['items'] ?? [] as $item) {
                $stats = $item['statistics'] ?? [];
                $snippet = $item['snippet'] ?? [];

                $viewCount = (int) ($stats['viewCount'] ?? 0);
                $likeCount = (int) ($stats['likeCount'] ?? 0);
                $commentCount = (int) ($stats['commentCount'] ?? 0);

                $performance = $this->calculateEngagement($viewCount, $likeCount, $commentCount);

                $videos[] = [
                    'video_id' => $item['id'] ?? '',
                    'title' => $snippet['title'] ?? '',
                    'channel_title' => $snippet['channelTitle'] ?? '',
                    'thumbnail' => $snippet['thumbnails']['maxres']['url'] ?? $snippet['thumbnails']['high']['url'] ?? '',
                    'youtube_url' => "https://www.youtube.com/watch?v={$item['id']}",
                    'view_count' => $viewCount,
                    'like_count' => $likeCount,
                    'comment_count' => $commentCount,
                    'performance_score' => $performance['score'],
                    'performance_text' => $performance['text'],
                    'published_at' => $snippet['publishedAt'] ?? null,
                ];
            }

            return $videos;
        } catch (\Exception $e) {
            Log::error('YouTube video details exception', [
                'message' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Calculate engagement rate and performance
     */
    protected function calculateEngagement(int $viewCount, int $likeCount, int $commentCount): array
    {
        $performance = 0;

        if ($viewCount > 0) {
            // Calculate engagement rate (scaled by 1000 for percentage-like score)
            $engagementRate = (($likeCount + $commentCount) / $viewCount) * 1000;
            $performance = min(max($engagementRate, 0), 100);
        }

        $roundedPerformance = round($performance);

        return [
            'score' => $roundedPerformance,
            'text' => $this->classifyPerformance($roundedPerformance),
        ];
    }

    /**
     * Classify performance score into emoji + text
     */
    protected function classifyPerformance(int $score): string
    {
        return match(true) {
            $score >= 80 => '🚀 HOLY HELL',
            $score >= 60 => '🔥 INSANE',
            $score >= 40 => '💪 CRUSHING IT',
            $score >= 30 => '⭐ Stellar',
            $score >= 20 => '💪 Strong',
            $score >= 15 => '😊 Good',
            $score >= 10 => '🙂 Decent',
            $score >= 5 => '😐 Average',
            $score === 4 => '😞 Poor',
            $score === 3 => '😕 Not good',
            $score === 2 => '😐 Meh',
            $score === 1 => '😴 Sleeping',
            default => '💀 Dead',
        };
    }

    /**
     * Complete search workflow
     */
    public function performSearch(string $searchInput, int $maxResults = 50): array
    {
        // Parse query
        $parsed = $this->parseSearchQuery($searchInput);

        // Search for videos
        $videoIds = $this->searchVideos($parsed['query'], $parsed['type'], $maxResults);

        if (empty($videoIds)) {
            return [
                'search_term' => $parsed['query'],
                'video_type' => $parsed['type'],
                'videos' => [],
                'total' => 0,
            ];
        }

        // Get video details
        $videos = $this->getVideoDetails($videoIds);

        // Sort by performance score
        usort($videos, fn($a, $b) => $b['performance_score'] <=> $a['performance_score']);

        return [
            'search_term' => $parsed['query'],
            'video_type' => $parsed['type'],
            'videos' => $videos,
            'total' => count($videos),
        ];
    }
}
