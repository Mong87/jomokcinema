<?php
/** Akun login (tabel users) dan kontak pemesan (tabel pelanggan). */

function akun_cari(int $id): ?array { return q('SELECT * FROM users WHERE id_user = ?', [$id])->fetch() ?: null; }
function akun_cari_email(string $email): ?array { return q('SELECT * FROM users WHERE email = ? LIMIT 1', [$email])->fetch() ?: null; }
function akun_semua(): array { return q('SELECT * FROM users ORDER BY id_user')->fetchAll(); }

/** Pesan galat untuk form pendaftaran, atau '' kalau data valid. */
function akun_validasi_daftar(array $in): string
{
    $hp = preg_replace('/[\s-]/', '', $in['no_hp'] ?? '');
    if (trim($in['nama'] ?? '') === '' || !filter_var(trim($in['email'] ?? ''), FILTER_VALIDATE_EMAIL)) return 'Isi nama dan email dengan benar.';
    if (!preg_match('/^(\+62|62|0)8\d{7,11}$/', $hp)) return 'Nomor HP tidak valid. Contoh: 081234567890.';
    if (strlen((string)($in['password'] ?? '')) < 6) return 'Password minimal 6 karakter.';
    return '';
}

/** Daftarkan client baru, kembalikan id akunnya. */
function akun_daftar(array $in): int
{
    q("INSERT INTO users (nama, email, no_hp, password, role) VALUES (?,?,?,?, 'client')",
      [trim($in['nama']), trim($in['email']), trim($in['no_hp']), password_hash($in['password'], PASSWORD_DEFAULT)]);
    return (int)db()->lastInsertId();
}

/** Tambah (id = 0) atau ubah akun. Saat ubah, password kosong berarti tidak diganti. */
function akun_simpan(array $in, int $id = 0): void
{
    $nama  = trim($in['nama']);
    $email = trim($in['email']);
    $role  = (($in['role'] ?? '') === 'admin') ? 'admin' : 'client';
    $pass  = trim($in['password'] ?? '');

    if (!$id) {
        q('INSERT INTO users (nama, email, no_hp, password, role) VALUES (?,?,?,?,?)',
          [$nama, $email, trim($in['no_hp'] ?? '') ?: null, password_hash($pass, PASSWORD_DEFAULT), $role]);
        return;
    }
    $set    = 'nama = ?, email = ?, role = ?';
    $nilai  = [$nama, $email, $role];
    if ($pass !== '') { $set .= ', password = ?'; $nilai[] = password_hash($pass, PASSWORD_DEFAULT); }
    q("UPDATE users SET $set WHERE id_user = ?", array_merge($nilai, [$id]));
}

function akun_hapus(int $id): void { q('DELETE FROM users WHERE id_user = ?', [$id]); }

/** Samakan data kontak pemesan (pelanggan) dengan akun yang login, kembalikan id_pelanggan. */
function pelanggan_sinkron(array $akun): int
{
    $id = q('SELECT id_pelanggan FROM pelanggan WHERE email = ?', [$akun['email']])->fetchColumn();
    if ($id) {
        q('UPDATE pelanggan SET nama = ?, no_hp = ? WHERE id_pelanggan = ?', [$akun['nama'], (string)$akun['no_hp'], $id]);
        return (int)$id;
    }
    q('INSERT INTO pelanggan (nama, email, no_hp) VALUES (?,?,?)', [$akun['nama'], $akun['email'], (string)$akun['no_hp']]);
    return (int)db()->lastInsertId();
}

function akun_ganti_password(int $id, string $password): void
{
    q('UPDATE users SET password = ? WHERE id_user = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
}
