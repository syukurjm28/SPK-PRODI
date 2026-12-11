-- Kelola Pengguna memakai kolom users.status. Kolom ini sudah ada di skema bawaan;
-- jalankan hanya bila database lama belum punya (pengguna.php juga mencobanya otomatis).
ALTER TABLE users ADD COLUMN status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif';
