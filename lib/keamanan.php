<?php
// Pembatasan percobaan (masuk, daftar) berbasis database, bukan sesi:
// membuang cookie atau membuka sesi baru tidak mengulang hitungan. Tabel dibuat otomatis bila belum ada
// (atau jalankan database/migrasi-keamanan.sql). Bila tabel tidak bisa dipakai, pembatasan dilewati (tidak memblokir pengguna).
function ip_klien(){ return isset($_SERVER['REMOTE_ADDR']) ? substr((string)$_SERVER['REMOTE_ADDR'], 0, 45) : '0'; }

function percobaan_siap($db){
	static $siap = null;
	if($siap !== null){ return $siap; }
	try{
		$db->exec("create table if not exists percobaan (id bigint unsigned not null auto_increment primary key, kunci varchar(60) not null, waktu int unsigned not null, key idx_kunci_waktu (kunci, waktu)) engine=InnoDB default charset=utf8mb4");
		if(mt_rand(1, 50) === 1){ $db->prepare("delete from percobaan where waktu < ?")->execute(array(time() - 86400)); }
		$siap = true;
	} catch(Exception $e){ $siap = false; }
	return $siap;
}
function percobaan_hitung($db, $kunci, $jendela){
	if(!percobaan_siap($db)){ return 0; }
	try{ $q = $db->prepare("select count(*) from percobaan where kunci=? and waktu>?"); $q->execute(array($kunci, time() - (int)$jendela)); return (int)$q->fetchColumn(); }
	catch(Exception $e){ return 0; }
}
function percobaan_catat($db, $kunci){
	if(!percobaan_siap($db)){ return; }
	try{ $db->prepare("insert into percobaan (kunci, waktu) values (?,?)")->execute(array($kunci, time())); } catch(Exception $e){}
}
function percobaan_hapus($db, $kunci){
	if(!percobaan_siap($db)){ return; }
	try{ $db->prepare("delete from percobaan where kunci=?")->execute(array($kunci)); } catch(Exception $e){}
}
