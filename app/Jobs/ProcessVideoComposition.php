<?php

namespace App\Jobs;

use App\Models\VideoComposition;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ProcessVideoComposition implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour
    public $tries = 1;

    public function __construct(public VideoComposition $composition)
    {
    }

    public function handle()
    {
        try {
            $this->composition->update(['status' => 'processing', 'progress' => 0]);

            // Build FFmpeg command
            $command = $this->buildFFmpegCommand();

            Log::info("FFmpeg command: " . $command);

            // Execute FFmpeg
            $process = proc_open(
                $command,
                [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => ['pipe', 'w'],
                ],
                $pipes
            );

            if (!is_resource($process)) {
                throw new \Exception('Failed to start FFmpeg process');
            }

            fclose($pipes[0]);

            $logs = '';
            while (!feof($pipes[2])) {
                $line = fgets($pipes[2]);
                $logs .= $line;

                // Parse progress (simplified)
                if (preg_match('/time=(\d+):(\d+):(\d+)/', $line, $matches)) {
                    $seconds = ($matches[1] * 3600) + ($matches[2] * 60) + $matches[3];
                    $duration = $this->composition->template['canvas']['duration'] ?? 10;
                    $progress = min(99, ($seconds / $duration) * 100);
                    $this->composition->update(['progress' => (int)$progress]);
                }
            }

            fclose($pipes[1]);
            fclose($pipes[2]);

            $exitCode = proc_close($process);

            if ($exitCode !== 0) {
                throw new \Exception("FFmpeg failed with exit code {$exitCode}");
            }

            // Get video duration
            $outputPath = storage_path('app/public/' . $this->composition->output_path);
            $durationSeconds = $this->getVideoDuration($outputPath);

            $this->composition->update([
                'status' => 'completed',
                'progress' => 100,
                'logs' => $logs,
                'duration_seconds' => $durationSeconds,
            ]);

        } catch (\Exception $e) {
            Log::error("Video composition failed: " . $e->getMessage());

            $this->composition->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }

    private function buildFFmpegCommand(): string
    {
        $template = $this->composition->template;
        $assets = $this->composition->assets;

        // Output path
        $outputFilename = 'video_' . $this->composition->id . '_' . time() . '.mp4';
        $outputPath = storage_path('app/public/videos/' . $outputFilename);

        $this->composition->update(['output_path' => 'videos/' . $outputFilename]);

        // Ensure output directory exists
        @mkdir(dirname($outputPath), 0755, true);

        // Get asset paths
        $audioPath = $this->resolveAssetPath('audio', $assets);
        $imagePath = $this->resolveAssetPath('image', $assets);
        $srtPath = $this->resolveAssetPath('srt', $assets);

        if (!$audioPath || !$imagePath) {
            throw new \Exception('Missing required assets (audio or image)');
        }

        $canvas = $template['canvas'];
        $width = $canvas['width'] ?? 1080;
        $height = $canvas['height'] ?? 1920;
        $fps = $canvas['fps'] ?? 30;

        // Build command
        $cmd = 'ffmpeg -y ';
        $cmd .= "-loop 1 -framerate {$fps} -i " . escapeshellarg($imagePath) . ' ';
        $cmd .= "-i " . escapeshellarg($audioPath) . ' ';

        // Video filters
        $vf = "scale={$width}:{$height}:force_original_aspect_ratio=increase,crop={$width}:{$height}";

        // Add subtitles if provided
        if ($srtPath && isset($template['subtitles'])) {
            $subtitles = $template['subtitles'];
            $font = $subtitles['font'] ?? 'Arial';
            $fontSize = $subtitles['fontSize'] ?? 48;
            $color = $subtitles['color'] ?? 'white';

            // Escape the SRT path for subtitles filter
            $escapedSrtPath = str_replace([':', '\\'], ['\\:', '\\\\'], $srtPath);
            $vf .= ",subtitles=" . escapeshellarg($escapedSrtPath) . ":force_style='FontName={$font},FontSize={$fontSize},PrimaryColour={$color}'";
        }

        $cmd .= "-vf \"{$vf}\" ";
        $cmd .= "-c:v libx264 ";
        $cmd .= "-preset " . ($template['export']['preset'] ?? 'medium') . ' ';
        $cmd .= "-crf " . ($template['export']['crf'] ?? 23) . ' ';
        $cmd .= "-pix_fmt yuv420p ";
        $cmd .= "-c:a aac -b:a 192k -shortest ";
        $cmd .= "-movflags +faststart ";
        $cmd .= escapeshellarg($outputPath);

        return $cmd;
    }

    private function resolveAssetPath(string $key, array $assets): ?string
    {
        if (!isset($assets[$key])) {
            return null;
        }

        return storage_path('app/public/' . $assets[$key]);
    }

    private function getVideoDuration(string $videoPath): ?int
    {
        try {
            $cmd = "ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 " . escapeshellarg($videoPath);
            $output = shell_exec($cmd);
            return $output ? (int)round(floatval($output)) : null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
