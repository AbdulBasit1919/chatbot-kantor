<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PertanyaanTakTerjawab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PertanyaanTakTerjawabController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status', 'belum')->toString();
        if (! in_array($status, ['belum', 'sudah', 'semua'], true)) {
            $status = 'belum';
        }

        $cari = $request->string('cari')->toString();

        $daftar = PertanyaanTakTerjawab::query()
            ->with('percakapan')
            ->when($status === 'belum', fn($q) => $q->where('sudah_ditangani', false))
            ->when($status === 'sudah', fn($q) => $q->where('sudah_ditangani', true))
            ->when($cari !== '', fn($q) => $q->where('pertanyaan', 'like', "%{$cari}%"))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tak-terjawab.index', [
            'daftar' => $daftar,
            'status' => $status,
            'cari' => $cari,
            'jumlahBelum' => PertanyaanTakTerjawab::where('sudah_ditangani', false)->count(),
        ]);
    }

    /**
     * Nilai 'selesai' dikirim eksplisit (1 atau 0) dari tombol.
     */
    public function tangani(Request $request, PertanyaanTakTerjawab $pertanyaan): RedirectResponse
    {
        $selesai = $request->boolean('selesai');

        $pertanyaan->update(['sudah_ditangani' => $selesai]);

        return back()->with(
            'status',
            $selesai ? 'Pertanyaan ditandai sudah ditangani.' : 'Pertanyaan dibuka kembali.'
        );
    }

    public function destroy(PertanyaanTakTerjawab $pertanyaan): RedirectResponse
    {
        $pertanyaan->delete();

        return back()->with('status', 'Pertanyaan dihapus.');
    }
}
