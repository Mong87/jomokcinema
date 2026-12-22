<?php if ($film): ?>
<div class="slider-wrap fade-in" id="slider-wrap">
  <div class="slider" id="slider" role="region" aria-roledescription="carousel" aria-label="Film unggulan sedang tayang">
  <?php foreach ($film as $idx => $f): $i = $f['info']; $u = poster_url($i); ?>
    <div class="slide<?= $idx === 0 ? ' is-active' : '' ?>" style="--poster:<?= poster_bg($i) ?>">
      <div class="info">
        <div class="slide-tag"><?= ikon('clapper', 'ic-sm') ?> Sedang Tayang</div>
        <h1><?= e($i['judul']) ?></h1>
        <p class="text-muted mb-2"><?= e($i['genre']) ?> · <?= ikon('clock', 'ic-sm') ?> <?= durasi($i['durasi_menit']) ?><span class="age"><?= e($i['rating_usia']) ?></span></p>
        <p class="mb-2"><?= bintang($i['rata_bintang'], (int)$i['jumlah_rating']) ?></p>
        <p class="sinopsis"><?= e($i['sinopsis']) ?></p>
        <a class="btn btn-accent" href="<?= e(url('client/pesan.php?id=' . (int)$f['jadwal'][0]['id_jadwal'])) ?>"><?= ikon('ticket', 'ic-tilt') ?> Pesan Tiket</a>
      </div>
      <?php if ($u): ?>
        <img class="cover" src="<?= e($u) ?>" alt="Poster <?= e($i['judul']) ?>" draggable="false">
      <?php else: ?>
        <div class="cover-ph" style="<?= poster_style($i) ?>"></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
  <button type="button" class="slider-btn prev" id="prev" aria-label="Slide sebelumnya"><?= ikon('chevron-left') ?></button>
  <button type="button" class="slider-btn next" id="next" aria-label="Slide berikutnya"><?= ikon('chevron-right') ?></button>
  <div class="slider-controls">
    <div class="dots" id="dots">
      <?php foreach ($film as $idx => $f): ?>
        <button type="button" class="<?= $idx === 0 ? 'on' : '' ?>" data-slide="<?= $idx ?>" aria-label="Pilih film <?= e($f['info']['judul']) ?>"></button>
      <?php endforeach; ?>
    </div>
    <?php if (count($film) > 1): ?>
      <button type="button" class="slider-pause" id="slider-pause" aria-label="Jeda putar otomatis"><?= ikon('pause', 'ic-sm') ?></button>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
