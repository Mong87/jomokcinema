<div class="row justify-content-center py-4">
  <div class="col-md-6 col-lg-5">
    <div class="card-dark p-4 fade-in">
      <div class="d-flex align-items-center gap-2 mb-1">
        <span class="stat-ico"><?= ikon('lock') ?></span>
        <h4 class="fw-bold mb-0">Lupa password?</h4>
      </div>
      <?php if ($hasil === null): ?>
        <p class="text-muted small mb-4">Masukkan email akunmu. Kami kirim tautan untuk membuat password baru lewat email dan WhatsApp.</p>
        <form method="post">
          <div class="mb-3"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus></div>
          <button class="btn btn-accent w-100"><?= ikon('mail', 'ic-sm') ?> Kirim tautan reset</button>
        </form>
      <?php else: ?>
        <div class="alert alert-success small mt-3">Jika <strong><?= e($email) ?></strong> terdaftar, tautan reset sudah dikirim ke email dan WhatsApp akun itu. Tautan berlaku <?= (int)config('reset_menit') ?> menit.</div>
        <?php if (!empty($hasil['tampil_tautan'])): ?>
          <div class="alert alert-warning small">Mode demo: email dan WhatsApp belum dikonfigurasi, jadi tautannya ditampilkan di sini.
            <a class="fw-bold" href="<?= e($hasil['tautan']) ?>">Buat password baru</a></div>
        <?php endif; ?>
      <?php endif; ?>
      <p class="small text-muted text-center mt-3 mb-0"><a href="<?= e(url('auth/login.php')) ?>"><?= ikon('arrow-left', 'ic-sm') ?> Kembali ke halaman masuk</a></p>
    </div>
  </div>
</div>
