<?php
require 'config.php';
require_once 'lib/riasec.php';
require_login();
$u = user();

// hitung ulang dari data terbaru (khusus siswa)
if(is_post() && isset($_POST['hitung'])){
	csrf_check();
	if(is_admin()){ redirect('admin.php'); }
	$dariFilter = isset($_POST['f_submit']);
	if($dariFilter){ simpan_filter($db, $u['id'], isset($_POST['f_jenis']) ? $_POST['f_jenis'] : '', isset($_POST['f_prov']) ? $_POST['f_prov'] : array()); }
	$r = jalankan_analisis($db, $u['id']);
	if(is_int($r)){ flash($dariFilter ? 'Filter diterapkan dan analisis dihitung ulang.' : 'Analisis diperbarui.'); redirect('hasil.php?id=' . $r); }
	flash($r, 'err'); redirect($dariFilter ? 'hasil.php' : 'dashboard.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if($id){
	$q = $db->prepare("select a.*, us.nama as nama_siswa from analisis a join users us on us.id=a.id_user where a.id=?");
	$q->execute(array($id));
} else {
	if(is_admin()){ redirect('admin.php'); }
	$q = $db->prepare("select a.*, us.nama as nama_siswa from analisis a join users us on us.id=a.id_user where a.id_user=? order by a.id desc limit 1");
	$q->execute(array($u['id']));
}
$row = $q->fetch();
if($row && !is_admin() && (int)$row['id_user'] !== (int)$u['id']){ $row = false; $id = -1; }

function fmt($v){ return abs($v - round($v)) < 1e-9 ? (string)round($v) : number_format($v, 2); }
function tabel_matriks($kr, $data, $key, $dec, $limit = 30){
	$data = array_slice($data, 0, $limit);
	echo '<div class="tw"><table class="t"><thead><tr><th>Prodi</th>';
	foreach($kr as $k){ echo '<th class="r" title="' . h($k['nama']) . '">' . h($k['kode']) . '</th>'; }
	echo '</tr></thead><tbody>';
	foreach($data as $d){
		echo '<tr><td>' . h($d['nama']) . ' <span class="muted">(' . h($d['pt']) . ')</span></td>';
		foreach($kr as $k){
			$v = $d[$key][$k['id']];
			echo '<td class="r">' . ($dec === null ? fmt($v) : number_format($v, $dec)) . '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table></div>';
}

$judul = 'Hasil Rekomendasi'; $nav = 'hasil';
include 'partials/header.php';

if(!$row){
	?>
	<div class="ph"><div><h1>Hasil Rekomendasi</h1></div></div>
	<?php $langkah_aktif = 'hasil'; include 'partials/langkah.php'; ?>
	<div class="card empty">
		<?php echo $id ? 'Analisis tidak ditemukan.' : 'Kamu belum punya hasil analisis.' ?><br><br>
		<a class="btn btn-p" href="dashboard.php">Mulai dari Beranda</a>
	</div>
	<?php
	include 'partials/footer.php'; exit;
}

$det = json_decode($row['detail'], true);
$kr = $det['kriteria'];
$ahp = $det['ahp'];
$eig = (isset($ahp['metode']) && $ahp['metode'] === 'eigen' && isset($ahp['w_rata']));   // analisis lama: rata-rata baris
$data = $det['topsis']['data'];
$bobot = $det['bobot'];
// alternatif ber-V sama berbagi peringkat: id => array(peringkat awal, akhir). Blok di batas data tersimpan (150 teratas) bisa terpotong.
$blok = peringkat_blok($data);
$persAktif = false; foreach($kr as $kk){ if($kk['sumber'] === 'persaingan'){ $persAktif = true; } }
function rank_tampil($d){ global $blok; return isset($blok[$d['id']]) ? $blok[$d['id']][0] : $d['rank']; }
function rank_seri($d){ global $blok; return isset($blok[$d['id']]) && $blok[$d['id']][1] > $blok[$d['id']][0]; }
// status data per prodi: 'Resmi' hanya bermakna bila kriteria Persaingan aktif; selain itu 'Estimasi' = ada nilai kriteria aktif yang ditaksir
function status_data($d, $kr, $persAktif){
	if($persAktif && !empty($d['resmi'])){ return array('Resmi', 'b-top', 'Daya tampung ' . $d['dt'] . ', peminat ' . $d['peminat'] . ' (' . $d['periode'] . ')'); }
	if(!empty($d['est'])){
		$kode = array();
		foreach($kr as $k){ if(!empty($d['est'][$k['id']])){ $kode[] = $k['kode']; } }
		return array('Estimasi', 'b-mid', 'Nilai ditaksir pada: ' . implode(', ', $kode));
	}
	return array('Terukur', 'b-top', 'Tidak ada nilai estimasi pada kriteria aktif');
}
$totalAlt = isset($det['filter']) ? (int)$det['filter']['sesudah'] : count($data);   // jumlah alternatif yang dihitung (yang disimpan hanya peringkat teratas)

// skor ternormalisasi 0..1 per kriteria (searah: makin besar makin menguntungkan) untuk strip profil dan "kekuatan"
// rentang nilai per kriteria memakai seluruh alternatif (disimpan saat analisis); analisis lama memakai peringkat yang tersimpan saja
$mm = array();
foreach($kr as $k){
	if(isset($det['minmax'][$k['id']])){ $mm[$k['id']] = $det['minmax'][$k['id']]; continue; }
	$vals = array(); foreach($data as $d){ $vals[] = $d['x'][$k['id']]; }
	$mm[$k['id']] = array(min($vals), max($vals));
}
function skor01($x, $k, $mm){
	$lo = $mm[$k['id']][0]; $hi = $mm[$k['id']][1];
	if($hi - $lo < 1e-9){ return 0.5; }
	return $k['jenis'] === 'cost' ? ($hi - $x) / ($hi - $lo) : ($x - $lo) / ($hi - $lo);
}
function kekuatan($d, $kr, $mm, $bobot){
	$c = array();
	foreach($kr as $k){ $c[$k['nama']] = skor01($d['x'][$k['id']], $k, $mm) * $bobot[$k['id']]; }
	arsort($c);
	return array_slice(array_keys($c), 0, 2);
}
?>
<div class="ph">
	<div>
		<h1>Rekomendasi Program Studi</h1>
		<p><?php echo is_admin() ? h($row['nama_siswa']) . ' &middot; ' : '' ?>Dihitung pada <?php echo h(date('d M Y, H:i', strtotime($row['dibuat']))) ?></p>
	</div>
	<?php if(!is_admin()){ ?>
	<div class="act">
		<a class="btn" href="hasil_pdf.php?id=<?php echo (int)$row['id'] ?>">Unduh PDF</a>
		<a class="btn" href="ahp.php">Ubah Prioritas</a>
		<a class="btn" href="bandingkan.php<?php echo $row ? '?id=' . (int)$row['id'] : '' ?>">Bandingkan</a>
		<form method="post"><?php echo csrf_field() ?><button class="btn btn-p" name="hitung" value="1"><?php echo ico('play') ?>Hitung Ulang</button></form>
	</div>
	<?php } else { ?><div class="act"><a class="btn" href="hasil_pdf.php?id=<?php echo (int)$row['id'] ?>">Unduh PDF</a><a class="btn" href="siswa.php"><?php echo ico('back') ?>Kembali</a></div><?php } ?>
</div>

<?php $langkah_aktif = 'hasil'; include 'partials/langkah.php'; ?>
<?php
$fi = isset($det['filter']) ? $det['filter'] : null;
if($fi){ ?>
<div class="alert" style="background:#eef0fb;color:#2f3ca3;border:1px solid #d4d9f5">
	Filter kampus: <b><?php echo $fi['jenis'] !== '' ? h($fi['jenis']) : 'Semua jenis PT' ?></b> &middot;
	<b><?php echo count($fi['prov']) ? h(implode(', ', $fi['prov'])) : 'Semua wilayah' ?></b>
	&mdash; <?php echo (int)$fi['sesudah'] ?> dari <?php echo (int)$fi['total'] ?> prodi dihitung.
</div>
<?php }
if(!is_admin() && (int)$row['id_user'] === (int)$u['id']){
	$opsi = filter_opsi($db); $flt = filter_siswa($db, $u['id']); ?>
<details class="dt">
	<summary>Saring kampus (jenis PT dan wilayah)</summary>
	<form method="post" style="padding:20px">
		<?php echo csrf_field() ?>
		<input type="hidden" name="f_submit" value="1">
		<?php include 'partials/filter_kampus.php'; ?>
		<div class="fa" style="margin-top:18px"><button class="btn btn-p" name="hitung" value="1"><?php echo ico('play') ?>Terapkan &amp; hitung ulang</button></div>
	</form>
</details>
<?php } ?>
<?php
if(!empty($det['estimasi'])){
	$ket = array();
	foreach($kr as $k){
		if(!isset($det['estimasi'][$k['id']])){ continue; }
		$e = $det['estimasi'][$k['id']];
		$ket[] = '<b>' . h($k['kode'] . ' ' . $k['nama']) . '</b>: ' . (int)$e['jumlah'] . ' dari ' . (int)$e['total'];
	}
	if(count($ket)){ ?>
<div class="alert al-y"><b>Sebagian nilai berupa estimasi, bukan data terukur</b> &mdash; <?php echo implode('; ', $ket) ?> alternatif. Kolom <i>Kepastian</i> menunjukkan peringkat bila estimasi itu lebih menguntungkan atau lebih merugikan (kuartil data terukur). Prodi dengan rentang lebar sebaiknya diverifikasi dulu.</div>
<?php }
} ?>
<?php if(!$row['konsisten']){ ?>
<div class="alert al-y"><b>Perbandingan prioritas kurang konsisten</b> (CR = <?php echo number_format($row['cr'], 3) ?>, batas 0,1). Hasil tetap dihitung, namun sebaiknya tinjau ulang jawaban di menu Prioritas.</div>
<?php } ?>

<?php
if(!empty($det['peringatan']['lokasi_kosong'])){ ?>
<div class="alert al-y"><b>Lokasi belum dipilih.</b> Kriteria Lokasi Kampus berbobot <?php echo round($det['peringatan']['lokasi_kosong'] * 100, 1) ?>% dalam prioritas ini, tetapi wilayah atau kota kuliah belum diisi, sehingga semua kampus dinilai sama pada kriteria itu dan bobotnya tidak memengaruhi urutan.<?php if(!is_admin()){ ?> Isi di <a href="profil.php">Data Diri</a>, lalu klik <i>Hitung Ulang</i>.<?php } ?></div>
<?php }
$kembar = false;
for($i = 1; $i < min(count($data), 25); $i++){ if(abs($data[$i]['v'] - $data[$i - 1]['v']) < 1e-9){ $kembar = true; break; } }
$nTop = isset($blok[$data[0]['id']]) ? $blok[$data[0]['id']][1] : 1;   // jumlah prodi yang berbagi peringkat 1
if($nTop > 1){ ?>
<div class="alert al-y"><b><?php echo $nTop >= count($data) ? 'Sedikitnya ' . $nTop : $nTop ?> prodi berbagi peringkat 1</b> dengan nilai V yang sama. Prodi yang sama di kampus berbeda hanya dibedakan oleh akreditasi, lokasi, dan biaya, jadi bila nilai itu sama, V-nya pun sama. Perlakukan mereka sebagai setara (ditandai <b>=</b> pada tabel) dan bandingkan lewat situs resmi kampus atau PDDikti.</div>
<?php } else if($kembar){ ?>
<div class="alert al-y">Beberapa prodi memiliki <b>nilai V yang sama</b> (ditandai <b>=</b> pada tabel) karena nilai kriteria pembedanya identik. Perlakukan prodi tersebut sebagai setara dan bandingkan lewat situs resmi kampus.</div>
<?php } ?>
<div class="alert" style="background:#f4f6ff;color:#2f3ca3;border:1px solid #d4d9f5">
	<b>Verifikasi sebelum mendaftar.</b> Akreditasi, status, dan rasio dosen:mahasiswa prodi dapat dicek langsung di PDDikti. Klik <i>PDDikti</i> pada tiap prodi, atau buka
	<a href="<?php echo h(PDDIKTI_URL_PRODI) ?>" target="_blank" rel="noopener">halaman Program Studi PDDikti</a> dan cari dengan nama prodi dan kampus.
</div>
<div class="pod">
	<?php foreach(array_slice($data, 0, 3) as $d){ ?>
	<div class="pc p<?php echo min(3, rank_tampil($d)) ?>">
		<small>PERINGKAT <?php echo rank_tampil($d) ?><?php echo rank_seri($d) ? ' (SERI)' : '' ?></small>
		<h3><?php echo h($d['nama']) ?></h3>
		<div class="muted"><b><?php echo h($d['pt']) ?></b> &middot; <?php echo h($d['kota']) ?> &middot; <?php echo h($d['rumpun']) ?></div>
		<div class="pv"><?php echo number_format($d['v'], 4) ?></div>
		<?php $sd = status_data($d, $kr, $persAktif); ?><span class="badge <?php echo $sd[1] ?>" title="<?php echo h($sd[2]) ?>"><?php echo $sd[0] === 'Resmi' ? 'Data resmi SNPMB' : ($sd[0] === 'Estimasi' ? 'Data estimasi' : 'Data terukur') ?></span>
		<div style="margin-top:8px"><?php echo pddikti_tag($d['nama'], isset($d['pt_nama']) ? $d['pt_nama'] : $d['pt'], 'Cek di PDDikti') ?></div>
		<p>Kekuatan utama: <?php echo h(implode(' & ', kekuatan($d, $kr, $mm, $bobot))) ?></p>
	</div>
	<?php } ?>
</div>

<?php include 'partials/ringkasan_ai.php'; ?>
<div class="tabs" role="tablist" aria-label="Isi hasil">
	<button type="button" role="tab" data-t="peringkat" aria-selected="true">Peringkat</button>
	<button type="button" role="tab" data-t="risiko" aria-selected="false">Risiko &amp; realita</button>
	<button type="button" role="tab" data-t="karier" aria-selected="false">Karier</button>
	<button type="button" role="tab" data-t="baca" aria-selected="false">Cara membaca</button>
	<button type="button" role="tab" data-t="detail" aria-selected="false">Detail hitungan</button>
</div>
<div class="tabpane" id="t-risiko" hidden>
<?php include 'partials/realita.php'; ?>
<?php include 'partials/risiko.php'; ?>
</div>
<div class="tabpane" id="t-karier" hidden>
<?php include 'partials/karier.php'; ?>
</div>
<div class="tabpane" id="t-baca" hidden>

<div class="grid g2">
	<div class="card">
		<h2>Prioritasmu (hasil AHP)</h2>
		<p class="muted" style="margin-bottom:16px">Bobot ini yang dipakai TOPSIS untuk meranking prodi.</p>
		<?php
		$urut = array();
		foreach($kr as $i => $k){ $urut[] = array($k['nama'], $ahp['w'][$i], $k['jenis']); }
		usort($urut, function($a, $b){ return $a[1] < $b[1] ? 1 : -1; });
		foreach($urut as $w){ ?>
		<div class="wrow"><span class="t"><?php echo h($w[0]) ?> <span class="chip"><?php echo h($w[2]) ?></span></span><span class="trk"><span class="bar" style="width:<?php echo round($w[1] * 100, 1) ?>%"></span></span><b><?php echo round($w[1] * 100, 1) ?>%</b></div>
		<?php } ?>
		<div class="crbox"><div><span class="muted">Rasio konsistensi (CR)</span><br><b><?php echo number_format($row['cr'], 3) ?></b></div><span class="badge <?php echo $row['konsisten'] ? 'b-top' : 'b-low' ?>"><?php echo $row['konsisten'] ? 'Konsisten' : 'Kurang konsisten' ?></span></div>
	</div>
	<div class="card">
		<h2>Cara membaca hasil</h2>
		<p class="muted" style="margin-bottom:10px">Nilai <b>V</b> (0-1) menunjukkan kedekatan prodi dengan kondisi ideal menurut prioritasmu. Makin mendekati 1, makin cocok.</p>
		<p class="muted" style="margin-bottom:10px">Kotak kecil pada tabel = profil <?php echo count($kr) ?> kriteria (urut dari kiri sesuai kode C1, C2, dst.). Makin pekat berarti makin menguntungkan; pada kriteria <i>cost</i> (biaya dan persaingan), pekat berarti makin murah atau longgar.</p>
		<p class="muted" style="margin-bottom:10px"><b>Data</b>: <i>Resmi</i> = persaingan masuk dihitung dari peminat dan daya tampung SNBT (SNPMB; hanya bila kriteria Persaingan aktif). <i>Estimasi</i> = ada nilai kriteria aktif yang ditaksir (arahkan kursor untuk melihat kriterianya), verifikasi di situs kampus. <i>Terukur</i> = tidak ada nilai yang ditaksir. Tanda <b>=</b> pada peringkat berarti prodi itu ber-V sama dengan prodi lain.</p>
		<p class="muted" style="margin-bottom:10px"><b>Kepastian</b>: baris atas = rentang peringkat bila nilai estimasi meleset; baris bawah = persentase simulasi (bobot prioritasmu digoyang acak) di mana prodi tetap masuk 10 besar. Angka rendah berarti peringkatnya mudah berubah.</p>
		<div class="legend"><?php foreach($kr as $k){ echo '<span><b>' . h($k['kode']) . '</b> ' . h($k['nama']) . '</span>'; } ?></div>
	</div>
</div>

</div>
<div class="tabpane" id="t-peringkat">
<?php
function rentang_tag($d){
	global $det;
	$h = '';
	if(isset($d['rmin']) && isset($d['rmax'])){
		$a = (int)$d['rmin']; $b = (int)$d['rmax'];
		$cls = ($b - $a) <= 2 ? 'b-top' : (($b - $a) <= 10 ? 'b-mid' : 'b-low');
		$h .= '<span class="badge ' . $cls . '" title="Peringkat bila nilai estimasi (Persaingan, Akreditasi) lebih menguntungkan atau lebih merugikan. Alternatif ber-V sama menempati blok peringkat yang sama.">' . ($a == $b ? '#' . $a : '#' . $a . '&ndash;#' . $b) . '</span>';
	}
	if(isset($d['pw'])){
		$kp = (isset($det['kepekaan']) && count($det['kepekaan'])) ? $det['kepekaan'] : array('iter' => 200, 'delta' => 0.25, 'topk' => 10);
		$tt = 'Dari ' . (int)$kp['iter'] . ' simulasi dengan bobot AHP digoyang acak +/-' . round($kp['delta'] * 100) . '%, prodi ini tetap masuk ' . (int)$kp['topk'] . ' besar sebanyak ' . (int)$d['pw'] . '%.';
		$h .= ($h !== '' ? '<br>' : '') . '<span class="muted" style="font-size:12px" title="' . h($tt) . '">' . (int)$kp['topk'] . ' besar: ' . (int)$d['pw'] . '%</span>';
	}
	return $h !== '' ? $h : '<span class="muted">-</span>';
}
function tabel_peringkat($rows, $kr, $mm){
	global $persAktif;
	?><div class="tcard"><div class="tw"><table class="t">
		<thead><tr><th width="80">Peringkat</th><th>Program studi &amp; kampus</th><th>Profil</th><th width="220">Nilai V</th><th>Akreditasi</th><th>Data</th><th>Kepastian</th></tr></thead>
		<tbody>
		<?php foreach($rows as $d){ ?>
		<tr>
			<td><span class="rn <?php echo rank_tampil($d) == 1 ? 'g1' : '' ?>"<?php echo rank_seri($d) ? ' title="Seri: nilai V sama dengan prodi lain pada peringkat yang sama"' : '' ?>><?php echo (rank_seri($d) ? '=' : '') . rank_tampil($d) ?></span></td>
			<td><b><?php echo h($d['nama']) ?></b><br><span class="muted"><?php echo h($d['pt'] . ' - ' . $d['kota']) ?> &middot; <?php echo h($d['rumpun']) ?></span><br><?php echo pddikti_tag($d['nama'], isset($d['pt_nama']) ? $d['pt_nama'] : $d['pt']) ?><?php echo !empty($d['cek']) ? ' <span class="muted" title="Terakhir dicocokkan admin dengan PDDikti">&middot; diverifikasi ' . h(date('d-m-Y', strtotime($d['cek']))) . '</span>' : '' ?></td>
			<td><span class="strip"><?php foreach($kr as $k){ $s = skor01($d['x'][$k['id']], $k, $mm); ?><i style="opacity:<?php echo round(0.12 + 0.88 * $s, 2) ?>" title="<?php echo h($k['kode'] . ' ' . $k['nama'] . ': ' . fmt($d['x'][$k['id']])) ?>"></i><?php } ?></span></td>
			<td><div class="wm"><span class="trk"><span class="bar" style="width:<?php echo max(2, round($d['v'] * 100)) ?>%"></span></span><b><?php echo number_format($d['v'], 4) ?></b></div></td>
			<td><?php echo badge_akr(isset($d['akr']) ? $d['akr'] : '', !empty($d['akr_exp'])) ?></td>
			<?php $sd = status_data($d, $kr, $persAktif); ?><td><span class="badge <?php echo $sd[1] ?>" title="<?php echo h($sd[2]) ?>"><?php echo h($sd[0]) ?></span></td>
			<td><?php echo rentang_tag($d) ?></td>
		</tr>
		<?php } ?>
		</tbody>
	</table></div></div><?php
}
$TOP = 25;
tabel_peringkat(array_slice($data, 0, $TOP), $kr, $mm);
if(count($data) > $TOP){ ?>
<details class="dt"><summary>Peringkat <?php echo $TOP + 1 ?> sampai <?php echo count($data) ?><?php echo $totalAlt > count($data) ? ' (dari ' . $totalAlt . ' alternatif; yang disimpan hanya ' . count($data) . ' teratas)' : '' ?></summary>
	<?php tabel_peringkat(array_slice($data, $TOP), $kr, $mm); ?>
</details>
<?php } ?>

</div>
<div class="tabpane" id="t-detail" hidden>
<h2 style="font-size:18px;margin:30px 0 4px">Rincian perhitungan</h2>
<p class="muted" style="margin-bottom:12px">Matriks menampilkan 30 prodi teratas dari <?php echo $totalAlt ?> alternatif. Seluruh alternatif ikut dihitung.</p>
<p class="muted" style="margin-bottom:12px">Kriteria yang dipakai saat analisis ini dihitung: <b><?php echo count($kr) ?></b> (<?php echo h(implode(', ', array_map(function($kk){ return $kk['kode']; }, $kr))) ?>). Kriteria yang nonaktif tidak ikut dihitung. Bila admin mengubah kriteria, hitung ulang analisis agar mengikuti pengaturan terbaru.</p>
<details class="dt"><summary>AHP: matriks perbandingan berpasangan</summary>
	<div class="tw"><table class="t"><thead><tr><th></th><?php foreach($kr as $k){ echo '<th class="r">' . h($k['kode']) . '</th>'; } ?></tr></thead><tbody>
	<?php foreach($kr as $i => $k){ echo '<tr><td><b>' . h($k['kode']) . '</b> ' . h($k['nama']) . '</td>'; foreach($kr as $j => $k2){ echo '<td class="r">' . number_format($ahp['matrix'][$i][$j], 3) . '</td>'; } echo '</tr>'; } ?>
	<tr><td><b>Jumlah kolom</b></td><?php foreach($kr as $j => $k2){ echo '<td class="r"><b>' . number_format($ahp['jumlah_kolom'][$j], 3) . '</b></td>'; } ?></tr>
	</tbody></table></div>
</details>
<details class="dt"><summary>AHP: normalisasi, bobot, dan uji konsistensi</summary>
	<div class="tw"><table class="t"><thead><tr><th></th><?php foreach($kr as $k){ echo '<th class="r">' . h($k['kode']) . '</th>'; } ?><?php if($eig){ ?><th class="r">Rata-rata baris (pendekatan)</th><?php } ?><th class="r"><?php echo $eig ? 'Bobot (vektor eigen)' : 'Bobot (rata-rata baris)' ?></th></tr></thead><tbody>
	<?php foreach($kr as $i => $k){ echo '<tr><td><b>' . h($k['kode']) . '</b> ' . h($k['nama']) . '</td>'; foreach($kr as $j => $k2){ echo '<td class="r">' . number_format($ahp['norm'][$i][$j], 4) . '</td>'; } if($eig){ echo '<td class="r">' . number_format($ahp['w_rata'][$i], 4) . '</td>'; } echo '<td class="r"><b>' . number_format($ahp['w'][$i], 4) . '</b></td></tr>'; } ?>
	</tbody></table></div>
	<div class="kv">
		<div><span>&lambda; maks</span><b><?php echo number_format($ahp['lambda'], 4) ?></b></div>
		<div><span>CI</span><b><?php echo number_format($ahp['ci'], 4) ?></b></div>
		<div><span>RI (n=<?php echo count($kr) ?>)</span><b><?php echo number_format($ahp['ri'], 2) ?></b></div>
		<div><span>CR = CI / RI</span><b><?php echo number_format($ahp['cr'], 4) ?></b></div>
	</div>
</details>
<details class="dt"><summary>TOPSIS 1: matriks keputusan (X)</summary>
	<div class="note"><?php foreach($kr as $k){ echo '<b>' . h($k['kode']) . '</b> ' . h($k['nama']) . ' (' . h($k['jenis']) . ') &nbsp; '; } ?></div>
	<?php tabel_matriks($kr, $data, 'x', null); ?>
</details>
<details class="dt"><summary>TOPSIS 2: matriks ternormalisasi (R)</summary><?php tabel_matriks($kr, $data, 'r', 4); ?></details>
<details class="dt"><summary>TOPSIS 3: matriks terbobot (Y = R x bobot AHP)</summary><?php tabel_matriks($kr, $data, 'y', 4); ?></details>
<details class="dt"><summary>TOPSIS 4: solusi ideal, jarak, dan nilai preferensi</summary>
	<div class="tw"><table class="t"><thead><tr><th>Solusi ideal</th><?php foreach($kr as $k){ echo '<th class="r">' . h($k['kode']) . '</th>'; } ?></tr></thead><tbody>
		<tr><td>A+ (terbaik)</td><?php foreach($kr as $k){ echo '<td class="r">' . number_format($det['topsis']['aplus'][$k['id']], 4) . '</td>'; } ?></tr>
		<tr><td>A- (terburuk)</td><?php foreach($kr as $k){ echo '<td class="r">' . number_format($det['topsis']['amin'][$k['id']], 4) . '</td>'; } ?></tr>
	</tbody></table></div>
	<div class="tw"><table class="t"><thead><tr><th>Peringkat</th><th>Prodi</th><th class="r">D+</th><th class="r">D-</th><th class="r">V</th></tr></thead><tbody>
	<?php foreach(array_slice($data, 0, 30) as $d){ echo '<tr><td>' . $d['rank'] . '</td><td>' . h($d['nama'] . ' (' . $d['pt'] . ')') . '</td><td class="r">' . number_format($d['dplus'], 4) . '</td><td class="r">' . number_format($d['dmin'], 4) . '</td><td class="r"><b>' . number_format($d['v'], 4) . '</b></td></tr>'; } ?>
	</tbody></table></div>
</details>
</div>
<?php if(!is_admin()){
	$rq = $db->prepare("select id, dibuat, top_prodi from analisis where id_user=? order by id desc limit 5"); $rq->execute(array(user()['id']));
	$riw = $rq->fetchAll();
	if(count($riw) > 1){ ?>
<details class="dt" style="margin-top:24px"><summary>Riwayat analisis (<?php echo count($riw) ?>)</summary>
	<div class="tw"><table class="t"><tbody>
	<?php foreach($riw as $rw){ ?>
		<tr><td><?php echo h(date('d M Y, H:i', strtotime($rw['dibuat']))) ?></td><td><b><?php echo h($rw['top_prodi']) ?></b></td><td class="r"><a class="btn btn-s" href="hasil.php?id=<?php echo (int)$rw['id'] ?>">Lihat</a></td></tr>
	<?php } ?>
	</tbody></table></div>
</details>
<?php } } ?>
<script>
(function(){
	var tabs = document.querySelectorAll('.tabs button'), panes = document.querySelectorAll('.tabpane');
	function show(k){
		var ada = false;
		Array.prototype.forEach.call(panes, function(p){ if(p.id === 't-' + k){ ada = true; } });
		if(!ada){ k = 'peringkat'; }
		Array.prototype.forEach.call(panes, function(p){ p.hidden = (p.id !== 't-' + k); });
		Array.prototype.forEach.call(tabs, function(b){ b.setAttribute('aria-selected', b.getAttribute('data-t') === k ? 'true' : 'false'); });
	}
	Array.prototype.forEach.call(tabs, function(b){
		b.addEventListener('click', function(){ var k = b.getAttribute('data-t'); show(k); if(history.replaceState){ history.replaceState(null, '', '#' + k); } });
	});
	show((location.hash || '').replace('#', ''));
})();
</script>
<?php include 'partials/footer.php'; ?>
