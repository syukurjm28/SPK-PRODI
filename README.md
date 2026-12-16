# Arah Kampus v2.2 - SPK Pemilihan Prodi (AHP + TOPSIS)

Sistem pendukung keputusan untuk siswa kelas 12 SMA memilih program studi **di perguruan tinggi tertentu**.
**AHP** menentukan bobot kriteria berdasarkan prioritas tiap siswa, **TOPSIS** meranking prodi per kampus dengan bobot tersebut.

## Cara menjalankan (XAMPP)
1. Salin folder proyek ke `C:\xampp\htdocs\` (nama folder bebas, misalnya `SPK-Prodi`).
2. Jalankan **Apache** dan **MySQL**.
3. phpMyAdmin > tab **Import** > pilih `database/spk_prodi.sql` > **Go**.
   File ini membuat ulang database `spk_prodi` (data versi sebelumnya akan diganti). Isinya sudah memuat tabel Tes Minat (RIASEC), kartu realita, dan jalur karier, jadi **instal baru tidak perlu menjalankan `migrasi-*.sql` untuk fitur-fitur itu**.
4. Buka `http://localhost/<nama-folder>/`.
5. Opsional (disarankan): masuk sebagai admin > menu **Kriteria**, lalu terapkan **Paket Passion & Bakat** dan aktifkan **Kesesuaian Tuntutan Belajar**. Kriteria bawaan dump masih 8 kriteria lama (lihat tabel di bawah).

**Sudah pernah meng-import versi sebelumnya dan ingin mempertahankan datanya?** Jangan import ulang. Jalankan di tab SQL phpMyAdmin hanya yang belum pernah dijalankan, berurutan:
1. `database/migrasi-filter.sql` (kolom filter pada tabel `users`)
2. `database/tambah-pts-lldikti6.sql` (menambah data PTS, kolom akreditasi, kolom kota pilihan, dan mengaktifkan kriteria Akreditasi).
   Syaratnya belum ada kampus atau program tambahan yang Anda buat sendiri (id baru dimulai dari 11 untuk kampus dan 24 untuk program).
   Karena kriteria Akreditasi aktif, siswa perlu menyimpan ulang perbandingan AHP-nya.
3. `database/migrasi-pddikti.sql` (kolom tanggal verifikasi PDDikti)
4. `database/migrasi-riasec.sql` (tabel `siswa_riasec` dan `program_realita`; hanya struktur, isi konten realita per program diisi terpisah)
5. `database/migrasi-karier.sql` (tabel jalur karier; lihat `PANDUAN-FITUR-KARIER.md`)
6. `database/migrasi-pengguna.sql` (kolom `users.status` untuk Kelola Pengguna; juga dicoba otomatis oleh `pengguna.php`)
7. `database/migrasi-kriteria-bakat.sql` dan `database/migrasi-tuntutan.sql` (kriteria Kecocokan Tipe Minat dan Kesesuaian Tuntutan Belajar; setara tombol di menu Kriteria, aman diulang)
8. `database/migrasi-istilah-profil.sql` (menyamakan istilah "Profil" menjadi "Profil" pada keterangan kriteria)

Tabel `percobaan` (pembatas login), `skala_kriteria` (patokan skala), `siswa_belajar`, dan `program_tuntutan` dibuat otomatis oleh aplikasi; berkas `migrasi-keamanan.sql`, `migrasi-skala.sql`, dan `migrasi-tuntutan.sql` hanya untuk bila pembuatan otomatis gagal.

Jika user/password MySQL berbeda, ubah bagian atas `config.php`. Butuh PHP 7.0+ (cookie sesi SameSite aktif otomatis pada PHP 7.3+).

| Peran | Username | Password |
|-------|----------|----------|
| Admin | admin | admin123 |
| Siswa contoh (data terisi, wilayah Jawa Tengah) | siswa | siswa123 |

## Koneksi ke PDDikti
Sumber rujukan: https://pddikti.kemdiktisaintek.go.id/program-studi (memuat akreditasi, rasio dosen:mahasiswa, SK penyelenggaraan, dan riwayat prodi).

**PDDikti tidak menyediakan API publik resmi**, situsnya memblokir akses otomatis, dan pustaka komunitas yang ada tidak resmi serta sudah diarsipkan. Karena itu aplikasi ini **tidak menarik data PDDikti otomatis**; yang tersedia adalah koneksi lewat tautan dan alur verifikasi manual:
- **Tautan "PDDikti"** pada setiap prodi (halaman Hasil, daftar Prodi, daftar Kampus) membuka pencarian PDDikti dengan kata kunci *nama prodi + nama kampus*. Halaman Hasil juga memuat imbauan verifikasi, dan PDF mencantumkan alamat PDDikti.
- **Menu Prodi > Verifikasi PDDikti** (admin): antrean prodi yang belum dicek atau SK-nya kedaluwarsa, dengan tombol buka PDDikti, isian akreditasi/SK/masa berlaku, serta tombol "Simpan & tandai terverifikasi" atau "Sudah sesuai". Tanggal verifikasi tampil di daftar Prodi dan di hasil siswa. Dasbor admin menampilkan jumlah prodi yang belum dicek.
- **Pola tautan pencarian** diatur oleh dua konstanta di `config.php` (`PDDIKTI_URL_CARI` dan `PDDIKTI_URL_PRODI`). Pola `/search/{q}` adalah **perkiraan yang belum bisa saya uji**; jika tautan tidak membuka hasil, ubah konstanta tersebut atau gunakan kata kunci yang ditampilkan pada halaman Verifikasi untuk dicari manual di halaman Program Studi PDDikti.
- Migrasi untuk database yang sudah ada: `database/migrasi-pddikti.sql` (menambah kolom `pddikti_cek`).

## Data PTS LLDIKTI Wilayah VI (Jawa Tengah)
Bersumber dari berkas `Data_Akreditasi_Prodi_LLDIKTI_VI.xlsx` (1.892 baris, 210 PTS). Pengolahan:
- **Hanya jenjang S-1** (1.156 baris, 155 PTS). D-3, D-4, S-2, S-3, dan Profesi tidak dimasukkan.
- **Dipetakan ke master program**: 860 baris S-1 (74%) cocok; 7 duplikat (kampus dan program yang sama) diringkas ke SK terbaru. Hasil akhir **853 penawaran prodi di 151 PTS**. Untuk menampung data ini ditambahkan 16 program (Bisnis Digital, Ilmu Komunikasi, Kebidanan, Teknik Mesin, Pendidikan Agama Islam, Agribisnis, Pendidikan Matematika, Fisioterapi, Gizi, Administrasi Rumah Sakit, PPKn, Agroteknologi, Bimbingan dan Konseling, PG-PAUD, Kesehatan Masyarakat, Pendidikan Bahasa dan Sastra Indonesia) dan rumpun *Pertanian & Pangan*.
- **296 baris S-1 belum terpetakan** (mis. Peternakan, Teknologi Pangan, Pendidikan Jasmani, Kewirausahaan, Pendidikan Ekonomi, Teknik Kimia). Tambahkan program di menu Program lalu impor lewat CSV bila diperlukan.
- Yang diambil dari berkas: kode PT, nama PT, kota, nama resmi prodi, peringkat akreditasi, nomor SK, dan masa berlaku. Singkatan kampus dibuat otomatis (dari tanda kurung pada nama, atau inisial) dan dapat diubah di menu Kampus.
- **Skor akreditasi**: Unggul, Terakreditasi Unggul, A = 5; Baik Sekali, B = 4; Baik, C, serta Terakreditasi/Terakreditasi Pertama/Terakreditasi Sementara = 3; Belum Terakreditasi = 2. Pengelompokan "terakreditasi tanpa peringkat" ke skor 3 adalah **asumsi saya**; ubah di `lib/analisis.php` bila tidak sesuai.
- **SK kedaluwarsa** (per Desember 2026, ada 32 penawaran) dianggap *belum diketahui* dan diisi median, bukan dianggap tidak terakreditasi, karena bisa jadi sudah diperpanjang.
- Atribut 16 program baru (prospek, penghasilan, biaya, baseline persaingan, relevansi mapel) adalah **estimasi kualitatif saya**, bukan data resmi.

**Keterbatasan yang perlu dipahami**
- **PTN tidak punya data akreditasi** (berkas hanya memuat PTS), sehingga pada kriteria Akreditasi nilainya **estimasi** (median akreditasi prodi yang diketahui, karena skala ordinal), bukan rata-rata. Hasilnya ditandai dan diuji dengan analisis skenario (kolom *Rentang*). Cara menuntaskannya adalah mengisi data: menu Impor > **Unduh prodi tanpa akreditasi**, isi akreditasi/SK/masa berlaku dari PDDikti atau BAN-PT, lalu impor kembali (sel kosong tidak menghapus data). Menyaring "PTS saja" memberi perbandingan yang paling adil.
- **Data peminat/daya tampung PTS tidak ada, dan SNBT memang hanya untuk PTN.** Prodi PTS tanpa data kini diberi nilai Persaingan **netral** (median seluruh rasio resmi), bukan taksiran program PTN, sehingga PTS tidak lagi dianggap seketat PTN. Prodi PTN tanpa data resmi tetap memakai median program lalu baseline. Perilaku lama dapat dipulihkan dengan `define('PERSAINGAN_PTS', 'baseline');` di `config.php` (sebelum memuat `lib/analisis.php`). Pada siswa contoh, kedua mode menghasilkan 22 dari 25 prodi teratas yang sama.
- **UKT/biaya PTS tidak ada** pada berkas; biaya masih skala relatif per program.

## Fitur v2
0. **Tes Minat (RIASEC) dan kartu Gambaran & Realita** - 24 butir menghasilkan kode tiga huruf (halaman `riasec.php`, logika di `lib/riasec.php`). Kode minat memberi petunjuk di Profil dan kartu realita di Hasil. Selama kriteria *Kecocokan Tipe Minat* aktif, tes **wajib** dan kecocokannya ikut menentukan nilai V; bila kriteria itu nonaktif, tes hanya memberi petunjuk dan tidak memengaruhi nilai V. Penunjuk langkah (Profil > Prioritas > Hasil) ada di `partials/langkah.php`.
1. **Ekspor hasil ke PDF** - tombol "Unduh PDF" pada halaman Hasil (siswa dan admin). PDF memuat tiga teratas, bobot AHP, 25 prodi teratas, matriks AHP, dan catatan. Dibuat tanpa pustaka luar (`lib/pdf.php`). Halaman Hasil juga ramah cetak (Ctrl+P).
2. **Kriteria dapat diatur admin** (menu Kriteria) - tambah, ubah, hapus, aktif/nonaktifkan, tentukan jenis benefit/cost dan sumber nilai. Maksimal 8 dan minimal 2 kriteria aktif. Kriteria *kustom* nilainya diisi manual per prodi.
3. **Data prodi per perguruan tinggi** - 10 PTN dan 151 PTS, 39 program, 991 penawaran prodi. Alternatif TOPSIS kini berupa "prodi X di kampus Y". Admin mengelola Kampus, Program, dan Prodi, serta dapat **impor CSV** untuk memperbarui data massal.
4. Kriteria **Lokasi Kampus** (personal): siswa memilih provinsi dan/atau **kota/kabupaten** di Profil. Kota pilihan bernilai 5, provinsi yang sama 3,5 (5 bila hanya provinsi dipilih), lainnya 2.
5. **Filter kampus di sisi siswa** - jenis PT (PTN/PTS) dan wilayah (boleh lebih dari satu). Bisa diatur di **Profil** atau langsung di halaman **Hasil** (panel "Saring kampus" lalu "Terapkan & hitung ulang"). Filter adalah batasan keras: prodi di luar filter tidak ikut dihitung TOPSIS. Berbeda dengan *wilayah pilihan* yang hanya menambah skor Lokasi. Jumlah prodi per opsi ditampilkan, opsi tanpa data (mis. PTS) dinonaktifkan, dan filter yang terlalu sempit (kurang dari 2 prodi) ditolak dengan pesan. Filter yang dipakai tercatat pada hasil dan PDF.

## Kriteria bawaan
| Kode | Kriteria | Jenis | Sumber nilai |
|------|----------|-------|--------------|
| C1 | Kesesuaian Minat | benefit | isian minat siswa |
| C2 | Kesesuaian Akademik | benefit | nilai rapor siswa x relevansi mapel program |
| C3 | Prospek Kerja | benefit | skala 1-5 per program (kualitatif) |
| C4 | Potensi Penghasilan | benefit | skala 1-5 per program (kualitatif) |
| C5 | Biaya Kuliah | cost | skala relatif 1-5 (dapat ditimpa per prodi) |
| C6 | Persaingan Masuk | cost | peminat per kursi SNBT |
| C7 | Lokasi Kampus | benefit | wilayah pilihan siswa vs provinsi kampus |
| C8 | Akreditasi | benefit | akreditasi prodi dari data LLDIKTI VI (aktif) |
| C9 | Kecocokan Tipe Minat (RIASEC) | benefit | kecocokan kode RIASEC siswa dengan program; ada setelah Paket Passion & Bakat |
| C10 | Kesesuaian Tuntutan Belajar | benefit | kemampuan belajar siswa vs tuntutan program; ada setelah diaktifkan di menu Kriteria |

Setelah **Paket Passion & Bakat**, C4 dan C6 dinonaktifkan (bukan dihapus). Kode C9 dan C10 hanya contoh: kriteria baru memakai nomor kosong berikutnya. Batas kriteria aktif tetap 8; analisis menolak dihitung bila lebih.

## Soal data: apa yang resmi dan apa yang bukan
- **Resmi (label "Resmi")**: daya tampung dan jumlah peminat SNBT dari SNPMB (snpmb.bppp.kemdikbud.go.id) untuk **20 prodi** (UGM, UI, ITS, UNAIR), diambil dari publikasi Ruangguru, Tirto, dan detik, Desember 2026. Periode tiap baris tercatat pada kolom `periode` (sebagian SNBT 2026 dengan peminat 2025, sebagian SNBT 2025).
- **Akreditasi** prodi PTS: data resmi LLDIKTI Wilayah VI (lihat bagian di atas).
- **Estimasi (label "Estimasi")**: prodi lain memakai median rasio resmi program sejenis, atau baseline program bila belum ada data resmi. Ini taksiran, bukan angka kampus.
- **Daftar prodi per kampus** disusun dari informasi publik dan **belum diverifikasi satu per satu**; cocokkan dengan situs resmi kampus atau PDDikti sebelum dipakai untuk bimbingan siswa.
- **Prospek, penghasilan, dan biaya** adalah penilaian kualitatif skala 1-5, bukan data resmi. **UKT, akreditasi prodi, dan peminat/daya tampung SNBT untuk prodi lain belum terisi**; lengkapi lewat menu Prodi atau Impor CSV (templat tersedia di halaman Impor).

Filter jenis PT kini dapat dipakai untuk PTS (151 kampus), tetapi data PTS di luar Jawa Tengah belum ada.

Karena data pembeda antarkampus masih terbatas, prodi sejenis di provinsi yang sama bisa memiliki nilai V sama. Sistem menampilkan catatan ketika itu terjadi. Makin lengkap data kampus, makin tegas pembedanya.

## Struktur folder
```
spk-prodi/
  config.php, config.local.php (tidak ikut Git; contoh: config.local.php.contoh), .htaccess
  lib/        ahp topsis analisis risiko riasec bakat karier banding belajar skala keamanan kriteria_bakat pdf ringkasan_ai
  partials/   header footer langkah filter_kampus realita risiko karier ringkasan_ai
  assets/     css/app.css (satu-satunya stylesheet; tambahkan gaya baru di bagian paling bawah), js/app.js
  database/   spk_prodi.sql, migrasi-*.sql, tambah-pts-lldikti6.sql
  verifikasi/ alat Python pencocokan PDDikti (tidak diakses lewat web)
  siswa/umum  : index login register logout dashboard (pengarah langkah) profil riasec belajar ahp hasil hasil_pdf
                bandingkan bandingkan_pdf bakat karier_jalur metode
  admin       : admin kriteria skala tuntutan pt program prodi karier verifikasi impor siswa pengguna
```

## Perbaikan v2.2.1
- **Impor CSV tidak lagi menghapus data**: sel kosong mempertahankan nilai yang sudah ada (sebelumnya mengimpor hanya peminat/daya tampung ikut mengosongkan akreditasi, SK, dan biaya).
- **Keluar (logout)** kini lewat POST dengan token CSRF (tidak bisa dipicu dari tautan situs lain).
- **Login** dibatasi dua lapis: per sesi (5 gagal, ditahan 5 menit) dan per IP/akun lewat tabel `percobaan` (8 gagal per akun dan 60 per IP dalam 15 menit), sehingga tidak bisa diakali dengan membuang cookie.
- **Cookie sesi**: HttpOnly, strict mode, SameSite=Lax (PHP 7.3+), Secure bila memakai HTTPS.
- **Zona waktu** PHP dan sesi MySQL diseragamkan ke WIB (Asia/Jakarta), sehingga pengecekan SK kedaluwarsa (PHP) dan antrean verifikasi (`curdate()` MySQL) memakai tanggal yang sama.
- **Strip profil di Hasil** memakai rentang nilai dari seluruh alternatif (disimpan sebagai `minmax` pada analisis baru), bukan hanya 150 peringkat teratas.
- Halaman Hasil menampilkan pesan yang tepat bila `id` analisis tidak ada.
- Tambah `database/migrasi-riasec.sql`.
- Sebelum memakai di lingkungan nyata: ganti kata sandi bawaan `admin/admin123` dan `siswa/siswa123`, serta buat pengguna MySQL khusus (bukan `root` tanpa kata sandi).

## Perbaikan v2.2.2: bias data C6 dan C8, bobot AHP baku
- **Bobot AHP = vektor eigen utama** (prosedur baku Saaty, metode pangkat) menggantikan rata-rata baris matriks ternormalisasi. Rata-rata baris tetap ditampilkan sebagai pendekatan. CR/CI/RI tidak berubah (RI tabel Saaty). Pada siswa contoh selisih bobot < 0,001. Kembali ke cara lama: `define('AHP_METODE', 'rata');`. Panel bobot langsung di halaman Prioritas (`assets/js/app.js`) sudah memakai vektor eigen juga; bila `AHP_METODE` diubah menjadi `'rata'`, ubah `EIGEN = false` di `app.js`. Pratinjau CR juga tidak lagi membagi dengan nol untuk 2 kriteria.
- **Imputasi ordinal memakai median**: akreditasi yang tidak diketahui diisi median prodi yang diketahui, bukan rata-rata.
- **Persaingan PTS netral** (lihat Keterbatasan di atas).
- **Nilai estimasi ditandai** (`est` per alternatif) dan jumlahnya ditampilkan di halaman Hasil.
- **Analisis skenario / uji kepekaan**: sel estimasi C6 dan C8 diganti kuartil bawah/atas data terukur (skenario menguntungkan dan merugikan), TOPSIS dihitung ulang, dan kolom **Rentang** di tabel peringkat menampilkan peringkat terbaik-terburuk. Alternatif ber-V sama dianggap satu blok peringkat. Ini uji kepekaan, bukan koreksi data: rentang lebar berarti peringkat itu bergantung pada data yang belum terukur.
- Menu Impor: tombol **Unduh prodi tanpa akreditasi** (akreditasi kosong atau SK kedaluwarsa, termasuk semua PTN).
- Folder `verifikasi/`: skrip Python yang menghitung ulang bobot, imputasi, dan skenario dari `database/spk_prodi.sql` sebagai pembanding independen terhadap kode PHP (`python3 verifikasi/ref_new.py` dari folder proyek).

## Perbaikan v2.2.3: uji kepekaan bobot (Monte Carlo)
- `topsis_kepekaan_bobot()` (`lib/topsis.php`): bobot AHP dikali (1 +/- 25%) secara acak, dinormalisasi ulang, TOPSIS dihitung 200 kali (seed tetap, hasil dapat diulang). Kolom **Kepastian** di tabel peringkat kini memuat dua hal: rentang peringkat (estimasi data) dan **"10 besar: n%"** (persentase simulasi bobot di mana prodi tetap masuk 10 besar; seri pada batas ikut dihitung).
- Parameter (pilihan analis, bukan standar baku): `KEPEKAAN_ITER` (200; 0 menonaktifkan), `KEPEKAAN_DELTA` (0,25), `KEPEKAAN_TOPK` (10). Definisikan di `config.php` sebelum `require_once` untuk `lib/`.
- Komputasi memakai fakta bahwa matriks ternormalisasi dan solusi ideal pada ruang R tidak bergantung pada bobot positif, sehingga 200 simulasi untuk ~1000 prodi tetap ringan.
- Pembanding independen: `python verifikasi/ref_kepekaan.py` (pembangkit acak numpy MT19937 setara `mt_srand`/`mt_rand` PHP).
- Analisis lama yang tersimpan tidak punya kolom ini; hitung ulang agar muncul.

## Konfigurasi lokal dan keamanan

- Salin `config.local.php.contoh` menjadi `config.local.php` untuk menyimpan kata sandi database dan kunci AI. Berkas itu diabaikan Git, jadi rahasia tidak ikut ter-push. Jangan menaruh kunci di `config.php`.
- `.htaccess` memblokir akses langsung ke folder `lib/`, `partials/`, `database/`, `verifikasi/` dan berkas `.sql`, `.py`, `.md`. Pastikan `AllowOverride All` aktif (bawaan XAMPP). Di Nginx, tambahkan aturan setara.
- Pembatasan percobaan masuk dan daftar memakai tabel `percobaan` (dibuat otomatis; lihat `database/migrasi-keamanan.sql`).
- Di server publik, pesan galat rinci disembunyikan. Di localhost otomatis tampil; paksa lewat `define('APP_DEBUG', true/false)` di `config.local.php`.
- Pakai HTTPS di server publik agar cookie sesi bertanda `secure`.
- **Kelola Pengguna** (menu admin): tambah, ubah, reset password acak, nonaktifkan, dan hapus akun admin/siswa. Selalu tersisa minimal satu admin aktif, dan akun sendiri tidak bisa dihapus atau dinonaktifkan. Perubahan peran dan status berlaku langsung (peran disegarkan dari database di tiap halaman).
- **Patokan Skala** (menu Data): teks arti skor 1-5 untuk C3 Prospek Kerja, C4 Potensi Penghasilan, dan C5 Biaya Kuliah disimpan di tabel `skala_kriteria` (dibuat otomatis; lihat `database/migrasi-skala.sql`). Admin bisa memperbaruinya kapan saja. Teks tampil sebagai petunjuk di form Program/Prodi dan di halaman Metode, dan tidak mengubah nilai yang sudah tersimpan.
- **Paket Passion & Bakat** (menu Kriteria > Terapkan paket, atau `database/migrasi-kriteria-bakat.sql`): menonaktifkan Persaingan Masuk dan Potensi Penghasilan, lalu mengaktifkan kriteria *Kecocokan Tipe Minat (RIASEC)* (sumber `bakat`, skala 1-5 dari kongruensi Holland antara kode RIASEC siswa dan program). Selama kriteria ini aktif, tes minat RIASEC wajib dan masuk ke langkah Profil. Persaingan tetap dipakai sebagai kartu risiko di halaman Hasil. Siswa perlu menyimpan ulang Prioritas setelah paket diterapkan; analisis lama tetap tersimpan.
- **Kesesuaian Tuntutan Belajar** (menu Kriteria > Aktifkan kriteria): kriteria sumber `tuntutan` yang membandingkan kemampuan belajar siswa (tes 16 pernyataan: hitungan, hafalan, praktik, kreativitas; halaman `belajar.php`) dengan tuntutan tiap program (menu Data > Tuntutan Belajar, patokan di Patokan Skala). Tabel `siswa_belajar` dan `program_tuntutan` dibuat otomatis (lihat `database/migrasi-tuntutan.sql`). Selama kriteria aktif, tes wajib diikuti. Nilai tuntutan bawaan adalah penilaian awal perancang dan perlu ditinjau admin.
- **Satu stylesheet:** seluruh gaya ada di `assets/css/app.css` (dulu app.css + tema.css + baru.css dan blok `<style>` di beberapa halaman). Jangan menambah blok `<style>` atau berkas CSS baru. `header.php` dan `footer.php` menambahkan `?v=<waktu ubah berkas>` pada CSS dan JS, jadi perubahan langsung terbaca peramban tanpa Ctrl+F5.
