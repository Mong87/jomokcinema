  <div class="tab-pane fade" id="tab-jadwal">
    <div class="card-dark p-4 mb-4">
      <h5 class="fw-bold mb-3">Tambah Jadwal Tayang</h5>
      <form method="post" class="row g-2">
        <input type="hidden" name="aksi" value="tambah_jadwal">
        <div class="col-md-3"><select name="id_film" class="form-select" required><?= opsi($films, 'id_film', 'judul') ?></select></div>
        <div class="col-md-2"><select name="id_studio" class="form-select" required><?= opsi($studios, 'id_studio', 'label_studio') ?></select></div>
        <div class="col-md-2"><input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        <div class="col-md-2"><input type="time" name="jam_mulai" class="form-control" value="14:00" required></div>
        <div class="col-md-2"><input type="number" name="harga" class="form-control" placeholder="Harga" value="40000" min="0" required></div>
        <div class="col-md-1"><button type="submit" class="btn btn-accent w-100">Tambah</button></div>
      </form>
    </div>

    <div class="card-dark p-4">
      <h5 class="fw-bold mb-3">Daftar Jadwal Tayang</h5>
      <div class="table-responsive">
        <table class="table table-dark-custom align-middle">
          <thead>
            <tr><th>Film</th><th>Studio</th><th>Tanggal</th><th>Jam</th><th>Harga</th><th width="160">Aksi</th></tr>
          </thead>
          <tbody>
          <?php foreach ($jadwals as $j): $form = 'fJadwal' . (int)$j['id_jadwal']; ?>
            <tr>
              <td>
                <form method="post" id="<?= $form ?>"><input type="hidden" name="aksi" value="edit_jadwal"><input type="hidden" name="id_jadwal" value="<?= (int)$j['id_jadwal'] ?>"></form>
                <select name="id_film" form="<?= $form ?>" class="form-select form-select-sm"><?= opsi($films, 'id_film', 'judul', $j['id_film']) ?></select>
              </td>
              <td><select name="id_studio" form="<?= $form ?>" class="form-select form-select-sm"><?= opsi($studios, 'id_studio', 'label_studio', $j['id_studio']) ?></select></td>
              <td><input type="date" name="tanggal" form="<?= $form ?>" class="form-control form-control-sm" value="<?= e($j['tanggal']) ?>" required></td>
              <td><input type="time" name="jam_mulai" form="<?= $form ?>" class="form-control form-control-sm" value="<?= e(substr($j['jam_mulai'], 0, 5)) ?>" required></td>
              <td><input type="number" name="harga" form="<?= $form ?>" class="form-control form-control-sm" value="<?= (int)$j['harga'] ?>" min="0" required></td>
              <td class="d-flex gap-1">
                <button type="submit" form="<?= $form ?>" class="btn btn-sm btn-accent">Edit</button>
                <form method="post" onsubmit="return confirm('Hapus jadwal ini?')">
                  <input type="hidden" name="aksi" value="hapus_jadwal">
                  <input type="hidden" name="id_jadwal" value="<?= (int)$j['id_jadwal'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

