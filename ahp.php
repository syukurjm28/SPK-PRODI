<?php
require 'config.php';
require_role('siswa');
$uid = user()['id'];
$kr = kriteria_list($db);
$n = count($kr);

// pasangan kriteria (i<j)
$pairs = array();
for($i = 0; $i < $n; $i++){ for($j = $i + 1; $j < $n; $j++){ $pairs[] = array($i, $j); } }

$skala = array();
$q = $db->prepare("select id_k1, id_k2, skala from ahp_banding where id_user=?"); $q->execute(array($uid));
foreach($q->fetchAll() as $r){ $skala[$r['id_k1'] . '-' . $r['id_k2']] = (int)$r['skala']; }

if(is_post()){
	csrf_check();
	$del = $db->prepare("delete from ahp_banding where id_user=?"); $del->execute(array($uid));
	$ins = $db->prepare("insert into ahp_banding (id_user,id_k1,id_k2,skala) values (?,?,?,?)");
	$in = isset($_POST['s']) && is_array($_POST['s']) ? $_POST['s'] : array();
	foreach($pairs as $p){
		$key = $kr[$p[0]]['id'] . '-' . $kr[$p[1]]['id'];
		$v = isset($in[$key]) ? (int)$in[$key] : 0;
		$v = max(-8, min(8, $v));
		$ins->execute(array($uid, $kr[$p[0]]['id'], $kr[$p[1]]['id'], $v));
	}
	$st = status_siswa($db, $uid);
	if(!$st['profil']){ flash('Prioritas tersimpan. Lengkapi Data Diri agar hasil bisa dihitung.', 'warn'); redirect('profil.php'); }
	$id = jalankan_analisis($db, $uid);
	if(is_int($id)){ flash('Analisis selesai. Berikut rekomendasi prodi untukmu.'); redirect('hasil.php?id=' . $id); }
	flash($id, 'err'); redirect('dashboard.php');
}
$kriJs = array();
foreach($kr as $k){ $kriJs[] = array('id' => (int)$k['id'], 'nama' => $k['nama']); }
$judul = 'Prioritas'; $nav = 'ahp';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Prioritasmu</h1><p>Geser slider ke sisi kriteria yang menurutmu lebih penting saat memilih prodi. Di tengah berarti sama penting.</p></div></div>
<?php $langkah_aktif = 'ahp'; include 'partials/langkah.php'; ?>
<script>window.KRI = <?php echo json_encode($kriJs) ?>;</script>
<form method="post" id="ahpForm">
<?php echo csrf_field() ?>
<div class="ahp-layout">
	<div>
		<?php foreach($pairs as $idx => $p){
			$a = $kr[$p[0]]; $b = $kr[$p[1]];
			$v = isset($skala[$a['id'] . '-' . $b['id']]) ? $skala[$a['id'] . '-' . $b['id']] : 0; ?>
		<div class="pair">
			<div class="row">
				<span class="nm a"><?php echo h($a['nama']) ?></span>
				<input type="range" min="-8" max="8" step="1" value="<?php echo $v ?>" name="s[<?php echo $a['id'] . '-' . $b['id'] ?>]"
					data-i="<?php echo $p[0] ?>" data-j="<?php echo $p[1] ?>" data-a="<?php echo h($a['nama']) ?>" data-b="<?php echo h($b['nama']) ?>"
					aria-label="<?php echo h($a['nama'] . ' dibanding ' . $b['nama']) ?>">
				<span class="nm b"><?php echo h($b['nama']) ?></span>
			</div>
			<div class="read">Sama penting</div>
		</div>
		<?php } ?>
		<div class="fa" style="border:0;padding-top:0"><button type="submit" class="btn btn-p btn-lg">Simpan &amp; Lihat Rekomendasi<?php echo ico('next') ?></button></div>
	</div>
	<aside class="card live">
		<h2>Bobot prioritasmu</h2>
		<p class="muted" style="margin-bottom:16px">Diperbarui langsung saat kamu menggeser slider.</p>
		<?php foreach($kr as $i => $k){ ?>
		<div class="wrow" id="w<?php echo $i ?>"><span class="t"><?php echo h($k['nama']) ?> <span class="chip"><?php echo $k['jenis'] === 'cost' ? 'cost' : 'benefit' ?></span></span><span class="trk"><span class="bar" style="width:0"></span></span><b>0%</b></div>
		<?php } ?>
		<div class="crbox"><div><span class="muted">Rasio konsistensi (CR)</span><br><b id="crVal">0.000</b></div><span id="crBadge" class="badge b-top">Konsisten</span></div>
		<p class="muted" style="margin-top:10px">CR &le; 0,1 berarti jawabanmu konsisten. Jika di atas itu, coba tinjau lagi perbandingan yang saling bertentangan.</p>
	</aside>
</div>
</form>
<?php include 'partials/footer.php'; ?>
