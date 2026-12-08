<?php
require 'config.php';
require_role('admin');
$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';

if(is_post() && isset($_POST['hapus'])){
	csrf_check();
	$db->prepare("delete from perguruan_tinggi where id=?")->execute(array((int)$_POST['hapus']));
	flash('Perguruan tinggi dan seluruh prodinya dihapus.');
	redirect('pt.php');
}

if($aksi === 'form'){
	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	$d = array('kode_pt' => '', 'singkatan' => '', 'nama' => '', 'jenis' => 'PTN', 'kota' => '', 'provinsi' => '', 'website' => '');
	if($id){
		$q = $db->prepare("select * from perguruan_tinggi where id=?"); $q->execute(array($id));
		$r = $q->fetch();
		if($r){ $d = $r; } else { $id = 0; }
	}
	$err = '';
	if(is_post()){
		csrf_check();
		foreach(array('kode_pt', 'singkatan', 'nama', 'kota', 'provinsi', 'website') as $f){ $d[$f] = trim($_POST[$f]); }
		$d['singkatan'] = strtoupper($d['singkatan']);
		$d['jenis'] = ($_POST['jenis'] === 'PTS') ? 'PTS' : 'PTN';
		if($d['singkatan'] === '' || $d['nama'] === ''){ $err = 'Singkatan dan nama wajib diisi.'; }
		else if($d['website'] !== '' && !preg_match('#^https?://#i', $d['website'])){ $err = 'Website harus diawali http:// atau https://'; }
		else {
			try {
				if($id){
					$u = $db->prepare("update perguruan_tinggi set kode_pt=?, singkatan=?, nama=?, jenis=?, kota=?, provinsi=?, website=? where id=?");
					$u->execute(array($d['kode_pt'] === '' ? null : $d['kode_pt'], $d['singkatan'], $d['nama'], $d['jenis'], $d['kota'], $d['provinsi'], $d['website'], $id));
				} else {
					$u = $db->prepare("insert into perguruan_tinggi (kode_pt,singkatan,nama,jenis,kota,provinsi,website) values (?,?,?,?,?,?,?)");
					$u->execute(array($d['kode_pt'] === '' ? null : $d['kode_pt'], $d['singkatan'], $d['nama'], $d['jenis'], $d['kota'], $d['provinsi'], $d['website']));
				}
				flash('Perguruan tinggi tersimpan.');
				redirect('pt.php');
			} catch(PDOException $e){ $err = 'Singkatan sudah dipakai kampus lain.'; }
		}
	}
	$judul = $id ? 'Edit Kampus' : 'Tambah Kampus'; $nav = 'pt';
	include 'partials/header.php';
	?>
	<div class="ph"><div><h1><?php echo $id ? 'Edit Perguruan Tinggi' : 'Tambah Perguruan Tinggi' ?></h1></div><div class="act"><a class="btn" href="pt.php"><?php echo ico('back') ?>Kembali</a></div></div>
	<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
	<form method="post" class="card fcard">
		<?php echo csrf_field() ?>
		<div class="fg">
			<div class="fld"><label class="l" for="s">Singkatan</label><input type="text" id="s" name="singkatan" maxlength="20" value="<?php echo h($d['singkatan']) ?>" required autofocus><small>Dipakai juga pada impor CSV.</small></div>
			<div class="fld"><label class="l" for="j">Jenis</label><select id="j" name="jenis"><option value="PTN" <?php echo $d['jenis'] === 'PTN' ? 'selected' : '' ?>>PTN</option><option value="PTS" <?php echo $d['jenis'] === 'PTS' ? 'selected' : '' ?>>PTS</option></select></div>
			<div class="fld"><label class="l" for="kp">Kode PT (PDDikti)</label><input type="text" id="kp" name="kode_pt" maxlength="10" value="<?php echo h($d['kode_pt']) ?>"></div>
			<div class="fld full"><label class="l" for="n">Nama lengkap</label><input type="text" id="n" name="nama" maxlength="120" value="<?php echo h($d['nama']) ?>" required></div>
			<div class="fld"><label class="l" for="k">Kota</label><input type="text" id="k" name="kota" value="<?php echo h($d['kota']) ?>"></div>
			<div class="fld"><label class="l" for="p">Provinsi</label><input type="text" id="p" name="provinsi" value="<?php echo h($d['provinsi']) ?>"></div>
			<div class="fld full"><label class="l" for="w">Website resmi</label><input type="text" id="w" name="website" placeholder="https://..." value="<?php echo h($d['website']) ?>"></div>
		</div>
		<div class="fa"><button type="submit" class="btn btn-p btn-lg">Simpan</button><a href="pt.php" class="btn btn-lg">Batal</a></div>
	</form>
	<?php
	include 'partials/footer.php'; exit;
}

$rows = $db->query("select t.*, (select count(*) from prodi p where p.id_pt=t.id) as jml from perguruan_tinggi t order by t.jenis, t.singkatan")->fetchAll();
$judul = 'Kampus'; $nav = 'pt';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Perguruan Tinggi</h1><p>Daftar kampus yang menjadi tempat prodi ditawarkan.</p></div>
	<div class="act"><a class="btn btn-p" href="pt.php?aksi=form"><?php echo ico('plus') ?>Tambah Kampus</a></div></div>
<div class="tcard"><div class="tw"><table class="t">
	<thead><tr><th>Kampus</th><th>Jenis</th><th>Lokasi</th><th class="c">Prodi</th><th class="r" width="130">Aksi</th></tr></thead>
	<tbody>
	<?php if(!count($rows)){ ?><tr><td colspan="5" class="empty">Belum ada perguruan tinggi.</td></tr><?php } ?>
	<?php foreach($rows as $r){ ?>
	<tr>
		<td><b><?php echo h($r['singkatan']) ?></b> <span class="muted">&middot; <?php echo h($r['nama']) ?><?php echo $r['kode_pt'] ? ' &middot; ' . h($r['kode_pt']) : '' ?></span> <?php echo pddikti_tag($r['nama'], '', 'PDDikti') ?><?php if($r['website']){ ?><br><a class="muted" href="<?php echo h($r['website']) ?>" target="_blank" rel="noopener"><?php echo h($r['website']) ?></a><?php } ?></td>
		<td><span class="badge <?php echo $r['jenis'] === 'PTN' ? 'b-ok' : 'b-mid' ?>"><?php echo h($r['jenis']) ?></span></td>
		<td class="muted"><?php echo h($r['kota']) ?>, <?php echo h($r['provinsi']) ?></td>
		<td class="c"><a href="prodi.php?pt=<?php echo (int)$r['id'] ?>"><?php echo (int)$r['jml'] ?></a></td>
		<td class="r"><span class="acts">
			<a class="btn btn-s btn-w" href="pt.php?aksi=form&id=<?php echo (int)$r['id'] ?>" title="Edit"><?php echo ico('edit') ?></a>
			<form method="post" style="display:inline"><?php echo csrf_field() ?><button class="btn btn-s btn-r" name="hapus" value="<?php echo (int)$r['id'] ?>" title="Hapus" data-confirm="Hapus kampus ini beserta semua prodinya?"><?php echo ico('trash') ?></button></form>
		</span></td>
	</tr>
	<?php } ?>
	</tbody>
</table></div></div>
<?php include 'partials/footer.php'; ?>
