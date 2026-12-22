# JOMOKCINEMA

> 🌐 [English](README.md) | **Bahasa Indonesia**
> 🚀 **Demo Live:** https://jomokcinema-821070928982.asia-south1.run.app

Sistem pemesanan tiket bioskop berbasis web (**PHP + MySQL/MariaDB** untuk lokal XAMPP/Laragon, plus versi live cloud) dengan dua role: **admin** dan **client**.

## Cara menjalankan

**Windows + XAMPP** (PHP 7.4 ke atas)
1. Buka XAMPP Control Panel, Start **Apache** dan **MySQL**.
2. Salin folder `jomokcinema` ke `C:\xampp\htdocs\`.
3. Import database. HeidiSQL: host `127.0.0.1`, user `root`, password kosong, tab Query, File > Load SQL file, pilih `database/jomokcinema.sql`, tekan F9. Atau lewat http://localhost/phpmyadmin tab Import. Database `db_jomokcinema` dibuat otomatis.
4. Buka http://localhost/jomokcinema/

**Laragon**: salin ke `C:\laragon\www\jomokcinema`, Start All, import SQL yang sama, buka http://localhost/jomokcinema/

Kalau user, password, atau port MySQL kamu berbeda, ubah di `app/config.php`.

## Akun demo

**Lokal (XAMPP / Laragon — PHP + MySQL):**

| Role | Email | Password |
|---|---|---|
| Admin | admin@jomokcinema.com | admin123 |
| Client | client@jomokcinema.com | client123 |

Client baru bisa daftar sendiri lewat tombol Daftar.

**Demo Live Cloud:**
- Menggunakan **Masuk dengan Google** sekali klik (tanpa daftar password manual).
- Masuk dengan akun Google pemilik/admin yang terdaftar akan membuka **Panel Admin** (*Film*, *Jadwal*, *Pesanan*, *Laporan*) sekaligus tombol **Mode Client Demo** di navbar untuk mencoba tampilan pembeli tanpa perlu ganti akun.
- Akun Google lainnya otomatis masuk sebagai **Client**.
- Dilengkapi peta interaktif **Lokasi Bioskop** (*Ngawi*, *Jakarta*, *Surabaya*), filter kalender bulanan visual, serta rating bintang demo.

## Alur dan hak akses
- **Client**: lihat film, pilih kursi, bayar, terima e-ticket, lihat Pesanan Saya dan notifikasi.
- **Admin**: Panel Admin (film, jadwal, studio, metode bayar, akun, pesanan, konfirmasi pembayaran tunai) Laporan penjualan (per film, per bulan, per hari), dan Log Notifikasi.
- Pesanan menahan kursi selama 15 menit. Lewat batas itu pesanan batal otomatis dan kursi bebas lagi.

## Simulasi pembayaran
- **QRIS**: QR unik per pesanan. Scan dari HP (satu Wi-Fi dengan laptop, buka situs lewat IP laptop, mis. `http://192.168.1.5/jomokcinema/`) atau klik "Buka simulator JomokPay". Masukkan PIN `123456`.
- **Transfer (Virtual Account)**: salin nomor VA, tempel di simulator m-banking, masukkan PIN `123456`.
- **Tunai**: tunjukkan kode ke admin, admin mengubah status pesanan jadi lunas di panel.
- Halaman checkout mengecek status tiap 3 detik, begitu lunas langsung pindah ke e-ticket.

## Notifikasi nyata
Notifikasi dalam aplikasi (ikon lonceng) selalu jalan. Agar email dan WhatsApp benar-benar terkirim, isi `app/config.php`:
- `$wa_token`: token Fonnte (fonnte.com, hubungkan nomor WhatsApp dengan scan QR).
- `$smtp_user` dan `$smtp_pass`: akun Gmail dan Sandi Aplikasi 16 digit (Akun Google > Keamanan > Verifikasi 2 langkah > Sandi aplikasi).

Selama kosong, email dan WA tercatat "gagal" di Log Notifikasi, dan tombol "Kirim ke WhatsApp/Email" di e-ticket tetap bisa dipakai.

## Fitur tambahan
- **Filter film** di beranda: dropdown genre, kalender tanggal (hanya hari yang punya jadwal bisa dipilih), rating usia (13+, 17+, dst.), dan rating bintang, plus tombol Reset.
- **Rating bintang**: client yang tiketnya sudah lunas bisa memberi 1 sampai 5 bintang di halaman Pesanan Saya atau E-Ticket (satu rating per film, bisa diubah). Rata-ratanya tampil di kartu film. Kalau database sudah terlanjur diimport, jalankan `database/migrasi_rating_bintang.sql` (HeidiSQL: File > Load SQL file > F9), data lain tidak terhapus.
- **Logo**: taruh gambar di `assets/img/logo.png` (atau `.jpg`, `.webp`, `.svg`) dan otomatis dipakai di navbar dan tab browser. File bawaannya `logo.svg`.
- **Laporan admin** (menu Laporan): per film, per bulan, dan per hari. Hanya pesanan lunas, dihitung per tanggal bayar, bisa dicetak atau disimpan sebagai PDF.
- **Lupa password**: tautan reset berlaku 30 menit, dikirim lewat email dan WhatsApp (butuh kredensial di `app/config.php`). Selama kredensial kosong dan `tampilkan_tautan_reset` bernilai `true`, tautannya ditampilkan di layar sebagai mode demo. Isi `false` kalau dipakai di server sungguhan, dan ganti `kunci_rahasia` dengan teks acakmu sendiri.
- **Tampilkan/sembunyikan password** lewat ikon mata di semua kolom password.

## Struktur
```
jomokcinema/
├─ index.php          beranda (publik)
├─ auth/              login, daftar, logout, lupa_password, reset_password
├─ client/            pesan, buat_pesanan, checkout, tiket, riwayat, notifikasi, beri_rating
├─ admin/             index (panel admin), laporan, log_notifikasi
├─ pembayaran/        simulator JomokPay
├─ api/               kursi, status (JSON untuk pembaruan otomatis)
├─ app/               logika aplikasi, tidak dibuka lewat browser
│  ├─ config.php      semua pengaturan: database, PIN, email, WhatsApp
│  ├─ bootstrap.php   pintu masuk tunggal
│  ├─ helpers.php, poster.php, database.php, auth.php
│  ├─ repositories/   query SQL per entitas: film, jadwal, pesanan, akun, notifikasi, laporan, rating
│  ├─ services/       aturan bisnis: pembayaran, tiket, reset password, pengirim email/WhatsApp
│  └─ aksi_admin.php  aksi form di panel admin
├─ views/             tampilan HTML: layout, per halaman, email
├─ assets/            css, js, poster, img (logo)
├─ database/          jomokcinema.sql
└─ dokumentasi/       ERD & LRS (13 tabel 3NF), Laporan (.docx), & Presentasi (.pptx)
```

Aturan alur kode: halaman (folder `auth`, `client`, `admin`, `api`) hanya membaca input, memanggil `app/`, lalu menampilkan `views/`. SQL hanya ada di `app/repositories` dan `app/services`, HTML hanya di `views/`, logika JavaScript di `assets/js/`.

## Masalah umum
- "Koneksi database gagal": MySQL belum Start, SQL belum diimport, atau password di `app/config.php` tidak cocok.
- Apache tidak mau Start: port 80 dipakai program lain (Skype, IIS). Ganti port Apache atau matikan program itu.
- QR tidak terbuka di HP: pakai IP laptop (bukan `localhost`) dan izinkan Apache di Windows Firewall.
