<?php
// Bandingkan Prodi: siswa memilih 2-4 prodi dari hasil analisisnya dan melihat perbandingan berdampingan.
// Membaca data analisis yang sudah tersimpan (tanpa menghitung ulang, tanpa perubahan database).
require 'config.php';
require_once 'lib/karier.php';
require_login();
$u = user();
if(is_admin()){ redirect('admin.php'); }

$maksPilih = 4;   // jumlah prodi maksimum yang dibandingkan sekaligus
$maksOpsi  = 40;  // jumlah prodi teratas yang ditampilkan sebagai pilihan

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if($id){
	$q = $db->prepare("select * from analisis where id=? and id_user=?");
	$q->execute(array($id, $u['id']));
} else {
	$q = $db->prepare("select * from analisis where id_user=? order by id desc limit 1");
	$q->execute(array($u['id']));
}
$row = $q->fetch();
$det = $row ? json_decode($row['detail'], true) : null;
$adaData = is_array($det) && isset($det['topsis']['data'], $det['kriteria'], $det['bobot']) && count($det['topsis']['data']) > 0;

// ---------- fungsi bantu (awalan bnd_ agar tidak bentrok dengan fungsi di hasil.php) ----------
function bnd_fmt($v){ return abs($v - round($v)) < 1e-9 ? (string)round($v) : number_format($v, 2); }
function bnd_skor($x, $k, $mm){
	$lo = $mm[$k['id']][0]; $hi = $mm[$k['id']][1];
	if($hi - $lo < 1e-9){ return 0.5; }
	return $k['jenis'] === 'cost' ? ($hi - $x) / ($hi - $lo) : ($x - $lo) / ($hi - $lo);
}
// indeks nilai terbaik; kosong bila semua nilai sama (tidak ada yang "lebih baik")
function bnd_terbaik($nilai){
	if(count($nilai) < 2){ return array(); }
	$mx = max($nilai); $mn = min($nilai);
	if($mx - $mn < 1e-9){ return array(); }
	$out = array();
	foreach($nilai as $i => $v){ if(abs($v - $mx) < 1e-9){ $out[] = $i; } }
	return $out;
}
// apakah nilai kriteria pada prodi ini diestimasi (bukan data terukur)
function bnd_estimasi($d, $kid){
	if(!isset($d['est']) || !is_array($d['est'])){ return false; }
	if(array_key_exists($kid, $d['est'])){ return (bool)$d['est'][$kid]; }
	return in_array((int)$kid, array_map('intval', $d['est']), true);
}

$kr = array(); $bobot = array(); $data = array(); $mm = array();
$pilihan = array(); $terpilih = array(); $karier = array(); $salahPilih = false; $kelebihan = false;
if($adaData){
	$kr = $det['kriteria'];
	$bobot = $det['bobot'];
	$data = $det['topsis']['data'];
	$pilihan = array_slice($data, 0, $maksOpsi);

	// rentang nilai per kriteria (dari seluruh alternatif bila tersimpan; bila tidak, dari data yang ada)
	foreach($kr as $k){
		if(isset($det['minmax'][$k['id']])){ $mm[$k['id']] = $det['minmax'][$k['id']]; continue; }
		$vals = array(); foreach($data as $d){ $vals[] = $d['x'][$k['id']]; }
		$mm[$k['id']] = array(min($vals), max($vals));
	}

	// ID prodi yang dipilih dari URL (?p[]=...). Bila belum memilih, pakai 3 teratas.
	$p = array();
	if(isset($_GET['p']) && is_array($_GET['p'])){
		foreach($_GET['p'] as $v){
			$v = (int)$v;
			if($v > 0 && !in_array($v, $p, true)){ $p[] = $v; }
		}
	}
	if(!count($p)){
		foreach(array_slice($pilihan, 0, 3) as $d){ if(isset($d['id'])){ $p[] = (int)$d['id']; } }
	}
	// hanya ID yang benar-benar ada di hasil yang dihitung; baru kemudian dibatasi jumlahnya
	foreach($p as $pid){
		foreach($data as $d){
			if(isset($d['id']) && (int)$d['id'] === $pid){ $terpilih[] = $d; break; }
		}
	}
	if(count($terpilih) > $maksPilih){ $kelebihan = true; $terpilih = array_slice($terpilih, 0, $maksPilih); }
	$salahPilih = count($terpilih) < 2;

	if(count($terpilih) >= 2){
		$namaProgram = array();
		foreach($terpilih as $d){ $namaProgram[] = $d['program']; }
		$karier = karier_ambil_banyak($db, $namaProgram);
	}
}

$tipeKarier = karier_tipe();
$judul = 'Bandingkan Prodi'; $nav = 'bandingkan';
include 'partials/header.php';
?>
<style>
.bnd-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:8px;margin:14px 0}
.bnd-opt{display:flex;gap:10px;align-items:flex-start;border:1px solid #e3e6ef;border-radius:10px;padding:10px 12px;background:#fff;cursor:pointer;margin:0}
.bnd-opt input{margin-top:4px}
.bnd-opt small{display:block;color:#68708f;font-size:12.5px}
.bnd td.best{background:#e9f8f2;color:#0b6b54;font-weight:700}
.bnd .est{color:#b7791f;font-weight:800;margin-left:3px;cursor:help}
.bnd td.kr{min-width:200px}
.bnd td.kr small{color:#68708f;font-size:12px}
.bnd-ket{font-size:13px;color:#68708f;margin-top:10px}
</style>

<div class="ph">
	<div>
		<h1>Bandingkan Prodi</h1>
		<p>Pilih 2 sampai <?php echo $maksPilih ?> prodi dari hasil analisismu, lalu bandingkan nilai V, akreditasi, kriteria, dan jalur kariernya berdampingan.</p>
	</div>
	<div class="act"><a class="btn" href="hasil.php<?php echo $row ? '?id=' . (int)$row['id'] : '' ?>"><?php echo ico('back') ?>Kembali ke Hasil</a></div>
</div>

<?php if(!$adaData){ ?>
	<div class="card empty">Kamu belum punya hasil analisis yang bisa dibandingkan.<br><br>
		<a class="btn btn-p" href="dashboard.php">Mulai dari Beranda</a></div>
<?php } else { ?>

<details class="dt pick" style="margin-bottom:20px"<?php echo $salahPilih ? ' open' : '' ?>>
	<summary>Pilih prodi <span class="muted">(<?php echo count($terpilih) ?> dipilih, maksimal <?php echo $maksPilih ?>)</span></summary>
	<div class="pick-body"><form method="get" id="bndForm">
		<?php if($id){ ?><input type="hidden" name="id" value="<?php echo (int)$id ?>"><?php } ?>
		<div class="bnd-grid">
			<?php
			$dipilihIds = array();
			foreach($terpilih as $d){ $dipilihIds[] = (int)$d['id']; }
			foreach($pilihan as $d){
				if(!isset($d['id'])){ continue; }
				$cek = in_array((int)$d['id'], $dipilihIds, true) ? 'checked' : '';
			?>
			<label class="bnd-opt">
				<input type="checkbox" name="p[]" value="<?php echo (int)$d['id'] ?>" <?php echo $cek ?>>
				<span><b><?php echo h($d['nama']) ?></b> <span class="muted">(peringkat <?php echo (int)$d['rank'] ?>)</span>
				<small><?php echo h($d['pt']) ?> &middot; <?php echo h($d['kota']) ?></small></span>
			</label>
			<?php } ?>
		</div>
		<button class="btn btn-p" type="submit"><?php echo ico('play') ?>Bandingkan</button>
	</form></div>
</details>
<script>
(function(){
	var f = document.getElementById('bndForm'); if(!f){ return; }
	var cb = Array.prototype.slice.call(f.querySelectorAll('input[type=checkbox]')), maks = <?php echo (int)$maksPilih ?>;
	function cek(){
		var n = cb.filter(function(c){ return c.checked; }).length;
		cb.forEach(function(c){ c.disabled = (n >= maks && !c.checked); c.parentNode.classList.toggle('mati', c.disabled); });
	}
	cb.forEach(function(c){ c.addEventListener('change', cek); }); cek();
})();
</script>

<?php if($kelebihan){ ?>
<div class="alert al-y">Kamu memilih lebih dari <?php echo $maksPilih ?> prodi. Hanya <?php echo $maksPilih ?> pertama yang ditampilkan.</div>
<?php } ?>

<?php if($salahPilih){ ?>
	<div class="card empty">Pilih minimal 2 prodi di atas untuk mulai membandingkan.</div>
<?php } else {
	// nilai terbaik per baris
	$vV = array(); foreach($terpilih as $i => $d){ $vV[$i] = $d['v']; }
	$bestV = bnd_terbaik($vV);

	$bestK = array();
	foreach($kr as $k){
		$sk = array();
		foreach($terpilih as $i => $d){ $sk[$i] = bnd_skor($d['x'][$k['id']], $k, $mm); }
		$bestK[$k['id']] = bnd_terbaik($sk);
	}

	// siapa yang memiliki V tertinggi (bisa seri, bahkan semua sama)
	$mxV = max($vV);
	$teratas = array();
	foreach($terpilih as $i => $d){ if(abs($d['v'] - $mxV) < 1e-9){ $teratas[] = $d; } }
	$dibuat = $row ? date('d M Y, H:i', strtotime($row['dibuat'])) : '';
?>
<div class="alert" style="background:#eef0fb;color:#2f3ca3;border:1px solid #d4d9f5">
	<?php if(count($teratas) === count($terpilih)){ ?>
		Semua prodi yang dibandingkan memiliki <b>nilai V yang sama</b> (<?php echo number_format($mxV, 4) ?>). Bandingkan kriteria di bawah untuk melihat perbedaannya.
	<?php } else if(count($teratas) > 1){ ?>
		Nilai V tertinggi dimiliki bersama oleh: <b><?php echo h(implode(', ', array_map(function($d){ return $d['nama'] . ' (' . $d['pt'] . ')'; }, $teratas))) ?></b>, dengan V = <?php echo number_format($mxV, 4) ?>.
	<?php } else { ?>
		Nilai V tertinggi di antara pilihanmu: <b><?php echo h($teratas[0]['nama']) ?></b> (<?php echo h($teratas[0]['pt']) ?>) dengan V = <?php echo number_format($mxV, 4) ?>.
	<?php } ?>
</div>

<div class="tcard"><div class="tw"><table class="t bnd">
	<thead><tr><th>Aspek</th>
		<?php foreach($terpilih as $i => $d){ $menang = in_array($i, $bestV, true); ?><th class="<?php echo $menang ? 'win' : '' ?>"><?php echo $menang ? '<span class="badge b-top">V tertinggi</span><br>' : '' ?><?php echo h($d['nama']) ?><br><span class="muted"><?php echo h($d['pt']) ?></span></th><?php } ?>
	</tr></thead>
	<tbody>
		<tr><td class="kr"><b>Peringkat</b></td>
			<?php foreach($terpilih as $d){ ?><td><span class="rn"><?php echo (int)$d['rank'] ?></span></td><?php } ?></tr>

		<tr><td class="kr"><b>Nilai V</b><br><small>0 sampai 1, makin tinggi makin cocok</small></td>
			<?php foreach($terpilih as $i => $d){ ?><td class="<?php echo in_array($i, $bestV, true) ? 'best' : '' ?>"><?php echo number_format($d['v'], 4) ?></td><?php } ?></tr>

		<tr><td class="kr"><b>Akreditasi</b></td>
			<?php foreach($terpilih as $d){ ?><td><?php echo badge_akr(isset($d['akr']) ? $d['akr'] : '', !empty($d['akr_exp'])) ?></td><?php } ?></tr>

		<tr><td class="kr"><b>Jenis data</b></td>
			<?php foreach($terpilih as $d){ ?><td><span class="badge <?php echo $d['resmi'] ? 'b-top' : 'b-mid' ?>"><?php echo $d['resmi'] ? 'Resmi' : 'Estimasi' ?></span></td><?php } ?></tr>

		<tr><td class="kr"><b>Kota kampus</b></td>
			<?php foreach($terpilih as $d){ ?><td><?php echo h($d['kota']) ?></td><?php } ?></tr>

		<?php foreach($kr as $k){ ?>
		<tr>
			<td class="kr"><b><?php echo h($k['kode']) ?> <?php echo h($k['nama']) ?></b><br>
				<small>bobot <?php echo round(($bobot[$k['id']] ?? 0) * 100, 1) ?>% &middot; <?php echo h($k['jenis']) ?></small></td>
			<?php foreach($terpilih as $i => $d){ ?>
			<td class="<?php echo in_array($i, $bestK[$k['id']], true) ? 'best' : '' ?>"><?php echo bnd_fmt($d['x'][$k['id']]) ?><?php echo bnd_estimasi($d, $k['id']) ? '<span class="est" title="Nilai estimasi, bukan data terukur">&asymp;</span>' : '' ?></td>
			<?php } ?>
		</tr>
		<?php } ?>

		<tr><td class="kr"><b>Jalur karier</b><br><small>dari menu Karier</small></td>
			<?php foreach($terpilih as $d){
				$jl = isset($karier[$d['program']]) ? $karier[$d['program']] : array();
			?>
			<td>
				<?php if(!count($jl)){ ?>
					<span class="muted">Belum diisi admin</span>
				<?php } else { foreach($jl as $j){
					$info = isset($tipeKarier[$j['tipe']]) ? $tipeKarier[$j['tipe']] : array($j['tipe'], 'b-none');
				?>
					<div style="margin-bottom:6px"><span class="badge <?php echo $info[1] ?>"><?php echo h($info[0]) ?></span> <?php echo h($j['nama']) ?></div>
				<?php } } ?>
				<a href="karier_jalur.php?nama=<?php echo urlencode($d['program']) ?>" style="font-size:13px">Lihat peta karier &rarr;</a>
			</td>
			<?php } ?>
		</tr>
	</tbody>
</table></div></div>

<p class="bnd-ket">
	Sel hijau = nilai terbaik untuk baris tersebut (kriteria <i>cost</i>, seperti biaya dan persaingan, dihitung makin rendah makin baik).
	<span class="est">&asymp;</span> = nilai estimasi. Nilai diambil dari analisis tanggal <?php echo h($dibuat) ?>; jika kamu mengubah prioritas AHP, hitung ulang dulu di halaman Hasil.
</p>
<?php } ?>
<?php } ?>

<?php include 'partials/footer.php'; ?>
