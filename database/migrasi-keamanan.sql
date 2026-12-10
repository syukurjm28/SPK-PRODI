-- Tabel pembatas percobaan masuk/daftar (juga dibuat otomatis oleh lib/keamanan.php).
CREATE TABLE IF NOT EXISTS percobaan (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kunci VARCHAR(60) NOT NULL,
  waktu INT UNSIGNED NOT NULL,
  KEY idx_kunci_waktu (kunci, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
