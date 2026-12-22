<?php $ikon = ['app' => 'bell', 'email' => 'mail', 'wa' => 'whatsapp']; ?>
<h3 class="fw-bold mb-1"><?= ikon($semua ? 'send-log' : 'bell', 'me-1 text-warning') ?> <?= $semua ? 'Log Notifikasi' : 'Notifikasi' ?></h3>
<?php if ($semua): ?><p class="text-muted small">Status "gagal" pada email atau WhatsApp berarti kredensial di app/config.php belum diisi.</p><?php endif; ?>
<?php if (!$daftar): ?><div class="card-dark p-4 text-center text-muted fade-in">Belum ada notifikasi.</div><?php endif; ?>
<div class="stagger-grid">
<?php foreach ($daftar as $n): ?>
  <div class="card-dark p-3 mb-2 stagger-item <?= (!$semua && !$n['dibaca']) ? 'border-danger' : '' ?>">
    <div class="d-flex justify-content-between gap-2">
      <strong class="d-inline-flex align-items-center gap-2"><?= ikon($ikon[$n['kanal']] ?? 'bell', 'ic-sm text-warning') ?> <?= e($n['judul']) ?></strong>
      <small class="text-muted"><?= e($n['waktu']) ?></small>
    </div>
    <div class="small text-muted mt-1"><?= nl2br(e($semua ? mb_strimwidth($n['isi'], 0, 160, '...') : $n['isi'])) ?></div>
    <?php if ($semua): ?><div class="small mt-2"><span class="badge bg-<?= $n['status'] === 'terkirim' ? 'success' : 'danger' ?>"><?= e($n['status']) ?></span> <?= e($n['nama'] ?? '-') ?> → <?= e($n['tujuan'] ?? 'dalam aplikasi') ?></div><?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
