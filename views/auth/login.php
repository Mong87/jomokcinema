<div class="row justify-content-center py-4">
  <div class="col-md-5 col-lg-4">
    <div class="card-dark p-4 fade-in">
      <div class="d-flex align-items-center gap-2 mb-1">
        <span class="stat-ico"><?= ikon('login') ?></span>
        <h4 class="fw-bold mb-0">Masuk ke JOMOKCINEMA</h4>
      </div>
      <p class="text-muted small mb-4">Admin dan pelanggan masuk lewat halaman ini.</p>
      <?php if ($galat): ?><div class="alert alert-danger py-2 small"><?= e($galat) ?></div><?php endif; ?>
      <form method="post">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="mb-3"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" required></div>
        <div class="mb-4">
          <div class="d-flex justify-content-between">
            <label class="form-label small">Password</label>
            <a class="small" href="<?= e(url('auth/lupa_password.php')) ?>">Lupa password?</a>
          </div>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button class="btn btn-accent w-100"><?= ikon('login', 'ic-sm ic-nudge-right') ?> Masuk</button>
      </form>
      <p class="small text-muted text-center mt-3 mb-0">Belum punya akun? <a href="<?= e(url('auth/daftar.php')) ?>">Daftar gratis</a></p>
    </div>
  </div>
</div>
