<?php

namespace App\Http\Controllers;

use App\Models\VideoImport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Process;

class VideoImportController extends Controller
{
    public function index(): Response
    {
        $videos = VideoImport::where('user_id', auth()->id())
            ->latest()
            ->paginate(20);

        // Get unique performance values for filter
        $performanceOptions = VideoImport::where('user_id', auth()->id())
            ->whereNotNull('performance')
            ->distinct()
            ->pluck('performance')
            ->sort()
            ->values();

        return Inertia::render('VideoImports/Index', [
            'videos' => $videos,
            'downloadPath' => storage_path('app/youtube-downloads'),
            'performanceOptions' => $performanceOptions,
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240', // 10MB max
        ]);

        try {
            $file = $request->file('file');
            $csvData = array_map('str_getcsv', file($file->getRealPath()));

            // Remove BOM if present
            $csvData[0][0] = preg_replace('/^\x{FEFF}/u', '', $csvData[0][0]);

            $headers = array_map('trim', $csvData[0]);
            $imported = 0;

            // Process each row (skip header)
            for ($i = 1; $i < count($csvData); $i++) {
                $row = $csvData[$i];

                if (count($row) < count($headers)) {
                    continue; // Skip incomplete rows
                }

                $data = array_combine($headers, $row);

                VideoImport::create([
                    'user_id' => auth()->id(),
                    'title' => $data['Title'] ?? '',
                    'channel' => $data['Channel'] ?? null,
                    'type' => $data['Type'] ?? null,
                    'views' => is_numeric($data['Views'] ?? '') ? (int)$data['Views'] : null,
                    'likes' => is_numeric($data['Likes'] ?? '') ? (int)$data['Likes'] : null,
                    'comments' => is_numeric($data['Comments'] ?? '') ? (int)$data['Comments'] : null,
                    'performance' => $data['Performance'] ?? null,
                    'thumbnail_url' => $data['ThumbnailURL'] ?? null,
                    'url' => $data['URL'] ?? '',
                    'search_term' => $data['Search Term'] ?? null,
                    'download_status' => 'pending',
                ]);

                $imported++;
            }

            return redirect()->back()->with('success', "Se importaron {$imported} videos correctamente");

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Error al importar: ' . $e->getMessage()]);
        }
    }

    public function download(VideoImport $videoImport): RedirectResponse
    {
        // Verify ownership
        if ($videoImport->user_id !== auth()->id()) {
            abort(403);
        }

        // Check if already downloaded
        if ($videoImport->download_status === 'completed' && file_exists($videoImport->file_path)) {
            return redirect()->back()->with('info', 'Este video ya fue descargado');
        }

        // Start download
        $this->processDownload($videoImport);

        return redirect()->back()->with('success', 'Descarga iniciada');
    }

    public function destroy(VideoImport $videoImport): RedirectResponse
    {
        // Verify ownership
        if ($videoImport->user_id !== auth()->id()) {
            abort(403);
        }

        // Delete file if exists
        if ($videoImport->file_path && file_exists($videoImport->file_path)) {
            unlink($videoImport->file_path);
        }

        $videoImport->delete();

        return redirect()->back()->with('success', 'Video eliminado');
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer',
        ]);

        $videos = VideoImport::whereIn('id', $request->ids)
            ->where('user_id', auth()->id())
            ->get();

        $deletedCount = 0;

        foreach ($videos as $video) {
            // Delete file if exists
            if ($video->file_path && file_exists($video->file_path)) {
                unlink($video->file_path);
            }

            $video->delete();
            $deletedCount++;
        }

        return redirect()->back()->with('success', "Se eliminaron {$deletedCount} video(s)");
    }

    private function processDownload(VideoImport $video): void
    {
        try {
            $video->update(['download_status' => 'downloading']);

            $outputPath = storage_path('app/youtube-downloads');
            if (!file_exists($outputPath)) {
                mkdir($outputPath, 0755, true);
            }

            $ytdlpPath = '/opt/homebrew/bin/yt-dlp';

            if (!file_exists($ytdlpPath)) {
                throw new \Exception('yt-dlp no está instalado');
            }

            // Clean title for filename
            $cleanTitle = preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $video->title);
            $cleanTitle = substr($cleanTitle, 0, 200);
            $outputFile = $outputPath . '/' . $cleanTitle . '.mp4';

            // Download video
            $result = Process::timeout(600)->run([
                $ytdlpPath,
                '-f', 'bestvideo[ext=mp4]+bestaudio[ext=m4a]/best[ext=mp4]/best',
                '--merge-output-format', 'mp4',
                '--ffmpeg-location', '/opt/homebrew/bin/ffmpeg',
                '-o', $outputFile,
                $video->url
            ]);

            if (!$result->successful()) {
                throw new \Exception($result->errorOutput() ?: 'Error al descargar');
            }

            // Verify file exists
            if (!file_exists($outputFile)) {
                $files = glob($outputPath . '/*.mp4');
                if (!empty($files)) {
                    $outputFile = end($files);
                } else {
                    throw new \Exception('Archivo no encontrado');
                }
            }

            $video->update([
                'download_status' => 'completed',
                'file_path' => $outputFile,
                'file_size' => filesize($outputFile),
            ]);

        } catch (\Exception $e) {
            $video->update([
                'download_status' => 'failed',
            ]);
        }
    }
}
