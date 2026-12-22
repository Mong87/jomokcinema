<?php
require __DIR__ . '/../app/bootstrap.php';

$me     = wajib_login('client');
$jadwal = jadwal_cari((int)($_GET['id'] ?? 0));
if (!$jadwal) tolak(404, 'Jadwal tidak ditemukan.');
$kursi = kursi_jadwal($jadwal['id_jadwal'], $jadwal['id_studio']);

tampil('layout/header', ['judul' => $jadwal['judul']]);
tampil('client/pesan', compact('me', 'jadwal', 'kursi'));
tampil('layout/footer', ['skrip' => ['pesan.js']]);
