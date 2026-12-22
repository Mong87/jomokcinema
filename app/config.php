<?php
/** Pengaturan aplikasi. Semua nilai yang bisa berubah ada di file ini. */
return [
    'nama_app' => 'JOMOKCINEMA',

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'nama' => 'db_jomokcinema',
        'user' => 'root',
        'pass' => '',
    ],

    'batas_bayar_menit' => 15,       // kursi ditahan sekian menit, lewat itu pesanan batal otomatis
    'pin_simulator'     => '123456', // PIN demo simulator JomokPay
    'zona_waktu'        => 'Asia/Jakarta',

    // Lupa password
    'reset_menit'            => 30,   // masa berlaku tautan reset
    'tampilkan_tautan_reset' => true, // mode demo: tautan ditampilkan di layar bila email/WhatsApp belum dikonfigurasi. Isi false di server sungguhan.
    'kunci_rahasia'          => 'c4cb340950a79b319d7bdb5bae83c4bcfdacd53873aed470', // penanda tautan reset; ganti dengan teks acak milikmu sendiri

    // Notifikasi nyata. Kosong = tercatat "gagal" di Log Notifikasi (notifikasi dalam aplikasi tetap jalan).
    'wa_token' => '',                // token Fonnte (fonnte.com), hubungkan WhatsApp dengan scan QR
    'smtp' => [
        'user' => '',                // alamat Gmail pengirim
        'pass' => '',                // Sandi Aplikasi 16 digit (bukan password Gmail)
        'nama' => 'JOMOKCINEMA',
    ],
];
