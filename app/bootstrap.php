<?php
/** Pintu masuk tunggal: dimuat paling awal oleh setiap halaman. */

define('APP_PATH', __DIR__);
define('ROOT_PATH', dirname(__DIR__));

(function () {
    $modul = [
        'helpers', 'poster', 'database', 'auth',
        'repositories/akun', 'repositories/film', 'repositories/jadwal', 'repositories/pesanan', 'repositories/notifikasi', 'repositories/laporan', 'repositories/rating',
        'services/pembayaran', 'services/pengirim', 'services/tiket', 'services/reset_password',
    ];
    foreach ($modul as $nama) require_once APP_PATH . "/$nama.php";
})();

date_default_timezone_set(config('zona_waktu', 'Asia/Jakarta'));
mulai_sesi();
pesanan_bersihkan_kadaluarsa();
