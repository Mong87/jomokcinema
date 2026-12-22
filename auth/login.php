<?php
require __DIR__ . '/../app/bootstrap.php';

$next = jalur_aman($_GET['next'] ?? $_POST['next'] ?? '');
if ($akun = user()) redirect(url(halaman_awal($akun, $next)));

$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akun = login_coba($_POST['email'] ?? '', (string)($_POST['password'] ?? ''));
    if ($akun) redirect(url(halaman_awal($akun, $next)));
    $galat = 'Email atau password salah.';
}

tampil('layout/header', ['judul' => 'Masuk']);
tampil('auth/login', compact('galat', 'next'));
tampil('layout/footer');
