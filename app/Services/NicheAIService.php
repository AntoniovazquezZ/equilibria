<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;

class NicheAIService
{
    /**
     * Generar keywords relevantes para un nicho usando IA.
     * Retorna un array de 8-12 keywords específicas para YouTube.
     */
    public function generateKeywords(string $userPrompt): array
    {
        try {
            $result = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Eres un experto en YouTube SEO y nichos rentables. El usuario te pedirá sugerencias de keywords para encontrar videos virales en YouTube sobre un tema específico. Genera entre 8-12 keywords en el idioma que el usuario especifique. Las keywords deben ser específicas, orientadas a búsqueda de YouTube, y enfocadas en encontrar contenido que pueda ser creado como canal faceless (sin mostrar cara). Responde SOLO con un JSON array de strings, sin markdown ni explicaciones adicionales. Ejemplo: ["keyword1", "keyword2"]',
                    ],
                    [
                        'role' => 'user',
                        'content' => $userPrompt,
                    ],
                ],
                'temperature' => 0.7,
                'max_tokens' => 300,
            ]);

            $content = $result->choices[0]->message->content ?? '[]';
            $content = trim($content);

            // Strip markdown code blocks if present
            $content = preg_replace('/^```(?:json)?\n?/', '', $content);
            $content = preg_replace('/\n?```$/', '', $content);

            $keywords = json_decode($content, true);

            if (!is_array($keywords)) {
                Log::warning('NicheAIService: Invalid JSON response', ['content' => $content]);
                return [];
            }

            return array_values(array_filter(array_map('strval', $keywords)));
        } catch (\Exception $e) {
            Log::error('NicheAIService generateKeywords failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Analizar patrones virales de los top videos y generar insights.
     */
    public function analyzeViralPatterns(Collection $topVideos): string
    {
        $videoList = $topVideos->take(10)->map(function ($video) {
            $outlier = $video['outlier'] ?? 0;
            $views = number_format($video['view_count'] ?? 0);
            $channel = $video['channel_title'] ?? 'Unknown';
            $subs = number_format($video['channel_subscribers'] ?? 0);
            $title = $video['title'] ?? '';
            return "- \"{$title}\" | Canal: {$channel} ({$subs} subs) | Vistas: {$views} | Outlier: {$outlier}x";
        })->implode("\n");

        try {
            $result = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Eres un experto en análisis de contenido viral de YouTube para canales faceless. Analiza los datos de videos virales que te proporcionen y explica en 3-5 párrafos concisos: 1) Qué temas/formatos comunes tienen, 2) Por qué crees que funcionaron (psicología de la audiencia), 3) Oportunidades concretas para crear contenido similar como canal faceless. Responde en español, de forma directa y accionable.',
                    ],
                    [
                        'role' => 'user',
                        'content' => "Analiza estos videos virales y dime por qué funcionaron:\n\n{$videoList}",
                    ],
                ],
                'temperature' => 0.6,
                'max_tokens' => 600,
            ]);

            return $result->choices[0]->message->content ?? 'No se pudo generar el análisis.';
        } catch (\Exception $e) {
            Log::error('NicheAIService analyzeViralPatterns failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
}
