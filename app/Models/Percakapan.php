<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Percakapan extends Model
{
    protected $table = 'percakapan';

    protected $fillable = [
        'nomor_pelanggan',
        'nama_pelanggan',
        'ai_aktif',
        'pesan_terakhir_at',
    ];

    protected function casts(): array
    {
        return [
            'ai_aktif' => 'boolean',
            'pesan_terakhir_at' => 'datetime',
        ];
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(Pesan::class, 'percakapan_id');
    }

    public function pesanTerakhir(): HasOne
    {
        return $this->hasOne(Pesan::class, 'percakapan_id')->latestOfMany();
    }

    public function pertanyaanTakTerjawab(): HasMany
    {
        return $this->hasMany(PertanyaanTakTerjawab::class, 'percakapan_id');
    }
}
