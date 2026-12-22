<?php
/** Sesi dan login. Dua role: 'admin' dan 'client'. */

function mulai_sesi(): void { if (session_status() === PHP_SESSION_NONE) session_start(); }
function user(): ?array { return $_SESSION['user'] ?? null; }

/** Data akun yang disimpan di sesi (tanpa password). */
function sesi_data(array $akun): array
{
    return [
        'id_user' => (int)$akun['id_user'],
        'nama'    => $akun['nama'],
        'email'   => $akun['email'],
        'no_hp'   => $akun['no_hp'],
        'role'    => $akun['role'],
    ];
}

function sesi_masuk(array $akun): array
{
    session_regenerate_id(true);
    return $_SESSION['user'] = sesi_data($akun);
}

function sesi_segarkan(int $id_user): void
{
    if ($akun = akun_cari($id_user)) $_SESSION['user'] = sesi_data($akun);
}

function login_coba(string $email, string $password): ?array
{
    $akun = akun_cari_email(trim($email));
    return ($akun && password_verify($password, $akun['password'])) ? sesi_masuk($akun) : null;
}

function keluar(): void
{
    $_SESSION = [];
    session_destroy();
}

/** Halaman tujuan setelah login (relatif dari root aplikasi). */
function halaman_awal(array $akun, string $next = ''): string
{
    return $akun['role'] === 'admin' ? 'admin/index.php' : ($next ?: 'index.php');
}

/** Jalur internal yang aman (halaman .php di aplikasi ini), atau '' bila tidak aman. Dipakai untuk ?next= dan tujuan kembali. */
function jalur_aman($mentah): string
{
    return (is_string($mentah) && preg_match('#^[a-z_/]+\.php(\?[\w=&%.\-]*)?$#i', $mentah)) ? $mentah : '';
}

/** Wajib login (dan role tertentu bila diisi). Mengembalikan data akun. */
function wajib_login(?string $role = null): array
{
    $akun = user();
    if (!$akun) {
        $next = ltrim(substr($_SERVER['REQUEST_URI'], strlen(url())), '/');
        redirect(url('auth/login.php') . '?next=' . urlencode($next));
    }
    if ($role && $akun['role'] !== $role) tolak(403, 'Halaman ini khusus ' . $role . '.');
    return $akun;
}
