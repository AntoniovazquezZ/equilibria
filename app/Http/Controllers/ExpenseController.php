<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Get filter parameters
        $filter = $request->get('filter', 'current_month');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        // Calculate date range based on filter
        $dateRange = $this->getDateRange($filter, $startDate, $endDate);

        // Get expenses with filter
        $expenseQuery = Expense::with(['user', 'account'])
            ->where('user_id', $request->user()->id);

        // Get all expenses and filter by date (including MSI logic)
        $allExpenses = $expenseQuery->get()->filter(function ($expense) use ($dateRange) {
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
        });

        $expenses = $allExpenses->sortByDesc('created_at')->values()->map(function ($expense) {
                return [
                    'id' => $expense->id,
                    'description' => $expense->description,
                    'category' => $expense->category,
                    'amount' => $expense->amount,
                    'expense_date' => $expense->expense_date->format('Y-m-d'),
                    'payment_method' => $expense->payment_method,
                    'notes' => $expense->notes,
                    'status' => $expense->status,
                    'account_id' => $expense->account_id,
                    'account' => $expense->account ? [
                        'id' => $expense->account->id,
                        'name' => $expense->account->name,
                        'type' => $expense->account->type,
                    ] : null,
                    'user' => [
                        'id' => $expense->user->id,
                        'name' => $expense->user->name,
                    ],
                    // MSI fields
                    'is_installment' => $expense->is_installment,
                    'installments_total' => $expense->installments_total,
                    'installments_paid' => $expense->installments_paid,
                    'installment_amount' => $expense->installment_amount,
                    'installment_start_date' => $expense->installment_start_date?->format('Y-m-d'),
                    'next_installment_date' => $expense->next_installment_date?->format('Y-m-d'),
                    'remaining_installments' => $expense->getRemainingInstallments(),
                    'remaining_amount' => $expense->getRemainingAmount(),
                    'is_fully_paid' => $expense->isFullyPaid(),
                    'created_at' => $expense->created_at->format('Y-m-d H:i:s'),
                ];
            });

        // Get active accounts for the dropdown
        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Calculate totals using the filtered date range
        $currentMonth = $dateRange['start'] ? \Carbon\Carbon::parse($dateRange['start']) : now()->startOfMonth();
        $currentMonthEnd = $dateRange['end'] ? \Carbon\Carbon::parse($dateRange['end']) : now()->endOfMonth();

        $allExpensesForTotals = $allExpenses;

        // Total general: SUMA DE TODOS LOS MONTOS (sin importar fecha, incluye MSI completos)
        $totalAmount = $allExpensesForTotals->sum('amount');

        // Total del mes: Solo gastos de este mes (normales de este mes + mensualidades MSI que caen este mes)
        $monthTotal = $allExpensesForTotals->sum(function ($expense) use ($currentMonth, $currentMonthEnd) {
            if (!$expense->is_installment) {
                // Gasto normal: solo si la fecha está en este mes
                if ($expense->expense_date->between($currentMonth, $currentMonthEnd)) {
                    return $expense->amount;
                }
                return 0;
            }

            // MSI: solo mensualidades que caen en este mes
            $startDate = \Carbon\Carbon::parse($expense->installment_start_date);
            $installmentsPaidInPeriod = 0;

            for ($i = 0; $i < $expense->installments_total; $i++) {
                $installmentDate = $startDate->copy()->addMonths($i);
                if ($installmentDate->between($currentMonth, $currentMonthEnd)) {
                    $installmentsPaidInPeriod++;
                }
            }

            return $expense->installment_amount * $installmentsPaidInPeriod;
        });

        // Totales por tarjeta
        $cardTotals = [];
        foreach ($accounts as $account) {
            $accountExpenses = $allExpenses->where('account_id', $account->id);

            // Total general de esta tarjeta: TODOS los gastos (sin importar fecha)
            $cardTotalAmount = $accountExpenses->sum('amount');

            // Total del mes de esta tarjeta: solo gastos de este mes
            $cardMonthTotal = $accountExpenses->sum(function ($expense) use ($currentMonth, $currentMonthEnd) {
                if (!$expense->is_installment) {
                    // Gasto normal: solo si está en este mes
                    if ($expense->expense_date->between($currentMonth, $currentMonthEnd)) {
                        return $expense->amount;
                    }
                    return 0;
                }

                // MSI: solo mensualidades que caen en este mes
                $startDate = \Carbon\Carbon::parse($expense->installment_start_date);
                $installmentsPaidInPeriod = 0;

                for ($i = 0; $i < $expense->installments_total; $i++) {
                    $installmentDate = $startDate->copy()->addMonths($i);
                    if ($installmentDate->between($currentMonth, $currentMonthEnd)) {
                        $installmentsPaidInPeriod++;
                    }
                }

                return $expense->installment_amount * $installmentsPaidInPeriod;
            });

            // Solo agregar tarjetas que tienen gastos
            if ($cardTotalAmount > 0) {
                $cardTotals[] = [
                    'account_id' => $account->id,
                    'account_name' => $account->name,
                    'account_type' => $account->type,
                    'card_last_four' => $account->card_last_four,
                    'total_amount' => (float) $cardTotalAmount,
                    'month_total' => (float) $cardMonthTotal,
                ];
            }
        }

        // Debug
        Log::info('Card Totals Debug', [
            'accounts_count' => $accounts->count(),
            'expenses_count' => $allExpenses->count(),
            'card_totals_count' => count($cardTotals),
            'cardTotals' => $cardTotals,
        ]);

        return Inertia::render('Expenses/Index', [
            'expenses' => $expenses,
            'accounts' => $accounts,
            'totals' => [
                'total_amount' => (float) $totalAmount,
                'month_total' => (float) $monthTotal,
            ],
            'cardTotals' => $cardTotals,
            'currentFilter' => $filter,
            'dateRange' => $dateRange,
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
            case 'all':
                return ['start' => null, 'end' => null];
            default:
                return [
                    'start' => $now->copy()->startOfMonth()->format('Y-m-d'),
                    'end' => $now->copy()->endOfMonth()->format('Y-m-d'),
                ];
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'description' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'required|date',
            'payment_method' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'required|in:pending,approved,rejected',
            'account_id' => 'nullable|exists:accounts,id',
            'is_installment' => 'boolean',
            'installments_total' => 'nullable|integer|min:1|max:48',
            'installment_start_date' => 'nullable|date',
        ]);

        $validated['user_id'] = auth()->id();

        // Calculate installment details if it's a MSI purchase
        if ($validated['is_installment'] ?? false) {
            $validated['installment_amount'] = $validated['amount'] / $validated['installments_total'];

            // Calcular cuántos meses han pasado desde la fecha de inicio hasta hoy
            $startDate = \Carbon\Carbon::parse($validated['installment_start_date'] ?? now());
            $today = \Carbon\Carbon::now();

            // Calcular meses transcurridos (incluyendo el mes actual si ya pasó la fecha de inicio)
            $monthsPassed = 0;
            if ($today->greaterThanOrEqualTo($startDate)) {
                $monthsPassed = $startDate->diffInMonths($today) + 1; // +1 para incluir el mes actual
            }

            // No puede haber pagado más meses que el total
            $monthsPassed = min($monthsPassed, $validated['installments_total']);

            $validated['installments_paid'] = $monthsPassed;

            // Calcular la próxima fecha de pago (un mes después del último mes pagado)
            if ($monthsPassed < $validated['installments_total']) {
                $validated['next_installment_date'] = $startDate->copy()->addMonths($monthsPassed);
            } else {
                $validated['next_installment_date'] = null; // Ya está completamente pagado
            }
        }

        $expense = Expense::create($validated);

        // Update card balance if account is provided
        if ($validated['account_id']) {
            $account = Account::find($validated['account_id']);
            if ($expense->is_installment) {
                // Cobra TODOS los meses que ya han pasado
                $monthsToPay = $expense->installments_paid;
                $totalToCharge = $expense->installment_amount * $monthsToPay;
                $account->addCharge($totalToCharge);
            } else {
                // Cobra el monto total
                $account->addCharge($validated['amount']);
            }
        }

        return redirect()->route('expenses.index')->with('success', 'Gasto creado exitosamente');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Expense $expense)
    {
        // Check ownership
        if ($expense->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'description' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'required|date',
            'payment_method' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'required|in:pending,approved,rejected',
            'account_id' => 'nullable|exists:accounts,id',
            'is_installment' => 'boolean',
            'installments_total' => 'nullable|integer|min:1|max:48',
            'installment_start_date' => 'nullable|date',
        ]);

        // Revert old charge from old account
        if ($expense->account_id) {
            $oldAccount = Account::find($expense->account_id);

            // Si era MSI, revertir solo lo que se había cobrado
            if ($expense->is_installment) {
                $oldTotalCharged = $expense->installment_amount * $expense->installments_paid;
                $oldAccount->removeCharge($oldTotalCharged);
            } else {
                $oldAccount->removeCharge($expense->amount);
            }
        }

        // Calculate installment details if it's a MSI purchase
        if ($validated['is_installment'] ?? false) {
            $validated['installment_amount'] = $validated['amount'] / $validated['installments_total'];

            // Calcular cuántos meses han pasado desde la fecha de inicio hasta hoy
            $startDate = \Carbon\Carbon::parse($validated['installment_start_date'] ?? now());
            $today = \Carbon\Carbon::now();

            // Calcular meses transcurridos (incluyendo el mes actual si ya pasó la fecha de inicio)
            $monthsPassed = 0;
            if ($today->greaterThanOrEqualTo($startDate)) {
                $monthsPassed = $startDate->diffInMonths($today) + 1; // +1 para incluir el mes actual
            }

            // No puede haber pagado más meses que el total
            $monthsPassed = min($monthsPassed, $validated['installments_total']);

            $validated['installments_paid'] = $monthsPassed;

            // Calcular la próxima fecha de pago (un mes después del último mes pagado)
            if ($monthsPassed < $validated['installments_total']) {
                $validated['next_installment_date'] = $startDate->copy()->addMonths($monthsPassed);
            } else {
                $validated['next_installment_date'] = null; // Ya está completamente pagado
            }
        } else {
            // Si se cambia de MSI a normal, limpiar campos de MSI
            $validated['is_installment'] = false;
            $validated['installments_total'] = null;
            $validated['installments_paid'] = 0;
            $validated['installment_amount'] = null;
            $validated['installment_start_date'] = null;
            $validated['next_installment_date'] = null;
        }

        // Update expense
        $expense->update($validated);

        // Apply new charge to new account
        if ($validated['account_id']) {
            $newAccount = Account::find($validated['account_id']);

            if ($expense->is_installment) {
                // Cobra TODOS los meses que ya han pasado
                $monthsToPay = $expense->installments_paid;
                $totalToCharge = $expense->installment_amount * $monthsToPay;
                $newAccount->addCharge($totalToCharge);
            } else {
                // Cobra el monto total
                $newAccount->addCharge($validated['amount']);
            }
        }

        return redirect()->route('expenses.index')->with('success', 'Gasto actualizado exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Expense $expense)
    {
        // Check ownership
        if ($expense->user_id !== $request->user()->id) {
            abort(403);
        }

        // Revert charge from account
        if ($expense->account_id) {
            $account = Account::find($expense->account_id);
            $account->removeCharge($expense->amount);
        }

        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Gasto eliminado exitosamente');
    }
}
