<?php
// Kesesuaian Tuntutan Belajar: membandingkan kemampuan/kenyamanan belajar siswa dengan tuntutan tiap program pada empat dimensi:
// hitungan, hafalan & teori, praktik, kreativitas (skala 1-5).
//  - Siswa: tes 16 pernyataan (4 per dimensi, satu butir terbalik per dimensi) -> rata-rata 1-5 per dimensi (tabel siswa_belajar).
//  - Program: tuntutan diisi admin (tabel program_tuntutan, menu Data > Tuntutan Belajar), skala 1-5.
// Kekurangan kemampuan dihitung penuh, kelebihan hanya 25% (kemampuan lebih dari tuntutan tidak merugikan, tetapi bisa kurang menantang).
function belajar_dimensi(){
	return array(
		'hitungan'    => array('Hitungan', 'Berhitung, rumus, logika, dan data'),
		'hafalan'     => array('Hafalan & teori', 'Menghafal istilah dan konsep serta memahami teori'),
		'praktik'     => array('Praktik', 'Kerja langsung di lab, bengkel, studio, lapangan, atau klinik'),
		'kreativitas' => array('Kreativitas', 'Menciptakan ide, karya, dan solusi yang tidak baku'),
	);
}

// Butir tes: array(dimensi, pernyataan, terbalik). Urutan diselang-seling antardimensi.
function belajar_butir(){
	$per = array(
		'hitungan' => array(
			array('Saya nyaman mengerjakan soal hitungan dan rumus dalam waktu lama.', false),
			array('Saya mudah menangkap pola pada angka, tabel, dan grafik.', false),
			array('Saya senang memecahkan soal yang butuh langkah perhitungan bertahap.', false),
			array('Saya cepat jenuh bila harus banyak berhitung atau memakai rumus.', true)),
		'hafalan' => array(
			array('Saya cukup mudah menghafal banyak istilah, definisi, atau pasal.', false),
			array('Saya betah membaca buku teks yang tebal dan merangkum isinya.', false),
			array('Saya bisa mengingat banyak detail materi untuk ujian tertulis.', false),
			array('Saya sulit mengingat materi yang banyak istilah dan harus dihafal.', true)),
		'praktik' => array(
			array('Saya lebih cepat paham bila langsung mempraktikkan atau mencoba sendiri.', false),
			array('Saya nyaman bekerja di laboratorium, bengkel, studio, atau lapangan.', false),
			array('Saya tidak keberatan dengan tugas praktik yang melelahkan atau berulang.', false),
			array('Saya lebih suka belajar lewat teori saja daripada praktik langsung.', true)),
		'kreativitas' => array(
			array('Saya sering punya ide baru atau cara berbeda untuk menyelesaikan sesuatu.', false),
			array('Saya senang membuat karya, misalnya tulisan, desain, gambar, musik, atau proyek.', false),
			array('Saya nyaman dengan tugas yang tidak punya satu jawaban pasti.', false),
			array('Saya lebih tenang bila diberi aturan dan contoh yang jelas untuk diikuti.', true)),
	);
	$d = array_keys($per); $out = array();
	for($i = 0; $i < 16; $i++){
		$dim = $d[$i % 4]; $b = $per[$dim][(int)floor($i / 4)];
		$out[] = array($dim, $b[0], $b[1]);
	}
	return $out;
}

// $isi: array indeks butir => 1..5. null bila belum lengkap. Hasil: dimensi => rata-rata 1..5.
function belajar_skor($isi){
	$sum = array(); $cnt = array();
	foreach(belajar_butir() as $n => $b){
		$v = isset($isi[$n]) ? (int)$isi[$n] : 0;
		if($v < 1 || $v > 5){ return null; }
		if($b[2]){ $v = 6 - $v; }
		$sum[$b[0]] = (isset($sum[$b[0]]) ? $sum[$b[0]] : 0) + $v;
		$cnt[$b[0]] = (isset($cnt[$b[0]]) ? $cnt[$b[0]] : 0) + 1;
	}
	$out = array();
	foreach(array_keys(belajar_dimensi()) as $d){ $out[$d] = round($sum[$d] / $cnt[$d], 2); }
	return $out;
}

// Tuntutan bawaan per program (penilaian perancang, perlu ditinjau admin): nama => hitungan, hafalan, praktik, kreativitas
function belajar_tuntutan_bawaan(){
	return array(
		'Teknik Informatika' => array(4, 2, 4, 4), 'Ilmu Komputer' => array(5, 2, 3, 3), 'Sistem Informasi' => array(3, 2, 3, 3), 'Sains Data' => array(5, 2, 3, 3),
		'Teknik Sipil' => array(5, 3, 4, 3), 'Teknik Elektro' => array(5, 3, 4, 3), 'Teknik Industri' => array(4, 2, 3, 3), 'Arsitektur' => array(3, 2, 5, 5),
		'Kedokteran' => array(2, 5, 5, 2), 'Keperawatan' => array(2, 4, 5, 2), 'Farmasi' => array(3, 5, 4, 2), 'Matematika' => array(5, 3, 1, 3),
		'Statistika' => array(5, 2, 2, 2), 'Biologi' => array(2, 4, 4, 2), 'Manajemen' => array(3, 3, 2, 3), 'Akuntansi' => array(4, 3, 2, 1),
		'Ilmu Hukum' => array(1, 5, 1, 3), 'Hubungan Internasional' => array(1, 4, 1, 3), 'Psikologi' => array(3, 4, 3, 2), 'PGSD' => array(2, 3, 4, 4),
		'Pendidikan Bahasa Inggris' => array(1, 3, 3, 4), 'Sastra Inggris' => array(1, 4, 1, 4), 'Desain Komunikasi Visual' => array(1, 2, 5, 5), 'Bisnis Digital' => array(3, 2, 3, 4),
		'Ilmu Komunikasi' => array(1, 3, 3, 4), 'Kebidanan' => array(2, 4, 5, 2), 'Teknik Mesin' => array(5, 3, 5, 3), 'Pendidikan Agama Islam' => array(1, 5, 2, 2),
		'Agribisnis' => array(3, 3, 3, 3), 'Pendidikan Matematika' => array(4, 3, 3, 3), 'Fisioterapi' => array(2, 4, 5, 2), 'Gizi' => array(3, 4, 3, 2),
		'Administrasi Rumah Sakit' => array(2, 3, 2, 2), 'Pendidikan Pancasila dan Kewarganegaraan' => array(1, 4, 1, 2), 'Agroteknologi' => array(3, 3, 5, 2), 'Bimbingan dan Konseling' => array(1, 3, 3, 3),
		'PG-PAUD' => array(1, 2, 4, 5), 'Kesehatan Masyarakat' => array(3, 4, 3, 2), 'Pendidikan Bahasa dan Sastra Indonesia' => array(1, 4, 2, 4),
	);
}

// Membuat tabel (bila belum ada) dan mengisi tuntutan bawaan bila tabel masih kosong. false bila tabel tidak bisa dipakai.
function belajar_siap($db){
	static $siap = null;
	if($siap !== null){ return $siap; }
	try {
		$db->exec("create table if not exists siswa_belajar (id_user int not null primary key, hitungan decimal(3,2) not null, hafalan decimal(3,2) not null, praktik decimal(3,2) not null, kreativitas decimal(3,2) not null, diperbarui timestamp not null default current_timestamp on update current_timestamp, foreign key (id_user) references users(id) on delete cascade) engine=InnoDB");
		$db->exec("create table if not exists program_tuntutan (id_program int not null primary key, hitungan tinyint not null, hafalan tinyint not null, praktik tinyint not null, kreativitas tinyint not null, diperbarui timestamp not null default current_timestamp on update current_timestamp, foreign key (id_program) references program(id) on delete cascade) engine=InnoDB");
		if((int)$db->query("select count(*) from program_tuntutan")->fetchColumn() === 0){
			$q = $db->prepare("insert ignore into program_tuntutan (id_program, hitungan, hafalan, praktik, kreativitas) select id, ?, ?, ?, ? from program where nama=?");
			foreach(belajar_tuntutan_bawaan() as $nama => $t){ $q->execute(array($t[0], $t[1], $t[2], $t[3], $nama)); }
		}
		$siap = true;
	} catch(Exception $e){ $siap = false; }
	return $siap;
}

function belajar_ambil($db, $uid){
	try {
		$q = $db->prepare("select * from siswa_belajar where id_user=?"); $q->execute(array((int)$uid));
		$r = $q->fetch();
	} catch(Exception $e){ return null; }
	if(!$r){ return null; }
	return array('skor' => array('hitungan' => (float)$r['hitungan'], 'hafalan' => (float)$r['hafalan'], 'praktik' => (float)$r['praktik'], 'kreativitas' => (float)$r['kreativitas']), 'tgl' => $r['diperbarui']);
}
function belajar_simpan($db, $uid, $s){
	belajar_siap($db);
	$db->prepare("replace into siswa_belajar (id_user, hitungan, hafalan, praktik, kreativitas) values (?,?,?,?,?)")->execute(array((int)$uid, $s['hitungan'], $s['hafalan'], $s['praktik'], $s['kreativitas']));
}

// id_program => array(hitungan, hafalan, praktik, kreativitas) (int)
function belajar_program_tuntutan($db){
	$out = array();
	if(!belajar_siap($db)){ return $out; }
	try {
		foreach($db->query("select * from program_tuntutan")->fetchAll() as $r){
			$out[(int)$r['id_program']] = array('hitungan' => (int)$r['hitungan'], 'hafalan' => (int)$r['hafalan'], 'praktik' => (int)$r['praktik'], 'kreativitas' => (int)$r['kreativitas']);
		}
	} catch(Exception $e){}
	return $out;
}

// Kesesuaian 0..1. $s = kemampuan siswa (1-5 per dimensi), $p = tuntutan program (1-5 per dimensi).
// Tiap dimensi berbobot sesuai besarnya tuntutan; kekurangan dihitung penuh, kelebihan 25%.
// Kekurangan 2,5 tingkat pada semua dimensi yang dituntut = kesesuaian 0.
function belajar_kesesuaian($s, $p){
	$tot = 0.0;
	foreach(array_keys(belajar_dimensi()) as $d){ $tot += $p[$d]; }
	if($tot <= 0){ return 0.5; }
	$pen = 0.0;
	foreach(array_keys(belajar_dimensi()) as $d){
		$sel = $p[$d] - $s[$d];
		$pen += ($p[$d] / $tot) * ($sel > 0 ? $sel : -0.25 * $sel) / 2.5;
	}
	return max(0.0, 1.0 - $pen);
}
