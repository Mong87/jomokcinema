<?php
require __DIR__ . '/../app/bootstrap.php';

$me      = wajib_login();
$id      = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$pesanan = pesanan_milik($id, $me);

if ($pesanan && $pesanan['status'] === 'lunas') redirect(url('client/tiket.php?id=' . $id));

// Pilih atau ganti metode, lalu muat ulang halaman.
if ($pesanan && $pesanan['status'] === 'menunggu' && ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['ganti']))) {
    pembayaran_pilih_metode($id, isset($_GET['ganti']) ? 0 : (int)($_POST['id_metode'] ?? 0));
    redirect(url('client/checkout.php?id=' . $id));
}
if (!$pesanan || $pesanan['status'] !== 'menunggu') {
    tolak(404, $pesanan ? 'Waktu pembayaran habis, pesanan dibatalkan.' : 'Pesanan tidak ditemukan.');
}

$ringkasan = pesanan_ringkasan($id);
$metode    = metode_semua();
$dipilih   = null;
foreach ($metode as $m) {
    if ((int)$m['id_metode'] === (int)$pesanan['id_metode']) $dipilih = $m;
}
$kode    = $pesanan['kode_bayar'];
$linkSim = url('pembayaran/simulator.php?kode=' . $kode);

tampil('layout/header', ['judul' => 'Pembayaran']);
tampil('client/checkout', compact('id', 'pesanan', 'ringkasan', 'metode', 'dipilih', 'kode', 'linkSim'));
tampil('layout/footer', [
    'skripLuar' => ['https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js'],
    'skrip'     => ['checkout.js'],
]);
