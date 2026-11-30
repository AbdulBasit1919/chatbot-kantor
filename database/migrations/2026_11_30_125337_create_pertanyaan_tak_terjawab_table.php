<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pertanyaan_tak_terjawab', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percakapan_id')
                ->nullable()
                ->constrained('percakapan')
                ->nullOnDelete();
            $table->text('pertanyaan');
            $table->boolean('sudah_ditangani')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pertanyaan_tak_terjawab');
    }
};