-- Paket "Passion & Bakat": nonaktifkan Persaingan Masuk dan Potensi Penghasilan, aktifkan Kecocokan Tipe Minat (RIASEC).
-- Sama dengan tombol "Terapkan paket" di menu Kriteria. Jalankan di phpMyAdmin: pilih database spk_prodi > tab SQL > Go.
-- Setelah ini siswa perlu menyimpan ulang Prioritas dan mengikuti tes minat RIASEC. Analisis lama tetap tersimpan.
-- Untuk membatalkan: aktifkan kembali kriteria di menu Kriteria (kriteria Kecocokan Tipe Minat bisa dinonaktifkan).

-- 1) nilai sumber 'bakat' pada kolom ENUM
ALTER TABLE kriteria MODIFY sumber
  ENUM('minat','akademik','lokasi','prospek','gaji','biaya','persaingan','akreditasi','kustom','bakat','tuntutan')
  NOT NULL DEFAULT 'kustom';

-- 2) nonaktifkan dua kriteria
UPDATE kriteria SET aktif = 0 WHERE sumber IN ('persaingan','gaji');

-- 3) tambah kriteria baru (hanya bila belum ada)
SET @n := (SELECT COALESCE(MAX(CAST(SUBSTRING(kode, 2) AS UNSIGNED)), 0) + 1 FROM kriteria);
SET @ada := (SELECT COUNT(*) FROM kriteria WHERE sumber = 'bakat');
INSERT INTO kriteria (kode, nama, jenis, sumber, keterangan, aktif)
SELECT CONCAT('C', @n), 'Kecocokan Tipe Minat (RIASEC)', 'benefit', 'bakat',
       'Kecocokan tipe minat RIASEC-mu (dari tes minat) dengan tipe RIASEC program, model heksagon Holland (skala 1-5).', 1
FROM DUAL
WHERE @ada = 0;
-- Aman dijalankan berulang: bila kriteria sudah ada, tidak ada baris baru yang ditambahkan.

-- Cek hasil (kriteria aktif sebaiknya tidak lebih dari 8):
-- SELECT id, kode, nama, sumber, aktif FROM kriteria ORDER BY id;
