<?php
require __DIR__ . '/../app/bootstrap.php';

$me     = wajib_login('client');
$daftar = notif_inbox($me['id_user']);
notif_tandai_dibaca($me['id_user']);

tampil('layout/header', ['judul' => 'Notifikasi']);
tampil('notifikasi/daftar', ['daftar' => $daftar, 'semua' => false]);
tampil('layout/footer');
