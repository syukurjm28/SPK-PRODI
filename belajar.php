<?php
require 'config.php';
require_once 'lib/riasec.php';
require_once 'lib/belajar.php';
require_login();
if(is_admin()){ redirect('admin.php'); }
$u = user();
belajar_siap($db);
$butir = belajar_butir();
$dim = belajar_dimensi();
$err = '';
$isi = array();

if(is_post()){
	csrf_check();
	$isi = (isset($_POST['q']) && is_array($_POST['q'])) ? $_POST['q'] : array();
	$s = belajar_skor($isi);
	if($s === null){
		$err = 'Masih ada pernyataan yang belum dijawab. Jawab semua ' . count($butir) . ' pernyataan, ya.';
	} else {
		belajar_simpan($db, $u['id'], $s);
		flash('Profil kemampuan belajarmu tersimpan.');
		redirect('belajar.php');
	}
}

$bs = belajar_ambil($db, $u['id']);
$judul = 'Tes Kemampuan Belajar'; $nav = 'profil';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Tes Kemampuan Belajar</h1><p>16 pernyataan singkat tentang cara belajar yang paling nyaman dan kamu kuasai. Tidak ada jawaban benar atau salah.</p></div></div>
<?php $langkah_aktif = 'profil'; include 'partials/langkah.php'; ?>
<?php $stB = status_siswa($db, $u['id']); if($stB['belajar_wajib'] && !$bs){ ?>
<div class="alert" style="background:#f4f6ff;color:#2f3ca3;border:1px solid #d4d9f5">Tes ini <b>wajib</b>: hasilnya dipakai sebagai kriteria Kesesuaian Tuntutan Belajar, yaitu kemampuanmu dibandingkan dengan tuntutan tiap program. Cukup sekitar 3 menit.</div>
<?php } ?>

<?php if($bs){
	$tp = belajar_program_tuntutan($db);
	$nm = array(); foreach($db->query("select id, nama from program")->fetchAll() as $r){ $nm[(int)$r['id']] = $r['nama']; }
	$cocok = array();
	foreach($tp as $id => $t){ if(isset($nm[$id])){ $cocok[] = array($nm[$id], belajar_kesesuaian($bs['skor'], $t)); } }
	usort($cocok, function($a, $b){ return $a[1] < $b[1] ? 1 : ($a[1] > $b[1] ? -1 : strcmp($a[0], $b[0])); });
	$cocok = array_slice($cocok, 0, 8);
?>
<div class="grid g2">
	<div class="card">
		<h2>Kemampuan belajarmu</h2>
		<p class="muted" style="margin-bottom:14px">Diperbarui <?php echo h(date('d M Y', strtotime($bs['tgl']))) ?>. Skala 1 (rendah) sampai 5 (tinggi):</p>
		<?php foreach($dim as $k => $d){ $v = $bs['skor'][$k]; ?>
		<div class="wrow"><span class="t"><b><?php echo h($d[0]) ?></b></span><span class="trk"><span class="bar" style="width:<?php echo round(($v - 1) / 4 * 100) ?>%"></span></span><b><?php echo number_format($v, 1) ?></b></div>
		<?php } ?>
		<p class="muted" style="margin-top:14px">Ini penilaian dirimu sendiri tentang kemampuan dan kenyamanan, bukan tes kemampuan terstandar. Jawab sejujurnya agar hasilnya berguna.</p>
	</div>
	<div class="card">
		<h2>Program dengan tuntutan paling sesuai</h2>
		<p class="muted" style="margin-bottom:14px">Hanya berdasarkan kemampuan belajar. Ini terpisah dari peringkat TOPSIS yang juga mempertimbangkan minat, nilai, biaya, dan lainnya.</p>
		<?php foreach($cocok as $c){ ?>
		<div class="wrow"><span class="t"><?php echo h($c[0]) ?></span><span class="trk"><span class="bar" style="width:<?php echo round($c[1] * 100) ?>%"></span></span><b><?php echo round($c[1] * 100) ?>%</b></div>
		<?php } ?>
		<div class="fa" style="margin-top:16px"><?php alur_cta(alur_status($db, $u['id'])); ?></div>
	</div>
</div>
<?php } ?>

<?php if($err){ ?><div class="alert al-y"><?php echo h($err) ?></div><?php } ?>
<?php if($bs && !$err){ echo '<details class="dt"><summary>Ulangi tes</summary><div style="padding:20px">'; } else { echo '<div class="card">'; } ?>
<form method="post">
	<?php echo csrf_field() ?>
	<div class="rprog" role="status"><span class="trk"><span class="bar" id="rbar" style="width:0"></span></span><b id="rcount">0/<?php echo count($butir) ?></b></div>
	<p class="muted" style="margin-bottom:6px">Seberapa kamu setuju dengan pernyataan berikut? <b>1</b> = sangat tidak setuju, <b>3</b> = netral, <b>5</b> = sangat setuju.</p>
	<?php foreach($butir as $n => $b){ ?>
	<div class="rq<?php echo ($err && !isset($isi[$n])) ? ' blm' : '' ?>" id="q<?php echo $n ?>"><p><?php echo ($n + 1) . '. ' . h($b[1]) ?></p><div class="sk">
		<?php for($v = 1; $v <= 5; $v++){ ?>
		<label><input type="radio" name="q[<?php echo $n ?>]" value="<?php echo $v ?>"<?php echo (isset($isi[$n]) && (int)$isi[$n] === $v) ? ' checked' : '' ?>><span><?php echo $v ?></span></label>
		<?php } ?>
	</div></div>
	<?php } ?>
	<div class="fa" style="margin-top:18px"><button class="btn btn-p">Simpan &amp; lihat hasil</button></div>
</form>
<script>
(function(){
	var rq = document.querySelectorAll('.rq'), bar = document.getElementById('rbar'), cnt = document.getElementById('rcount');
	if(!rq.length || !bar){ return; }
	function hitung(){
		var n = 0; Array.prototype.forEach.call(rq, function(r){ if(r.querySelector('input:checked')){ n++; r.classList.remove('blm'); } });
		bar.style.width = (n / rq.length * 100) + '%'; cnt.textContent = n + '/' + rq.length;
	}
	Array.prototype.forEach.call(rq, function(r){ r.addEventListener('change', hitung); });
	hitung();
	var b = document.querySelector('.rq.blm'); if(b){ b.scrollIntoView({block: 'center'}); }
})();
</script>
<?php if($bs && !$err){ echo '</div></details>'; } else { echo '</div>'; } ?>
<?php include 'partials/footer.php'; ?>
