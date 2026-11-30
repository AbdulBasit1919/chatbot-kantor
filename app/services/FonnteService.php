<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteService
{
    private const URL_KIRIM = 'https://api.fonnte.com/send';

    /**
     * Kirim pesan teks ke satu nomor WhatsApp.
     *
     * @return array{berhasil: bool, alasan: ?string, respon: array}
     */
    public function kirimPesan(string $nomor, string $pesan): array
    {
        $token = (string) config('services.fonnte.token');

        if ($token === '') {
            return $this->gagal('FONNTE_TOKEN belum diisi di .env.');
        }

        try {
            $response = Http::withHeaders(['Authorization' => $token])
                ->asForm()
                ->timeout(20)
                ->post(self::URL_KIRIM, [
                    'target' => $this->normalisasiNomor($nomor),
                    'message' => $pesan,
                    'countryCode' => '62',
                ]);
        } catch (ConnectionException $e) {
            Log::error('Fonnte: gagal terhubung.', ['error' => $e->getMessage()]);

            return $this->gagal('Gagal terhubung ke Fonnte: '.$e->getMessage());
        }

        $respon = $response->json() ?? [];

        if ($response->successful() && ($respon['status'] ?? false) === true) {
            return ['berhasil' => true, 'alasan' => null, 'respon' => $respon];
        }

        $alasan = $respon['reason'] ?? 'Fonnte mengembalikan HTTP '.$response->status().'.';
        Log::error('Fonnte: pengiriman gagal.', ['alasan' => $alasan, 'respon' => $respon]);

        return ['berhasil' => false, 'alasan' => $alasan, 'respon' => $respon];
    }

    /**
     * Seragamkan format nomor ke 62xxxxxxxxxx (hanya angka).
     */
    public function normalisasiNomor(string $nomor): string
    {
        $angka = preg_replace('/\D+/', '', $nomor) ?? '';

        if (str_starts_with($angka, '0')) {
            return '62'.substr($angka, 1);
        }

        if (str_starts_with($angka, '8')) {
            return '62'.$angka;
        }

        return $angka;
    }

    private function gagal(string $alasan): array
    {
        return ['berhasil' => false, 'alasan' => $alasan, 'respon' => []];
    }
}