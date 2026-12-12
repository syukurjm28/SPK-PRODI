<?php
// Patokan skala 1-5 untuk kriteria penilaian kualitatif: C3 Prospek Kerja, C4 Potensi Penghasilan, C5 Biaya Kuliah.
// Teksnya disimpan di tabel skala_kriteria supaya admin bisa memperbaruinya lewat menu Data > Patokan Skala.
// Baris dengan nilai 0 berisi "yang diukur" (definisi/acuan); nilai 1-5 berisi arti tiap skor.
// Patokan ini hanya panduan untuk mengisi nilai program/prodi: mengubah teksnya TIDAK mengubah nilai yang sudah tersimpan.
function skala_sumber(){ return array('prospek', 'gaji', 'biaya'); }
// Patokan tuntutan program (Tuntutan Belajar): seberapa besar program menuntut tiap dimensi, 1 = rendah sampai 5 = sangat tinggi
function skala_sumber_tuntutan(){ return array('tuntutan_hitungan', 'tuntutan_hafalan', 'tuntutan_praktik', 'tuntutan_kreativitas'); }
function skala_semua_sumber(){ return array_merge(skala_sumber(), skala_sumber_tuntutan()); }

function skala_bawaan(){
	return array(
		'prospek' => array(
			0 => 'Peluang lulusan terserap di dunia kerja: banyaknya lowongan, kemudahan mendapat pekerjaan sesuai bidang, dan lamanya masa tunggu.',
			5 => 'Permintaan sangat tinggi; lowongan banyak dan lulusan relatif mudah terserap.',
			4 => 'Permintaan tinggi; lulusan umumnya terserap dalam waktu wajar.',
			3 => 'Sedang; lowongan ada tetapi pasokan lulusan banyak, atau jalur kerjanya tidak langsung.',
			2 => 'Terbatas; lowongan sesuai bidang sedikit dan lulusan sering bekerja di luar bidang.',
			1 => 'Sangat terbatas; lowongan sangat sedikit.'),
		'gaji' => array(
			0 => 'Gaji awal lulusan S1 per bulan di kota besar (acuan 2026), dengan memperhitungkan peluang kenaikannya.',
			5 => 'Di atas Rp7 juta, atau jalur karier bergaji tinggi (misalnya TI, atau kedokteran setelah profesi).',
			4 => 'Sekitar Rp5,5-7 juta.',
			3 => 'Sekitar Rp4,5-5,5 juta.',
			2 => 'Sekitar Rp3,5-4,5 juta (mendekati upah rata-rata).',
			1 => 'Di bawah Rp3,5 juta (misalnya guru honorer atau PAUD).'),
		'biaya' => array(
			0 => 'Biaya kuliah relatif antarprogram (acuan UKT PTN, termasuk praktik/lab, studio, dan lama studi). 1 = murah, 5 = mahal. Bisa ditimpa per prodi, misalnya untuk PTS.',
			5 => 'Sangat mahal; UKT tertinggi dan pendidikan profesi panjang (kedokteran).',
			4 => 'Mahal; lab atau studio berat, atau ada profesi lanjutan (misalnya arsitektur, farmasi).',
			3 => 'Sedang; sains terapan, teknik, bisnis, dan kesehatan.',
			2 => 'Murah; program sosial, pendidikan, bahasa, dan sains murni tanpa praktik berat.',
			1 => 'Sangat murah.'),
		'tuntutan_hitungan' => array(
			0 => 'Seberapa besar kuliah di program ini menuntut berhitung, rumus, logika, dan analisis data.',
			5 => 'Sangat tinggi; hampir semua mata kuliah inti berbasis matematika atau perhitungan (misalnya teknik, statistika).',
			4 => 'Tinggi; banyak mata kuliah inti membutuhkan hitungan.',
			3 => 'Sedang; hitungan ada pada sebagian mata kuliah (misalnya ekonomi, kesehatan masyarakat).',
			2 => 'Rendah; hitungan hanya sebagai pendukung.',
			1 => 'Sangat rendah; hampir tidak ada hitungan.'),
		'tuntutan_hafalan' => array(
			0 => 'Seberapa besar program menuntut menghafal istilah, pasal, atau konsep dan memahami teori dalam jumlah banyak.',
			5 => 'Sangat tinggi; materi sangat banyak dan harus dihafal (misalnya kedokteran, hukum, farmasi).',
			4 => 'Tinggi; banyak teori dan istilah.',
			3 => 'Sedang; teori dan pemahaman konsep seimbang.',
			2 => 'Rendah; lebih banyak memahami konsep daripada menghafal.',
			1 => 'Sangat rendah; hampir tidak ada hafalan.'),
		'tuntutan_praktik' => array(
			0 => 'Seberapa besar porsi kerja langsung di laboratorium, bengkel, studio, lapangan, atau klinik.',
			5 => 'Sangat tinggi; sebagian besar waktu berupa praktik (misalnya kedokteran, DKV, arsitektur, teknik mesin).',
			4 => 'Tinggi; praktik rutin setiap semester.',
			3 => 'Sedang; praktik pada beberapa mata kuliah.',
			2 => 'Rendah; praktik hanya sebagian kecil.',
			1 => 'Sangat rendah; hampir seluruhnya teori.'),
		'tuntutan_kreativitas' => array(
			0 => 'Seberapa besar program menuntut ide baru, karya, atau solusi yang tidak punya jawaban tunggal.',
			5 => 'Sangat tinggi; karya orisinal menjadi inti penilaian (misalnya DKV, arsitektur).',
			4 => 'Tinggi; sering diminta merancang atau mengembangkan sendiri.',
			3 => 'Sedang; campuran prosedur baku dan gagasan sendiri.',
			2 => 'Rendah; kebanyakan mengikuti prosedur baku.',
			1 => 'Sangat rendah; prosedur dan jawaban serba baku.'),
	);
}

function skala_panjang($s){ return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s); }

// Membuat tabel (bila belum ada) dan mengisi teks bawaan yang belum ada. false bila tabel tidak bisa dipakai.
function skala_siap($db){
	static $siap = null;
	if($siap !== null){ return $siap; }
	try {
		$db->exec("create table if not exists skala_kriteria (sumber varchar(20) not null, nilai tinyint not null, keterangan varchar(255) not null, diperbarui timestamp not null default current_timestamp on update current_timestamp, primary key (sumber, nilai)) engine=InnoDB default charset=utf8mb4");
		$total = 0; foreach(skala_bawaan() as $baris){ $total += count($baris); }
		if((int)$db->query("select count(*) from skala_kriteria")->fetchColumn() < $total){ skala_isi_bawaan($db); }
		$siap = true;
	} catch(Exception $e){ $siap = false; }
	return $siap;
}
function skala_isi_bawaan($db){
	$q = $db->prepare("insert ignore into skala_kriteria (sumber, nilai, keterangan) values (?,?,?)");
	foreach(skala_bawaan() as $s => $baris){ foreach($baris as $n => $t){ $q->execute(array($s, $n, $t)); } }
}

// array('teks' => [sumber][0..5] => teks, 'diperbarui' => [sumber] => waktu). Bila tabel belum bisa dipakai, dipakai teks bawaan.
function skala_ambil($db){
	$teks = skala_bawaan(); $diper = array();
	if(skala_siap($db)){
		try {
			foreach($db->query("select sumber, nilai, keterangan, diperbarui from skala_kriteria") as $r){
				$s = $r['sumber']; $n = (int)$r['nilai'];
				if(isset($teks[$s]) && isset($teks[$s][$n]) && trim($r['keterangan']) !== ''){ $teks[$s][$n] = $r['keterangan']; }
				if(!isset($diper[$s]) || $r['diperbarui'] > $diper[$s]){ $diper[$s] = $r['diperbarui']; }
			}
		} catch(Exception $e){}
	}
	return array('teks' => $teks, 'diperbarui' => $diper);
}
function skala_simpan($db, $sumber, $nilai, $teks){
	$db->prepare("insert into skala_kriteria (sumber, nilai, keterangan) values (?,?,?) on duplicate key update keterangan=values(keterangan)")->execute(array($sumber, (int)$nilai, $teks));
}
function skala_pulihkan($db){
	$db->exec("delete from skala_kriteria");
	skala_isi_bawaan($db);
}
