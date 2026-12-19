<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\OverviewController as AdminOverviewController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Student\AnalyticsController;
use App\Http\Controllers\Student\BudgetController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\ExpenseController;
use App\Http\Controllers\Student\MessageController;
use App\Http\Controllers\Student\MoneyController;
use App\Http\Controllers\Student\MonthlyBudgetController;
use App\Http\Controllers\Student\ReminderController;
use App\Http\Controllers\Student\ReportController;
use App\Http\Controllers\Student\SavingsGoalController;
use App\Http\Controllers\Student\TransactionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// ---- Guests only ----
Route::middleware('guest')->group(function () {
    Route::get('/login',  [LoginController::class, 'showStudent'])->name('login');
    Route::post('/login', [LoginController::class, 'student']);

    Route::get('/admin/login',  [LoginController::class, 'showAdmin'])->name('admin.login');
    Route::post('/admin/login', [LoginController::class, 'admin']);

    Route::get('/register',  [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    // Forgot / reset password (the route names are the ones Laravel's reset email expects)
    Route::get('/forgot-password',        [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password',       [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password',        [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// ---- Account settings (any signed-in student or admin) ----
Route::middleware(['auth', 'role:student,admin'])->group(function () {
    Route::get('/account',          [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account/profile',  [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
});

// ---- Student area ----
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // "Did you spend anything today?" reminder: hide it for the rest of the day
    Route::post('/reminder/dismiss', [ReminderController::class, 'dismiss'])->name('reminder.dismiss');

    // Add money (income) that makes up the current balance: create, read, update, delete
    Route::get('/money',               [MoneyController::class, 'index'])->name('money');
    Route::post('/money',              [MoneyController::class, 'store'])->name('money.store');
    Route::get('/money/{income}/edit', [MoneyController::class, 'edit'])->name('money.edit');
    Route::put('/money/{income}',      [MoneyController::class, 'update'])->name('money.update');
    Route::delete('/money/{income}',   [MoneyController::class, 'destroy'])->name('money.destroy');

    // Expenses: create, read, update, delete
    Route::get('/expenses',                [ExpenseController::class, 'index'])->name('expenses');
    Route::post('/expenses',               [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::put('/expenses/{expense}',      [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}',   [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    // Transactions: one log of money in, expenses and savings (with filters and CSV export)
    Route::get('/transactions',        [TransactionController::class, 'index'])->name('transactions');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');

    Route::get('/budgets', BudgetController::class)->name('budgets');

    // Monthly budget: the student sets their own amount per category (save / reset)
    Route::get('/monthly-budget',    [MonthlyBudgetController::class, 'index'])->name('monthly');
    Route::put('/monthly-budget',    [MonthlyBudgetController::class, 'update'])->name('monthly.update');
    Route::delete('/monthly-budget', [MonthlyBudgetController::class, 'reset'])->name('monthly.reset');

    // Savings goals: create, read, update, delete (+ the quick "Add ₱100")
    Route::get('/goals',             [SavingsGoalController::class, 'index'])->name('goals');
    Route::get('/goals/new',         [SavingsGoalController::class, 'create'])->name('goals.create');
    Route::post('/goals',            [SavingsGoalController::class, 'store'])->name('goals.store');
    Route::get('/goals/{goal}/edit', [SavingsGoalController::class, 'edit'])->name('goals.edit');
    Route::put('/goals/{goal}',      [SavingsGoalController::class, 'update'])->name('goals.update');
    Route::delete('/goals/{goal}',   [SavingsGoalController::class, 'destroy'])->name('goals.destroy');
    Route::post('/goals/{goal}/add', [SavingsGoalController::class, 'deposit'])->name('goals.deposit');

    Route::get('/analytics', AnalyticsController::class)->name('analytics');

    // Reports: daily, weekly and monthly (?period=daily|weekly|monthly)
    Route::get('/reports',        [ReportController::class, 'index'])->name('reports');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/messages',  [MessageController::class, 'index'])->name('messages');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
});

// ---- Admin area ----
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/overview', AdminOverviewController::class)->name('overview');

    // Students: create, read, update, delete (+ suspend / reinstate)
    Route::get('/students',                   [AdminStudentController::class, 'index'])->name('students');
    Route::get('/students/create',            [AdminStudentController::class, 'create'])->name('students.create');
    Route::post('/students',                  [AdminStudentController::class, 'store'])->name('students.store');
    Route::get('/students/{student}/edit',    [AdminStudentController::class, 'edit'])->name('students.edit');
    Route::put('/students/{student}',         [AdminStudentController::class, 'update'])->name('students.update');
    Route::delete('/students/{student}',      [AdminStudentController::class, 'destroy'])->name('students.destroy');
    Route::post('/students/{student}/toggle', [AdminStudentController::class, 'toggle'])->name('students.toggle');

    // Categories: create, read, update, delete
    Route::get('/categories',                 [AdminCategoryController::class, 'index'])->name('categories');
    Route::post('/categories',                [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [AdminCategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}',      [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}',   [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    // Feedback: read, reply, resolve, delete
    Route::get('/feedback',                    [AdminFeedbackController::class, 'index'])->name('feedback');
    Route::post('/feedback/{message}/reply',   [AdminFeedbackController::class, 'reply'])->name('feedback.reply');
    Route::post('/feedback/{message}/resolve', [AdminFeedbackController::class, 'resolve'])->name('feedback.resolve');
    Route::delete('/feedback/{message}',       [AdminFeedbackController::class, 'destroy'])->name('feedback.destroy');
});
