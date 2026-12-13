## v2.3: Bandingkan Prodi

Membantu siswa memilih di antara 2-3 finalis. Murni informasi tambahan: **tidak mengubah nilai V**, tanpa tabel atau migrasi baru.

- **Halaman Hasil**: kolom *Banding* (centang maksimal 3) di tabel peringkat, bar pilihan melayang di bawah layar, dan tombol *Bandingkan 3 teratas*. Tabel peringkat dirapikan: 6 kolom (akreditasi, jenis data, PDDikti dipindah ke bawah nama prodi), baris lebih rendah, header menempel saat digulir, kolom Profil disembunyikan di layar sempit.
- **`bandingkan.php`**: kartu per prodi, ringkasan otomatis (selisih V, siapa unggul di kriteria apa, kriteria yang paling membedakan), tabel per kriteria (sel hijau = paling menguntungkan), peringatan risiko, keselarasan RIASEC dan realita program, serta pertanyaan penentu yang dibangkitkan dari perbedaan nyata antarprodi.
- **`bandingkan_pdf.php`**: unduhan PDF dari halaman yang sama (memakai `lib/pdf.php`).
- **`lib/banding.php`**: logika bersama untuk halaman web dan PDF. Konstanta `BANDING_V_DEKAT` (0,02) = selisih V yang dianggap praktis setara; ini pilihan analis, bukan standar baku.
- Baris "Skor x bobot" hanyalah gambaran sederhana (jumlah skor 0-1 x bobot AHP), **bukan** pengganti V karena TOPSIS tidak aditif.

Berkas: `bandingkan.php`, `bandingkan_pdf.php`, `lib/banding.php` (baru); `hasil.php` (diubah).
