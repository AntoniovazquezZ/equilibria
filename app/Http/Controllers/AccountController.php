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
            'credit_limit' => 'nullable|numeric|min:0',
            'card_last_four' => 'nullable|string|max:4',
            'bank_name' => 'nullable|string|max:255',
        ]);

        $accountData = [
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'currency' => $validated['currency'],
            'color' => $validated['color'] ?? '#6366f1',
            'icon' => $validated['icon'] ?? 'pi-wallet',
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
            'card_last_four' => $validated['card_last_four'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
        ];

        if ($validated['type'] === 'credit') {
            // Tarjeta de crédito
            $accountData['credit_limit'] = $validated['credit_limit'] ?? 0;
            $accountData['credit_used'] = 0;
            $accountData['available_credit'] = $validated['credit_limit'] ?? 0;
            $accountData['initial_balance'] = 0;
            $accountData['current_balance'] = 0;
        } else {
            // Tarjeta de débito o efectivo
            $accountData['initial_balance'] = $validated['initial_balance'];
            $accountData['current_balance'] = $validated['initial_balance'];
            $accountData['credit_limit'] = null;
            $accountData['credit_used'] = 0;
            $accountData['available_credit'] = null;
        }

        $account = Account::create($accountData);

        return redirect()->back()->with('success', 'Tarjeta creada exitosamente');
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
            'credit_limit' => 'nullable|numeric|min:0',
            'card_last_four' => 'nullable|string|max:4',
            'bank_name' => 'nullable|string|max:255',
            'current_balance' => 'nullable|numeric', // Para ajustes manuales en débito
        ]);

        $updateData = [
            'name' => $validated['name'],
            'type' => $validated['type'],
            'color' => $validated['color'],
            'icon' => $validated['icon'],
            'is_active' => $validated['is_active'] ?? $account->is_active,
            'notes' => $validated['notes'],
            'card_last_four' => $validated['card_last_four'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
        ];

        if ($validated['type'] === 'credit') {
            $updateData['credit_limit'] = $validated['credit_limit'] ?? $account->credit_limit;
            // Recalcular crédito disponible
            $updateData['available_credit'] = $updateData['credit_limit'] - $account->credit_used;
        } elseif (isset($validated['current_balance'])) {
            // Solo actualizar balance si se proporciona
            $updateData['current_balance'] = $validated['current_balance'];
        }

        $account->update($updateData);

        return redirect()->back()->with('success', 'Tarjeta actualizada exitosamente');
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
