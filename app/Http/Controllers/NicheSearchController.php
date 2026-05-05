<?php

namespace App\Http\Controllers;

use App\Models\NicheSearch;
use App\Models\SavedVideo;
use App\Services\NicheAIService;
use App\Services\VideoAnalyticsService;
use App\Services\YouTubeSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class NicheSearchController extends Controller
{
    public function __construct(
        protected YouTubeSearchService $youtubeService,
        protected VideoAnalyticsService $analyticsService,
        protected NicheAIService $aiService,
    ) {}

    /**
     * Render the main Inertia page.
     */
    public function index(): Response
    {
        $panels = NicheSearch::where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'keywords', 'filters']);

        return Inertia::render('YouTubeResearch/NicheSearch', [
            'savedPanels' => $panels,
            'remainingQuota' => $this->youtubeService->getRemainingQuota(),
        ]);
    }

    /**
     * POST /api/niche-search/keywords
     * Generar keywords con IA a partir de un prompt.
     */
    public function generateKeywords(Request $request): JsonResponse
    {
        set_time_limit(120);
        $request->validate(['prompt' => 'required|string|max:500']);

        try {
            $keywords = $this->aiService->generateKeywords($request->input('prompt'));
            return response()->json(['keywords' => $keywords]);
        } catch (\Exception $e) {
            Log::error('generateKeywords error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Error al generar keywords: ' . $e->getMessage()], 500);
        }
    }

    /**
     * POST /api/niche-search/search
     * Buscar videos con keywords + filtros.
     */
    public function search(Request $request): JsonResponse
    {
        set_time_limit(120);
        $request->validate([
            'keywords' => 'required|array|min:1|max:10',
            'keywords.*' => 'required|string|max:100',
            'filters' => 'nullable|array',
        ]);

        try {
            $videos = $this->youtubeService->searchVideos(
                $request->input('keywords'),
                $request->input('filters', []),
                50
            );

            return response()->json([
                'videos' => $videos->values(),
                'total' => $videos->count(),
                'remaining_quota' => $this->youtubeService->getRemainingQuota(),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 429);
        } catch (\Exception $e) {
            Log::error('niche search error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Error en la búsqueda: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/niche-search/video/{id}
     * Estadísticas avanzadas de un video.
     */
    public function videoDetails(string $id): JsonResponse
    {
        set_time_limit(120);
        try {
            $details = $this->youtubeService->getVideoDetails($id);

            if (empty($details)) {
                return response()->json(['error' => 'Video no encontrado'], 404);
            }

            return response()->json($details);
        } catch (\Exception $e) {
            Log::error('videoDetails error', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/niche-search/channel/{id}
     * Analytics de un canal.
     */
    public function channelAnalytics(string $id): JsonResponse
    {
        set_time_limit(120);
        try {
            $analytics = $this->youtubeService->getChannelAnalytics($id);

            if (empty($analytics)) {
                return response()->json(['error' => 'Canal no encontrado'], 404);
            }

            return response()->json($analytics);
        } catch (\Exception $e) {
            Log::error('channelAnalytics error', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * POST /api/niche-search/panels
     * Guardar un panel de búsqueda.
     */
    public function storePanel(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'keywords' => 'required|array|min:1',
            'filters' => 'nullable|array',
        ]);

        $panel = NicheSearch::create([
            'user_id' => auth()->id(),
            'name' => $request->input('name'),
            'keywords' => $request->input('keywords'),
            'filters' => $request->input('filters'),
        ]);

        return response()->json($panel, 201);
    }

    /**
     * GET /api/niche-search/panels
     * Listar paneles guardados del usuario.
     */
    public function listPanels(): JsonResponse
    {
        $panels = NicheSearch::where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'keywords', 'filters', 'created_at']);

        return response()->json($panels);
    }

    /**
     * DELETE /api/niche-search/panels/{id}
     * Eliminar un panel guardado.
     */
    public function deletePanel(int $id): JsonResponse
    {
        $panel = NicheSearch::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $panel->delete();

        return response()->json(['message' => 'Panel eliminado']);
    }

    /**
     * POST /api/niche-search/save-video
     * Guardar un video como favorito.
     */
    public function saveVideo(Request $request): JsonResponse
    {
        $request->validate([
            'youtube_video_id' => 'required|string',
            'niche_search_id' => 'nullable|integer|exists:niche_searches,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $saved = SavedVideo::firstOrCreate(
            [
                'user_id' => auth()->id(),
                'youtube_video_id' => $request->input('youtube_video_id'),
            ],
            [
                'niche_search_id' => $request->input('niche_search_id'),
                'notes' => $request->input('notes'),
            ]
        );

        return response()->json($saved, 201);
    }

    /**
     * GET /api/niche-search/saved-videos
     * Listar videos guardados del usuario.
     */
    public function savedVideos(): JsonResponse
    {
        $saved = SavedVideo::where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->get();

        return response()->json($saved);
    }

    /**
     * POST /api/niche-search/analyze
     * Analizar patrones virales con IA.
     */
    public function analyze(Request $request): JsonResponse
    {
        set_time_limit(120);
        $request->validate([
            'videos' => 'required|array|min:1|max:20',
        ]);

        try {
            $videos = collect($request->input('videos'));
            $analysis = $this->aiService->analyzeViralPatterns($videos);
            return response()->json(['analysis' => $analysis]);
        } catch (\Exception $e) {
            Log::error('analyze error', ['error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
