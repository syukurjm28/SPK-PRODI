<?php
require 'config.php';
$kr = kriteria_list($db);
$judul = 'Metode'; $nav = 'metode';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Cara Kerja: AHP + TOPSIS</h1><p>Dua metode digabung agar rekomendasi benar-benar mengikuti prioritas pribadi siswa.</p></div></div>

<ol class="flow" aria-label="Alur perhitungan">
	<li><b>Profil</b><span>Nilai, minat, kampus</span></li>
	<li><b>AHP</b><span>Prioritas menjadi bobot</span></li>
	<li><b>TOPSIS</b><span>Prodi diurutkan</span></li>
	<li><b>Hasil</b><span>Peringkat dan realita</span></li>
</ol>
<nav class="jump" aria-label="Isi halaman"><a href="#ahp">AHP</a><a href="#topsis">TOPSIS</a><a href="#fitur">Fitur pendukung</a><a href="#kriteria">Kriteria</a><a href="#sumber">Sumber nilai</a><a href="#saaty">Skala Saaty</a></nav>

<div class="grid g2">
	<div class="card">
		<h2 id="ahp">1. AHP: menentukan bobot</h2>
		<p class="muted" style="margin-bottom:10px">Analytic Hierarchy Process mengubah perbandingan berpasangan antar kriteria menjadi bobot yang berjumlah 1.</p>
		<ol class="muted" style="padding-left:18px;margin:0">
			<li>Setiap pasang kriteria dibandingkan dengan skala Saaty 1-9. Di mode Lanjutan siswa menilai tiap pasang secara langsung. Di mode cepat siswa memberi nilai kepentingan 1-9 per kriteria, lalu rasionya dibulatkan ke skala Saaty, sehingga matriks hampir selalu konsisten.</li>
			<li>Dibentuk matriks perbandingan A (resiprokal: a<sub>ji</sub> = 1 / a<sub>ij</sub>).</li>
			<li>Bobot <b>w</b> adalah <b>vektor eigen utama</b> matriks A (prosedur baku Saaty, dihitung dengan metode pangkat dan dinormalisasi hingga berjumlah 1). Normalisasi kolom dan rata-rata baris ditampilkan sebagai pendekatan; keduanya sama bila jawaban konsisten sempurna.</li>
			<li>Konsistensi diuji: &lambda;<sub>maks</sub> = rata-rata (A&middot;w)<sub>i</sub> / w<sub>i</sub>, CI = (&lambda; - n) / (n - 1), CR = CI / RI (RI tabel Saaty). Konsisten bila CR &le; 0,1.</li>
		</ol>
	</div>
	<div class="card">
		<h2 id="topsis">2. TOPSIS: meranking prodi</h2>
		<p class="muted" style="margin-bottom:10px">Technique for Order Preference by Similarity to Ideal Solution memilih alternatif terdekat dengan solusi ideal dan terjauh dari solusi terburuk.</p>
		<ol class="muted" style="padding-left:18px;margin:0">
			<li>Matriks keputusan X (prodi &times; kriteria) dinormalisasi: r<sub>ij</sub> = x<sub>ij</sub> / &radic;&Sigma;x<sub>ij</sub>&sup2;.</li>
			<li>Dibobot dengan hasil AHP: y<sub>ij</sub> = w<sub>j</sub> &times; r<sub>ij</sub>.</li>
			<li>Solusi ideal: untuk kriteria benefit, A+ = nilai maksimum dan A- = nilai minimum; untuk kriteria cost, A+ = nilai minimum dan A- = nilai maksimum.</li>
			<li>Jarak D+ dan D-, lalu nilai preferensi V = D- / (D+ + D-). Prodi diurutkan dari V terbesar.</li>
		</ol>
	</div>
</div>

<div class="card" style="margin-top:20px">
	<h2 id="fitur">Fitur pendukung (tidak mengubah peringkat)</h2>
	<p class="muted" style="margin-bottom:8px">Fitur berikut memberi informasi tambahan. Nilai V dan peringkat TOPSIS hanya ditentukan oleh AHP dan kriteria di atas.</p>
	<ul class="muted" style="padding-left:18px;margin:0">
		<li><b>Tes minat RIASEC:</b> 24 pernyataan, 4 per tipe (R, I, A, S, E, C), dengan satu butir terbalik per tipe. Skala setuju 1 sampai 5; skor tiap tipe 4 sampai 20. Tiga huruf tertinggi menjadi kode minatmu.</li>
		<li><b>Cocok Bakat:</b> kecocokan kode RIASEC kamu dengan kode tiap prodi, dihitung dengan model heksagon Holland. Huruf dibandingkan per posisi dengan bobot 3-2-1. Prodi yang juga masuk 10 besar TOPSIS diberi tanda.</li>
		<li><b>Kartu realita dan Karier:</b> gambaran umum kuliah serta peta jalur karier bercabang per prodi, dengan perkiraan peran dan penghasilan. Ini panduan umum, bukan data resmi.</li>
		<li><b>Bandingkan:</b> membandingkan 2 sampai 4 prodi dari hasil analisismu secara berdampingan.</li>
		<li><b>Ringkasan untuk kamu:</b> penjelasan singkat hasil. Dibuat dengan bantuan AI bila tersedia; jika tidak, disusun otomatis dari data hasil.</li>
	</ul>
</div>

<div class="tcard">
	<div style="padding:18px 22px 4px"><h2 id="kriteria" style="font-size:17px">Kriteria yang dipakai</h2></div>
	<div class="tw"><table class="t">
		<thead><tr><th>Kode</th><th>Kriteria</th><th>Jenis</th><th>Keterangan</th></tr></thead>
		<tbody>
		<?php foreach($kr as $k){ ?>
		<tr><td><b><?php echo h($k['kode']) ?></b></td><td><?php echo h($k['nama']) ?></td>
		<td><span class="badge <?php echo $k['jenis'] === 'cost' ? 'b-mid' : 'b-top' ?>"><?php echo h($k['jenis']) ?></span></td>
		<td class="muted"><?php echo h($k['keterangan']) ?></td></tr>
		<?php } ?>
		</tbody>
	</table></div>
</div>

<div class="card">
	<h2 id="sumber">Dari mana nilai tiap kriteria?</h2>
	<p class="muted" style="margin-bottom:8px">Setiap alternatif adalah <b>satu prodi di satu perguruan tinggi</b>. Kriteria dapat diatur admin; nilainya diambil dari sumber berikut:</p>
	<div class="acc">
	<details class="dt"><summary>Minat dan akademik</summary><div class="note-body muted"><b>Minat</b> dihitung dari tingkat ketertarikan yang kamu isi di Profil, bukan dari tes RIASEC. <b>Akademik</b> bersifat personal, dihitung dari isian siswa. Akademik = rata-rata nilai rapor yang dibobot relevansi mata pelajaran terhadap program.</div></details>
	<details class="dt"><summary>Lokasi kampus</summary><div class="note-body muted"><b>Lokasi kampus</b> juga personal: kampus di kota/kabupaten pilihan siswa bernilai 5, di provinsi yang sama 3,5 (bila siswa memilih kota; 5 bila hanya memilih provinsi), lainnya 2. Tanpa preferensi, semua kampus bernilai sama.</div></details>
	<details class="dt"><summary>Akreditasi</summary><div class="note-body muted"><b>Akreditasi</b> prodi PTS diambil dari Data Akreditasi Prodi LLDIKTI Wilayah VI: Unggul/A = 5, Baik Sekali/B = 4, Baik/C dan terakreditasi tanpa peringkat = 3, belum terakreditasi = 2. SK yang sudah kedaluwarsa dianggap belum diketahui, dan nilai yang belum diketahui diisi <b>median</b> prodi yang akreditasinya diketahui (skala ordinal, sehingga median, bukan rata-rata) dan ditandai estimasi. <b>PTN belum memiliki data akreditasi</b> pada sistem ini, sehingga nilainya estimasi; kolom <i>Rentang</i> pada hasil menunjukkan seberapa jauh peringkat berubah bila estimasi itu meleset (kuartil data terukur).</div></details>
	<details class="dt"><summary>Persaingan masuk</summary><div class="note-body muted"><b>Persaingan masuk</b> = peminat per kursi SNBT. Untuk prodi yang datanya tersedia di SNPMB dipakai angka resmi (label <i>Resmi</i>). Prodi sejenis tanpa data resmi ditaksir dengan median rasio resmi program yang sama, lalu baseline program bila belum ada sama sekali (label <i>Estimasi</i>). SNBT hanya untuk PTN, jadi untuk prodi <b>PTS tanpa data</b> nilainya <b>netral</b> (median seluruh rasio resmi), tidak dianggap lebih ketat atau lebih longgar dari PTN; isi data peminat dan daya tampung kampus pada menu Prodi bila tersedia. Perilaku lama (taksiran program untuk PTS) dapat dipulihkan lewat konstanta <code>PERSAINGAN_PTS</code>.</div></details>
	<details class="dt"><summary>Prospek, penghasilan, dan biaya</summary><div class="note-body muted"><b>Prospek kerja, potensi penghasilan, dan biaya</b> adalah skala relatif 1-5 yang bersifat penilaian kualitatif, bukan angka resmi.</div></details>
	<details class="dt"><summary>Filter kampus</summary><div class="note-body muted"><b>Filter kampus</b> (jenis PT dan wilayah) adalah batasan keras: prodi di luar filter tidak ikut dihitung. Berbeda dengan <i>wilayah pilihan</i> yang hanya menambah skor Lokasi.</div></details>
	<details class="dt"><summary>Verifikasi ke PDDikti</summary><div class="note-body muted"><b>Verifikasi ke PDDikti</b>: PDDikti tidak menyediakan API publik resmi, jadi setiap prodi ditautkan ke halaman pencarian PDDikti dan admin mencatat tanggal pencocokan lewat halaman verifikasi PDDikti.</div></details>
	<details class="dt"><summary>Kriteria kustom</summary><div class="note-body muted">Kriteria <b>kustom</b> buatan admin diisi manual per prodi. Nilai yang kosong diisi rata-rata seluruh prodi.</div></details>
	<details class="dt"><summary>Uji kepekaan bobot</summary><div class="note-body muted"><b>Uji kepekaan bobot</b> (kolom <i>Kepastian</i>): bobot AHP dikali faktor acak (1 &plusmn; 25%), dinormalisasi ulang, lalu TOPSIS dihitung 200 kali dengan seed tetap. Angkanya adalah persentase simulasi di mana prodi tetap masuk 10 besar. Parameternya adalah pilihan analis (konstanta <code>KEPEKAAN_ITER</code>, <code>KEPEKAAN_DELTA</code>, <code>KEPEKAAN_TOPK</code>), bukan standar baku.</div></details>
	</div>
	<p class="muted" style="margin-top:8px">Bobot AHP dan nilai personal berbeda untuk setiap siswa, sehingga peringkat prodi juga berbeda.</p>
</div>

<div class="tcard">
	<div style="padding:18px 22px 4px"><h2 id="saaty" style="font-size:17px">Skala perbandingan Saaty</h2></div>
	<div class="tw"><table class="t">
		<thead><tr><th>Nilai</th><th>Arti</th></tr></thead>
		<tbody>
			<tr><td>1</td><td>Sama penting</td></tr>
			<tr><td>3</td><td>Sedikit lebih penting</td></tr>
			<tr><td>5</td><td>Jelas lebih penting</td></tr>
			<tr><td>7</td><td>Sangat jelas lebih penting</td></tr>
			<tr><td>9</td><td>Mutlak lebih penting</td></tr>
			<tr><td>2, 4, 6, 8</td><td>Nilai tengah di antara dua pertimbangan yang berdekatan</td></tr>
		</tbody>
	</table></div>
</div>
<?php include 'partials/footer.php'; ?>
