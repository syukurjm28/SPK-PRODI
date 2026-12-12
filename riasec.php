<?php
require 'config.php';
require_once 'lib/riasec.php';
require_login();
if(is_admin()){ redirect('admin.php'); }
$u = user();
$butir = riasec_butir();
$tipe = riasec_tipe();
$err = '';
$isi = array();

if(is_post()){
	csrf_check();
	$isi = (isset($_POST['q']) && is_array($_POST['q'])) ? $_POST['q'] : array();
	$s = riasec_skor($isi);
	if($s === null){
		$err = 'Masih ada pernyataan yang belum dijawab. Jawab semua ' . count($butir) . ' pernyataan, ya.';
	} else {
		riasec_simpan($db, $u['id'], $s);
		flash('Profil minatmu tersimpan. Kode RIASEC: ' . riasec_kode($s) . '.');
		redirect('riasec.php');
	}
}

$rs = riasec_ambil($db, $u['id']);
$judul = 'Tes Minat (RIASEC)'; $nav = 'profil';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Tes Minat (RIASEC)</h1><p>24 pernyataan singkat untuk mengenali tipe minatmu. Tidak ada jawaban benar atau salah.</p></div></div>
<?php $langkah_aktif = 'profil'; include 'partials/langkah.php'; ?>
<?php $stR = status_siswa($db, $u['id']); if($stR['riasec_wajib'] && !$rs){ ?>
<div class="alert" style="background:#f4f6ff;color:#2f3ca3;border:1px solid #d4d9f5">Tes ini <b>wajib</b>: hasilnya dipakai sebagai kriteria Kecocokan Tipe Minat dalam peringkat prodi. Cukup sekitar 3 menit.</div>
<?php } ?>

<?php if($rs){
	$kode = $rs['kode'];
	$all = realita_semua($db);
	$cocok = array();
	foreach($all as $a){ $cocok[] = array($a['nama_program'], $a['riasec'], riasec_kecocokan($rs['skor'], $a['riasec'])); }
	usort($cocok, function($a, $b){ return $a[2] < $b[2] ? 1 : ($a[2] > $b[2] ? -1 : strcmp($a[0], $b[0])); });
	$cocok = array_slice($cocok, 0, 8);
?>
<div class="grid g2">
	<div class="card">
		<h2>Kode kamu</h2>
		<div class="kode-tiles"><?php foreach(str_split($kode) as $c){ ?><span class="kode-tile"><?php echo h($c) ?></span><?php } ?></div>
		<p class="muted" style="margin-bottom:14px">Diperbarui <?php echo h(date('d M Y', strtotime($rs['tgl']))) ?>. Skor tiap tipe (4-20):</p>
		<?php
		$urut = $rs['skor']; arsort($urut);
		foreach($urut as $t => $v){ ?>
		<div class="wrow"><span class="t"><b><?php echo h($t) ?></b> <?php echo h($tipe[$t][0]) ?></span><span class="trk"><span class="bar" style="width:<?php echo round(($v - 4) / 16 * 100) ?>%"></span></span><b><?php echo (int)$v ?></b></div>
		<?php } ?>
		<p class="muted" style="margin-top:14px">
			<?php foreach(str_split($kode) as $c){ echo '<b>' . h($c) . ' (' . h($tipe[$c][0]) . ')</b>: ' . h($tipe[$c][1]) . '<br>'; } ?>
		</p>
	</div>
	<div class="card">
		<h2>Program dengan minat paling selaras</h2>
		<p class="muted" style="margin-bottom:14px">Hanya berdasarkan kode minat. Ini terpisah dari peringkat TOPSIS, yang juga mempertimbangkan nilai, biaya, persaingan, dan lainnya.</p>
		<?php foreach($cocok as $c){ $lb = riasec_label($c[2]); ?>
		<div class="wrow"><span class="t"><?php echo h($c[0]) ?> <span class="chip"><?php echo h($c[1]) ?></span></span><span class="trk"><span class="bar" style="width:<?php echo round($c[2] * 100) ?>%"></span></span><b><?php echo round($c[2] * 100) ?>%</b></div>
		<?php } ?>
		<div class="fa" style="margin-top:16px"><?php alur_cta(alur_status($db, $u['id'])); ?></div>
	</div>
</div>
<?php } ?>

<?php if($err){ ?><div class="alert al-y"><?php echo h($err) ?></div><?php } ?>
<?php if($rs && !$err){ echo '<details class="dt"><summary>Ulangi tes</summary><div style="padding:20px">'; } else { echo '<div class="card">'; } ?>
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
	<div class="fa" style="margin-top:18px"><button class="btn btn-p">Simpan &amp; lihat profil</button></div>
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
<?php if($rs && !$err){ echo '</div></details>'; } else { echo '</div>'; } ?>
<?php include 'partials/footer.php'; ?>
