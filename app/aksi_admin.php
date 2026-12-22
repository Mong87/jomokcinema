<?php
/**
 * Aksi form di panel admin. Nama aksi dari form (input "aksi") dipetakan ke fungsi aksi_<nama>.
 * Tiap fungsi mengerjakan satu hal lewat repository/service dan mengembalikan pesan sukses.
 */

function jalankan_aksi_admin(array $in, array $me): void
{
    $fungsi = 'aksi_' . preg_replace('/\W/', '', $in['aksi'] ?? '');
    try {
        if (!function_exists($fungsi)) throw new Exception('Aksi tidak dikenal.');
        flash('success', $fungsi($in, $me));
    } catch (PDOException $e) {
        flash('danger', $e->getCode() == '23000'
            ? 'Data ganda atau masih dipakai data lain (mis. email sudah terdaftar).'
            : 'Terjadi kesalahan database.');
    } catch (Exception $e) {
        flash('danger', $e->getMessage());
    }
    redirect(url('admin/index.php'));
}

function aksi_tambah_film(array $in, array $me): string { film_simpan($in); return 'Film baru berhasil ditambahkan.'; }
function aksi_edit_film(array $in, array $me): string { film_simpan($in, (int)$in['id_film']); return 'Data film berhasil diperbarui.'; }
function aksi_hapus_film(array $in, array $me): string { film_hapus((int)$in['id_film']); return 'Film berhasil dihapus.'; }

function aksi_tambah_jadwal(array $in, array $me): string { jadwal_simpan($in); return 'Jadwal tayang berhasil ditambahkan.'; }
function aksi_edit_jadwal(array $in, array $me): string { jadwal_simpan($in, (int)$in['id_jadwal']); return 'Jadwal tayang berhasil diperbarui.'; }
function aksi_hapus_jadwal(array $in, array $me): string { jadwal_hapus((int)$in['id_jadwal']); return 'Jadwal tayang berhasil dihapus.'; }

function aksi_edit_pesanan(array $in, array $me): string
{
    $id      = (int)$in['id_pemesanan'];
    $status  = (string)($in['status'] ?? '');
    $pesanan = pesanan_cari($id);
    if (!$pesanan) throw new Exception('Pesanan tidak ditemukan.');
    if ($pesanan['status'] === $status) return "Status pesanan #$id tidak berubah.";

    if ($status !== 'lunas') {
        pesanan_ubah_status($id, $status);
        return "Status pesanan #$id berhasil diperbarui.";
    }
    $terkirim = array_keys(array_filter(lunasi_pesanan($id, 'KSR', metode_tunai_id())));
    return "Pesanan #$id lunas. Notifikasi: " . ($terkirim ? implode(' dan ', $terkirim) . ' terkirim' : 'tercatat di Log Notifikasi') . '.';
}

function aksi_hapus_pesanan(array $in, array $me): string
{
    pesanan_hapus((int)$in['id_pemesanan']);
    return 'Data pesanan #' . (int)$in['id_pemesanan'] . ' berhasil dihapus.';
}

function aksi_update_profil_admin(array $in, array $me): string
{
    akun_simpan(['role' => $me['role']] + $in, $me['id_user']);
    sesi_segarkan($me['id_user']);
    return 'Profil admin berhasil diperbarui.';
}

function aksi_tambah_user(array $in, array $me): string { akun_simpan($in); return 'Akun baru berhasil ditambahkan.'; }

function aksi_edit_user(array $in, array $me): string
{
    $id = (int)$in['id_user'];
    if ($id === $me['id_user'] && ($in['role'] ?? '') !== 'admin') throw new Exception('Role akun yang sedang dipakai tidak boleh diturunkan.');
    akun_simpan($in, $id);
    if ($id === $me['id_user']) sesi_segarkan($id);
    return 'Data akun berhasil diperbarui.';
}

function aksi_hapus_user(array $in, array $me): string
{
    $id = (int)$in['id_user'];
    if ($id === $me['id_user']) throw new Exception('Tidak dapat menghapus akun yang sedang dipakai.');
    akun_hapus($id);
    return 'Akun berhasil dihapus.';
}
