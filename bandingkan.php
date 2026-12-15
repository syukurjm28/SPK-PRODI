<?php
// Bandingkan Prodi: tampilan berdampingan 2-3 prodi pilihan dari satu analisis (tahap "memilih di antara finalis").
// Murni informasi tambahan: TIDAK mengubah nilai V TOPSIS. Hanya membaca (GET), tanpa tabel baru, tanpa migrasi.
// Memakai ulang: hasil analisis tersimpan (detail JSON), risiko_hitung() (lib/risiko.php), RIASEC dan konten realita (lib/riasec.php).
require 'config.php';
require_once 'lib/banding.php';
require_login();
$u = user();

// ---- ambil analisis (aturan akses sama dengan hasil.php) ----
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
if($row && !is_admin() && (int)$row['id_user'] !== (int)$u['id']){ $row = false; }

// ---- prodi yang dipilih (maksimal 3, tanpa duplikat) ----
$pilih = banding_pilihan();

$judul = 'Bandingkan Prodi'; $nav = 'bandingkan';
include 'partials/header.php';

if(!$row){ ?>
	<div class="ph"><div><h1>Bandingkan Prodi</h1></div></div>
	<div class="card empty">
		<?php echo $id ? 'Analisis tidak ditemukan.' : 'Kamu belum punya hasil analisis.' ?><br><br>
		<a class="btn btn-p" href="<?php echo is_admin() ? 'admin.php' : 'dashboard.php' ?>">Kembali</a>
	</div>
<?php
	include 'partials/footer.php'; exit;
}

$balik = 'hasil.php?id=' . (int)$row['id'];
$B = banding_hitung($db, $row, $pilih);

if($B === null){
	// belum ada 2-3 prodi terpilih (mis. dibuka dari menu): tampilkan daftar 25 teratas untuk dicentang
	$det0 = json_decode($row['detail'], true);
	$top0 = array_slice($det0['topsis']['data'], 0, 25); ?>
	<div class="ph">
		<div><h1>Bandingkan Prodi</h1><p>Pilih 2 sampai 3 prodi dari 25 peringkat teratas untuk dilihat berdampingan.</p></div>
		<div class="act"><a class="btn" href="<?php echo h($balik) ?>"><?php echo ico('back') ?>Kembali ke Hasil</a></div>
	</div>
	<form method="get" action="bandingkan.php" class="card" id="bd-pick">
		<input type="hidden" name="id" value="<?php echo (int)$row['id'] ?>">
		<?php foreach($top0 as $d){ ?>
		<label style="display:flex;gap:12px;align-items:flex-start;padding:10px 0;border-bottom:1px solid #eceff7;cursor:pointer">
			<input type="checkbox" class="bd-cek" name="p[]" value="<?php echo (int)$d['id'] ?>" style="margin-top:4px;width:18px;height:18px"<?php echo in_array((int)$d['id'], $pilih, true) ? ' checked' : '' ?>>
			<span><b>#<?php echo (int)$d['rank'] ?> <?php echo h($d['nama']) ?></b><br><span class="muted"><?php echo h($d['pt'] . ' - ' . $d['kota']) ?> &middot; V <?php echo number_format($d['v'], 4) ?></span></span>
		</label>
		<?php } ?>
		<div class="fa" style="margin-top:16px"><button class="btn btn-p" type="submit" id="bd-go" disabled>Bandingkan (<span id="bd-n">0</span> dipilih)</button></div>
	</form>
	<script>
	(function(){
		var go = document.getElementById('bd-go'), n = document.getElementById('bd-n');
		function ref(e){
			var c = document.querySelectorAll('.bd-cek'), on = 0, i;
			for(i = 0; i < c.length; i++){ if(c[i].checked){ on++; } }
			if(e && e.target.checked && on > 3){ e.target.checked = false; on--; }
			n.textContent = on; go.disabled = on < 2;
		}
		document.addEventListener('change', function(e){ if(e.target.className === 'bd-cek'){ ref(e); } });
		ref();
	})();
	</script>
<?php
	include 'partials/footer.php'; exit;
}
extract($B);   // kr, bobot, alts, sk, menang, spread, unggul, total, rk, rs, rl, selisihV, dekat, qs, ...

$rk_lb = array('aman' => array('Risiko rendah', 'b-top'), 'pertimbangkan' => array('Perlu dipertimbangkan', 'b-mid'), 'berisiko' => array('Berisiko', 'b-low'));
$rk_kt = array('sangat' => 'Sangat ketat', 'ketat' => 'Ketat', 'sedang' => 'Sedang', 'longgar' => 'Longgar', 'pts' => 'PTS, tanpa data SNBT');
$qp = ''; foreach($alts as $a){ $qp .= '&amp;p[]=' . (int)$a['id']; }
?>
<style>
.bd-wrap{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:16px;margin-bottom:16px}
.bd-card{background:#fff;border:1px solid #e3e6ef;border-radius:14px;padding:18px}
.bd-card small{font-weight:800;color:#68708f;text-transform:uppercase;letter-spacing:.04em}
.bd-card h3{margin:6px 0 2px;font-size:16px}
.bd-v{font-size:26px;font-weight:800;margin:8px 0 4px}
.bd-win{background:#e6f6f1}
.bd-bar{display:block;height:6px;border-radius:4px;background:#eceff7;margin-top:6px;overflow:hidden}
.bd-bar i{display:block;height:100%;background:#4a5ad8}
.bd-sum{background:#f4f6ff;border:1px solid #d4d9f5;color:#2f3ca3;border-radius:14px;padding:16px 18px;margin-bottom:16px;line-height:1.6}
.bd-sum ul{margin:6px 0 0;padding-left:18px}
.rk-fl{margin:8px 0 0;padding:0;list-style:none}
.rk-fl li{font-size:13.5px;line-height:1.5;padding:6px 10px;border-radius:8px;margin-top:6px}
.rk-fl li.s2{background:#fdecee;color:#a3283a}.rk-fl li.s1{background:#fff7e6;color:#8a5d06}.rk-fl li.p{background:#e6f6f1;color:#0b6b54}
.rl-b{margin-top:10px}.rl-b b{font-size:12px;text-transform:uppercase;letter-spacing:.04em}
.rl-b p{margin:3px 0 0;font-size:14px;line-height:1.5}
@media print{.act,.burger{display:none}}
</style>

<div class="ph">
	<div>
		<h1>Bandingkan Prodi</h1>
		<p><?php echo is_admin() ? h($row['nama_siswa']) . ' &middot; ' : '' ?>Dari analisis <?php echo h(date('d M Y, H:i', strtotime($row['dibuat']))) ?>. Nilai V tidak berubah, ini hanya cara membaca finalismu berdampingan.</p>
	</div>
	<div class="act"><a class="btn" href="bandingkan_pdf.php?id=<?php echo (int)$row['id'] ?><?php echo $qp ?>">Unduh PDF</a><a class="btn" href="<?php echo h($balik) ?>"><?php echo ico('back') ?>Ubah pilihan</a></div>
</div>

<div class="bd-wrap">
	<?php foreach($alts as $i => $a){ ?>
	<div class="bd-card">
		<small>Peringkat <?php echo (int)$a['rank'] ?></small>
		<h3><?php echo h($a['nama']) ?></h3>
		<div class="muted"><b><?php echo h($a['pt']) ?></b> &middot; <?php echo h($a['kota']) ?> &middot; <?php echo h($a['rumpun']) ?></div>
		<div class="bd-v"><?php echo number_format($a['v'], 4) ?></div>
		<span class="badge <?php echo $a['resmi'] ? 'b-top' : 'b-mid' ?>"><?php echo $a['resmi'] ? 'Data resmi SNPMB' : 'Data estimasi' ?></span>
		<?php echo badge_akr(isset($a['akr']) ? $a['akr'] : '', !empty($a['akr_exp'])) ?>
		<?php if(isset($a['rmin']) && isset($a['rmax'])){ ?>
		<div class="muted" style="margin-top:8px;font-size:13px">Rentang peringkat: <b><?php echo (int)$a['rmin'] == (int)$a['rmax'] ? '#' . (int)$a['rmin'] : '#' . (int)$a['rmin'] . '&ndash;#' . (int)$a['rmax'] ?></b><?php if(isset($a['pw'])){ ?> &middot; tetap 10 besar di <b><?php echo (int)$a['pw'] ?>%</b> simulasi bobot<?php } ?></div>
		<?php } ?>
		<div style="margin-top:8px"><?php echo pddikti_tag($a['nama'], isset($a['pt_nama']) ? $a['pt_nama'] : $a['pt'], 'Cek di PDDikti') ?></div>
	</div>
	<?php } ?>
</div>

<div class="bd-sum">
	<b>Ringkasan</b>
	<ul>
		<li><?php if($dekat){ ?>Selisih nilai V antarprodi hanya <b><?php echo number_format($selisihV, 4) ?></b>, jadi praktis <b>setara</b>. Jangan memutuskan dari V saja: pakai risiko, keselarasan minat, dan realita di bawah.<?php } else { ?>Selisih nilai V terbesar di antara pilihanmu <b><?php echo number_format($selisihV, 4) ?></b>. Ini menunjukkan kecocokan menurut prioritasmu, bukan jaminan lolos atau cocok.<?php } ?></li>
		<?php foreach($alts as $i => $a){ ?>
		<li><b><?php echo h($a['nama']) ?> (<?php echo h($a['pt']) ?>)</b>: <?php echo count($unggul[$i]) ? 'unggul di ' . h(banding_kata($unggul[$i])) . '.' : 'tidak unggul sendirian di kriteria mana pun.' ?></li>
		<?php } ?>
		<?php $bkr = banding_bakat_ringkas($alts, $bakat); if($bkr !== ''){ echo '<li>' . h($bkr) . '</li>'; } ?>
		<?php
		$top2 = array(); foreach($spread as $kid => $sp){ if($sp > 0.02 && count($top2) < 2){ $top2[$kid] = $sp; } }
		if(count($top2)){
			$ket = array();
			foreach($kr as $k){
				if(!isset($top2[$k['id']])){ continue; }
				$nm = array(); foreach($menang[$k['id']] as $i){ $nm[] = $alts[$i]['pt']; }
				$ket[] = '<b>' . h($k['nama']) . '</b> (bobotmu ' . round($bobot[$k['id']] * 100) . '%, unggul: ' . h(banding_kata($nm)) . ')';
			}
			echo '<li>Perbedaan yang paling menentukan: ' . implode('; ', $ket) . '.</li>';
		}
		?>
	</ul>
</div>

<h2 style="font-size:18px;margin:26px 0 4px">Per kriteria</h2>
<p class="muted" style="margin-bottom:12px">Sel hijau = paling menguntungkan di kriteria itu. Batang = posisi nilai di antara seluruh alternatif (makin penuh makin menguntungkan; pada kriteria <i>cost</i> sudah dibalik). Baris terakhir adalah jumlah skor &times; bobot sebagai gambaran sederhana, <b>bukan</b> pengganti nilai V.</p>
<div class="tcard"><div class="tw"><table class="t">
	<thead><tr><th>Kriteria</th><th class="r" width="70">Bobot</th>
		<?php foreach($alts as $a){ ?><th><?php echo h($a['nama']) ?><br><span class="muted"><?php echo h($a['pt']) ?></span></th><?php } ?>
	</tr></thead>
	<tbody>
	<?php foreach($kr as $k){ $kid = $k['id']; ?>
	<tr>
		<td><b><?php echo h($k['kode']) ?></b> <?php echo h($k['nama']) ?> <span class="chip"><?php echo h($k['jenis']) ?></span></td>
		<td class="r"><?php echo round($bobot[$kid] * 100, 1) ?>%</td>
		<?php foreach($alts as $i => $a){ $es = !empty($a['est'][$kid]); ?>
		<td class="<?php echo in_array($i, $menang[$kid], true) ? 'bd-win' : '' ?>">
			<b><?php echo banding_fmt($a['x'][$kid]) ?></b><?php echo $es ? ' <span class="chip" title="Nilai estimasi, bukan data terukur">estimasi</span>' : '' ?>
			<span class="bd-bar"><i style="width:<?php echo round($sk[$kid][$i] * 100) ?>%"></i></span>
		</td>
		<?php } ?>
	</tr>
	<?php } ?>
	<tr>
		<td colspan="2"><b>Skor &times; bobot (0 sampai 100, indikatif)</b></td>
		<?php $mxT = max($total); foreach($alts as $i => $a){ ?>
		<td class="<?php echo ($mxT - $total[$i] < 1e-9) ? 'bd-win' : '' ?>"><b><?php echo number_format($total[$i] * 100, 1) ?></b></td>
		<?php } ?>
	</tr>
	</tbody>
</table></div></div>

<h2 style="font-size:18px;margin:30px 0 4px">Apa yang bisa salah</h2>
<p class="muted" style="margin-bottom:12px">Peringatan dini dari nilai rapor, minat, keketatan, akreditasi, dan biaya (aturan sama dengan bagian <i>Cek risiko salah jurusan</i> di halaman Hasil). Bukan prediksi lolos seleksi.</p>
<div class="bd-wrap">
	<?php foreach($alts as $i => $a){ $r = isset($rk[(int)$a['id']]) ? $rk[(int)$a['id']] : null; ?>
	<div class="bd-card">
		<small><?php echo h($a['pt']) ?></small>
		<h3><?php echo h($a['nama']) ?></h3>
		<?php if($r === null){ ?>
			<p class="muted">Data risiko tidak tersedia untuk prodi ini.</p>
		<?php } else { ?>
			<div style="margin-top:6px"><span class="badge <?php echo $rk_lb[$r['level']][1] ?>"><?php echo h($rk_lb[$r['level']][0]) ?></span>
				<span class="chip">Seleksi: <?php echo h($rk_kt[$r['ketat']]) ?></span></div>
			<?php if(!count($r['flags']) && !count($r['plus'])){ ?><p class="muted" style="margin-top:8px">Tidak ada peringatan khusus.</p><?php } ?>
			<ul class="rk-fl">
				<?php foreach($r['flags'] as $f){ ?><li class="s<?php echo (int)$f[0] ?>"><?php echo h($f[1]) ?></li><?php } ?>
				<?php foreach($r['plus'] as $pl){ ?><li class="p"><?php echo h($pl) ?></li><?php } ?>
			</ul>
		<?php } ?>
	</div>
	<?php } ?>
</div>

<h2 style="font-size:18px;margin:30px 0 4px">Selaras dengan dirimu?</h2>
<?php if(!$rs){ ?>
<div class="alert al-y"><?php echo is_admin() ? 'Siswa ini belum' : 'Kamu belum' ?> mengikuti tes minat RIASEC.<?php if(!is_admin()){ ?> <a href="riasec.php"><b>Ikuti tes singkat (3 menit)</b></a> agar kolom ini menunjukkan keselarasan tipe minat dengan tiap prodi.<?php } ?></div>
<?php } else { ?>
<p class="muted" style="margin-bottom:12px">Kode RIASEC <?php echo is_admin() ? 'siswa' : 'kamu' ?>: <b><?php echo h($rs['kode']) ?></b>. <?php $adaKrBakat = false; foreach($kr as $kk){ if($kk['sumber'] === 'bakat'){ $adaKrBakat = true; } } echo $adaKrBakat ? 'Kecocokan tipe minat ini juga dihitung sebagai kriteria pada nilai V.' : 'Informasi tambahan, tidak memengaruhi nilai V.'; ?></p>
<?php } ?>
<div class="bd-wrap">
	<?php $tampil = array(); foreach($alts as $i => $a){ $ada = isset($rl[$a['program']]); ?>
	<div class="bd-card">
		<small><?php echo h($a['pt']) ?></small>
		<h3><?php echo h($a['program']) ?></h3>
		<?php if(!$ada){ ?>
			<p class="muted">Kartu realita untuk program ini belum tersedia.</p>
		<?php } else { $c = $rl[$a['program']];
			$bk = (is_array($bakat) && isset($bakat[$i])) ? $bakat[$i] : null;
			if($bk !== null){ $pct = round($bk['skor'] * 100); ?>
				<div style="margin:6px 0"><b style="font-size:22px"><?php echo $pct ?>%</b> <span class="muted">kecocokan bakat</span> <span class="chip" title="Kode RIASEC program">Kode program <?php echo h($bk['kode']) ?></span></div>
				<span class="trk"><span class="bar" style="width:<?php echo $pct ?>%"></span></span>
				<?php if($vekSiswa && function_exists('bakat_radar') && function_exists('bakat_vektor_program')){ ?>
				<div style="max-width:300px;margin:10px auto 0"><?php echo bakat_radar($vekSiswa, bakat_vektor_program($bk['kode'])) ?></div>
				<div class="bk-legenda"><span><i style="background:rgba(61,76,196,.35);border:2px solid #3d4cc4"></i>Profilmu</span><span><i style="background:rgba(18,163,127,.25);border:2px solid #12a37f"></i>Prodi ini</span></div>
				<?php } ?>
				<?php if(!is_admin()){ ?><div style="margin-top:6px;font-size:13px"><a href="bakat.php?p=<?php echo (int)$bk['id_program'] ?>">Lihat di Cocok Bakat</a></div><?php } ?>
			<?php } else if($rs){ $lb = riasec_label(riasec_kecocokan($rs['skor'], $c['riasec'])); ?>
				<div style="margin:6px 0"><span class="badge <?php echo $lb[1] ?>"><?php echo h($lb[0]) ?></span> <span class="chip" title="Kode RIASEC program">Kode program <?php echo h($c['riasec']) ?></span></div>
			<?php } else { ?>
				<div style="margin:6px 0"><span class="chip" title="Kode RIASEC program">Kode program <?php echo h($c['riasec']) ?></span></div>
			<?php }
			if(isset($tampil[$a['program']])){ ?>
				<p class="muted" style="margin-top:8px">Program yang sama dengan pilihan di sebelah, jadi isi kuliahnya serupa. Bedanya ada di kampus: kurikulum unggulan, fasilitas, akreditasi, dan biaya.</p>
			<?php } else {
				$tampil[$a['program']] = true;
				$blok = array('gambaran' => 'Yang dipelajari', 'realita' => 'Realitanya', 'cocok_jika' => 'Cocok jika kamu...', 'kurang_cocok' => 'Pikir ulang jika kamu...', 'karier' => 'Arah karier umum');
				foreach($blok as $f => $jd){ ?>
				<div class="rl-b"><b><?php echo h($jd) ?></b><p><?php echo h($c[$f]) ?></p></div>
			<?php } } ?>
			<div class="muted" style="margin-top:10px;font-size:12px">Panduan umum, bukan data resmi. Cocokkan dengan kurikulum kampus.</div>
		<?php } ?>
	</div>
	<?php } ?>
</div>

<?php if(function_exists('karier_peta')){
	$progUnik = array();
	foreach($alts as $a){ if(!isset($progUnik[$a['program']])){ $progUnik[$a['program']] = array(); } $progUnik[$a['program']][] = $a['pt']; }
	if(function_exists('karier_css')){ karier_css(); }
?>
<h2 style="font-size:18px;margin:30px 0 4px">Jalur karier setelah lulus</h2>
<p class="muted" style="margin-bottom:12px">Gambaran jalur kerja, lanjut studi, dan wirausaha dari program yang kamu bandingkan. Perkiraan peran dan penghasilan bersifat ilustrasi dari admin, bukan data resmi. Pembeda antarkampus ada pada kurikulum dan jaringan alumni, bukan pada peta ini.</p>
<?php foreach($progUnik as $pn => $pts){ $jl = (is_array($karier) && isset($karier[$pn])) ? $karier[$pn] : array(); ?>
<details class="dt"<?php echo count($progUnik) === 1 ? ' open' : '' ?>><summary>Jalur karier: <?php echo h($pn) ?> (<?php echo h(implode(', ', $pts)) ?>)</summary>
	<div style="padding:16px">
	<?php if(count($jl)){ karier_peta($pn, $jl); } else { ?>
		<p class="muted">Peta jalur untuk program ini belum disiapkan admin. <a href="karier_jalur.php?nama=<?php echo h(rawurlencode($pn)) ?>">Buka Simulasi Jalur Karier</a>.</p>
	<?php } ?>
	</div>
</details>
<?php } ?>
<?php } ?>

<h2 style="font-size:18px;margin:30px 0 4px">Pertanyaan untuk memutuskan</h2>
<div class="card">
	<ol class="muted" style="padding-left:18px;margin:0;line-height:1.8">
		<?php foreach($qs as $t){ ?><li><?php echo h($t) ?></li><?php } ?>
	</ol>
	<p class="muted" style="margin-top:10px">Pertanyaan ini dibuat dari perbedaan nyata antara prodi yang kamu pilih. Jika ada yang belum bisa dijawab, itu tanda untuk mencari tahu dulu, bukan tanda harus berhenti.</p>
</div>
<?php include 'partials/footer.php'; ?>
