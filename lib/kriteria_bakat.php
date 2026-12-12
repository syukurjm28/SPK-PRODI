<?php
// Paket "Passion & Bakat": menonaktifkan kriteria Persaingan Masuk dan Potensi Penghasilan (datanya sulit diperoleh) dan
// mengaktifkan kriteria Kecocokan Tipe Minat (RIASEC). Persaingan tetap dipakai sebagai kartu risiko di halaman Hasil.
// Bisa diterapkan lewat tombol di menu Kriteria, atau lewat database/migrasi-kriteria-bakat.sql. Seluruhnya bisa diatur ulang manual.
function kriteria_paket_status($db){
	$st = array('bakat' => false, 'persaingan' => false, 'gaji' => false);
	foreach($db->query("select sumber, aktif from kriteria")->fetchAll() as $r){
		if(isset($st[$r['sumber']]) && $r['aktif']){ $st[$r['sumber']] = true; }
	}
	return $st;
}

// true bila berhasil, atau string pesan galat
function kriteria_paket_bakat($db){
	try {
		$st = kriteria_paket_status($db);
		$aktif = (int)$db->query("select count(*) from kriteria where aktif=1")->fetchColumn();
		$sesudah = $aktif - ($st['persaingan'] ? 1 : 0) - ($st['gaji'] ? 1 : 0) + ($st['bakat'] ? 0 : 1);
		if($sesudah > MAKS_KRITERIA){ return 'Kriteria aktif akan melebihi batas ' . MAKS_KRITERIA . '. Nonaktifkan kriteria lain dulu.'; }

		// kolom sumber berupa ENUM: tambahkan nilai 'bakat' bila belum ada
		$kol = $db->query("show columns from kriteria like 'sumber'")->fetch();
		if($kol && strpos($kol['Type'], "'bakat'") === false){
			$db->exec("alter table kriteria modify sumber enum('minat','akademik','lokasi','prospek','gaji','biaya','persaingan','akreditasi','kustom','bakat') not null default 'kustom'");
		}
		$db->exec("update kriteria set aktif=0 where sumber in ('persaingan','gaji')");
		$id = $db->query("select id from kriteria where sumber='bakat' limit 1")->fetchColumn();
		if($id){
			$db->prepare("update kriteria set aktif=1 where id=?")->execute(array((int)$id));
		} else {
			$mx = (int)$db->query("select coalesce(max(cast(substring(kode, 2) as unsigned)), 0) from kriteria")->fetchColumn();
			$db->prepare("insert into kriteria (kode, nama, jenis, sumber, keterangan, aktif) values (?,?,?,?,?,1)")->execute(array(
				'C' . ($mx + 1), 'Kecocokan Tipe Minat (RIASEC)', 'benefit', 'bakat',
				'Kecocokan tipe minat RIASEC-mu (dari tes minat) dengan tipe RIASEC program, model heksagon Holland (skala 1-5).'));
		}
		return true;
	} catch(Exception $e){
		return 'Paket belum bisa diterapkan' . (APP_DEBUG ? ': ' . $e->getMessage() : '. Periksa hak akses database atau jalankan database/migrasi-kriteria-bakat.sql di phpMyAdmin.');
	}
}
