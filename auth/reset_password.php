<?php
require __DIR__ . '/../app/bootstrap.php';

$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$akun  = reset_token_cek($token);
$galat = '';

if ($akun && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        reset_password_ganti($akun, (string)($_POST['password'] ?? ''), (string)($_POST['ulangi'] ?? ''));
        flash('success', 'Password berhasil diubah. Silakan masuk dengan password baru.');
        redirect(url('auth/login.php'));
    } catch (Exception $e) {
        $galat = $e->getMessage();
    }
}

tampil('layout/header', ['judul' => 'Reset Password']);
tampil('auth/reset_password', compact('akun', 'token', 'galat'));
tampil('layout/footer');
