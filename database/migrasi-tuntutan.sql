-- Kriteria Kesesuaian Tuntutan Belajar (menu Kriteria > Aktifkan kriteria, atau jalankan berkas ini di phpMyAdmin).
-- Tabel juga dibuat otomatis oleh lib/belajar.php. Nilai tuntutan program di bawah adalah penilaian awal yang perlu ditinjau admin.
CREATE TABLE IF NOT EXISTS siswa_belajar (
  id_user INT NOT NULL PRIMARY KEY,
  hitungan DECIMAL(3,2) NOT NULL, hafalan DECIMAL(3,2) NOT NULL, praktik DECIMAL(3,2) NOT NULL, kreativitas DECIMAL(3,2) NOT NULL,
  diperbarui TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS program_tuntutan (
  id_program INT NOT NULL PRIMARY KEY,
  hitungan TINYINT NOT NULL, hafalan TINYINT NOT NULL, praktik TINYINT NOT NULL, kreativitas TINYINT NOT NULL,
  diperbarui TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_program) REFERENCES program(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- nilai awal (hitungan, hafalan, praktik, kreativitas); dicocokkan lewat nama program
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 4, 2, 4, 4 FROM program WHERE nama = 'Teknik Informatika';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 5, 2, 3, 3 FROM program WHERE nama = 'Ilmu Komputer';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 2, 3, 3 FROM program WHERE nama = 'Sistem Informasi';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 5, 2, 3, 3 FROM program WHERE nama = 'Sains Data';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 5, 3, 4, 3 FROM program WHERE nama = 'Teknik Sipil';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 5, 3, 4, 3 FROM program WHERE nama = 'Teknik Elektro';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 4, 2, 3, 3 FROM program WHERE nama = 'Teknik Industri';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 2, 5, 5 FROM program WHERE nama = 'Arsitektur';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 2, 5, 5, 2 FROM program WHERE nama = 'Kedokteran';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 2, 4, 5, 2 FROM program WHERE nama = 'Keperawatan';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 5, 4, 2 FROM program WHERE nama = 'Farmasi';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 5, 3, 1, 3 FROM program WHERE nama = 'Matematika';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 5, 2, 2, 2 FROM program WHERE nama = 'Statistika';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 2, 4, 4, 2 FROM program WHERE nama = 'Biologi';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 3, 2, 3 FROM program WHERE nama = 'Manajemen';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 4, 3, 2, 1 FROM program WHERE nama = 'Akuntansi';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 5, 1, 3 FROM program WHERE nama = 'Ilmu Hukum';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 4, 1, 3 FROM program WHERE nama = 'Hubungan Internasional';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 4, 3, 2 FROM program WHERE nama = 'Psikologi';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 2, 3, 4, 4 FROM program WHERE nama = 'PGSD';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 3, 3, 4 FROM program WHERE nama = 'Pendidikan Bahasa Inggris';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 4, 1, 4 FROM program WHERE nama = 'Sastra Inggris';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 2, 5, 5 FROM program WHERE nama = 'Desain Komunikasi Visual';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 2, 3, 4 FROM program WHERE nama = 'Bisnis Digital';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 3, 3, 4 FROM program WHERE nama = 'Ilmu Komunikasi';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 2, 4, 5, 2 FROM program WHERE nama = 'Kebidanan';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 5, 3, 5, 3 FROM program WHERE nama = 'Teknik Mesin';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 5, 2, 2 FROM program WHERE nama = 'Pendidikan Agama Islam';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 3, 3, 3 FROM program WHERE nama = 'Agribisnis';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 4, 3, 3, 3 FROM program WHERE nama = 'Pendidikan Matematika';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 2, 4, 5, 2 FROM program WHERE nama = 'Fisioterapi';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 4, 3, 2 FROM program WHERE nama = 'Gizi';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 2, 3, 2, 2 FROM program WHERE nama = 'Administrasi Rumah Sakit';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 4, 1, 2 FROM program WHERE nama = 'Pendidikan Pancasila dan Kewarganegaraan';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 3, 5, 2 FROM program WHERE nama = 'Agroteknologi';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 3, 3, 3 FROM program WHERE nama = 'Bimbingan dan Konseling';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 2, 4, 5 FROM program WHERE nama = 'PG-PAUD';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 3, 4, 3, 2 FROM program WHERE nama = 'Kesehatan Masyarakat';
INSERT IGNORE INTO program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) SELECT id, 1, 4, 2, 4 FROM program WHERE nama = 'Pendidikan Bahasa dan Sastra Indonesia';

-- kolom sumber (ENUM) perlu nilai 'bakat' dan 'tuntutan'
ALTER TABLE kriteria MODIFY sumber
  ENUM('minat','akademik','lokasi','prospek','gaji','biaya','persaingan','akreditasi','kustom','bakat','tuntutan')
  NOT NULL DEFAULT 'kustom';

-- kriteria baru (hanya bila belum ada). Batas kriteria aktif adalah 8: nonaktifkan satu kriteria lebih dulu bila sudah penuh.
SET @n := (SELECT COALESCE(MAX(CAST(SUBSTRING(kode, 2) AS UNSIGNED)), 0) + 1 FROM kriteria);
SET @ada := (SELECT COUNT(*) FROM kriteria WHERE sumber = 'tuntutan');
INSERT INTO kriteria (kode, nama, jenis, sumber, keterangan, aktif)
SELECT CONCAT('C', @n), 'Kesesuaian Tuntutan Belajar', 'benefit', 'tuntutan',
       'Kesesuaian kemampuan belajarmu (hitungan, hafalan, praktik, kreativitas; dari tes) dengan tuntutan program (skala 1-5).', 1
FROM DUAL
WHERE @ada = 0;
-- Aman dijalankan berulang: bila kriteria sudah ada, tidak ada baris baru yang ditambahkan.

-- Cek hasil (kriteria aktif sebaiknya tidak lebih dari 8):
-- SELECT id, kode, nama, sumber, aktif FROM kriteria ORDER BY id;
