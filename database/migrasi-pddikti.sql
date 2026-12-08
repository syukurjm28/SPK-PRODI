-- Migrasi untuk database yang sudah di-import: menambah kolom tanggal verifikasi PDDikti pada tabel prodi.
-- Jalankan di phpMyAdmin: pilih database spk_prodi > tab SQL > Go. (Instal baru dari spk_prodi.sql tidak perlu ini.)
USE spk_prodi;
ALTER TABLE prodi ADD COLUMN pddikti_cek DATE DEFAULT NULL;
