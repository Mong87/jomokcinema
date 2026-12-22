<?php
/** Pemesanan: dibuat client, dilunasi lewat pembayaran, dikelola admin. */

const STATUS_PESANAN = ['menunggu', 'lunas', 'batal'];

/** Batalkan pesanan yang lewat batas bayar dan bebaskan kursinya. */
function pesanan_bersihkan_kadaluarsa(): void
{
    db()->exec("UPDATE pemesanan SET status = 'batal' WHERE status = 'menunggu' AND batas_bayar < NOW()");
    db()->exec("DELETE t FROM tiket t JOIN pemesanan p ON p.id_pemesanan = t.id_pemesanan WHERE p.status = 'batal'");
}

/** Detail pesanan: total, status, metode, token bayar, dan sisa waktu (detik). */
function pesanan_cari(int $id): ?array
{
    return q('SELECT v.id_pemesanan, v.total_bayar, v.jumlah_tiket, v.status, p.id_user, p.id_metode, p.kode_bayar,
                     TIMESTAMPDIFF(SECOND, NOW(), p.batas_bayar) AS sisa
              FROM v_total_pemesanan v JOIN pemesanan p ON p.id_pemesanan = v.id_pemesanan
              WHERE v.id_pemesanan = ?', [$id])->fetch() ?: null;
}

/** Pesanan milik $akun (admin boleh semua). Null kalau bukan miliknya. */
function pesanan_milik(int $id, array $akun): ?array
{
    $pesanan = pesanan_cari($id);
    $boleh = $pesanan && ($akun['role'] === 'admin' || (int)$pesanan['id_user'] === (int)$akun['id_user']);
    return $boleh ? $pesanan : null;
}

/** Film, jadwal, studio, dan daftar kursi dari satu pesanan. */
function pesanan_ringkasan(int $id): ?array
{
    return q("SELECT f.judul, j.tanggal, TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam, s.nama_studio, c.nama_cabang,
                     GROUP_CONCAT(CONCAT(k.baris, k.nomor) ORDER BY k.baris, k.nomor SEPARATOR ', ') AS kursi
              FROM tiket t
              JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
              JOIN film f ON f.id_film = j.id_film
              JOIN studio s ON s.id_studio = j.id_studio
              JOIN cabang c ON c.id_cabang = s.id_cabang
              JOIN kursi k ON k.id_kursi = t.id_kursi
              WHERE t.id_pemesanan = ?
              GROUP BY f.judul, j.tanggal, j.jam_mulai, s.nama_studio, c.nama_cabang", [$id])->fetch() ?: null;
}

/** Riwayat pesanan satu akun. */
function pesanan_milik_user(int $id_user): array
{
    return q("SELECT v.id_pemesanan, v.jumlah_tiket, v.total_bayar, v.status, p.tanggal_pesan,
                     (SELECT j.id_film FROM tiket t JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
                       WHERE t.id_pemesanan = v.id_pemesanan LIMIT 1) AS id_film,
                     (SELECT CONCAT(f.judul, ' · ', j.tanggal, ' ', TIME_FORMAT(j.jam_mulai, '%H:%i'))
                        FROM tiket t JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal JOIN film f ON f.id_film = j.id_film
                       WHERE t.id_pemesanan = v.id_pemesanan LIMIT 1) AS film_jadwal
              FROM v_total_pemesanan v JOIN pemesanan p ON p.id_pemesanan = v.id_pemesanan
              WHERE p.id_user = ? ORDER BY p.tanggal_pesan DESC", [$id_user])->fetchAll();
}

/** Semua pesanan untuk panel admin. */
function pesanan_semua(): array
{
    return q("SELECT v.id_pemesanan, v.jumlah_tiket, v.total_bayar, v.status, p.tanggal_pesan,
                     pl.nama AS nama_pelanggan, pl.email AS email_pelanggan,
                     (SELECT CONCAT(f.judul, ' · ', j.tanggal, ' ', TIME_FORMAT(j.jam_mulai, '%H:%i'))
                        FROM tiket t JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal JOIN film f ON f.id_film = j.id_film
                       WHERE t.id_pemesanan = v.id_pemesanan LIMIT 1) AS info_film,
                     (SELECT GROUP_CONCAT(CONCAT(k.baris, k.nomor) ORDER BY k.baris, k.nomor SEPARATOR ', ')
                        FROM tiket t JOIN kursi k ON k.id_kursi = t.id_kursi
                       WHERE t.id_pemesanan = v.id_pemesanan) AS kursi
              FROM v_total_pemesanan v
              JOIN pemesanan p ON p.id_pemesanan = v.id_pemesanan
              JOIN pelanggan pl ON pl.id_pelanggan = v.id_pelanggan
              ORDER BY p.id_pemesanan DESC")->fetchAll();
}

/** Buat pesanan + tiket untuk kursi terpilih. Kursi ditahan sampai batas bayar. Kembalikan id pesanan. */
function pesanan_buat(array $akun, int $id_jadwal, array $id_kursi): int
{
    if (!$id_kursi) throw new Exception('Pilih minimal satu kursi.');
    return transaksi(function () use ($akun, $id_jadwal, $id_kursi) {
        q('INSERT INTO pemesanan (id_pelanggan, id_user, batas_bayar) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))',
          [pelanggan_sinkron($akun), $akun['id_user'], (int)config('batas_bayar_menit')]);
        $id = (int)db()->lastInsertId();

        foreach ($id_kursi as $kursi) {
            $valid = q('SELECT 1 FROM kursi k JOIN jadwal_tayang j ON j.id_studio = k.id_studio
                        WHERE j.id_jadwal = ? AND k.id_kursi = ?', [$id_jadwal, $kursi])->fetchColumn();
            if (!$valid) throw new Exception('Kursi tidak valid untuk jadwal ini.');
            q('INSERT INTO tiket (id_pemesanan, id_jadwal, id_kursi) VALUES (?, ?, ?)', [$id, $id_jadwal, $kursi]);
            $id_tiket = (int)db()->lastInsertId();
            q('UPDATE tiket SET kode_tiket = ? WHERE id_tiket = ?', [kode_tiket($id_tiket), $id_tiket]);
        }
        return $id;
    });
}

/** Ubah status ke 'menunggu' atau 'batal' (batal melepas kursi). Untuk 'lunas' pakai lunasi_pesanan(). */
function pesanan_ubah_status(int $id, string $status): void
{
    if (!in_array($status, STATUS_PESANAN, true)) throw new Exception('Status tidak valid.');
    if ($status === 'lunas') throw new LogicException('Pelunasan lewat lunasi_pesanan().');
    transaksi(function () use ($id, $status) {
        q('UPDATE pemesanan SET status = ? WHERE id_pemesanan = ?', [$status, $id]);
        if ($status === 'batal') q('DELETE FROM tiket WHERE id_pemesanan = ?', [$id]);
    });
}

function pesanan_hapus(int $id): void
{
    transaksi(function () use ($id) {
        q('DELETE FROM pembayaran WHERE id_pemesanan = ?', [$id]);
        q('DELETE FROM tiket WHERE id_pemesanan = ?', [$id]);
        q('DELETE FROM pemesanan WHERE id_pemesanan = ?', [$id]);
    });
}

/** Angka ringkasan untuk dashboard admin. */
function statistik_ringkas(): array
{
    return q("SELECT (SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran) AS pendapatan,
                     (SELECT COUNT(*) FROM pemesanan WHERE status = 'lunas') AS lunas,
                     (SELECT COUNT(*) FROM pemesanan WHERE status = 'menunggu') AS menunggu,
                     (SELECT COUNT(*) FROM users WHERE role = 'client') AS client")->fetch();
}
