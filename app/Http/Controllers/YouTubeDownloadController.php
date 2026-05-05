<?php

namespace App\Http\Controllers;

use App\Models\YouTubeDownload;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class YouTubeDownloadController extends Controller
{
    public function index(): Response
    {
        $downloads = YouTubeDownload::where('user_id', auth()->id())
            ->latest()
            ->paginate(10);

        return Inertia::render('YouTubeDownloads/Index', [
            'downloads' => $downloads,
            'downloadPath' => $this->getDownloadPath(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'url' => 'required|url',
        ]);

        $download = YouTubeDownload::create([
            'user_id' => auth()->id(),
            'url' => $request->url,
            'status' => 'pending',
        ]);

        // Process download asynchronously
        $this->processDownload($download);

        return redirect()->back()->with('success', 'Descarga iniciada');
    }

    public function destroy(YouTubeDownload $youtubeDownload): RedirectResponse
    {
        // Verify ownership
        if ($youtubeDownload->user_id !== auth()->id()) {
            abort(403);
        }

        // Delete file if exists
        if ($youtubeDownload->file_path && file_exists($youtubeDownload->file_path)) {
            unlink($youtubeDownload->file_path);
        }

        $youtubeDownload->delete();

        return redirect()->back()->with('success', 'Descarga eliminada');
    }

    private function getDownloadPath(): string
    {
        // Default download path - you can customize this
        $path = storage_path('app/youtube-downloads');

        if (!file_exists($path)) {
            mkdir($path, 0755, true);
        }

        return $path;
    }

    private function processDownload(YouTubeDownload $download): void
    {
        try {
            $download->update(['status' => 'downloading']);

            $outputPath = $this->getDownloadPath();
            $ytdlpPath = '/opt/homebrew/bin/yt-dlp';

            // Check if yt-dlp exists
            if (!file_exists($ytdlpPath)) {
                throw new \Exception('yt-dlp no está instalado en: ' . $ytdlpPath);
            }

            // Get video info first
            $infoResult = Process::timeout(60)->run([
                $ytdlpPath,
                '--dump-json',
                $download->url
            ]);

            if (!$infoResult->successful()) {
                $errorMsg = $infoResult->errorOutput() ?: 'No se pudo obtener información del video';
                throw new \Exception('Error al obtener info: ' . $errorMsg);
            }

            $info = json_decode($infoResult->output(), true);

            if (!$info || !isset($info['title'])) {
                throw new \Exception('Respuesta JSON inválida de yt-dlp');
            }

            // Clean title for filename
            $cleanTitle = preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $info['title']);
            $cleanTitle = substr($cleanTitle, 0, 200); // Limit filename length

            $download->update([
                'title' => $info['title'],
                'duration' => gmdate('H:i:s', $info['duration'] ?? 0),
            ]);

            // Download video with explicit filename
            $outputFile = $outputPath . '/' . $cleanTitle . '.mp4';

            $result = Process::timeout(600)->run([
                $ytdlpPath,
                '-f', 'bestvideo[ext=mp4]+bestaudio[ext=m4a]/best[ext=mp4]/best',
                '--merge-output-format', 'mp4',
                '--ffmpeg-location', '/opt/homebrew/bin/ffmpeg',
                '-o', $outputFile,
                $download->url
            ]);

            if (!$result->successful()) {
                $errorMsg = $result->errorOutput() ?: 'Error desconocido al descargar';
                throw new \Exception('Error en descarga: ' . $errorMsg);
            }

            // Verify file was created
            if (!file_exists($outputFile)) {
                // Maybe it has a different name, try to find it
                $files = glob($outputPath . '/*.mp4');
                if (!empty($files)) {
                    $outputFile = end($files); // Get the last file
                } else {
                    throw new \Exception('Archivo no encontrado después de la descarga');
                }
            }

            $download->update([
                'status' => 'completed',
                'file_path' => $outputFile,
                'file_size' => filesize($outputFile),
            ]);

        } catch (\Exception $e) {
            $download->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
