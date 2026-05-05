<?php

namespace App\Http\Controllers;

use App\Models\YouTubeResearch;
use App\Services\YouTubeService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class YouTubeResearchController extends Controller
{
    public function __construct(protected YouTubeService $youtubeService)
    {
    }

    /**
     * Display the YouTube research page
     */
    public function index()
    {
        $researches = YouTubeResearch::where('user_id', auth()->id())
            ->latest()
            ->take(10)
            ->get();

        return Inertia::render('YouTubeResearch/Index', [
            'researches' => $researches,
        ]);
    }

    /**
     * Perform a new YouTube search
     */
    public function search(Request $request)
    {
        $request->validate([
            'query' => 'required|string|max:255',
        ]);

        // Perform the search
        $result = $this->youtubeService->performSearch($request->input('query'));

        // Save to database
        $research = YouTubeResearch::create([
            'user_id' => auth()->id(),
            'search_term' => $result['search_term'],
            'video_type' => $result['video_type'],
            'results' => $result['videos'],
            'total_videos' => $result['total'],
        ]);

        return back()->with([
            'currentSearch' => [
                'id' => $research->id,
                'search_term' => $research->search_term,
                'video_type' => $research->video_type,
                'results' => $research->results,
                'total_videos' => $research->total_videos,
                'created_at' => $research->created_at,
            ],
        ]);
    }

    /**
     * Show a specific research
     */
    public function show(YouTubeResearch $research)
    {
        // Ensure user owns this research
        if ($research->user_id !== auth()->id()) {
            abort(403);
        }

        return Inertia::render('YouTubeResearch/Index', [
            'researches' => YouTubeResearch::where('user_id', auth()->id())
                ->latest()
                ->take(10)
                ->get(),
            'currentSearch' => $research,
        ]);
    }

    /**
     * Delete a research
     */
    public function destroy(YouTubeResearch $research)
    {
        // Ensure user owns this research
        if ($research->user_id !== auth()->id()) {
            abort(403);
        }

        $research->delete();

        return back();
    }
}
