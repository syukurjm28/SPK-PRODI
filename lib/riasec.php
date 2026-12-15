<?php
// RIASEC (Holland): tes minat mini, pencocokan dengan kode program, dan kartu "Gambaran & Realita".
// Pencocokan RIASEC: informasi tambahan (Cocok Bakat), dan menjadi kriteria TOPSIS 'Kecocokan Tipe Minat' (sumber 'bakat') bila kriteria itu aktif.

function riasec_tipe(){
	return array(
		'R' => array('Realistis', 'Suka kerja praktis: alat, mesin, alam, dan aktivitas fisik.'),
		'I' => array('Investigatif', 'Suka menyelidiki, menganalisis, dan memecahkan masalah dengan logika.'),
		'A' => array('Artistik', 'Suka berkreasi dan mengekspresikan ide lewat seni, tulisan, atau desain.'),
		'S' => array('Sosial', 'Suka membantu, mengajar, dan bekerja dengan orang lain.'),
		'E' => array('Enterprising', 'Suka memimpin, meyakinkan orang, dan mengejar target.'),
		'C' => array('Konvensional', 'Suka keteraturan, data, aturan jelas, dan pekerjaan yang rapi.'),
	);
}

// 24 butir (4 per tipe), diselang-seling. Skala 1 (tidak suka sama sekali) sampai 5 (sangat suka).
function riasec_butir(){
	// Format: array(tipe, pernyataan, terbalik?). Skala 1 (sangat tidak setuju) sampai 5 (sangat setuju).
	// Setiap tipe punya 4 butir, satu di antaranya terbalik (skor dibalik) untuk mengurangi bias persetujuan.
	return array(
		array('R', 'Memperbaiki atau merakit sesuatu dengan tangan, misalnya sepeda, perangkat elektronik, atau furnitur.'),
		array('I', 'Mencari tahu penyebab sesuatu terjadi lewat percobaan atau pengamatan.'),
		array('A', 'Menggambar, mendesain, atau membuat karya visual.'),
		array('S', 'Membantu teman yang sedang kesulitan atau punya masalah.'),
		array('E', 'Memimpin kelompok atau mengorganisir sebuah kegiatan.'),
		array('C', 'Menyusun data, jadwal, atau catatan agar rapi dan teratur.'),
		array('R', 'Bekerja di luar ruangan, seperti di kebun, lapangan, atau alam terbuka.'),
		array('I', 'Memecahkan soal matematika atau teka-teki logika yang sulit.'),
		array('A', 'Menulis cerita, puisi, atau konten kreatif.'),
		array('S', 'Mengajari orang lain sampai mereka benar-benar paham.'),
		array('E', 'Meyakinkan orang lain agar menerima gagasan saya.'),
		array('C', 'Bekerja mengikuti prosedur atau aturan yang jelas.'),
		array('R', 'Mengoperasikan mesin atau peralatan teknis di bengkel, dapur, atau pabrik.'),
		array('I', 'Lebih suka menerima penjelasan langsung daripada mencari tahu sendiri.', true),
		array('A', 'Bermain alat musik atau menciptakan lagu.'),
		array('S', 'Lebih suka bekerja sendiri daripada bekerja bersama orang lain.', true),
		array('E', 'Menjual atau mempromosikan sesuatu.'),
		array('C', 'Mengecek detail sampai tidak ada kesalahan sekecil apa pun.'),
		array('R', 'Lebih suka menghindari pekerjaan kasar atau kotor.', true),
		array('I', 'Menyelidiki mengapa suatu sistem atau alat tidak bekerja sebagaimana mestinya.'),
		array('A', 'Lebih suka cara yang sudah terbukti daripada mencoba ide yang baru.', true),
		array('S', 'Mendengarkan dan menemani orang yang sedang sedih.'),
		array('E', 'Lebih suka mengikuti arahan daripada memimpin atau mengambil keputusan.', true),
		array('C', 'Lebih suka bekerja tanpa jadwal atau aturan yang tetap.', true),
	);
}

// $jawab: array indeks butir => 1..5. Mengembalikan skor per tipe (4..20) atau null bila belum lengkap/tidak valid.
function riasec_skor($jawab){
	$s = array('R' => 0, 'I' => 0, 'A' => 0, 'S' => 0, 'E' => 0, 'C' => 0);
	foreach(riasec_butir() as $n => $b){
		if(!isset($jawab[$n]) || !is_scalar($jawab[$n]) || !ctype_digit((string)$jawab[$n])){ return null; }
		$v = (int)$jawab[$n];
		if($v < 1 || $v > 5){ return null; }
		if(!empty($b[2])){ $v = 6 - $v; }   // butir terbalik
		$s[$b[0]] += $v;
	}
	return $s;
}

// Kode tiga huruf tertinggi; seri dipecahkan menurut urutan R-I-A-S-E-C.
function riasec_kode($s){
	$t = array_keys($s);
	$ord = array_flip($t);
	usort($t, function($a, $b) use ($s, $ord){
		if($s[$a] == $s[$b]){ return $ord[$a] - $ord[$b]; }
		return $s[$a] < $s[$b] ? 1 : -1;
	});
	return implode('', array_slice($t, 0, 3));
}

function riasec_simpan($db, $uid, $s){
	$db->prepare("replace into siswa_riasec (id_user, skor_r, skor_i, skor_a, skor_s, skor_e, skor_c, kode) values (?,?,?,?,?,?,?,?)")
		->execute(array($uid, $s['R'], $s['I'], $s['A'], $s['S'], $s['E'], $s['C'], riasec_kode($s)));
}

// Profil RIASEC siswa, atau null bila belum mengikuti tes (atau tabel belum dimigrasi).
function riasec_ambil($db, $uid){
	try{
		$q = $db->prepare("select * from siswa_riasec where id_user=?");
		$q->execute(array($uid));
		$r = $q->fetch();
	} catch(Exception $e){ return null; }
	if(!$r){ return null; }
	return array(
		'skor' => array('R' => (int)$r['skor_r'], 'I' => (int)$r['skor_i'], 'A' => (int)$r['skor_a'],
			'S' => (int)$r['skor_s'], 'E' => (int)$r['skor_e'], 'C' => (int)$r['skor_c']),
		'kode' => $r['kode'], 'tgl' => $r['diperbarui'],
	);
}

// Jarak dua tipe pada model heksagon Holland (urutan R-I-A-S-E-C melingkar):
// 0 = sama, 1 = bersebelahan, 2 = berselang satu, 3 = berhadapan.
function riasec_jarak_heksagon($a, $b){
	$urut = 'RIASEC';
	$d = abs(strpos($urut, $a) - strpos($urut, $b));
	return min($d, 6 - $d);
}

// Kongruensi Holland 0..1: tiga huruf teratas siswa dibandingkan dengan tiga huruf kode program, per posisi.
// Kesamaan per pasangan = 1 - jarak/3. Bobot posisi 3, 2, 1. 1 berarti kode sama persis (urutan juga sama).
function riasec_kecocokan($skor, $kode){
	$kodeSiswa = riasec_kode($skor);
	$kode = strtoupper(preg_replace('/[^RIASEC]/i', '', (string)$kode));
	$w = array(3, 2, 1); $sum = 0.0; $ws = 0.0;
	for($i = 0; $i < 3 && $i < strlen($kode); $i++){
		$sim = 1 - riasec_jarak_heksagon($kodeSiswa[$i], $kode[$i]) / 3;
		$sum += $w[$i] * $sim; $ws += $w[$i];
	}
	return $ws > 0 ? $sum / $ws : 0.0;
}
function riasec_label($p){
	if($p >= 0.75){ return array('Minat selaras', 'b-top'); }
	if($p >= 0.5){ return array('Minat cukup selaras', 'b-mid'); }
	return array('Minat kurang selaras', 'b-low');
}

// Konten realita untuk daftar nama program: array nama_program => baris. Kosong bila tabel belum ada.
function realita_ambil($db, $names){
	$names = array_values(array_unique($names));
	if(!count($names)){ return array(); }
	try{
		$q = $db->prepare("select * from program_realita where nama_program in (" . implode(',', array_fill(0, count($names), '?')) . ")");
		$q->execute($names);
		$out = array();
		foreach($q->fetchAll() as $r){ $out[$r['nama_program']] = $r; }
		return $out;
	} catch(Exception $e){ return array(); }
}
function realita_semua($db){
	try{ return $db->query("select nama_program, riasec from program_realita order by nama_program")->fetchAll(); }
	catch(Exception $e){ return array(); }
}

// Kartu satu program. $r = baris program_realita, $rs = profil RIASEC siswa (atau null).
function realita_kartu($nama, $r, $rs, $rank){
	$tipe = riasec_tipe();
	echo '<div class="rl-card"><div class="rl-h"><div><h3>' . h($nama) . '</h3><span class="muted">Muncul di peringkat ' . (int)$rank . '</span></div><div class="rl-code">';
	foreach(str_split($r['riasec']) as $c){
		echo '<span class="chip" title="' . h(isset($tipe[$c]) ? $tipe[$c][0] : $c) . '">' . h($c) . '</span>';
	}
	echo '</div></div>';
	if($rs){
		$lb = riasec_label(riasec_kecocokan($rs['skor'], $r['riasec']));
		$sama = array_values(array_intersect(str_split($r['riasec']), str_split($rs['kode'])));
		echo '<div class="rl-match"><span class="badge ' . $lb[1] . '">' . $lb[0] . '</span>'
			. '<div class="muted" style="margin-top:6px;font-size:13px">Kodemu <b>' . h($rs['kode']) . '</b> &middot; kode program <b>' . h($r['riasec']) . '</b> &middot; '
			. (count($sama) ? 'huruf yang sama: <b>' . h(implode(', ', $sama)) . '</b>' : 'tidak ada huruf yang sama') . '</div></div>';
	}
	$blok = array('gambaran' => 'Yang dipelajari', 'realita' => 'Realitanya', 'mitos' => 'Mitos vs fakta',
		'cocok_jika' => 'Cocok jika kamu...', 'kurang_cocok' => 'Pikir ulang jika kamu...', 'karier' => 'Arah karier umum');
	foreach($blok as $f => $jd){
		echo '<div class="rl-b"><b>' . h($jd) . '</b><p>' . h($r[$f]) . '</p></div>';
	}
	echo '<div class="muted rl-n">Panduan umum, bukan data resmi. Cocokkan dengan kurikulum kampus yang kamu tuju.</div></div>';
}

// Keselarasan RIASEC per rumpun (untuk petunjuk di halaman Profil).
// Menurut program terbaik di rumpun itu, karena satu rumpun bisa berisi program dengan kode berbeda jauh.
// Mengembalikan id_rumpun => array(level 0/1/2, best 0..1, selaras => nama program, terdekat => nama, total => jumlah program).
function riasec_per_rumpun($db, $rs){
	$out = array();
	try{
		$rows = $db->query("select g.nama, g.id_rumpun, r.riasec from program g join program_realita r on r.id_program=g.id")->fetchAll();
	} catch(Exception $e){ return array(); }
	foreach($rows as $r){
		$id = (int)$r['id_rumpun'];
		if(!isset($out[$id])){ $out[$id] = array('level' => 0, 'best' => 0.0, 'selaras' => array(), 'terdekat' => '', 'total' => 0); }
		$p = riasec_kecocokan($rs['skor'], $r['riasec']);
		$out[$id]['total']++;
		if($p >= 0.75){ $out[$id]['selaras'][] = $r['nama']; }
		if($p > $out[$id]['best']){ $out[$id]['best'] = $p; $out[$id]['terdekat'] = $r['nama']; }
	}
	foreach($out as $id => $o){ $out[$id]['level'] = $o['best'] >= 0.75 ? 2 : ($o['best'] >= 0.5 ? 1 : 0); }
	return $out;
}

// ---- Alur pengisian siswa: Profil (nilai, minat, kampus, dan tes yang diwajibkan) -> Prioritas (AHP) -> Hasil ----
// Tes Minat wajib selama kriteria 'bakat' aktif (lihat status_siswa); bila tidak aktif, tes hanya disarankan.
function alur_status($db, $uid){
	$st = status_siswa($db, $uid);
	$q = $db->prepare("select count(*) from analisis where id_user=?"); $q->execute(array($uid));
	$sudahHitung = ((int)$q->fetchColumn() > 0);
	$siap = ($st['profil'] && $st['ahp']);
	// Tiga langkah. Tes minat (RIASEC) bagian dari Profil: wajib bila kriteria 'bakat' aktif, selain itu opsional.
	$l = array(
		array('key' => 'profil', 'nama' => 'Profil', 'sub' => 'Nilai, minat, kampus', 'href' => ($st['data_diri'] && $st['tes_berikut']) ? $st['tes_berikut'] : 'profil.php',
			'done' => $st['profil'], 'kunci' => false,
			'info' => ($st['riasec_wajib'] || $st['belajar_wajib']) ? 'Isi nilai rapor, minat bidang studi, dan preferensi kampus, lalu ikuti ' . implode(' dan ', array_merge($st['riasec_wajib'] ? array('tes minat RIASEC') : array(), $st['belajar_wajib'] ? array('tes kemampuan belajar') : array())) . ' (masing-masing sekitar 3 menit).' : 'Isi nilai rapor, minat bidang studi, dan preferensi kampus. Tes minat RIASEC bersifat opsional.'),
		array('key' => 'ahp', 'nama' => 'Prioritas', 'sub' => 'Pilih yang terpenting', 'href' => 'ahp.php',
			'done' => $st['ahp'], 'kunci' => false,
			'info' => 'Pilih gaya cepat atau geser slider untuk menentukan seberapa penting biaya, prospek, lokasi, dan kriteria lain bagimu.'),
		array('key' => 'hasil', 'nama' => 'Hasil', 'sub' => 'Rekomendasi & realita', 'href' => 'hasil.php',
			'done' => $sudahHitung, 'kunci' => (!$siap && !$sudahHitung),
			'info' => 'Semua data sudah lengkap. Saatnya melihat rekomendasi dan realita kuliahnya.'),
	);
	$berikut = null;
	foreach($l as $x){ if(!$x['done'] && !$x['kunci']){ $berikut = $x['key']; break; } }
	return array('langkah' => $l, 'berikut' => $berikut);
}
// Tombol untuk langkah berikutnya (langkah "Hasil" memicu perhitungan lewat POST).
function alur_cta($al){
	if($al['berikut'] === null){ echo '<a class="btn btn-p" href="hasil.php">Lihat hasil rekomendasi</a>'; return; }
	foreach($al['langkah'] as $l){
		if($l['key'] !== $al['berikut']){ continue; }
		if($l['key'] === 'hasil'){
			echo '<form method="post" action="hasil.php" style="display:inline">' . csrf_field() . '<button class="btn btn-p" name="hitung" value="1">Hitung rekomendasi</button></form>';
		} else {
			echo '<a class="btn btn-p" href="' . h($l['href']) . '">Lanjut: ' . h($l['nama']) . '</a>';
		}
	}
}

// Kolom konten realita beserta judulnya (dipakai editor admin dan PDF).
function realita_kolom(){
	return array('gambaran' => 'Yang dipelajari', 'realita' => 'Realitanya', 'mitos' => 'Mitos vs fakta',
		'cocok_jika' => 'Cocok jika kamu...', 'kurang_cocok' => 'Pikir ulang jika kamu...', 'karier' => 'Arah karier umum');
}
// Validasi isian editor admin. Mengembalikan '' bila sah, atau pesan galat.
function realita_validasi($rl){
	if(!preg_match('/^[RIASEC]{3}$/', $rl['riasec']) || count(array_unique(str_split($rl['riasec']))) !== 3){
		return 'Kode RIASEC harus tiga huruf berbeda dari R, I, A, S, E, C (contoh: IRC).';
	}
	foreach(realita_kolom() as $f => $jd){
		if(trim($rl[$f]) === ''){ return 'Kolom "' . $jd . '" pada Gambaran kuliah & realita wajib diisi (atau kosongkan semua bagian ini).'; }
		if(strlen($rl[$f]) > 3000){ return 'Kolom "' . $jd . '" terlalu panjang (maksimal 3000 karakter).'; }
	}
	return '';
}
