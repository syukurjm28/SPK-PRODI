# Fitur Baru: Simulasi Jalur Karier

Peta **bercabang** jalur karier per program studi — Kerja Langsung / Lanjut Studi / Wirausaha / Lainnya —
lengkap dengan tahapan (peran, kisaran gaji, skill kunci) yang **dikelola admin**. Tampil ringkas di
halaman Hasil (untuk 3 program teratas siswa) dan lengkap di halaman eksplorasi bebas.
Murni informasi tambahan: **tidak memengaruhi nilai V TOPSIS maupun bobot AHP**.

Seluruh kode sudah diuji (sintaks PHP, logika, dan end-to-end terhadap MariaDB asli: insert, retrieval,
constraint unik, serta cascade delete) sebelum diunggah.

## 1. File baru (sudah ada di folder Drive Anda, tinggal dipakai)

| File | Fungsi |
|---|---|
| `database/migrasi-karier.sql` | Membuat tabel `karier_jalur` & `karier_tahap`, + 2 contoh pengisian (Bisnis Digital, Teknik Mesin) |
| `lib/karier.php` | Fungsi inti: ambil data, validasi, render kartu & peta |
| `karier.php` | Halaman **admin**: tambah/edit/hapus jalur & tahapannya |
| `karier_jalur.php` | Halaman **siswa**: pilih program apa saja, lihat peta kariernya |
| `partials/karier.php` | Potongan tampilan ringkas untuk disisipkan ke `hasil.php` |

## 2. Langkah instalasi

**a. Jalankan migrasi database**
Buka phpMyAdmin → pilih database `spk_prodi` → tab SQL → tempel seluruh isi `database/migrasi-karier.sql` → Go.
Aman dijalankan berulang kali (tidak akan membuat data ganda).

**b. Salin 5 file baru** ke lokasi yang sama persis seperti tabel di atas, di dalam folder project Anda.

**c. Tempel 2 potongan kode kecil ke file yang SUDAH ADA** (ini satu-satunya bagian manual — alat Drive
saya hanya bisa menambah file baru, tidak bisa menyunting file yang sudah Anda unggah sendiri):

### `partials/header.php` — tambahkan entri menu "Karier"
Cari array `$menu` untuk siswa (berisi `'hasil' => array('hasil.php', 'Hasil')`) dan tambahkan tepat setelahnya:
```php
'karier' => array('karier_jalur.php', 'Karier'),
```
Cari juga array menu admin (berisi `'program' => array('program.php', 'Program')`) dan tambahkan tepat setelahnya:
```php
'karier' => array('karier.php', 'Karier'),
```

### `hasil.php` — tampilkan bagian Simulasi Jalur Karier
Cari baris:
```php
<?php include 'partials/risiko.php'; ?>
```
Tambahkan **persis di bawahnya**:
```php
<?php include 'partials/karier.php'; ?>
```

Setelah dua tempelan ini, fitur langsung aktif: menu "Karier" muncul di navigasi, dan bagian baru
muncul otomatis di bagian bawah halaman Hasil siswa.

## 3. Cara pakai

- **Admin**: menu *Karier* → "Tambah Jalur" → pilih program, beri nama jalur (mis. "Kerja Langsung"),
  isi 1–5 tahap (label, peran, kisaran gaji, skill kunci). Buat beberapa jalur untuk program yang sama
  agar petanya bercabang. Tombol "Lihat ↗" di daftar untuk pratinjau cepat.
- **Siswa**: otomatis melihat peta untuk 3 program teratas hasil analisisnya di halaman Hasil, atau buka
  menu *Karier* untuk menjelajah program apa pun secara bebas.
- Bila admin belum mengisi suatu program, halaman eksplorasi akan menampilkan ringkasan dari kartu
  "Realita" (kolom `karier`) bila ada, atau pesan bahwa datanya belum tersedia.

## 4. Catatan jujur (konsisten dengan prinsip transparansi proyek ini)

Seperti data prospek/gaji kualitatif lain di proyek ini, kisaran gaji dan jalur karier di sini adalah
**perkiraan ilustratif admin, bukan data resmi/survei**. Teks di halaman sudah mengingatkan siswa untuk
membandingkan dengan sumber lain (alumni, LinkedIn, survei gaji) sebelum dijadikan dasar keputusan.

## 5. Opsional: catatan untuk README.md

Bila ingin menambah ke changelog `README.md`, Anda bisa tempelkan paragraf berikut:

> **v2.3 — Simulasi Jalur Karier.** Peta bercabang (kerja langsung / lanjut studi / wirausaha / lainnya)
> per program, dengan tahapan karier (peran, kisaran gaji, skill kunci) yang dikelola admin. Tampil di
> halaman Hasil dan halaman eksplorasi tersendiri. Informasi tambahan, tidak memengaruhi nilai TOPSIS/AHP.
