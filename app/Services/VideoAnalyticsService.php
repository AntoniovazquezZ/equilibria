<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;

class VideoAnalyticsService
{
    /**
     * Calcular velocidad de crecimiento: vistas por hora desde publicación.
     */
    public function calculateVelocity(int $viewCount, Carbon $publishedAt): float
    {
        $hoursOld = max(1, $publishedAt->diffInHours(now()));
        return round($viewCount / $hoursOld, 2);
    }

    /**
     * Calcular outlier score: vistas del video vs promedio del canal.
     * Un valor alto (>10x) indica que el video superó enormemente el promedio.
     */
    public function calculateOutlierScore(int $videoViewCount, float $channelAverageViews): float
    {
        if ($channelAverageViews <= 0) {
            return 0.0;
        }

        return round($videoViewCount / $channelAverageViews, 1);
    }

    /**
     * Calcular posición del video dentro de los últimos videos del canal.
     */
    public function calculateRanking(int $videoViewCount, Collection $channelVideos): array
    {
        if ($channelVideos->isEmpty()) {
            return ['position' => 1, 'total' => 1];
        }

        $sorted = $channelVideos->sortByDesc('view_count')->values();
        $total = $sorted->count();

        $position = $sorted->search(function ($video) use ($videoViewCount) {
            return (int) ($video['view_count'] ?? 0) <= $videoViewCount;
        });

        if ($position === false) {
            $position = $total;
        } else {
            $position = $position + 1;
        }

        return [
            'position' => $position,
            'total' => $total,
        ];
    }

    /**
     * Calcular todas las métricas de un video de una sola vez.
     */
    public function calculateAllMetrics(array $videoData, array $channelData): array
    {
        $publishedAt = isset($videoData['published_at'])
            ? Carbon::parse($videoData['published_at'])
            : now();

        $viewCount = (int) ($videoData['view_count'] ?? 0);
        $averageViews = (float) ($channelData['average_views'] ?? 0);
        $channelVideos = $channelData['videos'] ?? collect();

        if (!$channelVideos instanceof Collection) {
            $channelVideos = collect($channelVideos);
        }

        return [
            'velocity' => $this->calculateVelocity($viewCount, $publishedAt),
            'outlier' => $this->calculateOutlierScore($viewCount, $averageViews),
            'ranking' => $this->calculateRanking($viewCount, $channelVideos),
        ];
    }
}
