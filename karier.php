<?php
require 'config.php';
require_once 'lib/karier.php';
require_role('admin');

$TAHAP_SLOT = 5;   // jumlah slot tahap pada formulir; kosongkan label untuk melewati slot yang tidak dipakai

if(is_post() && isset($_POST['hapus'])){
	csrf_check();
	$db->prepare("delete from karier_jalur where id=?")->execute(array((int)$_POST['hapus']));
	flash('Jalur karier dihapus.');
	redirect('karier.php');
}

$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';

if($aksi === 'form'){
	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	$programs = $db->query("select g.id, g.nama, r.nama as rumpun from program g join rumpun r on r.id=g.id_rumpun order by r.nama, g.nama")->fetchAll();
	$j = array('id_program' => isset($_GET['program']) ? (int)$_GET['program'] : (count($programs) ? (int)$programs[0]['id'] : 0),
		'nama' => '', 'tipe' => 'kerja', 'ringkasan' => '', 'cocok_untuk' => '', 'urutan' => 0);
	$t = array();
	for($i = 1; $i <= $TAHAP_SLOT; $i++){ $t[$i] = array('label' => '', 'peran' => '', 'gaji_min' => null, 'gaji_max' => null, 'skill_kunci' => '', 'deskripsi' => ''); }
	if($id){
		$q = $db->prepare("select * from karier_jalur where id=?"); $q->execute(array($id));
		$r = $q->fetch();
		if($r){
			$j = $r;
			$q = $db->prepare("select * from karier_tahap where id_jalur=? order by urutan, id"); $q->execute(array($id));
			foreach($q->fetchAll() as $i => $row){
				if($i >= $TAHAP_SLOT){ break; }
				$t[$i + 1] = array('label' => $row['label'], 'peran' => (string)$row['peran'], 'gaji_min' => $row['gaji_min'], 'gaji_max' => $row['gaji_max'],
					'skill_kunci' => (string)$row['skill_kunci'], 'deskripsi' => (string)$row['deskripsi']);
			}
		} else { $id = 0; }
	}
	$err = '';
	if(is_post()){
		csrf_check();
		$j['id_program'] = (int)$_POST['id_program'];
		$j['nama'] = trim($_POST['nama']);
		$j['tipe'] = isset($_POST['tipe']) ? $_POST['tipe'] : 'kerja';
		$j['ringkasan'] = trim($_POST['ringkasan']);
		$j['cocok_untuk'] = trim($_POST['cocok_untuk']);
		$j['urutan'] = (int)$_POST['urutan'];
		$pt = isset($_POST['t']) && is_array($_POST['t']) ? $_POST['t'] : array();
		for($i = 1; $i <= $TAHAP_SLOT; $i++){
			$x = isset($pt[$i]) ? $pt[$i] : array();
			$gmin = isset($x['gaji_min']) ? trim((string)$x['gaji_min']) : '';
			$gmax = isset($x['gaji_max']) ? trim((string)$x['gaji_max']) : '';
			$t[$i] = array(
				'label'       => isset($x['label']) ? trim($x['label']) : '',
				'peran'       => isset($x['peran']) ? trim($x['peran']) : '',
				'gaji_min'    => $gmin === '' ? null : (float)str_replace(',', '.', $gmin),
				'gaji_max'    => $gmax === '' ? null : (float)str_replace(',', '.', $gmax),
				'skill_kunci' => isset($x['skill_kunci']) ? trim($x['skill_kunci']) : '',
				'deskripsi'   => isset($x['deskripsi']) ? trim($x['deskripsi']) : '',
			);
		}
		if(!$j['id_program']){ $err = 'Pilih program studi.'; }
		else if(($e2 = karier_validasi($j, $t)) !== ''){ $err = $e2; }
		else {
			try{
				if($id){
					$u = $db->prepare("update karier_jalur set id_program=?, nama=?, tipe=?, ringkasan=?, cocok_untuk=?, urutan=? where id=?");
					$u->execute(array($j['id_program'], $j['nama'], $j['tipe'], $j['ringkasan'], $j['cocok_untuk'], $j['urutan'], $id));
				} else {
					$u = $db->prepare("insert into karier_jalur (id_program,nama,tipe,ringkasan,cocok_untuk,urutan) values (?,?,?,?,?,?)");
					$u->execute(array($j['id_program'], $j['nama'], $j['tipe'], $j['ringkasan'], $j['cocok_untuk'], $j['urutan']));
					$id = (int)$db->lastInsertId();
				}
				$db->prepare("delete from karier_tahap where id_jalur=?")->execute(array($id));
				$ins = $db->prepare("insert into karier_tahap (id_jalur,urutan,label,peran,gaji_min,gaji_max,deskripsi,skill_kunci) values (?,?,?,?,?,?,?,?)");
				$urut = 0;
				foreach($t as $x){
					if(trim($x['label']) === ''){ continue; }
					$urut++;
					$ins->execute(array($id, $urut, $x['label'], $x['peran'], $x['gaji_min'], $x['gaji_max'], $x['deskripsi'], $x['skill_kunci']));
				}
				flash('Jalur karier tersimpan.');
				redirect('karier.php');
			} catch(PDOException $e){
				$err = (strpos($e->getMessage(), 'uq_program_nama') !== false)
					? 'Program ini sudah punya jalur dengan nama yang sama. Gunakan nama lain.'
					: 'Gagal menyimpan: data tidak valid atau sudah ada yang sama.';
			}
		}
	}
	$tipeOpsi = karier_tipe();
	$judul = $id ? 'Edit Jalur Karier' : 'Tambah Jalur Karier'; $nav = 'karier';
	include 'partials/header.php';
	?>
	<div class="ph"><div><h1><?php echo $id ? 'Edit Jalur Karier' : 'Tambah Jalur Karier' ?></h1><p>Satu jalur = satu cabang (misalnya "Kerja Langsung"), diisi tahap demi tahap. Buat beberapa jalur untuk program yang sama agar petanya bercabang.</p></div>
		<div class="act"><a class="btn" href="karier.php"><?php echo ico('back') ?>Kembali</a></div></div>
	<?php if($err !== ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
	<?php if(!count($programs)){ ?>
	<div class="alert al-y">Belum ada program. Tambahkan dulu di menu <a href="program.php">Program</a>.</div>
	<?php } else { ?>
	<form method="post" class="card fcard">
		<?php echo csrf_field() ?>
		<div class="fg">
			<div class="fld"><label class="l" for="ip">Program studi</label>
				<select id="ip" name="id_program">
					<?php foreach($programs as $p){ ?><option value="<?php echo (int)$p['id'] ?>" <?php echo $j['id_program'] == $p['id'] ? 'selected' : '' ?>><?php echo h($p['nama']) ?> (<?php echo h($p['rumpun']) ?>)</option><?php } ?>
				</select></div>
			<div class="fld"><label class="l" for="tp">Tipe jalur</label>
				<select id="tp" name="tipe"><?php foreach($tipeOpsi as $k => $v){ ?><option value="<?php echo h($k) ?>" <?php echo $j['tipe'] === $k ? 'selected' : '' ?>><?php echo h($v[0]) ?></option><?php } ?></select></div>
			<div class="fld full"><label class="l" for="nm">Nama jalur</label><input type="text" id="nm" name="nama" value="<?php echo h($j['nama']) ?>" placeholder="mis. Kerja Langsung, Lanjut S2, Wirausaha" required autofocus></div>
			<div class="fld full"><label class="l" for="rg">Ringkasan singkat</label><input type="text" id="rg" name="ringkasan" maxlength="255" value="<?php echo h($j['ringkasan']) ?>" placeholder="satu kalimat, tampil di bawah nama jalur"></div>
			<div class="fld"><label class="l" for="ur">Urutan tampil</label><input type="number" id="ur" name="urutan" value="<?php echo (int)$j['urutan'] ?>" min="0"></div>
			<div class="fld full"><label class="l" for="cu">Cocok untuk kamu yang...</label><textarea id="cu" name="cocok_untuk" rows="2" style="width:100%"><?php echo h($j['cocok_untuk']) ?></textarea></div>
		</div>
		<h2 style="margin:26px 0 4px;font-size:16px">Tahapan karier</h2>
		<p class="muted" style="margin-bottom:14px">Isi berurutan dari tahap paling awal. Kosongkan label untuk melewati slot yang tidak dipakai. Gaji dalam juta Rupiah per bulan — perkiraan ilustratif, bukan data resmi.</p>
		<?php for($i = 1; $i <= $TAHAP_SLOT; $i++){ $x = $t[$i]; ?>
		<div class="card" style="background:#f9fafc;margin-bottom:12px;padding:16px">
			<div class="fg">
				<div class="fld"><label class="l">Tahap <?php echo $i ?>: label</label><input type="text" name="t[<?php echo $i ?>][label]" value="<?php echo h($x['label']) ?>" placeholder="mis. 0-2 tahun"></div>
				<div class="fld"><label class="l">Peran / jabatan</label><input type="text" name="t[<?php echo $i ?>][peran]" value="<?php echo h($x['peran']) ?>" placeholder="mis. Staff Analis Digital"></div>
				<div class="fld"><label class="l">Gaji min (juta/bulan)</label><input type="number" step="0.5" min="0" name="t[<?php echo $i ?>][gaji_min]" value="<?php echo ($x['gaji_min'] === null || $x['gaji_min'] === '') ? '' : h($x['gaji_min'] + 0) ?>"></div>
				<div class="fld"><label class="l">Gaji maks (juta/bulan)</label><input type="number" step="0.5" min="0" name="t[<?php echo $i ?>][gaji_max]" value="<?php echo ($x['gaji_max'] === null || $x['gaji_max'] === '') ? '' : h($x['gaji_max'] + 0) ?>"></div>
				<div class="fld full"><label class="l">Skill kunci</label><input type="text" name="t[<?php echo $i ?>][skill_kunci]" value="<?php echo h($x['skill_kunci']) ?>" placeholder="pisahkan dengan koma"></div>
				<div class="fld full"><label class="l">Deskripsi</label><textarea name="t[<?php echo $i ?>][deskripsi]" rows="2" style="width:100%"><?php echo h($x['deskripsi']) ?></textarea></div>
			</div>
		</div>
		<?php } ?>
		<div class="fa"><button type="submit" class="btn btn-p btn-lg">Simpan</button><a href="karier.php" class="btn btn-lg">Batal</a></div>
	</form>
	<?php } ?>
	<?php
	include 'partials/footer.php'; exit;
}

$rows = $db->query("select j.*, g.nama as program, r.nama as rumpun, (select count(*) from karier_tahap t where t.id_jalur=j.id) as jml_tahap
	from karier_jalur j join program g on g.id=j.id_program join rumpun r on r.id=g.id_rumpun
	order by g.nama, j.urutan, j.id")->fetchAll();
$tipeOpsi = karier_tipe();
$judul = 'Karier'; $nav = 'karier';
include 'partials/header.php';
?>
<div class="ph">
    <div>
        <h1>Simulasi Jalur Karier</h1>
        <p>
            Peta bercabang (kerja langsung / lanjut studi / wirausaha / lainnya) per program.
            Tampil ringkas pada halaman hasil siswa dan dapat dieksplorasi melalui tampilan visual interaktif.
        </p>

    </div>

    <div class="act">
        <a class="btn btn-p" href="karier.php?aksi=form">
            <?php echo ico('plus') ?>Tambah Jalur
        </a>
    </div>
</div>
        <div class="info-explore">
            <div class="info-icon">🚀</div>

            <div class="info-content">
                <strong>Eksplorasi Jalur Karier Mahasiswa</strong>
                <p>
                    Lihat bagaimana siswa mengeksplorasi prospek karier, studi lanjut,
                    maupun peluang wirausaha berdasarkan program studi yang dipilih.
                </p>
            </div>

            <a href="karier_jalur.php" target="_blank" rel="noopener noreferrer" class="btn btn-p btn-ext">
                Buka Simulasi
            </a>
        </div>
<div class="tcard"><div class="tw"><table class="t">
	<thead><tr><th>Program</th><th>Jalur</th><th>Tipe</th><th class="c">Tahap terisi</th><th class="r" width="210">Aksi</th></tr></thead>
	<tbody>
	<?php if(!count($rows)){ ?><tr><td colspan="5" class="empty">Belum ada jalur karier. Tambahkan dari tombol di atas.</td></tr><?php } ?>
	<?php foreach($rows as $r){ ?>
	<tr>
		<td><b><?php echo h($r['program']) ?></b><br><span class="muted"><?php echo h($r['rumpun']) ?></span></td>
		<td><?php echo h($r['nama']) ?><?php echo $r['ringkasan'] ? '<br><span class="muted">' . h($r['ringkasan']) . '</span>' : '' ?></td>
		<td><span class="badge <?php echo $tipeOpsi[$r['tipe']][1] ?>"><?php echo h($tipeOpsi[$r['tipe']][0]) ?></span></td>
		<td class="c"><?php echo (int)$r['jml_tahap'] ?></td>
		<td class="r"><span class="acts">
			<a class="btn btn-s btn-v" href="karier_jalur.php?nama=<?php echo urlencode($r['program']) ?>" target="_blank" rel="noopener" title="Pratinjau jalur karier di tab baru">Lihat</a>
			<a class="btn btn-s btn-w" href="karier.php?aksi=form&id=<?php echo (int)$r['id'] ?>" title="Edit"><?php echo ico('edit') ?></a>
			<form method="post" style="display:inline"><?php echo csrf_field() ?><button class="btn btn-s btn-r" name="hapus" value="<?php echo (int)$r['id'] ?>" title="Hapus" data-confirm="Hapus jalur karier ini beserta seluruh tahapnya?"><?php echo ico('trash') ?></button></form>
		</span></td>
	</tr>
	<?php } ?>
	</tbody>
</table></div></div>
<?php
$belum = $db->query("select g.id, g.nama, r.nama as rumpun from program g join rumpun r on r.id=g.id_rumpun
	where g.id not in (select id_program from karier_jalur) order by r.nama, g.nama")->fetchAll();
$totalProgram = (int)$db->query("select count(*) from program")->fetchColumn();
?>
<h2 style="font-size:16px;margin:28px 0 4px">Cakupan peta karier</h2>
<p class="muted" style="margin-bottom:12px"><?php echo $totalProgram - count($belum) ?> dari <?php echo $totalProgram ?> program sudah punya jalur karier. <?php echo count($belum) ? count($belum) . ' program belum ada petanya:' : 'Semua program sudah punya peta.' ?></p>
<?php if(count($belum)){ ?>
<div class="tcard"><div class="tw"><table class="t">
	<thead><tr><th>Program</th><th>Rumpun</th><th class="r" width="150">Aksi</th></tr></thead>
	<tbody>
	<?php foreach($belum as $p){ ?>
	<tr>
		<td><b><?php echo h($p['nama']) ?></b></td>
		<td class="muted"><?php echo h($p['rumpun']) ?></td>
		<td class="r"><a class="btn btn-s btn-p" href="karier.php?aksi=form&program=<?php echo (int)$p['id'] ?>">Tambah jalur</a></td>
	</tr>
	<?php } ?>
	</tbody>
</table></div></div>
<?php } ?>
<?php include 'partials/footer.php'; ?>
