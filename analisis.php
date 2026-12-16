<?php
// Menggabungkan AHP (bobot kriteria dari preferensi siswa) dengan TOPSIS (perankingan prodi per kampus).

define('MAKS_KRITERIA', 8);   // jumlah kriteria aktif maksimum (8 kriteria = 28 perbandingan)
define('MIN_KRITERIA', 2);
define('MAKS_SIMPAN', 150);   // jumlah peringkat teratas yang disimpan pada tabel analisis
// Persaingan prodi PTS: SNBT hanya untuk PTN, jadi rasio peminat/daya tampung SNBT tidak berlaku bagi PTS.
//  'netral'   = PTS tanpa data resmi diberi median seluruh rasio resmi (tidak menyatakan PTS lebih ketat atau longgar; baku untuk data tidak berlaku)
//  'baseline' = memakai taksiran program seperti PTN (perilaku lama; cenderung menganggap PTS seketat PTN)
if(!defined('PERSAINGAN_PTS')){ define('PERSAINGAN_PTS', 'netral'); }

// Uji kepekaan bobot (Monte Carlo): jumlah simulasi, goyangan relatif bobot (+/-), dan ukuran "peringkat teratas". KEPEKAAN_ITER = 0 menonaktifkan.
if(!defined('KEPEKAAN_ITER')){ define('KEPEKAAN_ITER', 200); }
if(!defined('KEPEKAAN_DELTA')){ define('KEPEKAAN_DELTA', 0.25); }
if(!defined('KEPEKAAN_TOPK')){ define('KEPEKAAN_TOPK', 10); }

// Kuartil/persentil dengan interpolasi linear (posisi = (n-1) x q). $q = 0.5 -> median. Null bila data kosong.
function kuartil($v, $q){
	$n = count($v);
	if($n == 0){ return null; }
	sort($v);
	$pos = ($n - 1) * $q;
	$lo = (int)floor($pos); $hi = (int)ceil($pos);
	return $v[$lo] + ($v[$hi] - $v[$lo]) * ($pos - $lo);
}

// Kriteria aktif (default) atau semua kriteria
function kriteria_list($db, $semua = false){
	return $db->query("select * from kriteria" . ($semua ? "" : " where aktif=1") . " order by id")->fetchAll();
}

// Status kelengkapan data siswa terhadap kriteria aktif saat ini
function status_siswa($db, $uid){
	require_once __DIR__ . '/riasec.php';
	require_once __DIR__ . '/belajar.php';
	$jm = (int)$db->query("select count(*) from mapel")->fetchColumn();
	$jr = (int)$db->query("select count(*) from rumpun")->fetchColumn();
	$krAktif = kriteria_list($db);
	$jk = count($krAktif);
	// bila kriteria Kecocokan Tipe Minat (sumber 'bakat') aktif, tes RIASEC wajib diikuti
	$wajibRiasec = false;
	foreach($krAktif as $kk){ if($kk['sumber'] === 'bakat'){ $wajibRiasec = true; } }
	$riasecOk = !$wajibRiasec || (riasec_ambil($db, $uid) !== null);
	// bila kriteria Kesesuaian Tuntutan Belajar (sumber 'tuntutan') aktif, tes kemampuan belajar wajib diikuti
	$wajibBelajar = false;
	foreach($krAktif as $kk){ if($kk['sumber'] === 'tuntutan'){ $wajibBelajar = true; } }
	$belajarOk = !$wajibBelajar || (belajar_ambil($db, $uid) !== null);
	$tesBerikut = null;   // halaman tes wajib berikutnya yang belum diikuti
	if($wajibRiasec && !$riasecOk){ $tesBerikut = 'riasec.php'; } else if($wajibBelajar && !$belajarOk){ $tesBerikut = 'belajar.php'; }
	$q = $db->prepare("select count(*) from siswa_nilai where id_user=?"); $q->execute(array($uid)); $nilai = (int)$q->fetchColumn();
	$q = $db->prepare("select count(*) from siswa_minat where id_user=?"); $q->execute(array($uid)); $minat = (int)$q->fetchColumn();
	// pasangan dihitung berbeda-beda (tanpa memedulikan urutan) agar baris ganda tidak menutupi pasangan yang belum diisi
	$q = $db->prepare("select count(distinct least(b.id_k1, b.id_k2), greatest(b.id_k1, b.id_k2)) from ahp_banding b
		join kriteria k1 on k1.id=b.id_k1 and k1.aktif=1
		join kriteria k2 on k2.id=b.id_k2 and k2.aktif=1 where b.id_user=?");
	$q->execute(array($uid)); $ahp = (int)$q->fetchColumn();
	return array(
		'profil' => ($nilai >= $jm && $minat >= $jr && $riasecOk && $belajarOk),
		'data_diri' => ($nilai >= $jm && $minat >= $jr),
		'riasec_wajib' => $wajibRiasec,
		'riasec' => $riasecOk,
		'belajar_wajib' => $wajibBelajar,
		'belajar' => $belajarOk,
		'tes_berikut' => $tesBerikut,
		'ahp'    => ($jk >= MIN_KRITERIA && $ahp >= $jk * ($jk - 1) / 2),
	);
}

// ---- Filter kampus siswa (batasan keras: jenis PT dan wilayah) ----
// Opsi yang tersedia beserta jumlah prodinya, agar siswa hanya memilih yang datanya ada
function filter_opsi($db){
	$o = array('jenis' => array('PTN' => 0, 'PTS' => 0), 'prov' => array());
	foreach($db->query("select t.jenis, count(p.id) as jml from perguruan_tinggi t left join prodi p on p.id_pt=t.id group by t.jenis")->fetchAll() as $r){
		$o['jenis'][$r['jenis']] = (int)$r['jml'];
	}
	foreach($db->query("select t.provinsi, count(p.id) as jml from perguruan_tinggi t left join prodi p on p.id_pt=t.id
			where t.provinsi is not null and t.provinsi<>'' group by t.provinsi order by t.provinsi")->fetchAll() as $r){
		$o['prov'][$r['provinsi']] = (int)$r['jml'];
	}
	return $o;
}
function filter_siswa($db, $uid){
	$q = $db->prepare("select filter_jenis, filter_provinsi from users where id=?"); $q->execute(array($uid));
	$r = $q->fetch();
	$prov = ($r && $r['filter_provinsi'] !== null && $r['filter_provinsi'] !== '') ? explode('|', $r['filter_provinsi']) : array();
	return array('jenis' => ($r && $r['filter_jenis']) ? $r['filter_jenis'] : '', 'prov' => $prov);
}
function simpan_filter($db, $uid, $jenis, $prov){
	$o = filter_opsi($db);
	$jenis = (isset($o['jenis'][$jenis]) && $o['jenis'][$jenis] > 0) ? $jenis : '';
	$ok = array();
	if(is_array($prov)){ foreach($prov as $p){ if(isset($o['prov'][$p]) && !in_array($p, $ok)){ $ok[] = $p; } } }
	if(count($ok) >= count($o['prov'])){ $ok = array(); }   // semua wilayah dipilih = tanpa filter wilayah
	$db->prepare("update users set filter_jenis=?, filter_provinsi=? where id=?")
		->execute(array($jenis === '' ? null : $jenis, count($ok) ? implode('|', $ok) : null, $uid));
}

// Akreditasi -> skor 1..5. Null bila kosong, tidak dikenali, atau SK sudah kedaluwarsa (status belum diketahui).
//  Unggul/A = 5, Baik Sekali/B = 4, Baik/C dan "terakreditasi" tanpa peringkat = 3,
//  Terakreditasi Pertama/Sementara = 2, belum terakreditasi = 1
function akreditasi_kedaluwarsa($kadaluarsa){
	return $kadaluarsa !== null && $kadaluarsa !== '' && $kadaluarsa < date('Y-m-d');
}
function nilai_akreditasi($s, $kadaluarsa = null){
	$s = strtolower(trim((string)$s));
	if($s === '' || akreditasi_kedaluwarsa($kadaluarsa)){ return null; }
	$map = array('unggul' => 5, 'terakreditasi unggul' => 5, 'a' => 5, 'baik sekali' => 4, 'b' => 4, 'baik' => 3, 'c' => 3,
		'terakreditasi' => 3, 'terakreditasi pertama' => 2, 'terakreditasi sementara' => 2, 'belum terakreditasi' => 1);
	return isset($map[$s]) ? (float)$map[$s] : null;
}
// Skor lokasi (1-5): kota/kabupaten pilihan siswa = 5; provinsi yang sama = 5 (bila hanya provinsi dipilih) atau 3.5 (bila kota juga dipilih); lainnya = 2.
// Tanpa preferensi, semua kampus bernilai sama (3) sehingga kriteria ini tidak membedakan.
function skor_lokasi($pref, $prefKota, $prov, $kota){
	if($pref === '' && $prefKota === ''){ return 3.0; }
	if($prefKota !== '' && strcasecmp((string)$kota, $prefKota) == 0){ return 5.0; }
	if($pref !== '' && strcasecmp((string)$prov, $pref) == 0){ return $prefKota !== '' ? 3.5 : 5.0; }
	return 2.0;
}
function badge_akr($txt, $exp = false){
	if($txt === null || $txt === ''){ return '<span class="muted">-</span>'; }
	$sk = nilai_akreditasi($txt);
	$cls = ($exp || $sk === null) ? 'b-none' : ($sk >= 5 ? 'b-top' : ($sk >= 4 ? 'b-ok' : ($sk >= 3 ? 'b-mid' : 'b-low')));
	return '<span class="badge ' . $cls . '"' . ($exp ? ' title="SK akreditasi sudah kedaluwarsa"' : '') . '>' . h($txt) . ($exp ? ' (kedaluwarsa)' : '') . '</span>';
}

// Benar bila kriteria Lokasi aktif tetapi siswa belum memilih provinsi maupun kota: semua kampus bernilai sama (3) pada Lokasi,
// sehingga berapa pun bobot AHP-nya, kriteria ini tidak memengaruhi urutan.
function lokasi_tanpa_preferensi($db, $uid, $kr){
	$ada = false;
	foreach($kr as $k){ if($k['sumber'] === 'lokasi'){ $ada = true; } }
	if(!$ada){ return false; }
	$q = $db->prepare("select pref_provinsi, pref_kota from users where id=?"); $q->execute(array($uid));
	$r = $q->fetch();
	return !$r || (trim((string)$r['pref_provinsi']) === '' && trim((string)$r['pref_kota']) === '');
}

// Matriks keputusan: setiap alternatif = satu prodi pada satu perguruan tinggi.
// Nilai kriteria mengikuti kolom `sumber` pada tabel kriteria.
// Nilai yang tidak terukur diimputasi dan DITANDAI pada $alt['est'][id_kriteria]:
//  - Akreditasi (skala ordinal) yang tidak diketahui -> median akreditasi seluruh prodi yang diketahui (bukan rata-rata)
//  - Kecocokan tipe minat (RIASEC) untuk program tanpa kode RIASEC -> median kecocokan program lain
//  - Persaingan tanpa data resmi -> taksiran (PTN: median program/baseline; PTS: lihat PERSAINGAN_PTS)
//  - Kriteria kustom yang kosong -> rata-rata kolom
function matriks_keputusan($db, $uid, $kr){
	require_once __DIR__ . '/riasec.php';
	require_once __DIR__ . '/belajar.php';
	$nilai = array(); $minat = array(); $pm = array(); $kv = array();
	$q = $db->prepare("select id_mapel, nilai from siswa_nilai where id_user=?"); $q->execute(array($uid));
	foreach($q->fetchAll() as $r){ $nilai[$r['id_mapel']] = (float)$r['nilai']; }
	$q = $db->prepare("select id_rumpun, skor from siswa_minat where id_user=?"); $q->execute(array($uid));
	foreach($q->fetchAll() as $r){ $minat[$r['id_rumpun']] = (float)$r['skor']; }
	foreach($db->query("select * from program_mapel")->fetchAll() as $r){ $pm[$r['id_program']][$r['id_mapel']] = (int)$r['bobot']; }
	foreach($db->query("select * from prodi_nilai")->fetchAll() as $r){ $kv[$r['id_prodi']][$r['id_kriteria']] = (float)$r['nilai']; }
	// Kriteria 'bakat': kecocokan tipe minat RIASEC siswa dengan kode RIASEC tiap program (program_realita.riasec),
	// kongruensi Holland 0..1 diubah ke skala 1-5. Program tanpa kode diberi median dan ditandai estimasi.
	$bakatProg = array(); $medBakat = 3.0; $adaBakat = false;
	foreach($kr as $kk){ if($kk['sumber'] === 'bakat'){ $adaBakat = true; } }
	if($adaBakat){
		$rsB = riasec_ambil($db, $uid);
		if($rsB !== null){
			try {
				foreach($db->query("select id_program, riasec from program_realita")->fetchAll() as $rb){
					$bakatProg[(int)$rb['id_program']] = 1 + 4 * riasec_kecocokan($rsB['skor'], $rb['riasec']);
				}
			} catch(Exception $e){ error_log('analisis: gagal membaca program_realita (sudah menjalankan database/migrasi-riasec.sql?): ' . $e->getMessage()); }
		}
		if(count($bakatProg)){
			$medBakat = kuartil(array_values($bakatProg), 0.5);
		}
	}
	// Kriteria 'tuntutan': kesesuaian kemampuan belajar siswa (tes) dengan tuntutan tiap program (program_tuntutan, diisi admin),
	// 0..1 diubah ke skala 1-5. Program tanpa data tuntutan diberi median dan ditandai estimasi.
	$tuntProg = array(); $medTunt = 3.0; $adaTunt = false;
	foreach($kr as $kk){ if($kk['sumber'] === 'tuntutan'){ $adaTunt = true; } }
	if($adaTunt){
		$sB = belajar_ambil($db, $uid);
		if($sB !== null){
			foreach(belajar_program_tuntutan($db) as $pgT => $ptT){ $tuntProg[$pgT] = 1 + 4 * belajar_kesesuaian($sB['skor'], $ptT); }
		}
		if(count($tuntProg)){
			$medTunt = kuartil(array_values($tuntProg), 0.5);
		}
	}
	$rata = count($nilai) ? array_sum($nilai) / count($nilai) : 0;
	$q = $db->prepare("select pref_provinsi, pref_kota from users where id=?"); $q->execute(array($uid));
	$us = $q->fetch();
	$pref = trim((string)($us ? $us['pref_provinsi'] : '')); $prefKota = trim((string)($us ? $us['pref_kota'] : ''));
	if($prefKota !== '' && $pref === ''){   // provinsi disimpulkan dari kampus di kota tersebut
		$qq = $db->prepare("select provinsi from perguruan_tinggi where kota=? limit 1"); $qq->execute(array($prefKota));
		$pref = trim((string)$qq->fetchColumn());
	}

	$rows = $db->query("select p.id, p.nama_resmi, p.akreditasi, p.akr_sk, p.akr_kadaluarsa, p.pddikti_cek, p.biaya as p_biaya, p.daya_tampung, p.peminat, p.periode,
			g.id as id_program, g.nama as program, g.id_rumpun, g.prospek, g.gaji, g.biaya as g_biaya, g.persaingan as g_pers,
			r.nama as rumpun, t.singkatan, t.nama as pt_nama, t.kota, t.provinsi, t.jenis as jenis_pt
		from prodi p
		join program g on g.id=p.id_program
		join rumpun r on r.id=g.id_rumpun
		join perguruan_tinggi t on t.id=p.id_pt
		order by p.id")->fetchAll();

	// median rasio peminat/daya tampung resmi per program, dipakai untuk menaksir prodi sejenis yang datanya belum ada
	$rasio = array(); $med = array();
	foreach($rows as $p){
		if($p['peminat'] > 0 && $p['daya_tampung'] > 0){ $rasio[$p['id_program']][] = $p['peminat'] / $p['daya_tampung']; }
	}
	foreach($rasio as $pg => $v){ $med[$pg] = kuartil($v, 0.5); }

	// median seluruh rasio resmi (nilai netral untuk PTS yang tidak mengikuti SNBT) dan median akreditasi yang diketahui;
	// keduanya dihitung dari seluruh data sebelum filter agar stabil
	$semuaRasio = array();
	foreach($rasio as $v){ foreach($v as $x){ $semuaRasio[] = $x; } }
	$medSemua = kuartil($semuaRasio, 0.5);
	$akrSemua = array();
	foreach($rows as $p){
		$s = nilai_akreditasi($p['akreditasi'], $p['akr_kadaluarsa']);
		if($s !== null){ $akrSemua[] = $s; }
	}
	$medAkr = count($akrSemua) ? kuartil($akrSemua, 0.5) : 3.0;

	// terapkan filter siswa (median di atas dihitung dari seluruh data agar taksiran tetap stabil)
	$flt = filter_siswa($db, $uid);
	if($flt['jenis'] !== '' || count($flt['prov'])){
		$lolos = array();
		foreach($rows as $p){
			if($flt['jenis'] !== '' && $p['jenis_pt'] !== $flt['jenis']){ continue; }
			if(count($flt['prov']) && !in_array($p['provinsi'], $flt['prov'])){ continue; }
			$lolos[] = $p;
		}
		$rows = $lolos;
	}

	$out = array();
	foreach($rows as $p){
		$sum = 0.0; $bs = 0.0;
		if(isset($pm[$p['id_program']])){
			foreach($pm[$p['id_program']] as $m => $b){
				if($b > 0 && isset($nilai[$m])){ $sum += $nilai[$m] * $b; $bs += $b; }
			}
		}
		$resmi = ($p['peminat'] > 0 && $p['daya_tampung'] > 0);
		if($resmi){ $pers = $p['peminat'] / $p['daya_tampung']; }
		else if($p['jenis_pt'] === 'PTS' && PERSAINGAN_PTS === 'netral' && $medSemua !== null){ $pers = $medSemua; }
		else if(isset($med[$p['id_program']])){ $pers = $med[$p['id_program']]; }
		else { $pers = (float)$p['g_pers']; }
		$akrNilai = nilai_akreditasi($p['akreditasi'], $p['akr_kadaluarsa']);
		$sumber = array(
			'minat'      => isset($minat[$p['id_rumpun']]) ? $minat[$p['id_rumpun']] : 3.0,
			'akademik'   => $bs > 0 ? $sum / $bs : $rata,
			'prospek'    => (float)$p['prospek'],
			'gaji'       => (float)$p['gaji'],
			'biaya'      => $p['p_biaya'] !== null ? (float)$p['p_biaya'] : (float)$p['g_biaya'],
			'persaingan' => $pers,
			'lokasi'     => skor_lokasi($pref, $prefKota, $p['provinsi'], $p['kota']),
			'akreditasi' => ($akrNilai !== null ? $akrNilai : $medAkr),
			'bakat'      => isset($bakatProg[(int)$p['id_program']]) ? $bakatProg[(int)$p['id_program']] : $medBakat,
			'tuntutan'   => isset($tuntProg[(int)$p['id_program']]) ? $tuntProg[(int)$p['id_program']] : $medTunt,
		);
		$x = array(); $est = array();
		foreach($kr as $k){
			if($k['sumber'] === 'persaingan' && !$resmi){ $est[$k['id']] = 1; }
			if($k['sumber'] === 'akreditasi' && $akrNilai === null){ $est[$k['id']] = 1; }
			if($k['sumber'] === 'bakat' && !isset($bakatProg[(int)$p['id_program']])){ $est[$k['id']] = 1; }
			if($k['sumber'] === 'tuntutan' && !isset($tuntProg[(int)$p['id_program']])){ $est[$k['id']] = 1; }
			if($k['sumber'] === 'kustom'){ $x[$k['id']] = isset($kv[$p['id']][$k['id']]) ? $kv[$p['id']][$k['id']] : null; }
			else { $x[$k['id']] = isset($sumber[$k['sumber']]) ? $sumber[$k['sumber']] : null; }
		}
		$out[] = array(
			'id' => (int)$p['id'], 'nama' => $p['nama_resmi'] ? $p['nama_resmi'] : $p['program'], 'program' => $p['program'],
			'rumpun' => $p['rumpun'], 'pt' => $p['singkatan'], 'pt_nama' => $p['pt_nama'], 'kota' => $p['kota'],
			'provinsi' => $p['provinsi'], 'jenis_pt' => $p['jenis_pt'], 'resmi' => $resmi ? 1 : 0,
			'dt' => $p['daya_tampung'] !== null ? (int)$p['daya_tampung'] : null,
			'peminat' => $p['peminat'] !== null ? (int)$p['peminat'] : null, 'periode' => $p['periode'],
			'cek' => $p['pddikti_cek'],
			'akr' => $p['akreditasi'], 'akr_exp' => akreditasi_kedaluwarsa($p['akr_kadaluarsa']) ? 1 : 0,
			'kosong' => 0, 'est' => $est, 'x' => $x,
		);
	}
	// imputasi sisa (kriteria kustom): nilai kosong -> rata-rata kolom (atau 3 bila seluruh kolom kosong)
	foreach($kr as $k){
		$v = array();
		foreach($out as $a){ if($a['x'][$k['id']] !== null){ $v[] = $a['x'][$k['id']]; } }
		$mean = count($v) ? array_sum($v) / count($v) : 3.0;
		foreach($out as $i => $a){
			if($a['x'][$k['id']] === null){ $out[$i]['x'][$k['id']] = $mean; $out[$i]['kosong']++; }
		}
	}
	return $out;
}

// Peringkat tiap alternatif sebagai rentang [terbaik, terburuk] dengan memperhitungkan seri:
// alternatif dengan nilai V sama (selisih < 1e-9) menempati blok peringkat yang sama. $data harus urut menurun menurut 'v'.
function peringkat_blok($data){
	$r = array(); $n = count($data); $s = 0;
	while($s < $n){
		$e = $s;
		while($e + 1 < $n && abs($data[$e + 1]['v'] - $data[$s]['v']) < 1e-9){ $e++; }
		for($j = $s; $j <= $e; $j++){ $r[$data[$j]['id']] = array($s + 1, $e + 1); }
		$s = $e + 1;
	}
	return $r;
}

// Analisis skenario untuk nilai ESTIMASI pada kriteria Akreditasi dan Persaingan (uji kepekaan peringkat terhadap data yang tidak terukur).
// Setiap sel estimasi diganti kuartil bawah/atas data TERUKUR kriteria itu: skenario "menguntungkan" (benefit: Q3, cost: Q1)
// dan "merugikan" (benefit: Q1, cost: Q3). TOPSIS dihitung ulang tiap skenario; hasilnya rentang peringkat tiap alternatif
// (id => array(terbaik, terburuk)) gabungan skenario dasar, menguntungkan, dan merugikan.
function skenario_peringkat($alts, $kr, $bobot, $dasar){
	$rent = peringkat_blok($dasar);
	$batas = array();
	foreach($kr as $k){
		if($k['sumber'] !== 'akreditasi' && $k['sumber'] !== 'persaingan' && $k['sumber'] !== 'bakat' && $k['sumber'] !== 'tuntutan'){ continue; }
		$v = array();
		foreach($alts as $a){ if(empty($a['est'][$k['id']])){ $v[] = $a['x'][$k['id']]; } }
		if(count($v) < 4){ continue; }   // data terukur terlalu sedikit untuk kuartil yang bermakna
		$q1 = kuartil($v, 0.25); $q3 = kuartil($v, 0.75);
		$batas[$k['id']] = ($k['jenis'] === 'cost') ? array($q1, $q3) : array($q3, $q1);   // [menguntungkan, merugikan]
	}
	if(!count($batas)){ return $rent; }
	foreach(array(0, 1) as $s){
		$alt2 = $alts;
		foreach($alt2 as $i => $a){
			foreach($batas as $kid => $b){
				if(!empty($a['est'][$kid])){ $alt2[$i]['x'][$kid] = $b[$s]; }
			}
		}
		$hasil = topsis_hitung($alt2, $kr, $bobot);
		foreach(peringkat_blok($hasil['data']) as $id => $r){
			if($r[0] < $rent[$id][0]){ $rent[$id][0] = $r[0]; }
			if($r[1] > $rent[$id][1]){ $rent[$id][1] = $r[1]; }
		}
	}
	return $rent;
}

// Jalankan AHP -> TOPSIS, simpan ke tabel analisis. Mengembalikan id analisis atau string pesan galat.
function jalankan_analisis($db, $uid){
	$kr = kriteria_list($db);
	$n = count($kr);
	if($n < MIN_KRITERIA){ return 'Kriteria aktif kurang dari ' . MIN_KRITERIA . '. Hubungi admin.'; }
	if($n > MAKS_KRITERIA){ return 'Kriteria aktif (' . $n . ') melebihi batas ' . MAKS_KRITERIA . '. Hubungi admin agar kriteria yang tidak dipakai dinonaktifkan.'; }
	$st = status_siswa($db, $uid);
	if(!$st['profil']){ return 'Lengkapi dulu nilai rapor, minat, dan tes yang diwajibkan di menu Profil.'; }
	if(!$st['ahp']){ return 'Lengkapi dulu perbandingan prioritas (AHP). Kriteria mungkin baru diubah admin.'; }

	$idx = array();
	foreach($kr as $i => $k){ $idx[$k['id']] = $i; }
	$A = array_fill(0, $n, array_fill(0, $n, 1.0));
	$q = $db->prepare("select id_k1, id_k2, skala from ahp_banding where id_user=?");
	$q->execute(array($uid));
	foreach($q->fetchAll() as $r){
		if(!isset($idx[$r['id_k1']]) || !isset($idx[$r['id_k2']])){ continue; }
		$i = $idx[$r['id_k1']]; $j = $idx[$r['id_k2']];
		$v = ahp_nilai($r['skala']);
		$A[$i][$j] = $v; $A[$j][$i] = 1.0 / $v;
	}
	$ahp = ahp_hitung($A);

	$bobot = array();
	foreach($kr as $i => $k){ $bobot[$k['id']] = $ahp['w'][$i]; }

	$alts = matriks_keputusan($db, $uid, $kr);
	$total = (int)$db->query("select count(*) from prodi")->fetchColumn();
	if(count($alts) < 2){
		return $total >= 2
			? 'Filter terlalu sempit: hanya ' . count($alts) . ' prodi yang cocok. Longgarkan filter jenis PT atau wilayah.'
			: 'Data prodi belum cukup. Hubungi admin.';
	}
	$t = topsis_hitung($alts, $kr, $bobot);

	// kepekaan peringkat terhadap nilai estimasi (dihitung untuk SELURUH alternatif, lalu disimpan untuk yang teratas)
	$rentang = skenario_peringkat($alts, $kr, $bobot, $t['data']);
	foreach($t['data'] as $i => $a){
		if(isset($rentang[$a['id']])){ $t['data'][$i]['rmin'] = $rentang[$a['id']][0]; $t['data'][$i]['rmax'] = $rentang[$a['id']][1]; }
	}
	// kepekaan terhadap bobot: proporsi simulasi (bobot digoyang acak) di mana alternatif tetap masuk KEPEKAAN_TOPK teratas
	$kepekaan = array();
	if(KEPEKAAN_ITER > 0){
		$pw = topsis_kepekaan_bobot($alts, $kr, $bobot, KEPEKAAN_ITER, KEPEKAAN_DELTA, KEPEKAAN_TOPK);
		foreach($t['data'] as $i => $a){
			if(isset($pw[$a['id']])){ $t['data'][$i]['pw'] = (int)round($pw[$a['id']] * 100); }
		}
		if(count($pw)){ $kepekaan = array('iter' => KEPEKAAN_ITER, 'delta' => KEPEKAAN_DELTA, 'topk' => KEPEKAAN_TOPK); }
	}
	// kelengkapan data: jumlah alternatif yang nilainya estimasi per kriteria
	$estimasi = array();
	foreach($kr as $k){
		$jml = 0;
		foreach($alts as $a){ if(!empty($a['est'][$k['id']])){ $jml++; } }
		if($jml > 0){ $estimasi[$k['id']] = array('jumlah' => $jml, 'total' => count($alts)); }
	}

	// rentang nilai tiap kriteria dari SELURUH alternatif (dipakai halaman Hasil untuk skala strip profil)
	$minmax = array();
	foreach($kr as $k){
		$v = array(); foreach($alts as $a){ $v[] = $a['x'][$k['id']]; }
		$minmax[$k['id']] = array(min($v), max($v));
	}

	$flt = filter_siswa($db, $uid);
	$t['data'] = array_slice($t['data'], 0, MAKS_SIMPAN);   // simpan peringkat teratas saja agar ukuran data terkendali
	// risiko disimpan bersama hasil agar halaman Hasil dan PDF tetap sama walau profil siswa diubah sesudahnya
	// peringatan yang ikut disimpan agar halaman Hasil dapat menampilkannya
	$peringatan = array();
	if(lokasi_tanpa_preferensi($db, $uid, $kr)){
		foreach($kr as $k){ if($k['sumber'] === 'lokasi'){ $peringatan['lokasi_kosong'] = round($bobot[$k['id']], 4); } }
	}
	require_once __DIR__ . '/risiko.php';
	$risiko = risiko_hitung($db, $uid, array_slice($t['data'], 0, 25));
	$detail = array('kriteria' => $kr, 'bobot' => $bobot, 'ahp' => $ahp, 'topsis' => $t, 'minmax' => $minmax, 'estimasi' => $estimasi, 'kepekaan' => $kepekaan, 'risiko' => $risiko, 'peringatan' => $peringatan,
		'filter' => array('jenis' => $flt['jenis'], 'prov' => $flt['prov'], 'total' => $total, 'sesudah' => count($alts)));
	$jf = defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0;   // PHP 7.2+: karakter tidak valid diganti, bukan membatalkan penyimpanan
	$json = json_encode($detail, $jf);
	if($json === false && isset($detail['risiko'])){ unset($detail['risiko']); $json = json_encode($detail, $jf); }   // snapshot risiko opsional; hasil tetap tersimpan tanpa itu
	if($json === false){ return 'Gagal menyimpan hasil (data tidak valid).'; }
	$top = $t['data'][0]['nama'] . ' - ' . $t['data'][0]['pt'];
	$ins = $db->prepare("insert into analisis (id_user, cr, konsisten, top_prodi, detail) values (?,?,?,?,?)");
	$ins->execute(array($uid, round($ahp['cr'], 4), $ahp['konsisten'] ? 1 : 0, $top, $json));
	return (int)$db->lastInsertId();
}
