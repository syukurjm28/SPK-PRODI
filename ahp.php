<?php
require 'config.php';
require_role('siswa');
$uid = user()['id'];
$kr = kriteria_list($db);
$n = count($kr);
// 'cepat' = preset + slider 1-9 per kriteria (baku); 'lanjutan' = perbandingan berpasangan AHP penuh
$mode = (isset($_GET['mode']) && $_GET['mode'] === 'lanjutan') ? 'lanjutan' : 'cepat';

// pasangan kriteria (i<j)
$pairs = array();
for($i = 0; $i < $n; $i++){ for($j = $i + 1; $j < $n; $j++){ $pairs[] = array($i, $j); } }

$skala = array();
$q = $db->prepare("select id_k1, id_k2, skala from ahp_banding where id_user=?"); $q->execute(array($uid));
foreach($q->fetchAll() as $r){ $skala[$r['id_k1'] . '-' . $r['id_k2']] = (int)$r['skala']; }

if(is_post()){
	csrf_check();
	$in = array();
	if(isset($_POST['mode']) && $_POST['mode'] === 'cepat'){
		$b = isset($_POST['b']) && is_array($_POST['b']) ? $_POST['b'] : array();
		$nil = array();
		foreach($kr as $k){ $nil[$k['id']] = max(1, min(9, isset($b[$k['id']]) ? (int)$b[$k['id']] : 5)); }
		foreach($pairs as $p){
			$a = $kr[$p[0]]['id']; $c = $kr[$p[1]]['id'];
			$in[$a . '-' . $c] = ahp_skala_dari_bobot($nil[$a], $nil[$c]);
		}
	} else {
		$in = isset($_POST['s']) && is_array($_POST['s']) ? $_POST['s'] : array();
	}
	// hapus lalu simpan dalam satu transaksi agar gangguan di tengah jalan tidak meninggalkan perbandingan yang separuh
	try {
		$db->beginTransaction();
		$del = $db->prepare("delete from ahp_banding where id_user=?"); $del->execute(array($uid));
		$ins = $db->prepare("insert into ahp_banding (id_user,id_k1,id_k2,skala) values (?,?,?,?)");
		foreach($pairs as $p){
			$key = $kr[$p[0]]['id'] . '-' . $kr[$p[1]]['id'];
			$v = isset($in[$key]) ? (int)$in[$key] : 0;
			$v = max(-8, min(8, $v));
			$ins->execute(array($uid, $kr[$p[0]]['id'], $kr[$p[1]]['id'], $v));
		}
		$db->commit();
	} catch(Exception $e){
		if($db->inTransaction()){ $db->rollBack(); }
		error_log('ahp: gagal menyimpan perbandingan: ' . $e->getMessage());
		flash('Prioritas gagal disimpan. Coba lagi.', 'err'); redirect('ahp.php');
	}
	$st = status_siswa($db, $uid);
	if(!$st['profil']){ flash('Prioritas tersimpan. Lengkapi Profil' . ($st['data_diri'] ? ' (tes yang diwajibkan)' : '') . ' agar hasil bisa dihitung.', 'warn'); redirect(($st['data_diri'] && $st['tes_berikut']) ? $st['tes_berikut'] : 'profil.php'); }
	$id = jalankan_analisis($db, $uid);
	if(is_int($id)){ flash('Analisis selesai. Berikut rekomendasi prodi untukmu.'); redirect('hasil.php?id=' . $id); }
	flash($id, 'err'); redirect('dashboard.php');
}

$kriJs = array();
foreach($kr as $k){ $kriJs[] = array('id' => (int)$k['id'], 'nama' => $k['nama']); }

// nilai awal slider mode cepat: diturunkan dari perbandingan yang pernah disimpan (bila lengkap), kalau tidak 5 semua
$awal = array();
foreach($kr as $k){ $awal[$k['id']] = 5; }
$lengkap = ($n >= 2);
foreach($pairs as $p){ if(!isset($skala[$kr[$p[0]]['id'] . '-' . $kr[$p[1]]['id']])){ $lengkap = false; } }
if($lengkap){
	$A = array_fill(0, $n, array_fill(0, $n, 1.0));
	foreach($pairs as $p){
		$v = ahp_nilai($skala[$kr[$p[0]]['id'] . '-' . $kr[$p[1]]['id']]);
		$A[$p[0]][$p[1]] = $v; $A[$p[1]][$p[0]] = 1.0 / $v;
	}
	$hw = ahp_hitung($A); $mx = max($hw['w']);
	foreach($kr as $i => $k){ $awal[$k['id']] = max(1, min(9, (int)round($hw['w'][$i] / $mx * 9))); }
}
$presetJs = array();
foreach(ahp_preset_daftar() as $key => $pr){
	$vals = array();
	foreach($kr as $k){ $vals[$k['id']] = isset($pr['w'][$k['sumber']]) ? $pr['w'][$k['sumber']] : 5; }
	$presetJs[$key] = $vals;
}

$judul = 'Prioritas'; $nav = 'ahp';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Prioritasmu</h1>
	<p><?php echo $mode === 'cepat' ? 'Pilih gaya cepat, lalu sesuaikan. Geser ke kanan bila kriteria itu makin penting bagimu.' : 'Geser slider ke sisi kriteria yang menurutmu lebih penting saat memilih prodi. Di tengah berarti sama penting.' ?></p></div>
	<div class="act"><?php if($mode === 'cepat'){ ?><a class="btn" href="ahp.php?mode=lanjutan">Mode Lanjutan</a><?php } else { ?><a class="btn" href="ahp.php">Kembali ke mode cepat</a><?php } ?></div></div>
<?php $langkah_aktif = 'ahp'; include 'partials/langkah.php'; ?>
<?php if(lokasi_tanpa_preferensi($db, $uid, $kr)){ ?>
<div class="alert al-y"><b>Wilayah kuliah belum dipilih.</b> Kriteria Lokasi Kampus baru berpengaruh bila kamu memilih wilayah atau kota di <a href="profil.php">Data Diri</a>. Sebelum itu, semua kampus dinilai sama pada Lokasi, berapa pun bobot yang kamu beri.</div>
<?php } ?>

<?php if($mode === 'cepat'){ ?>
<form method="post" id="cepatForm">
<?php echo csrf_field() ?>
<input type="hidden" name="mode" value="cepat">
<div class="ahp-layout">
	<div class="card pri-card">
		<div class="pri-head"><h2>Apa yang paling penting buatmu?</h2>
			<p class="muted">Mulai dari gaya cepat, lalu sesuaikan slider sesukamu. Skala 1 (kurang penting) sampai 9 (sangat penting).</p></div>
		<div class="chips" role="group" aria-label="Gaya cepat">
			<?php foreach(ahp_preset_daftar() as $key => $pr){ ?><button type="button" data-preset="<?php echo h($key) ?>" data-ket="<?php echo h($pr['ket']) ?>"><?php echo h($pr['nama']) ?></button><?php } ?>
		</div>
		<p class="preset-ket" id="presetKet" aria-live="polite"></p>
		<div class="slhead" aria-hidden="true"><span></span><span class="sl-ends"><span>Kurang penting</span><span>Sangat penting</span></span><span></span></div>
		<?php foreach($kr as $i => $k){ ?>
		<div class="slrow">
			<label for="b<?php echo (int)$k['id'] ?>"><span class="kn"><?php echo h($k['nama']) ?></span><span class="chip"><?php echo $k['jenis'] === 'cost' ? 'cost' : 'benefit' ?></span></label>
			<input type="range" min="1" max="9" step="1" id="b<?php echo (int)$k['id'] ?>" name="b[<?php echo (int)$k['id'] ?>]" value="<?php echo (int)$awal[$k['id']] ?>">
			<b class="sv"><?php echo (int)$awal[$k['id']] ?></b>
		</div>
		<?php } ?>
		<div class="pri-foot"><span class="muted">Rekomendasi dihitung setelah kamu menyimpan.</span><button type="submit" class="btn btn-p btn-lg">Simpan &amp; Lihat Rekomendasi<?php echo ico('next') ?></button></div>
	</div>
	<aside class="card live">
		<h2>Bobot prioritasmu</h2>
		<div class="topline" id="topLine" aria-live="polite"></div>
		<?php foreach($kr as $i => $k){ ?>
		<div class="wrow" id="w<?php echo $i ?>"><span class="t"><?php echo h($k['nama']) ?></span><span class="trk"><span class="bar" style="width:0"></span></span><b>0%</b></div>
		<?php } ?>
		<p class="muted note">Angka di atas perkiraan. Bobot akhir dihitung ulang dengan AHP saat disimpan, dan rasio konsistensinya tampil di halaman Hasil.</p>
	</aside>
</div>
</form>
<script>
(function(){
	var P = <?php echo json_encode($presetJs) ?>;
	var form = document.getElementById('cepatForm');
	var sl = Array.prototype.slice.call(form.querySelectorAll('input[type=range]'));
	var chips = Array.prototype.slice.call(form.querySelectorAll('.chips button'));
	var ket = document.getElementById('presetKet'), topLine = document.getElementById('topLine');
	var nama = sl.map(function(e){ return e.closest('.slrow').querySelector('.kn').textContent; });
	function idDari(e){ return e.name.match(/\[(\d+)\]/)[1]; }
	function cocok(k){ return sl.every(function(e){ return +e.value === (P[k][idDari(e)] || 5); }); }
	function tandai(){
		var hit = null;
		chips.forEach(function(c){ var on = cocok(c.getAttribute('data-preset')); c.classList.toggle('on', on); c.setAttribute('aria-pressed', on ? 'true' : 'false'); if(on){ hit = c; } });
		ket.textContent = hit ? hit.getAttribute('data-ket') : 'Pengaturan sendiri.';
	}
	function render(){
		var t = 0, mx = 0;
		sl.forEach(function(e){ t += +e.value; if(+e.value > mx){ mx = +e.value; } e.style.setProperty('--p', ((e.value - 1) / 8 * 100) + '%'); e.parentNode.querySelector('.sv').textContent = e.value; });
		var urut = sl.map(function(e, i){ return {i: i, v: +e.value}; }).sort(function(a, b){ return b.v - a.v; });
		var batas = urut[Math.min(2, urut.length - 1)].v;
		sl.forEach(function(e, i){
			var r = document.getElementById('w' + i), p = e.value / t * 100;
			r.querySelector('.bar').style.width = (e.value / mx * 100).toFixed(1) + '%';   // panjang bilah relatif terhadap kriteria terpenting
			r.querySelector('b').textContent = p.toFixed(1) + '%';
			r.classList.toggle('top3', +e.value >= batas && +e.value > 0 && mx !== Math.min.apply(null, sl.map(function(x){ return +x.value; })));
		});
		var semua = sl.every(function(e){ return e.value === sl[0].value; });
		topLine.innerHTML = semua ? 'Semua kriteria sama penting.' : 'Paling penting bagimu: <b>' + urut.filter(function(x){ return x.v >= batas; }).slice(0, 3).map(function(x){ return nama[x.i]; }).join(', ') + '</b>';
	}
	sl.forEach(function(e){ e.addEventListener('input', function(){ render(); tandai(); }); });
	chips.forEach(function(c){
		c.addEventListener('click', function(){
			var p = P[c.getAttribute('data-preset')];
			sl.forEach(function(e){ e.value = p[idDari(e)] || 5; });
			render(); tandai();
		});
	});
	render(); tandai();
})();
</script>
<?php } else { ?>
<script>window.KRI = <?php echo json_encode($kriJs, JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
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
<?php } ?>
<?php include 'partials/footer.php'; ?>
