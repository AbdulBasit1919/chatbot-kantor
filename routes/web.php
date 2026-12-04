<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InformasiKantorController;
use App\Http\Controllers\Admin\PercakapanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('login'));

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::patch('/informasi/{informasi}/toggle', [InformasiKantorController::class, 'toggle'])
        ->name('informasi.toggle');
    Route::resource('informasi', InformasiKantorController::class)
        ->parameters(['informasi' => 'informasi'])
        ->except(['show']);

    Route::get('/percakapan', [PercakapanController::class, 'index'])->name('percakapan.index');
    Route::get('/percakapan/{percakapan}', [PercakapanController::class, 'show'])->name('percakapan.show');
    Route::patch('/percakapan/{percakapan}/ai', [PercakapanController::class, 'ubahStatusAi'])
        ->name('percakapan.ai');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__ . '/auth.php';
