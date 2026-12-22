<?php
$jenisLaporan = ['film' => 'Per Film', 'bulan' => 'Per Bulan', 'hari' => 'Per Hari'];
$kolomPertama = ['film' => 'Film', 'bulan' => 'Bulan', 'hari' => 'Tanggal'][$jenis];
$periode      = $jenis === 'bulan' ? 'Tahun ' . $tahun : tanggal_indo($dari) . ' sampai ' . tanggal_indo($sampai);
$maks         = max(array_merge([1.0], array_map('floatval', array_column($baris, 'pendapatan'))));
?>
<div class="laporan">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 fade-in">
    <h3 class="fw-bold mb-0 d-flex align-items-center gap-2"><?= ikon('chart', 'text-warning') ?> Laporan Penjualan JOMOKCINEMA</h3>
    <div class="d-flex gap-2 no-print">
      <button type="button" class="btn btn-outline-light btn-sm rounded-pill" data-cetak><?= ikon('printer', 'ic-sm') ?> Cetak</button>
      <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-outline-light btn-sm rounded-pill"><?= ikon('arrow-left', 'ic-sm ic-nudge-left') ?> Panel Admin</a>
    </div>
  </div>

  <ul class="nav nav-pills gap-2 mb-3 no-print">
    <?php foreach ($jenisLaporan as $kunci => $judul): ?>
      <li class="nav-item">
        <a class="pill text-decoration-none <?= $jenis === $kunci ? 'active' : '' ?>"
           href="<?= e(url('admin/laporan.php?' . http_build_query(['jenis' => $kunci, 'dari' => $dari, 'sampai' => $sampai, 'tahun' => $tahun]))) ?>"><?= e($judul) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>

  <form method="get" class="card-dark p-3 mb-3 row g-2 align-items-end no-print fade-in">
    <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
    <?php if ($jenis === 'bulan'): ?>
      <div class="col-6 col-md-3"><label class="filter-judul"><?= ikon('calendar', 'ic-sm') ?> Tahun</label><input type="number" name="tahun" class="form-control" value="<?= (int)$tahun ?>" min="2000" max="2100" required></div>
    <?php else: ?>
      <div class="col-6 col-md-3"><label class="filter-judul"><?= ikon('calendar', 'ic-sm') ?> Dari tanggal</label><input type="date" name="dari" class="form-control" value="<?= e($dari) ?>" required></div>
      <div class="col-6 col-md-3"><label class="filter-judul"><?= ikon('calendar', 'ic-sm') ?> Sampai tanggal</label><input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>" required></div>
    <?php endif; ?>
    <div class="col-12 col-md-auto"><button type="submit" class="btn btn-accent">Tampilkan</button></div>
  </form>

  <div class="row g-3 mb-3 stagger-grid">
    <?php foreach ([['Total pendapatan', rupiah($total['pendapatan']), 'wallet'], ['Tiket terjual', $total['tiket'], 'ticket'], ['Pesanan lunas', $total['pesanan'], 'receipt']] as [$label, $nilai, $ikon]): ?>
      <div class="col-12 col-md-4 stagger-item">
        <div class="card-dark stat-card p-3 d-flex align-items-center gap-3">
          <span class="stat-ico"><?= ikon($ikon) ?></span>
          <div>
            <small class="text-muted d-block"><?= e($label) ?></small>
            <div class="fs-4 fw-bold" style="font-variant-numeric:tabular-nums"><?= e($nilai) ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="text-muted small">Periode: <?= e($periode) ?>. Hanya pesanan lunas, dihitung per tanggal pembayaran.</p>

  <div class="card-dark p-4 fade-in">
    <div class="table-responsive">
      <table class="table table-dark-custom align-middle mb-0">
        <thead>
          <tr><th><?= e($kolomPertama) ?></th><th class="text-end">Pesanan</th><th class="text-end">Tiket</th><th class="text-end">Pendapatan</th><th width="22%" class="no-print">Grafik</th></tr>
        </thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
          <tr>
            <td><?= e($r['label']) ?><?php if (isset($r['genre'])): ?> <span class="text-muted small">· <?= e($r['genre']) ?></span><?php endif; ?></td>
            <td class="text-end"><?= (int)$r['pesanan'] ?></td>
            <td class="text-end"><?= (int)$r['tiket'] ?></td>
            <td class="text-end"><?= rupiah($r['pendapatan']) ?></td>
            <td class="no-print"><div class="bar-lap"><span style="width:<?= round($r['pendapatan'] / $maks * 100) ?>%"></span></div></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$baris): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada penjualan pada periode ini.</td></tr>
        <?php endif; ?>
        </tbody>
        <?php if ($baris): ?>
        <tfoot>
          <tr class="fw-bold"><td>Total</td><td class="text-end"><?= (int)$total['pesanan'] ?></td><td class="text-end"><?= (int)$total['tiket'] ?></td><td class="text-end"><?= rupiah($total['pendapatan']) ?></td><td class="no-print"></td></tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
</div>
