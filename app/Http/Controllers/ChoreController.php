<?php

namespace App\Http\Controllers;

use App\Models\Chore;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ChoreController extends Controller
{
    /**
     * Display chores page
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Get month offset (0 = current month, 1 = last month, etc.)
        $monthsBack = $request->input('months', 0);

        // Get unique chore titles (templates)
        $templates = Chore::where('user_id', $user->id)
            ->select('title')
            ->distinct()
            ->orderBy('title')
            ->pluck('title');

        // Build matrix for each requested month
        $choreMatrix = [];
        $loadedMonths = [];

        for ($m = 0; $m <= $monthsBack; $m++) {
            $monthDate = now()->subMonths($m);
            $startOfMonth = $monthDate->copy()->startOfMonth();
            $endOfMonth = $monthDate->copy()->endOfMonth();

            // If this is the current month, go from today to start of month
            if ($m === 0) {
                $endOfMonth = now();
            }

            $loadedMonths[] = [
                'name' => $monthDate->locale('es')->isoFormat('MMMM YYYY'),
                'month' => $monthDate->month,
                'year' => $monthDate->year,
            ];

            // Get all chores for this month
            $chores = Chore::where('user_id', $user->id)
                ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->orderBy('date', 'desc')
                ->orderBy('title')
                ->get();

            // Build dates for this month (from most recent to oldest)
            $currentDate = $endOfMonth->copy();
            while ($currentDate->greaterThanOrEqualTo($startOfMonth)) {
                $dateString = $currentDate->toDateString();
                $choreMatrix[$dateString] = [];

                foreach ($templates as $title) {
                    $chore = $chores->first(function($c) use ($title, $dateString) {
                        return $c->title === $title && $c->date->format('Y-m-d') === $dateString;
                    });

                    $choreMatrix[$dateString][$title] = $chore ? [
                        'id' => $chore->id,
                        'is_completed' => $chore->is_completed,
                        'completed_at' => $chore->completed_at?->format('Y-m-d H:i:s'),
                    ] : null;
                }

                $currentDate->subDay();
            }
        }

        return Inertia::render('Chores/Index', [
            'choreMatrix' => $choreMatrix,
            'templates' => $templates->toArray(),
            'loadedMonths' => $loadedMonths,
            'currentMonthsBack' => $monthsBack,
            'hasMore' => true, // Always can load more months
        ]);
    }

    /**
     * Store a new chore (creates it for today)
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $user = $request->user();

        Chore::create([
            'user_id' => $user->id,
            'title' => $request->title,
            'date' => now()->toDateString(),
            'is_completed' => false,
        ]);

        return redirect()->back();
    }

    /**
     * Toggle chore completion
     */
    public function toggle(Request $request, $id)
    {
        $user = $request->user();
        $chore = Chore::where('user_id', $user->id)->findOrFail($id);

        $chore->update([
            'is_completed' => !$chore->is_completed,
            'completed_at' => !$chore->is_completed ? now() : null,
        ]);

        return redirect()->back();
    }

    /**
     * Delete a chore template (removes all instances with this title)
     */
    public function destroyTemplate(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
        ]);

        $user = $request->user();

        Chore::where('user_id', $user->id)
            ->where('title', $request->title)
            ->delete();

        return redirect()->back();
    }

    /**
     * Delete a specific chore instance
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $chore = Chore::where('user_id', $user->id)->findOrFail($id);

        $chore->delete();

        return redirect()->back();
    }

    /**
     * Create today's chores from all templates
     */
    public function createToday(Request $request)
    {
        $user = $request->user();
        $today = now()->toDateString();

        // Get all unique chore titles (templates)
        $templates = Chore::where('user_id', $user->id)
            ->select('title')
            ->distinct()
            ->pluck('title');

        $created = 0;
        foreach ($templates as $title) {
            // Check if chore already exists for today
            $exists = Chore::where('user_id', $user->id)
                ->where('title', $title)
                ->where('date', $today)
                ->exists();

            if (!$exists) {
                Chore::create([
                    'user_id' => $user->id,
                    'title' => $title,
                    'date' => $today,
                    'is_completed' => false,
                ]);
                $created++;
            }
        }

        return redirect()->back();
    }
}
