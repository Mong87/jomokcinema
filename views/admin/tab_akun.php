  <div class="tab-pane fade" id="tab-akun">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="card-dark p-4 h-100">
          <h5 class="fw-bold mb-3">Ubah Email & Password Admin</h5>
          <form method="post">
            <input type="hidden" name="aksi" value="update_profil_admin">
            <div class="mb-2">
              <label class="form-label small">Nama Admin</label>
              <input type="text" name="nama" class="form-control" value="<?= e($me['nama']) ?>" required>
            </div>
            <div class="mb-2">
              <label class="form-label small">Email Admin</label>
              <input type="email" name="email" class="form-control" value="<?= e($me['email']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label small">Password Baru (kosongkan jika tetap)</label>
              <input type="password" name="password" class="form-control" placeholder="Password baru...">
            </div>
            <button type="submit" class="btn btn-accent w-100">Simpan Perubahan Akun</button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="card-dark p-4 mb-4">
          <h5 class="fw-bold mb-3">Tambah Akun Client / Admin Baru</h5>
          <form method="post" class="row g-2">
            <input type="hidden" name="aksi" value="tambah_user">
            <div class="col-md-3"><input type="text" name="nama" class="form-control" placeholder="Nama" required></div>
            <div class="col-md-3"><input type="email" name="email" class="form-control" placeholder="Email" required></div>
            <div class="col-md-3"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
            <div class="col-md-3">
              <select name="role" class="form-select">
                <option value="client">Client</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="col-12 mt-2"><button type="submit" class="btn btn-accent">Tambah Akun</button></div>
          </form>
        </div>

        <div class="card-dark p-4">
          <h5 class="fw-bold mb-3">Daftar Akun Admin & Client</h5>
          <div class="table-responsive">
            <table class="table table-dark-custom align-middle">
              <thead>
                <tr><th>Nama</th><th>Email</th><th>Password Baru</th><th>Role</th><th width="140">Aksi</th></tr>
              </thead>
              <tbody>
              <?php foreach ($users as $u): $form = 'fUser' . (int)$u['id_user']; ?>
                <tr>
                  <td>
                    <form method="post" id="<?= $form ?>"><input type="hidden" name="aksi" value="edit_user"><input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>"></form>
                    <input type="text" name="nama" form="<?= $form ?>" class="form-control form-control-sm" value="<?= e($u['nama']) ?>" required>
                  </td>
                  <td><input type="email" name="email" form="<?= $form ?>" class="form-control form-control-sm" value="<?= e($u['email']) ?>" required></td>
                  <td><input type="password" name="password" form="<?= $form ?>" class="form-control form-control-sm" placeholder="Tetap"></td>
                  <td>
                    <select name="role" form="<?= $form ?>" class="form-select form-select-sm">
                      <option value="client" <?= $u['role'] === 'client' ? 'selected' : '' ?>>Client</option>
                      <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                  </td>
                  <td class="d-flex gap-1">
                    <button type="submit" form="<?= $form ?>" class="btn btn-sm btn-accent">Edit</button>
                    <?php if ((int)$u['id_user'] !== (int)$me['id_user']): ?>
                      <form method="post" onsubmit="return confirm('Hapus akun ini?')">
                        <input type="hidden" name="aksi" value="hapus_user">
                        <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
