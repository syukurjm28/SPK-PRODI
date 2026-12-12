<?php
// Paket kriteria (menu Kriteria):
//  - "Passion & Bakat": menonaktifkan Persaingan Masuk dan Potensi Penghasilan (datanya sulit diperoleh) dan mengaktifkan
//    Kecocokan Tipe Minat (RIASEC). Persaingan tetap dipakai sebagai kartu risiko di halaman Hasil.
//  - "Tuntutan Belajar": mengaktifkan Kesesuaian Tuntutan Belajar (kemampuan siswa vs tuntutan program).
// Bisa juga lewat database/migrasi-kriteria-bakat.sql dan database/migrasi-tuntutan.sql. Seluruhnya bisa diatur ulang manual.
function kriteria_paket_status($db){
	$st = array('bakat' => false, 'tuntutan' => false, 'persaingan' => false, 'gaji' => false);
	foreach($db->query("select sumber, aktif from kriteria")->fetchAll() as $r){
		if(isset($st[$r['sumber']]) && $r['aktif']){ $st[$r['sumber']] = true; }
	}
	return $st;
}

// kolom sumber berupa ENUM: pastikan 'bakat' dan 'tuntutan' tersedia
function kriteria_pastikan_enum($db){
	$kol = $db->query("show columns from kriteria like 'sumber'")->fetch();
	if($kol && (strpos($kol['Type'], "'bakat'") === false || strpos($kol['Type'], "'tuntutan'") === false)){
		$db->exec("alter table kriteria modify sumber enum('minat','akademik','lokasi','prospek','gaji','biaya','persaingan','akreditasi','kustom','bakat','tuntutan') not null default 'kustom'");
	}
}

function kriteria_tambah_atau_aktifkan($db, $sumber, $nama, $keterangan){
	$id = $db->prepare("select id from kriteria where sumber=? limit 1"); $id->execute(array($sumber)); $id = $id->fetchColumn();
	if($id){
		$db->prepare("update kriteria set aktif=1 where id=?")->execute(array((int)$id));
	} else {
		$mx = (int)$db->query("select coalesce(max(cast(substring(kode, 2) as unsigned)), 0) from kriteria")->fetchColumn();
		$db->prepare("insert into kriteria (kode, nama, jenis, sumber, keterangan, aktif) values (?,?,?,?,?,1)")->execute(array('C' . ($mx + 1), $nama, 'benefit', $sumber, $keterangan));
	}
}

// true bila berhasil, atau string pesan galat
function kriteria_paket_bakat($db){
	try {
		$st = kriteria_paket_status($db);
		$aktif = (int)$db->query("select count(*) from kriteria where aktif=1")->fetchColumn();
		$sesudah = $aktif - ($st['persaingan'] ? 1 : 0) - ($st['gaji'] ? 1 : 0) + ($st['bakat'] ? 0 : 1);
		if($sesudah > MAKS_KRITERIA){ return 'Kriteria aktif akan melebihi batas ' . MAKS_KRITERIA . '. Nonaktifkan kriteria lain dulu.'; }
		kriteria_pastikan_enum($db);
		$db->exec("update kriteria set aktif=0 where sumber in ('persaingan','gaji')");
		kriteria_tambah_atau_aktifkan($db, 'bakat', 'Kecocokan Tipe Minat (RIASEC)', 'Kecocokan tipe minat RIASEC-mu (dari tes minat) dengan tipe RIASEC program, model heksagon Holland (skala 1-5).');
		return true;
	} catch(Exception $e){
		return 'Paket belum bisa diterapkan' . (APP_DEBUG ? ': ' . $e->getMessage() : '. Periksa hak akses database atau jalankan database/migrasi-kriteria-bakat.sql di phpMyAdmin.');
	}
}

function kriteria_paket_tuntutan($db){
	try {
		$st = kriteria_paket_status($db);
		$aktif = (int)$db->query("select count(*) from kriteria where aktif=1")->fetchColumn();
		if(!$st['tuntutan'] && $aktif + 1 > MAKS_KRITERIA){ return 'Kriteria aktif sudah mencapai batas ' . MAKS_KRITERIA . '. Nonaktifkan satu kriteria dulu (misalnya lewat paket Passion & Bakat).'; }
		require_once __DIR__ . '/belajar.php';
		if(!belajar_siap($db)){ return 'Tabel tuntutan belajar belum bisa dibuat. Jalankan database/migrasi-tuntutan.sql di phpMyAdmin.'; }
		kriteria_pastikan_enum($db);
		kriteria_tambah_atau_aktifkan($db, 'tuntutan', 'Kesesuaian Tuntutan Belajar', 'Kesesuaian kemampuan belajarmu (hitungan, hafalan, praktik, kreativitas; dari tes) dengan tuntutan program (skala 1-5).');
		return true;
	} catch(Exception $e){
		return 'Paket belum bisa diterapkan' . (APP_DEBUG ? ': ' . $e->getMessage() : '. Periksa hak akses database atau jalankan database/migrasi-tuntutan.sql di phpMyAdmin.');
	}
}
