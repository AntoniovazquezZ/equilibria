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
    /**
     * Display all transactions (both expenses and income) combined
     */
    public function allTransactions(Request $request)
    {
        // Get filter parameters (default to current month)
        $filter = $request->get('filter', 'current_month');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $accountId = $request->get('account_id');

        // Calculate date range based on filter
        $dateRange = $this->getDateRange($filter, $startDate, $endDate);

        // Get income from Transaction model
        $incomeQuery = Transaction::where('user_id', $request->user()->id)
            ->where('type', 'income')
            ->with(['account', 'category']);

        if ($dateRange['start'] && $dateRange['end']) {
            $incomeQuery->whereBetween('date', [$dateRange['start'], $dateRange['end']]);
        }

        if ($accountId) {
            $incomeQuery->where('account_id', $accountId);
        }

        $income = $incomeQuery->get()->map(function ($transaction) {
            return [
                'id' => 'income-' . $transaction->id,
                'original_id' => $transaction->id,
                'type' => 'income',
                'description' => $transaction->description ?? 'Ingreso',
                'amount' => $transaction->amount,
                'date' => $transaction->date,
                'datetime' => $transaction->created_at,
                'account' => $transaction->account ? [
                    'id' => $transaction->account->id,
                    'name' => $transaction->account->name,
                    'type' => $transaction->account->type,
                ] : null,
                'category' => $transaction->category ? [
                    'id' => $transaction->category->id,
                    'name' => $transaction->category->name,
                ] : null,
                'notes' => $transaction->notes,
            ];
        });

        // Get expenses from Expense model
        $expenseQuery = \App\Models\Expense::where('user_id', $request->user()->id)
            ->with(['account']);

        if ($accountId) {
            $expenseQuery->where('account_id', $accountId);
        }

        // Get all expenses and filter by date (including MSI logic)
        $expenses = $expenseQuery->get()->filter(function ($expense) use ($dateRange) {
            // If no date range filter, include all
            if (!$dateRange['start'] || !$dateRange['end']) {
                return true;
            }

            $startDate = \Carbon\Carbon::parse($dateRange['start'])->startOfDay();
            $endDate = \Carbon\Carbon::parse($dateRange['end'])->endOfDay();

            // Normal expense: check if expense_date is in range
            if (!$expense->is_installment) {
                $expenseDate = \Carbon\Carbon::parse($expense->expense_date);
                return $expenseDate->between($startDate, $endDate);
            }

            // MSI expense: check if any installment month falls in the date range
            if ($expense->installment_start_date) {
                $installmentStart = \Carbon\Carbon::parse($expense->installment_start_date);

                // Check each installment month
                for ($i = 0; $i < $expense->installments_total; $i++) {
                    $installmentDate = $installmentStart->copy()->addMonths($i);

                    // Check if this installment month/year matches the filter range
                    if ($installmentDate->between($startDate, $endDate)) {
                        return true; // At least one installment is in range
                    }
                }
            }

            return false; // MSI but no installments in this date range
        })->map(function ($expense) {
            // For MSI, show the monthly installment amount, not the total
            $displayAmount = $expense->is_installment ? $expense->installment_amount : $expense->amount;

            return [
                'id' => 'expense-' . $expense->id,
                'original_id' => $expense->id,
                'type' => 'expense',
                'description' => $expense->description,
                'amount' => $displayAmount,
                'total_amount' => $expense->amount, // Keep total for reference
                'date' => $expense->expense_date,
                'datetime' => $expense->created_at,
                'account' => $expense->account ? [
                    'id' => $expense->account->id,
                    'name' => $expense->account->name,
                    'type' => $expense->account->type,
                ] : null,
                'category' => [
                    'name' => $this->getCategoryLabel($expense->category),
                ],
                'notes' => $expense->notes,
                'is_installment' => $expense->is_installment,
                'installments_info' => $expense->is_installment ? [
                    'total' => $expense->installments_total,
                    'paid' => $expense->installments_paid,
                    'amount' => $expense->installment_amount,
                ] : null,
            ];
        });

        // Combine and sort by date and time (most recent first)
        // Convert to base Collection to avoid Eloquent Collection issues with arrays
        $allTransactions = collect($income->toArray())
            ->merge($expenses->toArray())
            ->sortByDesc('datetime')
            ->values();

        // Calculate totals
        $totalIncome = $income->sum('amount');
        $totalExpenses = $expenses->sum('amount');
        $balance = $totalIncome - $totalExpenses;

        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return Inertia::render('Transactions/All', [
            'transactions' => $allTransactions,
            'totals' => [
                'income' => (float) $totalIncome,
                'expenses' => (float) $totalExpenses,
                'balance' => (float) $balance,
            ],
            'accounts' => $accounts,
            'currentFilter' => $filter,
            'dateRange' => $dateRange,
            'currentAccountId' => $accountId ? (int) $accountId : null,
        ]);
    }

    /**
     * Get date range based on filter type
     */
    private function getDateRange($filter, $customStart = null, $customEnd = null)
    {
        $now = now();

        switch ($filter) {
            case 'current_month':
                return [
                    'start' => $now->copy()->startOfMonth()->format('Y-m-d'),
                    'end' => $now->copy()->endOfMonth()->format('Y-m-d'),
                ];
            case 'last_month':
                return [
                    'start' => $now->copy()->subMonth()->startOfMonth()->format('Y-m-d'),
                    'end' => $now->copy()->subMonth()->endOfMonth()->format('Y-m-d'),
                ];
            case 'current_year':
                return [
                    'start' => $now->copy()->startOfYear()->format('Y-m-d'),
                    'end' => $now->copy()->endOfYear()->format('Y-m-d'),
                ];
            case 'last_year':
                return [
                    'start' => $now->copy()->subYear()->startOfYear()->format('Y-m-d'),
                    'end' => $now->copy()->subYear()->endOfYear()->format('Y-m-d'),
                ];
            case 'custom':
                return [
                    'start' => $customStart,
                    'end' => $customEnd,
                ];
            default:
                return ['start' => null, 'end' => null];
        }
    }

    /**
     * Get maximum number of installments (for query optimization)
     */
    private function getMaxInstallments()
    {
        return 48; // Maximum months for installments
    }

    /**
     * Get category label for expenses
     */
    private function getCategoryLabel($category)
    {
        $categories = [
            'food' => 'Alimentos',
            'transport' => 'Transporte',
            'utilities' => 'Servicios',
            'supplies' => 'Suministros',
            'maintenance' => 'Mantenimiento',
            'marketing' => 'Marketing',
            'salaries' => 'Salarios',
            'other' => 'Otros',
        ];

        return $categories[$category] ?? $category;
    }

    public function index(Request $request)
    {
        // Only show income transactions
        $transactions = Transaction::where('user_id', $request->user()->id)
            ->where('type', 'income')
            ->with(['account', 'category', 'merchant'])
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Get recurring rules for income
        $recurringRules = \App\Models\RecurringRule::where('user_id', $request->user()->id)
            ->where('type', 'income')
            ->where('is_active', true)
            ->with(['account', 'category'])
            ->orderBy('next_date', 'desc')
            ->get()
            ->map(function($rule) {
                return [
                    'id' => $rule->id,
                    'date' => $rule->next_date,
                    'description' => $rule->name . ' (Recurrente)',
                    'amount' => $rule->amount,
                    'account' => $rule->account,
                    'category' => $rule->category,
                    'merchant' => $rule->merchant,
                    'notes' => "Próxima: {$rule->next_date->format('d/m/Y')} - Frecuencia: " . $this->getFrequencyLabel($rule->frequency),
                    'is_recurring_rule' => true,
                    'recurring_rule_id' => $rule->id,
                    'frequency' => $rule->frequency,
                    'next_date' => $rule->next_date,
                ];
            });

        // Merge transactions with recurring rules
        $allTransactions = $transactions->concat($recurringRules)->sortByDesc('date')->values();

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
            'transactions' => $allTransactions,
            'accounts' => $accounts,
            'categories' => $categories,
            'merchants' => $merchants,
        ]);
    }

    private function getFrequencyLabel($frequency)
    {
        return match($frequency) {
            'daily' => 'Diario',
            'weekly' => 'Semanal',
            'monthly' => 'Mensual',
            'yearly' => 'Anual',
            default => $frequency,
        };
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
            'is_recurring' => 'nullable|boolean',
            'recurring_name' => 'nullable|string|max:255',
            'frequency' => 'nullable|in:daily,weekly,monthly,yearly',
            'interval' => 'nullable|integer|min:1|max:12',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'auto_create' => 'nullable|boolean',
        ]);

        // Check if this is a recurring income
        if ($validated['is_recurring'] ?? false) {
            // Validate required fields for recurring
            if (empty($validated['recurring_name'])) {
                return back()->withErrors(['recurring_name' => 'El nombre de la recurrencia es requerido.'])->withInput();
            }
            if (empty($validated['frequency'])) {
                return back()->withErrors(['frequency' => 'La frecuencia es requerida.'])->withInput();
            }
            if (empty($validated['start_date'])) {
                return back()->withErrors(['start_date' => 'La fecha de inicio es requerida.'])->withInput();
            }

            // Create recurring rule
            $recurringRule = \App\Models\RecurringRule::create([
                'user_id' => $request->user()->id,
                'account_id' => $validated['account_id'],
                'category_id' => $validated['category_id'] ?? null,
                'merchant_id' => $validated['merchant_id'] ?? null,
                'name' => $validated['recurring_name'],
                'description' => $validated['description'] ?? null,
                'amount' => $validated['amount'],
                'currency' => $validated['currency'],
                'type' => 'income',
                'frequency' => $validated['frequency'],
                'interval' => $validated['interval'] ?? 1,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'next_date' => $validated['start_date'],
                'is_active' => true,
                'auto_create' => $validated['auto_create'] ?? true,
            ]);

            // Generate first transaction if the start date is today or in the past
            if (\Carbon\Carbon::parse($validated['start_date'])->lte(now())) {
                $recurringRule->generateNextTransaction();
            }

            return redirect()->route('income.index')->with('success', 'Ingreso recurrente creado exitosamente. Se generará automáticamente según la configuración.');
        }

        // Regular one-time income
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

        // Update account balance (add payment/deposit)
        $account = Account::find($validated['account_id']);
        $account->addPayment($validated['amount']);

        return redirect()->route('income.index')->with('success', 'Ingreso creado exitosamente');
    }

    public function update(Request $request, Transaction $income)
    {
        // Check ownership
        if ($income->user_id !== $request->user()->id) {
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
        $oldAccount = Account::find($income->account_id);
        $oldAccount->removePayment($income->amount);

        // Update transaction (keep type as income)
        $validated['type'] = 'income';
        $income->update($validated);

        // Apply new income to account balance
        $newAccount = Account::find($validated['account_id']);
        $newAccount->addPayment($validated['amount']);

        return redirect()->route('income.index')->with('success', 'Ingreso actualizado exitosamente');
    }

    public function destroy(Request $request, Transaction $income)
    {
        // Check ownership
        if ($income->user_id !== $request->user()->id) {
            abort(403);
        }

        // Revert income from account balance
        $account = Account::find($income->account_id);
        $account->removePayment($income->amount);

        $income->delete();

        return redirect()->route('income.index')->with('success', 'Ingreso eliminado exitosamente');
    }
}
