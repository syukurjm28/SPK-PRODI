-- Struktur tabel untuk fitur Tes Minat (RIASEC) dan kartu "Gambaran & Realita".
-- Aman dijalankan berulang (CREATE TABLE IF NOT EXISTS). Instal baru dari spk_prodi.sql juga perlu menjalankan ini.
-- CATATAN: file ini hanya membuat STRUKTUR. Isi tabel program_realita (teks gambaran, realita, mitos, dst. per program)
-- harus diisi terpisah; selama kosong, kartu realita di halaman Hasil tidak ditampilkan.
-- Jalankan di phpMyAdmin: pilih database spk_prodi > tab SQL > Go.
USE spk_prodi;

CREATE TABLE IF NOT EXISTS siswa_riasec (
  id_user INT NOT NULL PRIMARY KEY,
  skor_r TINYINT NOT NULL,
  skor_i TINYINT NOT NULL,
  skor_a TINYINT NOT NULL,
  skor_s TINYINT NOT NULL,
  skor_e TINYINT NOT NULL,
  skor_c TINYINT NOT NULL,
  kode CHAR(3) NOT NULL,
  diperbarui TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Satu baris per program. nama_program dipakai halaman Hasil (realita_ambil), id_program dipakai halaman Data Diri (riasec_per_rumpun);
-- keduanya harus merujuk program yang sama.
CREATE TABLE IF NOT EXISTS program_realita (
  id_program INT NOT NULL PRIMARY KEY,
  nama_program VARCHAR(80) NOT NULL,
  riasec CHAR(3) NOT NULL,
  gambaran TEXT NOT NULL,
  realita TEXT NOT NULL,
  mitos TEXT NOT NULL,
  cocok_jika TEXT NOT NULL,
  kurang_cocok TEXT NOT NULL,
  karier TEXT NOT NULL,
  KEY idx_nama_program (nama_program),
  FOREIGN KEY (id_program) REFERENCES program(id) ON DELETE CASCADE
) ENGINE=InnoDB;
