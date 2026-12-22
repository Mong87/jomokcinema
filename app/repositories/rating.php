<?php
/** Rating bintang (1-5) dari client untuk film yang tiketnya sudah dibeli. Satu client satu rating per film. */

/** [id_film => bintang] yang sudah diberikan akun ini. */
function rating_milik_user(int $id_user): array
{
    return array_map('intval', q('SELECT id_film, bintang FROM rating_film WHERE id_user = ?', [$id_user])->fetchAll(PDO::FETCH_KEY_PAIR));
}

/** Boleh menilai hanya kalau punya tiket dari pesanan lunas untuk film ini. */
function rating_boleh(int $id_user, int $id_film): bool
{
    return (bool)q("SELECT 1 FROM tiket t
                    JOIN pemesanan p     ON p.id_pemesanan = t.id_pemesanan
                    JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
                    WHERE p.id_user = ? AND p.status = 'lunas' AND j.id_film = ? LIMIT 1", [$id_user, $id_film])->fetchColumn();
}

/** Simpan rating baru atau ubah rating lama. */
function rating_simpan(int $id_user, int $id_film, int $bintang): void
{
    if ($bintang < 1 || $bintang > 5) throw new Exception('Pilih 1 sampai 5 bintang.');
    if (!rating_boleh($id_user, $id_film)) throw new Exception('Rating hanya bisa diberikan untuk film yang tiketnya sudah kamu beli.');
    q('INSERT INTO rating_film (id_user, id_film, bintang) VALUES (?,?,?)
       ON DUPLICATE KEY UPDATE bintang = ?, dibuat = NOW()', [$id_user, $id_film, $bintang, $bintang]);
}
