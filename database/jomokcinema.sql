-- JOMOKCINEMA - Sistem Basis Data (MySQL / MariaDB)
-- Satu file lengkap: struktur tabel, view, data contoh, query demo.
-- Cara pakai: HeidiSQL > tab Query > File > Load SQL file > F9
-- PERHATIAN!: database db_jomokcinema dihapus lalu dibuat ulang dari nol.
-- =====================================================

DROP DATABASE IF EXISTS db_jomokcinema;
CREATE DATABASE db_jomokcinema CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_jomokcinema;

-- -----------------------------------------------------
-- 1. STRUKTUR TABEL (3NF)
-- -----------------------------------------------------


CREATE TABLE users (
  id_user  INT AUTO_INCREMENT PRIMARY KEY,
  nama     VARCHAR(100) NOT NULL,
  email    VARCHAR(100) NOT NULL UNIQUE,
  no_hp    VARCHAR(20)  NULL,
  password VARCHAR(255) NOT NULL,
  role     ENUM('admin','client') NOT NULL DEFAULT 'client'
);

-- Akun demo: admin123 / client123 (disimpan sebagai hash bcrypt)
INSERT INTO users (nama, email, no_hp, password, role) VALUES
('Administrator', 'admin@jomokcinema.com',  '081200000001', '$2y$10$vLC.o3jovwZ0mOR6EojBluI28jwMoqr0KZS5FBf1IgM9DAHGeXHpi', 'admin'),
('Demo Client',   'client@jomokcinema.com', '081200000002', '$2y$10$nzHx20QxIwUq5Ajps5MJPefHDi42x2JjmiG9o2ewwx9aQadYg9bHu', 'client');

CREATE TABLE film (
  id_film      INT AUTO_INCREMENT PRIMARY KEY,
  judul        VARCHAR(150) NOT NULL,
  genre        VARCHAR(50)  NOT NULL,
  durasi_menit INT          NOT NULL CHECK (durasi_menit > 0),
  rating_usia  VARCHAR(5)   NOT NULL,
  sinopsis     TEXT,
  poster       VARCHAR(255) NULL              -- path gambar atau URL
);

CREATE TABLE cabang (
  id_cabang   INT AUTO_INCREMENT PRIMARY KEY,
  nama_cabang VARCHAR(100) NOT NULL UNIQUE,
  kota        VARCHAR(60)  NOT NULL,
  alamat      VARCHAR(255) NOT NULL,
  jam_buka    VARCHAR(50)  NOT NULL DEFAULT '10:00 - 23:30 WIB',
  latitude    DECIMAL(9,6) NULL,
  longitude   DECIMAL(9,6) NULL
);

CREATE TABLE studio (
  id_studio   INT AUTO_INCREMENT PRIMARY KEY,
  id_cabang   INT          NOT NULL,
  nama_studio VARCHAR(50)  NOT NULL,
  tipe        VARCHAR(30)  NOT NULL DEFAULT 'Reguler',
  UNIQUE (id_cabang, nama_studio),
  FOREIGN KEY (id_cabang) REFERENCES cabang(id_cabang) ON DELETE CASCADE
);

CREATE TABLE kursi (
  id_kursi  INT AUTO_INCREMENT PRIMARY KEY,
  id_studio INT     NOT NULL,
  baris     CHAR(1) NOT NULL,
  nomor     INT     NOT NULL,
  UNIQUE (id_studio, baris, nomor),
  FOREIGN KEY (id_studio) REFERENCES studio(id_studio) ON DELETE CASCADE
);

CREATE TABLE jadwal_tayang (
  id_jadwal INT AUTO_INCREMENT PRIMARY KEY,
  id_film   INT           NOT NULL,
  id_studio INT           NOT NULL,
  tanggal   DATE          NOT NULL,
  jam_mulai TIME          NOT NULL,
  harga     DECIMAL(10,2) NOT NULL,
  UNIQUE (id_studio, tanggal, jam_mulai),
  FOREIGN KEY (id_film)   REFERENCES film(id_film),
  FOREIGN KEY (id_studio) REFERENCES studio(id_studio)
);

CREATE TABLE pelanggan (
  id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
  nama         VARCHAR(100) NOT NULL,
  email        VARCHAR(100) NOT NULL UNIQUE,
  no_hp        VARCHAR(20)
);

CREATE TABLE metode_pembayaran (
  id_metode   INT AUTO_INCREMENT PRIMARY KEY,
  nama_metode VARCHAR(50) NOT NULL UNIQUE,
  kategori    ENUM('qris','transfer','tunai') NOT NULL,
  keterangan  VARCHAR(100)
);

CREATE TABLE pemesanan (
  id_pemesanan  INT AUTO_INCREMENT PRIMARY KEY,
  id_pelanggan  INT      NOT NULL,
  tanggal_pesan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  batas_bayar   DATETIME NULL,                 -- lewat batas ini pesanan otomatis batal
  status        ENUM('menunggu','lunas','batal') NOT NULL DEFAULT 'menunggu',
  id_user       INT NULL,                       -- akun pemilik pesanan
  id_metode     INT NULL,                       -- metode yang dipilih saat checkout
  kode_bayar    VARCHAR(20) NULL UNIQUE,        -- token unik untuk QRIS / VA
  FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan),
  FOREIGN KEY (id_user)      REFERENCES users(id_user) ON DELETE SET NULL,
  FOREIGN KEY (id_metode)    REFERENCES metode_pembayaran(id_metode)
);

-- UNIQUE (id_jadwal, id_kursi): satu kursi tidak bisa terjual dua kali di jadwal yang sama
CREATE TABLE tiket (
  id_tiket     INT AUTO_INCREMENT PRIMARY KEY,
  id_pemesanan INT NOT NULL,
  id_jadwal    INT NOT NULL,
  id_kursi     INT NOT NULL,
  kode_tiket   VARCHAR(20) NULL UNIQUE,
  UNIQUE (id_jadwal, id_kursi),
  FOREIGN KEY (id_pemesanan) REFERENCES pemesanan(id_pemesanan) ON DELETE CASCADE,
  FOREIGN KEY (id_jadwal)    REFERENCES jadwal_tayang(id_jadwal),
  FOREIGN KEY (id_kursi)     REFERENCES kursi(id_kursi)
);

-- Satu pemesanan punya satu pembayaran (relasi 1:1 lewat UNIQUE)
CREATE TABLE pembayaran (
  id_pembayaran  INT AUTO_INCREMENT PRIMARY KEY,
  id_pemesanan   INT           NOT NULL UNIQUE,
  id_metode      INT           NOT NULL,
  tanggal_bayar  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  jumlah         DECIMAL(12,2) NOT NULL,
  kode_referensi VARCHAR(30),
  FOREIGN KEY (id_pemesanan) REFERENCES pemesanan(id_pemesanan),
  FOREIGN KEY (id_metode)    REFERENCES metode_pembayaran(id_metode)
);

-- -----------------------------------------------------
-- 2. VIEW (data turunan dihitung, tidak disimpan di tabel)
-- -----------------------------------------------------

-- Notifikasi: kanal app (lonceng), email, wa. Status gagal = kredensial belum diisi.
CREATE TABLE notifikasi (
  id_notif INT AUTO_INCREMENT PRIMARY KEY,
  id_user  INT NULL,
  kanal    ENUM('app','email','wa') NOT NULL DEFAULT 'app',
  tujuan   VARCHAR(100) NULL,
  judul    VARCHAR(150) NOT NULL,
  isi      TEXT,
  status   ENUM('terkirim','gagal') NOT NULL DEFAULT 'terkirim',
  dibaca   TINYINT(1) NOT NULL DEFAULT 0,
  waktu    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

-- Rating bintang 1-5 dari client untuk film yang tiketnya sudah dibeli.
CREATE TABLE rating_film (
  id_rating INT AUTO_INCREMENT PRIMARY KEY,
  id_user   INT      NOT NULL,
  id_film   INT      NOT NULL,
  bintang   TINYINT  NOT NULL CHECK (bintang BETWEEN 1 AND 5),
  dibuat    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (id_user, id_film),            -- satu client satu rating per film
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
  FOREIGN KEY (id_film) REFERENCES film(id_film)  ON DELETE CASCADE
);

CREATE VIEW v_kapasitas_studio AS
SELECT s.id_studio, c.nama_cabang, c.kota, s.nama_studio, s.tipe, COUNT(k.id_kursi) AS kapasitas
FROM studio s
JOIN cabang c ON c.id_cabang = s.id_cabang
LEFT JOIN kursi k ON k.id_studio = s.id_studio
GROUP BY s.id_studio, c.nama_cabang, c.kota, s.nama_studio, s.tipe;

CREATE VIEW v_total_pemesanan AS
SELECT p.id_pemesanan, p.id_pelanggan, p.status,
       COUNT(t.id_tiket)         AS jumlah_tiket,
       COALESCE(SUM(j.harga), 0) AS total_bayar
FROM pemesanan p
LEFT JOIN tiket t         ON t.id_pemesanan = p.id_pemesanan
LEFT JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
GROUP BY p.id_pemesanan, p.id_pelanggan, p.status;

-- -----------------------------------------------------
-- 3. DATA AWAL
-- -----------------------------------------------------

-- Film yang sedang tayang (Des 2026) + spesial JomokCinema. Rating usia = perkiraan, sesuaikan dengan klasifikasi LSF.
INSERT INTO film (judul, genre, durasi_menit, rating_usia, sinopsis, poster) VALUES
('Avengers: Doomsday', 'Aksi', 150, '13+',
 'Saat ambisi Doctor Doom memicu tabrakan tiga semesta, para Avengers, Fantastic Four, dan X-Men terpaksa bersatu demi menghentikan kehancuran multiverse.',
 'assets/posters/avengers-doomsday.jpg'),
('Dune: Part Three', 'Fiksi Ilmiah', 140, '13+',
 'Babak penutup trilogi Denis Villeneuve: Kaisar Paul Atreides menghadapi konsekuensi kekuasaan mutlak, pemberontakan yang memanas, dan konspirasi gelap untuk menggulingkannya.',
 'assets/posters/dune-part-three.jpg'),
('3726 MDPL', 'Drama Romantis', 94, '13+',
 'Setelah empat tahun memendam rasa, Rangga memberanikan diri menyatakan cinta kepada Andini di Puncak Rinjani, namun sosok dari masa lalu kembali menagih kesempatan kedua.',
 'assets/posters/3726-mdpl.jpg'),
('Pulang Kampung', 'Komedi Musikal', 114, 'SU',
 'Daniel, pemuda Batak kelahiran Jakarta, terpaksa pulang ke Danau Toba untuk belajar budaya demi perintah ayahnya, namun justru jatuh cinta pada sepupunya, Uli.',
 'assets/posters/pulang-kampung.jpg'),
('Hajatan Setan', 'Horor', 90, '17+',
 'Misteri kelam dan ritual tradisi berdarah di sebuah desa di Jawa menuntut tumbal manusia, membuka rahasia turun-temurun yang memicu teror supranatural mengancam nyawa.',
 'assets/posters/hajatan-setan.jpg'),
('Violent Night 2', 'Aksi Komedi', 110, '17+',
 'Santa Claus bersama Mrs. Claus kembali beraksi di malam Natal yang penuh kekacauan brutal, memadukan humor gelap dan pertempuran sadis demi menyelamatkan liburan.',
 'assets/posters/violent-night-2.jpg'),
('Ambaleon', 'Sejarah Komedi', 138, '17+',
 'Diangkat dari legenda penaklukan epik, Kaisar Ambaleon menunggangi kuda perang menembus badai salju demi menyatukan kekaisaran Ngawi dan menaklukkan Eropa dengan taktik paling tak terduga.',
 'assets/posters/ambaleon.jpg'),
('Pocong Ngawi', 'Horor Komedi', 96, '17+',
 'Warga sebuah kampung terpencil di Ngawi gempar diteror pocong berkain kafan merah yang kerap menjulurkan lidah di kegelapan malam, memaksa sekelompok pemuda nekat menguak misteri di balik tawa seramnya.',
 'assets/posters/pocong-ngawi.jpg');

INSERT INTO cabang (nama_cabang, kota, alamat, jam_buka, latitude, longitude) VALUES
('JOMOKCINEMA Ngawi (Pusat)',       'Ngawi, Jawa Timur',    'Kawasan Alun-Alun Ngawi, Kec. Ngawi, Kabupaten Ngawi, Jawa Timur',                      '10:00 - 23:30 WIB', -7.410556, 111.457778),
('JOMOKCINEMA Thamrin Jakarta',     'Jakarta Pusat',        'Kawasan Jl. M.H. Thamrin No. 1, Menteng, Kota Jakarta Pusat, DKI Jakarta',              '10:00 - 23:30 WIB', -6.195150, 106.819720),
('JOMOKCINEMA Tunjungan Surabaya',  'Surabaya, Jawa Timur', 'Kawasan Jl. Jend. Basuki Rachmat No. 8-12, Kedungdoro, Kota Surabaya, Jawa Timur',     '10:00 - 23:30 WIB', -7.262390, 112.739010);

INSERT INTO studio (id_cabang, nama_studio, tipe) VALUES
(1, 'Studio 1', 'Reguler'),
(2, 'Studio 2', 'Reguler'),
(3, 'Studio 3', 'Premiere');

-- tiap studio: baris A-D, nomor 1-6 (24 kursi)
INSERT INTO kursi (id_studio, baris, nomor)
SELECT s.id_studio, b.baris, n.nomor
FROM studio s
CROSS JOIN (SELECT 'A' AS baris UNION SELECT 'B' UNION SELECT 'C' UNION SELECT 'D') b
CROSS JOIN (SELECT 1 AS nomor UNION SELECT 2 UNION SELECT 3
            UNION SELECT 4 UNION SELECT 5 UNION SELECT 6) n;

INSERT INTO metode_pembayaran (nama_metode, kategori, keterangan) VALUES
('QRIS',             'qris',     'Scan dengan aplikasi bank atau e-wallet'),
('Transfer BCA',     'transfer', 'Virtual Account BCA'),
('Transfer Mandiri', 'transfer', 'Virtual Account Mandiri'),
('Tunai di Kasir',   'tunai',    'Bayar langsung di loket bioskop');

-- jadwal 3 hari bervariasi (5 film berbeda per hari, jam tiap studio tidak bentrok)
INSERT INTO jadwal_tayang (id_film, id_studio, tanggal, jam_mulai, harga)
SELECT f.id_film, x.id_studio, CURDATE() + INTERVAL x.hari DAY, x.jam, x.harga
FROM (
  -- Hari ke-1 (Hari ini): Avengers: Doomsday, Dune: Part Three, 3726 MDPL, Ambaleon, Pocong Ngawi
  SELECT 0 AS hari, '3726 MDPL' AS judul, 1 AS id_studio, '10:30:00' AS jam, 40000 AS harga
  UNION ALL SELECT 0, 'Avengers: Doomsday', 1, '12:30:00', 40000
  UNION ALL SELECT 0, 'Pocong Ngawi',       1, '19:45:00', 40000
  UNION ALL SELECT 0, 'Ambaleon',           2, '13:30:00', 45000
  UNION ALL SELECT 0, '3726 MDPL',          2, '16:30:00', 45000
  UNION ALL SELECT 0, 'Dune: Part Three',   2, '20:15:00', 45000
  UNION ALL SELECT 0, 'Dune: Part Three',   3, '13:45:00', 75000
  UNION ALL SELECT 0, 'Avengers: Doomsday', 3, '16:30:00', 75000
  UNION ALL SELECT 0, 'Ambaleon',           3, '19:30:00', 75000
  UNION ALL SELECT 0, 'Pocong Ngawi',       3, '22:10:00', 75000

  -- Hari ke-2 (Besok): Avengers: Doomsday, Pulang Kampung, Hajatan Setan, Violent Night 2, Ambaleon
  UNION ALL SELECT 1, 'Pulang Kampung',     1, '10:30:00', 40000
  UNION ALL SELECT 1, 'Avengers: Doomsday', 1, '13:00:00', 40000
  UNION ALL SELECT 1, 'Hajatan Setan',      1, '17:30:00', 40000
  UNION ALL SELECT 1, 'Ambaleon',           1, '20:00:00', 40000
  UNION ALL SELECT 1, 'Pulang Kampung',     2, '14:00:00', 45000
  UNION ALL SELECT 1, 'Violent Night 2',    2, '16:45:00', 45000
  UNION ALL SELECT 1, 'Hajatan Setan',      2, '20:30:00', 45000
  UNION ALL SELECT 1, 'Ambaleon',           3, '15:30:00', 75000
  UNION ALL SELECT 1, 'Avengers: Doomsday', 3, '19:00:00', 75000
  UNION ALL SELECT 1, 'Violent Night 2',    3, '21:55:00', 75000

  -- Hari ke-3 (Lusa): Dune: Part Three, 3726 MDPL, Pulang Kampung, Violent Night 2, Pocong Ngawi
  UNION ALL SELECT 2, '3726 MDPL',          1, '11:00:00', 40000
  UNION ALL SELECT 2, 'Pulang Kampung',     1, '14:00:00', 40000
  UNION ALL SELECT 2, 'Pocong Ngawi',       1, '17:00:00', 40000
  UNION ALL SELECT 2, 'Violent Night 2',    1, '19:30:00', 40000
  UNION ALL SELECT 2, 'Dune: Part Three',   2, '13:00:00', 45000
  UNION ALL SELECT 2, 'Pulang Kampung',     2, '16:15:00', 45000
  UNION ALL SELECT 2, 'Violent Night 2',    2, '21:00:00', 45000
  UNION ALL SELECT 2, '3726 MDPL',          3, '14:30:00', 75000
  UNION ALL SELECT 2, 'Dune: Part Three',   3, '18:30:00', 75000
  UNION ALL SELECT 2, 'Pocong Ngawi',       3, '21:30:00', 75000
) x
JOIN film f ON f.judul = x.judul;

-- data contoh transaksi (supaya riwayat dan laporan langsung terisi)
INSERT INTO pelanggan (nama, email, no_hp) VALUES
('Andi Pratama', 'andi@example.com', '081234567890'),
('Siti Rahma',   'siti@example.com', '082345678901'),
('Budi Santoso', 'budi@example.com', '083456789012');

INSERT INTO pemesanan (id_pelanggan, status, batas_bayar) VALUES
(1, 'lunas',    DATE_ADD(NOW(), INTERVAL 15 MINUTE)),
(2, 'menunggu', DATE_ADD(NOW(), INTERVAL 15 MINUTE));

INSERT INTO tiket (id_pemesanan, id_jadwal, id_kursi, kode_tiket) VALUES
(1, (SELECT id_jadwal FROM jadwal_tayang WHERE id_film = 1 AND id_studio = 1 AND tanggal = CURDATE() AND jam_mulai = '12:30:00'),
    (SELECT id_kursi FROM kursi WHERE id_studio = 1 AND baris = 'A' AND nomor = 1), 'TKT000001'),
(1, (SELECT id_jadwal FROM jadwal_tayang WHERE id_film = 1 AND id_studio = 1 AND tanggal = CURDATE() AND jam_mulai = '12:30:00'),
    (SELECT id_kursi FROM kursi WHERE id_studio = 1 AND baris = 'A' AND nomor = 2), 'TKT000002'),
(2, (SELECT id_jadwal FROM jadwal_tayang WHERE id_film = 2 AND id_studio = 2 AND tanggal = CURDATE() AND jam_mulai = '20:15:00'),
    (SELECT id_kursi FROM kursi WHERE id_studio = 2 AND baris = 'B' AND nomor = 3), 'TKT000003');

INSERT INTO pembayaran (id_pemesanan, id_metode, jumlah, kode_referensi) VALUES
(1, 1, 80000, 'REF000000001');

-- contoh rating bintang dari akun client demo
INSERT INTO rating_film (id_user, id_film, bintang) VALUES
(2, 1, 5), (2, 2, 5), (2, 3, 4), (2, 4, 4), (2, 5, 3), (2, 6, 4), (2, 7, 5), (2, 8, 5);

-- -----------------------------------------------------
-- 4. QUERY DEMO (buat testing dan presentasi ke dosen)
-- -----------------------------------------------------

-- a. jadwal tayang hari ini lengkap dengan film dan studio
SELECT j.id_jadwal, f.judul, f.durasi_menit, s.nama_studio, j.jam_mulai, j.harga
FROM jadwal_tayang j
JOIN film f   ON f.id_film = j.id_film
JOIN studio s ON s.id_studio = j.id_studio
WHERE j.tanggal = CURDATE()
ORDER BY j.jam_mulai;

-- b. kursi yang masih kosong untuk satu jadwal (contoh: jadwal 1)
SELECT k.id_kursi, k.baris, k.nomor
FROM jadwal_tayang j
JOIN kursi k ON k.id_studio = j.id_studio
WHERE j.id_jadwal = 1
  AND NOT EXISTS (SELECT 1 FROM tiket t WHERE t.id_jadwal = j.id_jadwal AND t.id_kursi = k.id_kursi)
ORDER BY k.baris, k.nomor;

-- c. riwayat pemesanan pelanggan beserta total bayarnya
SELECT pl.nama, v.id_pemesanan, v.jumlah_tiket, v.total_bayar, v.status
FROM v_total_pemesanan v
JOIN pelanggan pl ON pl.id_pelanggan = v.id_pelanggan
ORDER BY v.id_pemesanan;

-- d. pendapatan dan tiket terjual per film (hanya pemesanan lunas)
SELECT f.judul, COUNT(t.id_tiket) AS tiket_terjual, SUM(j.harga) AS pendapatan
FROM tiket t
JOIN pemesanan p     ON p.id_pemesanan = t.id_pemesanan
JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
JOIN film f          ON f.id_film = j.id_film
WHERE p.status = 'lunas'
GROUP BY f.id_film, f.judul
ORDER BY pendapatan DESC;

-- e. jumlah transaksi dan total uang per metode pembayaran
SELECT m.nama_metode, COUNT(b.id_pembayaran) AS jumlah_transaksi, COALESCE(SUM(b.jumlah), 0) AS total
FROM metode_pembayaran m
LEFT JOIN pembayaran b ON b.id_metode = m.id_metode
GROUP BY m.id_metode, m.nama_metode
ORDER BY total DESC;

-- f. kapasitas tiap studio
SELECT * FROM v_kapasitas_studio;

-- g. tambahan kursi 
-- g. tambahan studio & kursi lintas cabang
INSERT IGNORE INTO studio (id_studio, id_cabang, nama_studio, tipe) VALUES
(1, 1, 'Studio 1', 'Reguler'),
(2, 2, 'Studio 2', 'Reguler'),
(3, 3, 'Studio 3', 'Premiere'),
(4, 2, 'Studio 4', 'Premiere'),
(5, 3, 'Studio 5', 'IMAX');

INSERT INTO kursi (id_studio, baris, nomor)
SELECT s.id_studio, b.baris, n.nomor
FROM studio s
CROSS JOIN (
    SELECT 'A' AS baris UNION ALL SELECT 'B' UNION ALL SELECT 'C' UNION ALL SELECT 'D' UNION ALL
    SELECT 'E' UNION ALL SELECT 'F' UNION ALL SELECT 'G' UNION ALL SELECT 'H' UNION ALL
    SELECT 'I' UNION ALL SELECT 'J' UNION ALL SELECT 'K' UNION ALL SELECT 'L' UNION ALL
    SELECT 'M' UNION ALL SELECT 'N'
) b
CROSS JOIN (
    SELECT 1 AS nomor UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL
    SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
) n
WHERE NOT EXISTS (
    SELECT 1 FROM kursi k
    WHERE k.id_studio = s.id_studio
      AND k.baris = b.baris
      AND k.nomor = n.nomor
)
ORDER BY s.id_studio, b.baris, n.nomor;

-- h. pesanan per akun (relasi users - pemesanan)
SELECT u.nama AS akun, u.role, v.id_pemesanan, v.jumlah_tiket, v.total_bayar, v.status
FROM pemesanan p
JOIN users u ON u.id_user = p.id_user
JOIN v_total_pemesanan v ON v.id_pemesanan = p.id_pemesanan
ORDER BY p.id_pemesanan;

-- i. jumlah akun per role
SELECT role, COUNT(*) AS jumlah_akun FROM users GROUP BY role;

-- j. ringkasan notifikasi per kanal dan status
SELECT kanal, status, COUNT(*) AS jumlah FROM notifikasi GROUP BY kanal, status;

-- k. rata-rata rating bintang per film
SELECT f.judul, ROUND(AVG(r.bintang), 1) AS rata_rata, COUNT(r.id_rating) AS jumlah_rating
FROM film f
LEFT JOIN rating_film r ON r.id_film = f.id_film
GROUP BY f.id_film, f.judul
ORDER BY rata_rata DESC;

-- l. daftar cabang lokasi bioskop beserta jumlah studio dan jadwal tayang aktif
SELECT c.nama_cabang, c.kota, COUNT(DISTINCT s.id_studio) AS jumlah_studio, COUNT(j.id_jadwal) AS jadwal_aktif
FROM cabang c
LEFT JOIN studio s        ON s.id_cabang = c.id_cabang
LEFT JOIN jadwal_tayang j ON j.id_studio = s.id_studio AND j.tanggal >= CURDATE()
GROUP BY c.id_cabang, c.nama_cabang, c.kota
ORDER BY c.id_cabang;
