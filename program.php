<?php
require 'config.php';
require_once 'lib/riasec.php';
require_role('admin');
require_once __DIR__ . '/lib/skala.php';
$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';
$rumpun = $db->query("select * from rumpun order by id")->fetchAll();
$mapel  = $db->query("select * from mapel order by id")->fetchAll();

if(is_post() && isset($_POST['hapus'])){
	csrf_check();
	try{ $db->prepare("delete from program_realita where id_program=?")->execute(array((int)$_POST['hapus'])); } catch(Exception $e){}
	$db->prepare("delete from program where id=?")->execute(array((int)$_POST['hapus']));
	flash('Program dihapus beserta seluruh prodi yang memakainya.');
	redirect('program.php');
}

if($aksi === 'form'){
	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	$d = array('nama' => '', 'id_rumpun' => 1, 'deskripsi' => '', 'prospek' => 3, 'gaji' => 3, 'biaya' => 3, 'persaingan' => 20);
	$bm = array();
	if($id){
		$q = $db->prepare("select * from program where id=?"); $q->execute(array($id));
		$r = $q->fetch();
		if($r){ $d = $r; } else { $id = 0; }
		$q = $db->prepare("select id_mapel, bobot from program_mapel where id_program=?"); $q->execute(array($id));
		foreach($q->fetchAll() as $x){ $bm[$x['id_mapel']] = (int)$x['bobot']; }
	}
	// konten gambaran kuliah & realita (tabel program_realita; bagian ini disembunyikan bila belum dimigrasi)
	$rlf = array_keys(realita_kolom());
	$rl = array('riasec' => '');
	foreach($rlf as $f){ $rl[$f] = ''; }
	$rlOk = true;
	try{ $rlOk = ($db->query("select 1 from program_realita limit 1") !== false); } catch(Exception $e){ $rlOk = false; }
	if($id && $rlOk){
		try{
			$q = $db->prepare("select * from program_realita where id_program=?"); $q->execute(array($id));
			$x = $q->fetch();
			if($x){ $rl['riasec'] = $x['riasec']; foreach($rlf as $f){ $rl[$f] = $x[$f]; } }
		} catch(Exception $e){}
	}
	$rlIsi = false;
	$err = '';
	if(is_post()){
		csrf_check();
		$d['nama'] = trim($_POST['nama']);
		$d['id_rumpun'] = (int)$_POST['id_rumpun'];
		$d['deskripsi'] = trim($_POST['deskripsi']);
		foreach(array('prospek', 'gaji', 'biaya') as $f){ $d[$f] = max(1, min(5, (int)$_POST[$f])); }
		$d['persaingan'] = max(0.1, min(500, (float)str_replace(',', '.', $_POST['persaingan'])));
		$pb = isset($_POST['bm']) && is_array($_POST['bm']) ? $_POST['bm'] : array();
		foreach($mapel as $m){ $bm[$m['id']] = isset($pb[$m['id']]) ? max(0, min(5, (int)$pb[$m['id']])) : 0; }
		$rl['riasec'] = strtoupper(trim(isset($_POST['riasec']) ? (string)$_POST['riasec'] : ''));
		foreach($rlf as $f){ $rl[$f] = trim(isset($_POST['rl_' . $f]) ? (string)$_POST['rl_' . $f] : ''); }
		$rlIsi = ($rl['riasec'] !== '');
		foreach($rlf as $f){ if($rl[$f] !== ''){ $rlIsi = true; } }
		if($d['nama'] === ''){ $err = 'Nama program wajib diisi.'; }
		else if(array_sum($bm) == 0){ $err = 'Beri bobot minimal satu mata pelajaran pendukung.'; }
		else if($rlOk && $rlIsi && ($e2 = realita_validasi($rl)) !== ''){ $err = $e2; }
		else {
			if($id){
				$u = $db->prepare("update program set nama=?, id_rumpun=?, deskripsi=?, prospek=?, gaji=?, biaya=?, persaingan=? where id=?");
				$u->execute(array($d['nama'], $d['id_rumpun'], $d['deskripsi'], $d['prospek'], $d['gaji'], $d['biaya'], $d['persaingan'], $id));
			} else {
				$u = $db->prepare("insert into program (nama,id_rumpun,deskripsi,prospek,gaji,biaya,persaingan) values (?,?,?,?,?,?,?)");
				$u->execute(array($d['nama'], $d['id_rumpun'], $d['deskripsi'], $d['prospek'], $d['gaji'], $d['biaya'], $d['persaingan']));
				$id = (int)$db->lastInsertId();
			}
			$db->prepare("delete from program_mapel where id_program=?")->execute(array($id));
			$ins = $db->prepare("insert into program_mapel (id_program,id_mapel,bobot) values (?,?,?)");
			foreach($bm as $mid => $b){ if($b > 0){ $ins->execute(array($id, $mid, $b)); } }
			if($rlOk){
				$db->prepare("delete from program_realita where id_program=?")->execute(array($id));
				if($rlIsi){
					$db->prepare("replace into program_realita (nama_program, id_program, riasec, gambaran, realita, mitos, cocok_jika, kurang_cocok, karier) values (?,?,?,?,?,?,?,?,?)")
						->execute(array($d['nama'], $id, $rl['riasec'], $rl['gambaran'], $rl['realita'], $rl['mitos'], $rl['cocok_jika'], $rl['kurang_cocok'], $rl['karier']));
				}
			}
			flash('Program tersimpan.');
			redirect('program.php');
		}
	}
	$skala = array('prospek' => array('Prospek kerja (C3)', '1 = rendah, 5 = sangat tinggi'), 'gaji' => array('Potensi penghasilan (C4)', '1 = rendah, 5 = sangat tinggi'),
		'biaya' => array('Biaya kuliah baseline (C5)', '1 = murah, 5 = mahal. Dapat ditimpa per prodi.'));
	$ska = skala_ambil($db);   // patokan skala 1-5 (menu Patokan Skala)
	$judul = $id ? 'Edit Program' : 'Tambah Program'; $nav = 'program';
	include 'partials/header.php';
	?>
	<div class="ph"><div><h1><?php echo $id ? 'Edit Program' : 'Tambah Program' ?></h1><p>Program adalah bidang studi umum. Atribut ini berlaku untuk semua kampus yang menawarkannya.</p></div>
		<div class="act"><a class="btn btn-v" href="skala.php" target="_blank" rel="noopener">Patokan skala</a><a class="btn" href="program.php"><?php echo ico('back') ?>Kembali</a></div></div>
	<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
	<form method="post" class="card fcard">
		<?php echo csrf_field() ?>
		<div class="fg">
			<div class="fld full"><label class="l" for="nama">Nama program</label><input type="text" id="nama" name="nama" value="<?php echo h($d['nama']) ?>" required autofocus></div>
			<div class="fld"><label class="l" for="r">Rumpun bidang</label>
				<select id="r" name="id_rumpun"><?php foreach($rumpun as $r){ ?><option value="<?php echo (int)$r['id'] ?>" <?php echo $d['id_rumpun'] == $r['id'] ? 'selected' : '' ?>><?php echo h($r['nama']) ?></option><?php } ?></select>
				<small>Dicocokkan dengan minat siswa.</small></div>
			<div class="fld"><label class="l" for="ds">Deskripsi singkat</label><input type="text" id="ds" name="deskripsi" maxlength="250" value="<?php echo h($d['deskripsi']) ?>"></div>
			<?php foreach($skala as $f => $s){ ?>
			<div class="fld"><label class="l" for="<?php echo $f ?>"><?php echo $s[0] ?></label>
				<select id="<?php echo $f ?>" name="<?php echo $f ?>"><?php for($i = 1; $i <= 5; $i++){ ?><option value="<?php echo $i ?>" <?php echo $d[$f] == $i ? 'selected' : '' ?>><?php echo $i ?></option><?php } ?></select>
				<small><?php echo $s[1] ?></small><small class="skala-live" id="sk_<?php echo $f ?>"></small></div>
			<?php } ?>
			<div class="fld"><label class="l" for="ps">Persaingan baseline (C6)</label><input type="number" id="ps" name="persaingan" min="0.1" max="500" step="0.1" value="<?php echo h($d['persaingan'] + 0) ?>">
				<small>Perkiraan peminat per kursi. Dipakai bila prodi belum punya data peminat dan daya tampung.</small></div>
		</div>
		<h2 style="margin:26px 0 4px;font-size:16px">Relevansi mata pelajaran (0-5)</h2>
		<p class="muted" style="margin-bottom:14px">0 = tidak relevan, 5 = sangat menentukan keberhasilan di program ini.</p>
		<div class="nilai-grid">
			<?php foreach($mapel as $m){ ?>
			<div class="fld"><label class="l" for="m<?php echo $m['id'] ?>"><?php echo h($m['nama']) ?></label>
				<select id="m<?php echo $m['id'] ?>" name="bm[<?php echo $m['id'] ?>]"><?php for($i = 0; $i <= 5; $i++){ ?><option value="<?php echo $i ?>" <?php echo (isset($bm[$m['id']]) ? $bm[$m['id']] : 0) == $i ? 'selected' : '' ?>><?php echo $i ?></option><?php } ?></select></div>
			<?php } ?>
		</div>
		<?php if($rlOk){ ?>
		<h2 style="margin:26px 0 4px;font-size:16px">Gambaran kuliah &amp; realita</h2>
		<p class="muted" style="margin-bottom:14px">Tampil sebagai kartu Realita di halaman Hasil siswa dan di PDF. Kosongkan semua bagian ini bila belum ingin diisi; bila diisi, semua kolom wajib terisi. Tulis sebagai panduan umum, bukan klaim resmi.</p>
		<div class="fg">
			<div class="fld"><label class="l" for="riasec">Kode RIASEC (3 huruf)</label><input type="text" id="riasec" name="riasec" maxlength="3" pattern="[RIASECriasec]{3}" style="text-transform:uppercase" placeholder="mis. IRC" value="<?php echo h($rl['riasec']) ?>">
				<small>Tiga huruf berbeda dari R, I, A, S, E, C; yang paling dominan di depan.</small></div>
			<?php foreach(realita_kolom() as $f => $jd){ ?>
			<div class="fld full"><label class="l" for="rl_<?php echo $f ?>"><?php echo h($jd) ?></label><textarea id="rl_<?php echo $f ?>" name="rl_<?php echo $f ?>" rows="3" style="width:100%"><?php echo h($rl[$f]) ?></textarea></div>
			<?php } ?>
		</div>
		<?php } ?>
		<div class="fa"><button type="submit" class="btn btn-p btn-lg">Simpan</button><a href="program.php" class="btn btn-lg">Batal</a></div>
	</form>
	<script>
	(function(){
		var T = <?php echo json_encode($ska['teks']) ?>;
		['prospek', 'gaji', 'biaya'].forEach(function(f){
			var s = document.getElementById(f), o = document.getElementById('sk_' + f);
			if(!s || !o){ return; }
			function tampil(){ o.textContent = (T[f] && T[f][s.value]) ? s.value + ' = ' + T[f][s.value] : ''; }
			s.addEventListener('change', tampil); tampil();
		});
	})();
	</script>
	<?php
	include 'partials/footer.php'; exit;
}

$rows = $db->query("select g.*, r.nama as rumpun, (select count(*) from prodi p where p.id_program=g.id) as jml
	from program g join rumpun r on r.id=g.id_rumpun order by r.id, g.nama")->fetchAll();
$pm = array();
foreach($db->query("select pm.id_program, m.nama from program_mapel pm join mapel m on m.id=pm.id_mapel where pm.bobot>=4 order by pm.bobot desc")->fetchAll() as $x){ $pm[$x['id_program']][] = $x['nama']; }
$rlMap = array();
try{ foreach($db->query("select id_program, riasec from program_realita")->fetchAll() as $x){ $rlMap[(int)$x['id_program']] = $x['riasec']; } } catch(Exception $e){}
$judul = 'Program'; $nav = 'program';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Program Studi (Master)</h1><p>Atribut bersama tiap bidang studi. Penawaran di kampus tertentu diatur pada menu Prodi.</p></div>
	<div class="act"><a class="btn btn-p" href="program.php?aksi=form"><?php echo ico('plus') ?>Tambah Program</a></div></div>
<div class="tcard"><div class="tw"><table class="t">
	<thead><tr><th>Program</th><th>Rumpun</th><th class="c" title="Prospek kerja">C3</th><th class="c" title="Potensi penghasilan">C4</th><th class="c" title="Biaya baseline">C5</th><th class="c" title="Peminat per kursi baseline">C6</th><th class="c" title="Kode RIASEC (konten realita)">RIASEC</th><th>Mapel kunci</th><th class="c">Prodi</th><th class="r" width="110">Aksi</th></tr></thead>
	<tbody>
	<?php if(!count($rows)){ ?><tr><td colspan="10" class="empty">Belum ada program.</td></tr><?php } ?>
	<?php foreach($rows as $r){ ?>
	<tr>
		<td><b><?php echo h($r['nama']) ?></b></td>
		<td class="muted"><?php echo h($r['rumpun']) ?></td>
		<td class="c"><?php echo (int)$r['prospek'] ?></td><td class="c"><?php echo (int)$r['gaji'] ?></td><td class="c"><?php echo (int)$r['biaya'] ?></td><td class="c"><?php echo h($r['persaingan'] + 0) ?></td>
		<td class="c"><?php echo isset($rlMap[(int)$r['id']]) ? '<span class="chip">' . h($rlMap[(int)$r['id']]) . '</span>' : '<span class="muted" title="Konten realita belum diisi">-</span>' ?></td>
		<td><?php if(isset($pm[$r['id']])){ foreach($pm[$r['id']] as $n){ echo '<span class="chip">' . h($n) . '</span>'; } } ?></td>
		<td class="c"><?php echo (int)$r['jml'] ?></td>
		<td class="r"><span class="acts">
			<a class="btn btn-s btn-w" href="program.php?aksi=form&id=<?php echo (int)$r['id'] ?>" title="Edit"><?php echo ico('edit') ?></a>
			<form method="post" style="display:inline"><?php echo csrf_field() ?><button class="btn btn-s btn-r" name="hapus" value="<?php echo (int)$r['id'] ?>" title="Hapus" data-confirm="Hapus program ini beserta semua prodi di kampus-kampus?"><?php echo ico('trash') ?></button></form>
		</span></td>
	</tr>
	<?php } ?>
	</tbody>
</table></div></div>
<?php include 'partials/footer.php'; ?>
