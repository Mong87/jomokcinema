<div class="text-center mb-4 no-print fade-in">
  <div class="pay-ok mb-2"><?= ikon('check-circle', 'ic-xl') ?></div>
  <h3 class="fw-bold">Pembayaran Berhasil!</h3>
  <p class="text-muted"><?= e($bayar['nama_metode']) ?> · Ref <?= e($bayar['kode_referensi']) ?> · <?= rupiah($bayar['jumlah']) ?></p>
</div>

<div class="stagger-grid">
<?php foreach ($tiket as $t): ?>
  <div class="ticket stagger-item">
    <div class="main">
      <small class="text-muted text-uppercase d-inline-flex align-items-center gap-1"><?= ikon('ticket', 'ic-sm') ?> E-Ticket · <?= !empty($t['nama_cabang']) ? e($t['nama_cabang']) . ' · ' : '' ?><?= e($t['tipe']) ?></small>
      <h4 class="fw-bold mb-3 mt-1"><?= e($t['judul']) ?></h4>
      <div class="row">
        <div class="col-4"><small class="text-muted">Tanggal</small><br><strong><?= e($t['tanggal']) ?></strong></div>
        <div class="col-3"><small class="text-muted">Jam</small><br><strong><?= e($t['jam']) ?></strong></div>
        <div class="col-3"><small class="text-muted">Studio</small><br><strong><?= e($t['nama_studio']) ?></strong></div>
        <div class="col-2"><small class="text-muted">Kursi</small><br><strong class="fs-5"><?= e($t['kursi']) ?></strong></div>
      </div>
      <small class="text-muted d-block mt-2">Atas nama <?= e($t['nama']) ?> · <?= e($t['kode']) ?></small>
    </div>
    <div class="stub"><div class="qr" data-code="<?= e($t['kode']) ?>"></div></div>
  </div>
<?php endforeach; ?>
</div>

<?php if ($bolehRating): ?>
  <div class="card-dark p-3 mb-3 no-print fade-in">
    <?= render('partials/form_rating', ['id_film' => $tiket[0]['id_film'], 'bintang_user' => $rating[$tiket[0]['id_film']] ?? 0, 'kembali' => 'client/tiket.php?id=' . (int)$id, 'id_unik' => 't' . (int)$id]) ?>
  </div>
<?php endif; ?>

<div class="text-center d-flex flex-wrap justify-content-center gap-2 no-print">
  <button onclick="window.print()" class="btn btn-accent"><?= ikon('printer') ?> Cetak / Simpan PDF</button>
  <?php if ($tautan): ?>
    <a href="<?= e($tautan['wa_url']) ?>" target="_blank" class="btn btn-outline-success"><?= ikon('whatsapp') ?> Kirim ke WhatsApp</a>
    <a href="<?= e($tautan['mailto_url']) ?>" class="btn btn-outline-info"><?= ikon('mail') ?> Kirim ke Email</a>
  <?php endif; ?>
  <a href="<?= e(url('index.php')) ?>" class="btn btn-outline-light"><?= ikon('arrow-left', 'ic-sm ic-nudge-left') ?> Beranda</a>
</div>
