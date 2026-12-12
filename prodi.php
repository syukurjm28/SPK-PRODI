<?php
require 'config.php';
require_role('admin');
require_once __DIR__ . '/lib/skala.php';
$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';
$pts = $db->query("select id, singkatan, nama from perguruan_tinggi order by singkatan")->fetchAll();
$progs = $db->query("select id, nama from program order by nama")->fetchAll();
$AKR = array('', 'Unggul', 'Terakreditasi Unggul', 'A', 'Baik Sekali', 'B', 'Baik', 'C', 'Terakreditasi', 'Terakreditasi Pertama', 'Terakreditasi Sementara', 'Belum Terakreditasi');

if(is_post() && isset($_POST['hapus'])){
	csrf_check();
	$db->prepare("delete from prodi where id=?")->execute(array((int)$_POST['hapus']));
	flash('Prodi dihapus.');
	redirect('prodi.php');
}

if($aksi === 'form'){
	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	$d = array('id_pt' => isset($_GET['pt']) ? (int)$_GET['pt'] : 0, 'id_program' => 0, 'nama_resmi' => '', 'akreditasi' => '', 'akr_sk' => '', 'akr_kadaluarsa' => '', 'biaya' => '', 'daya_tampung' => '', 'peminat' => '', 'periode' => '', 'sumber' => '');
	$kv = array();
	if($id){
		$q = $db->prepare("select * from prodi where id=?"); $q->execute(array($id));
		$r = $q->fetch();
		if($r){ $d = $r; } else { $id = 0; }
		$q = $db->prepare("select id_kriteria, nilai from prodi_nilai where id_prodi=?"); $q->execute(array($id));
		foreach($q->fetchAll() as $x){ $kv[$x['id_kriteria']] = $x['nilai'] + 0; }
	}
	$kustom = $db->query("select * from kriteria where sumber='kustom' order by id")->fetchAll();
	$err = '';
	if(is_post()){
		csrf_check();
		$d['id_pt'] = (int)$_POST['id_pt']; $d['id_program'] = (int)$_POST['id_program'];
		$d['nama_resmi'] = trim($_POST['nama_resmi']); $d['akreditasi'] = trim($_POST['akreditasi']);
		$d['biaya'] = trim($_POST['biaya']); $d['daya_tampung'] = trim($_POST['daya_tampung']); $d['peminat'] = trim($_POST['peminat']);
		$d['periode'] = trim($_POST['periode']); $d['sumber'] = trim($_POST['sumber']);
		$d['akr_sk'] = trim($_POST['akr_sk']); $d['akr_kadaluarsa'] = trim($_POST['akr_kadaluarsa']);
		if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['akr_kadaluarsa'])){ $d['akr_kadaluarsa'] = ''; }
		$nv = isset($_POST['kv']) && is_array($_POST['kv']) ? $_POST['kv'] : array();
		foreach($kustom as $k){ if(isset($nv[$k['id']]) && trim($nv[$k['id']]) !== ''){ $kv[$k['id']] = (float)str_replace(',', '.', $nv[$k['id']]); } else { unset($kv[$k['id']]); } }
		$i = function($v){ return $v === '' ? null : max(0, (int)$v); };
		$biaya = $d['biaya'] === '' ? null : max(1, min(5, (int)$d['biaya']));
		if(!$d['id_pt'] || !$d['id_program']){ $err = 'Pilih perguruan tinggi dan program.'; }
		else if(!in_array($d['akreditasi'], $AKR)){ $err = 'Akreditasi tidak valid.'; }
		else {
			try {
				$vals = array($d['id_pt'], $d['id_program'], $d['nama_resmi'] === '' ? null : $d['nama_resmi'], $d['akreditasi'] === '' ? null : $d['akreditasi'],
					$biaya, $i($d['daya_tampung']), $i($d['peminat']), $d['periode'] === '' ? null : $d['periode'], $d['sumber'] === '' ? null : $d['sumber'],
					$d['akr_sk'] === '' ? null : $d['akr_sk'], $d['akr_kadaluarsa'] === '' ? null : $d['akr_kadaluarsa']);
				if($id){
					$u = $db->prepare("update prodi set id_pt=?, id_program=?, nama_resmi=?, akreditasi=?, biaya=?, daya_tampung=?, peminat=?, periode=?, sumber=?, akr_sk=?, akr_kadaluarsa=? where id=?");
					$u->execute(array_merge($vals, array($id)));
				} else {
					$u = $db->prepare("insert into prodi (id_pt,id_program,nama_resmi,akreditasi,biaya,daya_tampung,peminat,periode,sumber,akr_sk,akr_kadaluarsa) values (?,?,?,?,?,?,?,?,?,?,?)");
					$u->execute($vals);
					$id = (int)$db->lastInsertId();
				}
				$db->prepare("delete from prodi_nilai where id_prodi=?")->execute(array($id));
				$ins = $db->prepare("insert into prodi_nilai (id_prodi,id_kriteria,nilai) values (?,?,?)");
				foreach($kustom as $k){ if(isset($kv[$k['id']])){ $ins->execute(array($id, $k['id'], $kv[$k['id']])); } }
				flash('Prodi tersimpan.');
				redirect('prodi.php?pt=' . $d['id_pt']);
			} catch(PDOException $e){ $err = 'Program ini sudah terdaftar pada kampus tersebut.'; }
		}
	}
	$judul = $id ? 'Edit Prodi' : 'Tambah Prodi'; $nav = 'prodi';
	include 'partials/header.php';
	?>
	<div class="ph"><div><h1><?php echo $id ? 'Edit Prodi' : 'Tambah Prodi' ?></h1><p>Penawaran sebuah program di satu perguruan tinggi. Kolom kosong memakai nilai baseline program.</p></div>
		<div class="act"><a class="btn" href="prodi.php"><?php echo ico('back') ?>Kembali</a></div></div>
	<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
	<form method="post" class="card fcard">
		<?php echo csrf_field() ?>
		<div class="fg">
			<div class="fld"><label class="l" for="pt">Perguruan tinggi</label>
				<select id="pt" name="id_pt" required><option value="">Pilih kampus</option><?php foreach($pts as $t){ ?><option value="<?php echo (int)$t['id'] ?>" <?php echo $d['id_pt'] == $t['id'] ? 'selected' : '' ?>><?php echo h($t['singkatan'] . ' - ' . $t['nama']) ?></option><?php } ?></select></div>
			<div class="fld"><label class="l" for="pg">Program</label>
				<select id="pg" name="id_program" required><option value="">Pilih program</option><?php foreach($progs as $g){ ?><option value="<?php echo (int)$g['id'] ?>" <?php echo $d['id_program'] == $g['id'] ? 'selected' : '' ?>><?php echo h($g['nama']) ?></option><?php } ?></select></div>
			<div class="fld"><label class="l" for="nr">Nama resmi di kampus</label><input type="text" id="nr" name="nama_resmi" maxlength="100" placeholder="Kosongkan bila sama dengan program" value="<?php echo h($d['nama_resmi']) ?>"></div>
			<div class="fld"><label class="l" for="ak">Akreditasi</label>
				<select id="ak" name="akreditasi"><?php foreach($AKR as $a){ ?><option value="<?php echo h($a) ?>" <?php echo (string)$d['akreditasi'] === $a ? 'selected' : '' ?>><?php echo $a === '' ? '(belum diisi)' : h($a) ?></option><?php } ?></select></div>
			<div class="fld"><label class="l" for="as">Nomor SK akreditasi</label><input type="text" id="as" name="akr_sk" maxlength="120" value="<?php echo h($d['akr_sk']) ?>"></div>
			<div class="fld"><label class="l" for="ae">Akreditasi berlaku sampai</label><input type="date" id="ae" name="akr_kadaluarsa" value="<?php echo h($d['akr_kadaluarsa']) ?>"><small>SK yang sudah kedaluwarsa dianggap belum diketahui saat analisis.</small></div>
			<div class="fld"><label class="l" for="dt">Daya tampung (SNBT)</label><input type="number" id="dt" name="daya_tampung" min="0" value="<?php echo h($d['daya_tampung']) ?>"></div>
			<div class="fld"><label class="l" for="pm">Jumlah peminat</label><input type="number" id="pm" name="peminat" min="0" value="<?php echo h($d['peminat']) ?>"><small>Jika daya tampung dan peminat terisi, C6 dihitung dari rasionya.</small></div>
			<div class="fld"><label class="l" for="bi">Biaya (1-5), timpa baseline</label>
				<select id="bi" name="biaya"><option value="">(pakai baseline program)</option><?php for($n = 1; $n <= 5; $n++){ ?><option value="<?php echo $n ?>" <?php echo (string)$d['biaya'] === (string)$n ? 'selected' : '' ?>><?php echo $n ?></option><?php } ?></select><small class="skala-live" id="sk_bi"></small>
				<script>
				(function(){
					var T = <?php $ska = skala_ambil($db); echo json_encode($ska['teks']['biaya']) ?>, s = document.getElementById('bi'), o = document.getElementById('sk_bi');
					function tampil(){ o.textContent = s.value === '' ? 'Memakai nilai baseline dari program.' : (T[s.value] ? s.value + ' = ' + T[s.value] : ''); }
					s.addEventListener('change', tampil); tampil();
				})();
				</script></div>
			<div class="fld"><label class="l" for="pr">Periode data</label><input type="text" id="pr" name="periode" maxlength="50" placeholder="Contoh: SNBT 2026 (peminat 2025)" value="<?php echo h($d['periode']) ?>"></div>
			<div class="fld full"><label class="l" for="sm">Sumber data</label><input type="text" id="sm" name="sumber" maxlength="255" placeholder="Contoh: SNPMB, situs resmi kampus" value="<?php echo h($d['sumber']) ?>"></div>
		</div>
		<?php if(count($kustom)){ ?>
		<h2 style="margin:26px 0 4px;font-size:16px">Nilai kriteria kustom</h2>
		<p class="muted" style="margin-bottom:14px">Kolom kosong diisi rata-rata seluruh prodi saat analisis.</p>
		<div class="fg">
			<?php foreach($kustom as $k){ ?>
			<div class="fld"><label class="l" for="k<?php echo (int)$k['id'] ?>"><?php echo h($k['kode'] . ' ' . $k['nama']) ?> <span class="chip"><?php echo h($k['jenis']) ?></span><?php echo $k['aktif'] ? '' : ' <span class="chip">nonaktif</span>' ?></label>
				<input type="number" step="any" min="0" id="k<?php echo (int)$k['id'] ?>" name="kv[<?php echo (int)$k['id'] ?>]" value="<?php echo isset($kv[$k['id']]) ? h($kv[$k['id']]) : '' ?>"></div>
			<?php } ?>
		</div>
		<?php } ?>
		<div class="fa"><button type="submit" class="btn btn-p btn-lg">Simpan</button><a href="prodi.php" class="btn btn-lg">Batal</a></div>
	</form>
	<?php
	include 'partials/footer.php'; exit;
}

// ---- daftar dengan filter ----
$fpt = isset($_GET['pt']) ? (int)$_GET['pt'] : 0;
$fq = isset($_GET['q']) ? trim($_GET['q']) : '';
$sql = "select p.*, g.nama as program, t.singkatan, t.nama as pt_nama from prodi p join program g on g.id=p.id_program join perguruan_tinggi t on t.id=p.id_pt where 1=1";
$par = array();
if($fpt){ $sql .= " and p.id_pt=?"; $par[] = $fpt; }
if($fq !== ''){ $sql .= " and (g.nama like ? or p.nama_resmi like ?)"; $par[] = '%' . $fq . '%'; $par[] = '%' . $fq . '%'; }
$sql .= " order by t.singkatan, g.nama limit 300";
$st = $db->prepare($sql); $st->execute($par);
$rows = $st->fetchAll();
$total = (int)$db->query("select count(*) from prodi")->fetchColumn();
$jResmi = (int)$db->query("select count(*) from prodi where peminat>0 and daya_tampung>0")->fetchColumn();
$judul = 'Prodi'; $nav = 'prodi';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Prodi per Kampus</h1><p><?php echo $total ?> penawaran prodi, <?php echo $jResmi ?> di antaranya memiliki data peminat dan daya tampung resmi.</p></div>
	<div class="act"><a class="btn" href="verifikasi.php">Verifikasi PDDikti</a><a class="btn" href="impor.php">Impor CSV</a><a class="btn btn-p" href="prodi.php?aksi=form<?php echo $fpt ? '&pt=' . $fpt : '' ?>"><?php echo ico('plus') ?>Tambah Prodi</a></div></div>
<form method="get" class="tbar" style="background:var(--card);border:1px solid var(--line);border-radius:16px;margin-bottom:16px;gap:10px">
	<div class="fld" style="min-width:220px"><select name="pt" onchange="this.form.submit()"><option value="0">Semua kampus</option><?php foreach($pts as $t){ ?><option value="<?php echo (int)$t['id'] ?>" <?php echo $fpt == $t['id'] ? 'selected' : '' ?>><?php echo h($t['singkatan']) ?></option><?php } ?></select></div>
	<div class="fld" style="flex:1;min-width:200px"><input type="text" name="q" placeholder="Cari program..." value="<?php echo h($fq) ?>"></div>
	<button class="btn">Cari</button>
</form>
<div class="tcard"><div class="tw"><table class="t">
	<thead><tr><th>Prodi</th><th>Kampus</th><th class="r">Daya tampung</th><th class="r">Peminat</th><th class="r">Rasio</th><th>Akreditasi</th><th>PDDikti</th><th>Data</th><th class="r" width="110">Aksi</th></tr></thead>
	<tbody>
	<?php if(!count($rows)){ ?><tr><td colspan="9" class="empty">Tidak ada prodi yang cocok.</td></tr><?php } ?>
	<?php foreach($rows as $r){ $ada = ($r['peminat'] > 0 && $r['daya_tampung'] > 0); ?>
	<tr>
		<td><b><?php echo h($r['nama_resmi'] ? $r['nama_resmi'] : $r['program']) ?></b><?php if($r['nama_resmi']){ ?><br><span class="muted"><?php echo h($r['program']) ?></span><?php } ?></td>
		<td><?php echo h($r['singkatan']) ?></td>
		<td class="r"><?php echo $r['daya_tampung'] !== null ? (int)$r['daya_tampung'] : '-' ?></td>
		<td class="r"><?php echo $r['peminat'] !== null ? number_format($r['peminat'], 0, ',', '.') : '-' ?></td>
		<td class="r"><?php echo $ada ? number_format($r['peminat'] / $r['daya_tampung'], 1, ',', '.') . ' : 1' : '-' ?></td>
		<td><?php echo badge_akr($r['akreditasi'], akreditasi_kedaluwarsa($r['akr_kadaluarsa'])) ?></td>
		<td><?php echo pddikti_tag($r['nama_resmi'] ? $r['nama_resmi'] : $r['program'], $r['pt_nama'], 'Buka') ?><br><span class="muted" style="font-size:12px"><?php echo $r['pddikti_cek'] ? 'dicek ' . h(date('d-m-Y', strtotime($r['pddikti_cek']))) : 'belum dicek' ?></span></td>
		<td><span class="badge <?php echo $ada ? 'b-top' : 'b-mid' ?>" title="<?php echo h($r['periode']) ?>"><?php echo $ada ? 'Resmi' : 'Estimasi' ?></span></td>
		<td class="r"><span class="acts">
			<a class="btn btn-s btn-w" href="prodi.php?aksi=form&id=<?php echo (int)$r['id'] ?>" title="Edit"><?php echo ico('edit') ?></a>
			<form method="post" style="display:inline"><?php echo csrf_field() ?><button class="btn btn-s btn-r" name="hapus" value="<?php echo (int)$r['id'] ?>" title="Hapus" data-confirm="Hapus prodi ini?"><?php echo ico('trash') ?></button></form>
		</span></td>
	</tr>
	<?php } ?>
	</tbody>
</table></div></div>
<?php if(count($rows) >= 300){ ?><p class="muted">Menampilkan 300 baris pertama. Gunakan filter untuk mempersempit.</p><?php } ?>
<?php include 'partials/footer.php'; ?>
