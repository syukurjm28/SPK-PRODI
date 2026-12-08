-- ============================================================
--  Migrasi: Simulasi Jalur Karier
--  Peta bercabang (Kerja Langsung / Lanjut Studi / Wirausaha / Lainnya) per program,
--  dengan tahapan karier (peran, kisaran gaji, skill kunci) yang dikelola admin di menu Karier.
--  Murni informasi tambahan: TIDAK memengaruhi nilai V TOPSIS maupun bobot AHP.
--
--  Cara pakai: phpMyAdmin > database spk_prodi > tab SQL > tempel seluruh isi file ini > Go.
--  Aman dijalankan berulang (CREATE TABLE IF NOT EXISTS). Jalankan SEKALI SAJA setelah
--  spk_prodi.sql; migrasi lain (migrasi-filter.sql, migrasi-riasec.sql, dst.) tidak terpengaruh.
-- ============================================================
USE spk_prodi;

CREATE TABLE IF NOT EXISTS karier_jalur (
	id INT AUTO_INCREMENT PRIMARY KEY,
	id_program INT NOT NULL,
	nama VARCHAR(80) NOT NULL,
	tipe ENUM('kerja','lanjut_studi','wirausaha','lainnya') NOT NULL DEFAULT 'kerja',
	ringkasan VARCHAR(255) DEFAULT NULL,
	cocok_untuk TEXT DEFAULT NULL,
	urutan TINYINT NOT NULL DEFAULT 0,
	KEY idx_program (id_program),
	UNIQUE KEY uq_program_nama (id_program, nama),
	FOREIGN KEY (id_program) REFERENCES program(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS karier_tahap (
	id INT AUTO_INCREMENT PRIMARY KEY,
	id_jalur INT NOT NULL,
	urutan TINYINT NOT NULL DEFAULT 1,
	label VARCHAR(60) NOT NULL,
	peran VARCHAR(255) DEFAULT NULL,
	gaji_min DECIMAL(6,1) DEFAULT NULL,
	gaji_max DECIMAL(6,1) DEFAULT NULL,
	deskripsi TEXT DEFAULT NULL,
	skill_kunci VARCHAR(255) DEFAULT NULL,
	UNIQUE KEY uq_jalur_urutan (id_jalur, urutan),
	FOREIGN KEY (id_jalur) REFERENCES karier_jalur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Contoh pengisian (ilustrasi penulis, BUKAN data resmi) untuk dua program yang dibuat di
-- tambah-pts-lldikti6.sql. Setiap INSERT memakai "SELECT ... FROM program WHERE nama=..." sehingga
-- aman: bila nama program itu tidak ada di database Anda, baris tersebut tidak menyisipkan apa pun
-- (tidak menyebabkan galat). INSERT IGNORE + UNIQUE KEY di atas membuat seluruh file ini aman
-- dijalankan berulang kali (tidak akan membuat baris ganda). Hapus bagian contoh ini bila tidak
-- diperlukan, atau isi program lain lewat menu admin > Karier.
-- ------------------------------------------------------------

-- Bisnis Digital: Kerja Langsung + Wirausaha
INSERT IGNORE INTO karier_jalur (id_program, nama, tipe, ringkasan, cocok_untuk, urutan)
SELECT id, 'Kerja Langsung', 'kerja', 'Masuk industri digital setelah lulus S-1.', 'Suka praktik langsung dan ingin cepat berpenghasilan.', 1
FROM program WHERE nama='Bisnis Digital';
INSERT IGNORE INTO karier_jalur (id_program, nama, tipe, ringkasan, cocok_untuk, urutan)
SELECT id, 'Wirausaha Digital', 'wirausaha', 'Membangun bisnis atau toko daring sendiri.', 'Berani ambil risiko dan suka membangun sesuatu dari nol.', 2
FROM program WHERE nama='Bisnis Digital';

INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 1, '0-2 tahun', 'Staff/Associate Digital Marketing atau E-commerce', 4.5, 7, 'Mengurus kampanye iklan, konten, dan operasional toko daring di bawah bimbingan senior.', 'Analitik dasar, copywriting, tools iklan digital'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Kerja Langsung' AND g.nama='Bisnis Digital';
INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 2, '2-5 tahun', 'Digital Marketing/E-commerce Specialist atau Supervisor', 7, 12, 'Memegang satu kanal atau kategori produk dan mulai menyusun strategi sendiri.', 'Analisis data, strategi kanal, manajemen tim kecil'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Kerja Langsung' AND g.nama='Bisnis Digital';
INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 3, '5-10 tahun', 'Manager Digital Marketing / Head of E-commerce', 15, 30, 'Memimpin tim dan strategi digital untuk satu lini bisnis atau perusahaan kecil-menengah.', 'Kepemimpinan, perencanaan anggaran, strategi pertumbuhan'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Kerja Langsung' AND g.nama='Bisnis Digital';

INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 1, 'Tahun 1-2', 'Merintis toko daring atau jasa digital', 3, 15, 'Validasi ide, membangun produk/toko pertama, dan mencari pelanggan awal. Pendapatan belum stabil.', 'Riset pasar, eksekusi cepat, manajemen keuangan dasar'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Wirausaha Digital' AND g.nama='Bisnis Digital';
INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 2, 'Tahun 3-5', 'Pemilik usaha yang mulai bertumbuh', 10, 40, 'Mulai merekrut tim kecil dan memperluas kanal penjualan bila model bisnis terbukti berjalan.', 'Kepemimpinan tim, branding, manajemen operasional'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Wirausaha Digital' AND g.nama='Bisnis Digital';

-- Teknik Mesin: Kerja Langsung + Lanjut Studi
INSERT IGNORE INTO karier_jalur (id_program, nama, tipe, ringkasan, cocok_untuk, urutan)
SELECT id, 'Kerja Langsung', 'kerja', 'Masuk industri manufaktur atau energi setelah lulus S-1.', 'Suka kerja teknis dan ingin segera terjun ke lapangan atau pabrik.', 1
FROM program WHERE nama='Teknik Mesin';
INSERT IGNORE INTO karier_jalur (id_program, nama, tipe, ringkasan, cocok_untuk, urutan)
SELECT id, 'Lanjut S2 Teknik Mesin', 'lanjut_studi', 'Memperdalam keahlian sebelum masuk posisi riset atau R&D.', 'Ingin ke jalur riset, akademik, atau R&D di industri yang lebih maju.', 2
FROM program WHERE nama='Teknik Mesin';

INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 1, '0-2 tahun', 'Staff Engineer / Management Trainee', 5, 8, 'Mengikuti program trainee pabrik, memahami lini produksi, dan menangani tugas teknis terbimbing.', 'Menggambar teknik (CAD), dasar perawatan mesin'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Kerja Langsung' AND g.nama='Teknik Mesin';
INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 2, '2-5 tahun', 'Design/Maintenance Engineer', 8, 14, 'Bertanggung jawab atas satu sistem atau lini mesin, mulai memimpin proyek perbaikan atau efisiensi.', 'Analisis kegagalan, manajemen proyek kecil'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Kerja Langsung' AND g.nama='Teknik Mesin';
INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 3, '5-10 tahun', 'Senior/Lead Engineer atau Plant Manager', 18, 35, 'Memimpin tim teknik atau satu area produksi, bertanggung jawab atas target dan anggaran.', 'Kepemimpinan, perencanaan produksi, manajemen anggaran'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Kerja Langsung' AND g.nama='Teknik Mesin';

INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 1, '2 tahun (masa studi)', 'Mahasiswa S2 / Asisten Riset', 2, 6, 'Fokus riset dan tesis; sebagian mendapat beasiswa atau honor asisten riset/dosen.', 'Metodologi riset, penulisan ilmiah'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Lanjut S2 Teknik Mesin' AND g.nama='Teknik Mesin';
INSERT IGNORE INTO karier_tahap (id_jalur, urutan, label, peran, gaji_min, gaji_max, deskripsi, skill_kunci)
SELECT j.id, 2, 'Setelah lulus S2', 'R&D Engineer / Dosen / Konsultan Teknik', 10, 25, 'Masuk ke posisi yang mensyaratkan keahlian lebih mendalam, baik di industri, kampus, maupun konsultan.', 'Keahlian spesialisasi, publikasi/paten, pengajaran'
FROM karier_jalur j JOIN program g ON g.id=j.id_program WHERE j.nama='Lanjut S2 Teknik Mesin' AND g.nama='Teknik Mesin';
