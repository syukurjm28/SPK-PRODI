<?php
require 'config.php';
require_role('admin');

$KOLOM = array('pt', 'program', 'nama_resmi', 'akreditasi', 'biaya', 'daya_tampung', 'peminat', 'periode', 'sumber', 'akr_sk', 'akr_kadaluarsa');

// unduh templat CSV
if(isset($_GET['template'])){
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename="templat-impor-prodi.csv"');
	echo "\xEF\xBB\xBF" . implode(',', $KOLOM) . "\n";
	echo "UGM,Ilmu Komputer,,,,27,1237,SNBT 2025,SNPMB,,\n";
	echo "UNSOED,Teknik Informatika,Informatika,Unggul,,,,,Situs resmi kampus,123/SK/BAN-PT/2024,2029-12-31\n";
	exit;
}

// sel CSV yang diawali = + - @ dapat dijalankan sebagai rumus di Excel; beri awalan apostrof
function csv_aman($v){ $v = (string)$v; return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v; }

// unduh daftar prodi yang akreditasinya belum diketahui (kosong atau SK kedaluwarsa), siap diisi dari PDDikti lalu diimpor kembali
if(isset($_GET['templat_kosong'])){
	$q = $db->query("select t.singkatan, t.nama as nama_pt, g.nama as program, p.nama_resmi from prodi p
		join program g on g.id=p.id_program join perguruan_tinggi t on t.id=p.id_pt
		where p.akreditasi is null or p.akreditasi='' or (p.akr_kadaluarsa is not null and p.akr_kadaluarsa < curdate())
		order by t.jenis, t.singkatan, g.nama");
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename="templat-akreditasi-kosong.csv"');
	$o = fopen('php://output', 'w');
	fwrite($o, "\xEF\xBB\xBF");
	fputcsv($o, array_merge($KOLOM, array('nama_pt', 'nama_prodi_saat_ini')));   // dua kolom terakhir hanya keterangan, diabaikan saat impor
	foreach($q->fetchAll() as $r){
		$baris = array();
		foreach($KOLOM as $k){ $baris[] = ($k === 'pt') ? csv_aman($r['singkatan']) : (($k === 'program') ? csv_aman($r['program']) : ''); }
		$baris[] = csv_aman($r['nama_pt']); $baris[] = csv_aman($r['nama_resmi'] ? $r['nama_resmi'] : $r['program']);
		fputcsv($o, $baris);
	}
	fclose($o);
	exit;
}

$hasil = null;
if(is_post()){
	csrf_check();
	if(!isset($_FILES['berkas']) || $_FILES['berkas']['error'] !== UPLOAD_ERR_OK){ flash('Pilih berkas CSV terlebih dahulu.', 'err'); redirect('impor.php'); }
	if($_FILES['berkas']['size'] > 1048576){ flash('Ukuran berkas maksimal 1 MB.', 'err'); redirect('impor.php'); }
	$fh = fopen($_FILES['berkas']['tmp_name'], 'r');
	$baris1 = fgets($fh);
	$baris1 = preg_replace('/^\xEF\xBB\xBF/', '', $baris1);
	$sep = (substr_count($baris1, ';') > substr_count($baris1, ',')) ? ';' : ',';
	$head = array_map(function($x){ return strtolower(trim($x)); }, str_getcsv($baris1, $sep));
	$idx = array();
	foreach($KOLOM as $k){ $p = array_search($k, $head); if($p !== false){ $idx[$k] = $p; } }

	if(!isset($idx['pt']) || !isset($idx['program'])){
		flash('Header CSV harus memuat kolom "pt" dan "program". Unduh templat untuk contoh.', 'err'); redirect('impor.php');
	}
	$ptMap = array(); foreach($db->query("select id, singkatan, nama from perguruan_tinggi")->fetchAll() as $t){ $ptMap[strtolower($t['singkatan'])] = $t['id']; $ptMap[strtolower($t['nama'])] = $t['id']; }
	$pgMap = array(); foreach($db->query("select id, nama from program")->fetchAll() as $g){ $pgMap[strtolower($g['nama'])] = $g['id']; }

	$up = $db->prepare("insert into prodi (id_pt,id_program,nama_resmi,akreditasi,biaya,daya_tampung,peminat,periode,sumber,akr_sk,akr_kadaluarsa) values (?,?,?,?,?,?,?,?,?,?,?)
		on duplicate key update nama_resmi=coalesce(values(nama_resmi), nama_resmi), akreditasi=coalesce(values(akreditasi), akreditasi),
		biaya=coalesce(values(biaya), biaya), daya_tampung=coalesce(values(daya_tampung), daya_tampung),
		peminat=coalesce(values(peminat), peminat), periode=coalesce(values(periode), periode), sumber=coalesce(values(sumber), sumber),
		akr_sk=coalesce(values(akr_sk), akr_sk), akr_kadaluarsa=coalesce(values(akr_kadaluarsa), akr_kadaluarsa)");
	$AKR = array('unggul' => 'Unggul', 'terakreditasi unggul' => 'Terakreditasi Unggul', 'a' => 'A', 'baik sekali' => 'Baik Sekali', 'b' => 'B', 'baik' => 'Baik', 'c' => 'C',
		'terakreditasi' => 'Terakreditasi', 'terakreditasi pertama' => 'Terakreditasi Pertama', 'terakreditasi sementara' => 'Terakreditasi Sementara', 'belum terakreditasi' => 'Belum Terakreditasi');
	$ok = 0; $gagal = array(); $no = 1;
	while(($r = fgetcsv($fh, 0, $sep)) !== false){
		$no++;
		if(count($r) == 1 && trim($r[0]) === ''){ continue; }
		$g = function($k) use ($idx, $r){ return isset($idx[$k]) && isset($r[$idx[$k]]) ? trim($r[$idx[$k]]) : ''; };
		$pt = strtolower($g('pt')); $pg = strtolower($g('program'));
		if(!isset($ptMap[$pt])){ $gagal[] = "Baris $no: kampus \"" . $g('pt') . "\" tidak ditemukan"; continue; }
		if(!isset($pgMap[$pg])){ $gagal[] = "Baris $no: program \"" . $g('program') . "\" tidak ditemukan"; continue; }
		$ak = strtolower($g('akreditasi'));
		if($ak !== '' && !isset($AKR[$ak])){ $gagal[] = "Baris $no: akreditasi \"" . $g('akreditasi') . "\" tidak dikenal"; continue; }
		$int = function($v){ return ($v === '' || !is_numeric($v)) ? null : max(0, (int)$v); };
		$bi = $g('biaya'); $bi = ($bi === '' || !is_numeric($bi)) ? null : max(1, min(5, (int)$bi));
		try {
			$up->execute(array($ptMap[$pt], $pgMap[$pg], $g('nama_resmi') ?: null, $ak !== '' ? $AKR[$ak] : null, $bi,
				$int($g('daya_tampung')), $int($g('peminat')), $g('periode') ?: null, $g('sumber') ?: null,
				$g('akr_sk') ?: null, preg_match('/^\d{4}-\d{2}-\d{2}$/', $g('akr_kadaluarsa')) ? $g('akr_kadaluarsa') : null));
			$ok++;
		} catch(PDOException $e){ $gagal[] = "Baris $no: gagal disimpan"; }
	}
	fclose($fh);
	$hasil = array($ok, $gagal);
}
$judul = 'Impor Prodi'; $nav = 'prodi';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Impor Data Prodi (CSV)</h1><p>Perbarui data daya tampung, peminat, akreditasi, dan biaya dari sumber resmi secara massal.</p></div>
	<div class="act"><a class="btn" href="prodi.php"><?php echo ico('back') ?>Kembali</a></div></div>
<?php if($hasil){ ?>
<div class="alert <?php echo count($hasil[1]) ? 'al-y' : 'al-g' ?>"><b><?php echo (int)$hasil[0] ?> baris</b> berhasil diimpor<?php echo count($hasil[1]) ? ', <b>' . count($hasil[1]) . '</b> dilewati:' : '.' ?>
	<?php if(count($hasil[1])){ ?><ul style="margin:8px 0 0;padding-left:18px"><?php foreach(array_slice($hasil[1], 0, 20) as $m){ echo '<li>' . h($m) . '</li>'; } ?></ul><?php } ?></div>
<?php } ?>
<div class="grid g2">
	<form method="post" enctype="multipart/form-data" class="card">
		<?php echo csrf_field() ?>
		<h2>Unggah berkas</h2>
		<p class="muted" style="margin-bottom:16px">Baris yang pasangan kampus dan programnya sudah ada akan diperbarui, yang belum ada akan ditambahkan. <b>Sel yang dikosongkan tidak menghapus data yang sudah tersimpan</b>; hanya kolom yang terisi yang diganti. Bila mengganti akreditasi, isi juga <b>akr_sk</b> dan <b>akr_kadaluarsa</b> agar masa berlaku lama tidak terbawa.</p>
		<div class="fld"><input type="file" name="berkas" accept=".csv,text/csv" required style="height:auto;padding:10px"></div>
		<div class="fa"><button class="btn btn-p btn-lg" type="submit">Impor</button><a class="btn btn-lg" href="impor.php?template=1">Unduh templat</a><a class="btn btn-lg" href="impor.php?templat_kosong=1" title="Prodi dengan akreditasi kosong atau SK kedaluwarsa (termasuk PTN), siap diisi dari PDDikti">Unduh prodi tanpa akreditasi</a></div>
	</form>
	<div class="card">
		<h2>Format kolom</h2>
		<p class="muted" style="margin-bottom:10px">Baris pertama adalah header (pemisah koma atau titik koma). Hanya <b>pt</b> dan <b>program</b> yang wajib.</p>
		<ul class="muted" style="padding-left:18px;margin:0">
			<li><b>pt</b>: singkatan atau nama kampus (harus sudah ada di menu Kampus)</li>
			<li><b>program</b>: nama program (harus sudah ada di menu Program)</li>
			<li><b>nama_resmi</b>, <b>periode</b>, <b>sumber</b>: teks bebas</li>
			<li><b>akreditasi</b>: Unggul, Terakreditasi Unggul, A, Baik Sekali, B, Baik, C, Terakreditasi (Pertama/Sementara), atau Belum Terakreditasi</li>
			<li><b>akr_sk</b> dan <b>akr_kadaluarsa</b> (format YYYY-MM-DD): nomor SK dan masa berlaku akreditasi (opsional)</li>
			<li><b>biaya</b>: 1-5 (kosong = baseline program)</li>
			<li><b>daya_tampung</b>, <b>peminat</b>: angka. Bila keduanya terisi, kriteria persaingan dihitung dari rasionya.</li>
		</ul>
		<p class="muted" style="margin-top:10px">Sumber resmi: SNPMB (snpmb.bppp.kemdikbud.go.id) untuk daya tampung dan peminat, serta situs masing-masing kampus untuk UKT dan akreditasi.</p>
	</div>
</div>
<?php include 'partials/footer.php'; ?>
