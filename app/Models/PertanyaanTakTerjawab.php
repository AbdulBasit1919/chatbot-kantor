<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PertanyaanTakTerjawab extends Model
{
    protected $table = 'pertanyaan_tak_terjawab';

    protected $fillable = [
        'percakapan_id',
        'pertanyaan',
        'sudah_ditangani',
    ];

    protected function casts(): array
    {
        return [
            'sudah_ditangani' => 'boolean',
        ];
    }

    public function percakapan(): BelongsTo
    {
        return $this->belongsTo(Percakapan::class, 'percakapan_id');
    }
}