<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Percakapan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PercakapanController extends Controller
{
    public function index(Request $request): View
    {
        $cari = $request->string('cari')->toString();
        $status = $request->string('status')->toString();

        $daftar = Percakapan::query()
            ->with('pesanTerakhir')
            ->withCount('pesan')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nomor_pelanggan', 'like', "%{$cari}%")
                        ->orWhere('nama_pelanggan', 'like', "%{$cari}%");
                });
            })
            ->when($status === 'ai', fn($query) => $query->where('ai_aktif', true))
            ->when($status === 'diambil_alih', fn($query) => $query->where('ai_aktif', false))
            ->orderByDesc('pesan_terakhir_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.percakapan.index', [
            'daftar' => $daftar,
            'cari' => $cari,
            'status' => $status,
        ]);
    }

    public function show(Percakapan $percakapan): View
    {
        // Tampilkan maksimal 200 pesan terbaru, urut dari yang lama ke baru
        $pesan = $percakapan->pesan()
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->reverse()
            ->values();

        return view('admin.percakapan.show', [
            'percakapan' => $percakapan,
            'pesan' => $pesan,
            'totalPesan' => $percakapan->pesan()->count(),
        ]);
    }

    /**
     * Nilai 'aktif' dikirim eksplisit (1 atau 0) dari tombol, sehingga klik ganda
     * atau halaman yang sudah kedaluwarsa tidak membalik status secara keliru.
     */
    public function ubahStatusAi(Request $request, Percakapan $percakapan): RedirectResponse
    {
        $aktif = $request->boolean('aktif');

        $percakapan->update(['ai_aktif' => $aktif]);

        $pesan = $aktif
            ? 'AI diaktifkan kembali untuk percakapan ini.'
            : 'Percakapan diambil alih. AI tidak akan membalas pelanggan ini.';

        return back()->with('status', $pesan);
    }
}
