<?php
$pengguna    = user();
$admin       = $pengguna && $pengguna['role'] === 'admin';
$belumDibaca = ($pengguna && !$admin) ? notif_belum_dibaca($pengguna['id_user']) : 0;
$logo        = logo_url();
$favicon     = favicon_url();
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul ?? 'Beranda') ?> · JOMOKCINEMA</title>
  <?php if ($favicon): ?><link rel="icon" type="image/svg+xml" href="<?= e($favicon) ?>"><?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<?php require ROOT_PATH . '/views/partials/icons.php'; ?>
<nav class="navbar navbar-dark mb-4 no-print" id="site-nav">
  <div class="container">
    <a class="navbar-brand" href="<?= e(url('index.php')) ?>" title="JOMOKCINEMA">
      <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="JOMOKCINEMA" class="logo-situs"><?php else: ?>JOMOKCINEMA<?php endif; ?>
    </a>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <?php if (!$pengguna): ?>
        <a class="btn btn-sm btn-outline-light rounded-pill" href="<?= e(url('auth/daftar.php')) ?>"><?= ikon('user-plus', 'ic-sm') ?> Daftar</a>
        <a class="btn btn-sm btn-accent rounded-pill" href="<?= e(url('auth/login.php')) ?>"><?= ikon('login', 'ic-sm ic-nudge-right') ?> Masuk</a>
      <?php else: ?>
        <?php if ($admin): ?>
          <a class="btn btn-sm btn-accent rounded-pill" href="<?= e(url('admin/index.php')) ?>"><?= ikon('dashboard', 'ic-sm') ?> Panel Admin</a>
          <a class="btn btn-sm btn-outline-light rounded-pill" href="<?= e(url('admin/laporan.php')) ?>"><?= ikon('chart', 'ic-sm') ?> Laporan</a>
          <a class="btn btn-sm btn-outline-light rounded-pill" href="<?= e(url('admin/log_notifikasi.php')) ?>"><?= ikon('send-log', 'ic-sm') ?> Log Notifikasi</a>
        <?php else: ?>
          <a class="btn btn-sm btn-outline-light rounded-pill" href="<?= e(url('client/riwayat.php')) ?>"><?= ikon('ticket', 'ic-sm ic-tilt') ?> Pesanan Saya</a>
          <a class="btn btn-sm btn-outline-light rounded-pill position-relative me-1" href="<?= e(url('client/notifikasi.php')) ?>" aria-label="Notifikasi">
            <?= ikon('bell', 'ic-sm ic-bell' . ($belumDibaca ? ' ada-notif' : '')) ?>
            <?php if ($belumDibaca): ?><span class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill notif-badge"><?= $belumDibaca ?></span><?php endif; ?>
          </a>
        <?php endif; ?>
        <span class="small text-muted d-none d-md-inline ms-1"><?= e($pengguna['nama']) ?></span>
        <a class="btn btn-sm btn-outline-danger rounded-pill" href="<?= e(url('auth/logout.php')) ?>"><?= ikon('logout', 'ic-sm ic-nudge-right') ?> Keluar</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<div class="container pb-5">
<?php foreach (flash_ambil() as $pesan): ?>
  <div class="alert alert-<?= e($pesan['tipe']) ?> py-2 fade-in"><?= e($pesan['pesan']) ?></div>
<?php endforeach; ?>
