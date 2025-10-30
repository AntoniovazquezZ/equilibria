<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $accounts = Account::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Accounts/Index', [
            'accounts' => $accounts,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:cash,debit,credit,savings,investment',
            'initial_balance' => 'required|numeric',
            'currency' => 'required|string|max:3',
            'color' => 'nullable|string|max:7',
            'icon' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $account = Account::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'initial_balance' => $validated['initial_balance'],
            'current_balance' => $validated['initial_balance'],
            'currency' => $validated['currency'],
            'color' => $validated['color'] ?? '#6366f1',
            'icon' => $validated['icon'] ?? 'pi-wallet',
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Cuenta creada exitosamente');
    }

    public function update(Request $request, Account $account)
    {
        // Check ownership
        if ($account->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:cash,debit,credit,savings,investment',
            'color' => 'nullable|string|max:7',
            'icon' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $account->update($validated);

        return redirect()->back()->with('success', 'Cuenta actualizada exitosamente');
    }

    public function destroy(Request $request, Account $account)
    {
        // Check ownership
        if ($account->user_id !== $request->user()->id) {
            abort(403);
        }

        $account->delete();

        return redirect()->back()->with('success', 'Cuenta eliminada exitosamente');
    }
}
