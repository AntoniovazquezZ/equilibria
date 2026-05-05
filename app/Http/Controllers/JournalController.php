<?php

namespace App\Http\Controllers;

use App\Models\JournalEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class JournalController extends Controller
{
    /**
     * Display a listing of journal entries
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Get filter parameters
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);
        $mood = $request->get('mood');
        $tag = $request->get('tag');
        $favorites = $request->get('favorites', false);

        // Build query
        $query = JournalEntry::where('user_id', $user->id)
            ->orderBy('entry_date', 'desc')
            ->orderBy('created_at', 'desc');

        // Apply filters
        if ($mood) {
            $query->byMood($mood);
        }

        if ($tag) {
            $query->whereJsonContains('tags', $tag);
        }

        if ($favorites) {
            $query->favorites();
        }

        // Get entries
        $entries = $query->get()->map(function ($entry) {
            return [
                'id' => $entry->id,
                'title' => $entry->title,
                'content' => $entry->content,
                'entry_date' => $entry->entry_date->format('Y-m-d'),
                'mood' => $entry->mood,
                'tags' => $entry->tags,
                'is_favorite' => $entry->is_favorite,
                'created_at' => $entry->created_at->format('Y-m-d H:i:s'),
            ];
        });

        // Get days with entries for calendar highlighting
        $daysWithEntries = JournalEntry::where('user_id', $user->id)
            ->selectRaw('DATE(entry_date) as date')
            ->groupBy('date')
            ->pluck('date')
            ->toArray();

        // Get all unique tags for filtering
        $allTags = JournalEntry::where('user_id', $user->id)
            ->whereNotNull('tags')
            ->get()
            ->pluck('tags')
            ->flatten()
            ->unique()
            ->values()
            ->toArray();

        // Get writing streak
        $streak = $this->calculateStreak($user->id);

        // Get statistics
        $stats = [
            'total_entries' => JournalEntry::where('user_id', $user->id)->count(),
            'this_month' => JournalEntry::where('user_id', $user->id)
                ->whereYear('entry_date', $year)
                ->whereMonth('entry_date', $month)
                ->count(),
            'current_streak' => $streak,
            'favorite_count' => JournalEntry::where('user_id', $user->id)->favorites()->count(),
        ];

        return Inertia::render('Journal/Index', [
            'entries' => $entries,
            'daysWithEntries' => $daysWithEntries,
            'allTags' => $allTags,
            'stats' => $stats,
        ]);
    }

    /**
     * Store a newly created journal entry
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'required|string',
            'entry_date' => 'required|date',
            'mood' => 'nullable|string|in:happy,sad,neutral,excited,anxious,grateful,angry,peaceful,energetic,tired',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
        ]);

        $user = $request->user();

        JournalEntry::create([
            'user_id' => $user->id,
            'title' => $request->title,
            'content' => $request->content,
            'entry_date' => $request->entry_date,
            'mood' => $request->mood,
            'tags' => $request->tags,
            'is_favorite' => false,
        ]);

        return redirect()->back()->with('success', 'Entrada de diario creada exitosamente');
    }

    /**
     * Update the specified journal entry
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'required|string',
            'entry_date' => 'required|date',
            'mood' => 'nullable|string|in:happy,sad,neutral,excited,anxious,grateful,angry,peaceful,energetic,tired',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
        ]);

        $user = $request->user();
        $entry = JournalEntry::where('user_id', $user->id)->findOrFail($id);

        $entry->update([
            'title' => $request->title,
            'content' => $request->content,
            'entry_date' => $request->entry_date,
            'mood' => $request->mood,
            'tags' => $request->tags,
        ]);

        return redirect()->back()->with('success', 'Entrada de diario actualizada exitosamente');
    }

    /**
     * Toggle favorite status
     */
    public function toggleFavorite(Request $request, $id)
    {
        $user = $request->user();
        $entry = JournalEntry::where('user_id', $user->id)->findOrFail($id);

        $entry->update([
            'is_favorite' => !$entry->is_favorite,
        ]);

        return redirect()->back();
    }

    /**
     * Remove the specified journal entry
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $entry = JournalEntry::where('user_id', $user->id)->findOrFail($id);

        $entry->delete();

        return redirect()->back()->with('success', 'Entrada de diario eliminada exitosamente');
    }

    /**
     * Calculate current writing streak
     */
    private function calculateStreak($userId)
    {
        $entries = JournalEntry::where('user_id', $userId)
            ->selectRaw('DATE(entry_date) as date')
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->pluck('date')
            ->map(fn($date) => Carbon::parse($date))
            ->toArray();

        if (empty($entries)) {
            return 0;
        }

        $streak = 0;
        $currentDate = now()->startOfDay();

        // Check if there's an entry today or yesterday
        $lastEntry = $entries[0];
        if ($lastEntry->diffInDays($currentDate) > 1) {
            return 0;
        }

        foreach ($entries as $index => $entryDate) {
            if ($index === 0) {
                $streak = 1;
                continue;
            }

            $previousEntry = $entries[$index - 1];
            $daysDiff = $entryDate->diffInDays($previousEntry);

            if ($daysDiff === 1) {
                $streak++;
            } else {
                break;
            }
        }

        return $streak;
    }
}
