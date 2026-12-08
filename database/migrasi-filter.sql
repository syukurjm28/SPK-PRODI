-- Migrasi untuk database v2 yang sudah di-import dan berisi data:
-- menambah kolom filter jenis PT dan wilayah pada tabel users (tanpa menghapus data).
-- Jalankan di phpMyAdmin: pilih database spk_prodi > tab SQL > Go.
USE spk_prodi;
ALTER TABLE users
  ADD COLUMN filter_jenis VARCHAR(10) DEFAULT NULL AFTER pref_provinsi,
  ADD COLUMN filter_provinsi TEXT DEFAULT NULL AFTER filter_jenis;
