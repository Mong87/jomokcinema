<form action="<?= e(url('client/buat_pesanan.php')) ?>" method="post" class="row g-4" id="form-kursi"
      data-harga="<?= (float)$jadwal['harga'] ?>"
      data-api-kursi="<?= e(url('api/kursi.php?id=' . (int)$jadwal['id_jadwal'])) ?>">
  <input type="hidden" name="id_jadwal" value="<?= (int)$jadwal['id_jadwal'] ?>">

  <div class="col-lg-8">
    <div class="card-dark p-4 fade-in">
      <h4 class="fw-bold mb-1"><?= e($jadwal['judul']) ?></h4>
      <p class="text-muted mb-0 d-flex flex-wrap align-items-center gap-2 small">
        <?php if (!empty($jadwal['nama_cabang'])): ?>
          <span class="d-inline-flex align-items-center gap-1 text-warning">📍 <?= e($jadwal['nama_cabang']) ?></span>
          <span>·</span>
        <?php endif; ?>
        <span class="d-inline-flex align-items-center gap-1"><?= ikon('studio', 'ic-sm text-warning') ?> <?= e($jadwal['nama_studio']) ?></span>
        <span>·</span>
        <span class="d-inline-flex align-items-center gap-1"><?= ikon('calendar', 'ic-sm text-warning') ?> <?= e($jadwal['tanggal']) ?></span>
        <span>·</span>
        <span class="d-inline-flex align-items-center gap-1"><?= ikon('clock', 'ic-sm text-warning') ?> <?= e(substr($jadwal['jam_mulai'], 0, 5)) ?></span>
      </p>
      <div class="screen-wrap">
        <div class="screen"></div>
        <span class="screen-label">Layar Bioskop</span>
      </div>
      <div class="seat-legend">
        <span><?= ikon('seat', 'ic-sm') ?> Tersedia</span>
        <span><span style="color:var(--accent)"><?= ikon('seat', 'ic-sm') ?></span> Dipilih</span>
        <span><span style="color:#4f4942"><?= ikon('seat', 'ic-sm') ?></span> Terjual</span>
      </div>
      <div class="stagger-grid">
      <?php $now = ''; foreach ($kursi as $k): ?>
        <?php if ($k['baris'] !== $now): ?>
          <?= $now !== '' ? '</div>' : '' ?><div class="seat-row stagger-item"><?php $now = $k['baris']; ?>
        <?php endif; ?>
        <input type="checkbox" class="btn-check" name="kursi[]" id="k<?= (int)$k['id_kursi'] ?>"
               value="<?= (int)$k['id_kursi'] ?>" data-l="<?= e($k['baris'] . $k['nomor']) ?>"
               <?= $k['terisi'] ? 'disabled' : '' ?>>
        <label class="btn" for="k<?= (int)$k['id_kursi'] ?>"><?= e($k['baris'] . $k['nomor']) ?></label>
      <?php endforeach; ?>
      <?= $now !== '' ? '</div>' : '' ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card-dark p-4 fade-in">
      <h5 class="fw-bold mb-3 d-flex align-items-center gap-2"><?= ikon('ticket', 'text-warning') ?> Ringkasan Pesanan</h5>
      <div class="small mb-4"><strong><?= e($me['nama']) ?></strong><br><span class="text-muted"><?= e($me['email']) ?> · <?= e((string)$me['no_hp']) ?></span><br><span class="text-muted">E-ticket dikirim ke kontak ini.</span></div>
      <div class="d-flex justify-content-between mb-1"><span class="text-muted">Kursi</span><strong id="dipilih">-</strong></div>
      <div class="d-flex justify-content-between mb-3 pb-2 garis-atas pt-2"><span class="text-muted">Total</span><strong id="total" class="text-warning total-bump fs-5">Rp 0</strong></div>
      <button id="btn" class="btn btn-accent w-100" disabled>Lanjut ke Pembayaran <?= ikon('arrow-right', 'ic-sm ic-nudge-right') ?></button>
    </div>
  </div>
</form>
