<?php
require 'config.php';
require_once 'lib/karier.php';
require_login();

$namaDipilih = '';
if(isset($_GET['id']) && (int)$_GET['id'] > 0){
	$q = $db->prepare("select nama from program where id=?"); $q->execute(array((int)$_GET['id']));
	$namaDipilih = (string)$q->fetchColumn();
} else if(isset($_GET['nama'])){
	$namaDipilih = trim((string)$_GET['nama']);
}

$programs = $db->query("select g.id, g.nama, r.nama as rumpun from program g join rumpun r on r.id=g.id_rumpun order by r.nama, g.nama")->fetchAll();

$jalur = array(); $realitaKarier = '';
if($namaDipilih !== ''){
	$info = karier_ambil_banyak($db, array($namaDipilih));
	$jalur = isset($info[$namaDipilih]) ? $info[$namaDipilih] : array();
	if(!count($jalur)){
		try{
			$q = $db->prepare("select karier from program_realita where nama_program=?");
			$q->execute(array($namaDipilih));
			$realitaKarier = (string)$q->fetchColumn();
		} catch(Exception $e){}
	}
}

$judul = 'Simulasi Jalur Karier'; $nav = 'karier';
include 'partials/header.php';
karier_css();
?>
<div class="ph"><div><h1>Simulasi Jalur Karier</h1><p>Pilih program untuk melihat gambaran bercabang jalur setelah lulus: kerja langsung, lanjut studi, atau wirausaha, lengkap dengan perkiraan peran dan penghasilan tiap tahap.</p></div></div>

<div class="card" style="margin-bottom:20px">
	<form method="get">
		<div class="fld full"><label class="l" for="pilih">Program studi</label>
			<select id="pilih" name="nama" onchange="this.form.submit()">
				<option value="">-- pilih program --</option>
				<?php $grup = null; foreach($programs as $p){
					if($p['rumpun'] !== $grup){ if($grup !== null){ echo '</optgroup>'; } echo '<optgroup label="' . h($p['rumpun']) . '">'; $grup = $p['rumpun']; } ?>
				<option value="<?php echo h($p['nama']) ?>" <?php echo $p['nama'] === $namaDipilih ? 'selected' : '' ?>><?php echo h($p['nama']) ?></option>
				<?php } if($grup !== null){ echo '</optgroup>'; } ?>
			</select></div>
		<noscript><button class="btn btn-p" type="submit" style="margin-top:12px">Tampilkan</button></noscript>
	</form>
</div>

<?php if($namaDipilih === ''){ ?>
	<div class="grid g3">
		<div class="card st"><h3>Kerja langsung</h3><p class="muted">Peran awal setelah lulus dan bagaimana kariernya berkembang tiap tahap.</p></div>
		<div class="card st"><h3>Lanjut studi</h3><p class="muted">Jalur magister, profesi, atau spesialisasi, beserta perkiraan perannya.</p></div>
		<div class="card st"><h3>Wirausaha</h3><p class="muted">Peluang membangun usaha sendiri dari bidang yang dipelajari.</p></div>
	</div>
	<p class="muted" style="margin-top:12px">Pilih salah satu program di atas untuk melihat peta jalurnya.</p>
<?php } else if(count($jalur)){ ?>
	<?php karier_peta($namaDipilih, $jalur); ?>
	<p class="muted" style="margin-top:4px">Perkiraan peran dan penghasilan bersifat ilustrasi dari admin, bukan data resmi. Bandingkan dengan sumber lain seperti alumni, LinkedIn, atau survei gaji sebelum dijadikan dasar keputusan.</p>
<?php } else if($realitaKarier !== ''){ ?>
	<div class="card"><h2 style="font-size:16px;margin-bottom:6px">Arah karier umum</h2><p><?php echo h($realitaKarier) ?></p>
	<p class="muted" style="margin-top:10px">Peta bertahap untuk program ini belum disiapkan admin; ini ringkasan umum dari kartu Realita.</p></div>
<?php } else { ?>
	<div class="card empty">Peta jalur karier untuk program ini belum disiapkan admin.<?php echo is_admin() ? ' <a href="karier.php?aksi=form">Tambahkan sekarang</a>.' : ''; ?></div>
<?php } ?>

<?php include 'partials/footer.php'; ?>
