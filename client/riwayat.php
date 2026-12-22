<?php
require __DIR__ . '/../app/bootstrap.php';

$me     = wajib_login('client');
$daftar = pesanan_milik_user($me['id_user']);
$rating = rating_milik_user($me['id_user']);

tampil('layout/header', ['judul' => 'Pesanan Saya']);
tampil('client/riwayat', compact('daftar', 'rating'));
tampil('layout/footer');
