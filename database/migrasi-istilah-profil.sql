-- Menyamakan istilah: halaman "Data Diri" kini bernama "Profil" (keterangan kriteria Lokasi Kampus).
-- Aman dijalankan berulang.
UPDATE kriteria SET keterangan = REPLACE(keterangan, 'Data Diri', 'Profil') WHERE keterangan LIKE '%Data Diri%';
