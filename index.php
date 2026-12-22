<?php
require __DIR__ . '/app/bootstrap.php';

$film = film_tayang();
$opsi = film_opsi_filter($film);

tampil('layout/header', ['judul' => 'Film Sedang Tayang']);
tampil('beranda/slider', compact('film'));
tampil('beranda/daftar', compact('film', 'opsi'));
tampil('layout/footer', ['skrip' => ['slider.js', 'kalender.js', 'filter-film.js']]);
