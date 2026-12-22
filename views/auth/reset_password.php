<div class="row justify-content-center py-4">
  <div class="col-md-6 col-lg-5">
    <div class="card-dark p-4 fade-in">
      <?php if (!$akun): ?>
        <div class="d-flex align-items-center gap-2 mb-2">
          <span class="stat-ico"><?= ikon('lock') ?></span>
          <h4 class="fw-bold mb-0">Tautan tidak berlaku</h4>
        </div>
        <p class="text-muted small">Tautan reset sudah kedaluwarsa, sudah dipakai, atau tidak benar. Minta tautan yang baru.</p>
        <a href="<?= e(url('auth/lupa_password.php')) ?>" class="btn btn-accent w-100">Minta tautan baru</a>
      <?php else: ?>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="stat-ico"><?= ikon('lock') ?></span>
          <h4 class="fw-bold mb-0">Buat password baru</h4>
        </div>
        <p class="text-muted small mb-4">Akun: <strong><?= e($akun['email']) ?></strong></p>
        <?php if ($galat): ?><div class="alert alert-danger py-2 small"><?= e($galat) ?></div><?php endif; ?>
        <form method="post">
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="mb-3"><label class="form-label small">Password baru</label><input type="password" name="password" class="form-control" minlength="6" required autofocus></div>
          <div class="mb-4"><label class="form-label small">Ulangi password baru</label><input type="password" name="ulangi" class="form-control" minlength="6" required></div>
          <button class="btn btn-accent w-100"><?= ikon('save', 'ic-sm') ?> Simpan password</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
