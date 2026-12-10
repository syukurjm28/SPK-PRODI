<?php
// Alat uji untuk baris perintah saja. Lewat browser dimatikan agar tidak ada yang bisa menghabiskan kuota API.
if(PHP_SAPI !== 'cli'){ http_response_code(404); exit; }
// Tes koneksi ke penyedia AI yang diatur di config.php (AI_PROVIDER, AI_API_KEY, AI_MODEL).
// Jalankan dari folder project:  php tes_ai.php
// Tidak menyimpan apa pun ke database dan tidak menampilkan kunci.
require 'config.php';
require_once 'lib/ringkasan_ai.php';

$k = rai_konfig();
echo "Penyedia: {$k['provider']} | model: {$k['model']}\n";
if($k['kunci'] === ''){
	echo "AI_API_KEY di config.php masih kosong. Isi dulu lalu jalankan ulang.\n";
	exit(1);
}

// data contoh (bukan data siswa sungguhan)
$det = array(
	'kriteria' => array(
		array('id' => 1, 'kode' => 'C1', 'nama' => 'Minat', 'jenis' => 'benefit'),
		array('id' => 6, 'kode' => 'C6', 'nama' => 'Persaingan Masuk', 'jenis' => 'cost'),
		array('id' => 8, 'kode' => 'C8', 'nama' => 'Akreditasi', 'jenis' => 'benefit'),
	),
	'bobot' => array(1 => 0.5, 6 => 0.2, 8 => 0.3),
	'topsis' => array('data' => array(
		array('rank' => 1, 'id' => 101, 'nama' => 'Teknik Informatika', 'program' => 'Teknik Informatika', 'pt' => 'UNS', 'kota' => 'Surakarta', 'v' => 0.81, 'resmi' => true, 'akr' => 'A', 'akr_exp' => false, 'x' => array(1 => 4.0, 6 => 3.0, 8 => 5), 'est' => array()),
		array('rank' => 2, 'id' => 102, 'nama' => 'Sistem Informasi', 'program' => 'Sistem Informasi', 'pt' => 'UNY', 'kota' => 'Yogyakarta', 'v' => 0.64, 'resmi' => false, 'akr' => 'B', 'akr_exp' => false, 'x' => array(1 => 3.0, 6 => 5.0, 8 => 4), 'est' => array(6 => true)),
	)),
);

$r = rai_kirim(rai_prompt(rai_data($det, 2)));
if(!$r['ok']){
	echo "GAGAL (HTTP {$r['kode']}): {$r['pesan']}\n";
	echo "Periksa: kunci API (401/403), nama model di AI_MODEL (404), atau kuota gratis yang habis (429).\n";
	echo "Pada tier gratis, kuota bisa habis dalam hitungan menit; coba lagi nanti atau ganti model.\n";
	exit(2);
}
echo "BERHASIL (HTTP {$r['kode']}).\n";
echo "----- teks ringkasan -----\n{$r['teks']}\n";
