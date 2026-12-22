<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;background:#17171a;color:#fff;padding:24px;border-radius:12px;">
  <h2 style="color:#e50914;margin-top:0;">E-TICKET JOMOKCINEMA</h2>
  <p>Halo <strong><?= e($nama) ?></strong>, pembayaran tiket Anda telah lunas.</p>
  <div style="background:#202024;padding:16px;border-radius:8px;margin:16px 0;">
    <?php foreach (['Film' => $film, 'Studio' => $studio, 'Jadwal' => $jadwal, 'Kursi' => $kursi, 'Kode Tiket' => $kode, 'Total' => $total . ' (Ref: ' . $ref . ')'] as $label => $nilai): ?>
      <p style="margin:6px 0;"><strong><?= e($label) ?>:</strong> <?= e($nilai) ?></p>
    <?php endforeach; ?>
  </div>
  <p><a href="<?= e($link) ?>" style="display:inline-block;background:#e50914;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:bold;">Buka &amp; Cetak E-Ticket</a></p>
</div>
