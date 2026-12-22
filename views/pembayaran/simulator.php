<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>JomokPay</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="sim-page d-flex align-items-center justify-content-center p-3">
<?php require ROOT_PATH . '/views/partials/icons.php'; ?>
<div class="bank-app fade-in">
  <header class="d-flex align-items-center gap-3">
    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:42px;height:42px;background:rgba(255,255,255,.16)"><?= ikon('wallet', 'ic-lg') ?></span>
    <div>
      <strong class="fs-5 d-block lh-sm">JomokPay</strong>
      <small class="opacity-75">Simulator m-banking &amp; e-wallet</small>
    </div>
  </header>
  <div class="p-4">
  <?php if ($berhasil): ?>
    <div class="text-center pay-ok">
      <div class="mb-2"><?= ikon('check-circle', 'ic-xl') ?></div>
      <h5 class="fw-bold text-dark">Pembayaran berhasil</h5>
      <p class="small text-secondary mb-0">Kembali ke halaman JOMOKCINEMA. E-ticket terbuka otomatis.</p>
    </div>
  <?php elseif (!$tagihan): ?><p class="mb-0">Kode pembayaran tidak ditemukan.</p>
  <?php elseif ($tagihan['status'] !== 'menunggu' || $tagihan['sisa'] <= 0): ?><p class="mb-0">Pesanan ini sudah dibayar atau kedaluwarsa.</p>
  <?php else: ?>
    <dl class="row small mb-3">
      <dt class="col-5">Merchant</dt><dd class="col-7">JOMOKCINEMA</dd>
      <dt class="col-5">Metode</dt><dd class="col-7"><?= e($tagihan['nama_metode']) ?></dd>
      <dt class="col-5">Pesanan</dt><dd class="col-7">#<?= (int)$tagihan['id_pemesanan'] ?></dd>
      <dt class="col-5">Total</dt><dd class="col-7 fw-bold"><?= rupiah($tagihan['total_bayar']) ?></dd>
    </dl>
    <?php if ($galat): ?><div class="alert alert-danger py-2 small"><?= e($galat) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="kode" value="<?= e($kode) ?>">
      <?php if ($tagihan['kategori'] === 'transfer'): ?>
        <label class="small">Nomor Virtual Account</label><input name="va" class="form-control mb-3" inputmode="numeric" required>
      <?php endif; ?>
      <label class="small">PIN 6 digit</label>
      <input type="password" name="pin" maxlength="6" inputmode="numeric" pattern="\d{6}" class="form-control mb-3 text-center fs-4" required autofocus>
      <button class="btn btn-success w-100"><?= ikon('lock', 'ic-sm') ?> Bayar <?= rupiah($tagihan['total_bayar']) ?></button>
    </form>
  <?php endif; ?>
  </div>
</div>
</body>
</html>
