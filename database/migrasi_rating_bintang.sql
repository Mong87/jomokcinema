-- Untuk database yang sudah terlanjur diimport: menambah tabel rating bintang tanpa menghapus data lain.
-- HeidiSQL: File > Load SQL file, pilih file ini, lalu F9.
USE db_jomokcinema;

CREATE TABLE IF NOT EXISTS rating_film (
  id_rating INT AUTO_INCREMENT PRIMARY KEY,
  id_user   INT      NOT NULL,
  id_film   INT      NOT NULL,
  bintang   TINYINT  NOT NULL CHECK (bintang BETWEEN 1 AND 5),
  dibuat    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (id_user, id_film),            -- satu client satu rating per film
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
  FOREIGN KEY (id_film) REFERENCES film(id_film)  ON DELETE CASCADE
);
