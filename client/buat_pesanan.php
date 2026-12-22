<?php
require __DIR__ . '/../app/bootstrap.php';

$me = wajib_login('client');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(url('index.php'));

$id_jadwal = (int)($_POST['id_jadwal'] ?? 0);
$id_kursi  = array_map('intval', (array)($_POST['kursi'] ?? []));

try {
    $id = pesanan_buat($me, $id_jadwal, $id_kursi);
    notif_simpan($me['id_user'], 'Menunggu pembayaran', "Pesanan #$id dibuat. Selesaikan pembayaran dalam " . config('batas_bayar_menit') . ' menit.');
    redirect(url('client/checkout.php?id=' . $id));
} catch (Exception $e) {
    flash('danger', ($e instanceof PDOException && $e->getCode() == '23000')
        ? 'Maaf, ada kursi yang baru saja dipesan orang lain.'
        : $e->getMessage());
    redirect(url('client/pesan.php?id=' . $id_jadwal));
}
