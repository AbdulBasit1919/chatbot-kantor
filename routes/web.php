<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InformasiKantorController;
use App\Http\Controllers\Admin\PantauanController;
use App\Http\Controllers\Admin\PercakapanController;
use App\Http\Controllers\Admin\PertanyaanTakTerjawabController;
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

    Route::get('/tak-terjawab', [PertanyaanTakTerjawabController::class, 'index'])
        ->name('tak-terjawab.index');
    Route::patch('/tak-terjawab/{pertanyaan}/tangani', [PertanyaanTakTerjawabController::class, 'tangani'])
        ->name('tak-terjawab.tangani');
    Route::delete('/tak-terjawab/{pertanyaan}', [PertanyaanTakTerjawabController::class, 'destroy'])
        ->name('tak-terjawab.destroy');

    Route::get('/pantauan', [PantauanController::class, 'index'])->name('pantauan.index');
    Route::post('/pantauan/pesan/{pesan}/ulang', [PantauanController::class, 'prosesUlang'])
        ->name('pantauan.ulang');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__ . '/auth.php';
