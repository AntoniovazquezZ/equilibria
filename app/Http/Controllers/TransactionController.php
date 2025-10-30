<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Account;
use App\Models\Category;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        // Only show income transactions
        $transactions = Transaction::where('user_id', $request->user()->id)
            ->where('type', 'income')
            ->with(['account', 'category', 'merchant'])
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Only income categories
        $categories = Category::where(function($query) use ($request) {
                $query->where('user_id', $request->user()->id)
                      ->orWhereNull('user_id');
            })
            ->where('type', 'income')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $merchants = Merchant::where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get();

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'accounts' => $accounts,
            'categories' => $categories,
            'merchants' => $merchants,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'category_id' => 'nullable|exists:categories,id',
            'merchant_id' => 'nullable|exists:merchants,id',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string|max:3',
            'date' => 'required|date',
            'description' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        // Force type to be income
        $transaction = Transaction::create([
            'user_id' => $request->user()->id,
            'account_id' => $validated['account_id'],
            'category_id' => $validated['category_id'] ?? null,
            'merchant_id' => $validated['merchant_id'] ?? null,
            'amount' => $validated['amount'],
            'currency' => $validated['currency'],
            'date' => $validated['date'],
            'type' => 'income',
            'description' => $validated['description'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        // Update account balance (add income)
        $account = Account::find($validated['account_id']);
        $account->current_balance += $validated['amount'];
        $account->save();

        return redirect()->route('income.index')->with('success', 'Ingreso creado exitosamente');
    }

    public function update(Request $request, Transaction $transaction)
    {
        // Check ownership
        if ($transaction->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'category_id' => 'nullable|exists:categories,id',
            'merchant_id' => 'nullable|exists:merchants,id',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string|max:3',
            'date' => 'required|date',
            'description' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        // Revert old income from account balance
        $oldAccount = Account::find($transaction->account_id);
        $oldAccount->current_balance -= $transaction->amount;
        $oldAccount->save();

        // Update transaction (keep type as income)
        $validated['type'] = 'income';
        $transaction->update($validated);

        // Apply new income to account balance
        $newAccount = Account::find($validated['account_id']);
        $newAccount->current_balance += $validated['amount'];
        $newAccount->save();

        return redirect()->route('income.index')->with('success', 'Ingreso actualizado exitosamente');
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        // Check ownership
        if ($transaction->user_id !== $request->user()->id) {
            abort(403);
        }

        // Revert income from account balance
        $account = Account::find($transaction->account_id);
        $account->current_balance -= $transaction->amount;
        $account->save();

        $transaction->delete();

        return redirect()->route('income.index')->with('success', 'Ingreso eliminado exitosamente');
    }
}
