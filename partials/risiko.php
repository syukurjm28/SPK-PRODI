<?php
// Bagian "Cek risiko salah jurusan" pada halaman Hasil. Memakai $db, $data (peringkat), $row (analisis).
require_once 'lib/risiko.php';
$rk_n = array_slice($data, 0, 25);
// snapshot saat analisis dibuat; analisis lama (tanpa snapshot) dihitung dari profil saat ini
$rk = (isset($det['risiko']) && is_array($det['risiko']) && count($det['risiko'])) ? $det['risiko'] : risiko_hitung($db, (int)$row['id_user'], $rk_n);
if(count($rk)){
	$rk_s = risiko_strategi($rk_n, $rk);
	$rk_lb = array('aman' => array('Risiko rendah', 'b-top'), 'pertimbangkan' => array('Perlu dipertimbangkan', 'b-mid'), 'berisiko' => array('Berisiko', 'b-low'));
	$rk_kt = array('sangat' => 'Sangat ketat', 'ketat' => 'Ketat', 'sedang' => 'Sedang', 'longgar' => 'Longgar', 'pts' => 'PTS, tanpa data SNBT');
	$rk_ju = array('impian' => array('Pilihan impian', 'Paling menantang. Nilai V tinggi, tetapi seleksinya ketat.'),
		'realistis' => array('Pilihan realistis', 'Cocok dengan profilmu dan peluangnya wajar.'),
		'cadangan' => array('Pilihan cadangan', 'Seleksi lebih longgar atau lewat jalur kampus. Tetap prodi yang kamu mau.'));
?>
<style>
.rk-wrap{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-bottom:16px}
.rk-card{background:#fff;border:1px solid #e3e6ef;border-radius:14px;padding:18px}
.rk-card small{font-weight:800;color:#68708f;text-transform:uppercase;letter-spacing:.04em}
.rk-card h3{margin:6px 0 2px;font-size:16px}
.rk-fl{margin:8px 0 0;padding:0;list-style:none}
.rk-fl li{font-size:13.5px;line-height:1.5;padding:6px 10px;border-radius:8px;margin-top:6px}
.rk-fl li.s2{background:#fdecee;color:#a3283a}.rk-fl li.s1{background:#fff7e6;color:#8a5d06}.rk-fl li.p{background:#e6f6f1;color:#0b6b54}
</style>
<h2 style="font-size:18px;margin:30px 0 4px">Cek risiko salah jurusan</h2>
<p class="muted" style="margin-bottom:12px">Peringkat V menjawab &ldquo;mana yang paling cocok&rdquo;. Bagian ini menjawab &ldquo;apa yang bisa salah&rdquo; dan &ldquo;bagaimana menyusun pilihan&rdquo;. Ini peringatan dini berdasarkan nilai, minat, keketatan, dan akreditasi, <b>bukan prediksi lolos seleksi</b>, dan tidak memengaruhi nilai V.</p>

<div class="rk-wrap">
<?php foreach($rk_ju as $key => $jd){ $a = $rk_s[$key]; ?>
	<div class="rk-card">
		<small><?php echo h($jd[0]) ?></small>
		<?php if($a === null){ ?>
			<p class="muted" style="margin-top:8px">Belum ada prodi di 25 besarmu yang cocok untuk kategori ini. Longgarkan filter kampus atau tambah prodi pembanding.</p>
		<?php } else { $r = $rk[(int)$a['id']]; ?>
			<h3><?php echo h($a['nama']) ?></h3>
			<div class="muted"><b><?php echo h($a['pt']) ?></b> &middot; <?php echo h($a['kota']) ?> &middot; peringkat <?php echo (int)$a['rank'] ?></div>
			<div style="margin-top:8px"><span class="badge <?php echo $rk_lb[$r['level']][1] ?>"><?php echo h($rk_lb[$r['level']][0]) ?></span>
				<span class="chip">Seleksi: <?php echo h($rk_kt[$r['ketat']]) ?></span></div>
			<p class="muted" style="margin-top:8px;font-size:13px"><?php echo h($jd[1]) ?></p>
		<?php } ?>
	</div>
<?php } ?>
</div>
<p class="muted" style="margin-bottom:12px">Saran: daftarkan minimal satu prodi dari tiap kategori. Pilihan cadangan sebaiknya tetap prodi yang kamu mau, bukan sekadar yang mudah masuk.</p>

<details class="dt" open>
	<summary>Detail peringatan untuk 10 prodi teratas</summary>
	<div class="tw"><table class="t">
		<thead><tr><th width="70">Peringkat</th><th>Prodi &amp; kampus</th><th>Status</th><th>Yang perlu kamu perhatikan</th></tr></thead>
		<tbody>
		<?php foreach(array_slice($rk_n, 0, 10) as $d){ if(!isset($rk[(int)$d['id']])){ continue; } $r = $rk[(int)$d['id']]; ?>
		<tr>
			<td><span class="rn <?php echo $d['rank'] == 1 ? 'g1' : '' ?>"><?php echo (int)$d['rank'] ?></span></td>
			<td><b><?php echo h($d['nama']) ?></b><br><span class="muted"><?php echo h($d['pt']) ?> &middot; seleksi <?php echo h(strtolower($rk_kt[$r['ketat']])) ?></span></td>
			<td><span class="badge <?php echo $rk_lb[$r['level']][1] ?>"><?php echo h($rk_lb[$r['level']][0]) ?></span></td>
			<td>
				<?php if(!count($r['flags']) && !count($r['plus'])){ ?><span class="muted">Tidak ada peringatan khusus.</span><?php } ?>
				<ul class="rk-fl">
					<?php foreach($r['flags'] as $f){ ?><li class="s<?php echo (int)$f[0] ?>"><?php echo h($f[1]) ?></li><?php } ?>
					<?php foreach($r['plus'] as $pl){ ?><li class="p"><?php echo h($pl) ?></li><?php } ?>
				</ul>
			</td>
		</tr>
		<?php } ?>
		</tbody>
	</table></div>
</details>

<details class="dt">
	<summary>Uji diri sebelum memutuskan (checklist)</summary>
	<div style="padding:18px 22px">
		<ol class="muted" style="padding-left:18px;margin:0;line-height:1.8">
			<li>Sudah membaca <b>daftar mata kuliah semester 1 sampai 8</b> di situs kampus, bukan hanya nama prodinya?</li>
			<li>Sudah bicara dengan <b>kakak tingkat atau alumni</b> prodi itu tentang beban kuliah dan pekerjaan setelah lulus?</li>
			<li>Bisa menyebut <b>tiga mata kuliah yang kamu tunggu</b> dan <b>satu yang kamu khawatirkan</b>?</li>
			<li>Sudah menghitung <b>total biaya 4 tahun</b> (UKT, tempat tinggal, buku, praktikum) dan sumber dananya?</li>
			<li>Sudah mengecek <b>akreditasi dan status prodi di PDDikti</b>?</li>
			<li>Sudah menyiapkan <b>minimal satu pilihan cadangan</b> yang tetap kamu inginkan?</li>
			<li>Sudah membahas pilihan ini dengan <b>orang tua dan guru BK</b>, dan bisa menjelaskan alasannya dengan kata-katamu sendiri?</li>
		</ol>
		<p class="muted" style="margin-top:10px">Jika ada yang belum bisa dijawab, itu tanda untuk mencari tahu dulu, bukan tanda harus berhenti.</p>
	</div>
</details>
<?php } ?>
