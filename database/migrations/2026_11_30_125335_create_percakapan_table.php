<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('percakapan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pelanggan', 30)->unique();
            $table->string('nama_pelanggan')->nullable();
            $table->boolean('ai_aktif')->default(true);
            $table->timestamp('pesan_terakhir_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('percakapan');
    }
};
