<?php

namespace App\Http\Controllers;

use App\Models\Script;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OpenAI\Laravel\Facades\OpenAI;

class ScriptController extends Controller
{
    private string $systemPrompt;

    public function __construct()
    {
        $promptPath = base_path('prompt-base-script-generator.md');
        $this->systemPrompt = file_exists($promptPath)
            ? file_get_contents($promptPath)
            : '';
    }

    public function index(Request $request): Response
    {
        $scripts = Script::where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($s) => [
                'id'         => $s->id,
                'title'      => $s->title,
                'channel'    => $s->channel,
                'data'       => $s->data,
                'used'       => $s->used,
                'created_at' => $s->created_at->format('Y-m-d'),
            ]);

        return Inertia::render('Scripts/Index', [
            'scripts' => $scripts,
        ]);
    }

    public function generate(Request $request): JsonResponse
    {
        set_time_limit(180);

        $request->validate([
            'topic'   => 'required|string|max:500',
            'channel' => 'nullable|string|max:100',
        ]);

        $userMessage = "Tema: {$request->topic}";
        if ($request->channel) {
            $userMessage .= "\nCanal: {$request->channel}";
        }

        $result = OpenAI::chat()->create([
            'model'           => 'gpt-4.1',
            'response_format' => ['type' => 'json_object'],
            'messages'        => [
                [
                    'role'    => 'system',
                    'content' => $this->systemPrompt,
                ],
                [
                    'role'    => 'user',
                    'content' => $userMessage,
                ],
            ],
            'temperature' => 0.85,
            'max_tokens'  => 10000,
        ]);

        $content = trim($result->choices[0]->message->content ?? '{}');
        $data    = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE || empty($data)) {
            return response()->json(['error' => 'La IA no devolvió un JSON válido. Intenta de nuevo.'], 422);
        }

        return response()->json(['data' => $data]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'   => 'required|string|max:255',
            'channel' => 'nullable|string|max:100',
            'data'    => 'required|array',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['used']    = false;

        Script::create($validated);

        return redirect()->route('scripts.index')->with('success', 'Script guardado correctamente');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $script = Script::where('id', $id)->where('user_id', auth()->id())->firstOrFail();

        $validated = $request->validate([
            'title'   => 'required|string|max:255',
            'channel' => 'nullable|string|max:100',
            'data'    => 'required|array',
            'used'    => 'boolean',
        ]);

        $script->update($validated);

        return redirect()->route('scripts.index')->with('success', 'Script actualizado');
    }

    public function toggleUsed(int $id): RedirectResponse
    {
        $script = Script::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        $script->update(['used' => !$script->used]);

        return redirect()->route('scripts.index');
    }

    public function destroy(int $id): RedirectResponse
    {
        $script = Script::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        $script->delete();

        return redirect()->route('scripts.index')->with('success', 'Script eliminado');
    }
}
