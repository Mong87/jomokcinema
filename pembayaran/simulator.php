<?php
// JomokPay: simulasi m-banking / e-wallet. Terbuka tanpa login supaya bisa dibuka dari HP lewat scan QR.
require __DIR__ . '/../app/bootstrap.php';

$kode    = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)($_GET['kode'] ?? $_POST['kode'] ?? '')));
$tagihan = tagihan_cari_kode($kode);
$galat   = '';
$berhasil = false;

if ($tagihan && $tagihan['status'] === 'menunggu' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        simulator_bayar($tagihan, $_POST);
        $berhasil = true;
    } catch (Exception $e) {
        $galat = $e->getMessage();
    }
}

tampil('pembayaran/simulator', compact('kode', 'tagihan', 'galat', 'berhasil'));
