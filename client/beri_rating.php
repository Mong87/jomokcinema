<?php
require __DIR__ . '/../app/bootstrap.php';

$me = wajib_login('client');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(url('client/riwayat.php'));

try {
    rating_simpan($me['id_user'], (int)($_POST['id_film'] ?? 0), (int)($_POST['bintang'] ?? 0));
    flash('success', 'Terima kasih, ratingmu sudah tersimpan.');
} catch (Exception $e) {
    flash('danger', $e->getMessage());
}
redirect(url(jalur_aman($_POST['kembali'] ?? '') ?: 'client/riwayat.php'));
