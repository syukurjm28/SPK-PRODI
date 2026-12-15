<?php
require_once __DIR__ . '/riasec.php';
// Cocok Bakat: membandingkan profil RIASEC siswa (tabel siswa_riasec) dengan kode RIASEC tiap program
// (program_realita.riasec). Kecocokan memakai riasec_kecocokan() di lib/riasec.php (kongruensi heksagon Holland, bobot posisi 3-2-1),
// rumus yang sama dengan kriteria Kecocokan Tipe Minat. Vektor di bawah (huruf pertama 1, kedua 0,75, ketiga 0,5) hanya untuk diagram radar.
// Halaman Cocok Bakat sendiri informasi tambahan; nilai V hanya terpengaruh bila kriteria Kecocokan Tipe Minat (sumber 'bakat') aktif.

function bakat_dimensi(){
	return array('R' => 'Realistis', 'I' => 'Investigatif', 'A' => 'Artistik', 'S' => 'Sosial', 'E' => 'Enterprising', 'C' => 'Konvensional');
}

function bakat_vektor_siswa($row){
	return array(
		'R' => (float)$row['skor_r'], 'I' => (float)$row['skor_i'], 'A' => (float)$row['skor_a'],
		'S' => (float)$row['skor_s'], 'E' => (float)$row['skor_e'], 'C' => (float)$row['skor_c'],
	);
}

function bakat_vektor_program($kode){
	$v = array('R' => 0.0, 'I' => 0.0, 'A' => 0.0, 'S' => 0.0, 'E' => 0.0, 'C' => 0.0);
	$bobot = array(1.0, 0.75, 0.5);
	$kode = strtoupper(preg_replace('/[^RIASEC]/i', '', (string)$kode));
	for($i = 0; $i < min(3, strlen($kode)); $i++){ $v[$kode[$i]] = $bobot[$i]; }
	return $v;
}

// Kecocokan memakai rumus yang sama dengan halaman Tes Minat (lib/riasec.php).
function bakat_kecocokan($siswa, $kode){
	return riasec_kecocokan($siswa, $kode);
}

// Diagram radar (SVG). $siswa: skor mentah; bentuknya dinormalisasi ke nilai maksimum siswa.
// $pembanding (opsional): vektor program 0..1 yang digambar sebagai poligon kedua.
function bakat_radar($siswa, $pembanding = null, $ukuran = 300){
	$dim = array_keys(bakat_dimensi());
	$cx = $ukuran / 2; $cy = $ukuran / 2; $r = $ukuran * 0.34;
	$maks = max(max(array_values($siswa)), 1);

	$titik = function($nilai) use ($dim, $cx, $cy, $r){
		$pts = array();
		foreach($dim as $i => $k){
			$a = -M_PI / 2 + $i * 2 * M_PI / count($dim);
			$v = max(0, min(1, $nilai[$k]));
			$pts[] = round($cx + cos($a) * $r * $v, 1) . ',' . round($cy + sin($a) * $r * $v, 1);
		}
		return implode(' ', $pts);
	};

	$svg = '<svg viewBox="0 0 ' . $ukuran . ' ' . $ukuran . '" width="100%" style="max-width:' . $ukuran . 'px;display:block;margin:0 auto" role="img" aria-label="Profil bakat RIASEC">';
	foreach(array(0.25, 0.5, 0.75, 1.0) as $lingkar){
		$pts = array();
		foreach($dim as $i => $k){
			$a = -M_PI / 2 + $i * 2 * M_PI / count($dim);
			$pts[] = round($cx + cos($a) * $r * $lingkar, 1) . ',' . round($cy + sin($a) * $r * $lingkar, 1);
		}
		$svg .= '<polygon points="' . implode(' ', $pts) . '" fill="none" stroke="#e4e7f2" stroke-width="1"/>';
	}
	foreach($dim as $i => $k){
		$a = -M_PI / 2 + $i * 2 * M_PI / count($dim);
		$x = round($cx + cos($a) * $r, 1); $y = round($cy + sin($a) * $r, 1);
		$svg .= '<line x1="' . $cx . '" y1="' . $cy . '" x2="' . $x . '" y2="' . $y . '" stroke="#e4e7f2"/>';
		$lx = round($cx + cos($a) * ($r + 22), 1); $ly = round($cy + sin($a) * ($r + 22) + 4, 1);
		$svg .= '<text x="' . $lx . '" y="' . $ly . '" text-anchor="middle" font-size="13" font-weight="700" fill="#2c3358">' . $k . '</text>';
	}
	if($pembanding !== null){
		$svg .= '<polygon points="' . $titik($pembanding) . '" fill="rgba(18,163,127,.18)" stroke="#12a37f" stroke-width="2"/>';
	}
	$norm = array(); foreach($siswa as $k => $v){ $norm[$k] = $v / $maks; }
	$svg .= '<polygon points="' . $titik($norm) . '" fill="rgba(61,76,196,.20)" stroke="#3d4cc4" stroke-width="2.5"/>';
	$svg .= '</svg>';
	return $svg;
}
