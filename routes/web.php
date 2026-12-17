<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PlaceholderController;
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

    // Placeholder navigation routes for upcoming RITME modules
    Route::get('/goals', [PlaceholderController::class, 'show'])->defaults('module', 'goals')->name('goals.index');
    Route::get('/tasks', [PlaceholderController::class, 'show'])->defaults('module', 'tasks')->name('tasks.index');
    Route::get('/habits', [PlaceholderController::class, 'show'])->defaults('module', 'habits')->name('habits.index');
    Route::get('/journal', [PlaceholderController::class, 'show'])->defaults('module', 'journal')->name('journal.index');
    Route::get('/analytics', [PlaceholderController::class, 'show'])->defaults('module', 'analytics')->name('analytics.index');
});
