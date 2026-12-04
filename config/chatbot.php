<?php

return [

    // Nama kantor yang disebut dalam instruksi untuk AI
    'nama_kantor' => env('KANTOR_NAMA', 'Kantor Kami'),

    // Balasan baku bila informasi yang ditanyakan tidak ada
    'pesan_tidak_ada_info' => env(
        'PESAN_TIDAK_ADA_INFO',
        'Mohon maaf, informasi ini belum tersedia. Silakan hubungi admin kantor untuk informasi lebih lanjut.'
    ),

    // Balasan bila sistem gagal memproses pesan setelah beberapa kali percobaan
    'pesan_gangguan' => env(
        'PESAN_GANGGUAN',
        'Mohon maaf, saat ini sistem kami sedang mengalami gangguan. Silakan coba lagi beberapa saat lagi atau hubungi admin kantor.'
    ),

    // Jumlah pesan terakhir yang dikirim ke AI sebagai konteks percakapan
    'maks_riwayat' => (int) env('CHATBOT_MAKS_RIWAYAT', 10),

    // Jeda sebelum AI membalas, supaya pesan beruntun dari pelanggan bisa digabung
    'jeda_balas_detik' => (int) env('CHATBOT_JEDA_DETIK', 3),

];
