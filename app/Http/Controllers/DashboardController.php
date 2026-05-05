<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\Expense;
use App\Models\Budget;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Handle date filters
        $filter = $request->get('filter', 'current_month');
        $startDate = null;
        $endDate = null;

        switch ($filter) {
            case 'current_month':
                $startDate = now()->startOfMonth();
                $endDate = now()->endOfMonth();
                break;
            case 'last_month':
                $startDate = now()->subMonth()->startOfMonth();
                $endDate = now()->subMonth()->endOfMonth();
                break;
            case 'current_year':
                $startDate = now()->startOfYear();
                $endDate = now()->endOfYear();
                break;
            case 'last_year':
                $startDate = now()->subYear()->startOfYear();
                $endDate = now()->subYear()->endOfYear();
                break;
            case 'custom_month':
                $year = $request->get('year', now()->year);
                $month = $request->get('month', now()->month);
                $startDate = \Carbon\Carbon::create($year, $month, 1)->startOfMonth();
                $endDate = $startDate->copy()->endOfMonth();
                break;
            default:
                $startDate = now()->startOfMonth();
                $endDate = now()->endOfMonth();
        }

        $currentMonth = $startDate;
        $currentMonthEnd = $endDate;

        // Get total balance from all accounts (for debit/cash: current_balance, for credit: available credit)
        $accounts = Account::where('user_id', $user->id)
            ->where('is_active', true)
            ->where('exclude_from_totals', false)
            ->get();

        $totalBalance = $accounts->sum(function ($account) {
            if ($account->type === 'credit') {
                // Para tarjetas de crédito, sumamos el crédito disponible
                return ($account->credit_limit ?? 0) - ($account->credit_used ?? 0);
            }
            // Para débito/efectivo, sumamos el saldo actual
            return $account->current_balance ?? 0;
        });

        // Get month expenses (from expenses table)
        // Para gastos normales: solo los que caen en el periodo
        // Para MSI: todos los MSI que tengan al menos una mensualidad en el periodo
        $normalExpenses = Expense::where('user_id', $user->id)
            ->whereBetween('expense_date', [$currentMonth, $currentMonthEnd])
            ->where(function ($query) {
                $query->where('is_installment', false)
                      ->orWhereNull('is_installment');
            })
            ->get();

        // Obtener todos los gastos MSI activos
        $msiExpenses = Expense::where('user_id', $user->id)
            ->where('is_installment', true)
            ->get();

        $monthExpenses = $normalExpenses->sum('amount');

        // Calcular MSI que tienen mensualidades en este periodo
        $monthExpenses += $msiExpenses->sum(function ($expense) use ($currentMonth, $currentMonthEnd) {
            $startDate = \Carbon\Carbon::parse($expense->installment_start_date);
            $installmentsPaidInPeriod = 0;

            // Iterar sobre cada mensualidad para ver si cae en el periodo actual
            for ($i = 0; $i < $expense->installments_total; $i++) {
                $installmentDate = $startDate->copy()->addMonths($i);

                if ($installmentDate->between($currentMonth, $currentMonthEnd)) {
                    $installmentsPaidInPeriod++;
                }
            }

            return $expense->installment_amount * $installmentsPaidInPeriod;
        });

        // Get month income (from transactions)
        $monthIncome = Transaction::where('user_id', $user->id)
            ->where('type', 'income')
            ->whereBetween('date', [$currentMonth, $currentMonthEnd])
            ->sum('amount');

        // Add recurring income for the period
        $recurringIncome = $this->calculateRecurringIncome($user->id, $currentMonth, $currentMonthEnd);
        $monthIncome += $recurringIncome;

        // Calculate budget usage
        $totalBudget = Budget::where('user_id', $user->id)
            ->where('is_active', true)
            ->sum('amount');

        $budgetUsed = $totalBudget > 0
            ? round(($monthExpenses / $totalBudget) * 100, 1)
            : 0;

        // Get top 5 categories by expense (from expenses table)
        // Agrupar por categoría considerando MSI correctamente
        $expensesByCategory = Expense::where('user_id', $user->id)
            ->whereBetween('expense_date', [$currentMonth, $currentMonthEnd])
            ->get()
            ->groupBy('category')
            ->map(function ($categoryExpenses) use ($currentMonth, $currentMonthEnd) {
                return $categoryExpenses->sum(function ($expense) use ($currentMonth, $currentMonthEnd) {
                    if (!$expense->is_installment) {
                        return $expense->amount;
                    }

                    // Para MSI: solo contar mensualidades que caen en este periodo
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
            })
            ->sortDesc()
            ->take(5);

        $categoryColors = [
            'food' => '#10b981',
            'transport' => '#3b82f6',
            'utilities' => '#f59e0b',
            'supplies' => '#8b5cf6',
            'maintenance' => '#ef4444',
            'marketing' => '#ec4899',
            'salaries' => '#14b8a6',
            'other' => '#6b7280',
        ];

        $categoryLabels = [
            'food' => 'Alimentos',
            'transport' => 'Transporte',
            'utilities' => 'Servicios',
            'supplies' => 'Suministros',
            'maintenance' => 'Mantenimiento',
            'marketing' => 'Marketing',
            'salaries' => 'Salarios',
            'other' => 'Otros',
        ];

        $topCategories = $expensesByCategory->map(function ($total, $category) use ($categoryColors, $categoryLabels) {
            return [
                'id' => $category,
                'name' => $categoryLabels[$category] ?? 'Otros',
                'color' => $categoryColors[$category] ?? '#6b7280',
                'total' => (float) $total,
            ];
        })->values();

        // Get recent transactions (combine expenses and income)
        $categoryLabels = [
            'food' => 'Alimentos',
            'transport' => 'Transporte',
            'utilities' => 'Servicios',
            'supplies' => 'Suministros',
            'maintenance' => 'Mantenimiento',
            'marketing' => 'Marketing',
            'salaries' => 'Salarios',
            'other' => 'Otros',
        ];

        $recentExpenses = Expense::where('user_id', $user->id)
            ->orderBy('expense_date', 'desc')
            ->take(10)
            ->get()
            ->map(function ($expense) use ($categoryLabels) {
                $displayAmount = $expense->amount;
                $description = $expense->description;

                // Para MSI, mostrar información adicional
                if ($expense->is_installment) {
                    $description .= sprintf(
                        ' (%d/%d MSI - $%s/mes)',
                        $expense->installments_paid,
                        $expense->installments_total,
                        number_format($expense->installment_amount, 2)
                    );
                }

                return [
                    'id' => 'expense-' . $expense->id,
                    'date' => $expense->expense_date,
                    'description' => $description,
                    'amount' => $displayAmount,
                    'type' => 'expense',
                    'category' => [
                        'name' => $categoryLabels[$expense->category] ?? 'Otros',
                        'color' => '#ef4444',
                    ],
                    'account' => null,
                ];
            });

        $recentIncome = Transaction::where('user_id', $user->id)
            ->where('type', 'income')
            ->with(['category', 'account'])
            ->orderBy('date', 'desc')
            ->take(10)
            ->get()
            ->map(function ($transaction) {
                return [
                    'id' => 'income-' . $transaction->id,
                    'date' => $transaction->date,
                    'description' => $transaction->description,
                    'amount' => $transaction->amount,
                    'type' => 'income',
                    'category' => $transaction->category ? [
                        'name' => $transaction->category->name,
                        'color' => $transaction->category->color ?? '#10b981',
                    ] : null,
                    'account' => $transaction->account ? [
                        'name' => $transaction->account->name,
                    ] : null,
                ];
            });

        // Combine and sort by date
        $recentTransactions = collect($recentExpenses)
            ->merge($recentIncome)
            ->sortByDesc('date')
            ->take(10)
            ->values();

        // Get all active accounts with calculated available amounts
        $accountsForDisplay = Account::where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($account) {
                return [
                    'id' => $account->id,
                    'name' => $account->name,
                    'type' => $account->type,
                    'current_balance' => $account->current_balance,
                    'credit_limit' => $account->credit_limit,
                    'credit_used' => $account->credit_used,
                    'available_amount' => $account->getAvailableAmount(),
                    'color' => $account->color,
                    'icon' => $account->icon,
                    'card_last_four' => $account->card_last_four,
                    'bank_name' => $account->bank_name,
                ];
            });

        // Get expenses vs income comparison data
        // Group by month if viewing year data, otherwise by day
        $isYearView = $filter === 'current_year' || $filter === 'last_year';

        if ($isYearView) {
            // Monthly comparison
            $normalExpenses = Expense::where('user_id', $user->id)
                ->whereBetween('expense_date', [$startDate, $endDate])
                ->where(function ($query) {
                    $query->where('is_installment', false)
                          ->orWhereNull('is_installment');
                })
                ->get();

            // Obtener TODOS los gastos MSI (no filtrar por expense_date)
            $msiExpenses = Expense::where('user_id', $user->id)
                ->where('is_installment', true)
                ->get();

            $expensesByPeriod = [];

            // Agregar gastos normales
            foreach ($normalExpenses as $expense) {
                $month = (int) $expense->expense_date->format('n');
                $expensesByPeriod[$month] = ($expensesByPeriod[$month] ?? 0) + $expense->amount;
            }

            // Agregar mensualidades MSI que caen en el periodo
            foreach ($msiExpenses as $expense) {
                $installmentStartDate = \Carbon\Carbon::parse($expense->installment_start_date);
                for ($i = 0; $i < $expense->installments_total; $i++) {
                    $installmentDate = $installmentStartDate->copy()->addMonths($i);

                    if ($installmentDate->between($startDate, $endDate)) {
                        $installmentMonth = (int) $installmentDate->format('n');
                        $expensesByPeriod[$installmentMonth] = ($expensesByPeriod[$installmentMonth] ?? 0) + $expense->installment_amount;
                    }
                }
            }

            $incomeByPeriod = Transaction::where('user_id', $user->id)
                ->where('type', 'income')
                ->whereBetween('date', [$startDate, $endDate])
                ->selectRaw('MONTH(date) as period, SUM(amount) as total')
                ->groupBy('period')
                ->pluck('total', 'period');

            $labels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            $expensesData = [];
            $incomeData = [];

            // Calculate recurring income for each month
            $recurringRules = \App\Models\RecurringRule::where('user_id', $user->id)
                ->where('type', 'income')
                ->where('is_active', true)
                ->get();

            for ($i = 1; $i <= 12; $i++) {
                $monthStart = \Carbon\Carbon::create($startDate->year, $i, 1)->startOfMonth();
                $monthEnd = $monthStart->copy()->endOfMonth();

                // Add recurring income for this month
                $recurringIncomeForMonth = 0;
                foreach ($recurringRules as $rule) {
                    $occurrences = $this->countOccurrencesInPeriod(
                        $rule->start_date,
                        $rule->end_date,
                        $rule->frequency,
                        $rule->interval ?? 1,
                        $monthStart,
                        $monthEnd
                    );
                    $recurringIncomeForMonth += $occurrences * $rule->amount;
                }

                $expensesData[] = (float) ($expensesByPeriod[$i] ?? 0);
                $incomeData[] = (float) (($incomeByPeriod[$i] ?? 0) + $recurringIncomeForMonth);
            }
        } else {
            // Daily/Weekly comparison - get last 7 days or date range
            $days = $startDate->diffInDays($endDate);

            if ($days <= 31) {
                // Daily view
                $normalExpenses = Expense::where('user_id', $user->id)
                    ->whereBetween('expense_date', [$startDate, $endDate])
                    ->where(function ($query) {
                        $query->where('is_installment', false)
                              ->orWhereNull('is_installment');
                    })
                    ->get();

                // Obtener TODOS los gastos MSI
                $msiExpenses = Expense::where('user_id', $user->id)
                    ->where('is_installment', true)
                    ->get();

                $expensesByPeriod = [];

                // Agregar gastos normales
                foreach ($normalExpenses as $expense) {
                    $dateKey = $expense->expense_date->format('Y-m-d');
                    $expensesByPeriod[$dateKey] = ($expensesByPeriod[$dateKey] ?? 0) + $expense->amount;
                }

                // Agregar mensualidades MSI que caen en el periodo
                foreach ($msiExpenses as $expense) {
                    $installmentStartDate = \Carbon\Carbon::parse($expense->installment_start_date);
                    for ($i = 0; $i < $expense->installments_total; $i++) {
                        $installmentDate = $installmentStartDate->copy()->addMonths($i);
                        if ($installmentDate->between($startDate, $endDate)) {
                            $dateKey = $installmentDate->format('Y-m-d');
                            $expensesByPeriod[$dateKey] = ($expensesByPeriod[$dateKey] ?? 0) + $expense->installment_amount;
                        }
                    }
                }

                $incomeByPeriod = Transaction::where('user_id', $user->id)
                    ->where('type', 'income')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->selectRaw('DATE(date) as period, SUM(amount) as total')
                    ->groupBy('period')
                    ->pluck('total', 'period');

                // Get recurring rules for income calculation
                $recurringRules = \App\Models\RecurringRule::where('user_id', $user->id)
                    ->where('type', 'income')
                    ->where('is_active', true)
                    ->get();

                $labels = [];
                $expensesData = [];
                $incomeData = [];

                $currentDate = $startDate->copy();
                while ($currentDate <= $endDate) {
                    $dateStr = $currentDate->format('Y-m-d');
                    $labels[] = $currentDate->format('d/m');
                    $expensesData[] = (float) ($expensesByPeriod[$dateStr] ?? 0);

                    // Calculate recurring income for this specific day
                    $dayStart = $currentDate->copy()->startOfDay();
                    $dayEnd = $currentDate->copy()->endOfDay();
                    $recurringIncomeForDay = 0;
                    foreach ($recurringRules as $rule) {
                        $occurrences = $this->countOccurrencesInPeriod(
                            $rule->start_date,
                            $rule->end_date,
                            $rule->frequency,
                            $rule->interval ?? 1,
                            $dayStart,
                            $dayEnd
                        );
                        $recurringIncomeForDay += $occurrences * $rule->amount;
                    }

                    $incomeData[] = (float) (($incomeByPeriod[$dateStr] ?? 0) + $recurringIncomeForDay);
                    $currentDate->addDay();
                }
            } else {
                // Weekly view for longer periods
                $normalExpenses = Expense::where('user_id', $user->id)
                    ->whereBetween('expense_date', [$startDate, $endDate])
                    ->where(function ($query) {
                        $query->where('is_installment', false)
                              ->orWhereNull('is_installment');
                    })
                    ->get();

                // Obtener TODOS los gastos MSI
                $msiExpenses = Expense::where('user_id', $user->id)
                    ->where('is_installment', true)
                    ->get();

                $expensesByPeriod = [];

                // Agregar gastos normales
                foreach ($normalExpenses as $expense) {
                    $week = (int) $expense->expense_date->format('W');
                    $expensesByPeriod[$week] = ($expensesByPeriod[$week] ?? 0) + $expense->amount;
                }

                // Agregar mensualidades MSI que caen en el periodo
                foreach ($msiExpenses as $expense) {
                    $installmentStartDate = \Carbon\Carbon::parse($expense->installment_start_date);
                    for ($i = 0; $i < $expense->installments_total; $i++) {
                        $installmentDate = $installmentStartDate->copy()->addMonths($i);
                        if ($installmentDate->between($startDate, $endDate)) {
                            $week = (int) $installmentDate->format('W');
                            $expensesByPeriod[$week] = ($expensesByPeriod[$week] ?? 0) + $expense->installment_amount;
                        }
                    }
                }

                $incomeByPeriod = Transaction::where('user_id', $user->id)
                    ->where('type', 'income')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->selectRaw('WEEK(date) as period, SUM(amount) as total')
                    ->groupBy('period')
                    ->pluck('total', 'period');

                // Get recurring rules for income calculation
                $recurringRules = \App\Models\RecurringRule::where('user_id', $user->id)
                    ->where('type', 'income')
                    ->where('is_active', true)
                    ->get();

                $labels = [];
                $expensesData = [];
                $incomeData = [];

                $startWeek = (int) $startDate->format('W');
                $endWeek = (int) $endDate->format('W');

                for ($i = $startWeek; $i <= $endWeek; $i++) {
                    $labels[] = "Sem $i";
                    $expensesData[] = (float) ($expensesByPeriod[$i] ?? 0);

                    // Calculate week start and end dates
                    $weekStart = \Carbon\Carbon::now()->setISODate($startDate->year, $i)->startOfWeek();
                    $weekEnd = $weekStart->copy()->endOfWeek();

                    // Calculate recurring income for this week
                    $recurringIncomeForWeek = 0;
                    foreach ($recurringRules as $rule) {
                        $occurrences = $this->countOccurrencesInPeriod(
                            $rule->start_date,
                            $rule->end_date,
                            $rule->frequency,
                            $rule->interval ?? 1,
                            $weekStart,
                            $weekEnd
                        );
                        $recurringIncomeForWeek += $occurrences * $rule->amount;
                    }

                    $incomeData[] = (float) (($incomeByPeriod[$i] ?? 0) + $recurringIncomeForWeek);
                }
            }
        }

        $comparisonChart = [
            'labels' => $labels,
            'expenses' => $expensesData,
            'income' => $incomeData,
        ];

        return Inertia::render('Dashboard', [
            'stats' => [
                'totalBalance' => (float) $totalBalance,
                'monthExpenses' => (float) $monthExpenses,
                'monthIncome' => (float) $monthIncome,
                'budgetUsed' => $budgetUsed,
            ],
            'topCategories' => $topCategories,
            'recentTransactions' => $recentTransactions,
            'accounts' => $accountsForDisplay,
            'comparisonChart' => $comparisonChart,
        ]);
    }

    /**
     * Calculate recurring income that should be counted in the given period
     */
    private function calculateRecurringIncome($userId, $startDate, $endDate)
    {
        $recurringRules = \App\Models\RecurringRule::where('user_id', $userId)
            ->where('type', 'income')
            ->where('is_active', true)
            ->get();

        $totalRecurringIncome = 0;

        foreach ($recurringRules as $rule) {
            $occurrencesInPeriod = $this->countOccurrencesInPeriod(
                $rule->start_date,
                $rule->end_date,
                $rule->frequency,
                $rule->interval ?? 1,
                $startDate,
                $endDate
            );

            $totalRecurringIncome += $occurrencesInPeriod * $rule->amount;
        }

        return $totalRecurringIncome;
    }

    /**
     * Count how many occurrences of a recurring rule fall within a period
     */
    private function countOccurrencesInPeriod($ruleStart, $ruleEnd, $frequency, $interval, $periodStart, $periodEnd)
    {
        $ruleStart = \Carbon\Carbon::parse($ruleStart);
        $ruleEnd = $ruleEnd ? \Carbon\Carbon::parse($ruleEnd) : null;
        $periodStart = \Carbon\Carbon::parse($periodStart);
        $periodEnd = \Carbon\Carbon::parse($periodEnd);

        $count = 0;
        $currentDate = $ruleStart->copy();
        $maxIterations = 1000; // Safety limit
        $iterations = 0;

        while ($currentDate <= $periodEnd && $iterations < $maxIterations) {
            $iterations++;

            // Check if this occurrence is within the period
            if ($currentDate >= $periodStart && $currentDate <= $periodEnd) {
                $count++;
            }

            // Check if we've passed the rule end date
            if ($ruleEnd && $currentDate > $ruleEnd) {
                break;
            }

            // Move to next occurrence
            switch ($frequency) {
                case 'daily':
                    $currentDate->addDays($interval);
                    break;
                case 'weekly':
                    $currentDate->addWeeks($interval);
                    break;
                case 'monthly':
                    $currentDate->addMonths($interval);
                    break;
                case 'yearly':
                    $currentDate->addYears($interval);
                    break;
            }

            // If we haven't reached the period start yet, skip ahead
            if ($currentDate < $periodStart) {
                continue;
            }

            // If we've passed the period end, stop
            if ($currentDate > $periodEnd) {
                break;
            }
        }

        return $count;
    }
}
