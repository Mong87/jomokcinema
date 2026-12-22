<?php
/** Jadwal tayang, studio, dan kursi. */

function cabang_semua(): array { return q('SELECT * FROM cabang ORDER BY id_cabang')->fetchAll(); }

function studio_semua(): array
{
    return q("SELECT s.*, c.nama_cabang, c.kota, CONCAT(s.nama_studio, ' — ', c.kota) AS label_studio
              FROM studio s JOIN cabang c ON c.id_cabang = s.id_cabang ORDER BY s.id_studio")->fetchAll();
}

function jadwal_cari(int $id): ?array
{
    return q('SELECT j.*, f.judul, s.nama_studio, s.tipe, c.nama_cabang, c.kota
              FROM jadwal_tayang j
              JOIN film f ON f.id_film = j.id_film
              JOIN studio s ON s.id_studio = j.id_studio
              JOIN cabang c ON c.id_cabang = s.id_cabang
              WHERE j.id_jadwal = ?', [$id])->fetch() ?: null;
}

function jadwal_semua(): array
{
    return q('SELECT j.*, f.judul, s.nama_studio, c.nama_cabang
              FROM jadwal_tayang j
              JOIN film f ON f.id_film = j.id_film
              JOIN studio s ON s.id_studio = j.id_studio
              JOIN cabang c ON c.id_cabang = s.id_cabang
              ORDER BY j.tanggal DESC, j.jam_mulai ASC')->fetchAll();
}

/** Tambah (id = 0) atau ubah jadwal dari input form. */
function jadwal_simpan(array $in, int $id = 0): void
{
    $nilai = [(int)$in['id_film'], (int)$in['id_studio'], $in['tanggal'], $in['jam_mulai'], (float)$in['harga']];
    if ($id) {
        q('UPDATE jadwal_tayang SET id_film = ?, id_studio = ?, tanggal = ?, jam_mulai = ?, harga = ? WHERE id_jadwal = ?',
          array_merge($nilai, [$id]));
    } else {
        q('INSERT INTO jadwal_tayang (id_film, id_studio, tanggal, jam_mulai, harga) VALUES (?,?,?,?,?)', $nilai);
    }
}

function jadwal_hapus(int $id): void
{
    transaksi(function () use ($id) {
        q('DELETE FROM tiket WHERE id_jadwal = ?', [$id]);
        q('DELETE FROM jadwal_tayang WHERE id_jadwal = ?', [$id]);
    });
}

/** Semua kursi studio, dengan penanda sudah terisi untuk jadwal ini. */
function kursi_jadwal(int $id_jadwal, int $id_studio): array
{
    return q('SELECT k.id_kursi, k.baris, k.nomor,
                     EXISTS(SELECT 1 FROM tiket t WHERE t.id_jadwal = ? AND t.id_kursi = k.id_kursi) AS terisi
              FROM kursi k WHERE k.id_studio = ? ORDER BY k.baris, k.nomor', [$id_jadwal, $id_studio])->fetchAll();
}

/** Id kursi yang sudah terisi pada jadwal (dipakai pembaruan otomatis di halaman pilih kursi). */
function kursi_terisi(int $id_jadwal): array
{
    return array_map('intval', q('SELECT id_kursi FROM tiket WHERE id_jadwal = ?', [$id_jadwal])->fetchAll(PDO::FETCH_COLUMN));
}
