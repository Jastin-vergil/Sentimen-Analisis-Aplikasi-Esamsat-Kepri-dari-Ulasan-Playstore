<?php

use App\Http\Controllers\{AuthController, DashboardController, UserController, ReviewController};
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::get('/login', [UserController::class, 'showLoginForm'])->name('login');
Route::post('/login', [UserController::class, 'login']);
Route::post('/logout', [UserController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/unduh', [DashboardController::class, 'export'])->name('dashboard.export');
    Route::get('/ulasan', [ReviewController::class, 'list_ulasan'])->name('reviews');
    Route::get('/analisis', [ReviewController::class, 'analisis_ulasan'])->name('analysis');
    Route::get('/analisis-fitur', [\App\Http\Controllers\FiturController::class, 'index'])->name('features');
    Route::post('/analisis/csv', [ReviewController::class, 'uploadCsv'])->name('analysis.csv');
    Route::post('/analisis', [ReviewController::class, 'store'])->name('analysis.store');
    Route::get('/analisis/{review}/status', [ReviewController::class, 'status'])->name('analysis.status');
    Route::resource('pengguna', UserController::class)->except(['show'])->parameters(['pengguna' => 'user']);
});
