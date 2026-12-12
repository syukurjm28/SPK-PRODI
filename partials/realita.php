<?php
// Bagian "Gambaran kuliah & realita" pada halaman Hasil. Memakai $db, $data (peringkat), $row (analisis).
require_once 'lib/riasec.php';
$rl_rs = riasec_ambil($db, (int)$row['id_user']);
$rl_uniq = array();   // nama program => peringkat pertama kali muncul
foreach(array_slice($data, 0, 25) as $d){
	if(isset($d['program']) && !isset($rl_uniq[$d['program']])){ $rl_uniq[$d['program']] = (int)$d['rank']; }
}
$rl_info = realita_ambil($db, array_keys($rl_uniq));
$rl_ada = array();
foreach($rl_uniq as $nm => $rk){ if(isset($rl_info[$nm])){ $rl_ada[$nm] = $rk; } }
if(count($rl_ada)){
	$rl_utama = array_slice($rl_ada, 0, 3, true);
	$rl_lain = array_slice($rl_ada, 3, 6, true);
?>
<style>
.rl-wrap{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-bottom:16px}
.rl-card{background:#fff;border:1px solid #e3e6ef;border-radius:14px;padding:18px}
.rl-card h3{margin:0 0 2px;font-size:16px}
.rl-h{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}
.rl-code{display:flex;gap:4px}
.rl-match{margin:10px 0 4px}
.rl-b{margin-top:10px}.rl-b b{font-size:12px;text-transform:uppercase;letter-spacing:.04em}
.rl-b p{margin:3px 0 0;font-size:14px;line-height:1.5}
.rl-n{margin-top:12px;font-size:12px}
</style>
<h2 style="font-size:18px;margin:30px 0 4px">Gambaran kuliah &amp; realita</h2>
<p class="muted" style="margin-bottom:12px">Supaya tidak kaget setelah masuk: apa yang benar-benar dipelajari, tantangannya, dan mitos yang sering keliru. Kartu ini untuk program (bukan kampus tertentu) dari peringkat teratasmu.</p>
<?php if(!$rl_rs && !is_admin()){ ?>
<div class="alert al-y">Kamu belum mengikuti tes minat RIASEC. <a href="riasec.php"><b>Ikuti tes singkat (3 menit)</b></a> agar tiap kartu menunjukkan seberapa selaras programnya dengan tipe minatmu.</div>
<?php } elseif($rl_rs){ ?>
<div class="alert" style="background:#f4f6ff;color:#2f3ca3;border:1px solid #d4d9f5">Kode RIASEC <?php echo is_admin() ? 'siswa' : 'kamu' ?>: <b><?php echo h($rl_rs['kode']) ?></b>. <?php $rl_bakat = false; if(isset($det['kriteria']) && is_array($det['kriteria'])){ foreach($det['kriteria'] as $kk){ if(isset($kk['sumber']) && $kk['sumber'] === 'bakat'){ $rl_bakat = true; } } } echo $rl_bakat ? 'Kecocokan ini ikut dihitung sebagai kriteria Kecocokan Tipe Minat pada peringkat.' : 'Keselarasan minat ini informasi tambahan dan tidak memengaruhi nilai V.'; ?><?php if(!is_admin()){ ?> <a href="riasec.php">Lihat / ulangi tes</a><?php } ?></div>
<?php } ?>
<div class="rl-wrap">
	<?php foreach($rl_utama as $nm => $rk){ realita_kartu($nm, $rl_info[$nm], $rl_rs, $rk); } ?>
</div>
<?php if(count($rl_lain)){ ?>
<details class="dt"><summary>Realita program lain di 25 besarmu (<?php echo count($rl_lain) ?>)</summary>
	<div class="rl-wrap" style="padding:16px">
		<?php foreach($rl_lain as $nm => $rk){ realita_kartu($nm, $rl_info[$nm], $rl_rs, $rk); } ?>
	</div>
</details>
<?php } ?>
<?php } ?>
