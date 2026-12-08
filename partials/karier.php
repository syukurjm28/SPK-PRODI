<?php
// Bagian "Simulasi Jalur Karier" pada halaman Hasil. Memakai $db, $data (peringkat).
// Peta bercabang per program (kerja langsung / lanjut studi / wirausaha / lainnya), dikelola admin di menu Karier.
// Murni informasi tambahan: TIDAK memengaruhi nilai V TOPSIS.
require_once 'lib/karier.php';
$kj_uniq = array();   // nama program => peringkat pertama kali muncul
foreach(array_slice($data, 0, 25) as $d){
	if(isset($d['program']) && !isset($kj_uniq[$d['program']])){ $kj_uniq[$d['program']] = (int)$d['rank']; }
}
$kj_top = array_slice($kj_uniq, 0, 3, true);
$kj_info = karier_ambil_banyak($db, array_keys($kj_top));
$kj_ada = array();
foreach($kj_top as $nm => $rk){ if(!empty($kj_info[$nm])){ $kj_ada[$nm] = $rk; } }
karier_css();
?>
<h2 style="font-size:18px;margin:30px 0 4px">Simulasi Jalur Karier</h2>
<p class="muted" style="margin-bottom:12px">Gambaran bercabang setelah lulus: kerja langsung, lanjut studi, atau wirausaha — lengkap dengan perkiraan peran dan penghasilan tiap tahap. Ini ilustrasi dari admin, bukan jaminan atau data resmi; verifikasi dengan alumni atau sumber lain. <a href="karier_jalur.php">Jelajahi program lain &rarr;</a></p>
<?php if(!count($kj_ada)){ ?>
<div class="alert al-y">Peta jalur karier untuk 3 program teratasmu belum disiapkan admin. <a href="karier_jalur.php"><b>Jelajahi program lain</b></a> yang mungkin sudah tersedia.</div>
<?php } else { foreach($kj_ada as $nm => $rk){ ?>
<p class="muted" style="margin-bottom:6px">Program <b><?php echo h($nm) ?></b> &middot; muncul di peringkat <?php echo (int)$rk ?></p>
<?php karier_peta($nm, $kj_info[$nm]); } } ?>
