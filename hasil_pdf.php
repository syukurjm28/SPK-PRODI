<?php
require 'config.php';
require_login();
require_once __DIR__ . '/lib/pdf.php';
$u = user();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$q = $db->prepare("select a.*, us.nama as nama_siswa, us.sekolah from analisis a join users us on us.id=a.id_user where a.id=?");
$q->execute(array($id));
$row = $q->fetch();
if(!$row || (!is_admin() && (int)$row['id_user'] !== (int)$u['id'])){ flash('Analisis tidak ditemukan.', 'err'); redirect(home_url()); }

$det = json_decode($row['detail'], true);
$kr = $det['kriteria']; $ahp = $det['ahp']; $data = $det['topsis']['data'];
$bobot = $det['bobot'];
$totalAlt = isset($det['filter']) ? (int)$det['filter']['sesudah'] : count($data);

$pdf = new MiniPDF();
$M = 40; $CW = $pdf->W - 2 * $M; $BOT = $pdf->H - 56;
$INK = array(21, 26, 58); $PRI = array(61, 76, 196); $MUT = array(104, 112, 143); $LINE = array(226, 229, 240);
$BG = array(246, 247, 252); $AMB = array(232, 163, 23); $WHITE = array(255, 255, 255); $TXT = array(28, 33, 64);

// alternatif ber-V sama berbagi peringkat (sama dengan halaman Hasil): id => array(awal, akhir); blok di batas data tersimpan bisa terpotong
$blok = peringkat_blok($data);
$persAktif = false; foreach($kr as $kk){ if($kk['sumber'] === 'persaingan'){ $persAktif = true; } }
$rkNo = function($d) use ($blok){ return isset($blok[$d['id']]) ? $blok[$d['id']][0] : $d['rank']; };
$rkSeri = function($d) use ($blok){ return isset($blok[$d['id']]) && $blok[$d['id']][1] > $blok[$d['id']][0]; };
// status data: 'Resmi' hanya bila kriteria Persaingan aktif; 'Estimasi' = ada nilai kriteria aktif yang ditaksir; selain itu 'Terukur'
$stData = function($d) use ($persAktif){
	if($persAktif && !empty($d['resmi'])){ return array('Resmi', array(10, 110, 92)); }
	if(!empty($d['est'])){ return array('Estimasi', array(138, 93, 6)); }
	return array('Terukur', array(10, 110, 92));
};

// ---- kepala halaman pertama ----
$pdf->addPage();
$pdf->fill($INK); $pdf->rect(0, 0, $pdf->W, 92);
$pdf->fill($PRI); $pdf->rect($M, 30, 26, 26);
$pdf->font(true, 11); $pdf->fill($WHITE); $pdf->text($M + 36, 48, APP_NAME);
$pdf->font(true, 20); $pdf->text($M, 80, 'Laporan Rekomendasi Program Studi');
$pdf->font(false, 9); $pdf->fill(array(201, 208, 245));
$pdf->text($pdf->W - $M, 48, 'Metode AHP + TOPSIS', 'R');

$y = 118;
$info = array(
	array('Nama siswa', $row['nama_siswa']),
	array('Asal sekolah', $row['sekolah'] ? $row['sekolah'] : '-'),
	array('Tanggal analisis', date('d-m-Y H:i', strtotime($row['dibuat']))),
	array('Alternatif dinilai', isset($det['filter']) ? $det['filter']['sesudah'] . ' dari ' . $det['filter']['total'] . ' prodi' : count($data) . ' prodi'),
	array('Filter kampus', isset($det['filter'])
		? ($det['filter']['jenis'] !== '' ? $det['filter']['jenis'] : 'Semua jenis PT') . ' | ' . (count($det['filter']['prov']) ? implode(', ', $det['filter']['prov']) : 'Semua wilayah')
		: 'Semua jenis PT | Semua wilayah'),
	array('Konsistensi AHP', 'CR = ' . number_format($row['cr'], 3) . ($row['konsisten'] ? ' (konsisten)' : ' (kurang konsisten, batas 0,1)')),
);
foreach($info as $r){
	$pdf->font(false, 9.5); $pdf->fill($MUT); $pdf->text($M, $y, $r[0]);
	$pdf->font(true, 9.5); $pdf->fill($TXT); $pdf->text($M + 110, $y, $pdf->fit($r[1], $CW - 110));
	$y += 15;
}
$y += 10;

// fungsi pembantu
$newPage = function() use (&$pdf, &$y, $M, $INK, $WHITE){
	$pdf->addPage();
	$pdf->fill($INK); $pdf->rect(0, 0, $pdf->W, 34);
	$pdf->font(true, 10); $pdf->fill($WHITE); $pdf->text($M, 22, APP_NAME . ' - Laporan Rekomendasi Program Studi');
	$y = 58;
};
$judulBagian = function($t) use (&$pdf, &$y, $M, $TXT, $PRI){
	$pdf->fill($PRI); $pdf->rect($M, $y - 11, 3, 14);
	$pdf->font(true, 12); $pdf->fill($TXT); $pdf->text($M + 10, $y, $t);
	$y += 16;
};

// ---- tiga teratas ----
$judulBagian('Tiga rekomendasi teratas');
$bw = ($CW - 20) / 3; $bh = 104;
foreach(array_slice($data, 0, 3) as $i => $d){
	$x = $M + $i * ($bw + 10);
	$pdf->fill($BG); $pdf->rect($x, $y, $bw, $bh);
	$nr = $rkNo($d);
	$pdf->fill($nr == 1 ? $AMB : ($nr == 2 ? array(154, 163, 196) : array(197, 138, 91))); $pdf->rect($x, $y, $bw, 4);
	$pdf->font(true, 8.5); $pdf->fill($MUT); $pdf->text($x + 10, $y + 20, 'PERINGKAT ' . $nr . ($rkSeri($d) ? ' (SERI)' : ''));
	$pdf->font(true, 11); $pdf->fill($TXT);
	$ly = $y + 36;
	foreach($pdf->wrap($d['nama'], $bw - 20, 2) as $ln){ $pdf->text($x + 10, $ly, $ln); $ly += 13; }
	$pdf->font(false, 9); $pdf->fill($MUT); $pdf->text($x + 10, $y + 66, $pdf->fit($d['pt'] . ' - ' . $d['kota'], $bw - 20));
	$pdf->font(true, 20); $pdf->fill($PRI); $pdf->text($x + 10, $y + 92, number_format($d['v'], 4));
}
$y += $bh + 22;

// ---- cek risiko salah jurusan (tiga teratas) ----
require_once __DIR__ . '/lib/risiko.php';
$rkLab = array('aman' => 'Risiko rendah', 'pertimbangkan' => 'Perlu dipertimbangkan', 'berisiko' => 'Berisiko');
$rkAll = (isset($det['risiko']) && is_array($det['risiko']) && count($det['risiko'])) ? $det['risiko'] : risiko_hitung($db, (int)$row['id_user'], array_slice($data, 0, 25));
if(count($rkAll)){
	if($y + 90 > $BOT){ $newPage(); }
	$judulBagian('Cek risiko salah jurusan (tiga teratas)');
	foreach(array_slice($data, 0, 3) as $d){
		if(!isset($rkAll[(int)$d['id']])){ continue; }
		$r = $rkAll[(int)$d['id']];
		$lines = array();
		foreach($r['flags'] as $f){
			foreach($pdf->wrap(($f[0] == 2 ? '[!] ' : '[~] ') . $f[1], $CW - 14, 3) as $ln){ $lines[] = $ln; }
		}
		if(!count($lines)){ $lines[] = 'Tidak ada peringatan khusus.'; }
		if($y + 18 + 11.5 * count($lines) > $BOT){ $newPage(); }
		$pdf->font(true, 9.5); $pdf->fill($TXT);
		$pdf->text($M, $y, $pdf->fit(($rkSeri($d) ? '=' : '') . $rkNo($d) . '. ' . $d['nama'] . ' - ' . $d['pt'], $CW - 150));
		$pdf->font(true, 8.5); $pdf->fill($r['level'] === 'aman' ? array(10, 110, 92) : ($r['level'] === 'berisiko' ? array(163, 40, 58) : array(138, 93, 6)));
		$pdf->text($M + $CW, $y, $rkLab[$r['level']], 'R');
		$y += 13;
		$pdf->font(false, 8.5); $pdf->fill($MUT);
		foreach($lines as $ln){ $pdf->text($M + 8, $y, $ln); $y += 11.5; }
		$y += 6;
	}
	$pdf->font(false, 8); $pdf->fill($MUT);
	$pdf->text($M, $y, '[!] peringatan berat, [~] peringatan ringan. Bukan prediksi lolos seleksi.');
	$y += 22;
}

// ---- prioritas AHP ----
$judulBagian('Prioritas kriteria (hasil AHP)');
$maks = max($ahp['w']);
foreach($kr as $i => $k){
	$w = $ahp['w'][$i];
	$pdf->font(false, 9.5); $pdf->fill($TXT); $pdf->text($M, $y, $pdf->fit($k['kode'] . '  ' . $k['nama'], 190));
	$pdf->font(false, 8); $pdf->fill($MUT); $pdf->text($M + 195, $y, $k['jenis']);
	$pdf->fill($LINE); $pdf->rect($M + 245, $y - 8, 190, 8);
	$pdf->fill($PRI); $pdf->rect($M + 245, $y - 8, max(2, 190 * $w / $maks), 8);
	$pdf->font(true, 9.5); $pdf->fill($TXT); $pdf->text($M + $CW, $y, number_format($w * 100, 1) . '%', 'R');
	$y += 16;
}
$y += 14;

// ---- tabel peringkat ----
$batas = min(25, count($data));
$kepalaTabel = function() use (&$pdf, &$y, $M, $CW, $BG, $MUT){
	$pdf->fill($BG); $pdf->rect($M, $y - 11, $CW, 18);
	$pdf->font(true, 8.5); $pdf->fill($MUT);
	$pdf->text($M + 6, $y + 1, 'No');
	$pdf->text($M + 34, $y + 1, 'Program studi');
	$pdf->text($M + 190, $y + 1, 'Kampus');
	$pdf->text($M + 256, $y + 1, 'Nilai V');
	$pdf->text($M + 372, $y + 1, 'Akreditasi');
	$pdf->text($M + $CW - 6, $y + 1, 'Data', 'R');
	$y += 18;
};
if($y + 60 > $BOT){ $newPage(); }
$judulBagian('Peringkat program studi (' . $batas . ' teratas dari ' . $totalAlt . ')');
$kepalaTabel();
foreach(array_slice($data, 0, $batas) as $i => $d){
	if($y + 16 > $BOT){ $newPage(); $kepalaTabel(); }
	if($i % 2 == 1){ $pdf->fill($BG); $pdf->rect($M, $y - 11, $CW, 16); }
	$pdf->font(true, 9); $pdf->fill($rkNo($d) == 1 ? $AMB : $TXT); $pdf->text($M + 6, $y, ($rkSeri($d) ? '=' : '') . $rkNo($d));
	$pdf->font(false, 9); $pdf->fill($TXT); $pdf->text($M + 34, $y, $pdf->fit($d['nama'], 150));
	$pdf->fill($MUT); $pdf->text($M + 190, $y, $pdf->fit($d['pt'], 62));
	$pdf->fill($LINE); $pdf->rect($M + 256, $y - 7, 62, 7);
	$pdf->fill($PRI); $pdf->rect($M + 256, $y - 7, max(2, 62 * $d['v']), 7);
	$pdf->fill($TXT); $pdf->text($M + 322, $y, number_format($d['v'], 4));
	$akr = (isset($d['akr']) && $d['akr'] !== '') ? $d['akr'] . (!empty($d['akr_exp']) ? '*' : '') : '-';
	$pdf->fill($TXT); $pdf->text($M + 372, $y, $pdf->fit($akr, 70));
	$sd = $stData($d);
	$pdf->font(false, 8); $pdf->fill($sd[1]);
	$pdf->text($M + $CW - 6, $y, $sd[0], 'R');
	$y += 16;
}
$y += 14;

// ---- rincian AHP ----
$n = count($kr);
if($y + 40 + 18 * ($n + 3) > $BOT){ $newPage(); }
$judulBagian('Rincian AHP: matriks perbandingan berpasangan');
$c0 = 150; $cw = ($CW - $c0) / $n;
$pdf->fill($BG); $pdf->rect($M, $y - 11, $CW, 17);
$pdf->font(true, 8); $pdf->fill($MUT);
foreach($kr as $j => $k){ $pdf->text($M + $c0 + $j * $cw + $cw - 6, $y, $k['kode'], 'R'); }
$y += 17;
foreach($kr as $i => $k){
	$pdf->font(false, 8.5); $pdf->fill($TXT); $pdf->text($M + 6, $y, $pdf->fit($k['kode'] . ' ' . $k['nama'], $c0 - 10));
	foreach($kr as $j => $k2){ $pdf->text($M + $c0 + $j * $cw + $cw - 6, $y, number_format($ahp['matrix'][$i][$j], 3), 'R'); }
	$pdf->stroke($LINE); $pdf->line($M, $y + 5, $M + $CW, $y + 5, 0.4);
	$y += 16;
}
$y += 6;
$pdf->font(false, 9); $pdf->fill($MUT);
$pdf->text($M, $y, 'lambda maks = ' . number_format($ahp['lambda'], 4) . '   CI = ' . number_format($ahp['ci'], 4) . '   RI = ' . number_format($ahp['ri'], 2) . '   CR = ' . number_format($ahp['cr'], 4));
$y += 26;

// ---- catatan ----
if($y + 70 > $BOT){ $newPage(); }
$judulBagian('Catatan');
$cat = array(
	'Nilai V (0-1) menunjukkan kedekatan prodi dengan kondisi ideal menurut prioritas siswa; makin mendekati 1 makin sesuai.',
	'Data "Resmi" memakai daya tampung dan peminat SNBT dari SNPMB (hanya bila kriteria Persaingan aktif). "Estimasi" berarti ada nilai kriteria aktif yang ditaksir, sehingga perlu diverifikasi pada situs resmi kampus; "Terukur" berarti tidak ada nilai yang ditaksir.',
	'Skor prospek kerja, potensi penghasilan, dan biaya relatif bersifat penilaian kualitatif (skala 1-5), bukan angka resmi.',
	'Akreditasi prodi PTS bersumber dari Data Akreditasi Prodi LLDIKTI Wilayah VI (Jawa Tengah). Tanda * berarti SK akreditasi sudah kedaluwarsa dan dianggap belum diketahui; PTN belum memiliki data akreditasi pada sistem ini.',
	'Nilai kriteria yang tidak terukur (estimasi, mis. akreditasi yang kosong atau kedaluwarsa) diuji dengan analisis skenario; rentang peringkat ditampilkan pada halaman Hasil di aplikasi.' . ($persAktif ? ' Prodi PTS tanpa data SNBT diberi nilai Persaingan netral (median data resmi).' : '') . ' Kestabilan terhadap bobot diuji dengan simulasi Monte Carlo (bobot digoyang acak +/-25%).',
	'Verifikasi akreditasi dan status prodi di PDDikti: ' . PDDIKTI_URL_PRODI . ' (cari dengan nama prodi dan kampus).',
	'Hasil ini adalah rekomendasi pendukung keputusan, bukan keputusan akhir. Pertimbangkan juga kondisi keluarga, lokasi, dan konsultasi dengan guru BK.',
);
// perhatian khusus untuk analisis ini ditaruh paling atas
$nTop = isset($blok[$data[0]['id']]) ? $blok[$data[0]['id']][1] : 1;
if($nTop > 1){ array_unshift($cat, ($nTop >= count($data) ? 'Sedikitnya ' . $nTop : $nTop) . ' prodi berbagi peringkat 1 dengan nilai V yang sama (ditandai = pada tabel). Perlakukan prodi yang berbagi peringkat sebagai setara dan bandingkan lewat situs resmi kampus atau PDDikti.'); }
if(!empty($det['peringatan']['lokasi_kosong'])){ array_unshift($cat, 'Kriteria Lokasi Kampus berbobot ' . round($det['peringatan']['lokasi_kosong'] * 100, 1) . '% dalam prioritas ini, tetapi wilayah atau kota kuliah belum diisi, sehingga semua kampus dinilai sama pada kriteria itu dan bobotnya tidak memengaruhi urutan.'); }
$pdf->font(false, 9); $pdf->fill($TXT);
foreach($cat as $c){
	if($y + 50 > $BOT){ $newPage(); $pdf->font(false, 9); $pdf->fill($TXT); }   // catatan panjang tidak boleh meluber melewati batas halaman
	foreach($pdf->wrap($c, $CW - 12, 4) as $li => $ln){ if($li == 0){ $pdf->text($M, $y, '-'); } $pdf->text($M + 10, $y, $ln); $y += 12.5; }
	$y += 3;
}

$pdf->footers(APP_NAME . ' - Laporan Rekomendasi Program Studi');
$nama = preg_replace('/[^A-Za-z0-9]+/', '-', $row['nama_siswa']);
$pdf->output('rekomendasi-prodi-' . trim($nama, '-') . '-' . (int)$row['id'] . '.pdf');
