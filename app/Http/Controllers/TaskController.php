<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TaskController extends Controller
{
    /**
     * Display tasks page
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Get tasks grouped by category
        $todayTasks = Task::where('user_id', $user->id)
            ->today()
            ->pending()
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($task) => [
                'id' => $task->id,
                'title' => $task->title,
                'is_completed' => $task->is_completed,
                'created_at' => $task->created_at->format('Y-m-d H:i:s'),
            ]);

        $laterTasks = Task::where('user_id', $user->id)
            ->later()
            ->pending()
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($task) => [
                'id' => $task->id,
                'title' => $task->title,
                'is_completed' => $task->is_completed,
                'created_at' => $task->created_at->format('Y-m-d H:i:s'),
            ]);

        $completedTasks = Task::where('user_id', $user->id)
            ->completed()
            ->orderBy('completed_at', 'desc')
            ->get()
            ->map(fn($task) => [
                'id' => $task->id,
                'title' => $task->title,
                'is_completed' => $task->is_completed,
                'completed_at' => $task->completed_at->format('Y-m-d H:i:s'),
            ]);

        return Inertia::render('Tasks/Index', [
            'todayTasks' => $todayTasks,
            'laterTasks' => $laterTasks,
            'completedTasks' => $completedTasks,
        ]);
    }

    /**
     * Store a new task
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'is_today' => 'required|boolean',
        ]);

        $user = $request->user();

        Task::create([
            'user_id' => $user->id,
            'title' => $request->title,
            'is_today' => $request->is_today,
            'is_completed' => false,
        ]);

        return redirect()->back();
    }

    /**
     * Toggle task completion
     */
    public function toggle(Request $request, $id)
    {
        $user = $request->user();
        $task = Task::where('user_id', $user->id)->findOrFail($id);

        $task->update([
            'is_completed' => !$task->is_completed,
            'completed_at' => !$task->is_completed ? now() : null,
        ]);

        return redirect()->back();
    }

    /**
     * Update a task
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'is_today' => 'boolean',
        ]);

        $user = $request->user();
        $task = Task::where('user_id', $user->id)->findOrFail($id);

        $task->update(['is_today' => $request->is_today]);

        return redirect()->back();
    }

    /**
     * Delete a task
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $task = Task::where('user_id', $user->id)->findOrFail($id);

        $task->delete();

        return redirect()->back();
    }
}
