<?php
require __DIR__ . '/../app/bootstrap.php';
require APP_PATH . '/aksi_admin.php';

$me = wajib_login('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') jalankan_aksi_admin($_POST, $me);

tampil('layout/header', ['judul' => 'Panel Admin']);
tampil('admin/panel', [
    'me'       => $me,
    'stat'     => statistik_ringkas(),
    'films'    => film_semua(),
    'studios'  => studio_semua(),
    'jadwals'  => jadwal_semua(),
    'pesanans' => pesanan_semua(),
    'users'    => akun_semua(),
]);
tampil('layout/footer');
