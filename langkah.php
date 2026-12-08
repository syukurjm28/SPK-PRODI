<?php
// Penunjuk langkah pengisian (khusus siswa).
// Sebelum include: $langkah_aktif = 'riasec'|'profil'|'ahp'|'hasil'|'dashboard'; opsional $langkah_cta = true (kotak "Langkah berikutnya").
if(is_admin()){ return; }
require_once 'lib/riasec.php';
$al = alur_status($db, user()['id']);
$langkah_aktif = isset($langkah_aktif) ? $langkah_aktif : '';
$jumlahSelesai = 0; foreach($al['langkah'] as $x){ if($x['done']){ $jumlahSelesai++; } }
?>
<style>
.al-steps{list-style:none;margin:0 0 20px;padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
.al-steps li{background:#fff;border:1px solid #e3e6ef;border-radius:12px}
.al-steps .al-a{display:flex;gap:10px;align-items:center;padding:10px 12px;color:inherit;text-decoration:none}
.al-steps .al-n{flex:none;width:28px;height:28px;border-radius:50%;background:#eceef5;color:#555c78;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px}
.al-steps b{display:block;font-size:14px}.al-steps small{display:block;color:#7a809c;font-size:12px}
.al-steps li.selesai .al-n{background:#dff5e6;color:#1b7a3a}
.al-steps li.aktif{border-color:#2f3ca3;box-shadow:0 0 0 2px #d4d9f5}
.al-steps li.aktif .al-n{background:#2f3ca3;color:#fff}
.al-steps li.kunci{opacity:.55}
.al-next{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:20px;padding:16px 18px;background:#f4f6ff;border:1px solid #d4d9f5;border-radius:12px;color:#2f3ca3}
@media(max-width:700px){.al-steps{grid-template-columns:1fr 1fr}}
</style>
<ol class="al-steps" aria-label="Langkah pengisian">
<?php foreach($al['langkah'] as $i => $l){
	$cls = ($l['key'] === $langkah_aktif ? 'aktif ' : '') . ($l['done'] ? 'selesai ' : '') . ($l['kunci'] ? 'kunci' : '');
	$isi = '<span class="al-n">' . ($l['done'] ? '&#10003;' : ($i + 1)) . '</span><span><b>' . h($l['nama']) . '</b><small>' . h($l['sub']) . '</small></span>'; ?>
	<li class="<?php echo trim($cls) ?>"<?php echo $l['key'] === $langkah_aktif ? ' aria-current="step"' : '' ?>>
		<?php if($l['kunci']){ ?><span class="al-a" title="Selesaikan Data Diri dan Prioritas dulu"><?php echo $isi ?></span>
		<?php } else { ?><a class="al-a" href="<?php echo h($l['href']) ?>"><?php echo $isi ?></a><?php } ?>
	</li>
<?php } ?>
</ol>
<?php if(!empty($langkah_cta)){
	$ket = ''; foreach($al['langkah'] as $x){ if($x['key'] === $al['berikut']){ $ket = $x['info']; } } ?>
<div class="al-next">
	<div><b><?php echo $al['berikut'] === null ? 'Semua langkah selesai' : 'Langkah berikutnya (' . ($jumlahSelesai) . ' dari 4 selesai)' ?></b><br><span><?php echo h($al['berikut'] === null ? 'Kamu bisa membuka hasil terakhir, atau mengubah data lalu menghitung ulang.' : $ket) ?></span></div>
	<div><?php alur_cta($al); ?></div>
</div>
<?php } ?>
