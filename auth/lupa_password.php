<?php
require __DIR__ . '/../app/bootstrap.php';

if (user()) redirect(url('index.php'));

$email = '';
$hasil = null; // null = form belum dikirim, [] = email tidak terdaftar (pesan tetap sama agar email tidak bisa ditebak)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $hasil = reset_password_minta($email) ?? [];
}

tampil('layout/header', ['judul' => 'Lupa Password']);
tampil('auth/lupa_password', compact('email', 'hasil'));
tampil('layout/footer');
