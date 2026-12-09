<?php
// Cocok Bakat: prodi yang paling sejalan dengan profil RIASEC (bakat dan minat) siswa.
require 'config.php';
require_once 'lib/bakat.php';
require_login();
$u = user();
if(is_admin()){ redirect('admin.php'); }

$q = $db->prepare("select * from siswa_riasec where id_user=?");
$q->execute(array($u['id']));
$sr = $q->fetch();

$progs = array();
try{
	$progs = $db->query("select p.id, p.nama, r.nama as rumpun, pr.riasec from program_realita pr
		join program p on p.id=pr.id_program join rumpun r on r.id=p.id_rumpun
		where trim(pr.riasec) <> ''")->fetchAll();
} catch(Exception $e){ $progs = array(); }

// 10 besar TOPSIS terbaru siswa, untuk melihat prodi yang juga cocok secara bakat sekaligus analisis
$topsisNama = array();
try{
	$qa = $db->prepare("select detail from analisis where id_user=? order by id desc limit 1");
	$qa->execute(array($u['id']));
	$det = json_decode((string)$qa->fetchColumn(), true);
	if(is_array($det) && isset($det['topsis']['data'])){
		foreach(array_slice($det['topsis']['data'], 0, 10) as $d){ $topsisNama[] = $d['program']; }
	}
} catch(Exception $e){}

$judul = 'Cocok Bakat'; $nav = 'bakat';
include 'partials/header.php';
?>
<style>
.bk-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;margin-top:14px}
.bk-item{display:block;background:#fff;border:1px solid #e4e7f2;border-radius:14px;padding:14px 16px;color:inherit;text-decoration:none;transition:transform .15s,box-shadow .15s}
.bk-item:hover{transform:translateY(-2px);box-shadow:0 14px 26px -18px rgba(17,22,51,.35)}
.bk-item.on{border-color:#3d4cc4;box-shadow:0 0 0 3px rgba(61,76,196,.12)}
.bk-kode{display:inline-block;font-weight:800;letter-spacing:.12em;background:#edf0fd;color:#323fa8;border-radius:8px;padding:2px 8px;font-size:12.5px}
.bk-skor{font-weight:800;color:#0b6b54;font-size:20px}
.bk-legenda{display:flex;gap:18px;justify-content:center;font-size:13px;color:#5a6080;margin-top:6px}
.bk-legenda i{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:6px;vertical-align:-1px}
</style>

<div class="ph">
	<div>
		<h1>Cocok Bakat</h1>
		<p>Prodi yang paling sejalan dengan profil RIASEC kamu. Dihitung dari tes minat, terpisah dari TOPSIS.</p>
	</div>
	<div class="act"><a class="btn" href="riasec.php">Ulangi tes minat</a></div>
</div>

<?php if(!$sr){ ?>
	<div class="card empty"><div class="empty-ico"><?php echo ico('user') ?></div><b>Kamu belum mengisi tes minat (RIASEC)</b><br>Tes ini memakan sekitar 3 menit.<br><br>
		<a class="btn btn-p" href="riasec.php">Mulai tes minat</a></div>
<?php } else {
	$siswa = bakat_vektor_siswa($sr);
	$urut = $siswa; arsort($urut);
	$kodeSiswa = implode('', array_slice(array_keys($urut), 0, 3));

	$hasil = array();
	foreach($progs as $p){
		$hasil[] = array('id' => (int)$p['id'], 'nama' => $p['nama'], 'rumpun' => $p['rumpun'],
			'kode' => strtoupper(preg_replace('/[^RIASEC]/i', '', $p['riasec'])),
			'skor' => bakat_kecocokan($siswa, $p['riasec']));
	}
	usort($hasil, function($a, $b){ return $b['skor'] <=> $a['skor']; });

	$pilih = isset($_GET['p']) ? (int)$_GET['p'] : 0;
	$terpilih = $hasil ? $hasil[0] : null;
	foreach($hasil as $h){ if($h['id'] === $pilih){ $terpilih = $h; break; } }
?>
<div class="grid g2">
	<div class="card">
		<h2>Profil bakatmu</h2>
		<p class="muted" style="margin-bottom:8px">Kode RIASEC kamu: <span class="bk-kode"><?php echo h($kodeSiswa) ?></span>. Makin jauh titik dari pusat, makin kuat kecenderungan itu.</p>
		<?php echo bakat_radar($siswa) ?>
		<div class="bk-legenda"><span><i style="background:rgba(61,76,196,.35);border:2px solid #3d4cc4"></i>Profilmu</span></div>
	</div>
	<div class="card">
		<h2>Cara membaca</h2>
		<p class="muted" style="margin-bottom:10px">Setiap prodi punya kode RIASEC tiga huruf dari bidang yang paling sesuai. Huruf pertama paling menentukan, lalu huruf kedua dan ketiga.</p>
		<p class="muted" style="margin-bottom:10px">Kecocokan dihitung dengan model heksagon Holland: tiga huruf teratas kamu dibandingkan dengan kode prodi per posisi. 100% berarti kodenya sama persis. Angka rendah berarti bidang itu kurang selaras dengan kecenderunganmu, bukan berarti tidak bisa dijalani.</p>
		<p class="muted">Tanda <b>Juga di 10 besar TOPSIS</b> berarti prodi itu cocok secara bakat sekaligus unggul di analisis prioritasmu.</p>
	</div>
</div>

<?php if(!$hasil){ ?>
	<div class="card empty" style="margin-top:20px">Belum ada prodi yang punya kode RIASEC. Admin dapat mengisinya di data Realita program.</div>
<?php } else { ?>
<div class="grid g2" style="margin-top:20px">
	<div class="card">
		<h2>Peringkat kecocokan bakat</h2>
		<div class="bk-grid" style="grid-template-columns:1fr">
		<?php foreach(array_slice($hasil, 0, 12) as $i => $h){
			$cocokTopsis = in_array($h['nama'], $topsisNama, true);
		?>
			<a class="bk-item<?php echo $terpilih && $terpilih['id'] === $h['id'] ? ' on' : '' ?>" href="bakat.php?p=<?php echo (int)$h['id'] ?>">
				<div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
					<div>
						<b><?php echo $i + 1 ?>. <?php echo h($h['nama']) ?></b><br>
						<span class="muted" style="font-size:13px"><?php echo h($h['rumpun']) ?> &middot; <span class="bk-kode"><?php echo h($h['kode']) ?></span></span>
						<?php if($cocokTopsis){ ?><br><span class="badge b-top" style="margin-top:6px">Juga di 10 besar TOPSIS</span><?php } ?>
					</div>
					<div class="bk-skor"><?php echo round($h['skor'] * 100) ?>%</div>
				</div>
				<span class="trk" style="margin-top:10px"><span class="bar" style="width:<?php echo round($h['skor'] * 100) ?>%"></span></span>
			</a>
		<?php } ?>
		</div>
	</div>

	<div class="card">
		<?php if($terpilih){ $vp = bakat_vektor_program($terpilih['kode']); ?>
		<h2><?php echo h($terpilih['nama']) ?></h2>
		<p class="muted" style="margin-bottom:8px">Kode <span class="bk-kode"><?php echo h($terpilih['kode']) ?></span> &middot; kecocokan <b><?php echo round($terpilih['skor'] * 100) ?>%</b></p>
		<?php echo bakat_radar($siswa, $vp) ?>
		<div class="bk-legenda">
			<span><i style="background:rgba(61,76,196,.35);border:2px solid #3d4cc4"></i>Profilmu</span>
			<span><i style="background:rgba(18,163,127,.25);border:2px solid #12a37f"></i>Prodi ini</span>
		</div>
		<?php
			$terkuat = array(); foreach(str_split($terpilih['kode']) as $huruf){ if(isset(bakat_dimensi()[$huruf])){ $terkuat[] = bakat_dimensi()[$huruf]; } }
		?>
		<p style="margin-top:14px">Prodi ini menuntut kecenderungan <b><?php echo h(implode(', ', array_slice($terkuat, 0, 3))) ?></b>.
			<?php echo in_array($terpilih['nama'], $topsisNama, true)
				? 'Prodi ini juga masuk 10 besar analisis TOPSIS kamu, jadi kecocokan bakat dan prioritasmu sejalan.'
				: 'Prodi ini belum masuk 10 besar TOPSIS kamu. Bandingkan dengan halaman Hasil sebelum memutuskan.' ?></p>
		<?php } ?>
	</div>
</div>
<?php } ?>
<?php } ?>

<?php include 'partials/footer.php'; ?>
