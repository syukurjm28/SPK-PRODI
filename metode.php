<?php
require 'config.php';
$kr = kriteria_list($db);
$aktifS = array();
foreach($kr as $k){ $aktifS[$k['sumber']] = true; }
require_once __DIR__ . '/lib/skala.php';
$ska = skala_ambil($db);
$skaLab = array('prospek' => 'C3 Prospek Kerja', 'gaji' => 'C4 Potensi Penghasilan', 'biaya' => 'C5 Biaya Kuliah');
foreach($kr as $k){ if(isset($skaLab[$k['sumber']])){ $skaLab[$k['sumber']] = $k['kode'] . ' ' . $k['nama']; } }
$judul = 'Metode'; $nav = 'metode';
include 'partials/header.php';
?>
<header class="mhero">
	<span class="eyebrow">Metodologi</span>
	<h1>Cara kerja: AHP + TOPSIS</h1>
	<p>Dua metode digabung agar rekomendasi benar-benar mengikuti prioritas pribadi siswa.</p>
	<ol class="mflow" aria-label="Alur perhitungan">
		<li><b>Profil</b><span><?php echo (isset($aktifS['bakat']) || isset($aktifS['tuntutan'])) ? 'Nilai, minat, tes, kampus' : 'Nilai, minat, kampus' ?></span></li>
		<li><b>AHP</b><span>Prioritas menjadi bobot</span></li>
		<li><b>TOPSIS</b><span>Prodi diurutkan</span></li>
		<li><b>Hasil</b><span>Peringkat dan realita</span></li>
	</ol>
</header>

<div class="doc">
	<aside class="toc" aria-label="Isi halaman">
		<b>Isi halaman</b>
		<nav>
			<a href="#ahp">1. AHP: bobot</a>
			<a href="#topsis">2. TOPSIS: peringkat</a>
			<a href="#fitur">Fitur pendukung</a>
			<a href="#kriteria">Kriteria</a>
			<a href="#sumber">Sumber nilai</a>
			<a href="#saaty">Skala Saaty</a>
		</nav>
	</aside>

	<div class="doc-main">

		<section id="ahp" class="msec">
			<div class="msec-h"><span class="msec-n">1</span><div><h2>AHP: menentukan bobot</h2>
				<p class="muted">Analytic Hierarchy Process mengubah perbandingan berpasangan antar kriteria menjadi bobot yang berjumlah 1.</p></div></div>
			<ol class="steps2">
				<li><b>Bandingkan kriteria</b>
					<p>Setiap pasang kriteria dibandingkan dengan skala Saaty 1-9. Ada dua cara mengisinya:</p>
					<div class="modes">
						<div><b>Mode Lanjutan</b><span>Siswa menilai tiap pasang secara langsung.</span></div>
						<div><b>Mode cepat</b><span>Siswa memberi nilai kepentingan 1-9 per kriteria, lalu rasionya dibulatkan ke skala Saaty, sehingga matriks hampir selalu konsisten.</span></div>
					</div></li>
				<li><b>Bentuk matriks perbandingan A</b>
					<p>Matriksnya resiprokal.</p>
					<code class="formula">a<sub>ji</sub> = 1 / a<sub>ij</sub></code></li>
				<li><b>Hitung bobot w</b>
					<p>Bobot <b>w</b> adalah <b>vektor eigen utama</b> matriks A (prosedur baku Saaty, dihitung dengan metode pangkat dan dinormalisasi hingga berjumlah 1). Normalisasi kolom dan rata-rata baris ditampilkan sebagai pendekatan; keduanya sama bila jawaban konsisten sempurna.</p></li>
				<li><b>Uji konsistensi</b>
					<code class="formula">&lambda;<sub>maks</sub> = rata-rata (A&middot;w)<sub>i</sub> / w<sub>i</sub></code>
					<code class="formula">CI = (&lambda;<sub>maks</sub> &minus; n) / (n &minus; 1)</code>
					<code class="formula">CR = CI / RI</code>
					<p>RI diambil dari tabel Saaty. <span class="badge b-top">Konsisten bila CR &le; 0,1</span></p></li>
			</ol>
		</section>

		<section id="topsis" class="msec">
			<div class="msec-h"><span class="msec-n">2</span><div><h2>TOPSIS: meranking prodi</h2>
				<p class="muted">Technique for Order Preference by Similarity to Ideal Solution memilih alternatif terdekat dengan solusi ideal dan terjauh dari solusi terburuk.</p></div></div>
			<ol class="steps2">
				<li><b>Normalisasi matriks keputusan X</b>
					<p>Baris adalah prodi, kolom adalah kriteria.</p>
					<code class="formula">r<sub>ij</sub> = x<sub>ij</sub> / &radic;&Sigma;x<sub>ij</sub>&sup2;</code></li>
				<li><b>Beri bobot dengan hasil AHP</b>
					<code class="formula">y<sub>ij</sub> = w<sub>j</sub> &times; r<sub>ij</sub></code></li>
				<li><b>Tentukan solusi ideal</b>
					<div class="modes">
						<div><b>Kriteria benefit</b><span>A+ = nilai maksimum<br>A&minus; = nilai minimum</span></div>
						<div><b>Kriteria cost</b><span>A+ = nilai minimum<br>A&minus; = nilai maksimum</span></div>
					</div></li>
				<li><b>Hitung jarak dan nilai preferensi</b>
					<p>Jarak D+ dan D&minus; dihitung dahulu, lalu:</p>
					<code class="formula">V = D&minus; / (D+ + D&minus;)</code>
					<p>Prodi diurutkan dari V terbesar.</p></li>
			</ol>
		</section>

		<section id="fitur" class="msec">
			<div class="msec-h"><span class="msec-n msec-n2">+</span><div><h2>Fitur pendukung</h2>
				<p class="muted">Fitur berikut memberi informasi tambahan. <?php if(isset($aktifS['bakat']) || isset($aktifS['tuntutan'])){ ?><span class="badge b-top">Tes ikut menentukan peringkat</span> Nilai V dan peringkat TOPSIS ditentukan oleh AHP dan kriteria di atas, termasuk hasil tes yang dihitung sebagai kriteria<?php } else { ?><span class="badge b-mid">Tidak mengubah peringkat</span> Nilai V dan peringkat TOPSIS ditentukan oleh AHP dan kriteria di atas<?php } ?>.</p></div></div>
			<div class="fgrid<?php echo isset($aktifS['tuntutan']) ? ' fgrid-6' : '' ?>">
				<div class="fcard"><span class="fi"><?php echo ico('user') ?></span><h3>Tes minat RIASEC</h3><p class="muted">24 pernyataan, 4 per tipe (R, I, A, S, E, C), dengan satu butir terbalik per tipe. Skala setuju 1 sampai 5; skor tiap tipe 4 sampai 20. Tiga huruf tertinggi menjadi kode minatmu.<?php echo isset($aktifS['bakat']) ? ' Tes ini wajib dan hasilnya dipakai kriteria Kecocokan Tipe Minat.' : '' ?></p></div>
				<div class="fcard"><span class="fi"><?php echo ico('trophy') ?></span><h3>Cocok Bakat</h3><p class="muted">Kecocokan kode RIASEC kamu dengan kode tiap prodi, dihitung dengan model heksagon Holland. Huruf dibandingkan per posisi dengan bobot 3-2-1. Prodi yang juga masuk 10 besar TOPSIS diberi tanda.<?php echo isset($aktifS['bakat']) ? ' Nilai kecocokan yang sama dipakai kriteria Kecocokan Tipe Minat pada peringkat.' : '' ?></p></div>
				<div class="fcard"><span class="fi"><?php echo ico('book') ?></span><h3>Kartu realita dan Karier</h3><p class="muted">Gambaran umum kuliah serta peta jalur karier bercabang per prodi, dengan perkiraan peran dan penghasilan. Ini panduan umum, bukan data resmi.</p></div>
				<div class="fcard"><span class="fi"><?php echo ico('scale') ?></span><h3>Bandingkan</h3><p class="muted">Membandingkan 2 sampai 3 prodi dari 25 peringkat teratasmu secara berdampingan.</p></div>
				<?php if(isset($aktifS['tuntutan'])){ ?>
				<div class="fcard"><span class="fi"><?php echo ico('check') ?></span><h3>Tes kemampuan belajar</h3><p class="muted">16 pernyataan tentang kenyamanan dan kemampuan pada hitungan, hafalan, praktik, dan kreativitas. Hasilnya dibandingkan dengan tuntutan tiap program dan dipakai kriteria Kesesuaian Tuntutan Belajar.</p></div>
				<?php } ?>
				<div class="fcard"><span class="fi"><?php echo ico('edit') ?></span><h3>Ringkasan untuk kamu</h3><p class="muted">Penjelasan singkat hasil. Dibuat dengan bantuan AI bila tersedia; jika tidak, disusun otomatis dari data hasil.</p></div>
			</div>
		</section>

		<section id="kriteria" class="msec">
			<div class="msec-h"><span class="msec-n msec-n2">C</span><div><h2>Kriteria yang dipakai <span class="badge b-mid" style="vertical-align:3px"><?php echo count($kr) ?> aktif</span></h2>
				<p class="muted"><span class="badge b-top">benefit</span> makin tinggi makin baik &nbsp; <span class="badge b-mid">cost</span> makin rendah makin baik</p></div></div>
			<div class="kgrid">
				<?php foreach($kr as $k){ ?>
				<div class="kcard">
					<span class="k-code"><?php echo h($k['kode']) ?></span>
					<div><b><?php echo h($k['nama']) ?></b> <span class="badge <?php echo $k['jenis'] === 'cost' ? 'b-mid' : 'b-top' ?>"><?php echo h($k['jenis']) ?></span>
						<p class="muted"><?php echo h($k['keterangan']) ?></p></div>
				</div>
				<?php } ?>
			</div>
		</section>

		<section id="sumber" class="msec">
			<div class="msec-h"><span class="msec-n msec-n2">?</span><div><h2>Dari mana nilai tiap kriteria?</h2>
				<p class="muted">Setiap alternatif adalah <b>satu prodi di satu perguruan tinggi</b>. Kriteria dapat diatur admin; nilainya diambil dari sumber berikut. Klik untuk membuka.</p></div></div>
			<div class="acc">
	<details class="dt"><summary>Minat dan akademik</summary><div class="note-body muted"><b>Minat</b> dihitung dari tingkat ketertarikan yang kamu isi di Profil, bukan dari tes RIASEC<?php echo isset($aktifS['bakat']) ? ' (tes RIASEC dipakai kriteria terpisah, Kecocokan Tipe Minat)' : '' ?>. <b>Akademik</b> bersifat personal, dihitung dari isian siswa. Akademik = rata-rata nilai rapor yang dibobot relevansi mata pelajaran terhadap program.</div></details>
	<details class="dt"><summary>Lokasi kampus</summary><div class="note-body muted"><b>Lokasi kampus</b> juga personal: kampus di kota/kabupaten pilihan siswa bernilai 5, di provinsi yang sama 3,5 (bila siswa memilih kota; 5 bila hanya memilih provinsi), lainnya 2. Tanpa preferensi, semua kampus bernilai sama.</div></details>
	<details class="dt"><summary>Akreditasi</summary><div class="note-body muted"><b>Akreditasi</b> prodi PTS diambil dari Data Akreditasi Prodi LLDIKTI Wilayah VI: Unggul/A = 5, Baik Sekali/B = 4, Baik/C dan terakreditasi tanpa peringkat = 3, belum terakreditasi = 2. SK yang sudah kedaluwarsa dianggap belum diketahui, dan nilai yang belum diketahui diisi <b>median</b> prodi yang akreditasinya diketahui (skala ordinal, sehingga median, bukan rata-rata) dan ditandai estimasi. <b>PTN belum memiliki data akreditasi</b> pada sistem ini, sehingga nilainya estimasi; kolom <i>Rentang</i> pada hasil menunjukkan seberapa jauh peringkat berubah bila estimasi itu meleset (kuartil data terukur).</div></details>
	<?php if(isset($aktifS['persaingan'])){ ?>
	<details class="dt"><summary>Persaingan masuk</summary><div class="note-body muted"><b>Persaingan masuk</b> = peminat per kursi SNBT. Untuk prodi yang datanya tersedia di SNPMB dipakai angka resmi (label <i>Resmi</i>). Prodi sejenis tanpa data resmi ditaksir dengan median rasio resmi program yang sama, lalu baseline program bila belum ada sama sekali (label <i>Estimasi</i>). SNBT hanya untuk PTN, jadi untuk prodi <b>PTS tanpa data</b> nilainya <b>netral</b> (median seluruh rasio resmi), tidak dianggap lebih ketat atau lebih longgar dari PTN; isi data peminat dan daya tampung kampus pada menu Prodi bila tersedia. Perilaku lama (taksiran program untuk PTS) dapat dipulihkan lewat konstanta <code>PERSAINGAN_PTS</code>.</div></details>
	<?php } ?>
	<?php if(isset($aktifS['prospek']) || isset($aktifS['gaji']) || isset($aktifS['biaya'])){ ?>
	<details class="dt"><summary><?php echo h(implode(', ', array_map(function($sm){ $t = array('prospek' => 'Prospek', 'gaji' => 'Penghasilan', 'biaya' => 'Biaya'); return $t[$sm]; }, array_values(array_filter(array('prospek', 'gaji', 'biaya'), function($sm) use ($aktifS){ return isset($aktifS[$sm]); }))))) ?></summary><div class="note-body muted"><b><?php echo h(implode(', ', array_map(function($sm){ $t = array('prospek' => 'Prospek kerja', 'gaji' => 'potensi penghasilan', 'biaya' => 'biaya'); return $t[$sm]; }, array_values(array_filter(array('prospek', 'gaji', 'biaya'), function($sm) use ($aktifS){ return isset($aktifS[$sm]); }))))) ?></b> adalah skala relatif 1-5 yang bersifat penilaian kualitatif, bukan angka resmi. Patokan arti tiap skor:
		<div class="skm">
			<?php foreach(array('prospek', 'gaji', 'biaya') as $sm){ if(!isset($aktifS[$sm])){ continue; } ?>
			<div><h4><?php echo h($skaLab[$sm]) ?></h4><p><?php echo h($ska['teks'][$sm][0]) ?></p>
				<ul><?php for($n = 5; $n >= 1; $n--){ ?><li><b><?php echo $n ?></b><span><?php echo h($ska['teks'][$sm][$n]) ?></span></li><?php } ?></ul></div>
			<?php } ?>
		</div></div></details>
	<?php } ?>
	<?php if(isset($aktifS['bakat'])){ ?>
	<details class="dt"><summary>Kecocokan tipe minat (RIASEC)</summary><div class="note-body muted"><b>Kecocokan tipe minat</b> membandingkan tiga huruf RIASEC tertinggi dari tes minatmu dengan kode RIASEC program, memakai model heksagon Holland: huruf sama bernilai 1, bersebelahan 2/3, berselang satu 1/3, berhadapan 0. Posisi pertama, kedua, dan ketiga berbobot 3, 2, dan 1. Hasil 0 sampai 1 diubah ke skala 1-5 (nilai = 1 + 4 &times; kecocokan). Prodi dari program yang kode RIASEC-nya belum diisi diberi nilai median dan ditandai estimasi. Kriteria ini mengukur kecocokan minat dan kepribadian vokasional, bukan tes kemampuan; kemampuan akademik diwakili kriteria Kesesuaian Akademik. Selama kriteria ini aktif, tes minat wajib diikuti.</div></details>
	<?php } ?>
	<?php if(isset($aktifS['tuntutan'])){ ?>
	<details class="dt"><summary>Kesesuaian tuntutan belajar</summary><div class="note-body muted"><b>Kesesuaian tuntutan belajar</b> membandingkan kemampuan dan kenyamanan belajarmu dengan tuntutan tiap program pada empat dimensi: hitungan, hafalan dan teori, praktik, serta kreativitas. Kemampuanmu berasal dari tes 16 pernyataan (4 per dimensi, satu butir terbalik per dimensi) yang dirata-ratakan menjadi skala 1-5. Tuntutan program (1-5) diisi admin dengan patokan yang tercantum di halaman Patokan Skala. Kekurangan kemampuan dihitung penuh, kelebihan hanya 25% (kemampuan lebih tinggi dari tuntutan tidak merugikan, tetapi kurang menantang), dan dimensi yang lebih dituntut berbobot lebih besar. Hasilnya 0 sampai 1 diubah ke skala 1-5 (nilai = 1 + 4 &times; kesesuaian). Program tanpa data tuntutan diberi nilai median dan ditandai estimasi. Ini penilaian diri dan penilaian admin, bukan tes kemampuan terstandar. Selama kriteria ini aktif, tes kemampuan belajar wajib diikuti.</div></details>
	<?php } ?>
	<details class="dt"><summary>Peluang diterima (kartu risiko)</summary><div class="note-body muted"><b>Kartu risiko</b> di halaman Hasil berdiri sendiri dan tidak mengubah peringkat TOPSIS. Ia memberi label risiko dari empat hal: nilai rapor pada mata pelajaran penting program, minatmu pada bidangnya, kecocokan tipe minat RIASEC (bila kamu sudah tes), dan keketatan seleksi (peminat per kursi SNBT). Keketatan memakai angka resmi bila ada, dan bila tidak ada ditaksir dari median program yang sama atau baseline program, lalu ditandai estimasi. Dari label itu disusun saran strategi impian, realistis, dan cadangan. Cadangan tidak akan berupa prodi yang sangat ketat.</div></details>
	<details class="dt"><summary>Filter kampus</summary><div class="note-body muted"><b>Filter kampus</b> (jenis PT dan wilayah) adalah batasan keras: prodi di luar filter tidak ikut dihitung. Berbeda dengan <i>wilayah pilihan</i> yang hanya menambah skor Lokasi.</div></details>
	<details class="dt"><summary>Verifikasi ke PDDikti</summary><div class="note-body muted"><b>Verifikasi ke PDDikti</b>: PDDikti tidak menyediakan API publik resmi, jadi setiap prodi ditautkan ke halaman pencarian PDDikti dan admin mencatat tanggal pencocokan lewat halaman verifikasi PDDikti.</div></details>
	<details class="dt"><summary>Kriteria kustom</summary><div class="note-body muted">Kriteria <b>kustom</b> buatan admin diisi manual per prodi. Nilai yang kosong diisi rata-rata seluruh prodi.</div></details>
	<details class="dt"><summary>Uji kepekaan bobot</summary><div class="note-body muted"><b>Uji kepekaan bobot</b> (kolom <i>Kepastian</i>): bobot AHP dikali faktor acak (1 &plusmn; 25%), dinormalisasi ulang, lalu TOPSIS dihitung 200 kali dengan seed tetap. Angkanya adalah persentase simulasi di mana prodi tetap masuk 10 besar. Parameternya adalah pilihan analis (konstanta <code>KEPEKAAN_ITER</code>, <code>KEPEKAAN_DELTA</code>, <code>KEPEKAAN_TOPK</code>), bukan standar baku.</div></details>
	</div>
			<p class="muted" style="margin-top:12px">Bobot AHP dan nilai personal berbeda untuk setiap siswa, sehingga peringkat prodi juga berbeda.</p>
		</section>

		<section id="saaty" class="msec">
			<div class="msec-h"><span class="msec-n msec-n2">1-9</span><div><h2>Skala perbandingan Saaty</h2>
				<p class="muted">Semakin besar nilainya, semakin kuat satu kriteria dibanding kriteria pasangannya.</p></div></div>
			<div class="saaty">
				<div><b>1</b><span>Sama penting</span></div>
				<div><b>3</b><span>Sedikit lebih penting</span></div>
				<div><b>5</b><span>Jelas lebih penting</span></div>
				<div><b>7</b><span>Sangat jelas lebih penting</span></div>
				<div><b>9</b><span>Mutlak lebih penting</span></div>
			</div>
			<p class="muted" style="margin-top:12px"><b>2, 4, 6, 8</b>: nilai tengah di antara dua pertimbangan yang berdekatan.</p>
		</section>

		<div class="cta-band" style="margin-top:8px">
			<div><h2>Lihat hasilnya untuk dirimu</h2><p>Isi profil dan prioritasmu, lalu bandingkan dengan perhitungan di atas.</p></div>
			<div class="hero-cta"><?php if(user()){ ?><a class="btn btn-lg btn-w2" href="<?php echo h(home_url()) ?>">Lanjutkan</a><?php } else { ?><a class="btn btn-lg btn-w2" href="register.php">Daftar</a><a class="btn btn-lg btn-o" href="login.php">Masuk</a><?php } ?></div>
		</div>
	</div>
</div>
<script>
(function(){
	var links = Array.prototype.slice.call(document.querySelectorAll('.toc a')), map = {};
	links.forEach(function(a){ map[a.getAttribute('href').slice(1)] = a; });
	if(!('IntersectionObserver' in window)){ return; }
	var io = new IntersectionObserver(function(es){
		es.forEach(function(e){
			if(e.isIntersecting){ links.forEach(function(a){ a.classList.remove('on'); }); if(map[e.target.id]){ map[e.target.id].classList.add('on'); } }
		});
	}, {rootMargin: '-15% 0px -70% 0px'});
	Object.keys(map).forEach(function(id){ var el = document.getElementById(id); if(el){ io.observe(el); } });
})();
</script>
<?php include 'partials/footer.php'; ?>
