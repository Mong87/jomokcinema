<?php
$ikonMetode = ['qris' => 'qris', 'transfer' => 'bank', 'tunai' => 'cash'];
?>
<h3 class="fw-bold mb-4 d-flex align-items-center gap-2"><?= ikon('wallet', 'text-warning') ?> Pembayaran</h3>
<div class="row g-4" id="pembayaran"
     data-sisa="<?= max(0, (int)$pesanan['sisa']) ?>"
     data-status-url="<?= e(url('api/status.php?id=' . $id)) ?>"
     data-tiket-url="<?= e(url('client/tiket.php?id=' . $id)) ?>"
     data-qr="<?= ($dipilih && $dipilih['kategori'] === 'qris') ? e(url_absolut('pembayaran/simulator.php?kode=' . $kode)) : '' ?>"
     data-aktif="<?= $dipilih ? 1 : 0 ?>">
  <div class="col-lg-7">
    <div class="card-dark p-4 fade-in" id="box">
    <?php if (!$dipilih): ?>
      <h5 class="fw-bold mb-3">Pilih Metode Pembayaran</h5>
      <form method="post">
        <input type="hidden" name="id" value="<?= $id ?>">
        <?php foreach ($metode as $m): $ic = $ikonMetode[$m['kategori']] ?? 'wallet'; ?>
          <input type="radio" class="btn-check" name="id_metode" id="m<?= (int)$m['id_metode'] ?>" value="<?= (int)$m['id_metode'] ?>" required>
          <label class="method" for="m<?= (int)$m['id_metode'] ?>">
            <span class="method-ico"><?= ikon($ic) ?></span>
            <span><strong><?= e($m['nama_metode']) ?></strong><br><small class="text-muted"><?= e($m['keterangan']) ?></small></span>
          </label>
        <?php endforeach; ?>
        <button class="btn btn-accent w-100 mt-3">Lanjutkan <?= ikon('arrow-right', 'ic-sm ic-nudge-right') ?></button>
      </form>
    <?php else: ?>
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0 d-inline-flex align-items-center gap-2"><?= ikon($ikonMetode[$dipilih['kategori']] ?? 'wallet', 'text-warning') ?> <?= e($dipilih['nama_metode']) ?></h5>
        <a href="<?= e(url('client/checkout.php?id=' . $id . '&ganti=1')) ?>" class="small">Ganti metode</a>
      </div>
      <div class="text-center p-3 rounded-3" style="background:var(--surface-2);border:1px solid var(--line)">
      <?php if ($dipilih['kategori'] === 'qris'): ?>
        <div id="qr" class="bg-white p-3 d-inline-block rounded-3"></div>
        <p class="small text-muted mt-2">Scan dengan kamera HP atau aplikasi e-wallet. Nominal <?= rupiah($pesanan['total_bayar']) ?> terisi otomatis.</p>
        <a href="<?= e($linkSim) ?>" target="_blank" class="btn btn-outline-light btn-sm"><?= ikon('external', 'ic-sm') ?> Buka simulator JomokPay</a>
      <?php elseif ($dipilih['kategori'] === 'transfer'): ?>
        <small class="text-muted">Nomor Virtual Account <?= e($dipilih['nama_metode']) ?></small>
        <div class="fs-3 fw-bold my-1" id="va" style="font-variant-numeric:tabular-nums"><?= e(nomor_va($id, $kode)) ?></div>
        <button type="button" class="btn btn-sm btn-outline-light my-2 icon-start btn-copy" data-copy-target="#va">Salin nomor</button>
        <p class="small text-muted mb-2">Transfer tepat <?= rupiah($pesanan['total_bayar']) ?> lewat m-banking atau ATM.</p>
        <a href="<?= e($linkSim) ?>" target="_blank" class="btn btn-outline-light btn-sm"><?= ikon('external', 'ic-sm') ?> Buka simulator m-banking</a>
      <?php else: ?>
        <small class="text-muted">Tunjukkan kode ini ke kasir JOMOKCINEMA</small>
        <div class="fs-2 fw-bold my-1" style="font-variant-numeric:tabular-nums"><?= e('BK' . str_pad($id, 6, '0', STR_PAD_LEFT)) ?></div>
        <p class="small text-muted mb-0">Admin mengonfirmasi pembayaranmu, halaman ini berubah otomatis.</p>
      <?php endif; ?>
      </div>
      <p class="small text-muted mt-3 mb-0 status-wait"><span class="pulse-dot" aria-hidden="true"></span> Menunggu pembayaran. Status dicek otomatis tiap 3 detik.</p>
    <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-dark p-4 fade-in">
      <div class="text-center mb-3">
        <small class="text-muted d-inline-flex align-items-center gap-1"><?= ikon('hourglass', 'ic-sm text-warning') ?> Selesaikan pembayaran dalam</small>
        <div class="timer" id="timer">--:--</div>
      </div>
      <h6 class="fw-bold"><?= e($ringkasan['judul']) ?></h6>
      <p class="small text-muted mb-3">
        <?php if (!empty($ringkasan['nama_cabang'])): ?>📍 <?= e($ringkasan['nama_cabang']) ?><br><?php endif; ?>
        <?= e($ringkasan['nama_studio']) ?> · <?= e($ringkasan['tanggal']) ?> · <?= e($ringkasan['jam']) ?><br>Kursi: <?= e($ringkasan['kursi']) ?> (<?= (int)$pesanan['jumlah_tiket'] ?> tiket)
      </p>
      <div class="d-flex justify-content-between pt-2 garis-atas"><span>Total Bayar</span><strong class="text-warning fs-5"><?= rupiah($pesanan['total_bayar']) ?></strong></div>
    </div>
  </div>
</div>
