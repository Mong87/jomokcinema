<?php
/** Laporan penjualan. Hanya pesanan lunas; periode dihitung dari tanggal pembayaran. */

/** Satu baris per tiket dari pesanan lunas, lengkap dengan data pembayaran dan jadwal. */
const LAPORAN_DASAR = "FROM tiket t
    JOIN pemesanan p     ON p.id_pemesanan = t.id_pemesanan AND p.status = 'lunas'
    JOIN pembayaran b    ON b.id_pemesanan = p.id_pemesanan
    JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal";

/** Tiga angka yang sama di semua laporan. */
const LAPORAN_ANGKA = 'COUNT(DISTINCT p.id_pemesanan) AS pesanan, COUNT(t.id_tiket) AS tiket, SUM(j.harga) AS pendapatan';

/** Semua film (termasuk yang belum laku) dengan penjualannya pada periode ini. */
function laporan_per_film(string $dari, string $sampai): array
{
    return q('SELECT f.id_film, f.judul AS label, f.genre,
                     COALESCE(x.pesanan, 0) AS pesanan, COALESCE(x.tiket, 0) AS tiket, COALESCE(x.pendapatan, 0) AS pendapatan
              FROM film f
              LEFT JOIN (SELECT j.id_film, ' . LAPORAN_ANGKA . ' ' . LAPORAN_DASAR . '
                         WHERE DATE(b.tanggal_bayar) BETWEEN ? AND ? GROUP BY j.id_film) x ON x.id_film = f.id_film
              ORDER BY COALESCE(x.pendapatan, 0) DESC, f.judul', [$dari, $sampai])->fetchAll();
}

/** Penjualan per tanggal pembayaran (hanya hari yang ada transaksi). */
function laporan_per_hari(string $dari, string $sampai): array
{
    $baris = q('SELECT DATE(b.tanggal_bayar) AS periode, ' . LAPORAN_ANGKA . ' ' . LAPORAN_DASAR . '
                WHERE DATE(b.tanggal_bayar) BETWEEN ? AND ?
                GROUP BY DATE(b.tanggal_bayar) ORDER BY periode DESC', [$dari, $sampai])->fetchAll();
    return array_map(function ($r) { return ['label' => tanggal_pendek($r['periode'], true)] + $r; }, $baris);
}

/** Penjualan 12 bulan dalam satu tahun (bulan tanpa transaksi bernilai 0). */
function laporan_per_bulan(int $tahun): array
{
    $ada = [];
    $baris = q('SELECT MONTH(b.tanggal_bayar) AS bulan, ' . LAPORAN_ANGKA . ' ' . LAPORAN_DASAR . '
                WHERE YEAR(b.tanggal_bayar) = ? GROUP BY MONTH(b.tanggal_bayar)', [$tahun])->fetchAll();
    foreach ($baris as $r) $ada[(int)$r['bulan']] = $r;

    $hasil = [];
    for ($bulan = 1; $bulan <= 12; $bulan++) {
        $r = $ada[$bulan] ?? ['pesanan' => 0, 'tiket' => 0, 'pendapatan' => 0];
        $hasil[] = ['label' => nama_bulan($bulan) . ' ' . $tahun] + $r;
    }
    return $hasil;
}

function laporan_total(array $baris): array
{
    return [
        'pesanan'    => array_sum(array_column($baris, 'pesanan')),
        'tiket'      => array_sum(array_column($baris, 'tiket')),
        'pendapatan' => array_sum(array_column($baris, 'pendapatan')),
    ];
}
