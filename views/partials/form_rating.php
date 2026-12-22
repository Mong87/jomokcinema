<?php
/** Form rating bintang. Butuh: $id_film, $bintang_user (0 = belum menilai), $kembali (halaman tujuan setelah simpan), $id_unik. */
?>
<form method="post" action="<?= e(url('client/beri_rating.php')) ?>" class="d-flex flex-wrap align-items-center gap-2 no-print">
  <input type="hidden" name="id_film" value="<?= (int)$id_film ?>">
  <input type="hidden" name="kembali" value="<?= e($kembali) ?>">
  <span class="small text-muted"><?= $bintang_user ? 'Ratingmu untuk film ini:' : 'Sudah nonton? Beri rating film ini:' ?></span>
  <div class="rating-input" role="radiogroup" aria-label="Rating bintang">
    <?php for ($n = 5; $n >= 1; $n--): $idInput = 'bintang-' . $id_unik . '-' . $n; ?>
      <input type="radio" name="bintang" id="<?= e($idInput) ?>" value="<?= $n ?>" <?= (int)$bintang_user === $n ? 'checked' : '' ?> required>
      <label for="<?= e($idInput) ?>" title="<?= $n ?> bintang"><?= ikon('star-fill', 'ic-star') ?></label>
    <?php endfor; ?>
  </div>
  <button type="submit" class="btn btn-sm btn-outline-light rounded-pill"><?= $bintang_user ? 'Ubah' : 'Kirim' ?></button>
</form>
