<?php
/**
 * Lupa password. Tautan reset memakai token bertanda tangan, tanpa tabel tambahan: "id.kedaluwarsa.tanda".
 * tanda = HMAC(kunci rahasia, id | kedaluwarsa | hash password lama). Karena hash password ikut dihitung,
 * tautan otomatis tidak berlaku lagi begitu password diganti.
 */

function reset_token_tanda(array $akun, int $kedaluwarsa): string
{
    return hash_hmac('sha256', $akun['id_user'] . '|' . $kedaluwarsa . '|' . $akun['password'], (string)config('kunci_rahasia'));
}

function reset_token_buat(array $akun): string
{
    $kedaluwarsa = time() + (int)config('reset_menit') * 60;
    return $akun['id_user'] . '.' . $kedaluwarsa . '.' . reset_token_tanda($akun, $kedaluwarsa);
}

/** True bila token milik akun ini, belum kedaluwarsa, dan password belum berubah sejak token dibuat. */
function reset_token_sah(string $token, array $akun): bool
{
    $bagian = explode('.', $token);
    if (count($bagian) !== 3 || !ctype_digit($bagian[0]) || !ctype_digit($bagian[1])) return false;
    return (int)$bagian[0] === (int)$akun['id_user']
        && (int)$bagian[1] >= time()
        && hash_equals(reset_token_tanda($akun, (int)$bagian[1]), $bagian[2]);
}

/** Akun pemilik token yang masih sah, atau null. */
function reset_token_cek(string $token): ?array
{
    $id   = (int)explode('.', $token)[0];
    $akun = $id ? akun_cari($id) : null;
    return ($akun && reset_token_sah($token, $akun)) ? $akun : null;
}

/**
 * Kirim tautan reset lewat email dan WhatsApp. Null bila email tidak terdaftar.
 * Hasil: ['tautan', 'email', 'wa', 'tampil_tautan']. tampil_tautan = mode demo (kirim gagal, tautan ditampilkan di layar).
 */
function reset_password_minta(string $email): ?array
{
    $akun = akun_cari_email(trim($email));
    if (!$akun) return null;

    $tautan = url_absolut('auth/reset_password.php?token=' . reset_token_buat($akun));
    $menit  = (int)config('reset_menit');
    $teks   = "Halo {$akun['nama']}, kami menerima permintaan reset password JOMOKCINEMA.\n"
            . "Buka tautan ini dalam $menit menit untuk membuat password baru:\n$tautan\n\n"
            . 'Abaikan pesan ini kalau bukan kamu yang meminta.';
    $emailOk = kirim_email($akun['email'], 'Reset password JOMOKCINEMA', render('email/reset_password', ['nama' => $akun['nama'], 'tautan' => $tautan, 'menit' => $menit]));
    $waOk    = !empty($akun['no_hp']) && kirim_whatsapp($akun['no_hp'], $teks);

    // Catatan di log sengaja tidak menyimpan tautannya (isinya token).
    notif_simpan($akun['id_user'], 'Permintaan reset password', 'Tautan reset dikirim ke email.', 'email', $akun['email'], $emailOk ? 'terkirim' : 'gagal');
    if (!empty($akun['no_hp'])) notif_simpan($akun['id_user'], 'Permintaan reset password', 'Tautan reset dikirim ke WhatsApp.', 'wa', $akun['no_hp'], $waOk ? 'terkirim' : 'gagal');

    return ['tautan' => $tautan, 'email' => $emailOk, 'wa' => $waOk, 'tampil_tautan' => (bool)config('tampilkan_tautan_reset') && !$emailOk && !$waOk];
}

/** Simpan password baru dari form reset. Melempar Exception berisi pesan bila tidak valid. */
function reset_password_ganti(array $akun, string $baru, string $ulang): void
{
    if (strlen($baru) < 6) throw new Exception('Password minimal 6 karakter.');
    if ($baru !== $ulang)  throw new Exception('Konfirmasi password tidak sama.');
    akun_ganti_password((int)$akun['id_user'], $baru);
    notif_simpan((int)$akun['id_user'], 'Password diubah', 'Password akunmu baru saja diubah. Kalau bukan kamu, segera hubungi admin.');
}
