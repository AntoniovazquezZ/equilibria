# Compositor de Video con FFmpeg - Guía de Implementación

## 📋 Resumen del Sistema

Sistema completo para crear videos a partir de plantillas JSON usando FFmpeg. Permite combinar audio, imágenes, videos, textos y subtítulos con transiciones y efectos.

## 🏗️ Arquitectura Completada

### Base de Datos ✅
- Migración: `2025_11_05_042955_create_video_compositions_table.php`
- Modelo: `VideoComposition.php`
- Campos: template (JSON), assets (JSON), status, progress, logs, output_path

### Estructura de Archivos

```
app/
├── Models/VideoComposition.php ✅ CREADO
├── Http/Controllers/VideoComposerController.php ⏳ PENDIENTE
├── Jobs/ProcessVideoComposition.php ⏳ PENDIENTE
└── Services/FFmpegBuilder.php ⏳ NUEVO (crear)

resources/js/Pages/
└── VideoComposer/
    └── Index.vue ⏳ PENDIENTE

storage/app/public/
├── videos/ (outputs)
├── video-assets/ (uploads)
└── video-temp/ (temporal)
```

## 📝 Ejemplo de JSON Template (Caso Simple)

```json
{
  "title": "Mi Video de Prueba",
  "canvas": {
    "width": 1080,
    "height": 1920,
    "fps": 30,
    "background": "#000000",
    "duration": 15
  },
  "audio": {
    "voiceover": "asset://voiceover.mp3",
    "music": "asset://music.mp3",
    "music_gain_db": -15,
    "ducking": true
  },
  "tracks": [
    {
      "type": "image",
      "src": "asset://background.jpg",
      "in": 0,
      "out": 15,
      "position": "center",
      "scale": "cover"
    }
  ],
  "subtitles": {
    "srt": "asset://subtitles.srt",
    "burn_in": true,
    "style": {
      "font": "Arial",
      "size": 48,
      "color": "#FFFFFF",
      "outline": 2,
      "shadow": true
    }
  },
  "export": {
    "codec": "h264",
    "crf": 23,
    "preset": "medium"
  }
}
```

## 🔧 Controlador Simplificado

Crea `app/Http/Controllers/VideoComposerController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\VideoComposition;
use App\Jobs\ProcessVideoComposition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class VideoComposerController extends Controller
{
    public function index(Request $request)
    {
        $compositions = VideoComposition::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return Inertia::render('VideoComposer/Index', [
            'compositions' => $compositions,
            'exampleTemplate' => $this->getExampleTemplate(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'template' => 'required|json',
            'assets.*' => 'file|mimes:jpg,png,mp4,mp3,wav,srt,ttf|max:102400', // 100MB
        ]);

        $user = $request->user();
        $template = json_decode($request->template, true);

        // Upload assets
        $uploadedAssets = [];
        if ($request->hasFile('assets')) {
            foreach ($request->file('assets') as $key => $file) {
                $path = $file->store('video-assets', 'public');
                $uploadedAssets[$key] = $path;
            }
        }

        // Create composition
        $composition = VideoComposition::create([
            'user_id' => $user->id,
            'title' => $request->title,
            'template' => $template,
            'assets' => $uploadedAssets,
            'status' => 'pending',
        ]);

        // Dispatch job
        ProcessVideoComposition::dispatch($composition);

        return response()->json([
            'success' => true,
            'composition_id' => $composition->id,
        ]);
    }

    public function show(Request $request, $id)
    {
        $composition = VideoComposition::where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json($composition);
    }

    public function download($id)
    {
        $composition = VideoComposition::findOrFail($id);

        if ($composition->status !== 'completed' || !$composition->output_path) {
            return response()->json(['error' => 'Video not ready'], 404);
        }

        return Storage::disk('public')->download($composition->output_path);
    }

    private function getExampleTemplate()
    {
        return [
            'title' => 'Ejemplo Simple',
            'canvas' => [
                'width' => 1080,
                'height' => 1920,
                'fps' => 30,
                'background' => '#000000',
                'duration' => 10,
            ],
            'audio' => [
                'voiceover' => 'asset://voiceover.mp3',
                'music' => null,
                'ducking' => false,
            ],
            'tracks' => [
                [
                    'type' => 'image',
                    'src' => 'asset://background.jpg',
                    'in' => 0,
                    'out' => 10,
                    'position' => 'center',
                    'scale' => 'cover',
                ],
            ],
        ];
    }
}
```

## ⚙️ Job de Procesamiento

Crea `app/Jobs/ProcessVideoComposition.php`:

```php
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

            $this->composition->update([
                'status' => 'completed',
                'progress' => 100,
                'logs' => $logs,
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

        // CASO SIMPLE: Audio + Imagen estática → Video
        $voiceoverPath = $this->resolveAssetPath($template['audio']['voiceover'] ?? null, $assets);
        $imagePath = $this->resolveAssetPath($template['tracks'][0]['src'] ?? null, $assets);

        if (!$voiceoverPath || !$imagePath) {
            throw new \Exception('Missing required assets (voiceover or image)');
        }

        $canvas = $template['canvas'];
        $duration = $canvas['duration'] ?? 10;

        // Build command
        $cmd = 'ffmpeg -y ';
        $cmd .= "-loop 1 -t {$duration} -i " . escapeshellarg($imagePath) . ' ';
        $cmd .= "-i " . escapeshellarg($voiceoverPath) . ' ';
        $cmd .= "-c:v libx264 ";
        $cmd .= "-preset " . ($template['export']['preset'] ?? 'medium') . ' ';
        $cmd .= "-crf " . ($template['export']['crf'] ?? 23) . ' ';
        $cmd .= "-pix_fmt yuv420p ";
        $cmd .= "-vf scale={$canvas['width']}:{$canvas['height']}:force_original_aspect_ratio=increase,crop={$canvas['width']}:{$canvas['height']} ";
        $cmd .= "-c:a aac -b:a 192k -shortest ";
        $cmd .= "-movflags +faststart ";
        $cmd .= escapeshellarg($outputPath);

        return $cmd;
    }

    private function resolveAssetPath(?string $assetReference, array $assets): ?string
    {
        if (!$assetReference) return null;

        // Format: "asset://filename.ext"
        if (strpos($assetReference, 'asset://') === 0) {
            $filename = substr($assetReference, 8);

            // Find in uploaded assets
            foreach ($assets as $key => $path) {
                if (str_contains($path, $filename) || $key === $filename) {
                    return storage_path('app/public/' . $path);
                }
            }
        }

        return null;
    }
}
```

## 🛣️ Rutas

Agrega en `routes/web.php`:

```php
// Video Composer
Route::get('/video-composer', [VideoComposerController::class, 'index'])->name('video.composer.index');
Route::post('/api/videos', [VideoComposerController::class, 'store'])->name('video.composer.store');
Route::get('/api/videos/{id}', [VideoComposerController::class, 'show'])->name('video.composer.show');
Route::get('/api/videos/{id}/download', [VideoComposerController::class, 'download'])->name('video.composer.download');
```

No olvides agregar en imports:
```php
use App\Http\Controllers\VideoComposerController;
```

## 🎨 Frontend Vue (Versión Simplificada)

Crea `resources/js/Pages/VideoComposer/Index.vue` - Ver archivo separado por extensión.

## 📦 Configuración Requerida

### 1. Instalar FFmpeg

```bash
# Ubuntu/Debian
sudo apt-get update
sudo apt-get install ffmpeg

# macOS
brew install ffmpeg

# Verificar instalación
ffmpeg -version
```

### 2. Configurar Queue (opcional pero recomendado)

En `.env`:
```env
QUEUE_CONNECTION=database
```

Luego:
```bash
php artisan queue:table
php artisan migrate
php artisan queue:work
```

### 3. Crear directorios

```bash
mkdir -p storage/app/public/videos
mkdir -p storage/app/public/video-assets
mkdir -p storage/app/public/video-temp
```

## 🧪 Prueba Rápida

1. Sube una imagen JPG y un audio MP3
2. Usa el template de ejemplo
3. Click en "Procesar Video"
4. Espera el procesamiento (polling automático cada 3 segundos)
5. Descarga el MP4 resultante

## 🚀 Extensiones Futuras

### Para Timeline Complejo
- Agregar servicio `FFmpegBuilder` para construir filter_complex dinámicamente
- Implementar transiciones con xfade
- Ken Burns effect con zoompan
- Overlays de texto con drawtext

### Para Subtítulos
- Burn-in con subtitles filter
- Soft subtitles con -c:s mov_text

### Para Música + Ducking
- sidechaincompress filter
- amix para mezclar múltiples audios

### Storage en S3
- Cambiar `Storage::disk('public')` a `Storage::disk('s3')`
- Configurar AWS credentials en `.env`

## ⚠️ Consideraciones de Producción

1. **Timeouts**: Los videos largos necesitan timeout mayor
2. **Recursos**: FFmpeg consume mucha CPU/RAM
3. **Limitar tamaño**: Max 100MB por archivo recomendado
4. **Cleanup**: Crear job para limpiar videos antiguos
5. **Supervisor**: Usar supervisor para mantener queue:work corriendo

## 📚 Documentación FFmpeg

- Filters: https://ffmpeg.org/ffmpeg-filters.html
- Encoding: https://trac.ffmpeg.org/wiki/Encode/H.264
- Complex Filters: https://trac.ffmpeg.org/wiki/FilteringGuide

---

**Estado actual**: Base funcional creada ✅
**Próximo paso**: Implementar frontend y probar caso simple
