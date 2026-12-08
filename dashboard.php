<?php
require 'config.php';
require_once 'lib/riasec.php';
require_role('siswa');
$uid = user()['id'];
$st = status_siswa($db, $uid);
$q = $db->prepare("select id, dibuat, top_prodi, cr, konsisten from analisis where id_user=? order by id desc limit 5");
$q->execute(array($uid));
$riwayat = $q->fetchAll();
$siap = $st['profil'] && $st['ahp'];
$rs = riasec_ambil($db, $uid);
$judul = 'Beranda'; $nav = 'dashboard';
include 'partials/header.php';
?>
<div class="ph">
	<div><h1>Halo, <?php echo h(user()['nama']) ?></h1><p>Ikuti empat langkah berikut untuk mendapatkan rekomendasi program studi.</p></div>
	<?php if($siap){ ?><div class="act"><form method="post" action="hasil.php"><?php echo csrf_field() ?><button class="btn btn-p btn-lg" name="hitung" value="1"><?php echo ico('play') ?>Hitung Rekomendasi</button></form></div><?php } ?>
</div>

<div class="card">
	<h2>Langkah persiapan</h2>
	<div class="todo <?php echo $rs ? 'done' : '' ?>"><span class="ck"><?php echo ico('check') ?></span><div class="tx"><b>1. Tes minat (RIASEC)</b><span class="muted">Opsional tetapi disarankan, sekitar 3 menit. Mengenali tipe minatmu, memberi petunjuk di Data Diri, menampilkan kartu realita kuliah di Hasil, dan dipakai di Cocok Bakat. Tidak mengubah peringkat TOPSIS.</span></div><a class="btn btn-s" href="riasec.php"><?php echo $rs ? 'Ulangi' : 'Mulai' ?></a></div>
	<div class="todo <?php echo $st['profil'] ? 'done' : '' ?>"><span class="ck"><?php echo ico('check') ?></span><div class="tx"><b>2. Data diri: nilai rapor dan minat</b><span class="muted">Dipakai untuk menghitung kesesuaian akademik, minat, dan preferensi lokasi tiap prodi.</span></div><a class="btn btn-s" href="profil.php"><?php echo $st['profil'] ? 'Ubah' : 'Isi' ?></a></div>
	<div class="todo <?php echo $st['ahp'] ? 'done' : '' ?>"><span class="ck"><?php echo ico('check') ?></span><div class="tx"><b>3. Prioritas kriteria (AHP)</b><span class="muted">Bandingkan kriteria dua per dua agar sistem tahu mana yang paling kamu pentingkan.</span></div><a class="btn btn-s" href="ahp.php"><?php echo $st['ahp'] ? 'Ubah' : 'Isi' ?></a></div>
	<div class="todo <?php echo count($riwayat) ? 'done' : '' ?>"><span class="ck"><?php echo ico('check') ?></span><div class="tx"><b>4. Lihat peringkat prodi (TOPSIS)</b><span class="muted">Tekan Hitung Rekomendasi setelah langkah 2 dan 3 lengkap. Hasil memuat peringkat, gambaran, realita, dan ringkasan kuliah.</span></div><a class="btn btn-s" href="hasil.php">Buka</a></div>
</div>

<div class="card" style="margin-top:20px">
	<h2>Fitur lainnya</h2>
	<p class="muted" style="margin-bottom:12px">Informasi tambahan ini tidak mengubah peringkat TOPSIS.</p>
	<div class="grid g3">
		<div class="card st"><h3>Cocok Bakat</h3><p class="muted">Prodi yang paling sejalan dengan profil RIASEC kamu. Perlu tes minat dulu.</p><a class="btn btn-s" href="bakat.php">Buka</a></div>
		<div class="card st"><h3>Karier</h3><p class="muted">Peta jalur bercabang per prodi, dengan perkiraan peran dan penghasilan tiap tahap.</p><a class="btn btn-s" href="karier_jalur.php">Buka</a></div>
		<div class="card st"><h3>Bandingkan</h3><p class="muted">Bandingkan 2 sampai 4 prodi dari hasil analisismu secara berdampingan.</p><a class="btn btn-s" href="bandingkan.php">Buka</a></div>
	</div>
</div>

<div class="tcard">
	<div style="padding:18px 22px 4px"><h2 style="font-size:17px">Riwayat analisis</h2></div>
	<div class="tw"><table class="t">
		<thead><tr><th>Tanggal</th><th>Prodi peringkat 1</th><th>Konsistensi (CR)</th><th class="r"></th></tr></thead>
		<tbody>
		<?php if(!count($riwayat)){ ?><tr><td colspan="4" class="empty">Belum ada analisis.</td></tr><?php } ?>
		<?php foreach($riwayat as $r){ ?>
		<tr>
			<td><?php echo h(date('d M Y, H:i', strtotime($r['dibuat']))) ?></td>
			<td><b><?php echo h($r['top_prodi']) ?></b></td>
			<td><span class="badge <?php echo $r['konsisten'] ? 'b-top' : 'b-low' ?>"><?php echo number_format($r['cr'], 3) ?></span></td>
			<td class="r"><a class="btn btn-s" href="hasil.php?id=<?php echo (int)$r['id'] ?>">Lihat</a></td>
		</tr>
		<?php } ?>
		</tbody>
	</table></div>
</div>
<?php include 'partials/footer.php'; ?>
