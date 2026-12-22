<?php
require __DIR__ . '/../app/bootstrap.php';

wajib_login('admin');

$jenis  = in_array($_GET['jenis'] ?? '', ['film', 'bulan', 'hari'], true) ? $_GET['jenis'] : 'film';
$dari   = tanggal_valid($_GET['dari'] ?? '') ?: date('Y-m-01');
$sampai = tanggal_valid($_GET['sampai'] ?? '') ?: date('Y-m-d');
if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];
$tahun  = max(2000, min(2100, (int)($_GET['tahun'] ?? date('Y'))));

if ($jenis === 'film')     $baris = laporan_per_film($dari, $sampai);
elseif ($jenis === 'hari') $baris = laporan_per_hari($dari, $sampai);
else                       $baris = laporan_per_bulan($tahun);

tampil('layout/header', ['judul' => 'Laporan Penjualan']);
tampil('admin/laporan', ['jenis' => $jenis, 'dari' => $dari, 'sampai' => $sampai, 'tahun' => $tahun, 'baris' => $baris, 'total' => laporan_total($baris)]);
tampil('layout/footer', ['skrip' => ['cetak.js']]);
