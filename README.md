# Chatbot Kantor

Chatbot WhatsApp berbasis AI untuk layanan informasi kantor, dengan admin panel berbasis web.
Pelanggan bertanya lewat WhatsApp, AI menjawab hanya berdasarkan informasi kantor yang diisi
admin, dan admin bisa mengambil alih percakapan kapan saja.

## Ringkasan

- **Backend**: Laravel (PHP 8.2+), MySQL
- **WhatsApp**: Fonnte (webhook untuk pesan masuk, API untuk pesan keluar)
- **AI**: Google Gemini lewat REST API
- **Antrean**: Laravel Queue dengan driver `database`
- **Admin panel**: Blade + Tailwind (Laravel Breeze), satu akun admin
- **Pengujian API**: koleksi Postman di folder `postman/`

## Arsitektur dan alur pesan

```
Pelanggan (WhatsApp)
      |
      v
   Fonnte  --webhook-->  POST /api/webhook/fonnte?secret=...
                              |
                              v
                  FonnteWebhookController
                  - verifikasi secret (middleware)
                  - abaikan pesan grup / dari perangkat sendiri
                  - simpan percakapan dan pesan
                  - ai_aktif?  ya -> kirim job ke queue (jeda 3 detik)
                               tidak -> pesan hanya disimpan (status: dilewati)
                              |
                              v
                     ProsesPesanMasukJob (worker)
                  - lewati bila AI dimatikan / ada pesan yang lebih baru
                  - susun riwayat chat + informasi kantor aktif
                  - AiService -> Gemini
                  - jawaban "TIDAK_ADA_INFO" -> balas pesan baku, catat pertanyaan
                  - cek ulang ai_aktif, lalu kirim via FonnteService
                  - gagal 3x -> tandai gagal, kirim permintaan maaf
```

Prinsip penting: AI hanya boleh menjawab dari data di menu Informasi Kantor. Bila jawabannya tidak
ada, pelanggan menerima pesan "informasi belum tersedia" dan pertanyaannya masuk ke menu
Tak Terjawab agar admin bisa melengkapi datanya.

## Struktur folder (bagian yang kita buat)

```
chatbot-kantor/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Webhook/FonnteWebhookController.php
│   │   │   └── Admin/
│   │   │       ├── DashboardController.php
│   │   │       ├── InformasiKantorController.php
│   │   │       ├── PercakapanController.php
│   │   │       ├── PertanyaanTakTerjawabController.php
│   │   │       └── PantauanController.php
│   │   └── Middleware/VerifikasiWebhookFonnte.php
│   ├── Jobs/ProsesPesanMasukJob.php
│   ├── Models/
│   │   ├── Percakapan.php
│   │   ├── Pesan.php
│   │   ├── InformasiKantor.php
│   │   └── PertanyaanTakTerjawab.php
│   └── Services/
│       ├── FonnteService.php
│       ├── AiService.php
│       └── InformasiKantorService.php
├── config/
│   ├── chatbot.php
│   └── services.php            (entri fonnte dan ai)
├── database/
│   ├── migrations/
│   └── seeders/AdminSeeder.php
├── postman/chatbot-kantor.postman_collection.json
├── resources/views/admin/
│   ├── dashboard.blade.php
│   ├── informasi/
│   ├── percakapan/
│   ├── tak-terjawab/
│   └── pantauan/
└── routes/
    ├── web.php                 (admin panel)
    └── api.php                 (webhook Fonnte)
```

## Database

| Tabel                     | Isi                                                                                  |
| ------------------------- | ------------------------------------------------------------------------------------ |
| `users`                   | Akun admin (satu akun, dibuat oleh seeder)                                           |
| `informasi_kantor`        | Kategori, judul, isi, status aktif, urutan. Sumber jawaban AI                        |
| `percakapan`              | Satu baris per nomor pelanggan. Kolom `ai_aktif` menentukan apakah AI boleh membalas |
| `pesan`                   | Pesan pelanggan dan jawaban AI. Kolom `peran`: `pelanggan` atau `ai`                 |
| `pertanyaan_tak_terjawab` | Pertanyaan yang informasinya tidak ada                                               |
| `jobs`, `failed_jobs`     | Antrean Laravel                                                                      |

Status pesan pelanggan: `diterima` (menunggu diproses), `dibalas`, `digabung` (diwakili pesan yang
lebih baru), `dilewati` (AI dimatikan), `gagal`. Status pesan AI: `terkirim`.

## Instalasi dari nol

Prasyarat: PHP 8.2+, Composer, Node.js 20.19+ atau 22.12+, MySQL, Git.

```bash
git clone <URL-REPO> chatbot-kantor
cd chatbot-kantor

composer install
npm install
npm run build

cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

Buat database kosong:

```sql
CREATE DATABASE chatbot_kantor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Isi `.env` (lihat tabel variabel di bawah), lalu:

```bash
php artisan migrate --seed
```

## Variabel environment

| Variabel                                      | Fungsi                                                                             |
| --------------------------------------------- | ---------------------------------------------------------------------------------- |
| `APP_URL`                                     | Alamat aplikasi, contoh `http://localhost:8000`                                    |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`   | Koneksi MySQL                                                                      |
| `QUEUE_CONNECTION`                            | Harus `database`                                                                   |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Akun admin yang dibuat `AdminSeeder`                                               |
| `FONNTE_TOKEN`                                | Token perangkat dari dashboard Fonnte                                              |
| `WEBHOOK_SECRET`                              | Kunci pengaman URL webhook. Buat dengan `php -r "echo bin2hex(random_bytes(16));"` |
| `AI_API_KEY`                                  | API key dari Google AI Studio                                                      |
| `AI_MODEL`                                    | Nama model Gemini, contoh `gemini-3.5-flash-lite`                                  |
| `KANTOR_NAMA`                                 | Nama kantor yang disebut dalam instruksi AI                                        |
| `PESAN_TIDAK_ADA_INFO`                        | Balasan bila informasi tidak ada                                                   |
| `PESAN_GANGGUAN`                              | (opsional) Balasan bila sistem gagal memproses                                     |
| `CHATBOT_MAKS_RIWAYAT`                        | (opsional) Jumlah pesan terakhir yang dikirim ke AI. Bawaan 10                     |
| `CHATBOT_JEDA_DETIK`                          | (opsional) Jeda sebelum AI membalas. Bawaan 3                                      |

Setelah mengubah `.env`, jalankan `php artisan config:clear`.

## Menjalankan proyek (pengembangan)

Buka tiga terminal di folder proyek:

```bash
# 1. Aplikasi
php artisan serve

# 2. Worker antrean (wajib, tanpa ini bot tidak membalas)
php artisan queue:listen

# 3. Tunnel agar Fonnte bisa menjangkau komputer lokal
cloudflared tunnel --url http://localhost:8000
#   atau: ngrok http 8000
```

Bila memakai `npm run dev` (bukan `npm run build`), jalankan di terminal tambahan dan buka aplikasi
lewat `http://localhost:8000`.

Login panel di `http://localhost:8000`.

### Menghubungkan Fonnte

1. Di dashboard Fonnte, tambahkan perangkat dan hubungkan (scan QR dari HP kantor) sampai berstatus Connected.
2. Salin token perangkat ke `FONNTE_TOKEN`.
3. Buka **Device, Edit** pada perangkat tersebut:
    - **Webhook**: `https://ALAMAT_TUNNEL/api/webhook/fonnte?secret=ISI_WEBHOOK_SECRET`
    - **Auto Read**: On (bila mati, webhook tidak berjalan)
4. Kirim pesan dari HP lain ke nomor kantor untuk mencoba.

Alamat tunnel gratis berubah setiap tunnel dijalankan ulang, dan URL webhook di Fonnte harus ikut
diperbarui. Auto-reply bawaan Fonnte tidak dipakai, semua balasan dikendalikan aplikasi ini.

## Daftar fitur

| Fitur                                                                                 | Sesi | Branch                            |
| ------------------------------------------------------------------------------------- | ---- | --------------------------------- |
| Setup Laravel, migrasi, model, login satu admin                                       | 1    | `feature/setup-awal`              |
| CRUD informasi kantor (pencarian, filter, aktif/nonaktif)                             | 2    | `feature/informasi-kantor`        |
| Webhook Fonnte (secret, abaikan grup/perangkat sendiri), `FonnteService`              | 3    | `feature/integrasi-fonnte`        |
| AI Gemini, queue, balasan "informasi belum tersedia", penggabungan pesan beruntun     | 4    | `feature/integrasi-ai-queue`      |
| Riwayat percakapan, tombol Ambil alih / Aktifkan AI                                   | 5    | `feature/riwayat-ambil-alih`      |
| Retry dan permintaan maaf otomatis, menu Tak Terjawab, menu Pantauan, koleksi Postman | 6    | `feature/error-handling-pantauan` |
| Dokumentasi developer                                                                 | 7    | `docs/dokumentasi-penutup`        |

## Cara kerja ambil alih admin

1. Buka **Percakapan**, pilih pelanggan, klik **Ambil alih**. AI berhenti membalas nomor itu.
2. Balas pelanggan langsung dari aplikasi WhatsApp di HP kantor.
3. Setelah selesai, klik **Aktifkan AI**.

Selama diambil alih, pesan pelanggan tetap disimpan (status `dilewati`). Pengecekan status
dilakukan saat job dimulai dan sekali lagi tepat sebelum balasan dikirim.

## Pengujian

Koleksi Postman: `postman/chatbot-kantor.postman_collection.json`.

1. Impor ke Postman, isi variabel `secret` (dan `device`) pada tab Variables.
2. Hentikan worker dulu agar pesan uji tidak diproses dan dibalas ke nomor karangan.
3. Jalankan koleksi lewat tombol Run. Sembilan request harus lulus semua (aktif, 403 tanpa/dengan
   secret salah, pesan diterima, lampiran, serta pesan yang diabaikan).

Mengirim pesan palsu dari PowerShell (nomor `sender` harus berbeda dari `device`):

```powershell
$secret = "ISI_WEBHOOK_SECRET"
$body = @{ device = "NOMOR_PERANGKAT"; sender = "NOMOR_PELANGGAN"; name = "Tes"; message = "Jam buka kantor kapan?" } | ConvertTo-Json
Invoke-RestMethod -Method Post -Uri "http://localhost:8000/api/webhook/fonnte?secret=$secret" -ContentType "application/json" -Body $body
```

## Akun default

Dibuat oleh `AdminSeeder` dari nilai di `.env`:

- Email: `admin@kantor.test`
- Password: `Admin12345`

Ganti password lewat menu Profile setelah login pertama, dan ubah nilai `ADMIN_*` sebelum
seeder dijalankan di server produksi.

## Catatan teknis penting

1. **Balasan dari HP tidak tercatat.** Webhook Fonnte tidak memuat penanda pesan keluar dari HP,
   sehingga sistem tidak bisa mendeteksi admin yang membalas dari aplikasi WhatsApp. Karena itu
   ambil alih dilakukan manual lewat tombol. Bila admin lupa menekan Ambil alih, AI bisa ikut
   membalas pesan pelanggan berikutnya.
2. **Worker wajib berjalan.** Tanpa worker, pesan menumpuk dengan status `diterima`. Menu Pantauan
   memberi peringatan bila ada pesan yang menunggu lebih dari 5 menit.
3. **Gunakan `queue:listen` saat pengembangan.** `queue:work` menyimpan konfigurasi di memori,
   sehingga perubahan `.env` atau kode tidak terbaca sebelum worker dijalankan ulang.
4. **Nama model AI bisa dipensiunkan.** Bila muncul error HTTP 404 "model is no longer available",
   ganti `AI_MODEL` dengan nama model terbaru di Google AI Studio, lalu `php artisan config:clear`.
5. **Retry job**: maksimal 3 percobaan dengan jeda 10 dan 30 detik, batas waktu 90 detik. Setelah
   gagal, pesan berstatus `gagal`, pelanggan menerima `PESAN_GANGGUAN`, dan admin bisa memakai
   tombol **Proses ulang** di menu Pantauan setelah penyebabnya diperbaiki.
6. **Penggabungan pesan beruntun.** Bila pelanggan mengirim beberapa pesan cepat, hanya pesan
   terakhir yang dijawab (status pesan sebelumnya `digabung`), dan riwayat chat ikut dikirim ke AI.
7. **Pencegahan balasan ganda ke diri sendiri.** Pesan yang `sender`-nya sama dengan nomor
   perangkat diabaikan, begitu juga pesan grup.
8. **Keamanan webhook.** Endpoint ditolak (403) bila `WEBHOOK_SECRET` kosong atau tidak cocok.
   Jangan membagikan URL webhook lengkap, dan buat secret baru bila pernah terbuka ke publik.
9. **File sisa Breeze.** Fitur registrasi, reset password, dan hapus akun dihapus. Sebagian test
   bawaan Breeze (di folder `tests/Feature/Auth` dan `ProfileTest.php`) akan gagal dan boleh dihapus.
   File `resources/views/dashboard.blade.php` bawaan tidak dipakai lagi.
10. **Aset front-end.** Setiap ada kelas Tailwind baru di file Blade, jalankan `npm run build`
    (atau biarkan `npm run dev` hidup). Bila tampilan polos tanpa gaya, hapus `public/hot`
    bila `npm run dev` tidak berjalan, lalu `npm run build`.

## Panduan produksi (ringkas)

- Gunakan VPS dengan PHP 8.2+, MySQL, Nginx/Apache, dan HTTPS (Fonnte memanggil URL webhook publik).
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain, password admin baru,
  dan `WEBHOOK_SECRET` baru.
- Optimasi setelah deploy:
    ```bash
    composer install --no-dev --optimize-autoloader
    npm ci && npm run build
    php artisan migrate --force
    php artisan config:cache && php artisan route:cache && php artisan view:cache
    ```
- Jalankan worker sebagai layanan tetap dengan Supervisor, contoh
  `/etc/supervisor/conf.d/chatbot-worker.conf`:
    ```ini
    [program:chatbot-worker]
    command=php /var/www/chatbot-kantor/artisan queue:work --sleep=3 --tries=3 --max-time=3600
    directory=/var/www/chatbot-kantor
    autostart=true
    autorestart=true
    user=www-data
    numprocs=1
    stdout_logfile=/var/www/chatbot-kantor/storage/logs/worker.log
    stopwaitsecs=3600
    ```
    Setelah deploy kode baru, jalankan `php artisan queue:restart`.
- Pasang URL webhook final di Fonnte: `https://domain-anda/api/webhook/fonnte?secret=...`
- Pantau `storage/logs/laravel.log` dan menu Pantauan secara berkala.
