<?php
/** Film dan daftar yang sedang tayang. */

function film_semua(): array { return q('SELECT * FROM film ORDER BY id_film DESC')->fetchAll(); }

/** Film dengan jadwal mulai hari ini, dikelompokkan per film lalu per tanggal. */
function film_tayang(): array
{
    $baris = q("
        SELECT f.id_film, f.judul, f.genre, f.durasi_menit, f.rating_usia, f.sinopsis, f.poster,
               j.id_jadwal, j.tanggal, j.jam_mulai, j.harga, s.nama_studio, c.nama_cabang, c.kota,
               (SELECT ROUND(AVG(r.bintang), 1) FROM rating_film r WHERE r.id_film = f.id_film) AS rata_bintang,
               (SELECT COUNT(*) FROM rating_film r WHERE r.id_film = f.id_film) AS jumlah_rating,
               (SELECT COUNT(*) FROM kursi k WHERE k.id_studio = j.id_studio)
             - (SELECT COUNT(*) FROM tiket t WHERE t.id_jadwal = j.id_jadwal) AS sisa
        FROM jadwal_tayang j
        JOIN film f   ON f.id_film = j.id_film
        JOIN studio s ON s.id_studio = j.id_studio
        JOIN cabang c ON c.id_cabang = s.id_cabang
        WHERE j.tanggal >= CURDATE()
        ORDER BY f.judul, j.tanggal, j.jam_mulai")->fetchAll();

    $film = [];
    foreach ($baris as $r) {
        $film[$r['id_film']]['info'] = $r;
        $film[$r['id_film']]['jadwal'][] = $r;
        $film[$r['id_film']]['per_tanggal'][$r['tanggal']][] = $r;
    }
    return $film;
}

/** Pilihan filter beranda: genre, tanggal tayang (kalender), rating usia, dan rating bintang. */
function film_opsi_filter(array $film): array
{
    $genre = $rating = $tanggal = [];
    foreach ($film as $f) {
        $genre[$f['info']['genre']] = $f['info']['genre'];
        if (strtoupper((string)$f['info']['rating_usia']) !== 'SU') {
            $rating[$f['info']['rating_usia']] = $f['info']['rating_usia'];
        }
        foreach (array_keys($f['per_tanggal']) as $tgl) $tanggal[$tgl] = tanggal_pendek($tgl);
    }
    ksort($genre); ksort($rating); ksort($tanggal);

    $daftar = function (array $peta) {
        $hasil = [];
        foreach ($peta as $nilai => $label) $hasil[] = ['nilai' => (string)$nilai, 'label' => $label];
        return $hasil;
    };
    return [
        ['kunci' => 'genre',   'judul' => 'Genre',       'semua' => 'Semua genre',   'pilihan' => $daftar($genre)],
        ['kunci' => 'tanggal', 'judul' => 'Tanggal',     'semua' => 'Semua tanggal', 'pilihan' => $daftar($tanggal)],
        ['kunci' => 'rating',  'judul' => 'Rating usia', 'semua' => 'Semua usia',    'pilihan' => $daftar($rating)],
        ['kunci' => 'bintang', 'judul' => 'Rating bintang', 'semua' => 'Semua bintang', 'pilihan' => [
            ['nilai' => '4', 'label' => '4 bintang ke atas'], ['nilai' => '3', 'label' => '3 bintang ke atas'], ['nilai' => '2', 'label' => '2 bintang ke atas'],
        ]],
    ];
}

/** Tambah (id = 0) atau ubah film dari input form. */
function film_simpan(array $in, int $id = 0): void
{
    $nilai = [trim($in['judul']), trim($in['genre']), max(1, (int)$in['durasi_menit']),
              trim($in['rating_usia']), trim($in['sinopsis'] ?? ''), trim($in['poster'] ?? '')];
    if ($id) {
        q('UPDATE film SET judul = ?, genre = ?, durasi_menit = ?, rating_usia = ?, sinopsis = ?, poster = ? WHERE id_film = ?',
          array_merge($nilai, [$id]));
    } else {
        q('INSERT INTO film (judul, genre, durasi_menit, rating_usia, sinopsis, poster) VALUES (?,?,?,?,?,?)', $nilai);
    }
}

/** Hapus film beserta jadwal, tiket, dan pembayaran yang terkait. */
function film_hapus(int $id): void
{
    transaksi(function () use ($id) {
        q('DELETE pb FROM pembayaran pb JOIN pemesanan p ON p.id_pemesanan = pb.id_pemesanan
           JOIN tiket t ON t.id_pemesanan = p.id_pemesanan JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal WHERE j.id_film = ?', [$id]);
        q('DELETE t FROM tiket t JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal WHERE j.id_film = ?', [$id]);
        q('DELETE FROM jadwal_tayang WHERE id_film = ?', [$id]);
        q('DELETE FROM film WHERE id_film = ?', [$id]);
    });
}
