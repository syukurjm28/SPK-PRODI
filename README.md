# Arah Kampus - SPK Pemilihan Prodi (AHP + TOPSIS)

Sistem pendukung keputusan untuk siswa kelas 12 SMA memilih program studi di perguruan tinggi tertentu.
**AHP** menentukan bobot kriteria berdasarkan prioritas tiap siswa, **TOPSIS** meranking prodi per kampus
dengan bobot tersebut. Alternatif yang diranking adalah pasangan "prodi X di kampus Y".

## Cara menjalankan (XAMPP)

1. Salin folder `spk-prodi` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL**.
3. phpMyAdmin > tab **Import** > pilih `database/spk_prodi.sql` > **Go**. Berkas ini membuat ulang
   database `spk_prodi` (data versi sebelumnya akan diganti).
4. Instal baru juga perlu menjalankan `database/migrasi-riasec.sql` (tabel `siswa_riasec` dan `program_realita`).
   Fitur tes kemampuan belajar dan snapshot risiko memakai tabel tambahan; cek folder `database/` untuk
   berkas migrasinya.
5. Buka `http://localhost/spk-prodi/`.

**Sudah pernah meng-import versi sebelumnya dan ingin mempertahankan datanya?** Jangan import ulang.
Jalankan berurutan di tab SQL phpMyAdmin:

1. `database/migrasi-filter.sql` (kolom filter pada tabel `users`; lewati bila sudah pernah dijalankan)
2. `database/tambah-pts-lldikti6.sql` (data PTS, kolom akreditasi, kolom kota pilihan, mengaktifkan kriteria Akreditasi).
   Syaratnya belum ada kampus atau program tambahan buatan sendiri. Karena kriteria Akreditasi aktif,
   siswa perlu menyimpan ulang perbandingan AHP-nya.
3. `database/migrasi-pddikti.sql` (kolom tanggal verifikasi PDDikti)
4. `database/migrasi-riasec.sql` (struktur tes minat RIASEC; isi realita per program diisi terpisah)

Jika user/password MySQL berbeda, ubah bagian atas `config.php`, atau lebih baik salin
`config.local.php.contoh` menjadi `config.local.php` (berkas ini tidak ikut Git, cocok untuk kata sandi
database dan kunci AI). Butuh PHP 7.0+ (cookie sesi SameSite aktif otomatis pada PHP 7.3+).

| Peran | Username | Password |
|-------|----------|----------|
| Admin | admin | admin123 |
| Siswa contoh (data terisi, wilayah Jawa Tengah) | siswa | siswa123 |

**Ganti kedua kata sandi bawaan dan buat pengguna MySQL khusus (bukan `root` tanpa kata sandi) sebelum dipakai di lingkungan nyata.**

## Cakupan data

Basis data awal berisi **161 perguruan tinggi** (10 PTN dan 151 PTS; 155 di Jawa Tengah) dengan **39 program**
dan **991 penawaran prodi** (138 PTN, 853 PTS).

- **PTS** bersumber dari berkas `Data_Akreditasi_Prodi_LLDIKTI_VI.xlsx` (LLDIKTI Wilayah VI, Jawa Tengah; 1.892
  baris, 210 PTS). Hanya jenjang **S-1** yang diambil (1.156 baris, 155 PTS); D-3, D-4, S-2, S-3, dan Profesi
  tidak dimasukkan. 860 baris S-1 (74%) cocok dengan master program; 7 duplikat (kampus dan program sama)
  diringkas ke SK terbaru, menjadi **853 penawaran di 151 PTS**. Yang diambil: kode PT, nama PT, kota, nama
  resmi prodi, akreditasi, nomor SK, dan masa berlaku. Singkatan kampus dibuat otomatis (dari tanda kurung
  pada nama, atau inisial) dan dapat diubah di menu Kampus.
- **296 baris S-1 belum terpetakan** (mis. Peternakan, Teknologi Pangan, Pendidikan Jasmani, Kewirausahaan,
  Pendidikan Ekonomi, Teknik Kimia). Tambahkan program di menu Program lalu impor lewat CSV bila diperlukan.
- **PTN** (UGM, UI, ITB, ITS, UNAIR, UNDIP, dst.; 138 prodi) tidak punya data akreditasi (136 prodi kosong),
  sehingga nilainya **estimasi**. **20 prodi PTN** memiliki data peminat/daya tampung SNBT resmi (SNPMB,
  UGM/UI/ITS/UNAIR); datanya hanya terpakai bila kriteria Persaingan Masuk diaktifkan.
- 16 program ditambahkan untuk menampung data PTS (Bisnis Digital, Ilmu Komunikasi, Kebidanan, Teknik Mesin,
  Pendidikan Agama Islam, Agribisnis, Pendidikan Matematika, Fisioterapi, Gizi, Administrasi Rumah Sakit, PPKn,
  Agroteknologi, Bimbingan dan Konseling, PG-PAUD, Kesehatan Masyarakat, Pendidikan Bahasa dan Sastra
  Indonesia) beserta rumpun *Pertanian & Pangan*. Atribut 16 program baru (prospek, penghasilan, biaya,
  relevansi mapel) adalah **estimasi kualitatif**, bukan data resmi.

### Skor akreditasi

| Peringkat di data | Skor |
|-------------------|------|
| Unggul, Terakreditasi Unggul, A | 5 |
| Baik Sekali, B | 4 |
| Baik, C, Terakreditasi (tanpa peringkat) | 3 |
| Terakreditasi Pertama, Terakreditasi Sementara | 2 |
| Belum Terakreditasi | 1 |

- Pengelompokan "Terakreditasi tanpa peringkat" ke skor 3 adalah asumsi; ubah di `nilai_akreditasi()` pada
  `lib/analisis.php` bila tidak sesuai. Skala sebelum v2.2.4: Pertama/Sementara = 3, Belum = 2.
- Akreditasi yang **kosong** (semua PTN), **tidak dikenali**, atau **SK-nya kedaluwarsa** (34 penawaran per
  16 Des 2026) dianggap *belum diketahui* dan diisi **median** akreditasi yang diketahui (saat ini setara
  Baik Sekali, skor 4), bukan dianggap tidak terakreditasi, karena SK bisa jadi sudah diperpanjang. Nilai
  ini ditandai estimasi (170 dari 991 penawaran).
- Deskripsi kriteria Akreditasi di tabel `kriteria` dapat disamakan dengan skala ini lewat
  `database/migrasi-skala-akreditasi.sql`.

### Keterbatasan data

- **PTN tidak punya data akreditasi**, jadi pada kriteria Akreditasi PTN dan PTS tidak sebanding. Cara
  menuntaskannya: menu Impor > **Unduh prodi tanpa akreditasi**, isi akreditasi/SK/masa berlaku dari PDDikti
  atau BAN-PT, lalu impor kembali (sel kosong tidak menghapus data). Memfilter "PTS saja" memberi
  perbandingan yang paling adil.
- **Biaya/UKT tidak ada** pada berkas; biaya masih skala relatif per program (hanya satu prodi yang ditimpa
  manual).
- **Daftar prodi per kampus** belum diverifikasi satu per satu; cocokkan dengan situs resmi kampus atau
  PDDikti sebelum dipakai untuk bimbingan siswa.
- **Prospek, penghasilan, dan biaya** adalah penilaian kualitatif skala 1-5, bukan data resmi.
- **Daya pembeda antarkampus terbatas.** Prospek, relevansi mapel, kecocokan RIASEC, tuntutan belajar, dan
  minat melekat pada *program*, bukan kampus, sehingga prodi yang sama di kampus berbeda hanya dibedakan oleh
  akreditasi, lokasi, dan biaya yang ditimpa manual. Pada analisis tersimpan, 150 peringkat teratas hanya
  memuat 13 sampai 16 nilai V berbeda: 11 prodi teratas bisa memiliki V identik, dan blok seri sebesar 46
  prodi ditemukan. Peringkat ber-V sama sebaiknya dibaca sebagai satu kelompok, bukan urutan.
- **Kriteria Lokasi tidak membedakan bila siswa belum mengisi wilayah/kota pilihan** (semua kampus bernilai 3).
  Bobot AHP yang diberikan pada Lokasi tetap tercatat meski tidak berefek; isi wilayah di Data Diri.

## Koneksi ke PDDikti

Sumber rujukan: <https://pddikti.kemdiktisaintek.go.id/program-studi> (akreditasi, rasio dosen:mahasiswa,
SK penyelenggaraan, riwayat prodi). **PDDikti tidak menyediakan API publik resmi** dan situsnya memblokir
akses otomatis, sehingga aplikasi ini **tidak menarik data PDDikti otomatis**. Yang tersedia:

- **Tautan "PDDikti"** pada setiap prodi (halaman Hasil, daftar Prodi, daftar Kampus) membuka pencarian
  PDDikti dengan kata kunci *nama prodi + nama kampus*. Halaman Hasil memuat imbauan verifikasi dan PDF
  mencantumkan alamat PDDikti.
- **Menu Prodi > Verifikasi PDDikti** (admin): antrean prodi yang belum dicek atau SK-nya kedaluwarsa, dengan
  isian akreditasi/SK/masa berlaku dan tombol "Simpan & tandai terverifikasi" atau "Sudah sesuai". Tanggal
  verifikasi tampil di daftar Prodi dan di hasil siswa. Dasbor admin menampilkan jumlah prodi yang belum dicek.
- **Pola tautan pencarian** diatur oleh dua konstanta di `config.php` (`PDDIKTI_URL_CARI` dan
  `PDDIKTI_URL_PRODI`). Pola `/search/{q}` adalah **perkiraan yang belum teruji**; jika tautan tidak membuka
  hasil, ubah konstanta atau cari manual di halaman Program Studi PDDikti.

## Cara kerja

**Kriteria** dapat diatur admin (menu Kriteria): tambah, ubah, hapus, aktif/nonaktifkan, jenis benefit/cost,
dan sumber nilai. Minimal 2 dan maksimal 8 kriteria aktif (8 kriteria = 28 perbandingan AHP). Kriteria
*kustom* nilainya diisi manual per prodi.

| Sumber nilai | Kriteria | Jenis | Asal nilai |
|--------------|----------|-------|------------|
| `minat` | Kesesuaian Minat | benefit | isian minat siswa per rumpun |
| `akademik` | Kesesuaian Akademik | benefit | nilai rapor siswa x relevansi mapel program |
| `prospek` | Prospek Kerja | benefit | skala 1-5 per program (kualitatif) |
| `gaji` | Potensi Penghasilan (C4) | benefit | skala 1-5 per program (kualitatif); **nonaktif** pada data awal |
| `biaya` | Biaya Kuliah | cost | skala relatif 1-5 (dapat ditimpa per prodi) |
| `lokasi` | Lokasi Kampus | benefit | wilayah/kota pilihan siswa vs lokasi kampus |
| `akreditasi` | Akreditasi | benefit | akreditasi prodi dari data LLDIKTI VI |
| `bakat` | Kecocokan Tipe Minat | benefit | kongruensi kode RIASEC siswa dengan kode tiap program (skala 1-5) |
| `tuntutan` | Kesesuaian Tuntutan Belajar | benefit | hasil tes kemampuan belajar siswa vs tuntutan tiap program (skala 1-5) |
| `persaingan` | Persaingan Masuk (C6) | cost | peminat per kursi SNBT, hanya ada untuk 20 prodi PTN; **nonaktif** pada data awal |
| `kustom` | (buatan admin) | sesuai pilihan | diisi manual per prodi |

Pada data awal kriteria aktif adalah C1, C2, C3, C5, C7, C8, C9, dan C10 (8 kriteria = 28 perbandingan AHP).
Kode kriteria ditetapkan di menu Kriteria.

- **Lokasi**: kota pilihan = 5; provinsi yang sama = 3,5 (5 bila hanya provinsi dipilih); lainnya = 2; tanpa
  preferensi, semua kampus bernilai 3 (kriteria tidak membedakan).
- **Tes Minat (RIASEC)**: 24 butir menghasilkan kode tiga huruf (`riasec.php`, `lib/riasec.php`). Bila kriteria
  `bakat` aktif, tes ini **wajib** dan kodenya memengaruhi nilai V; bila tidak aktif, kode hanya memberi petunjuk
  di Data Diri dan kartu Gambaran & Realita di Hasil.
- **Tes kemampuan belajar** (`belajar.php`, `lib/belajar.php`) wajib bila kriteria `tuntutan` aktif.
  Tuntutan tiap program diisi admin.
- **Imputasi**: nilai yang tidak terukur diisi lalu **ditandai estimasi** (akreditasi tidak diketahui = median;
  program tanpa kode RIASEC atau tanpa data tuntutan = median program lain; kriteria kustom kosong = rata-rata
  kolom). Jumlah nilai estimasi ditampilkan di halaman Hasil.
- **Bobot AHP = vektor eigen utama** (Saaty, metode pangkat); rata-rata baris tetap ditampilkan sebagai
  pendekatan. Kembali ke cara lama: `define('AHP_METODE', 'rata');` (dan `EIGEN = false` di `assets/js/app.js`).
  CR/CI memakai tabel RI Saaty.
- **Filter kampus** (jenis PT dan wilayah, boleh lebih dari satu) adalah batasan keras: prodi di luar filter
  tidak ikut dihitung TOPSIS. Berbeda dengan *wilayah pilihan* yang hanya menambah skor Lokasi. Filter dapat
  diatur di Data Diri atau langsung di halaman Hasil; filter yang menyisakan kurang dari 2 prodi ditolak.
  Memfilter "PTS saja" mengecualikan prodi PTN yang akreditasinya estimasi.

### Kepastian hasil (uji kepekaan)

Kolom **Kepastian** di tabel peringkat memuat dua hal:

1. **Rentang peringkat** (estimasi data): sel estimasi diganti kuartil bawah/atas data terukur kriteria itu
   (skenario menguntungkan dan merugikan), TOPSIS dihitung ulang, dan rentang terbaik-terburuk dicatat.
   Alternatif ber-V sama dianggap satu blok peringkat. Ini uji kepekaan, bukan koreksi data, dan bukan batas
   mutlak (TOPSIS tidak monoton terhadap nilai alternatif lain).
2. **"10 besar: n%"**: bobot AHP dikali (1 +/- 25%) secara acak, TOPSIS dihitung 200 kali (seed tetap, dapat
   diulang). Angkanya adalah persentase simulasi di mana prodi tetap masuk 10 besar; seri pada batas ikut
   dihitung, jadi bila banyak prodi ber-V sama di batas 10 besar, persentasenya bisa tinggi untuk semuanya.

Parameter (`KEPEKAAN_ITER`=200, `KEPEKAAN_DELTA`=0,25, `KEPEKAAN_TOPK`=10; `ITER`=0 menonaktifkan) dapat diatur
di `config.php` sebelum `require_once` untuk `lib/`. Hanya 150 peringkat teratas yang disimpan per analisis
(`MAKS_SIMPAN`). Analisis lama tidak punya kolom Kepastian; hitung ulang agar muncul.

## Fitur lain

- **Ekspor hasil ke PDF**: tombol "Unduh PDF" (siswa dan admin), dibuat tanpa pustaka luar (`lib/pdf.php`).
  Halaman Hasil juga ramah cetak (Ctrl+P).
- **Risiko**: snapshot risiko dihitung dari 25 prodi teratas (`lib/risiko.php`) dan disimpan bersama hasil agar
  Hasil dan PDF tetap sama walau profil siswa berubah.
- **Impor CSV** untuk memperbarui data massal (sel kosong tidak menghapus data). Menu Impor menyediakan
  **Unduh prodi tanpa akreditasi** (akreditasi kosong atau SK kedaluwarsa).
- Halaman lain: `tes_ai.php`, `bakat.php`, `bandingkan.php`, `karier.php`, `karier_jalur.php`
  (lihat `PANDUAN-FITUR-KARIER.md`). Pengaturan lokal seperti kunci AI disimpan di `config.local.php`.

## Basis data

`ahp_banding`, `analisis` (hasil lengkap per proses dalam JSON), `ringkasan_ai` (ringkasan AI per analisis),
`kriteria`, `skala_kriteria` (keterangan skala 1-5), `perguruan_tinggi`, `prodi`, `prodi_nilai` (nilai kriteria
kustom per prodi), `program`, `program_mapel`, `program_realita`, `program_tuntutan`, `rumpun`, `mapel`,
`karier_jalur`, `karier_tahap`, `siswa_nilai`, `siswa_minat`, `siswa_riasec`, `siswa_belajar`, `users`,
`percobaan`. Satu hasil analisis berukuran sekitar 150 KB; hapus riwayat lama secara berkala.

**Jangan mengunggah hasil ekspor basis data yang berisi pengguna dan analisis ke repositori publik**: dump itu
memuat nama, sekolah, nilai rapor, hash kata sandi, dan hasil analisis siswa. Simpan di GitHub hanya berkas
`database/spk_prodi.sql` versi bersih (tanpa baris `users`, `analisis`, `siswa_*`, `ahp_banding`).

## Struktur folder

```
spk-prodi/
  config.php  config.local.php (tidak ikut Git)
  lib/        ahp.php topsis.php analisis.php pdf.php riasec.php belajar.php risiko.php keamanan.php
  partials/   header, footer, filter_kampus, langkah, realita
  assets/     css, js
  database/   spk_prodi.sql, migrasi-*.sql, tambah-pts-lldikti6.sql
  verifikasi/ ref_new.py, ref_kepekaan.py (pembanding independen dalam Python)
  siswa/umum  : index login register logout dashboard riasec belajar profil ahp hasil hasil_pdf metode
  admin       : admin kriteria pt program prodi verifikasi impor siswa
```

Pembanding independen: `python3 verifikasi/ref_new.py` dan `python verifikasi/ref_kepekaan.py` dari folder
proyek (menghitung ulang bobot, imputasi, skenario, dan simulasi bobot dari `database/spk_prodi.sql`).

## Keamanan

- Token CSRF pada formulir dan logout (POST); query selalu memakai prepared statement.
- **Pembatasan percobaan masuk/daftar berbasis database** (`lib/keamanan.php`, tabel `percobaan`: kunci dan waktu),
  bukan sesi, sehingga membuang cookie tidak mengulang hitungan. Kunci memakai `REMOTE_ADDR`: di belakang proxy
  atau jaringan sekolah yang berbagi satu IP, semua pengguna dihitung sebagai satu. Bila tabel tidak bisa dipakai,
  pembatasan dilewati (tidak memblokir pengguna). Tabel dibuat otomatis, atau jalankan
  `database/migrasi-keamanan.sql`; baris lebih dari 24 jam dibersihkan acak.
- **Peran dan status akun disegarkan dari database di setiap halaman terlindungi** (`sesi_segarkan()`): akun yang
  dinonaktifkan atau diubah perannya oleh admin berlaku langsung tanpa menunggu keluar.
- Kata sandi disimpan sebagai hash bcrypt.
- Cookie sesi HttpOnly, strict mode, SameSite=Lax (PHP 7.3+), Secure bila HTTPS. Header keamanan dasar dan
  Content-Security-Policy diset di `config.php` (CSP masih mengizinkan `unsafe-inline`).
- Pesan galat rinci hanya tampil di localhost; di server publik disembunyikan dan dicatat ke log.
- Zona waktu PHP dan sesi MySQL diseragamkan ke WIB (Asia/Jakarta).

## Riwayat perubahan

### v2.2.4

- **Urutan hasil deterministik**: alternatif ber-V sama diurutkan menurut id (sebelumnya bergantung pada
  versi PHP; `usort` baru stabil sejak PHP 8.0). Ini juga membuat potongan 150 teratas konsisten.
- **`mt_srand()` dikembalikan ke benih acak** setelah simulasi bobot, agar seed tetap tidak bocor ke kode lain.
- **Kelengkapan perbandingan AHP** dihitung dari pasangan kriteria yang berbeda, sehingga baris ganda tidak
  menutupi pasangan yang belum diisi.
- **Penyimpanan hasil** tidak lagi gagal karena karakter UTF-8 tidak valid pada nama (PHP 7.2+).
- **Galat tabel `program_realita`** dicatat ke log, tidak ditelan diam-diam.
- **Skor akreditasi**: Terakreditasi Pertama/Sementara = 2, Belum Terakreditasi = 1.
- Median dihitung lewat satu fungsi `kuartil()` (perilaku sama).
- **Peringatan Lokasi**: bila kriteria Lokasi aktif tetapi siswa belum memilih wilayah/kota, halaman Prioritas
  dan Hasil menampilkan peringatan (semua kampus bernilai sama pada Lokasi, jadi bobotnya tidak berefek).
  Peringatan disimpan pada `detail.peringatan` analisis.
- **Peringkat seri** di halaman Hasil: prodi ber-V sama berbagi nomor peringkat (ditandai `=`, podium berlabel
  "SERI"), dan ada pemberitahuan jumlah prodi yang berbagi peringkat 1. Peringkat urut tetap dipakai di tab
  Detail hitungan.
- **Label data per prodi**: *Resmi* hanya muncul bila kriteria Persaingan aktif; *Estimasi* kini berarti ada nilai
  kriteria aktif yang ditaksir (tooltip menyebut kodenya), dan *Terukur* berarti tidak ada. Sebelumnya hampir
  semua PTS berlabel "Estimasi" karena tidak punya data SNBT, padahal kriteria Persaingan nonaktif.
- Perbandingan AHP disimpan dalam satu transaksi (gagal di tengah jalan tidak meninggalkan data separuh).
- **PDF** (`hasil_pdf.php`) disamakan dengan halaman Hasil: peringkat seri bertanda `=`, label data Resmi/Estimasi/Terukur,
  catatan peringatan Lokasi dan peringkat seri, dan catatan panjang tidak lagi meluber melewati batas halaman.

### v2.2.3

Uji kepekaan bobot (Monte Carlo), kolom Kepastian "10 besar: n%".

### v2.2.2

Bobot AHP vektor eigen utama; imputasi ordinal memakai median; analisis skenario data estimasi;
kolom Rentang; folder `verifikasi/`.

### v2.2.1

Impor CSV tidak menghapus data kosong; logout via POST + CSRF; pembatasan percobaan login; cookie sesi
lebih ketat; zona waktu WIB; strip profil memakai rentang seluruh alternatif.
