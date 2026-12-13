<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ActivityDocumentController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashPaymentController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware(['auth', 'role:admin,user'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::prefix('cash-payments')->name('cash-payments.')->group(function () {
        Route::get('/', [CashPaymentController::class, 'index'])->name('index');
        Route::post('/', [CashPaymentController::class, 'store'])->name('store');
        Route::put('period', [CashPaymentController::class, 'updatePeriod'])->name('period.update');
        Route::get('payments/{cashPayment}/edit', [CashPaymentController::class, 'edit'])->name('edit');
        Route::put('payments/{cashPayment}', [CashPaymentController::class, 'update'])->name('update');
        Route::get('members/{member}', [CashPaymentController::class, 'history'])->name('history');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('print', [ReportController::class, 'printReport'])->name('print');
        Route::get('pdf', [ReportController::class, 'pdf'])->name('pdf');
        Route::get('excel', [ReportController::class, 'excel'])->name('excel');
    });

    Route::resource('members', MemberController::class);
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('activities', ActivityController::class);
    Route::post('activities/{activity}/documents', [ActivityDocumentController::class, 'store'])
        ->name('activities.documents.store');
    Route::delete('activities/{activity}/documents/{document}', [ActivityDocumentController::class, 'destroy'])
        ->name('activities.documents.destroy');

    Route::prefix('transactions')->group(function () {
        Route::get('income', [IncomeController::class, 'index'])->name('income.index');
        Route::get('income/create', [IncomeController::class, 'create'])->name('income.create');
        Route::post('income', [IncomeController::class, 'store'])->name('income.store');
        Route::get('income/{transaction}', [IncomeController::class, 'show'])->name('income.show');
        Route::get('income/{transaction}/edit', [IncomeController::class, 'edit'])->name('income.edit');
        Route::match(['put', 'patch'], 'income/{transaction}', [IncomeController::class, 'update'])->name('income.update');
        Route::delete('income/{transaction}', [IncomeController::class, 'destroy'])->name('income.destroy');
        Route::post('income/{transaction}/cancel', [IncomeController::class, 'cancel'])->name('income.cancel');

        Route::get('expense', [ExpenseController::class, 'index'])->name('expense.index');
        Route::get('expense/create', [ExpenseController::class, 'create'])->name('expense.create');
        Route::post('expense', [ExpenseController::class, 'store'])->name('expense.store');
        Route::get('expense/{transaction}', [ExpenseController::class, 'show'])->name('expense.show');
        Route::get('expense/{transaction}/edit', [ExpenseController::class, 'edit'])->name('expense.edit');
        Route::match(['put', 'patch'], 'expense/{transaction}', [ExpenseController::class, 'update'])->name('expense.update');
        Route::delete('expense/{transaction}', [ExpenseController::class, 'destroy'])->name('expense.destroy');
        Route::post('expense/{transaction}/cancel', [ExpenseController::class, 'cancel'])->name('expense.cancel');
    });
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.index');
    Route::patch('/users/{user}/reactivate', [UserController::class, 'reactivate'])->name('users.reactivate');
    Route::resource('users', UserController::class)->except(['show']);
    Route::get('/activity-logs/export', [ActivityLogController::class, 'export'])->name('activity-logs.export');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});
