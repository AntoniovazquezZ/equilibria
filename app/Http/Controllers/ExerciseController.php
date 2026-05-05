<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\ExerciseLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ExerciseController extends Controller
{
    /**
     * Display exercises page grouped by day
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $selectedDay = $request->get('day', 'Lunes');

        // Get all exercises grouped by day
        $exercisesByDay = [];
        $days = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

        foreach ($days as $day) {
            $exercises = Exercise::where('user_id', $user->id)
                ->forDay($day)
                ->ordered()
                ->with(['latestLog'])
                ->get()
                ->map(function ($exercise) {
                    return [
                        'id' => $exercise->id,
                        'name' => $exercise->name,
                        'image_path' => $exercise->image_path,
                        'notes' => $exercise->notes,
                        'order' => $exercise->order,
                        'latest_log' => $exercise->latestLog ? [
                            'id' => $exercise->latestLog->id,
                            'date' => $exercise->latestLog->date->format('Y-m-d'),
                            'sets' => $exercise->latestLog->sets,
                            'reps' => $exercise->latestLog->reps,
                            'weight' => $exercise->latestLog->weight,
                            'notes' => $exercise->latestLog->notes,
                        ] : null,
                    ];
                });

            $exercisesByDay[$day] = $exercises;
        }

        return Inertia::render('Exercises/Index', [
            'days' => $days,
            'selectedDay' => $selectedDay,
            'exercisesByDay' => $exercisesByDay,
        ]);
    }

    /**
     * Store a new exercise
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'day_of_week' => 'required|string|in:Lunes,Martes,Miércoles,Jueves,Viernes,Sábado,Domingo',
            'notes' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
        ]);

        $user = $request->user();

        // Get the next order number for this day
        $maxOrder = Exercise::where('user_id', $user->id)
            ->where('day_of_week', $request->day_of_week)
            ->max('order') ?? -1;

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('exercises', 'public');
        }

        Exercise::create([
            'user_id' => $user->id,
            'name' => $request->name,
            'image_path' => $imagePath,
            'day_of_week' => $request->day_of_week,
            'order' => $maxOrder + 1,
            'notes' => $request->notes,
        ]);

        return redirect()->back();
    }

    /**
     * Update an exercise
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
        ]);

        $user = $request->user();
        $exercise = Exercise::where('user_id', $user->id)->findOrFail($id);

        $imagePath = $exercise->image_path;
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($imagePath && \Storage::disk('public')->exists($imagePath)) {
                \Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('exercises', 'public');
        }

        $exercise->update([
            'name' => $request->name,
            'image_path' => $imagePath,
            'notes' => $request->notes,
        ]);

        return redirect()->back();
    }

    /**
     * Delete an exercise
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $exercise = Exercise::where('user_id', $user->id)->findOrFail($id);

        // Delete image if exists
        if ($exercise->image_path && \Storage::disk('public')->exists($exercise->image_path)) {
            \Storage::disk('public')->delete($exercise->image_path);
        }

        $exercise->delete();

        return redirect()->back();
    }

    /**
     * Add or update exercise log
     */
    public function logExercise(Request $request, $id)
    {
        $request->validate([
            'date' => 'required|date',
            'sets' => 'required|integer|min:1',
            'reps' => 'required|integer|min:1',
            'weight' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $user = $request->user();
        $exercise = Exercise::where('user_id', $user->id)->findOrFail($id);

        // Check if log already exists for this date
        $log = ExerciseLog::where('exercise_id', $exercise->id)
            ->whereDate('date', $request->date)
            ->first();

        if ($log) {
            $log->update([
                'sets' => $request->sets,
                'reps' => $request->reps,
                'weight' => $request->weight,
                'notes' => $request->notes,
            ]);
        } else {
            ExerciseLog::create([
                'exercise_id' => $exercise->id,
                'date' => $request->date,
                'sets' => $request->sets,
                'reps' => $request->reps,
                'weight' => $request->weight,
                'notes' => $request->notes,
            ]);
        }

        return redirect()->back();
    }

    /**
     * Get logs for a specific exercise
     */
    public function getLogs(Request $request, $id)
    {
        $user = $request->user();
        $exercise = Exercise::where('user_id', $user->id)->findOrFail($id);

        $logs = ExerciseLog::where('exercise_id', $exercise->id)
            ->orderBy('date', 'desc')
            ->limit(30)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'date' => $log->date->format('Y-m-d'),
                    'sets' => $log->sets,
                    'reps' => $log->reps,
                    'weight' => $log->weight,
                    'notes' => $log->notes,
                ];
            });

        return response()->json(['logs' => $logs]);
    }

    /**
     * Update an exercise log
     */
    public function updateLog(Request $request, $exerciseId, $logId)
    {
        $request->validate([
            'date' => 'required|date',
            'sets' => 'required|integer|min:1',
            'reps' => 'required|integer|min:1',
            'weight' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $user = $request->user();
        $exercise = Exercise::where('user_id', $user->id)->findOrFail($exerciseId);
        $log = ExerciseLog::where('exercise_id', $exercise->id)->findOrFail($logId);

        $log->update([
            'date' => $request->date,
            'sets' => $request->sets,
            'reps' => $request->reps,
            'weight' => $request->weight,
            'notes' => $request->notes,
        ]);

        return redirect()->back();
    }

    /**
     * Delete an exercise log
     */
    public function deleteLog(Request $request, $exerciseId, $logId)
    {
        $user = $request->user();
        $exercise = Exercise::where('user_id', $user->id)->findOrFail($exerciseId);
        $log = ExerciseLog::where('exercise_id', $exercise->id)->findOrFail($logId);

        $log->delete();

        return redirect()->back();
    }
}
