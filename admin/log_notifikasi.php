<?php
require __DIR__ . '/../app/bootstrap.php';

wajib_login('admin');

tampil('layout/header', ['judul' => 'Log Notifikasi']);
tampil('notifikasi/daftar', ['daftar' => notif_log_semua(), 'semua' => true]);
tampil('layout/footer');
