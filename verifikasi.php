<?php
require 'config.php';
require_role('admin');

$AKR = array('', 'Unggul', 'Terakreditasi Unggul', 'A', 'Baik Sekali', 'B', 'Baik', 'C', 'Terakreditasi', 'Terakreditasi Pertama', 'Terakreditasi Sementara', 'Belum Terakreditasi');
$STATUS = array('butuh' => 'Perlu diverifikasi', 'belum' => 'Belum pernah dicek', 'kedaluwarsa' => 'SK kedaluwarsa', 'sudah' => 'Sudah diverifikasi', 'semua' => 'Semua');

$fpt = isset($_GET['pt']) ? (int)$_GET['pt'] : 0;
$fs  = isset($_GET['s']) && isset($STATUS[$_GET['s']]) ? $_GET['s'] : 'butuh';
$fq  = isset($_GET['q']) ? trim($_GET['q']) : '';
$page = max(1, isset($_GET['p']) ? (int)$_GET['p'] : 1);
$per = 20;
$qs = function($extra = array()) use (&$fpt, &$fs, &$fq, &$page){
	return 'verifikasi.php?' . http_build_query(array_merge(array('pt' => $fpt ?: '', 's' => $fs, 'q' => $fq, 'p' => $page), $extra));
};

// ---- simpan / tandai ----
if(is_post()){
	csrf_check();
	$id = (int)$_POST['id'];
	$fpt = (int)$_POST['pt']; $fs = isset($STATUS[$_POST['s']]) ? $_POST['s'] : 'butuh'; $fq = trim($_POST['q']); $page = max(1, (int)$_POST['p']);
	if(isset($_POST['tandai'])){
		$db->prepare("update prodi set pddikti_cek=curdate() where id=?")->execute(array($id));
		flash('Prodi ditandai sudah dicocokkan dengan PDDikti.');
	} else if(isset($_POST['simpan'])){
		$ak = trim($_POST['akreditasi']);
		$sk = trim($_POST['akr_sk']);
		$kd = trim($_POST['akr_kadaluarsa']);
		if(!in_array($ak, $AKR)){ flash('Akreditasi tidak valid.', 'err'); redirect($qs()); }
		if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $kd)){ $kd = ''; }
		$db->prepare("update prodi set akreditasi=?, akr_sk=?, akr_kadaluarsa=?, pddikti_cek=curdate() where id=?")
			->execute(array($ak === '' ? null : $ak, $sk === '' ? null : substr($sk, 0, 120), $kd === '' ? null : $kd, $id));
		flash('Data akreditasi diperbarui dan ditandai terverifikasi.');
	}
	redirect($qs());
}

// ---- kueri ----
$where = "1=1"; $par = array();
if($fpt){ $where .= " and p.id_pt=?"; $par[] = $fpt; }
if($fq !== ''){ $where .= " and (g.nama like ? or p.nama_resmi like ? or t.nama like ?)"; $par[] = '%' . $fq . '%'; $par[] = '%' . $fq . '%'; $par[] = '%' . $fq . '%'; }
$kadal = "(p.akr_kadaluarsa is not null and p.akr_kadaluarsa < curdate())";
if($fs === 'butuh'){ $where .= " and (p.pddikti_cek is null or $kadal)"; }
else if($fs === 'belum'){ $where .= " and p.pddikti_cek is null"; }
else if($fs === 'kedaluwarsa'){ $where .= " and $kadal"; }
else if($fs === 'sudah'){ $where .= " and p.pddikti_cek is not null"; }
$from = "from prodi p join program g on g.id=p.id_program join perguruan_tinggi t on t.id=p.id_pt where $where";
$st = $db->prepare("select count(*) $from"); $st->execute($par);
$total = (int)$st->fetchColumn();
$halaman = max(1, (int)ceil($total / $per));
$page = min($page, $halaman);
$st = $db->prepare("select p.*, g.nama as program, t.nama as pt_nama, t.singkatan, t.kota $from
	order by (p.pddikti_cek is null) desc, t.singkatan, g.nama limit " . (int)$per . " offset " . (int)(($page - 1) * $per));
$st->execute($par);
$rows = $st->fetchAll();
$pts = $db->query("select id, singkatan from perguruan_tinggi order by singkatan")->fetchAll();

$judul = 'Verifikasi PDDikti'; $nav = 'prodi';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Verifikasi dengan PDDikti</h1><p>Cocokkan data prodi dengan PDDikti, perbarui akreditasi bila berbeda, lalu tandai sudah diverifikasi.</p></div>
	<div class="act"><a class="btn" href="prodi.php"><?php echo ico('back') ?>Kembali</a><a class="btn btn-p" href="<?php echo h(PDDIKTI_URL_PRODI) ?>" target="_blank" rel="noopener">Buka PDDikti &#8599;</a></div></div>

<form method="get" class="tbar" style="background:var(--card);border:1px solid var(--line);border-radius:16px;margin-bottom:16px;gap:10px">
	<div class="fld" style="min-width:190px"><select name="s" onchange="this.form.submit()"><?php foreach($STATUS as $k => $v){ ?><option value="<?php echo $k ?>" <?php echo $fs === $k ? 'selected' : '' ?>><?php echo h($v) ?></option><?php } ?></select></div>
	<div class="fld" style="min-width:160px"><select name="pt" onchange="this.form.submit()"><option value="0">Semua kampus</option><?php foreach($pts as $t){ ?><option value="<?php echo (int)$t['id'] ?>" <?php echo $fpt == $t['id'] ? 'selected' : '' ?>><?php echo h($t['singkatan']) ?></option><?php } ?></select></div>
	<div class="fld" style="flex:1;min-width:180px"><input type="text" name="q" placeholder="Cari prodi atau kampus..." value="<?php echo h($fq) ?>"></div>
	<button class="btn">Cari</button>
</form>

<p class="muted" style="margin-bottom:14px"><?php echo $total ?> prodi &middot; halaman <?php echo $page ?> dari <?php echo $halaman ?></p>
<?php if(!count($rows)){ ?><div class="card empty">Tidak ada prodi pada filter ini. Semua sudah diverifikasi.</div><?php } ?>

<?php foreach($rows as $r){
	$nama = $r['nama_resmi'] ? $r['nama_resmi'] : $r['program'];
	$exp = akreditasi_kedaluwarsa($r['akr_kadaluarsa']); ?>
<div class="card" style="padding:20px 22px">
	<div style="display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;align-items:flex-start">
		<div><b style="font-size:16px"><?php echo h($nama) ?></b><br><span class="muted"><?php echo h($r['pt_nama']) ?> &middot; <?php echo h($r['kota']) ?></span></div>
		<div style="text-align:right">
			<?php echo badge_akr($r['akreditasi'], $exp) ?>
			<span class="badge <?php echo $r['pddikti_cek'] ? 'b-top' : 'b-mid' ?>"><?php echo $r['pddikti_cek'] ? 'Dicek ' . h(date('d-m-Y', strtotime($r['pddikti_cek']))) : 'Belum dicek' ?></span>
		</div>
	</div>
	<div class="muted" style="margin:10px 0 14px;font-size:13px">Kata kunci pencarian: <b><?php echo h(pddikti_kunci($nama, $r['pt_nama'])) ?></b>
		&nbsp;<a class="btn btn-s btn-p" href="<?php echo h(pddikti_link($nama, $r['pt_nama'])) ?>" target="_blank" rel="noopener">Cek di PDDikti &#8599;</a></div>
	<form method="post">
		<?php echo csrf_field() ?>
		<input type="hidden" name="id" value="<?php echo (int)$r['id'] ?>">
		<input type="hidden" name="pt" value="<?php echo $fpt ?>"><input type="hidden" name="s" value="<?php echo h($fs) ?>"><input type="hidden" name="q" value="<?php echo h($fq) ?>"><input type="hidden" name="p" value="<?php echo $page ?>">
		<div class="fg" style="grid-template-columns:1fr 1.4fr 1fr">
			<div class="fld"><label class="l">Akreditasi (menurut PDDikti)</label>
				<select name="akreditasi"><?php foreach($AKR as $a){ ?><option value="<?php echo h($a) ?>" <?php echo (string)$r['akreditasi'] === $a ? 'selected' : '' ?>><?php echo $a === '' ? '(belum diisi)' : h($a) ?></option><?php } ?></select></div>
			<div class="fld"><label class="l">Nomor SK akreditasi</label><input type="text" name="akr_sk" maxlength="120" value="<?php echo h($r['akr_sk']) ?>"></div>
			<div class="fld"><label class="l">Berlaku sampai</label><input type="date" name="akr_kadaluarsa" value="<?php echo h($r['akr_kadaluarsa']) ?>"></div>
		</div>
		<div class="fa" style="margin-top:14px;padding-top:14px">
			<button class="btn btn-p btn-s" name="simpan" value="1">Simpan &amp; tandai terverifikasi</button>
			<button class="btn btn-s" name="tandai" value="1" title="Data sudah sesuai, tidak ada yang diubah">Sudah sesuai</button>
		</div>
	</form>
</div>
<?php } ?>

<?php if($halaman > 1){ ?>
<div style="display:flex;gap:8px;justify-content:center;margin-top:8px">
	<?php if($page > 1){ ?><a class="btn" href="<?php echo h($qs(array('p' => $page - 1))) ?>"><?php echo ico('back') ?>Sebelumnya</a><?php } ?>
	<?php if($page < $halaman){ ?><a class="btn" href="<?php echo h($qs(array('p' => $page + 1))) ?>">Berikutnya<?php echo ico('next') ?></a><?php } ?>
</div>
<?php } ?>
<?php include 'partials/footer.php'; ?>
