<?php

namespace App\Jobs;

use App\Models\Pesan;
use App\Models\PertanyaanTakTerjawab;
use App\Services\AiService;
use App\Services\FonnteService;
use App\Services\InformasiKantorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ProsesPesanMasukJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Jumlah percobaan sebelum job dianggap gagal */
    public int $tries = 3;

    /** Jeda antar percobaan (detik) */
    public array $backoff = [10, 30, 60];

    /** Batas waktu satu kali proses (detik) */
    public int $timeout = 90;

    public function __construct(public int $pesanId) {}

    public function handle(
        FonnteService $fonnte,
        AiService $ai,
        InformasiKantorService $informasi
    ): void {
        $pesan = Pesan::with('percakapan')->find($this->pesanId);

        // Hanya proses pesan pelanggan yang belum ditangani
        if (! $pesan || $pesan->peran !== 'pelanggan' || $pesan->status !== 'diterima') {
            return;
        }

        $percakapan = $pesan->percakapan;

        // Admin sudah mengambil alih: AI tidak boleh membalas
        if (! $percakapan->ai_aktif) {
            $pesan->update(['status' => 'dilewati']);

            return;
        }

        // Jika pelanggan sudah mengirim pesan yang lebih baru, biarkan job pesan terbaru
        // yang menjawab (riwayat chat sudah memuat semua pesan sebelumnya)
        $adaPesanBaru = Pesan::where('percakapan_id', $percakapan->id)
            ->where('peran', 'pelanggan')
            ->where('id', '>', $pesan->id)
            ->exists();

        if ($adaPesanBaru) {
            $pesan->update(['status' => 'digabung']);

            return;
        }

        $teksInformasi = $informasi->susunTeks();

        if ($teksInformasi === '') {
            // Belum ada informasi aktif: tidak perlu memanggil AI
            $jawaban = AiService::TANDA_TIDAK_ADA;
        } else {
            $riwayat = $this->susunRiwayat($percakapan->id, $pesan->id);
            $jawaban = $ai->jawab($riwayat, $teksInformasi);
        }

        $tidakAdaInfo = str_contains(mb_strtoupper($jawaban), AiService::TANDA_TIDAK_ADA);
        $balasan = $tidakAdaInfo
            ? (string) config('chatbot.pesan_tidak_ada_info')
            : $jawaban;

        // Cek ulang: admin mungkin mengambil alih saat AI sedang menyusun jawaban
        $percakapan->refresh();
        if (! $percakapan->ai_aktif) {
            $pesan->update(['status' => 'dilewati']);

            return;
        }

        $hasil = $fonnte->kirimPesan($percakapan->nomor_pelanggan, $balasan);

        if (! $hasil['berhasil']) {
            throw new RuntimeException('Gagal mengirim lewat Fonnte: ' . $hasil['alasan']);
        }

        Pesan::create([
            'percakapan_id' => $percakapan->id,
            'peran' => 'ai',
            'isi' => $balasan,
            'status' => 'terkirim',
        ]);

        $pesan->update(['status' => 'dibalas']);
        $percakapan->update(['pesan_terakhir_at' => now()]);

        if ($tidakAdaInfo) {
            PertanyaanTakTerjawab::create([
                'percakapan_id' => $percakapan->id,
                'pertanyaan' => $pesan->isi,
            ]);
        }
    }

    /**
     * Dipanggil setelah semua percobaan habis.
     */
    public function failed(Throwable $e): void
    {
        $pesan = Pesan::with('percakapan')->find($this->pesanId);

        if (! $pesan) {
            return;
        }

        $pesan->update([
            'status' => 'gagal',
            'catatan_error' => mb_substr($e->getMessage(), 0, 1000),
        ]);

        Log::error('ProsesPesanMasukJob gagal.', [
            'pesan_id' => $this->pesanId,
            'error' => $e->getMessage(),
        ]);

        $percakapan = $pesan->percakapan;

        // Tidak perlu meminta maaf bila:
        // - admin sudah mengambil alih percakapan, atau
        // - kegagalan berasal dari Fonnte (pengiriman permintaan maaf pasti gagal juga)
        if (
            ! $percakapan
            || ! $percakapan->ai_aktif
            || str_starts_with($e->getMessage(), 'Gagal mengirim lewat Fonnte')
        ) {
            return;
        }

        try {
            $teks = (string) config('chatbot.pesan_gangguan');
            $hasil = app(FonnteService::class)->kirimPesan($percakapan->nomor_pelanggan, $teks);

            if ($hasil['berhasil']) {
                Pesan::create([
                    'percakapan_id' => $percakapan->id,
                    'peran' => 'ai',
                    'isi' => $teks,
                    'status' => 'terkirim',
                ]);
            }
        } catch (Throwable $ex) {
            Log::error('Gagal mengirim pesan permintaan maaf.', ['error' => $ex->getMessage()]);
        }
    }

    /**
     * Susun riwayat percakapan untuk AI: pesan terakhir sampai pesan yang sedang diproses,
     * dengan peran bergantian user/model.
     *
     * @return array<int, array{peran: string, teks: string}>
     */
    private function susunRiwayat(int $percakapanId, int $pesanId): array
    {
        $daftar = Pesan::where('percakapan_id', $percakapanId)
            ->where('id', '<=', $pesanId)
            ->whereIn('peran', ['pelanggan', 'ai'])
            ->orderByDesc('id')
            ->limit((int) config('chatbot.maks_riwayat', 10))
            ->get()
            ->reverse();

        $riwayat = [];

        foreach ($daftar as $item) {
            $peran = $item->peran === 'pelanggan' ? 'user' : 'model';

            // Gabungkan pesan beruntun dari pihak yang sama
            $terakhir = count($riwayat) - 1;
            if ($terakhir >= 0 && $riwayat[$terakhir]['peran'] === $peran) {
                $riwayat[$terakhir]['teks'] .= "\n" . $item->isi;
            } else {
                $riwayat[] = ['peran' => $peran, 'teks' => $item->isi];
            }
        }

        // Percakapan untuk AI harus diawali pesan pelanggan
        while (! empty($riwayat) && $riwayat[0]['peran'] !== 'user') {
            array_shift($riwayat);
        }

        return $riwayat;
    }
}
