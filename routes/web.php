<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Home', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
})->name('home');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Accounts
    Route::resource('accounts', AccountController::class)->except(['create', 'show', 'edit']);

    // Expenses (gastos)
    Route::resource('expenses', ExpenseController::class)->except(['create', 'show', 'edit']);

    // Income (ingresos) - usando TransactionController
    Route::resource('income', TransactionController::class)->except(['create', 'show', 'edit']);

    // Budgets
    Route::resource('budgets', BudgetController::class)->except(['create', 'show', 'edit']);

    // Goals
    Route::resource('goals', GoalController::class)->except(['create', 'show', 'edit']);
});
