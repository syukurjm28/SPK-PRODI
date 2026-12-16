<?php
// ================= TOPSIS =================
// $alts     : array(array('id'=>, 'nama'=>, 'x'=>array(id_kriteria => nilai)), ...)
// $kriteria : array(array('id'=>, 'jenis'=>'benefit'|'cost'), ...)
// $bobot    : array(id_kriteria => bobot)  (hasil AHP, total = 1)
function topsis_hitung($alts, $kriteria, $bobot){
	// 1. pembagi normalisasi = akar jumlah kuadrat tiap kriteria
	$pembagi = array();
	foreach($kriteria as $k){
		$s = 0.0;
		foreach($alts as $a){ $s += pow($a['x'][$k['id']], 2); }
		$pembagi[$k['id']] = $s > 0 ? sqrt($s) : 1.0;
	}
	// 2-3. matriks ternormalisasi (R) dan terbobot (Y)
	foreach($alts as $i => $a){
		foreach($kriteria as $k){
			$r = $a['x'][$k['id']] / $pembagi[$k['id']];
			$alts[$i]['r'][$k['id']] = $r;
			$alts[$i]['y'][$k['id']] = $r * $bobot[$k['id']];
		}
	}
	// 4. solusi ideal: benefit -> A+ = max, A- = min ; cost -> A+ = min, A- = max
	$aplus = array(); $amin = array();
	foreach($kriteria as $k){
		$kol = array();
		foreach($alts as $a){ $kol[] = $a['y'][$k['id']]; }
		$mx = max($kol); $mn = min($kol);
		if($k['jenis'] === 'cost'){ $aplus[$k['id']] = $mn; $amin[$k['id']] = $mx; }
		else { $aplus[$k['id']] = $mx; $amin[$k['id']] = $mn; }
	}
	// 5-6. jarak ke solusi ideal dan nilai preferensi V = D- / (D+ + D-)
	foreach($alts as $i => $a){
		$sp = 0.0; $sm = 0.0;
		foreach($kriteria as $k){
			$sp += pow($a['y'][$k['id']] - $aplus[$k['id']], 2);
			$sm += pow($a['y'][$k['id']] - $amin[$k['id']], 2);
		}
		$dp = sqrt($sp); $dm = sqrt($sm);
		$alts[$i]['dplus'] = $dp;
		$alts[$i]['dmin']  = $dm;
		$alts[$i]['v']     = ($dp + $dm) > 0 ? $dm / ($dp + $dm) : 0.0;
	}
	// 7. urutkan
	// Seri (V sama sampai 12 desimal) diurutkan menurut id agar hasil deterministik di semua versi PHP
	// (usort baru stabil sejak PHP 8.0; tanpa pembeda ini, urutan alternatif seri bisa berubah antar-lingkungan).
	usort($alts, function($a, $b){
		$va = round($a['v'], 12); $vb = round($b['v'], 12);
		if($va != $vb){ return ($va < $vb) ? 1 : -1; }
		return ($a['id'] < $b['id']) ? -1 : (($a['id'] > $b['id']) ? 1 : 0);
	});
	foreach($alts as $i => $a){ $alts[$i]['rank'] = $i + 1; }

	return array('data' => $alts, 'aplus' => $aplus, 'amin' => $amin, 'pembagi' => $pembagi);
}

// Uji kepekaan bobot (simulasi Monte Carlo): bobot AHP digoyang secara acak, TOPSIS dihitung ulang $iter kali.
// Tiap bobot dikali (1 + e) dengan e ~ Seragam(-$delta, +$delta), lalu dinormalisasi ulang agar berjumlah 1.
// Hasil: id alternatif => proporsi simulasi (0..1) di mana alternatif itu termasuk $topK teratas (seri pada batas ikut dihitung).
// Deterministik (seed tetap, MT19937) sehingga hasilnya dapat diulang. Normalisasi R dan solusi ideal pada ruang R tidak bergantung
// pada bobot positif, jadi jarak D+ = akar(jumlah w^2 (R - R+)^2) dan D- dihitung dari tabel kuadrat selisih yang disiapkan sekali.
function topsis_kepekaan_bobot($alts, $kriteria, $bobot, $iter = 200, $delta = 0.25, $topK = 10, $seed = 20260101){
	$n = count($alts); $m = count($kriteria);
	if($n < 2 || $m < 2 || $iter < 1){ return array(); }
	$topK = max(1, min((int)$topK, $n));
	$pembagi = array();
	foreach($kriteria as $j => $k){
		$s = 0.0;
		foreach($alts as $a){ $s += pow($a['x'][$k['id']], 2); }
		$pembagi[$j] = $s > 0 ? sqrt($s) : 1.0;
	}
	$ids = array(); $R = array(); $i = 0;
	foreach($alts as $a){
		$ids[$i] = $a['id'];
		foreach($kriteria as $j => $k){ $R[$i][$j] = $a['x'][$k['id']] / $pembagi[$j]; }
		$i++;
	}
	$rp = array(); $rm = array();
	foreach($kriteria as $j => $k){
		$kol = array();
		for($i = 0; $i < $n; $i++){ $kol[] = $R[$i][$j]; }
		$mn = min($kol); $mx = max($kol);
		if($k['jenis'] === 'cost'){ $rp[$j] = $mn; $rm[$j] = $mx; } else { $rp[$j] = $mx; $rm[$j] = $mn; }
	}
	$dp2 = array(); $dm2 = array();
	for($i = 0; $i < $n; $i++){
		for($j = 0; $j < $m; $j++){
			$dp2[$i][$j] = pow($R[$i][$j] - $rp[$j], 2);
			$dm2[$i][$j] = pow($R[$i][$j] - $rm[$j], 2);
		}
	}
	$w0 = array();
	foreach($kriteria as $j => $k){ $w0[$j] = $bobot[$k['id']]; }
	$hit = array_fill(0, $n, 0);
	mt_srand($seed);
	for($t = 0; $t < $iter; $t++){
		$w2 = array(); $jum = 0.0;
		for($j = 0; $j < $m; $j++){
			$u = mt_rand() / mt_getrandmax();
			$w2[$j] = $w0[$j] * (1.0 + (2.0 * $u - 1.0) * $delta);
			$jum += $w2[$j];
		}
		for($j = 0; $j < $m; $j++){ $w2[$j] = $w2[$j] / $jum; $w2[$j] = $w2[$j] * $w2[$j]; }   // w^2
		$V = array();
		for($i = 0; $i < $n; $i++){
			$sp = 0.0; $sm = 0.0;
			for($j = 0; $j < $m; $j++){ $sp += $w2[$j] * $dp2[$i][$j]; $sm += $w2[$j] * $dm2[$i][$j]; }
			$dp = sqrt($sp); $dm = sqrt($sm);
			$V[$i] = ($dp + $dm) > 0 ? $dm / ($dp + $dm) : 0.0;
		}
		$urut = $V; rsort($urut);
		$batas = $urut[$topK - 1] - 1e-9;
		for($i = 0; $i < $n; $i++){ if($V[$i] >= $batas){ $hit[$i]++; } }
	}
	mt_srand();   // kembalikan pembangkit acak PHP ke benih acak; mt_srand($seed) di atas bersifat global (memengaruhi mt_rand/rand/shuffle sesudahnya)
	$out = array();
	for($i = 0; $i < $n; $i++){ $out[$ids[$i]] = $hit[$i] / $iter; }
	return $out;
}
