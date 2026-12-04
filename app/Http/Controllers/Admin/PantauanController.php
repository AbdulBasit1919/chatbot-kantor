<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProsesPesanMasukJob;
use App\Models\InformasiKantor;
use App\Models\Pesan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PantauanController extends Controller
{
    public function index(): View
    {
        // Nilai rahasia tidak pernah ditampilkan, hanya status terisi atau belum
        $konfigurasi = [
            ['nama' => 'FONNTE_TOKEN', 'terisi' => filled(config('services.fonnte.token')), 'nilai' => null],
            ['nama' => 'WEBHOOK_SECRET', 'terisi' => filled(config('services.fonnte.webhook_secret')), 'nilai' => null],
            ['nama' => 'AI_API_KEY', 'terisi' => filled(config('services.ai.api_key')), 'nilai' => null],
            ['nama' => 'AI_MODEL', 'terisi' => filled(config('services.ai.model')), 'nilai' => config('services.ai.model')],
        ];

        return view('admin.pantauan.index', [
            'konfigurasi' => $konfigurasi,
            'jobMenunggu' => DB::table('jobs')->count(),
            'jobGagal' => DB::table('failed_jobs')->count(),
            'pesanTertahan' => Pesan::where('peran', 'pelanggan')
                ->where('status', 'diterima')
                ->where('created_at', '<', now()->subMinutes(5))
                ->count(),
            'informasiAktif' => InformasiKantor::aktif()->count(),
            'jumlahPesanGagal' => Pesan::where('peran', 'pelanggan')->where('status', 'gagal')->count(),
            'pesanGagal' => Pesan::with('percakapan')
                ->where('peran', 'pelanggan')
                ->where('status', 'gagal')
                ->orderByDesc('id')
                ->limit(20)
                ->get(),
        ]);
    }

    public function prosesUlang(Pesan $pesan): RedirectResponse
    {
        if ($pesan->peran !== 'pelanggan' || $pesan->status !== 'gagal') {
            return back()->with('error', 'Hanya pesan pelanggan berstatus gagal yang bisa diproses ulang.');
        }

        $pesan->update(['status' => 'diterima', 'catatan_error' => null]);

        ProsesPesanMasukJob::dispatch($pesan->id);

        return back()->with('status', 'Pesan dimasukkan kembali ke antrean. Pastikan worker queue berjalan.');
    }
}
