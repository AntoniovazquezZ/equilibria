<?php

namespace App\Http\Controllers;

use App\Models\TtsGeneration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class TtsController extends Controller
{
    /**
     * Display TTS page
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $generations = TtsGeneration::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($gen) {
                return [
                    'id' => $gen->id,
                    'text' => $gen->text,
                    'voice' => $gen->voice,
                    'format' => $gen->format,
                    'audio_path' => $gen->audio_path,
                    'srt_path' => $gen->srt_path,
                    'created_at' => $gen->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return Inertia::render('Tts/Index', [
            'generations' => $generations,
        ]);
    }

    /**
     * Generate TTS audio and SRT subtitles
     */
    public function generate(Request $request)
    {
        $request->validate([
            'text' => 'required|string|max:4096',
            'voice' => 'required|string|in:alloy,echo,fable,onyx,nova,shimmer',
            'format' => 'required|string|in:mp3,opus,aac,flac,wav,pcm',
            'speed' => 'required|numeric|min:0.25|max:4.0',
            'model' => 'required|string|in:tts-1,tts-1-hd',
        ]);

        $user = $request->user();
        $apiKey = config('services.openai.key');

        if (!$apiKey) {
            return response()->json(['error' => 'OpenAI API key not configured'], 500);
        }

        try {
            // Step 1: Generate TTS audio
            $ttsResponse = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type' => 'application/json',
            ])->post('https://api.openai.com/v1/audio/speech', [
                'model' => $request->model,
                'input' => $request->text,
                'voice' => $request->voice,
                'response_format' => $request->format,
                'speed' => $request->speed,
            ]);

            if (!$ttsResponse->successful()) {
                return response()->json([
                    'error' => 'Failed to generate audio',
                    'details' => $ttsResponse->body()
                ], 500);
            }

            // Save audio file
            $audioFileName = 'tts_' . time() . '_' . uniqid() . '.' . $request->format;
            $audioPath = 'tts/' . $audioFileName;
            Storage::disk('public')->put($audioPath, $ttsResponse->body());

            // Step 2: Convert audio to SRT using Whisper
            $fullAudioPath = Storage::disk('public')->path($audioPath);

            $transcriptionResponse = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
            ])->attach(
                'file',
                file_get_contents($fullAudioPath),
                $audioFileName
            )->post('https://api.openai.com/v1/audio/transcriptions', [
                'model' => 'whisper-1',
                'response_format' => 'srt',
            ]);

            $srtPath = null;
            if ($transcriptionResponse->successful()) {
                // Save SRT file
                $srtFileName = 'tts_' . time() . '_' . uniqid() . '.srt';
                $srtPath = 'tts/' . $srtFileName;
                Storage::disk('public')->put($srtPath, $transcriptionResponse->body());
            }

            // Save to database
            $generation = TtsGeneration::create([
                'user_id' => $user->id,
                'text' => $request->text,
                'voice' => $request->voice,
                'format' => $request->format,
                'speed' => $request->speed,
                'model' => $request->model,
                'audio_path' => $audioPath,
                'srt_path' => $srtPath,
            ]);

            return response()->json([
                'success' => true,
                'generation' => [
                    'id' => $generation->id,
                    'audio_url' => Storage::disk('public')->url($audioPath),
                    'srt_url' => $srtPath ? Storage::disk('public')->url($srtPath) : null,
                    'srt_content' => $srtPath ? Storage::disk('public')->get($srtPath) : null,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'An error occurred during generation',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate script text using ChatGPT
     */
    public function generateScript(Request $request)
    {
        $request->validate([
            'topic' => 'required|string|max:500',
        ]);

        $apiKey = config('services.openai.key');

        if (!$apiKey) {
            return response()->json(['error' => 'OpenAI API key not configured'], 500);
        }

        try {
            // $response = Http::withHeaders([
            //     'Authorization' => "Bearer {$apiKey}",
            //     'Content-Type' => 'application/json',
            // ])->post('https://api.openai.com/v1/chat/completions', [
            //     'model' => 'gpt-4o-mini',
            //     'messages' => [
            //         [
            //             'role' => 'system',
            //             'content' => 'Eres un guionista experto en crear scripts para audio. Tu especialidad es escribir textos claros, concisos y atractivos optimizados para ser leídos en voz alta. Escribes en un tono profesional pero accesible, con buena dicción y ritmo narrativo.'
            //         ],
            //         [
            //             'role' => 'user',
            //             'content' => "Crea un guión de audio sobre el tema: \"{$request->topic}\"\n\nRequisitos:\n- Duración al leerlo: entre 1:10 y 1:30 minutos (aproximadamente 200-250 palabras)\n- Escribe en español de forma natural y conversacional\n- Usa un tono profesional pero accesible\n- Estructura: introducción breve, desarrollo con 2-3 puntos clave, cierre memorable\n- Optimizado para ser leído en voz alta (evita frases muy largas o complejas)\n- Sin formato markdown, solo texto plano\n- Directo al grano, sin saludos ni despedidas formales"
            //         ]
            //     ],
            //     'temperature' => 0.7,
            //     'max_tokens' => 500,
            // ]);

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type' => 'application/json',
            ])->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Eres un guionista profesional especializado en contenido para videos cortos de redes sociales (TikTok, YouTube Shorts y Reels). Tu estilo es directo, dinámico y emocional. Dominas técnicas de storytelling, retención de audiencia y guiones con gancho. Escribes pensando en la voz, en el ritmo, y en cómo mantener la atención del espectador durante todo el video. Tu meta es crear scripts virales, claros, memorables y fáciles de narrar.'
                    ],
                    [
                        'role' => 'user',
                        'content' => "Crea un guión de audio sobre el tema: \"{$request->topic}\". 
                        
            Requisitos:
            - Duración: entre 100 y 120 segundos (máx. 300-350 palabras).
            - Escribe en español, con un tono natural, entretenido y emocional.
            - Empieza con un gancho muy fuerte en la primera línea (algo que genere curiosidad, sorpresa o identificación inmediata).
            - Estructura el guión en tres partes: 
            1) GANCHO (impactante, máximo 2 frases),
            2) DESARROLLO (2 a 3 ideas o ejemplos que mantengan el interés),
            3) CIERRE (una frase final poderosa que deje pensando o motive a compartir).
            - Optimizado para voz en off en video (frases cortas, ritmo ágil, lenguaje oral).
            - Evita saludos, introducciones largas o despedidas.
            - Sin formato Markdown, solo texto plano.
            - Si el tema es informativo, incluye un dato o ejemplo sorprendente.
            - Si el tema es emocional, busca empatía y reflexión rápida."
                    ]
                ],
                'temperature' => 0.85,
                'max_tokens' => 600,
            ]);
    

            if (!$response->successful()) {
                return response()->json([
                    'error' => 'Failed to generate script',
                    'details' => $response->body()
                ], 500);
            }

            $data = $response->json();
            $generatedText = $data['choices'][0]['message']['content'] ?? '';

            return response()->json([
                'success' => true,
                'text' => trim($generatedText),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'An error occurred during script generation',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a TTS generation
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $generation = TtsGeneration::where('user_id', $user->id)->findOrFail($id);

        // Delete files
        if (Storage::disk('public')->exists($generation->audio_path)) {
            Storage::disk('public')->delete($generation->audio_path);
        }
        if ($generation->srt_path && Storage::disk('public')->exists($generation->srt_path)) {
            Storage::disk('public')->delete($generation->srt_path);
        }

        $generation->delete();

        return redirect()->back();
    }
}
