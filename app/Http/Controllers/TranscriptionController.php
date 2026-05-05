<?php

namespace App\Http\Controllers;

use App\Models\Transcription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use OpenAI;

class TranscriptionController extends Controller
{
    /**
     * Display a listing of the transcriptions
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $transcriptions = Transcription::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($transcription) {
                return [
                    'id' => $transcription->id,
                    'original_filename' => $transcription->original_filename,
                    'audio_url' => $transcription->audio_url,
                    'transcription' => $transcription->transcription,
                    'segments' => $transcription->segments,
                    'language' => $transcription->language,
                    'duration' => $transcription->duration,
                    'status' => $transcription->status,
                    'error_message' => $transcription->error_message,
                    'created_at' => $transcription->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return Inertia::render('Transcriptions/Index', [
            'transcriptions' => $transcriptions,
        ]);
    }

    /**
     * Store a newly created transcription
     */
    public function store(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|mimes:mp3,mp4,mpeg,mpga,m4a,wav,webm|max:25600', // Max 25MB
        ]);

        $user = $request->user();
        $audioFile = $request->file('audio');

        // Store the audio file
        $path = $audioFile->store('transcriptions', 'public');

        // Create transcription record
        $transcription = Transcription::create([
            'user_id' => $user->id,
            'original_filename' => $audioFile->getClientOriginalName(),
            'audio_path' => $path,
            'status' => 'processing',
        ]);

        try {
            // Initialize OpenAI client
            $client = OpenAI::client(config('services.openai.key'));

            // Transcribe the audio with timestamps
            $response = $client->audio()->transcribe([
                'model' => 'whisper-1',
                'file' => fopen(storage_path('app/public/' . $path), 'r'),
                'response_format' => 'verbose_json',
                'timestamp_granularities' => ['segment'],
            ]);

            // Extract segments with timestamps
            $segments = [];
            if (isset($response->segments)) {
                foreach ($response->segments as $segment) {
                    $segments[] = [
                        'id' => $segment->id,
                        'start' => $segment->start,
                        'end' => $segment->end,
                        'text' => $segment->text,
                    ];
                }
            }

            // Update transcription with results
            $transcription->update([
                'transcription' => $response->text,
                'segments' => $segments,
                'language' => $response->language ?? null,
                'duration' => $response->duration ?? null,
                'status' => 'completed',
            ]);

            return redirect()->back()->with('success', 'Audio transcrito exitosamente');
        } catch (\Exception $e) {
            // Update transcription with error
            $transcription->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            return redirect()->back()->withErrors(['error' => 'Error al transcribir el audio: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified transcription
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $transcription = Transcription::where('user_id', $user->id)->findOrFail($id);

        // Delete the audio file
        if (Storage::disk('public')->exists($transcription->audio_path)) {
            Storage::disk('public')->delete($transcription->audio_path);
        }

        $transcription->delete();

        return redirect()->back()->with('success', 'Transcripción eliminada exitosamente');
    }
}
