<?php
// ================= AHP (Analytic Hierarchy Process) =================
// Skala slider siswa: -8..8
//   0  -> sama penting (1)
//   <0 -> kriteria KIRI lebih penting sebesar |s|+1  (2..9)
//   >0 -> kriteria KANAN lebih penting sebesar s+1, nilai kiri/kanan = 1/(s+1)
function ahp_nilai($skala){
	$s = (int)$skala;
	if($s == 0){ return 1.0; }
	if($s < 0){ return (float)(abs($s) + 1); }
	return 1.0 / ($s + 1);
}

// Indeks Random (Saaty) untuk n = 1..10
function ahp_ri($n){
	$ri = array(1=>0, 2=>0, 3=>0.58, 4=>0.90, 5=>1.12, 6=>1.24, 7=>1.32, 8=>1.41, 9=>1.45, 10=>1.49);
	return isset($ri[$n]) ? $ri[$n] : 1.49;
}

// Metode penurunan bobot: 'eigen' = vektor eigen utama (prosedur baku Saaty), 'rata' = pendekatan rata-rata baris matriks ternormalisasi.
// Keduanya sama persis bila matriks konsisten sempurna; berbeda tipis bila CR > 0.
if(!defined('AHP_METODE')){ define('AHP_METODE', 'eigen'); }

// Vektor eigen utama (kanan) matriks resiprokal positif dengan metode pangkat (power iteration); hasil dinormalisasi sehingga jumlahnya 1.
// Konvergen untuk matriks positif (teorema Perron-Frobenius).
function ahp_vektor_eigen($A, $maksIter = 1000, $eps = 1e-12){
	$n = count($A);
	$w = array_fill(0, $n, 1.0 / $n);
	for($t = 0; $t < $maksIter; $t++){
		$v = array(); $jum = 0.0;
		for($i = 0; $i < $n; $i++){
			$s = 0.0;
			for($j = 0; $j < $n; $j++){ $s += $A[$i][$j] * $w[$j]; }
			$v[$i] = $s; $jum += $s;
		}
		$selisih = 0.0;
		for($i = 0; $i < $n; $i++){
			$v[$i] /= $jum;
			$d = abs($v[$i] - $w[$i]);
			if($d > $selisih){ $selisih = $d; }
		}
		$w = $v;
		if($selisih < $eps){ break; }
	}
	return $w;
}

// $A : matriks perbandingan berpasangan n x n
function ahp_hitung($A){
	$n = count($A);
	$jumlahKolom = array_fill(0, $n, 0.0);
	for($i = 0; $i < $n; $i++){ for($j = 0; $j < $n; $j++){ $jumlahKolom[$j] += $A[$i][$j]; } }

	// normalisasi kolom lalu rata-rata baris (pendekatan vektor prioritas)
	$norm = array(); $wRata = array();
	for($i = 0; $i < $n; $i++){
		$sum = 0.0;
		for($j = 0; $j < $n; $j++){ $norm[$i][$j] = $A[$i][$j] / $jumlahKolom[$j]; $sum += $norm[$i][$j]; }
		$wRata[$i] = $sum / $n;
	}
	// bobot yang dipakai: vektor eigen utama (baku Saaty) atau pendekatan rata-rata baris
	$w = (AHP_METODE === 'rata') ? $wRata : ahp_vektor_eigen($A);

	// lambda maks = rata-rata ( (A.w)_i / w_i )
	$lambda = 0.0;
	for($i = 0; $i < $n; $i++){
		$aw = 0.0;
		for($j = 0; $j < $n; $j++){ $aw += $A[$i][$j] * $w[$j]; }
		$lambda += $aw / $w[$i];
	}
	$lambda /= $n;

	$ci = $n > 1 ? ($lambda - $n) / ($n - 1) : 0.0;
	$ri = ahp_ri($n);
	$cr = $ri > 0 ? $ci / $ri : 0.0;
	if($cr < 0){ $cr = 0.0; }

	return array(
		'matrix' => $A, 'jumlah_kolom' => $jumlahKolom, 'norm' => $norm, 'w' => $w, 'w_rata' => $wRata, 'metode' => (AHP_METODE === 'rata' ? 'rata' : 'eigen'),
		'lambda' => $lambda, 'ci' => $ci, 'ri' => $ri, 'cr' => $cr, 'konsisten' => ($cr <= 0.1),
	);
}
