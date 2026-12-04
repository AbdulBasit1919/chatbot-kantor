<?php

namespace App\Services;

use App\Models\InformasiKantor;

class InformasiKantorService
{
    /**
     * Susun semua informasi aktif menjadi satu teks, dikelompokkan per kategori.
     * Mengembalikan string kosong bila belum ada informasi aktif.
     */
    public function susunTeks(): string
    {
        $daftar = InformasiKantor::aktif()
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        if ($daftar->isEmpty()) {
            return '';
        }

        return $daftar
            ->groupBy('kategori')
            ->map(function ($items, $kategori) {
                $baris = $items
                    ->map(fn($i) => "- {$i->judul}: {$i->isi}")
                    ->implode("\n");

                return "## {$kategori}\n{$baris}";
            })
            ->implode("\n\n");
    }
}
