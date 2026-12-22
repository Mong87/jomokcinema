  <div class="tab-pane fade show active" id="tab-film">
      <div class="card-dark p-4 mb-4">
        <h5 class="fw-bold mb-3">Tambah Film Baru</h5>
        <form method="post" class="row g-2">
          <input type="hidden" name="aksi" value="tambah_film">
          <div class="col-md-4"><input type="text" name="judul" class="form-control" placeholder="Judul Film" required></div>
          <div class="col-md-3"><input type="text" name="genre" class="form-control" placeholder="Genre (misal: Aksi)" required></div>
          <div class="col-md-2"><input type="number" name="durasi_menit" class="form-control" placeholder="Durasi (menit)" min="1" required></div>
          <div class="col-md-3"><input type="text" name="rating_usia" class="form-control" placeholder="Rating (13+, 17+, SU)" required></div>
          <div class="col-md-6"><input type="text" name="poster" class="form-control" placeholder="Link URL Poster (https://...) atau path lokal"></div>
          <div class="col-md-6"><input type="text" name="sinopsis" class="form-control" placeholder="Sinopsis singkat"></div>
          <div class="col-12 mt-2"><button type="submit" class="btn btn-accent"><?= ikon('plus', 'ic-sm') ?> Tambah Film</button></div>
        </form>
      </div>

    <div class="card-dark p-4">
      <h5 class="fw-bold mb-3">Daftar Film (Edit Langsung & Link Poster)</h5>
      <div class="table-responsive">
        <table class="table table-dark-custom align-middle">
          <thead>
            <tr>
              <th width="70">Poster</th>
              <th>Detail & Link Poster Film</th>
              <th width="140">Aksi</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($films as $f): $u = poster_url($f); ?>
            <tr>
              <td>
                <?php if ($u): ?>
                  <img src="<?= e($u) ?>" alt="Poster" style="width:58px;height:84px;object-fit:cover;border-radius:8px;">
                <?php else: ?>
                  <div style="width:58px;height:84px;border-radius:8px;<?= poster_style($f) ?>"></div>
                <?php endif; ?>
              </td>
              <td>
                <form method="post" id="fEdit<?= (int)$f['id_film'] ?>" class="row g-2">
                  <input type="hidden" name="aksi" value="edit_film">
                  <input type="hidden" name="id_film" value="<?= (int)$f['id_film'] ?>">
                  <div class="col-md-4"><input type="text" name="judul" class="form-control form-control-sm" value="<?= e($f['judul']) ?>" required></div>
                  <div class="col-md-3"><input type="text" name="genre" class="form-control form-control-sm" value="<?= e($f['genre']) ?>" required></div>
                  <div class="col-md-2"><input type="number" name="durasi_menit" class="form-control form-control-sm" value="<?= (int)$f['durasi_menit'] ?>" min="1" required></div>
                  <div class="col-md-3"><input type="text" name="rating_usia" class="form-control form-control-sm" value="<?= e($f['rating_usia']) ?>" required></div>
                  <div class="col-md-6"><input type="text" name="poster" class="form-control form-control-sm" value="<?= e($f['poster'] ?? '') ?>" placeholder="Link URL Poster atau path"></div>
                  <div class="col-md-6"><input type="text" name="sinopsis" class="form-control form-control-sm" value="<?= e($f['sinopsis'] ?? '') ?>" placeholder="Sinopsis"></div>
                </form>
              </td>
              <td>
                <button type="submit" form="fEdit<?= (int)$f['id_film'] ?>" class="btn btn-sm btn-accent w-100 mb-1">Simpan Edit</button>
                  <form method="post" onsubmit="return confirm('Hapus film ini beserta jadwalnya?')">
                    <input type="hidden" name="aksi" value="hapus_film">
                    <input type="hidden" name="id_film" value="<?= (int)$f['id_film'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100">Hapus</button>
                  </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

