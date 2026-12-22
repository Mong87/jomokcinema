<?php
require __DIR__ . '/../app/bootstrap.php';

$me      = wajib_login();
$id      = (int)($_GET['id'] ?? 0);
$pesanan = pesanan_milik($id, $me);
$tiket   = $pesanan ? tiket_detail($id) : [];
$bayar   = $pesanan ? pembayaran_cari($id) : null;
if (!$tiket || !$bayar) tolak(404, 'E-ticket tidak tersedia. Pastikan pesanan sudah dibayar.');

$tautan = tiket_paket($id); // tautan WhatsApp dan email untuk kirim manual

$bolehRating = $me['role'] === 'client';
$rating      = $bolehRating ? rating_milik_user($me['id_user']) : [];

tampil('layout/header', ['judul' => 'E-Ticket']);
tampil('client/tiket', compact('id', 'tiket', 'bayar', 'tautan', 'bolehRating', 'rating'));
tampil('layout/footer', [
    'skripLuar' => ['https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js'],
    'skrip'     => ['tiket.js'],
]);
