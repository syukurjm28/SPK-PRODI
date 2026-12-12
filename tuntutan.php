<?php
require 'config.php';
require_role('admin');
require_once __DIR__ . '/lib/belajar.php';
require_once __DIR__ . '/lib/skala.php';

$siap = belajar_siap($db);
$dim = belajar_dimensi();
$err = '';

$progs = $db->query("select g.id, g.nama, r.nama as rumpun, t.hitungan, t.hafalan, t.praktik, t.kreativitas
	from program g join rumpun r on r.id=g.id_rumpun left join program_tuntutan t on t.id_program=g.id order by r.nama, g.nama")->fetchAll();

if(is_post()){
	csrf_check();
	if(!$siap){ $err = 'Tabel tuntutan belum bisa dibuat. Jalankan database/migrasi-tuntutan.sql di phpMyAdmin.'; }
	else {
		$in = (isset($_POST['t']) && is_array($_POST['t'])) ? $_POST['t'] : array();
		$simpan = array();
		foreach($progs as $i => $p){
			$vals = array(); $isi = 0;
			foreach(array_keys($dim) as $d){
				$v = (isset($in[$p['id']]) && is_array($in[$p['id']]) && isset($in[$p['id']][$d])) ? (int)$in[$p['id']][$d] : 0;
				$vals[$d] = ($v >= 1 && $v <= 5) ? $v : 0;
				if($vals[$d] > 0){ $isi++; }
				$progs[$i][$d] = $vals[$d] ? $vals[$d] : null;   // pertahankan isian bila ada galat
			}
			if($isi === 0){ continue; }
			if($isi < 4){ $err = 'Program "' . $p['nama'] . '" belum terisi lengkap: isi keempat dimensi atau kosongkan semuanya.'; break; }
			$simpan[$p['id']] = $vals;
		}
		if($err === ''){
			$q = $db->prepare("insert into program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) values (?,?,?,?,?) on duplicate key update hitungan=values(hitungan), hafalan=values(hafalan), praktik=values(praktik), kreativitas=values(kreativitas)");
			foreach($simpan as $id => $v){ $q->execute(array($id, $v['hitungan'], $v['hafalan'], $v['praktik'], $v['kreativitas'])); }
			flash('Tuntutan belajar program tersimpan. Analisis siswa perlu dihitung ulang agar memakai nilai terbaru.');
			redirect('tuntutan.php');
		}
	}
}
$kosong = 0; foreach($progs as $p){ if($p['hitungan'] === null){ $kosong++; } }
$judul = 'Tuntutan Belajar'; $nav = 'tuntutan';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Tuntutan Belajar Program</h1><p>Seberapa besar tiap program menuntut hitungan, hafalan, praktik, dan kreativitas (skala 1-5). Dipakai kriteria Kesesuaian Tuntutan Belajar untuk dibandingkan dengan kemampuan siswa.</p></div>
	<div class="act"><a class="btn btn-v" href="skala.php#tuntutan">Patokan skala</a></div></div>
<div class="alert" style="background:#f4f6ff;color:#2f3ca3;border:1px solid #d4d9f5">Nilai awal di bawah adalah <b>penilaian perancang sistem</b> dan perlu Anda tinjau bersama dosen atau data kurikulum. Mengubah nilai di sini memengaruhi hasil analisis siswa berikutnya, bukan analisis lama yang sudah tersimpan.</div>
<?php if(!$siap){ ?><div class="alert al-y">Tabel <code>program_tuntutan</code> belum bisa dibuat otomatis. Jalankan <code>database/migrasi-tuntutan.sql</code> di phpMyAdmin.</div><?php } ?>
<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
<?php if($kosong){ ?><div class="alert al-y"><?php echo $kosong ?> program belum punya nilai tuntutan. Prodi dari program itu diberi nilai median dan ditandai estimasi pada peringkat.</div><?php } ?>

<form method="post" class="tcard">
	<?php echo csrf_field() ?>
	<div class="tw"><table class="t tt">
		<thead><tr><th>Program</th><th>Rumpun</th><?php foreach($dim as $d){ ?><th class="c"><?php echo h($d[0]) ?></th><?php } ?></tr></thead>
		<tbody>
		<?php foreach($progs as $p){ ?>
		<tr>
			<td><b><?php echo h($p['nama']) ?></b></td>
			<td class="muted"><?php echo h($p['rumpun']) ?></td>
			<?php foreach(array_keys($dim) as $d){ ?>
			<td class="c"><select name="t[<?php echo (int)$p['id'] ?>][<?php echo $d ?>]" aria-label="<?php echo h($p['nama'] . ' - ' . $dim[$d][0]) ?>">
				<option value="">-</option>
				<?php for($n = 1; $n <= 5; $n++){ ?><option value="<?php echo $n ?>" <?php echo ((string)$p[$d] === (string)$n) ? 'selected' : '' ?>><?php echo $n ?></option><?php } ?>
			</select></td>
			<?php } ?>
		</tr>
		<?php } ?>
		</tbody>
	</table></div>
	<div class="fa" style="padding:16px 20px"><button type="submit" class="btn btn-p btn-lg"<?php echo $siap ? '' : ' disabled' ?>><?php echo ico('check') ?>Simpan Tuntutan Program</button></div>
</form>
<?php include 'partials/footer.php'; ?>
