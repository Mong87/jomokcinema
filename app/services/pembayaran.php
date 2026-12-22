<?php
/** Metode bayar, tagihan, dan pelunasan pesanan. */

function metode_semua(): array { return q('SELECT * FROM metode_pembayaran ORDER BY id_metode')->fetchAll(); }
function metode_tunai_id(): int { return (int)(q("SELECT id_metode FROM metode_pembayaran WHERE kategori = 'tunai' LIMIT 1")->fetchColumn() ?: 1); }

function pembayaran_cari(int $id_pemesanan): ?array
{
    return q('SELECT m.nama_metode, b.kode_referensi, b.jumlah FROM pembayaran b
              JOIN metode_pembayaran m ON m.id_metode = b.id_metode WHERE b.id_pemesanan = ?', [$id_pemesanan])->fetch() ?: null;
}

/** Nomor Virtual Account unik per pesanan. */
function nomor_va(int $id_pemesanan, string $kode): string
{
    return '8808' . str_pad($id_pemesanan, 6, '0', STR_PAD_LEFT) . substr(sprintf('%u', crc32($kode)), -4);
}

/** Pilih metode bayar (0 = batalkan pilihan). Tiap pilihan membuat token pembayaran baru. */
function pembayaran_pilih_metode(int $id_pemesanan, int $id_metode): void
{
    $ada  = q('SELECT 1 FROM metode_pembayaran WHERE id_metode = ?', [$id_metode])->fetchColumn();
    $kode = $ada ? strtoupper(bin2hex(random_bytes(6))) : null;
    q('UPDATE pemesanan SET id_metode = ?, kode_bayar = ? WHERE id_pemesanan = ?', [$ada ? $id_metode : null, $kode, $id_pemesanan]);
}

/** Tagihan berdasarkan token pembayaran (dipakai simulator). */
function tagihan_cari_kode(string $kode): ?array
{
    return q('SELECT p.id_pemesanan, p.status, p.kode_bayar, m.nama_metode, m.kategori, v.total_bayar,
                     TIMESTAMPDIFF(SECOND, NOW(), p.batas_bayar) AS sisa
              FROM pemesanan p
              JOIN metode_pembayaran m ON m.id_metode = p.id_metode
              JOIN v_total_pemesanan v ON v.id_pemesanan = p.id_pemesanan
              WHERE p.kode_bayar = ?', [$kode])->fetch() ?: null;
}

/**
 * Tandai pesanan lunas, catat pembayarannya, lalu kirim e-ticket.
 * Hanya untuk pesanan "menunggu" yang belum lewat batas bayar.
 * Mengembalikan hasil kirim ['wa' => bool, 'email' => bool].
 */
function lunasi_pesanan(int $id, string $prefix = 'JC', ?int $id_metode = null): array
{
    transaksi(function () use ($id, $prefix, $id_metode) {
        $tagihan = q("SELECT v.total_bayar, p.id_metode FROM v_total_pemesanan v
                      JOIN pemesanan p ON p.id_pemesanan = v.id_pemesanan
                      WHERE v.id_pemesanan = ? AND v.status = 'menunggu' AND (p.batas_bayar IS NULL OR p.batas_bayar >= NOW())", [$id])->fetch();
        if (!$tagihan) throw new Exception('Pesanan tidak valid atau sudah kedaluwarsa.');
        $metode = $id_metode ?: $tagihan['id_metode'];
        if (!$metode) throw new Exception('Metode pembayaran belum dipilih.');

        q('INSERT INTO pembayaran (id_pemesanan, id_metode, jumlah, kode_referensi) VALUES (?,?,?,?)',
          [$id, $metode, $tagihan['total_bayar'], $prefix . date('ymdHis') . $id]);
        q("UPDATE pemesanan SET status = 'lunas' WHERE id_pemesanan = ?", [$id]);
    });
    return tiket_kirim_notifikasi($id);
}

/** Proses pembayaran di simulator JomokPay: cek nomor VA (transfer) dan PIN, lalu lunasi. */
function simulator_bayar(array $tagihan, array $input): void
{
    $va = preg_replace('/\D/', '', $input['va'] ?? '');
    if ($tagihan['kategori'] === 'transfer' && $va !== nomor_va($tagihan['id_pemesanan'], $tagihan['kode_bayar'])) {
        throw new Exception('Nomor Virtual Account tidak ditemukan.');
    }
    if (($input['pin'] ?? '') !== config('pin_simulator')) {
        throw new Exception('PIN salah. PIN demo: ' . config('pin_simulator') . '.');
    }
    lunasi_pesanan($tagihan['id_pemesanan'], strtoupper(substr($tagihan['kategori'], 0, 3)));
}
