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

// ================= Mode Prioritas cepat (slider 1-9 per kriteria) =================
// Dua bobot kepentingan (1-9) diubah menjadi satu nilai skala slider -8..8 yang sama dengan mode Lanjutan,
// sehingga seluruh alur sesudahnya (tabel ahp_banding, ahp_hitung, TOPSIS) tidak berubah.
// Rasio dibulatkan ke skala Saaty (1-9), jadi matriks hampir konsisten (pada uji acak CR < 0,03), bukan pasti 0.
function ahp_skala_dari_bobot($wi, $wj){
	$wi = max(1.0, (float)$wi); $wj = max(1.0, (float)$wj);
	$r = $wi / $wj;
	if($r >= 1){ return -min(8, (int)round($r) - 1); }
	return min(8, (int)round(1 / $r) - 1);
}

// Gaya cepat: bobot 1-9 menurut jenis sumber kriteria (kriteria kustom atau yang tidak disebut = 5).
// Angka-angkanya pilihan perancang (bukan standar baku); ubah di sini bila perlu.
function ahp_preset_daftar(){
	// 'bakat' = Kecocokan Tipe Minat (RIASEC); 'tuntutan' = Kesesuaian Tuntutan Belajar.
	// Kunci gaji/persaingan dipertahankan untuk bila kriteria itu diaktifkan kembali.
	return array(
		'seimbang'  => array('nama' => 'Seimbang', 'ket' => 'Semua kriteria dianggap sama penting.', 'w' => array()),
		'passion'   => array('nama' => 'Passion & bakat', 'ket' => 'Mengutamakan minat bidang dan kecocokan tipe minat (RIASEC), lalu kemampuan akademik dan tuntutan belajar.', 'w' => array('minat' => 9, 'bakat' => 9, 'akademik' => 7, 'tuntutan' => 6, 'prospek' => 4, 'akreditasi' => 4, 'biaya' => 3, 'lokasi' => 3, 'gaji' => 3, 'persaingan' => 3)),
		'karier'    => array('nama' => 'Karier', 'ket' => 'Mengutamakan prospek kerja, lalu minat dan kecocokan tipe minat.', 'w' => array('prospek' => 9, 'gaji' => 9, 'minat' => 6, 'bakat' => 6, 'akademik' => 4, 'tuntutan' => 4, 'akreditasi' => 5, 'biaya' => 3, 'persaingan' => 3, 'lokasi' => 2)),
		'hemat'     => array('nama' => 'Hemat biaya', 'ket' => 'Mengutamakan biaya kuliah yang rendah, lalu lokasi.', 'w' => array('biaya' => 9, 'lokasi' => 6, 'persaingan' => 5, 'akreditasi' => 5, 'minat' => 5, 'bakat' => 4, 'akademik' => 4, 'tuntutan' => 3, 'prospek' => 4, 'gaji' => 3)),
		'dekat'     => array('nama' => 'Dekat rumah', 'ket' => 'Mengutamakan lokasi dekat wilayah pilihanmu, lalu biaya.', 'w' => array('lokasi' => 9, 'biaya' => 6, 'minat' => 5, 'akademik' => 5, 'bakat' => 4, 'tuntutan' => 3, 'akreditasi' => 4, 'persaingan' => 4, 'prospek' => 4, 'gaji' => 3)),
		'akademik'  => array('nama' => 'Nilai akademik', 'ket' => 'Mengutamakan kecocokan nilai rapor dan minat, lalu akreditasi.', 'w' => array('akademik' => 9, 'minat' => 7, 'akreditasi' => 6, 'bakat' => 5, 'tuntutan' => 6, 'persaingan' => 5, 'prospek' => 4, 'gaji' => 3, 'biaya' => 3, 'lokasi' => 3)),
	);
}
