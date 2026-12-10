<?php
// Cek Risiko Salah Jurusan: lampu peringatan per prodi + strategi 3 pilihan (impian, realistis, cadangan).
// Murni informasi tambahan: TIDAK mengubah nilai V TOPSIS dan BUKAN prediksi lolos seleksi.
// Ambang adalah pilihan analis (bukan standar baku); ubah konstanta di bawah bila perlu.
require_once __DIR__ . '/riasec.php';

if(!defined('RISIKO_NILAI_MERAH')){ define('RISIKO_NILAI_MERAH', 70); }    // nilai mapel kunci di bawah ini = peringatan berat
if(!defined('RISIKO_NILAI_KUNING')){ define('RISIKO_NILAI_KUNING', 78); }  // di bawah ini = peringatan ringan
if(!defined('RISIKO_RASIO_SANGAT')){ define('RISIKO_RASIO_SANGAT', 30); }  // peminat per kursi: sangat ketat
if(!defined('RISIKO_RASIO_KETAT')){ define('RISIKO_RASIO_KETAT', 15); }
if(!defined('RISIKO_RASIO_SEDANG')){ define('RISIKO_RASIO_SEDANG', 7); }

// Mengembalikan id prodi => array(level, skor, flags[[sev, teks]], plus[], ketat, rasio, est)
// level: aman | pertimbangkan | berisiko ; sev: 2 = berat, 1 = ringan
function risiko_hitung($db, $uid, $alts){
	$out = array();
	if(!count($alts)){ return $out; }
	$ids = array();
	foreach($alts as $a){ $ids[] = (int)$a['id']; }
	$q = $db->prepare("select p.id, p.id_program, p.peminat, p.daya_tampung, p.akreditasi, p.akr_kadaluarsa, p.biaya as p_biaya,
			g.id_rumpun, g.nama as program, g.persaingan, g.biaya as g_biaya, r.nama as rumpun, t.jenis
		from prodi p join program g on g.id=p.id_program join rumpun r on r.id=g.id_rumpun
		join perguruan_tinggi t on t.id=p.id_pt where p.id in (" . implode(',', array_fill(0, count($ids), '?')) . ")");
	$q->execute($ids);
	$info = array();
	foreach($q->fetchAll() as $r){ $info[(int)$r['id']] = $r; }
	// median rasio peminat/daya tampung resmi per program, dipakai untuk prodi PTN sejenis yang datanya belum ada
	// (aturan yang sama dengan lib/analisis.php, agar kartu risiko dan peringkat tidak saling bertentangan)
	$medProg = array();
	$progIds = array();
	foreach($info as $r){ $progIds[(int)$r['id_program']] = true; }
	if(count($progIds)){
		$pq = $db->prepare("select id_program, peminat / daya_tampung as r from prodi where peminat > 0 and daya_tampung > 0 and id_program in (" . implode(',', array_fill(0, count($progIds), '?')) . ")");
		$pq->execute(array_keys($progIds));
		$vals = array();
		foreach($pq->fetchAll() as $r){ $vals[(int)$r['id_program']][] = (float)$r['r']; }
		foreach($vals as $pg => $v){ sort($v); $n = count($v); $medProg[$pg] = ($n % 2) ? $v[(int)($n / 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2; }
	}

	$nilai = array(); $namaMapel = array(); $minat = array(); $pm = array(); $kodeProg = array();
	$q = $db->prepare("select n.id_mapel, n.nilai, m.nama from siswa_nilai n join mapel m on m.id=n.id_mapel where n.id_user=?");
	$q->execute(array($uid));
	foreach($q->fetchAll() as $r){ $nilai[(int)$r['id_mapel']] = (float)$r['nilai']; $namaMapel[(int)$r['id_mapel']] = $r['nama']; }
	$q = $db->prepare("select id_rumpun, skor from siswa_minat where id_user=?");
	$q->execute(array($uid));
	foreach($q->fetchAll() as $r){ $minat[(int)$r['id_rumpun']] = (int)$r['skor']; }
	foreach($db->query("select id_program, id_mapel, bobot from program_mapel")->fetchAll() as $r){ $pm[(int)$r['id_program']][(int)$r['id_mapel']] = (int)$r['bobot']; }
	try{ foreach($db->query("select id_program, riasec from program_realita")->fetchAll() as $r){ $kodeProg[(int)$r['id_program']] = $r['riasec']; } } catch(Exception $e){}
	$rs = riasec_ambil($db, $uid);

	foreach($ids as $id){
		if(!isset($info[$id])){ continue; }
		$p = $info[$id]; $flags = array(); $plus = array();
		$idProg = (int)$p['id_program'];

		// 1. Kesiapan akademik pada mapel kunci (bobot >= 4)
		$lemah = null; $kuat = 0; $jml = 0;
		if(isset($pm[$idProg])){
			foreach($pm[$idProg] as $m => $b){
				if($b < 4 || !isset($nilai[$m])){ continue; }
				$jml++;
				if($nilai[$m] >= 85){ $kuat++; }
				if($lemah === null || $nilai[$m] < $lemah[1]){ $lemah = array($m, $nilai[$m], $b); }
			}
		}
		if($lemah !== null){
			$tx = $namaMapel[$lemah[0]] . ' kamu ' . round($lemah[1]) . ', padahal mapel ini sangat menentukan di prodi ini (bobot ' . $lemah[2] . ' dari 5) dan akan dipakai terus selama kuliah.';
			if($lemah[1] < RISIKO_NILAI_MERAH){ $flags[] = array(2, $tx . ' Pertimbangkan bimbingan tambahan atau prodi yang lebih ringan di mapel itu.'); }
			else if($lemah[1] < RISIKO_NILAI_KUNING){ $flags[] = array(1, $tx . ' Masih bisa dikejar, tetapi siapkan waktu belajar ekstra.'); }
			else if($jml > 0 && $kuat == $jml){ $plus[] = 'Semua mapel kunci prodi ini kuat (85 ke atas).'; }
		}

		// 2. Minat
		$mn = isset($minat[(int)$p['id_rumpun']]) ? $minat[(int)$p['id_rumpun']] : 0;
		if($mn > 0 && $mn <= 2){ $flags[] = array(2, 'Minatmu pada bidang ' . $p['rumpun'] . ' rendah (' . $mn . ' dari 5). Memilih karena prospek tanpa minat adalah penyebab umum salah jurusan dan putus kuliah.'); }
		else if($mn == 3){ $flags[] = array(1, 'Minatmu pada bidang ' . $p['rumpun'] . ' hanya biasa saja (3 dari 5). Coba cari tahu isi kuliahnya sebelum memutuskan.'); }
		else if($mn >= 4){ $plus[] = 'Kamu tertarik pada bidang ' . $p['rumpun'] . '.'; }

		// 3. Keselarasan tipe minat (RIASEC), bila sudah tes dan konten program tersedia
		if($rs && isset($kodeProg[$idProg])){
			$k = riasec_kecocokan($rs['skor'], $kodeProg[$idProg]);
			if($k < 0.5){ $flags[] = array(1, 'Kegiatan sehari-hari di prodi ini (kode ' . $kodeProg[$idProg] . ') kurang selaras dengan tipe minatmu (kode ' . $rs['kode'] . '). Baca kartu Realita-nya.'); }
			else if($k >= 0.75){ $plus[] = 'Tipe minat RIASEC-mu selaras dengan kegiatan di prodi ini.'; }
		}

		// 4. Keketatan seleksi (rasio peminat per kursi); PTS tidak punya data SNBT
		$resmi = ((int)$p['peminat'] > 0 && (int)$p['daya_tampung'] > 0);
		$rasio = null; $est = false;
		if($resmi){ $rasio = $p['peminat'] / $p['daya_tampung']; }
		else if($p['jenis'] === 'PTN'){ $rasio = isset($medProg[$idProg]) ? $medProg[$idProg] : (float)$p['persaingan']; $est = true; }
		if($p['jenis'] === 'PTS' && !$resmi){ $ketat = 'pts'; }
		else if($rasio >= RISIKO_RASIO_SANGAT){ $ketat = 'sangat'; }
		else if($rasio >= RISIKO_RASIO_KETAT){ $ketat = 'ketat'; }
		else if($rasio >= RISIKO_RASIO_SEDANG){ $ketat = 'sedang'; }
		else { $ketat = 'longgar'; }
		if($ketat === 'sangat'){ $flags[] = array(1, 'Seleksi sangat ketat (sekitar ' . round($rasio) . ' peminat per kursi' . ($est ? ', taksiran' : '') . '). Siapkan pilihan cadangan, jangan hanya satu prodi.'); }

		// 5. Akreditasi
		$ak = strtolower(trim((string)$p['akreditasi']));
		$exp = akreditasi_kedaluwarsa($p['akr_kadaluarsa']);
		if($ak === 'belum terakreditasi'){ $flags[] = array(2, 'Prodi ini tercatat belum terakreditasi. Ini dapat menyulitkan lamaran kerja, CPNS, dan studi lanjut. Verifikasi di PDDikti.'); }
		else if($exp){ $flags[] = array(1, 'SK akreditasi tercatat sudah kedaluwarsa (mungkin sudah diperpanjang). Cek status terbaru di PDDikti.'); }
		else if($ak === '' && $p['jenis'] === 'PTS'){ $flags[] = array(1, 'Status akreditasi belum terisi. Cek di PDDikti sebelum mendaftar.'); }
		else if($ak === 'unggul' || $ak === 'a' || $ak === 'terakreditasi unggul'){ $plus[] = 'Akreditasi prodi tertinggi.'; }

		// 6. Biaya
		$bi = $p['p_biaya'] !== null ? (int)$p['p_biaya'] : (int)$p['g_biaya'];
		if($bi >= 5){ $flags[] = array(1, 'Biaya kuliah termasuk yang paling mahal. Hitung total biaya 4 tahun dan pastikan sumber dananya sebelum memutuskan.'); }

		$skor = 0; foreach($flags as $f){ $skor += $f[0]; }
		$level = $skor >= 4 ? 'berisiko' : ($skor >= 2 ? 'pertimbangkan' : 'aman');
		$out[$id] = array('level' => $level, 'skor' => $skor, 'flags' => $flags, 'plus' => $plus, 'ketat' => $ketat, 'rasio' => $rasio, 'est' => $est);
	}
	return $out;
}

// Strategi tiga pilihan dari daftar teratas ($alts urut menurut V). Mengembalikan impian/realistis/cadangan => alternatif atau null.
function risiko_strategi($alts, $rk){
	$pakai = array();
	$cari = function($cek) use ($alts, $rk, &$pakai){
		foreach($alts as $a){
			$id = (int)$a['id'];
			if(isset($pakai[$id]) || !isset($rk[$id])){ continue; }
			if($cek($rk[$id])){ $pakai[$id] = true; return $a; }
		}
		return null;
	};
	$impian = $cari(function($r){ return in_array($r['ketat'], array('sangat', 'ketat')) && $r['level'] !== 'berisiko'; });
	$realistis = $cari(function($r){ return $r['level'] === 'aman' && in_array($r['ketat'], array('sedang', 'ketat')); });
	$cadangan = $cari(function($r){ return $r['level'] !== 'berisiko' && in_array($r['ketat'], array('pts', 'longgar')); });
	if($cadangan === null){ $cadangan = $cari(function($r){ return $r['level'] !== 'berisiko' && $r['ketat'] === 'sedang'; }); }
	// impian dan realistis boleh jatuh ke pilihan lain yang tidak berisiko; cadangan TIDAK, supaya prodi yang sangat
	// ketat tidak pernah disebut "cadangan" (lebih baik kosong daripada menyesatkan).
	foreach(array('impian', 'realistis') as $k){
		if($$k === null){ $$k = $cari(function($r){ return $r['level'] !== 'berisiko'; }); }
	}
	return array('impian' => $impian, 'realistis' => $realistis, 'cadangan' => $cadangan);
}
