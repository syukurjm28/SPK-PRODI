<?php
require 'config.php';
require_once 'lib/riasec.php';
require_role('siswa');
$uid = user()['id'];
$mapel  = $db->query("select * from mapel order by id")->fetchAll();
$rumpun = $db->query("select * from rumpun order by id")->fetchAll();
$nilai = array(); $minat = array();
$q = $db->prepare("select id_mapel, nilai from siswa_nilai where id_user=?"); $q->execute(array($uid));
foreach($q->fetchAll() as $r){ $nilai[$r['id_mapel']] = $r['nilai'] + 0; }
$q = $db->prepare("select id_rumpun, skor from siswa_minat where id_user=?"); $q->execute(array($uid));
foreach($q->fetchAll() as $r){ $minat[$r['id_rumpun']] = (int)$r['skor']; }
$err = '';
$wilayah = array();
foreach($db->query("select distinct provinsi from perguruan_tinggi where provinsi is not null and provinsi<>'' order by provinsi")->fetchAll() as $r){ $wilayah[] = $r['provinsi']; }
$q = $db->prepare("select pref_provinsi from users where id=?"); $q->execute(array($uid));
$pref = (string)$q->fetchColumn();
$kotaOpsi = array();
foreach($db->query("select distinct provinsi, kota from perguruan_tinggi where kota is not null and kota<>'' order by provinsi, kota")->fetchAll() as $r){ $kotaOpsi[$r['provinsi']][] = $r['kota']; }
$q = $db->prepare("select pref_kota from users where id=?"); $q->execute(array($uid));
$prefKota = (string)$q->fetchColumn();
$opsi = filter_opsi($db);
$flt = filter_siswa($db, $uid);

if(is_post()){
	csrf_check();
	$pn = isset($_POST['nilai']) && is_array($_POST['nilai']) ? $_POST['nilai'] : array();
	$pm = isset($_POST['minat']) && is_array($_POST['minat']) ? $_POST['minat'] : array();
	$ok = true;
	$pref = isset($_POST['pref_provinsi']) ? trim($_POST['pref_provinsi']) : '';
	if($pref !== '' && !in_array($pref, $wilayah)){ $pref = ''; }
	$prefKota = isset($_POST['pref_kota']) ? trim($_POST['pref_kota']) : '';
	$kotaAda = false; foreach($kotaOpsi as $ks){ if(in_array($prefKota, $ks)){ $kotaAda = true; } }
	if(!$kotaAda){ $prefKota = ''; }
	foreach($mapel as $m){
		$v = isset($pn[$m['id']]) ? str_replace(',', '.', trim($pn[$m['id']])) : '';
		if($v === '' || !is_numeric($v) || $v < 0 || $v > 100){ $ok = false; } else { $nilai[$m['id']] = (float)$v; }
	}
	foreach($rumpun as $r){
		$v = isset($pm[$r['id']]) ? (int)$pm[$r['id']] : 0;
		if($v < 1 || $v > 5){ $ok = false; } else { $minat[$r['id']] = $v; }
	}
	if(!$ok){
		$err = 'Isi semua nilai rapor (0-100) dan pilih tingkat minat (1-5) untuk setiap bidang.';
	} else {
		$a = $db->prepare("insert into siswa_nilai (id_user,id_mapel,nilai) values (?,?,?) on duplicate key update nilai=values(nilai)");
		foreach($mapel as $m){ $a->execute(array($uid, $m['id'], $nilai[$m['id']])); }
		$b = $db->prepare("insert into siswa_minat (id_user,id_rumpun,skor) values (?,?,?) on duplicate key update skor=values(skor)");
		foreach($rumpun as $r){ $b->execute(array($uid, $r['id'], $minat[$r['id']])); }
		$db->prepare("update users set pref_provinsi=?, pref_kota=? where id=?")->execute(array($pref === '' ? null : $pref, $prefKota === '' ? null : $prefKota, $uid));
		simpan_filter($db, $uid, isset($_POST['f_jenis']) ? $_POST['f_jenis'] : '', isset($_POST['f_prov']) ? $_POST['f_prov'] : array());
		flash('Profil tersimpan.');
		$st = status_siswa($db, $uid);
		if($st['tes_berikut']){ redirect($st['tes_berikut']); }   // tes wajib (minat RIASEC / kemampuan belajar) selama kriterianya aktif
		redirect($st['ahp'] ? 'hasil.php' : 'ahp.php');
	}
}
$rs = riasec_ambil($db, $uid);
$rr = $rs ? riasec_per_rumpun($db, $rs) : array();   // keselarasan RIASEC per rumpun (petunjuk saja, tidak memengaruhi hitungan)
$label = array(1 => 'Tidak tertarik', 2 => 'Kurang', 3 => 'Biasa', 4 => 'Tertarik', 5 => 'Sangat tertarik');
$judul = 'Profil'; $nav = 'profil';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Profil</h1><p>Satu halaman, sekitar 4 menit: nilai rapor, minat bidang, dan preferensi kampus. Dipakai untuk kriteria kesesuaian akademik, minat, dan lokasi.</p></div></div>
<?php $langkah_aktif = 'profil'; include 'partials/langkah.php'; ?>
<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
<?php $stP = status_siswa($db, $uid); $wajibRiasec = $stP['riasec_wajib']; ?>
<?php if(!$rs && $wajibRiasec){ ?>
<div class="al-next"><div><b>Tes minat RIASEC (wajib, sekitar 3 menit)</b><br><span>Hasilnya dipakai sebagai kriteria Kecocokan Tipe Minat dalam peringkat prodi. Setelah profil ini disimpan, kamu akan langsung diarahkan ke tes.</span></div><div><a class="btn btn-s" href="riasec.php">Ikuti tes sekarang</a></div></div>
<?php } else if(!$rs){ ?>
<div class="al-next"><div><b>Tes minat RIASEC (opsional, 3 menit)</b><br><span>Memberi petunjuk keselarasan tiap bidang di bawah dan kartu realita di halaman Hasil. Simpan profilmu dulu bila sudah mengisi, lalu kembali ke sini.</span></div><div><a class="btn btn-s" href="riasec.php">Ikuti tes</a></div></div>
<?php } ?>
<?php if($stP['belajar_wajib'] && !$stP['belajar']){ ?>
<div class="al-next"><div><b>Tes kemampuan belajar (wajib, sekitar 3 menit)</b><br><span>Hasilnya dipakai sebagai kriteria Kesesuaian Tuntutan Belajar: kemampuanmu dibandingkan dengan tuntutan tiap program (hitungan, hafalan, praktik, kreativitas).</span></div><div><a class="btn btn-s" href="belajar.php">Ikuti tes</a></div></div>
<?php } ?>
<form method="post">
	<?php echo csrf_field() ?>
	<div class="card">
		<h2>1. Nilai rapor</h2>
		<p class="muted" style="margin-bottom:18px">Isi rata-rata nilai rapor (semester 1-5) tiap mata pelajaran, skala 0-100.</p>
		<div class="nilai-grid">
			<?php foreach($mapel as $m){ ?>
			<div class="fld"><label class="l" for="n<?php echo $m['id'] ?>"><?php echo h($m['nama']) ?></label>
				<input type="number" id="n<?php echo $m['id'] ?>" name="nilai[<?php echo $m['id'] ?>]" min="0" max="100" step="0.01" value="<?php echo isset($nilai[$m['id']]) ? h($nilai[$m['id']]) : '' ?>" required></div>
			<?php } ?>
		</div>
	</div>
	<div class="card">
		<h2>2. Minat bidang studi</h2>
		<p class="muted" style="margin-bottom:8px">Seberapa tertarik kamu pada tiap bidang? (1 = tidak tertarik, 5 = sangat tertarik)</p>
		<?php if($rs && count($rr)){ ?>
		<div class="alert" style="margin:10px 0;background:#f4f6ff;color:#2f3ca3;border:1px solid #d4d9f5">Kode RIASEC-mu: <b><?php echo h($rs['kode']) ?></b>. <?php echo $wajibRiasec ? 'Kecocokan tipe minat ini ikut dihitung lewat kriteria Kecocokan Tipe Minat; petunjuk di bawah tiap bidang hanya bahan berpikir.' : 'Petunjuk di bawah tiap bidang hanya bahan berpikir dan tidak memengaruhi perhitungan.' ?> <a href="riasec.php">Ulangi tes</a></div>
		<?php } ?>
		<?php foreach($rumpun as $r){ ?>
		<div class="minat" data-lv="<?php echo isset($rr[$r['id']]) ? $rr[$r['id']]['level'] : -1 ?>">
			<div><b><?php echo h($r['nama']) ?></b><small><?php echo h($r['contoh']) ?></small>
				<?php if(isset($rr[$r['id']])){ $x = $rr[$r['id']]; ?>
				<small class="rs-hint">Tes RIASEC: <b><?php
					if($x['level'] == 2){ $n = count($x['selaras']); echo 'selaras</b> (' . h(implode(', ', array_slice($x['selaras'], 0, 3))) . ($n > 3 ? ', +' . ($n - 3) . ' lainnya' : '') . ')'; }
					elseif($x['level'] == 1){ echo 'cukup selaras</b> (paling dekat: ' . h($x['terdekat']) . ')'; }
					else { echo 'kurang selaras</b>'; }
				?></small>
				<span class="rs-warn" hidden></span>
				<?php } ?>
			</div>
			<div class="pills">
				<?php for($sk = 1; $sk <= 5; $sk++){ ?>
				<label class="pill" title="<?php echo $label[$sk] ?>"><input type="radio" name="minat[<?php echo $r['id'] ?>]" value="<?php echo $sk ?>" <?php echo (isset($minat[$r['id']]) && $minat[$r['id']] == $sk) ? 'checked' : '' ?> required><span><?php echo $sk ?></span></label>
				<?php } ?>
			</div>
		</div>
		<?php } ?>
	</div>
	<div class="card">
		<h2>3. Preferensi kampus</h2>
		<p class="muted" style="margin-bottom:14px">Wilayah pilihan hanya menambah skor Lokasi: kampus di wilayah itu mendapat nilai lebih tinggi.</p>
		<div class="fld" style="max-width:360px"><label class="l" for="pp">Wilayah kuliah</label><select id="pp" name="pref_provinsi">
			<option value="">Tidak ada preferensi</option>
			<?php foreach($wilayah as $w){ ?><option value="<?php echo h($w) ?>" <?php echo $pref === $w ? 'selected' : '' ?>><?php echo h($w) ?></option><?php } ?>
		</select></div>
		<div class="fld" style="max-width:360px;margin-top:14px"><label class="l" for="pk">Kota/kabupaten pilihan (opsional)</label>
			<select id="pk" name="pref_kota">
				<option value="">Tidak ada preferensi</option>
				<?php foreach($kotaOpsi as $pv => $ks){ ?><optgroup label="<?php echo h($pv) ?>"><?php foreach($ks as $k){ ?><option value="<?php echo h($k) ?>" <?php echo $prefKota === $k ? 'selected' : '' ?>><?php echo h($k) ?></option><?php } ?></optgroup><?php } ?>
			</select>
			<small>Kampus di kota/kabupaten ini mendapat nilai Lokasi tertinggi; kampus lain di provinsi yang sama berada di bawahnya.</small></div>
		<details class="dt" style="margin-top:18px"<?php echo (!empty($flt['jenis']) || !empty($flt['prov'])) ? ' open' : '' ?>>
			<summary>Saring kampus (opsional)</summary>
			<p class="muted" style="margin:10px 0 14px">Batasi daftar rekomendasi. Prodi di luar filter tidak ikut dihitung.</p>
			<?php include 'partials/filter_kampus.php'; ?>
		</details>
		<div class="fa"><button type="submit" class="btn btn-p btn-lg">Simpan &amp; Lanjut<?php echo ico('next') ?></button></div>
	</div>
</form>
<style>
.rs-hint{display:block;margin-top:4px}
.rs-warn{display:block;margin-top:4px;font-size:13px;color:#8a5a00;background:#fff6e0;border:1px solid #f0dca8;border-radius:8px;padding:6px 10px}
.rs-warn[hidden]{display:none}
</style>
<script>
(function(){
	var rows = document.querySelectorAll('.minat[data-lv]');
	for(var i = 0; i < rows.length; i++){
		(function(row){
			var lv = parseInt(row.getAttribute('data-lv'), 10);
			var w = row.querySelector('.rs-warn');
			if(lv < 0 || !w){ return; }
			function upd(){
				var c = row.querySelector('input[type=radio]:checked');
				var v = c ? parseInt(c.value, 10) : 0, t = '';
				if(v >= 4 && lv === 0){ t = 'Minatmu tinggi, tetapi aktivitas di bidang ini kurang sesuai dengan profil tesmu. Sebelum memutuskan, lihat kartu Realita di halaman Hasil.'; }
				else if(v > 0 && v <= 2 && lv === 2){ t = 'Profil tesmu selaras dengan bidang ini. Sudah tahu isinya? Coba lihat kartu Realita di halaman Hasil.'; }
				w.textContent = t; w.hidden = (t === '');
			}
			row.addEventListener('change', upd); upd();
		})(rows[i]);
	}
})();
</script>
<?php include 'partials/footer.php'; ?>
