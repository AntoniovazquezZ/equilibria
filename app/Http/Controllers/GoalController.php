<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use App\Models\Account;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GoalController extends Controller
{
    public function index(Request $request)
    {
        $goals = Goal::where('user_id', $request->user()->id)
            ->with('account')
            ->orderBy('created_at', 'desc')
            ->get();

        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return Inertia::render('Goals/Index', [
            'goals' => $goals,
            'accounts' => $accounts,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'account_id' => 'nullable|exists:accounts,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'target_amount' => 'required|numeric|min:0.01',
            'target_date' => 'nullable|date',
        ]);

        Goal::create([
            'user_id' => $request->user()->id,
            'account_id' => $validated['account_id'] ?? null,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'target_amount' => $validated['target_amount'],
            'current_amount' => 0,
            'currency' => 'MXN',
            'target_date' => $validated['target_date'] ?? null,
            'is_completed' => false,
        ]);

        return redirect()->back()->with('success', 'Meta creada exitosamente');
    }

    public function update(Request $request, Goal $goal)
    {
        // Check ownership
        if ($goal->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'account_id' => 'nullable|exists:accounts,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'target_amount' => 'required|numeric|min:0.01',
            'current_amount' => 'nullable|numeric|min:0',
            'target_date' => 'nullable|date',
        ]);

        $goal->update($validated);

        // Check if goal is completed
        if ($goal->current_amount >= $goal->target_amount && !$goal->is_completed) {
            $goal->update([
                'is_completed' => true,
                'completed_at' => now(),
            ]);
        }

        return redirect()->back()->with('success', 'Meta actualizada exitosamente');
    }

    public function destroy(Request $request, Goal $goal)
    {
        // Check ownership
        if ($goal->user_id !== $request->user()->id) {
            abort(403);
        }

        $goal->delete();

        return redirect()->back()->with('success', 'Meta eliminada exitosamente');
    }
}
