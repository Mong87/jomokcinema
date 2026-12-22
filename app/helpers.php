<?php
/** Fungsi bantu umum: konfigurasi, format, URL, flash, dan render tampilan. */

/** Ambil pengaturan dari app/config.php, mis. config('db.host'). */
function config(string $kunci, $bawaan = null)
{
    static $data = null;
    $data = $data ?? require APP_PATH . '/config.php';
    $nilai = $data;
    foreach (explode('.', $kunci) as $bagian) {
        if (!is_array($nilai) || !array_key_exists($bagian, $nilai)) return $bawaan;
        $nilai = $nilai[$bagian];
    }
    return $nilai;
}

function e($teks): string { return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8'); }
function rupiah($angka): string { return 'Rp ' . number_format((float)$angka, 0, ',', '.'); }
function durasi($menit): string { return floor($menit / 60) . 'j ' . ($menit % 60) . 'm'; }
function kode_tiket($id): string { return 'TKT' . str_pad($id, 6, '0', STR_PAD_LEFT); }

/** URL dari root aplikasi, mis. url('client/pesan.php?id=3'). Aman dipakai dari subfolder. */
function url(string $path = ''): string
{
    static $dasar = null;
    if ($dasar === null) {
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $dasar = preg_replace('#/(auth|client|admin|api|pembayaran)$#', '', $dir);
    }
    return $dasar . '/' . ltrim($path, '/');
}

/** URL lengkap, untuk QR, email, dan WhatsApp. */
function url_absolut(string $path = ''): string
{
    $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $skema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

function redirect(string $tujuan): void { header('Location: ' . $tujuan); exit; }

function json_keluar(array $data, int $kode = 200): void
{
    http_response_code($kode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/** Pesan satu kali tampil (setelah redirect). Tipe: success, danger, warning. */
function flash(string $tipe, string $pesan): void { $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan]; }

function flash_ambil(): array
{
    $pesan = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $pesan;
}

/** Render file views/ menjadi string; tampil() langsung mencetaknya. */
function render(string $view, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require ROOT_PATH . "/views/$view.php";
    return ob_get_clean();
}

function tampil(string $view, array $data = []): void { echo render($view, $data); }

/** Halaman galat sederhana memakai layout situs. */
function tolak(int $kode, string $pesan): void
{
    http_response_code($kode);
    tampil('layout/header', ['judul' => 'Oops']);
    echo '<div class="alert alert-warning">' . e($pesan) . ' <a href="' . e(url('index.php')) . '">Kembali ke beranda</a></div>';
    tampil('layout/footer');
    exit;
}

/** Daftar <option> dari baris hasil query. */
function opsi(array $baris, string $nilai, string $label, $dipilih = null): string
{
    $html = '';
    foreach ($baris as $b) {
        $pilih = ((string)$b[$nilai] === (string)$dipilih) ? ' selected' : '';
        $html .= '<option value="' . e($b[$nilai]) . '"' . $pilih . '>' . e($b[$label]) . '</option>';
    }
    return $html;
}

const HARI_PENDEK   = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const BULAN_PENDEK  = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const BULAN_PANJANG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/** 'Kam, 10 Des' (dengan $tahun = true: 'Kam, 10 Des 2026'). */
function tanggal_pendek(string $tgl, bool $tahun = false): string
{
    $t = strtotime($tgl);
    return HARI_PENDEK[(int)date('w', $t)] . ', ' . date('j', $t) . ' ' . BULAN_PENDEK[(int)date('n', $t) - 1] . ($tahun ? ' ' . date('Y', $t) : '');
}

/** '10 Des 2026'. */
function tanggal_indo(string $tgl): string
{
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . BULAN_PENDEK[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}

/** Nama bulan dari nomor 1-12. */
function nama_bulan(int $nomor): string { return BULAN_PANJANG[$nomor - 1]; }

/** Tanggal 'Y-m-d' yang valid, atau '' bila bukan tanggal. */
function tanggal_valid($teks): string
{
    $d = is_string($teks) ? DateTime::createFromFormat('Y-m-d', $teks) : false;
    return ($d && $d->format('Y-m-d') === $teks) ? $teks : '';
}

/** Logo situs: file pertama yang ada di assets/img/logo.(png|jpg|jpeg|webp|svg). Cukup ganti file itu untuk mengganti logo. */
function logo_url(): string
{
    foreach (['png', 'jpg', 'jpeg', 'webp', 'svg'] as $ekstensi) {
        if (file_exists(ROOT_PATH . "/assets/img/logo.$ekstensi")) return url("assets/img/logo.$ekstensi");
    }
    return '';
}

/** Favicon tab browser: memakai assets/img/favicon.(svg|png|ico) bila ada, lalu jatuh ke logo_url(). */
function favicon_url(): string
{
    foreach (['svg', 'png', 'ico'] as $ekstensi) {
        if (file_exists(ROOT_PATH . "/assets/img/favicon.$ekstensi")) return url("assets/img/favicon.$ekstensi");
    }
    return logo_url();
}

/** Render ikon SVG seragam dari sprite lokal (#ic-<nama>). */
function ikon(string $nama, string $kelas = '', string $label = ''): string
{
    $cls  = trim('ic ' . $kelas);
    $aria = $label !== ''
        ? ' role="img" aria-label="' . e($label) . '"'
        : ' aria-hidden="true"';
    return '<svg class="' . e($cls) . '" width="18" height="18" viewBox="0 0 24 24"' . $aria . ' focusable="false"><use href="#ic-' . e($nama) . '"></use></svg>';
}

/** Deretan 5 bintang untuk rata-rata $rata beserta angka dan jumlah penilai. Null = belum ada rating. */
function bintang(?float $rata, int $jumlah = 0): string
{
    if ($rata === null || $jumlah === 0) return '<span class="small text-muted">Belum ada rating</span>';
    $angka = number_format($rata, 1, ',', '.');
    $html  = '<span class="bintang" role="img" aria-label="Rating ' . e($angka) . ' dari 5" title="' . e($angka) . ' dari 5">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rata >= $i) {
            $html .= ikon('star-fill', 'ic-star');
        } elseif ($rata >= $i - 0.5) {
            $html .= ikon('star-half', 'ic-star');
        } else {
            $html .= ikon('star-fill', 'ic-star kosong');
        }
    }
    return $html . '</span><span class="bintang-angka">' . e($angka) . '</span><span class="text-muted small"> (' . $jumlah . ')</span>';
}
