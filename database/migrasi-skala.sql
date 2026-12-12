-- Patokan skala 1-5 untuk C3 Prospek Kerja, C4 Potensi Penghasilan, C5 Biaya Kuliah (menu Data > Patokan Skala).
-- Tabel dan teks bawaan juga dibuat otomatis oleh lib/skala.php; jalankan berkas ini hanya bila pembuatan otomatis gagal.
CREATE TABLE IF NOT EXISTS skala_kriteria (
  sumber VARCHAR(20) NOT NULL,
  nilai TINYINT NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  diperbarui TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (sumber, nilai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO skala_kriteria (sumber, nilai, keterangan) VALUES
('prospek',0,'Peluang lulusan terserap di dunia kerja: banyaknya lowongan, kemudahan mendapat pekerjaan sesuai bidang, dan lamanya masa tunggu.'),
('prospek',5,'Permintaan sangat tinggi; lowongan banyak dan lulusan relatif mudah terserap.'),
('prospek',4,'Permintaan tinggi; lulusan umumnya terserap dalam waktu wajar.'),
('prospek',3,'Sedang; lowongan ada tetapi pasokan lulusan banyak, atau jalur kerjanya tidak langsung.'),
('prospek',2,'Terbatas; lowongan sesuai bidang sedikit dan lulusan sering bekerja di luar bidang.'),
('prospek',1,'Sangat terbatas; lowongan sangat sedikit.'),
('gaji',0,'Gaji awal lulusan S1 per bulan di kota besar (acuan 2026), dengan memperhitungkan peluang kenaikannya.'),
('gaji',5,'Di atas Rp7 juta, atau jalur karier bergaji tinggi (misalnya TI, atau kedokteran setelah profesi).'),
('gaji',4,'Sekitar Rp5,5-7 juta.'),
('gaji',3,'Sekitar Rp4,5-5,5 juta.'),
('gaji',2,'Sekitar Rp3,5-4,5 juta (mendekati upah rata-rata).'),
('gaji',1,'Di bawah Rp3,5 juta (misalnya guru honorer atau PAUD).'),
('biaya',0,'Biaya kuliah relatif antarprogram (acuan UKT PTN, termasuk praktik/lab, studio, dan lama studi). 1 = murah, 5 = mahal. Bisa ditimpa per prodi, misalnya untuk PTS.'),
('biaya',5,'Sangat mahal; UKT tertinggi dan pendidikan profesi panjang (kedokteran).'),
('biaya',4,'Mahal; lab atau studio berat, atau ada profesi lanjutan (misalnya arsitektur, farmasi).'),
('biaya',3,'Sedang; sains terapan, teknik, bisnis, dan kesehatan.'),
('biaya',2,'Murah; program sosial, pendidikan, bahasa, dan sains murni tanpa praktik berat.'),
('biaya',1,'Sangat murah.');
