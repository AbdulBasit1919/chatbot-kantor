<?php

use App\Http\Controllers\Webhook\FonnteWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('webhook.fonnte')->prefix('webhook')->group(function () {
    // Dipakai untuk mengecek bahwa URL webhook bisa dijangkau
    Route::get('/fonnte', fn () => response()->json(['status' => 'aktif']));

    // Dipanggil Fonnte setiap ada pesan masuk
    Route::post('/fonnte', [FonnteWebhookController::class, 'terima'])
        ->name('webhook.fonnte');
});