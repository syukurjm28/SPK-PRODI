<?php
// PDF Bandingkan Prodi (2-3 prodi). Memakai MiniPDF (lib/pdf.php) dan logika bersama lib/banding.php.
require 'config.php';
require_login();
require_once __DIR__ . '/lib/pdf.php';
require_once __DIR__ . '/lib/banding.php';
$u = user();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$q = $db->prepare("select a.*, us.nama as nama_siswa, us.sekolah from analisis a join users us on us.id=a.id_user where a.id=?");
$q->execute(array($id));
$row = $q->fetch();
if(!$row || (!is_admin() && (int)$row['id_user'] !== (int)$u['id'])){ flash('Analisis tidak ditemukan.', 'err'); redirect(home_url()); }

$B = banding_hitung($db, $row, banding_pilihan());
if($B === null){ flash('Pilih 2 sampai 3 prodi untuk dibandingkan.', 'warn'); redirect('hasil.php?id=' . (int)$row['id']); }
extract($B);
$n = count($alts);

$pdf = new MiniPDF();
$M = 40; $CW = $pdf->W - 2 * $M; $BOT = $pdf->H - 56;
$INK = array(21, 26, 58); $PRI = array(61, 76, 196); $MUT = array(104, 112, 143); $LINE = array(226, 229, 240);
$BG = array(246, 247, 252); $AMB = array(232, 163, 23); $WHITE = array(255, 255, 255); $TXT = array(28, 33, 64);
$GRN = array(10, 110, 92); $RED = array(163, 40, 58); $YEL = array(138, 93, 6);
$JUDUL = 'Perbandingan Program Studi';

// ---- kepala halaman pertama ----
$pdf->addPage();
$pdf->fill($INK); $pdf->rect(0, 0, $pdf->W, 92);
$pdf->fill($PRI); $pdf->rect($M, 30, 26, 26);
$pdf->font(true, 11); $pdf->fill($WHITE); $pdf->text($M + 36, 48, APP_NAME);
$pdf->font(true, 20); $pdf->text($M, 80, $JUDUL);
$pdf->font(false, 9); $pdf->fill(array(201, 208, 245));
$pdf->text($pdf->W - $M, 48, 'Metode AHP + TOPSIS', 'R');

$y = 118;
$info = array(
	array('Nama siswa', $row['nama_siswa']),
	array('Asal sekolah', $row['sekolah'] ? $row['sekolah'] : '-'),
	array('Tanggal analisis', date('d-m-Y H:i', strtotime($row['dibuat']))),
	array('Prodi dibandingkan', $n . ' prodi'),
);
foreach($info as $r){
	$pdf->font(false, 9.5); $pdf->fill($MUT); $pdf->text($M, $y, $r[0]);
	$pdf->font(true, 9.5); $pdf->fill($TXT); $pdf->text($M + 110, $y, $pdf->fit($r[1], $CW - 110));
	$y += 15;
}
$y += 10;

$newPage = function() use (&$pdf, &$y, $M, $INK, $WHITE, $JUDUL){
	$pdf->addPage();
	$pdf->fill($INK); $pdf->rect(0, 0, $pdf->W, 34);
	$pdf->font(true, 10); $pdf->fill($WHITE); $pdf->text($M, 22, APP_NAME . ' - ' . $JUDUL);
	$y = 58;
};
$judulBagian = function($t) use (&$pdf, &$y, $M, $TXT, $PRI){
	$pdf->fill($PRI); $pdf->rect($M, $y - 11, 3, 14);
	$pdf->font(true, 12); $pdf->fill($TXT); $pdf->text($M + 10, $y, $t);
	$y += 16;
};
// daftar berpoin dengan pembungkus kata dan pemotongan halaman
$poin = function($items, $size = 9, $mark = '-') use (&$pdf, &$y, $M, $CW, $BOT, $TXT, &$newPage){
	foreach($items as $c){
		$ls = $pdf->wrap($c, $CW - 14, 5);
		if($y + 12.5 * count($ls) > $BOT){ $newPage(); }
		$pdf->font(false, $size); $pdf->fill($TXT);
		foreach($ls as $li => $ln){ if($li == 0){ $pdf->text($M, $y, $mark); } $pdf->text($M + 12, $y, $ln); $y += 12.5; }
		$y += 3;
	}
};

// ---- prodi yang dibandingkan ----
$judulBagian('Prodi yang dibandingkan');
$gap = 10; $bw = ($CW - $gap * ($n - 1)) / $n; $bh = 112;
foreach($alts as $i => $d){
	$x = $M + $i * ($bw + $gap);
	$pdf->fill($BG); $pdf->rect($x, $y, $bw, $bh);
	$pdf->fill($PRI); $pdf->rect($x, $y, $bw, 4);
	$pdf->font(true, 8.5); $pdf->fill($MUT); $pdf->text($x + 10, $y + 20, 'PERINGKAT ' . $d['rank']);
	$pdf->font(true, 11); $pdf->fill($TXT);
	$ly = $y + 36;
	foreach($pdf->wrap($d['nama'], $bw - 20, 2) as $ln){ $pdf->text($x + 10, $ly, $ln); $ly += 13; }
	$pdf->font(false, 9); $pdf->fill($MUT); $pdf->text($x + 10, $y + 68, $pdf->fit($d['pt'] . ' - ' . $d['kota'], $bw - 20));
	$pdf->text($x + 10, $y + 80, $pdf->fit(($d['resmi'] ? 'Data resmi SNPMB' : 'Data estimasi') . ' | ' . ((isset($d['akr']) && $d['akr'] !== '') ? $d['akr'] : 'akreditasi -'), $bw - 20));
	$pdf->font(true, 20); $pdf->fill($PRI); $pdf->text($x + 10, $y + 104, number_format($d['v'], 4));
}
$y += $bh + 22;

// ---- ringkasan ----
if($y + 60 > $BOT){ $newPage(); }
$judulBagian('Ringkasan');
$poin($ringkas);
$y += 10;

// ---- per kriteria ----
$nameW = 165; $bobW = 44; $c0 = $nameW + $bobW + 6; $cw = ($CW - $c0) / $n;
$kepala = function() use (&$pdf, &$y, $M, $CW, $BG, $MUT, $alts, $c0, $cw, $nameW, $bobW){
	$pdf->fill($BG); $pdf->rect($M, $y - 11, $CW, 18);
	$pdf->font(true, 8.5); $pdf->fill($MUT);
	$pdf->text($M + 6, $y + 1, 'Kriteria');
	$pdf->text($M + $nameW + $bobW, $y + 1, 'Bobot', 'R');
	foreach($alts as $i => $a){ $pdf->text($M + $c0 + $i * $cw + 6, $y + 1, $pdf->fit($a['pt'], $cw - 10)); }
	$y += 18;
};
if($y + 40 + 16 * (count($kr) + 2) > $BOT){ $newPage(); }
$judulBagian('Per kriteria');
$kepala();
foreach($kr as $k){
	$kid = $k['id'];
	if($y + 16 > $BOT){ $newPage(); $kepala(); }
	$pdf->font(false, 9); $pdf->fill($TXT); $pdf->text($M + 6, $y, $pdf->fit($k['kode'] . ' ' . $k['nama'], $nameW - 10));
	$pdf->fill($MUT); $pdf->text($M + $nameW + $bobW, $y, round($bobot[$kid] * 100, 1) . '%', 'R');
	foreach($alts as $i => $a){
		$menang_i = in_array($i, $menang[$kid], true);
		$pdf->font($menang_i, 9); $pdf->fill($menang_i ? $GRN : $TXT);
		$pdf->text($M + $c0 + $i * $cw + 6, $y, banding_fmt($a['x'][$kid]) . (!empty($a['est'][$kid]) ? ' (est.)' : ''));
	}
	$pdf->stroke($LINE); $pdf->line($M, $y + 5, $M + $CW, $y + 5, 0.4);
	$y += 16;
}
$mxT = max($total);
if($y + 16 > $BOT){ $newPage(); $kepala(); }
$pdf->font(true, 9); $pdf->fill($TXT); $pdf->text($M + 6, $y, 'Skor x bobot (0-100, indikatif)');
foreach($alts as $i => $a){
	$w = ($mxT - $total[$i] < 1e-9);
	$pdf->fill($w ? $GRN : $TXT); $pdf->text($M + $c0 + $i * $cw + 6, $y, number_format($total[$i] * 100, 1));
}
$y += 14;
$pdf->font(false, 8); $pdf->fill($MUT);
$pdf->text($M, $y, 'Tebal hijau = paling menguntungkan pada kriteria itu. Baris terakhir bukan pengganti nilai V.');
$y += 24;

// ---- risiko ----
$rkLab = array('aman' => 'Risiko rendah', 'pertimbangkan' => 'Perlu dipertimbangkan', 'berisiko' => 'Berisiko');
$rkKt = array('sangat' => 'Seleksi sangat ketat', 'ketat' => 'Seleksi ketat', 'sedang' => 'Seleksi sedang', 'longgar' => 'Seleksi longgar', 'pts' => 'PTS, tanpa data SNBT');
if($y + 90 > $BOT){ $newPage(); }
$judulBagian('Apa yang bisa salah');
foreach($alts as $d){
	if(!isset($rk[(int)$d['id']])){ continue; }
	$r = $rk[(int)$d['id']];
	$lines = array();
	foreach($r['flags'] as $f){ foreach($pdf->wrap(($f[0] == 2 ? '[!] ' : '[~] ') . $f[1], $CW - 14, 3) as $ln){ $lines[] = $ln; } }
	foreach($r['plus'] as $pl){ foreach($pdf->wrap('[+] ' . $pl, $CW - 14, 2) as $ln){ $lines[] = $ln; } }
	if(!count($lines)){ $lines[] = 'Tidak ada peringatan khusus.'; }
	if($y + 18 + 11.5 * count($lines) > $BOT){ $newPage(); }
	$pdf->font(true, 9.5); $pdf->fill($TXT);
	$pdf->text($M, $y, $pdf->fit($d['rank'] . '. ' . $d['nama'] . ' - ' . $d['pt'], $CW - 190));
	$pdf->font(true, 8.5); $pdf->fill($r['level'] === 'aman' ? $GRN : ($r['level'] === 'berisiko' ? $RED : $YEL));
	$pdf->text($M + $CW, $y, $rkLab[$r['level']] . ' | ' . $rkKt[$r['ketat']], 'R');
	$y += 13;
	$pdf->font(false, 8.5); $pdf->fill($MUT);
	foreach($lines as $ln){ $pdf->text($M + 8, $y, $ln); $y += 11.5; }
	$y += 6;
}
$pdf->font(false, 8); $pdf->fill($MUT);
$pdf->text($M, $y, '[!] peringatan berat, [~] ringan, [+] pendukung. Bukan prediksi lolos seleksi.');
$y += 24;

// ---- minat RIASEC ----
if($y + 70 > $BOT){ $newPage(); }
$judulBagian('Keselarasan minat dan bakat (RIASEC)');
if(!$rs){
	$poin(array('Siswa belum mengikuti tes minat RIASEC, sehingga keselarasan minat belum dapat ditampilkan.'));
} else {
	$ket = array();
	foreach($alts as $i => $a){
		if(is_array($bakat) && isset($bakat[$i])){
			$ket[] = $a['nama'] . ' (' . $a['pt'] . '): kecocokan bakat ' . round($bakat[$i]['skor'] * 100) . '% (kode siswa ' . $rs['kode'] . ', kode program ' . $bakat[$i]['kode'] . ').';
		} else if(isset($rl[$a['program']])){
			$lb = riasec_label(riasec_kecocokan($rs['skor'], $rl[$a['program']]['riasec']));
			$ket[] = $a['nama'] . ' (' . $a['pt'] . '): ' . $lb[0] . '. Kode siswa ' . $rs['kode'] . ', kode program ' . $rl[$a['program']]['riasec'] . '.';
		} else {
			$ket[] = $a['nama'] . ' (' . $a['pt'] . '): kartu realita program belum tersedia.';
		}
	}
	$poin($ket);
}
$y += 10;

// ---- pertanyaan penentu ----
if($y + 60 > $BOT){ $newPage(); }
$judulBagian('Pertanyaan untuk memutuskan');
foreach($qs as $i => $t){ $poin(array($t), 9, ($i + 1) . '.'); }
$y += 10;

// ---- catatan ----
if($y + 60 > $BOT){ $newPage(); }
$judulBagian('Catatan');
$poin(array(
	'Perbandingan ini adalah informasi tambahan dan tidak mengubah nilai V hasil TOPSIS. Skor x bobot hanya gambaran sederhana, bukan pengganti V.',
	'Nilai bertanda (est.) adalah estimasi, bukan data terukur. Verifikasi akreditasi dan status prodi di PDDikti: ' . PDDIKTI_URL_PRODI . ' (cari dengan nama prodi dan kampus).',
	'Peringatan risiko berasal dari nilai rapor, minat, keketatan, akreditasi, dan biaya relatif; bukan prediksi lolos seleksi.',
	'Hasil ini mendukung keputusan, bukan keputusan akhir. Diskusikan dengan orang tua dan guru BK.',
));

$pdf->footers(APP_NAME . ' - ' . $JUDUL);
$nama = preg_replace('/[^A-Za-z0-9]+/', '-', $row['nama_siswa']);
$pdf->output('perbandingan-prodi-' . trim($nama, '-') . '-' . (int)$row['id'] . '.pdf');
