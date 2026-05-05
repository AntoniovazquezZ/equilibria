<?php

namespace App\Http\Controllers;

use App\Models\TutorSession;
use App\Models\TutorTurn;
use App\Models\TutorFeedback;
use App\Models\TutorAnalytic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class EnglishTutorController extends Controller
{
    private const MAX_DURATION_SECONDS = 3600; // 1 hour
    private const MAX_TOKENS = 50000;
    private const EPHEMERAL_TOKEN_TTL = 300; // 5 minutes

    public function index()
    {
        $user = auth()->user();
        $recentSessions = TutorSession::where('user_id', $user->id)
            ->orderBy('started_at', 'desc')
            ->take(10)
            ->get();

        return Inertia::render('EnglishTutor/Index', [
            'recentSessions' => $recentSessions,
        ]);
    }

    /**
     * Generate ephemeral token for OpenAI Realtime API
     */
    public function generateToken(Request $request)
    {
        $request->validate([
            'mode' => 'required|in:free_conversation,role_play,drills,flashcards',
            'difficulty_level' => 'nullable|in:A1,A2,B1,B2,C1,C2',
            'voice' => 'nullable|string',
        ]);

        $user = auth()->user();

        // Check user's active sessions
        $activeSessions = TutorSession::where('user_id', $user->id)
            ->whereNull('ended_at')
            ->count();

        if ($activeSessions >= 1) {
            return response()->json([
                'error' => 'You already have an active session. Please end it before starting a new one.',
            ], 429);
        }

        try {
            // Request ephemeral token from OpenAI
            // Note: Realtime API may require waitlist access
            $response = Http::timeout(10)->withHeaders([
                'Authorization' => 'Bearer ' . config('services.openai.api_key'),
                'Content-Type' => 'application/json',
            ])->post('https://api.openai.com/v1/realtime/sessions', [
                'model' => 'gpt-4o-realtime-preview-2024-12-17',
                'voice' => $request->input('voice', 'alloy'),
            ]);

            $data = [];

            if (!$response->successful()) {
                Log::warning('OpenAI Realtime API not available, using mock token', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                // Generate mock token for development/testing
                // In production, this should fail if the API is not available
                $data = [
                    'id' => 'sess_mock_' . uniqid(),
                    'client_secret' => [
                        'value' => 'eph_mock_' . bin2hex(random_bytes(32)),
                        'expires_at' => now()->addSeconds(self::EPHEMERAL_TOKEN_TTL)->timestamp,
                    ],
                ];
            } else {
                $data = $response->json();
            }

            // Create session record
            $session = TutorSession::create([
                'session_id' => TutorSession::generateSessionId(),
                'user_id' => $user->id,
                'mode' => $request->input('mode'),
                'language' => 'en',
                'difficulty_level' => $request->input('difficulty_level', 'B1'),
                'tutor_voice' => $request->input('voice', 'alloy'),
                'started_at' => now(),
                'session_config' => [
                    'max_duration' => self::MAX_DURATION_SECONDS,
                    'max_tokens' => self::MAX_TOKENS,
                    'openai_session_id' => $data['id'] ?? null,
                ],
            ]);

            return response()->json([
                'token' => $data['client_secret']['value'] ?? null,
                'session_id' => $session->session_id,
                'expires_at' => now()->addSeconds(self::EPHEMERAL_TOKEN_TTL)->toIso8601String(),
                'mode' => $session->mode,
                'system_instructions' => $this->getSystemInstructions($session->mode, $session->difficulty_level),
            ]);
        } catch (\Exception $e) {
            Log::error('Exception generating ephemeral token', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'An error occurred while creating your session',
            ], 500);
        }
    }

    /**
     * End a tutor session
     */
    public function endSession(Request $request, string $sessionId)
    {
        $session = TutorSession::where('session_id', $sessionId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if (!$session->isActive()) {
            return response()->json(['error' => 'Session already ended'], 400);
        }

        $request->validate([
            'end_reason' => 'nullable|string',
            'duration_seconds' => 'required|integer',
            'total_tokens_used' => 'nullable|integer',
        ]);

        $session->update([
            'ended_at' => now(),
            'end_reason' => $request->input('end_reason', 'user_ended'),
            'duration_seconds' => $request->input('duration_seconds'),
            'total_tokens_used' => $request->input('total_tokens_used', 0),
        ]);

        // Generate progress summary
        $this->generateProgressSummary($session);

        return response()->json([
            'success' => true,
            'session' => $session->fresh(),
        ]);
    }

    /**
     * Save a turn (user or tutor message)
     */
    public function saveTurn(Request $request, string $sessionId)
    {
        $session = TutorSession::where('session_id', $sessionId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $request->validate([
            'turn_number' => 'required|integer',
            'speaker' => 'required|in:user,tutor',
            'original_text' => 'nullable|string',
            'corrected_text' => 'nullable|string',
            'translation' => 'nullable|string',
            'fluency_score' => 'nullable|numeric|min:0|max:100',
            'audio_url' => 'nullable|string',
            'was_interrupted' => 'nullable|boolean',
            'duration_ms' => 'nullable|integer',
            'response_time_ms' => 'nullable|numeric',
        ]);

        $turn = TutorTurn::create([
            'tutor_session_id' => $session->id,
            'turn_number' => $request->input('turn_number'),
            'speaker' => $request->input('speaker'),
            'started_at' => now(),
            'ended_at' => now(),
            'duration_ms' => $request->input('duration_ms'),
            'original_text' => $request->input('original_text'),
            'corrected_text' => $request->input('corrected_text'),
            'translation' => $request->input('translation'),
            'fluency_score' => $request->input('fluency_score'),
            'response_time_ms' => $request->input('response_time_ms'),
            'was_interrupted' => $request->input('was_interrupted', false),
            'audio_url' => $request->input('audio_url'),
        ]);

        // Update session totals
        $session->increment('total_turns');
        if ($request->input('was_interrupted')) {
            $session->increment('interruptions_count');
        }

        return response()->json([
            'success' => true,
            'turn' => $turn,
        ]);
    }

    /**
     * Save feedback for a turn
     */
    public function saveFeedback(Request $request, string $sessionId, int $turnId)
    {
        $session = TutorSession::where('session_id', $sessionId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $turn = TutorTurn::where('id', $turnId)
            ->where('tutor_session_id', $session->id)
            ->firstOrFail();

        $request->validate([
            'error_type' => 'required|in:grammar,vocabulary,pronunciation,fluency',
            'position_start' => 'nullable|integer',
            'position_end' => 'nullable|integer',
            'error_text' => 'nullable|string',
            'correction' => 'nullable|string',
            'suggestion' => 'nullable|string',
            'explanation' => 'nullable|string',
            'examples' => 'nullable|array',
            'phonetic_hint' => 'nullable|string',
            'minimal_pairs' => 'nullable|array',
            'severity' => 'nullable|numeric|min:0|max:1',
        ]);

        $feedback = TutorFeedback::create([
            'tutor_turn_id' => $turn->id,
            'error_type' => $request->input('error_type'),
            'position_start' => $request->input('position_start'),
            'position_end' => $request->input('position_end'),
            'error_text' => $request->input('error_text'),
            'correction' => $request->input('correction'),
            'suggestion' => $request->input('suggestion'),
            'explanation' => $request->input('explanation'),
            'examples' => $request->input('examples'),
            'phonetic_hint' => $request->input('phonetic_hint'),
            'minimal_pairs' => $request->input('minimal_pairs'),
            'severity' => $request->input('severity'),
        ]);

        return response()->json([
            'success' => true,
            'feedback' => $feedback,
        ]);
    }

    /**
     * Save analytics metric
     */
    public function saveAnalytic(Request $request, string $sessionId)
    {
        $session = TutorSession::where('session_id', $sessionId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $request->validate([
            'metric_type' => 'required|string',
            'value' => 'required|numeric',
            'unit' => 'nullable|string',
            'metadata' => 'nullable|array',
        ]);

        $analytic = TutorAnalytic::create([
            'tutor_session_id' => $session->id,
            'metric_type' => $request->input('metric_type'),
            'value' => $request->input('value'),
            'unit' => $request->input('unit'),
            'metadata' => $request->input('metadata'),
            'measured_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'analytic' => $analytic,
        ]);
    }

    /**
     * Get session details
     */
    public function getSession(string $sessionId)
    {
        $session = TutorSession::where('session_id', $sessionId)
            ->where('user_id', auth()->id())
            ->with(['turns.feedback', 'analytics'])
            ->firstOrFail();

        return response()->json($session);
    }

    /**
     * Update session mode (hot swap)
     */
    public function updateMode(Request $request, string $sessionId)
    {
        $session = TutorSession::where('session_id', $sessionId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $request->validate([
            'mode' => 'required|in:free_conversation,role_play,drills,flashcards',
            'difficulty_level' => 'nullable|in:A1,A2,B1,B2,C1,C2',
        ]);

        $session->update([
            'mode' => $request->input('mode'),
            'difficulty_level' => $request->input('difficulty_level', $session->difficulty_level),
        ]);

        return response()->json([
            'success' => true,
            'system_instructions' => $this->getSystemInstructions($session->mode, $session->difficulty_level),
        ]);
    }

    /**
     * Get system instructions based on mode
     */
    private function getSystemInstructions(string $mode, string $difficultyLevel): string
    {
        $baseInstructions = "You are an English tutor. Speak clearly and naturally. Provide corrections, suggestions, and feedback on the user's English. Difficulty level: $difficultyLevel.";

        $modeInstructions = match ($mode) {
            'free_conversation' => "Engage in natural conversation. Follow the user's topic. Gently correct errors and expand vocabulary.",
            'role_play' => "You are in a role-play scenario (e.g., hotel check-in, job interview, restaurant). Stay in character and guide the conversation appropriately.",
            'drills' => "Focus on pronunciation drills. Say a phrase, have the user repeat it, then provide specific phonetic feedback and corrections.",
            'flashcards' => "Present vocabulary flashcards one at a time. Say the word/phrase, ask the user to repeat, provide translation and usage example. Track spaced repetition (10 cards per block).",
            default => $baseInstructions,
        };

        return $baseInstructions . ' ' . $modeInstructions;
    }

    /**
     * Generate progress summary for a session
     */
    private function generateProgressSummary(TutorSession $session): void
    {
        $turns = $session->turns()->with('feedback')->get();
        $totalErrors = $turns->sum(fn($turn) => $turn->feedback->count());
        $avgFluency = $turns->where('speaker', 'user')->avg('fluency_score');

        // Estimate CEFR level based on errors and fluency
        $cefr = $this->estimateCEFR($avgFluency, $totalErrors, $turns->count());

        $errorsByType = $turns->flatMap->feedback->groupBy('error_type')->map->count();

        $recommendations = [];
        if ($errorsByType->get('grammar', 0) > 5) {
            $recommendations[] = 'Focus on grammar structures';
        }
        if ($errorsByType->get('pronunciation', 0) > 5) {
            $recommendations[] = 'Practice pronunciation drills';
        }
        if ($avgFluency < 60) {
            $recommendations[] = 'Work on speaking fluency with free conversation';
        }

        $summary = "Session completed with $totalErrors errors across " . $turns->count() . " turns. ";
        $summary .= "Average fluency score: " . round($avgFluency, 2) . ". ";
        $summary .= "Most common errors: " . $errorsByType->sortDesc()->keys()->take(3)->implode(', ') . ".";

        $session->update([
            'average_fluency' => $avgFluency,
            'cefr_estimated' => $cefr,
            'cefr_justification' => "Based on fluency score of " . round($avgFluency, 2) . " and $totalErrors errors",
            'progress_summary' => $summary,
            'recommendations' => $recommendations,
        ]);
    }

    /**
     * Estimate CEFR level
     */
    private function estimateCEFR(float $avgFluency, int $totalErrors, int $totalTurns): string
    {
        $errorRate = $totalTurns > 0 ? $totalErrors / $totalTurns : 1;

        if ($avgFluency >= 90 && $errorRate < 0.1) return 'C2';
        if ($avgFluency >= 85 && $errorRate < 0.15) return 'C1';
        if ($avgFluency >= 75 && $errorRate < 0.25) return 'B2';
        if ($avgFluency >= 65 && $errorRate < 0.35) return 'B1';
        if ($avgFluency >= 50 && $errorRate < 0.5) return 'A2';
        return 'A1';
    }

    /**
     * Generate TTS audio using OpenAI TTS API
     */
    public function generateTTS(Request $request)
    {
        $request->validate([
            'text' => 'required|string|max:4096',
            'voice' => 'nullable|in:alloy,echo,shimmer,fable,onyx,nova',
        ]);

        $text = $request->input('text');
        $voice = $request->input('voice', 'alloy');

        try {
            // Call OpenAI TTS API
            $response = Http::timeout(30)->withHeaders([
                'Authorization' => 'Bearer ' . config('services.openai.api_key'),
                'Content-Type' => 'application/json',
            ])->post('https://api.openai.com/v1/audio/speech', [
                'model' => 'tts-1',
                'input' => $text,
                'voice' => $voice,
                'response_format' => 'mp3',
            ]);

            if (!$response->successful()) {
                Log::error('OpenAI TTS API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'error' => 'Failed to generate audio',
                ], 500);
            }

            // Return audio file
            return response($response->body())
                ->header('Content-Type', 'audio/mpeg')
                ->header('Content-Disposition', 'inline; filename="speech.mp3"');

        } catch (\Exception $e) {
            Log::error('Exception generating TTS', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'An error occurred while generating audio',
            ], 500);
        }
    }

    /**
     * Get tutor response using GPT-4
     */
    public function getTutorResponse(Request $request, string $sessionId)
    {
        $session = TutorSession::where('session_id', $sessionId)
            ->where('user_id', auth()->id())
            ->with('turns')
            ->firstOrFail();

        $request->validate([
            'user_message' => 'required|string',
        ]);

        $userMessage = $request->input('user_message');

        // Build conversation history
        $messages = [
            [
                'role' => 'system',
                'content' => $this->getSystemInstructions($session->mode, $session->difficulty_level) .
                    "\n\nIMPORTANT: Respond naturally in English as a friendly tutor. " .
                    "After your response, provide feedback in this format:\n" .
                    "[FLUENCY: score]\n" .
                    "[CORRECTIONS: error_type|error|correction|explanation;...]\n\n" .
                    "Example:\n" .
                    "That's great! I'm happy to help you practice.\n" .
                    "[FLUENCY: 85]\n" .
                    "[CORRECTIONS: grammar|want talk|want to talk|The infinitive requires 'to' before the verb;]\n\n" .
                    "If there are no errors, just omit the CORRECTIONS tag."
            ]
        ];

        // Add recent conversation history (last 10 turns)
        $recentTurns = $session->turns()
            ->orderBy('turn_number', 'desc')
            ->take(10)
            ->get()
            ->reverse();

        foreach ($recentTurns as $turn) {
            $messages[] = [
                'role' => $turn->speaker === 'user' ? 'user' : 'assistant',
                'content' => $turn->original_text
            ];
        }

        // Add current message
        $messages[] = [
            'role' => 'user',
            'content' => $userMessage
        ];

        try {
            // Call OpenAI GPT-4
            $response = Http::timeout(30)->withHeaders([
                'Authorization' => 'Bearer ' . config('services.openai.api_key'),
                'Content-Type' => 'application/json',
            ])->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o',
                'messages' => $messages,
                'temperature' => 0.7,
                'max_tokens' => 500,
            ]);

            if (!$response->successful()) {
                Log::error('GPT-4 API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'error' => 'Failed to get tutor response',
                ], 500);
            }

            $data = $response->json();
            $tutorMessage = $data['choices'][0]['message']['content'] ?? '';

            // Parse feedback from response
            $fluencyScore = null;
            $corrections = [];

            if (preg_match('/\[FLUENCY:\s*(\d+)\]/', $tutorMessage, $matches)) {
                $fluencyScore = (float) $matches[1];
                $tutorMessage = preg_replace('/\[FLUENCY:\s*\d+\]/', '', $tutorMessage);
            }

            if (preg_match('/\[CORRECTIONS:\s*([^\]]+)\]/', $tutorMessage, $matches)) {
                $correctionsStr = $matches[1];
                $tutorMessage = preg_replace('/\[CORRECTIONS:[^\]]+\]/', '', $tutorMessage);

                $correctionsList = explode(';', $correctionsStr);
                foreach ($correctionsList as $correction) {
                    $parts = explode('|', trim($correction));
                    if (count($parts) >= 4) {
                        $corrections[] = [
                            'type' => $parts[0],
                            'error' => $parts[1],
                            'correction' => $parts[2],
                            'explanation' => $parts[3],
                        ];
                    }
                }
            }

            $tutorMessage = trim($tutorMessage);

            return response()->json([
                'tutor_response' => $tutorMessage,
                'fluency_score' => $fluencyScore,
                'corrections' => $corrections,
                'tokens_used' => $data['usage']['total_tokens'] ?? 0,
            ]);

        } catch (\Exception $e) {
            Log::error('Exception calling GPT-4', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'An error occurred while getting tutor response',
            ], 500);
        }
    }

    /**
     * Cleanup old/stuck sessions for the current user
     */
    public function cleanupSessions(Request $request)
    {
        $user = auth()->user();

        // Close all active sessions for this user
        $updated = TutorSession::where('user_id', $user->id)
            ->whereNull('ended_at')
            ->update([
                'ended_at' => now(),
                'end_reason' => 'cleanup',
                'duration_seconds' => 0,
            ]);

        return response()->json([
            'success' => true,
            'cleaned_count' => $updated,
            'message' => "Cleaned up {$updated} old session(s)",
        ]);
    }
}
