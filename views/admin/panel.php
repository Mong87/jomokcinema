<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 fade-in">
  <div>
    <h3 class="fw-bold mb-1 d-flex align-items-center gap-2"><?= ikon('dashboard', 'text-warning') ?> Dashboard Admin</h3>
    <div class="text-muted small">Login sebagai <strong><?= e($me['nama']) ?></strong> (<?= e($me['email']) ?>)</div>
  </div>
  <a href="<?= e(url('index.php')) ?>" class="btn btn-outline-light btn-sm rounded-pill"><?= ikon('arrow-left', 'ic-sm ic-nudge-left') ?> Halaman Utama</a>
</div>

<div class="row g-3 mb-4 stagger-grid">
<?php foreach ([['Pendapatan', rupiah($stat['pendapatan']), 'wallet'], ['Pesanan lunas', $stat['lunas'], 'ticket'],
                ['Menunggu bayar', $stat['menunggu'], 'hourglass'], ['Client terdaftar', $stat['client'], 'users']] as [$label, $nilai, $ikon]): ?>
  <div class="col-6 col-lg-3 stagger-item">
    <div class="card-dark stat-card p-3 d-flex align-items-center gap-3">
      <span class="stat-ico"><?= ikon($ikon) ?></span>
      <div class="min-w-0">
        <small class="text-muted d-block text-truncate"><?= e($label) ?></small>
        <div class="fs-5 fw-bold text-truncate" style="font-variant-numeric:tabular-nums"><?= e($nilai) ?></div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>

<ul class="nav nav-pills mb-4 gap-2" role="tablist">
  <li class="nav-item"><button class="pill active" data-bs-toggle="pill" data-bs-target="#tab-film" type="button"><?= ikon('film', 'ic-sm') ?> Data Film (<?= count($films) ?>)</button></li>
  <li class="nav-item"><button class="pill" data-bs-toggle="pill" data-bs-target="#tab-jadwal" type="button"><?= ikon('calendar', 'ic-sm') ?> Jadwal Tayang (<?= count($jadwals) ?>)</button></li>
  <li class="nav-item"><button class="pill" data-bs-toggle="pill" data-bs-target="#tab-pesanan" type="button"><?= ikon('receipt', 'ic-sm') ?> Pesanan &amp; Pembayaran (<?= count($pesanans) ?>)</button></li>
  <li class="nav-item"><button class="pill" data-bs-toggle="pill" data-bs-target="#tab-akun" type="button"><?= ikon('users', 'ic-sm') ?> Akun Pengguna</button></li>
</ul>

<div class="tab-content">
<?php
require __DIR__ . '/tab_film.php';
require __DIR__ . '/tab_jadwal.php';
require __DIR__ . '/tab_pesanan.php';
require __DIR__ . '/tab_akun.php';
?>
</div>
