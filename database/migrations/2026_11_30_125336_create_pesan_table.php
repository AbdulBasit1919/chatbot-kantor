<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percakapan_id')
                ->constrained('percakapan')
                ->cascadeOnDelete();
            $table->string('peran', 20); // pelanggan | ai
            $table->text('isi');
            $table->string('status', 20)->default('diterima'); // diterima | terkirim | gagal
            $table->text('catatan_error')->nullable();
            $table->timestamps();

            $table->index(['percakapan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan');
    }
};
