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
            case 'custom':
                $startDate = $request->get('start_date')
                    ? \Carbon\Carbon::parse($request->get('start_date'))->startOfDay()
                    : now()->startOfMonth();
                $endDate = $request->get('end_date')
                    ? \Carbon\Carbon::parse($request->get('end_date'))->endOfDay()
                    : now()->endOfMonth();
                break;
            default:
                $startDate = now()->startOfMonth();
                $endDate = now()->endOfMonth();
        }

        $currentMonth = $startDate;
        $currentMonthEnd = $endDate;

        // Get total balance from all accounts
        $totalBalance = Account::where('user_id', $user->id)
            ->where('is_active', true)
            ->where('exclude_from_totals', false)
            ->sum('current_balance');

        // Get month expenses (from expenses table)
        $monthExpenses = Expense::where('user_id', $user->id)
            ->whereBetween('expense_date', [$currentMonth, $currentMonthEnd])
            ->sum('amount');

        // Get month income
        $monthIncome = Transaction::where('user_id', $user->id)
            ->where('type', 'income')
            ->whereBetween('date', [$currentMonth, $currentMonthEnd])
            ->sum('amount');

        // Calculate budget usage
        $totalBudget = Budget::where('user_id', $user->id)
            ->where('is_active', true)
            ->sum('amount');

        $budgetUsed = $totalBudget > 0
            ? round(($monthExpenses / $totalBudget) * 100, 1)
            : 0;

        // Get top 5 categories by expense (from expenses table)
        $topCategories = Expense::where('user_id', $user->id)
            ->whereBetween('expense_date', [$currentMonth, $currentMonthEnd])
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->take(5)
            ->get()
            ->map(function ($expense) {
                // Map category names to colors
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

                return [
                    'id' => $expense->category,
                    'name' => $categoryLabels[$expense->category] ?? 'Otros',
                    'color' => $categoryColors[$expense->category] ?? '#6b7280',
                    'total' => (float) $expense->total,
                ];
            });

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
                return [
                    'id' => 'expense-' . $expense->id,
                    'date' => $expense->expense_date,
                    'description' => $expense->description,
                    'amount' => $expense->amount,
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

        // Get all active accounts
        $accounts = Account::where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('created_at', 'asc')
            ->get();

        // Get expenses vs income comparison data
        // Group by month if viewing year data, otherwise by day
        $isYearView = $filter === 'current_year' || $filter === 'last_year';

        if ($isYearView) {
            // Monthly comparison
            $expensesByPeriod = Expense::where('user_id', $user->id)
                ->whereBetween('expense_date', [$startDate, $endDate])
                ->selectRaw('MONTH(expense_date) as period, SUM(amount) as total')
                ->groupBy('period')
                ->pluck('total', 'period');

            $incomeByPeriod = Transaction::where('user_id', $user->id)
                ->where('type', 'income')
                ->whereBetween('date', [$startDate, $endDate])
                ->selectRaw('MONTH(date) as period, SUM(amount) as total')
                ->groupBy('period')
                ->pluck('total', 'period');

            $labels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            $expensesData = [];
            $incomeData = [];

            for ($i = 1; $i <= 12; $i++) {
                $expensesData[] = (float) ($expensesByPeriod[$i] ?? 0);
                $incomeData[] = (float) ($incomeByPeriod[$i] ?? 0);
            }
        } else {
            // Daily/Weekly comparison - get last 7 days or date range
            $days = $startDate->diffInDays($endDate);

            if ($days <= 31) {
                // Daily view
                $expensesByPeriod = Expense::where('user_id', $user->id)
                    ->whereBetween('expense_date', [$startDate, $endDate])
                    ->selectRaw('DATE(expense_date) as period, SUM(amount) as total')
                    ->groupBy('period')
                    ->pluck('total', 'period');

                $incomeByPeriod = Transaction::where('user_id', $user->id)
                    ->where('type', 'income')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->selectRaw('DATE(date) as period, SUM(amount) as total')
                    ->groupBy('period')
                    ->pluck('total', 'period');

                $labels = [];
                $expensesData = [];
                $incomeData = [];

                $currentDate = $startDate->copy();
                while ($currentDate <= $endDate) {
                    $dateStr = $currentDate->format('Y-m-d');
                    $labels[] = $currentDate->format('d/m');
                    $expensesData[] = (float) ($expensesByPeriod[$dateStr] ?? 0);
                    $incomeData[] = (float) ($incomeByPeriod[$dateStr] ?? 0);
                    $currentDate->addDay();
                }
            } else {
                // Weekly view for longer periods
                $expensesByPeriod = Expense::where('user_id', $user->id)
                    ->whereBetween('expense_date', [$startDate, $endDate])
                    ->selectRaw('WEEK(expense_date) as period, SUM(amount) as total')
                    ->groupBy('period')
                    ->pluck('total', 'period');

                $incomeByPeriod = Transaction::where('user_id', $user->id)
                    ->where('type', 'income')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->selectRaw('WEEK(date) as period, SUM(amount) as total')
                    ->groupBy('period')
                    ->pluck('total', 'period');

                $labels = [];
                $expensesData = [];
                $incomeData = [];

                $startWeek = (int) $startDate->format('W');
                $endWeek = (int) $endDate->format('W');

                for ($i = $startWeek; $i <= $endWeek; $i++) {
                    $labels[] = "Sem $i";
                    $expensesData[] = (float) ($expensesByPeriod[$i] ?? 0);
                    $incomeData[] = (float) ($incomeByPeriod[$i] ?? 0);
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
            'accounts' => $accounts,
            'comparisonChart' => $comparisonChart,
        ]);
    }
}
