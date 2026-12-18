<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DailyTaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalCategoryController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\GoalMilestoneController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RewardController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('ritme.auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');
    Route::get('/settings/avatar', [SettingsController::class, 'avatar'])->name('settings.avatar');

    // Notifications & Reminders
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/refresh', [NotificationController::class, 'refresh'])->name('notifications.refresh');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Reward System
    Route::get('/rewards', [RewardController::class, 'index'])->name('rewards.index');
    Route::post('/rewards', [RewardController::class, 'store'])->name('rewards.store');
    Route::put('/rewards/{reward}', [RewardController::class, 'update'])->name('rewards.update');
    Route::post('/rewards/{reward}/redeem', [RewardController::class, 'redeem'])->name('rewards.redeem');
    Route::delete('/rewards/{reward}', [RewardController::class, 'destroy'])->name('rewards.destroy');

    // My Goals: Categories CRUD
    Route::prefix('goals/categories')->name('goals.categories.')->group(function (): void {
        Route::get('/', [GoalCategoryController::class, 'index'])->name('index');
        Route::post('/', [GoalCategoryController::class, 'store'])->name('store');
        Route::put('/{category}', [GoalCategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [GoalCategoryController::class, 'destroy'])->name('destroy');
    });

    // My Goals: Goals CRUD & Progress
    Route::get('/goals', [GoalController::class, 'index'])->name('goals.index');
    Route::get('/goals/create', [GoalController::class, 'create'])->name('goals.create');
    Route::post('/goals', [GoalController::class, 'store'])->name('goals.store');
    Route::get('/goals/{goal}', [GoalController::class, 'show'])->name('goals.show');
    Route::get('/goals/{goal}/edit', [GoalController::class, 'edit'])->name('goals.edit');
    Route::put('/goals/{goal}', [GoalController::class, 'update'])->name('goals.update');
    Route::patch('/goals/{goal}/progress', [GoalController::class, 'updateProgress'])->name('goals.progress.update');
    Route::delete('/goals/{goal}', [GoalController::class, 'destroy'])->name('goals.destroy');

    // My Goals: Milestones CRUD & Toggle
    Route::post('/goals/{goal}/milestones', [GoalMilestoneController::class, 'store'])->name('goals.milestones.store');
    Route::put('/goals/{goal}/milestones/{milestone}', [GoalMilestoneController::class, 'update'])->name('goals.milestones.update');
    Route::patch('/goals/{goal}/milestones/{milestone}/toggle', [GoalMilestoneController::class, 'toggle'])->name('goals.milestones.toggle');
    Route::delete('/goals/{goal}/milestones/{milestone}', [GoalMilestoneController::class, 'destroy'])->name('goals.milestones.destroy');

    // Daily Tasks: CRUD, Checklist, Status, and Monthly Calendar
    Route::get('/tasks', [DailyTaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/calendar', [DailyTaskController::class, 'calendar'])->name('tasks.calendar');
    Route::get('/tasks/create', [DailyTaskController::class, 'create'])->name('tasks.create');
    Route::post('/tasks', [DailyTaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}/edit', [DailyTaskController::class, 'edit'])->name('tasks.edit');
    Route::put('/tasks/{task}', [DailyTaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/toggle', [DailyTaskController::class, 'toggle'])->name('tasks.toggle');
    Route::patch('/tasks/{task}/status', [DailyTaskController::class, 'updateStatus'])->name('tasks.status.update');
    Route::delete('/tasks/{task}', [DailyTaskController::class, 'destroy'])->name('tasks.destroy');

    // Habit Tracker: CRUD, Daily Checklist, Logs & Statistics
    Route::get('/habits', [HabitController::class, 'index'])->name('habits.index');
    Route::get('/habits/create', [HabitController::class, 'create'])->name('habits.create');
    Route::post('/habits', [HabitController::class, 'store'])->name('habits.store');
    Route::get('/habits/{habit}', [HabitController::class, 'show'])->name('habits.show');
    Route::get('/habits/{habit}/edit', [HabitController::class, 'edit'])->name('habits.edit');
    Route::put('/habits/{habit}', [HabitController::class, 'update'])->name('habits.update');
    Route::patch('/habits/{habit}/toggle-today', [HabitController::class, 'toggleToday'])->name('habits.toggle-today');
    Route::post('/habits/{habit}/log', [HabitController::class, 'log'])->name('habits.log');
    Route::delete('/habits/{habit}', [HabitController::class, 'destroy'])->name('habits.destroy');

    // Daily Journal: CRUD, Calendar & Private Photo
    Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
    Route::get('/journal/calendar', [JournalController::class, 'calendar'])->name('journal.calendar');
    Route::get('/journal/create', [JournalController::class, 'create'])->name('journal.create');
    Route::post('/journal', [JournalController::class, 'store'])->name('journal.store');
    Route::get('/journal/{journal}', [JournalController::class, 'show'])->name('journal.show');
    Route::get('/journal/{journal}/edit', [JournalController::class, 'edit'])->name('journal.edit');
    Route::put('/journal/{journal}', [JournalController::class, 'update'])->name('journal.update');
    Route::delete('/journal/{journal}', [JournalController::class, 'destroy'])->name('journal.destroy');
    Route::get('/journal/{journal}/photo', [JournalController::class, 'photo'])->name('journal.photo');

    // Analytics & Evaluation: Dashboard, Daily Evaluation, Monthly Review & PDF Export
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/daily', [AnalyticsController::class, 'daily'])->name('analytics.daily');
    Route::get('/analytics/monthly', [AnalyticsController::class, 'monthly'])->name('analytics.monthly');
    Route::put('/analytics/monthly', [AnalyticsController::class, 'saveMonthly'])->name('analytics.monthly.save');
    Route::get('/analytics/monthly/pdf', [AnalyticsController::class, 'exportMonthlyPdf'])->name('analytics.monthly.pdf');
});
