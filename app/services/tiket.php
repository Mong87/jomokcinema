<?php
/** E-ticket: data tiket, isi pesan (WhatsApp/email), dan pengirimannya. */

/** Tiket dari pesanan yang sudah lunas, lengkap dengan data pemesan. */
function tiket_detail(int $id_pemesanan): array
{
    $baris = q("SELECT t.id_tiket, t.kode_tiket, f.id_film, f.judul, j.tanggal, TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam,
                       s.nama_studio, s.tipe, c.nama_cabang, CONCAT(k.baris, k.nomor) AS kursi, pl.nama, pl.email, pl.no_hp
                FROM tiket t
                JOIN pemesanan p     ON p.id_pemesanan = t.id_pemesanan
                JOIN pelanggan pl    ON pl.id_pelanggan = p.id_pelanggan
                JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
                JOIN film f          ON f.id_film = j.id_film
                JOIN studio s        ON s.id_studio = j.id_studio
                JOIN cabang c        ON c.id_cabang = s.id_cabang
                JOIN kursi k         ON k.id_kursi = t.id_kursi
                WHERE t.id_pemesanan = ? AND p.status = 'lunas'
                ORDER BY k.baris, k.nomor", [$id_pemesanan])->fetchAll();

    return array_map(function ($t) {
        $t['kode'] = $t['kode_tiket'] ?: kode_tiket($t['id_tiket']);
        return $t;
    }, $baris);
}

/** Isi pesan e-ticket (teks WhatsApp, email HTML, tautan kirim manual). Null bila belum lunas. */
function tiket_paket(int $id_pemesanan): ?array
{
    $tiket = tiket_detail($id_pemesanan);
    if (!$tiket) return null;
    $bayar = pembayaran_cari($id_pemesanan);
    $t0    = $tiket[0];

    $isi = [
        'nama'   => $t0['nama'],
        'film'   => $t0['judul'],
        'studio' => $t0['nama_studio'] . ' (' . $t0['tipe'] . ')',
        'jadwal' => $t0['tanggal'] . ' pukul ' . $t0['jam'] . ' WIB',
        'kursi'  => implode(', ', array_column($tiket, 'kursi')),
        'kode'   => implode(', ', array_map(function ($t) { return $t['kursi'] . ' (' . $t['kode'] . ')'; }, $tiket)),
        'total'  => $bayar ? rupiah($bayar['jumlah']) : '-',
        'ref'    => $bayar['kode_referensi'] ?? '-',
        'link'   => url_absolut('client/tiket.php?id=' . $id_pemesanan),
    ];
    $teksWa = "*E-TICKET JOMOKCINEMA*\n\n"
        . "Halo *{$isi['nama']}*, pembayaran tiket kamu telah berhasil!\n\n"
        . "Film: *{$isi['film']}*\nStudio: {$isi['studio']}\nJadwal: {$isi['jadwal']}\n"
        . "Kursi: *{$isi['kursi']}*\nKode Tiket: {$isi['kode']}\n"
        . "Total Bayar: {$isi['total']} (Ref: {$isi['ref']})\n\n"
        . "Lihat & Cetak E-Ticket:\n{$isi['link']}";
    $subjek = 'E-Ticket JOMOKCINEMA: ' . $t0['judul'] . ' (' . $t0['tanggal'] . ')';

    return [
        'email'        => $t0['email'],
        'no_hp'        => $t0['no_hp'],
        'teks_wa'      => $teksWa,
        'subjek_email' => $subjek,
        'html_email'   => render('email/tiket', $isi),
        'wa_url'       => 'https://wa.me/' . format_nomor_wa($t0['no_hp']) . '?text=' . rawurlencode($teksWa),
        'mailto_url'   => 'mailto:' . rawurlencode($t0['email']) . '?subject=' . rawurlencode($subjek)
                          . '&body=' . rawurlencode(str_replace('*', '', $teksWa)),
    ];
}

/** Kirim e-ticket lewat WhatsApp dan email, catat hasilnya di notifikasi. Kembalikan ['wa' => bool, 'email' => bool]. */
function tiket_kirim_notifikasi(int $id_pemesanan): array
{
    $paket = tiket_paket($id_pemesanan);
    if (!$paket) return ['wa' => false, 'email' => false];

    $wa    = kirim_whatsapp($paket['no_hp'], $paket['teks_wa']);
    $email = kirim_email($paket['email'], $paket['subjek_email'], $paket['html_email']);
    $uid   = q('SELECT id_user FROM pemesanan WHERE id_pemesanan = ?', [$id_pemesanan])->fetchColumn() ?: null;

    notif_simpan($uid, 'Pembayaran berhasil', "Pesanan #$id_pemesanan lunas. E-ticket sudah terbit, buka menu Pesanan Saya.");
    notif_simpan($uid, $paket['subjek_email'], $paket['teks_wa'], 'email', $paket['email'], $email ? 'terkirim' : 'gagal');
    if (!empty($paket['no_hp'])) notif_simpan($uid, 'E-ticket via WhatsApp', $paket['teks_wa'], 'wa', $paket['no_hp'], $wa ? 'terkirim' : 'gagal');

    return ['wa' => $wa, 'email' => $email];
}
