<?php
require 'config.php';
if(user()){ redirect(home_url()); }
try { $bakatAktif = (bool)$db->query("select count(*) from kriteria where sumber='bakat' and aktif=1")->fetchColumn(); $tuntAktif = (bool)$db->query("select count(*) from kriteria where sumber='tuntutan' and aktif=1")->fetchColumn(); } catch(Exception $e){ $bakatAktif = false; $tuntAktif = false; }
$judul = 'Pilih Prodi dengan Data'; $nav = 'home';
include 'partials/header.php';
?>
<section class="hero hero2">
	<span class="eyebrow">Untuk siswa kelas 12</span>
	<h1>Pilih jurusan dengan data, bukan tebakan.</h1>
	<p>Isi profil, tentukan prioritasmu, lalu lihat peringkat program studi yang paling cocok beserta gambaran kuliahnya. Hanya beberapa menit.</p>
	<div class="hero-cta">
		<a class="btn btn-lg btn-w2" href="register.php">Mulai Sekarang</a>
		<a class="btn btn-lg btn-o" href="metode.php">Lihat Cara Kerja</a>
	</div>
	<ul class="hero-facts">
		<li>3 langkah singkat</li>
		<li>Bobot ditentukan olehmu</li>
		<li>Rincian hitungan terbuka</li>
	</ul>
</section>

<h2 class="sec">Tiga langkah menuju rekomendasi</h2>
<div class="grid g3 steps">
	<div class="card st"><h3>Isi profilmu</h3><p class="muted">Nilai rapor, minat pada tiap bidang studi, dan preferensi kampus. <?php echo ($bakatAktif && $tuntAktif) ? 'Tes minat RIASEC dan tes kemampuan belajar (masing-masing sekitar 3 menit) ikut menentukan peringkat.' : ($tuntAktif ? 'Tes kemampuan belajar (sekitar 3 menit) ikut menentukan peringkat lewat kriteria Kesesuaian Tuntutan Belajar.' : ($bakatAktif ? 'Tes minat RIASEC (sekitar 3 menit) ikut menentukan peringkat lewat kriteria Kecocokan Tipe Minat.' : 'Tes minat RIASEC bersifat opsional dan hanya memberi petunjuk tambahan.')) ?></p></div>
	<div class="card st"><h3>Tentukan prioritas</h3><p class="muted">Pilih gaya cepat atau geser slider untuk tiap kriteria. AHP mengubahnya menjadi bobot, dan mode Lanjutan tersedia bagi yang ingin membandingkan dua per dua.</p></div>
	<div class="card st"><h3>Lihat hasilnya</h3><p class="muted">TOPSIS meranking prodi sesuai bobotmu, lengkap dengan risiko, realita kuliah, jalur karier, dan rincian perhitungan.</p></div>
</div>

<div class="card split">
	<div>
		<h2>Supaya tidak salah jurusan</h2>
		<p class="muted">Banyak orang kaget setelah masuk karena yang dibayangkan berbeda dengan yang dijalani. Untuk setiap program kamu akan melihat gambaran yang lebih jujur.</p>
		<p class="muted" style="margin-top:10px;font-size:13.5px">Konten realita adalah panduan umum, bukan data resmi. Sebelum mendaftar, cocokkan dengan kampus yang kamu tuju dan cek akreditasi di PDDikti.</p>
	</div>
	<ul class="checks">
		<li><?php echo ico('check') ?><span><b>Apa yang benar-benar dipelajari</b> di program itu</span></li>
		<li><?php echo ico('check') ?><span><b>Tantangan dan beban kuliah</b> yang perlu dipersiapkan</span></li>
		<li><?php echo ico('check') ?><span><b>Mitos vs fakta</b> tentang program tersebut</span></li>
		<li><?php echo ico('check') ?><span>Kapan program itu <b>cocok</b>, dan kapan perlu <b>dipikir ulang</b></span></li>
	</ul>
</div>

<h2 class="sec">Fitur pendukung</h2>
<div class="grid g2 feats">
	<div class="card feat"><span class="fi"><?php echo ico('trophy') ?></span><div><h3>Karier: peta jalur bercabang</h3><p class="muted">Tiap prodi dipetakan ke jalur kerja langsung, lanjut studi, atau wirausaha, dengan perkiraan peran dan penghasilan tiap tahap.</p></div></div>
	<div class="card feat"><span class="fi"><?php echo ico('user') ?></span><div><h3>Cocok Bakat</h3><p class="muted">Lihat prodi yang paling sejalan dengan profil RIASEC-mu, dan tandai yang juga masuk 10 besar analisis.</p></div></div>
	<div class="card feat"><span class="fi"><?php echo ico('scale') ?></span><div><h3>Bandingkan prodi</h3><p class="muted">Pilih 2 sampai 4 prodi dari hasilmu, lalu bandingkan nilai V, akreditasi, kriteria, dan jalur kariernya berdampingan.</p></div></div>
	<div class="card feat"><span class="fi"><?php echo ico('book') ?></span><div><h3>Ringkasan untuk kamu</h3><p class="muted">Penjelasan singkat hasil dalam bahasa sederhana. Dibuat dengan bantuan AI bila tersedia; jika tidak, disusun otomatis dari data hasil.</p></div></div>
</div>
<p class="muted note-sm">Fitur pendukung hanya memberi informasi tambahan dan tersedia setelah kamu masuk. Peringkat TOPSIS ditentukan oleh prioritas dan kriteria saja.</p>

<div class="cta-band">
	<div><h2>Siap menemukan arahmu?</h2><p>Buat akun atau masuk untuk melanjutkan analisis. Ingin mencoba lebih dulu? Hubungi admin untuk akun demo.</p></div>
	<div class="hero-cta"><a class="btn btn-lg btn-w2" href="register.php">Daftar</a><a class="btn btn-lg btn-o" href="login.php">Masuk</a></div>
</div>
<?php include 'partials/footer.php'; ?>
