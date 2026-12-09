<?php
require 'config.php';
require_role('admin');
$jSiswa = (int)$db->query("select count(*) from users where role='siswa'")->fetchColumn();
$jProdi = (int)$db->query("select count(*) from prodi")->fetchColumn();
$jPT = (int)$db->query("select count(*) from perguruan_tinggi")->fetchColumn();
$jKrit = (int)$db->query("select count(*) from kriteria where aktif=1")->fetchColumn();
$belumCek = (int)$db->query("select count(*) from prodi where pddikti_cek is null")->fetchColumn();
$jAnalisis = (int)$db->query("select count(*) from analisis")->fetchColumn();
$jKonsisten = $jAnalisis ? (int)$db->query("select count(*) from analisis where konsisten=1")->fetchColumn() : 0;
$populer = $db->query("select top_prodi, count(*) as jml from analisis group by top_prodi order by jml desc, top_prodi limit 5")->fetchAll();
$terbaru = $db->query("select a.id, a.dibuat, a.top_prodi, a.cr, a.konsisten, u.nama from analisis a join users u on u.id=a.id_user order by a.id desc limit 8")->fetchAll();
$maks = count($populer) ? (int)$populer[0]['jml'] : 1;
// cakupan peta karier (aman bila migrasi-karier.sql belum dijalankan)
$jProgram = (int)$db->query("select count(*) from program")->fetchColumn();
$belumKarier = -1;
try{
	$belumKarier = (int)$db->query("select count(*) from program g where g.id not in (select id_program from karier_jalur)")->fetchColumn();
} catch(Exception $e){}
$judul = 'Dasbor Admin'; $nav = 'admin';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Dasbor Admin</h1><p>Ringkasan penggunaan sistem pemilihan prodi.</p></div>
	<div class="act"><a class="btn" href="kriteria.php">Atur Kriteria</a><a class="btn" href="impor.php">Impor CSV</a><a class="btn btn-p" href="prodi.php?aksi=form"><?php echo ico('plus') ?>Tambah Prodi</a></div></div>

<div class="stats">
	<div><b><?php echo $jSiswa ?></b><span>Siswa terdaftar</span></div>
	<div><b><?php echo $jProdi ?></b><span>Prodi di <?php echo $jPT ?> kampus</span></div>
	<div><b><?php echo $jKrit ?></b><span>Kriteria aktif</span></div>
	<div><b><?php echo $jAnalisis ? round($jKonsisten / $jAnalisis * 100) : 0 ?>%</b><span>Analisis konsisten (dari <?php echo $jAnalisis ?>)</span></div>
</div>

<?php
$tugas = array();
if($belumCek > 0){ $tugas[] = array($belumCek . ' dari ' . $jProdi . ' prodi belum dicocokkan dengan PDDikti', 'verifikasi.php', 'Buka antrean'); }
if($belumKarier > 0){ $tugas[] = array($belumKarier . ' dari ' . $jProgram . ' program belum punya peta jalur karier', 'karier.php', 'Buka Karier'); }
if(count($tugas)){ ?>
<div class="card" style="margin-bottom:20px">
	<h2>Perlu tindakan</h2>
	<?php foreach($tugas as $t){ ?>
	<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 0;border-top:1px solid var(--line)"><span><?php echo h($t[0]) ?></span><a class="btn btn-s" href="<?php echo h($t[1]) ?>"><?php echo h($t[2]) ?></a></div>
	<?php } ?>
</div>
<?php } ?>
<div class="grid g2">
	<div class="card">
		<h2>Prodi paling sering jadi peringkat 1</h2>
		<p class="muted" style="margin-bottom:16px">Berdasarkan seluruh analisis siswa.</p>
		<?php if(!count($populer)){ ?><p class="muted">Belum ada data.</p><?php } ?>
		<?php foreach($populer as $p){ ?>
		<div class="wrow"><span class="t"><?php echo h($p['top_prodi']) ?></span><span class="trk"><span class="bar" style="width:<?php echo round($p['jml'] / $maks * 100) ?>%"></span></span><b><?php echo (int)$p['jml'] ?>x</b></div>
		<?php } ?>
	</div>
	<div class="tcard" style="margin:0">
		<div style="padding:18px 22px 4px"><h2 style="font-size:17px">Analisis terbaru</h2></div>
		<div class="tw"><table class="t"><tbody>
		<?php if(!count($terbaru)){ ?><tr><td class="empty">Belum ada analisis.</td></tr><?php } ?>
		<?php foreach($terbaru as $r){ ?>
		<tr><td><b><?php echo h($r['nama']) ?></b><br><span class="muted"><?php echo h(date('d M Y, H:i', strtotime($r['dibuat']))) ?></span></td>
		<td><?php echo h($r['top_prodi']) ?></td>
		<td class="r"><a class="btn btn-s" href="hasil.php?id=<?php echo (int)$r['id'] ?>">Lihat</a></td></tr>
		<?php } ?>
		</tbody></table></div>
	</div>
</div>
<?php include 'partials/footer.php'; ?>
