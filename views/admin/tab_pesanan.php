  <div class="tab-pane fade" id="tab-pesanan">
    <div class="card-dark p-4">
      <h5 class="fw-bold mb-3">Daftar Pemesanan Tiket</h5>
      <div class="table-responsive">
        <table class="table table-dark-custom align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Pemesan</th>
              <th>Film & Kursi</th>
              <th>Total</th>
              <th>Status Pembayaran</th>
              <th width="160">Aksi</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($pesanans as $p): ?>
            <tr>
              <td>#<?= (int)$p['id_pemesanan'] ?></td>
              <td>
                <strong><?= e($p['nama_pelanggan']) ?></strong><br>
                <small class="text-muted"><?= e($p['email_pelanggan']) ?></small>
              </td>
              <td>
                <div><?= e($p['info_film'] ?? '-') ?></div>
                <small class="text-muted">Kursi: <?= e($p['kursi'] ?? '-') ?> (<?= (int)$p['jumlah_tiket'] ?> tiket)</small>
              </td>
              <td><?= rupiah($p['total_bayar']) ?></td>
              <td>
                <form method="post" id="pEdit<?= (int)$p['id_pemesanan'] ?>" class="d-flex gap-1">
                  <input type="hidden" name="aksi" value="edit_pesanan">
                  <input type="hidden" name="id_pemesanan" value="<?= (int)$p['id_pemesanan'] ?>">
                  <select name="status" class="form-select form-select-sm">
                    <option value="menunggu" <?= $p['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                    <option value="lunas" <?= $p['status'] === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                    <option value="batal" <?= $p['status'] === 'batal' ? 'selected' : '' ?>>Batal</option>
                  </select>
                </form>
              </td>
              <td class="d-flex gap-1">
                <button type="submit" form="pEdit<?= (int)$p['id_pemesanan'] ?>" class="btn btn-sm btn-accent"><?= ikon('save', 'ic-sm') ?> Simpan</button>
                <?php if ($p['status'] === 'lunas'): ?>
                  <a href="<?= e(url('client/tiket.php?id=' . (int)$p['id_pemesanan'])) ?>" class="btn btn-sm btn-outline-light" title="Lihat Tiket" aria-label="Lihat Tiket"><?= ikon('ticket', 'ic-sm ic-tilt') ?></a>
                <?php endif; ?>
                  <form method="post" onsubmit="return confirm('Hapus transaksi ini?')">
                    <input type="hidden" name="aksi" value="hapus_pesanan">
                    <input type="hidden" name="id_pemesanan" value="<?= (int)$p['id_pemesanan'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus" aria-label="Hapus"><?= ikon('trash', 'ic-sm') ?></button>
                  </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

