<?php
// Salin file ini menjadi config.php lalu sesuaikan isinya.
return [
    'app_name' => 'PANGANOVA',
    'app_url'  => 'http://localhost:8000',   // tanpa garis miring di akhir
    'timezone' => 'Asia/Jakarta',

    // Mode pengembangan: kode OTP ditampilkan di layar, error PHP ditampilkan.
    // Ubah ke false saat aplikasi dipakai sungguhan.
    'debug' => true,

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 5432,
        'name'     => 'panganova',
        'user'     => 'postgres',
        'password' => 'postgres',
    ],

    // Komisi PANGANOVA dari setiap penjualan mitra (persen)
    'commission_pct' => 12,

    // Lama waktu bayar QRIS (menit)
    'qris_minutes' => 15,

    // Nova AI sungguhan (bisa ditanya apa saja). Pilih penyedia: 'gemini' (ada kuota gratis, kunci dari
    // https://aistudio.google.com/apikey), 'claude', atau 'openai' (atau layanan lain yang kompatibel OpenAI: isi base_url).
    // Model boleh dikosongkan: untuk Gemini, model "flash" terbaru dipilih otomatis.
    // Cara termudah: buat file config/ai-lokal.txt berisi baris 1 = penyedia, baris 2 = API key.
    'ai' => [
        'provider' => getenv('NOVA_AI_PROVIDER') ?: '',
        'key'      => getenv('NOVA_AI_KEY') ?: '',
        'model'    => '',
        'base_url' => '',
    ],

    // (Versi lama, tetap didukung) API key Claude langsung.
    // Kosongkan untuk memakai aturan bawaan (tetap berfungsi tanpa internet).
    'anthropic_api_key' => getenv('ANTHROPIC_API_KEY') ?: '',
    'anthropic_model'   => 'claude-sonnet-5-5',
];
