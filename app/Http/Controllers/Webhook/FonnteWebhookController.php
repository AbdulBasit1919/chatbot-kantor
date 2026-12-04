<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Percakapan;
use App\Models\Pesan;
use App\Services\FonnteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Jobs\ProsesPesanMasukJob;

class FonnteWebhookController extends Controller
{
    public function __construct(private FonnteService $fonnte) {}

    public function terima(Request $request): JsonResponse
    {
        $sender = trim((string) $request->input('sender', ''));
        $device = trim((string) $request->input('device', ''));
        $member = trim((string) $request->input('member', ''));
        $nama = trim((string) $request->input('name', ''));
        $isi = trim((string) $request->input('message', ''));
        $urlLampiran = trim((string) $request->input('url', ''));

        if ($sender === '') {
            return $this->abaikan('sender kosong');
        }

        // Pesan grup tidak dilayani
        if ($member !== '' || str_contains($sender, '@g.us')) {
            return $this->abaikan('pesan grup');
        }

        $nomor = $this->fonnte->normalisasiNomor($sender);

        // Cegah perulangan: abaikan pesan dari nomor perangkat sendiri
        if ($device !== '' && $nomor === $this->fonnte->normalisasiNomor($device)) {
            return $this->abaikan('pesan dari perangkat sendiri');
        }

        if ($isi === '') {
            if ($urlLampiran === '') {
                return $this->abaikan('pesan kosong');
            }
            $isi = '[Pelanggan mengirim lampiran]';
        }

        $isi = mb_substr($isi, 0, 4000);

        $percakapan = Percakapan::firstOrNew(['nomor_pelanggan' => $nomor]);
        if ($nama !== '') {
            $percakapan->nama_pelanggan = $nama;
        }
        $percakapan->pesan_terakhir_at = now();
        $percakapan->save();

        $pesan = Pesan::create([
            'percakapan_id' => $percakapan->id,
            'peran' => 'pelanggan',
            'isi' => $isi,
            'status' => 'diterima',
        ]);

        Log::info('Pesan masuk dari Fonnte disimpan.', [
            'percakapan_id' => $percakapan->id,
            'pesan_id' => $pesan->id,
        ]);

        // Sesi 4: di sini ProsesPesanMasukJob akan dikirim ke queue
        // jika $percakapan->ai_aktif bernilai true.

        if ($percakapan->ai_aktif) {
            ProsesPesanMasukJob::dispatch($pesan->id)
                ->delay(now()->addSeconds((int) config('chatbot.jeda_balas_detik', 3)));
        } else {
            // Admin sedang mengambil alih: pesan hanya disimpan
            $pesan->update(['status' => 'dilewati']);
        }

        return response()->json([
            'status' => 'diterima',
            'percakapan_id' => $percakapan->id,
            'ai_aktif' => $percakapan->ai_aktif,
        ]);
    }

    /**
     * Webhook tetap dijawab 200 agar Fonnte tidak mengulang pengiriman.
     */
    private function abaikan(string $alasan): JsonResponse
    {
        Log::info('Webhook Fonnte diabaikan: ' . $alasan);

        return response()->json(['status' => 'diabaikan', 'alasan' => $alasan]);
    }
}
