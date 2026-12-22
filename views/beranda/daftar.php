<?php
$ikonFilter = ['genre' => 'film', 'tanggal' => 'calendar', 'rating' => 'shield', 'bintang' => 'star-fill'];
?>
<div class="section-head">
  <div>
    <div class="section-kicker"><?= ikon('film', 'ic-sm') ?> Jadwal Bioskop</div>
    <h3 class="fw-bold mb-0">Film Sedang Tayang</h3>
  </div>
  <?php if ($film): ?>
    <div class="small text-muted d-flex align-items-center gap-2">
      <span><strong id="jumlah-film" class="text-light"><?= count($film) ?></strong> film ditampilkan</span>
      <button type="button" id="reset-filter" class="btn btn-link btn-sm p-0 text-decoration-none"><?= ikon('reset', 'ic-sm ic-spin-ccw') ?> Reset filter</button>
    </div>
  <?php endif; ?>
</div>

<?php if ($film): ?>
<div class="card-dark filter-bar p-3 mb-4 fade-in" id="filter-film">
  <div class="row g-3">
    <?php foreach ($opsi as $filter):
      $kalender = $filter['kunci'] === 'tanggal';
      $namaIkon = $ikonFilter[$filter['kunci']] ?? 'film';
    ?>
      <div class="col-12 col-sm-6 col-lg-3">
        <label class="filter-judul"><?= ikon($namaIkon, 'ic-sm') ?> <?= e($filter['judul']) ?></label>
        <div class="dropdown" data-filter="<?= e($filter['kunci']) ?>"<?= $kalender ? ' data-tersedia="' . e(json_encode(array_column($filter['pilihan'], 'label', 'nilai'))) . '"' : '' ?>>
          <button type="button" class="btn filter-btn dropdown-toggle w-100 text-start" data-bs-toggle="dropdown"<?= $kalender ? ' data-bs-auto-close="outside"' : '' ?> aria-expanded="false">
            <span class="d-inline-flex align-items-center gap-2 text-truncate"><?php if ($kalender): ?><?= ikon('calendar', 'ic-sm text-warning') ?><?php endif; ?><span class="filter-nilai text-truncate"><?= e($filter['semua']) ?></span></span>
          </button>
          <?php if ($kalender): ?>
            <div class="dropdown-menu filter-menu kal-menu"><div data-kalender></div></div>
          <?php else: ?>
            <ul class="dropdown-menu filter-menu w-100">
              <li><button type="button" class="dropdown-item active" data-nilai=""><?= e($filter['semua']) ?></button></li>
              <?php foreach ($filter['pilihan'] as $pilihan): ?>
                <li><button type="button" class="dropdown-item" data-nilai="<?= e($pilihan['nilai']) ?>"><?= e($pilihan['label']) ?></button></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="row g-4 stagger-grid">
<?php foreach ($film as $f): $i = $f['info']; ?>
  <div class="col-6 col-md-4 col-lg-3 film-item stagger-item" data-g="<?= e($i['genre']) ?>" data-r="<?= e($i['rating_usia']) ?>" data-b="<?= e($i['rata_bintang'] ?? '') ?>">
    <div class="card-dark film-card h-100">
      <div class="poster">
        <div class="poster-media" style="<?= poster_style($i) ?>"></div>
        <?= poster_url($i) ? '' : '<span class="position-relative" style="z-index:1">' . e(mb_substr($i['judul'], 0, 1)) . '</span>' ?>
        <span class="badge-rate"><?= e($i['rating_usia']) ?></span>
        <span class="badge-dur"><?= ikon('clock', 'ic-sm') ?> <?= durasi($i['durasi_menit']) ?></span>
      </div>
      <div class="p-3">
        <h6 class="fw-bold mb-1"><?= e($i['judul']) ?></h6>
        <div class="text-muted small mb-1"><?= e($i['genre']) ?> · <?= (int)$i['durasi_menit'] ?> menit</div>
        <div class="mb-2"><?= bintang($i['rata_bintang'], (int)$i['jumlah_rating']) ?></div>
        <?php foreach ($f['per_tanggal'] as $tgl => $list): ?>
          <div class="tgl" data-t="<?= e($tgl) ?>"><div class="small text-muted mt-2 mb-1"><?= e(tanggal_indo($tgl)) ?></div>
          <?php foreach ($list as $j): ?>
            <?php if ($j['sisa'] > 0): ?>
              <a class="chip" href="<?= e(url('client/pesan.php?id=' . (int)$j['id_jadwal'])) ?>" title="<?= e($j['nama_studio']) ?> · <?= rupiah($j['harga']) ?>">
                <?= e(substr($j['jam_mulai'], 0, 5)) ?> · <?= rupiah($j['harga']) ?>
              </a>
            <?php else: ?><span class="chip opacity-50">Penuh</span><?php endif; ?>
          <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<div id="film-kosong" class="card-dark p-4 text-center text-muted mt-3 <?= $film ? 'd-none' : '' ?>">
  <?= $film ? 'Tidak ada film yang cocok dengan filter ini.' : 'Belum ada jadwal tayang. Jalankan database/jomokcinema.sql dulu.' ?>
</div>

<?php if (!empty($cabang)): ?>
<section id="lokasi-bioskop" class="mt-5 pt-2">
  <div class="section-head">
    <div>
      <div class="section-kicker">📍 Lokasi &amp; Cabang</div>
      <h3 class="fw-bold mb-0">Lokasi Bioskop JOMOKCINEMA</h3>
    </div>
    <span class="small text-muted"><?= count($cabang) ?> cabang beroperasi setiap hari</span>
  </div>
  <div class="row g-3">
    <?php foreach ($cabang as $c): ?>
      <div class="col-md-4">
        <div class="card-dark p-3 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
              <h6 class="fw-bold mb-0 text-light"><?= e($c['nama_cabang']) ?></h6>
              <span class="badge bg-warning text-dark"><?= e($c['kota']) ?></span>
            </div>
            <p class="small text-muted mb-2"><?= e($c['alamat']) ?></p>
          </div>
          <div class="d-flex justify-content-between align-items-center pt-2 garis-atas small">
            <span class="text-warning">🕒 <?= e($c['jam_buka']) ?></span>
            <?php if ($c['latitude'] !== null && $c['longitude'] !== null): ?>
              <a href="https://www.google.com/maps/search/?api=1&query=<?= e($c['latitude'] . ',' . $c['longitude']) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none">Google Maps ↗</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
