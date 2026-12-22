<h3 class="fw-bold mb-3 d-flex align-items-center gap-2"><?= ikon('ticket', 'text-warning') ?> Pesanan Saya</h3>
<?php if (!$daftar): ?><div class="card-dark p-4 text-center text-muted fade-in">Belum ada pesanan. <a href="<?= e(url('index.php')) ?>">Pilih film sekarang</a></div><?php endif; ?>
<div class="stagger-grid">
<?php foreach ($daftar as $p): ?>
  <?php $badge = ['menunggu' => 'warning', 'lunas' => 'success', 'batal' => 'danger'][$p['status']] ?? 'secondary'; ?>
  <div class="card-dark p-3 mb-3 d-flex flex-row justify-content-between align-items-center flex-wrap gap-2 stagger-item">
    <div>
      <strong>#<?= (int)$p['id_pemesanan'] ?> · <?= e($p['film_jadwal'] ?? 'Pesanan dibatalkan (kursi dilepas)') ?></strong><br>
      <small class="text-muted"><?= (int)$p['jumlah_tiket'] ?> tiket · <?= e($p['tanggal_pesan']) ?></small>
    </div>
    <div class="text-end">
      <span class="badge bg-<?= $badge ?>"><?= e(strtoupper($p['status'])) ?></span>
      <div class="fw-bold my-1"><?= rupiah($p['total_bayar']) ?></div>
      <?php if ($p['status'] === 'menunggu'): ?>
        <a class="btn btn-accent btn-sm" href="<?= e(url('client/checkout.php?id=' . (int)$p['id_pemesanan'])) ?>"><?= ikon('wallet', 'ic-sm') ?> Bayar Sekarang</a>
      <?php elseif ($p['status'] === 'lunas'): ?>
        <a class="btn btn-outline-light btn-sm" href="<?= e(url('client/tiket.php?id=' . (int)$p['id_pemesanan'])) ?>"><?= ikon('ticket', 'ic-sm ic-tilt') ?> Lihat E-Ticket</a>
      <?php endif; ?>
    </div>
    <?php if ($p['status'] === 'lunas' && $p['id_film']): ?>
      <div class="w-100 pt-2 garis-atas">
        <?= render('partials/form_rating', ['id_film' => $p['id_film'], 'bintang_user' => $rating[$p['id_film']] ?? 0, 'kembali' => 'client/riwayat.php', 'id_unik' => 'p' . (int)$p['id_pemesanan']]) ?>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
