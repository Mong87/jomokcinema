<div class="row justify-content-center py-4">
  <div class="col-md-6 col-lg-4">
    <div class="card-dark p-4 fade-in">
      <div class="d-flex align-items-center gap-2 mb-1">
        <span class="stat-ico"><?= ikon('user-plus') ?></span>
        <h4 class="fw-bold mb-0">Buat akun</h4>
      </div>
      <p class="text-muted small mb-4">E-ticket dikirim ke email dan WhatsApp yang kamu isi.</p>
      <?php if ($galat): ?><div class="alert alert-danger py-2 small"><?= e($galat) ?></div><?php endif; ?>
      <form method="post">
        <input name="nama" class="form-control mb-2" placeholder="Nama lengkap" value="<?= e($isian['nama']) ?>" required>
        <input type="email" name="email" class="form-control mb-2" placeholder="Email" value="<?= e($isian['email']) ?>" required>
        <input name="no_hp" class="form-control mb-2" placeholder="No. WhatsApp, mis. 081234567890" value="<?= e($isian['no_hp']) ?>" required>
        <input type="password" name="password" class="form-control mb-4" placeholder="Password (min. 6 karakter)" required>
        <button class="btn btn-accent w-100"><?= ikon('user-plus', 'ic-sm') ?> Daftar</button>
      </form>
      <p class="small text-muted text-center mt-3 mb-0">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Masuk</a></p>
    </div>
  </div>
</div>
