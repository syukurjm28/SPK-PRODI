<?php
require 'config.php';
require_role('admin');
require_once __DIR__ . '/lib/skala.php';
require_once __DIR__ . '/lib/belajar.php';
belajar_siap($db);   // memastikan tabel tuntutan program ada (untuk jumlah program per skor)

$siap = skala_siap($db);
$ska = skala_ambil($db);
$teks = $ska['teks'];
$err = '';

// label kriteria dari tabel kriteria (kode, nama, jenis); cadangan bila belum ada
$lab = array('prospek' => array('C3', 'Prospek Kerja', 'benefit', 1), 'gaji' => array('C4', 'Potensi Penghasilan', 'benefit', 1), 'biaya' => array('C5', 'Biaya Kuliah', 'cost', 1));
foreach(array('tuntutan_hitungan' => 'Hitungan', 'tuntutan_hafalan' => 'Hafalan & teori', 'tuntutan_praktik' => 'Praktik', 'tuntutan_kreativitas' => 'Kreativitas') as $kT => $vT){ $lab[$kT] = array('T' . (array_search($kT, skala_sumber_tuntutan()) + 1), 'Tuntutan ' . $vT, null, 1); }
foreach($db->query("select sumber, kode, nama, jenis, aktif from kriteria where sumber in ('prospek','gaji','biaya')")->fetchAll() as $r){
	$lab[$r['sumber']] = array($r['kode'], $r['nama'], $r['jenis'], (int)$r['aktif']);
}

if(is_post()){
	csrf_check();
	if(!$siap){ $err = 'Tabel patokan skala belum bisa dibuat. Jalankan database/migrasi-skala.sql di phpMyAdmin.'; }
	else if(isset($_POST['pulihkan'])){
		skala_pulihkan($db);
		flash('Patokan skala dikembalikan ke teks bawaan.');
		redirect('skala.php');
	} else {
		$in = (isset($_POST['t']) && is_array($_POST['t'])) ? $_POST['t'] : array();
		foreach(skala_semua_sumber() as $s){
			foreach(range(0, 5) as $n){
				$v = (isset($in[$s]) && is_array($in[$s]) && isset($in[$s][$n])) ? trim((string)$in[$s][$n]) : '';
				$teks[$s][$n] = $v;
				if($err === '' && $v === ''){ $err = 'Semua baris wajib diisi (' . $lab[$s][0] . ', ' . ($n === 0 ? 'bagian "Yang diukur"' : 'skor ' . $n) . ').'; }
				else if($err === '' && skala_panjang($v) > 255){ $err = 'Maksimal 255 karakter per baris (' . $lab[$s][0] . ', ' . ($n === 0 ? '"Yang diukur"' : 'skor ' . $n) . ').'; }
			}
		}
		if($err === ''){
			foreach(skala_semua_sumber() as $s){ foreach(range(0, 5) as $n){ skala_simpan($db, $s, $n, $teks[$s][$n]); } }
			flash('Patokan skala tersimpan. Teks ini tampil di form program dan halaman Metode.');
			redirect('skala.php');
		}
	}
}

// sebaran nilai program saat ini (nama kolom dari daftar tetap, aman)
$sebaran = array();
foreach(skala_semua_sumber() as $s){
	$sebaran[$s] = array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0);
	// nama tabel dan kolom berasal dari daftar tetap (aman)
	if(strpos($s, 'tuntutan_') === 0){ $tbl = 'program_tuntutan'; $col = substr($s, 9); } else { $tbl = 'program'; $col = $s; }
	try { foreach($db->query("select $col as n, count(*) as c from $tbl group by $col")->fetchAll() as $r){ $sebaran[$s][(int)$r['n']] = (int)$r['c']; } } catch(Exception $e){}
}
$judul = 'Patokan Skala'; $nav = 'skala';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Patokan Skala</h1><p>Arti nilai 1-5 untuk kriteria yang dinilai manual. Teks ini menjadi panduan saat mengisi program dan tampil di halaman Metode.</p></div>
	<div class="act"><a class="btn" href="program.php"><?php echo ico('book') ?>Isi nilai program</a></div></div>
<div class="alert" style="background:#f4f6ff;color:#2f3ca3;border:1px solid #d4d9f5">Mengubah teks di sini <b>tidak mengubah</b> nilai program yang sudah tersimpan dan tidak memengaruhi peringkat. Bila acuan berubah (misalnya kisaran gaji atau UKT), perbarui teks lalu tinjau ulang nilai program yang terdampak.</div>
<?php if(!$siap){ ?><div class="alert al-y">Tabel <code>skala_kriteria</code> belum bisa dibuat otomatis, jadi yang tampil adalah teks bawaan dan perubahan belum bisa disimpan. Jalankan <code>database/migrasi-skala.sql</code> di phpMyAdmin.</div><?php } ?>
<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>

<form method="post" id="skForm">
	<?php echo csrf_field() ?>
	<?php foreach(skala_semua_sumber() as $s){ $l = $lab[$s]; ?>
	<?php if($s === 'tuntutan_hitungan'){ ?><h2 class="sec" id="tuntutan">Tuntutan belajar program</h2><p class="muted" style="margin:-6px 0 14px">Patokan untuk mengisi seberapa besar tiap program menuntut hitungan, hafalan, praktik, dan kreativitas (menu Data &gt; Tuntutan Belajar).</p><?php } ?>
	<section class="card sk-card">
		<div class="sk-head">
			<span class="k-code"><?php echo h($l[0]) ?></span>
			<div><h2><?php echo h($l[1]) ?> <?php if($l[2] !== null){ ?><span class="badge <?php echo $l[2] === 'cost' ? 'b-mid' : 'b-top' ?>"><?php echo h($l[2]) ?></span><?php } ?><?php if(!$l[3]){ ?> <span class="badge b-none" title="Kriteria ini sedang nonaktif, jadi tidak dipakai dalam perhitungan">nonaktif</span><?php } ?></h2>
				<span class="muted"><?php echo $l[2] === null ? '1 = rendah, 5 = sangat tinggi.' : ($l[2] === 'cost' ? 'Makin rendah skor makin baik.' : 'Makin tinggi skor makin baik.') ?><?php echo isset($ska['diperbarui'][$s]) ? ' Terakhir diperbarui ' . h(date('d M Y, H:i', strtotime($ska['diperbarui'][$s]))) . '.' : '' ?></span></div>
		</div>
		<div class="fld"><label class="l" for="t_<?php echo $s ?>_0">Yang diukur</label>
			<textarea id="t_<?php echo $s ?>_0" name="t[<?php echo $s ?>][0]" rows="2" maxlength="255" required><?php echo h($teks[$s][0]) ?></textarea></div>
		<div class="sk-rows">
			<?php for($n = 5; $n >= 1; $n--){ ?>
			<div class="sk-row">
				<label class="sk-n" for="t_<?php echo $s ?>_<?php echo $n ?>" data-n="<?php echo $n ?>"><?php echo $n ?></label>
				<input type="text" id="t_<?php echo $s ?>_<?php echo $n ?>" name="t[<?php echo $s ?>][<?php echo $n ?>]" maxlength="255" value="<?php echo h($teks[$s][$n]) ?>" required>
				<span class="sk-cnt" title="Jumlah program yang saat ini bernilai <?php echo $n ?>"><?php echo $sebaran[$s][$n] ?> program</span>
			</div>
			<?php } ?>
		</div>
	</section>
	<?php } ?>
	<div class="fa" style="border:0;padding-top:4px">
		<button type="submit" class="btn btn-p btn-lg"<?php echo $siap ? '' : ' disabled' ?>><?php echo ico('check') ?>Simpan Patokan Skala</button>
		<button type="submit" class="btn btn-r" name="pulihkan" value="1" formnovalidate data-confirm="Kembalikan seluruh patokan skala ke teks bawaan? Perubahan yang sudah Anda simpan akan hilang."<?php echo $siap ? '' : ' disabled' ?>>Pulihkan teks bawaan</button>
	</div>
</form>
<?php include 'partials/footer.php'; ?>
