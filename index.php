<?php
require 'config.php';
if(user()){ redirect(home_url()); }
$judul = 'Pilih Prodi dengan Data'; $nav = 'home';
include 'partials/header.php';
?>
<section class="hero">
	<h1>Bingung pilih jurusan kuliah?</h1>
	<p>Arah Kampus membantu siswa kelas 12 memilih program studi dan memahami seperti apa kuliahnya sebelum mendaftar. <b>Tes minat RIASEC</b> mengenali tipe minatmu, <b>AHP</b> menimbang apa yang paling penting bagimu, <b>TOPSIS</b> meranking prodi yang paling cocok, dan <b>kartu realita</b> menunjukkan gambaran umum kuliah tiap program.</p>
	<a class="btn btn-lg btn-w2" href="register.php">Mulai Sekarang</a>
	<a class="btn btn-lg btn-o" href="metode.php">Lihat Cara Kerja</a>
</section>

<div class="grid g3 steps" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
	<div class="card st"><h3>Kenali minatmu</h3><p class="muted">Tes RIASEC sekitar 3 menit untuk mengetahui tipe aktivitas yang kamu sukai. Opsional, tetapi membuat petunjuk dan kartu realita lebih bermakna. Hasilnya tidak mengubah peringkat TOPSIS.</p></div>
	<div class="card st"><h3>Isi data dirimu</h3><p class="muted">Masukkan nilai rapor, seberapa tertarik kamu pada tiap bidang studi, lalu jika perlu saring jenis perguruan tinggi dan wilayah kuliah.</p></div>
	<div class="card st"><h3>Tentukan prioritasmu</h3><p class="muted">Bandingkan kriteria dua per dua. Metode AHP mengubahnya menjadi bobot dan memeriksa konsistensi jawabanmu.</p></div>
	<div class="card st"><h3>Lihat peringkat &amp; realita</h3><p class="muted">TOPSIS meranking prodi berdasarkan bobot yang kamu tentukan sendiri, lengkap dengan rincian perhitungannya dan gambaran kuliah tiap program.</p></div>
</div>

<div class="card" style="margin-top:20px">
	<h2>Supaya tidak salah jurusan</h2>
	<p class="muted" style="margin-bottom:10px">Banyak orang kaget setelah masuk karena yang dibayangkan berbeda dengan yang dijalani. Untuk setiap program, kamu akan melihat <b>apa yang benar-benar dipelajari</b>, <b>tantangan dan beban kuliahnya</b>, <b>mitos vs fakta</b>, serta kapan program itu <b>cocok</b> atau perlu <b>dipikir ulang</b>.</p>
	<p class="muted">Konten realita adalah panduan umum, bukan data resmi. Sebelum mendaftar, cocokkan dengan kampus yang kamu tuju dan cek akreditasi di PDDikti.</p>
</div>

<div class="grid g2" style="margin-top:20px">
	<div class="card st"><h3>Karier: peta jalur bercabang</h3><p class="muted">Setiap prodi dipetakan ke beberapa jalur setelah lulus, yaitu kerja langsung, lanjut studi, atau wirausaha, lengkap dengan perkiraan peran dan penghasilan tiap tahap.</p></div>
	<div class="card st"><h3>Cocok Bakat</h3><p class="muted">Melihat prodi yang paling sejalan dengan profil RIASEC kamu, dan menandai prodi yang juga masuk 10 besar analisis.</p></div>
	<div class="card st"><h3>Bandingkan prodi</h3><p class="muted">Pilih 2 sampai 4 prodi dari hasil analisismu, lalu bandingkan nilai V, akreditasi, kriteria, dan jalur kariernya berdampingan.</p></div>
	<div class="card st"><h3>Ringkasan untuk kamu</h3><p class="muted">Penjelasan singkat hasil dalam bahasa sederhana. Dibuat dengan bantuan AI bila tersedia; jika tidak, disusun otomatis dari data hasil.</p></div>
</div>
<p class="muted" style="margin-top:10px">Semua fitur pendukung ini hanya memberi informasi tambahan. Peringkat TOPSIS hanya ditentukan oleh prioritas AHP dan kriteria. Fitur ini tersedia setelah kamu masuk.</p>

<p class="muted" style="margin-top:8px">Ingin mencoba? Buat akun baru lewat Daftar, atau hubungi admin untuk akun demo.</p>
<?php include 'partials/footer.php'; ?>
