<?php
// Logika bersama untuk Bandingkan Prodi (bandingkan.php) dan PDF-nya (bandingkan_pdf.php).
// Murni informasi tambahan: TIDAK mengubah nilai V TOPSIS. Hanya membaca hasil analisis yang sudah tersimpan.
require_once __DIR__ . '/riasec.php';
require_once __DIR__ . '/risiko.php';

// Selisih V di bawah ini dianggap praktis setara. Pilihan analis (bukan standar baku); ubah bila perlu.
if(!defined('BANDING_V_DEKAT')){ define('BANDING_V_DEKAT', 0.02); }

function banding_fmt($v){ return abs($v - round($v)) < 1e-9 ? (string)round($v) : number_format($v, 2); }
function banding_skor01($x, $k, $mm){
	$lo = $mm[$k['id']][0]; $hi = $mm[$k['id']][1];
	if($hi - $lo < 1e-9){ return 0.5; }
	return $k['jenis'] === 'cost' ? ($hi - $x) / ($hi - $lo) : ($x - $lo) / ($hi - $lo);
}
function banding_kata($arr){
	$arr = array_values($arr);
	if(count($arr) <= 1){ return count($arr) ? $arr[0] : ''; }
	$akhir = array_pop($arr);
	return implode(', ', $arr) . ' dan ' . $akhir;
}

// Ringkasan teks polos kecocokan bakat antarprodi ('' bila data bakat tidak tersedia).
function banding_bakat_ringkas($alts, $bakat){
	if(!is_array($bakat) || count($bakat) < 2){ return ''; }
	$bs = array(); foreach($bakat as $i => $b){ $bs[$i] = $b['skor']; }
	$mx = max($bs); $mn = min($bs);
	if($mx - $mn < 1e-9){ return 'Kecocokan bakat (Cocok Bakat) sama, ' . round($mx * 100) . '%, karena programnya sama atau berkode serupa.'; }
	arsort($bs); $i = key($bs);
	return 'Paling selaras dengan bakat (Cocok Bakat): ' . $alts[$i]['nama'] . ' (' . $alts[$i]['pt'] . ') ' . round($bs[$i] * 100) . '%, terendah ' . round($mn * 100) . '%.';
}

// Membaca id prodi dari GET ?p[]=..., maksimal 3, tanpa duplikat.
function banding_pilihan(){
	$pilih = array();
	if(isset($_GET['p']) && is_array($_GET['p'])){
		foreach($_GET['p'] as $v){
			$v = (int)$v;
			if($v > 0 && !in_array($v, $pilih, true)){ $pilih[] = $v; }
		}
	}
	return array_slice($pilih, 0, 3);
}

// $row = baris tabel analisis, $pilih = daftar id prodi. Mengembalikan null bila kurang dari 2 prodi ditemukan.
function banding_hitung($db, $row, $pilih){
	$det = json_decode($row['detail'], true);
	$kr = $det['kriteria']; $bobot = $det['bobot']; $data = $det['topsis']['data'];

	$alts = array();
	foreach($data as $d){ if(in_array((int)$d['id'], $pilih, true)){ $alts[] = $d; } }
	if(count($alts) < 2){ return null; }

	// rentang nilai per kriteria memakai seluruh alternatif (disimpan saat analisis); analisis lama memakai peringkat tersimpan saja
	$mm = array();
	foreach($kr as $k){
		if(isset($det['minmax'][$k['id']])){ $mm[$k['id']] = $det['minmax'][$k['id']]; continue; }
		$vals = array(); foreach($data as $d){ $vals[] = $d['x'][$k['id']]; }
		$mm[$k['id']] = array(min($vals), max($vals));
	}

	$sk = array();       // kriteria id => [indeks alt => skor 0..1]
	$menang = array();   // kriteria id => [indeks alt yang unggul]
	$spread = array();   // kriteria id => bobot x selisih skor terbesar (seberapa membedakan)
	$unggul = array();   // indeks alt => nama kriteria yang ia unggul
	$total = array();    // indeks alt => jumlah skor x bobot (0..1)
	foreach($alts as $i => $a){ $unggul[$i] = array(); $total[$i] = 0.0; }
	foreach($kr as $k){
		$kid = $k['id']; $vals = array();
		foreach($alts as $i => $a){ $vals[$i] = banding_skor01($a['x'][$kid], $k, $mm); $total[$i] += $vals[$i] * $bobot[$kid]; }
		$mx = max($vals); $mn = min($vals); $win = array();
		if($mx - $mn > 1e-9){
			foreach($vals as $i => $s){ if($mx - $s < 1e-9){ $win[] = $i; $unggul[$i][] = $k['nama']; } }
		}
		$sk[$kid] = $vals; $menang[$kid] = $win; $spread[$kid] = $bobot[$kid] * ($mx - $mn);
	}
	arsort($spread);

	// risiko: pakai snapshot saat analisis dibuat (sama dengan halaman Hasil dan PDF); hitung langsung hanya untuk yang belum ada di snapshot
	$rk = array(); $belumRk = array();
	foreach($alts as $a){
		if(isset($det['risiko'][(int)$a['id']])){ $rk[(int)$a['id']] = $det['risiko'][(int)$a['id']]; } else { $belumRk[] = $a; }
	}
	if(count($belumRk)){ $rk += risiko_hitung($db, (int)$row['id_user'], $belumRk); }
	$rs = riasec_ambil($db, (int)$row['id_user']);
	$namaProg = array(); foreach($alts as $a){ $namaProg[] = $a['program']; }
	$rl = realita_ambil($db, $namaProg);

	// ---- integrasi opsional: Cocok Bakat (lib/bakat.php) dan Jalur Karier (lib/karier.php) ----
	// Dilewati bila lib tidak ada atau gagal; halaman tetap berjalan tanpa bagian itu.
	$bakat = null; $vekSiswa = null; $karier = array();
	if(is_file(__DIR__ . '/bakat.php')){
		try{
			require_once __DIR__ . '/bakat.php';
			if(function_exists('bakat_vektor_siswa') && function_exists('bakat_kecocokan')){
				$qb = $db->prepare("select * from siswa_riasec where id_user=?");
				$qb->execute(array((int)$row['id_user']));
				$sr = $qb->fetch();
				if($sr){
					$vekSiswa = bakat_vektor_siswa($sr);
					$bakat = array();
					foreach($alts as $i => $a){
						if(isset($rl[$a['program']]) && trim((string)$rl[$a['program']]['riasec']) !== ''){
							$bakat[$i] = array(
								'skor' => bakat_kecocokan($vekSiswa, $rl[$a['program']]['riasec']),
								'kode' => strtoupper(preg_replace('/[^RIASEC]/i', '', $rl[$a['program']]['riasec'])),
								'id_program' => (int)$rl[$a['program']]['id_program'],
							);
						}
					}
				}
			}
		} catch(Throwable $e){ $bakat = null; $vekSiswa = null; }
	}
	if(is_file(__DIR__ . '/karier.php')){
		try{
			require_once __DIR__ . '/karier.php';
			if(function_exists('karier_ambil_banyak')){ $karier = karier_ambil_banyak($db, array_values(array_unique($namaProg))); }
		} catch(Throwable $e){ $karier = array(); }
	}

	$vs = array(); foreach($alts as $a){ $vs[] = (float)$a['v']; }
	$selisihV = max($vs) - min($vs);
	$dekat = $selisihV < BANDING_V_DEKAT;

	// ringkasan teks polos (dipakai PDF; halaman web menyusun versi bercetak tebalnya sendiri)
	$ringkas = array();
	$ringkas[] = $dekat
		? 'Selisih nilai V antarprodi hanya ' . number_format($selisihV, 4) . ', jadi praktis setara. Jangan memutuskan dari V saja: pakai risiko, keselarasan minat, dan realita.'
		: 'Selisih nilai V terbesar di antara pilihan ' . number_format($selisihV, 4) . '. Ini menunjukkan kecocokan menurut prioritas siswa, bukan jaminan lolos atau cocok.';
	foreach($alts as $i => $a){
		$ringkas[] = $a['nama'] . ' (' . $a['pt'] . '): ' . (count($unggul[$i]) ? 'unggul di ' . banding_kata($unggul[$i]) . '.' : 'tidak unggul sendirian di kriteria mana pun.');
	}
	$bkr = banding_bakat_ringkas($alts, $bakat);
	if($bkr !== ''){ $ringkas[] = $bkr; }
	$top2 = array();
	foreach($spread as $kid => $sp){ if($sp > 0.02 && count($top2) < 2){ $top2[$kid] = $sp; } }
	if(count($top2)){
		$ket = array();
		foreach($kr as $k){
			if(!isset($top2[$k['id']])){ continue; }
			$nm = array(); foreach($menang[$k['id']] as $i){ $nm[] = $alts[$i]['pt']; }
			$ket[] = $k['nama'] . ' (bobot ' . round($bobot[$k['id']] * 100) . '%, unggul: ' . banding_kata($nm) . ')';
		}
		$ringkas[] = 'Perbedaan yang paling menentukan: ' . implode('; ', $ket) . '.';
	}

	// pertanyaan penentu: dibangkitkan dari perbedaan nyata antarprodi
	$qs = array();
	$progs = array_unique(array_column($alts, 'program'));
	if(count($progs) > 1){ $qs[] = 'Program yang dibandingkan berbeda. Sudah membaca daftar mata kuliah semester 1 sampai 8 tiap program di situs kampus, lalu membayangkan mana yang paling ingin dijalani sehari-hari?'; }
	else { $qs[] = 'Programnya sama, jadi yang membedakan adalah kampusnya. Sudah membandingkan kurikulum, fasilitas, dan nasib lulusan lewat kakak tingkat atau alumni masing-masing kampus?'; }
	$kotaU = array_unique(array_column($alts, 'kota'));
	if(count($kotaU) > 1){ $qs[] = 'Lokasi kampus berbeda (' . banding_kata($kotaU) . '). Sudah menghitung biaya tempat tinggal dan transport, serta siap hidup jauh dari rumah bila perlu?'; }
	if(count(array_unique(array_column($alts, 'jenis_pt'))) > 1){ $qs[] = 'Ada PTN dan PTS di antara pilihan. Jalur masuk dan struktur biayanya berbeda. Sudah cek jalur dan jadwal pendaftaran masing-masing?'; }
	$kts = array(); foreach($alts as $a){ if(isset($rk[(int)$a['id']])){ $kts[] = $rk[(int)$a['id']]['ketat']; } }
	if(count(array_intersect($kts, array('sangat', 'ketat'))) && count(array_diff($kts, array('sangat', 'ketat')))){
		$qs[] = 'Tingkat keketatan seleksinya berbeda jauh. Bila yang ketat tidak lolos, apakah pilihan lainnya tetap prodi yang diinginkan?';
	}
	if(count(array_unique(array_column($alts, 'akr'))) > 1){ $qs[] = 'Akreditasi prodinya berbeda. Sudah memeriksa status dan masa berlakunya di PDDikti, dan memahami dampaknya untuk melamar kerja atau lanjut studi?'; }
	$qs[] = 'Kalau hari ini hanya boleh memilih satu, mana yang dipilih? Bisakah menjelaskan alasannya dengan kata-kata sendiri kepada orang tua dan guru BK?';

	return array('det' => $det, 'kr' => $kr, 'bobot' => $bobot, 'data' => $data, 'alts' => $alts, 'mm' => $mm,
		'sk' => $sk, 'menang' => $menang, 'spread' => $spread, 'unggul' => $unggul, 'total' => $total,
		'rk' => $rk, 'rs' => $rs, 'rl' => $rl, 'vs' => $vs, 'selisihV' => $selisihV, 'dekat' => $dekat,
		'bakat' => $bakat, 'vekSiswa' => $vekSiswa, 'karier' => $karier,
		'ringkas' => $ringkas, 'qs' => $qs);
}