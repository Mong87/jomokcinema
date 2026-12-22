<?php
require __DIR__ . '/../app/bootstrap.php';

$me      = user();
$pesanan = $me ? pesanan_milik((int)($_GET['id'] ?? 0), $me) : null;

json_keluar(['status' => $pesanan['status'] ?? 'tidak ada']);
