<?php
// Penunjuk langkah pengisian (khusus siswa).
// Sebelum include: $langkah_aktif = 'profil'|'ahp'|'hasil'; opsional $langkah_cta = true (kotak "Langkah berikutnya").
if(is_admin()){ return; }
require_once 'lib/riasec.php';
$al = alur_status($db, user()['id']);
$langkah_aktif = isset($langkah_aktif) ? $langkah_aktif : '';
$jumlahSelesai = 0; foreach($al['langkah'] as $x){ if($x['done']){ $jumlahSelesai++; } }
?>
<ol class="al-steps" aria-label="Langkah pengisian">
<?php foreach($al['langkah'] as $i => $l){
	$cls = ($l['key'] === $langkah_aktif ? 'aktif ' : '') . ($l['done'] ? 'selesai ' : '') . ($l['kunci'] ? 'kunci' : '');
	$isi = '<span class="al-n">' . ($l['done'] ? '&#10003;' : ($i + 1)) . '</span><span><b>' . h($l['nama']) . '</b><small>' . h($l['sub']) . '</small></span>'; ?>
	<li class="<?php echo trim($cls) ?>"<?php echo $l['key'] === $langkah_aktif ? ' aria-current="step"' : '' ?>>
		<?php if($l['kunci']){ ?><span class="al-a" title="Selesaikan Profil dan Prioritas dulu"><?php echo $isi ?></span>
		<?php } else { ?><a class="al-a" href="<?php echo h($l['href']) ?>"><?php echo $isi ?></a><?php } ?>
	</li>
<?php } ?>
</ol>
<?php if(!empty($langkah_cta)){
	$ket = ''; foreach($al['langkah'] as $x){ if($x['key'] === $al['berikut']){ $ket = $x['info']; } } ?>
<div class="al-next">
	<div><b><?php echo $al['berikut'] === null ? 'Semua langkah selesai' : 'Langkah berikutnya (' . ($jumlahSelesai) . ' dari 3 selesai)' ?></b><br><span><?php echo h($al['berikut'] === null ? 'Kamu bisa membuka hasil terakhir, atau mengubah data lalu menghitung ulang.' : $ket) ?></span></div>
	<div><?php alur_cta($al); ?></div>
</div>
<?php } ?>
