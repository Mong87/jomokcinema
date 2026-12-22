<?php
require __DIR__ . '/../app/bootstrap.php';

if (user()) redirect(url('index.php'));

$isian = ['nama' => '', 'email' => '', 'no_hp' => ''];
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($isian as $kolom => $_) $isian[$kolom] = trim((string)($_POST[$kolom] ?? ''));
    $galat = akun_validasi_daftar($_POST);

    if ($galat === '') {
        try {
            $id = akun_daftar($_POST);
            notif_simpan($id, 'Selamat datang di JOMOKCINEMA', 'Akunmu sudah aktif. Pilih film dan kursi favoritmu.');
            sesi_masuk(akun_cari($id));
            redirect(url('index.php'));
        } catch (PDOException $e) {
            $galat = $e->getCode() == '23000' ? 'Email sudah terdaftar. Silakan masuk.' : 'Pendaftaran gagal, coba lagi.';
        }
    }
}

tampil('layout/header', ['judul' => 'Daftar']);
tampil('auth/daftar', compact('galat', 'isian'));
tampil('layout/footer');
