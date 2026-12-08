<?php
// Simulasi Jalur Karier: peta bercabang (kerja langsung / lanjut studi / wirausaha / lainnya) per program,
// dengan tahapan karier (peran, kisaran gaji, skill kunci) yang dikelola admin di menu Karier.
// Murni informasi tambahan: TIDAK memengaruhi nilai V TOPSIS maupun bobot AHP.
// Dipakai oleh: karier.php (admin), karier_jalur.php (siswa), partials/karier.php (ringkas di halaman Hasil).

function karier_tipe(){
	return array(
		'kerja'        => array('Kerja Langsung', 'b-ok'),
		'lanjut_studi' => array('Lanjut Studi', 'b-mid'),
		'wirausaha'    => array('Wirausaha', 'b-top'),
		'lainnya'      => array('Lainnya', 'b-none'),
	);
}

// Jalur + tahap untuk satu nama program (nama master program, bukan nama resmi prodi).
function karier_ambil($db, $namaProgram){
	$semua = karier_ambil_banyak($db, array($namaProgram));
	return isset($semua[$namaProgram]) ? $semua[$namaProgram] : array();
}

// Batch untuk beberapa nama program sekaligus. Mengembalikan nama_program => array jalur (terurut, dengan 'tahap').
// Array/kosong bila belum diisi admin atau tabel belum dimigrasi (database/migrasi-karier.sql).
function karier_ambil_banyak($db, $namaProgram){
	$namaProgram = array_values(array_unique(array_filter($namaProgram, function($n){ return trim((string)$n) !== ''; })));
	if(!count($namaProgram)){ return array(); }
	try{
		$in = implode(',', array_fill(0, count($namaProgram), '?'));
		$q = $db->prepare("select j.*, g.nama as nama_program from karier_jalur j join program g on g.id=j.id_program
			where g.nama in ($in) order by g.nama, j.urutan, j.id");
		$q->execute($namaProgram);
		$jalur = $q->fetchAll();
	} catch(Exception $e){ return array(); }
	if(!count($jalur)){ return array(); }
	$ids = array();
	foreach($jalur as $j){ $ids[] = (int)$j['id']; }
	$tahap = array();
	try{
		$in2 = implode(',', array_fill(0, count($ids), '?'));
		$qt = $db->prepare("select * from karier_tahap where id_jalur in ($in2) order by id_jalur, urutan, id");
		$qt->execute($ids);
		foreach($qt->fetchAll() as $t){ $tahap[(int)$t['id_jalur']][] = $t; }
	} catch(Exception $e){}
	$out = array();
	foreach($jalur as $j){
		$j['tahap'] = isset($tahap[(int)$j['id']]) ? $tahap[(int)$j['id']] : array();
		$out[$j['nama_program']][] = $j;
	}
	return $out;
}

function karier_angka($v){
	$v = (float)$v;
	return (abs($v - round($v)) < 1e-9) ? (string)(int)round($v) : number_format($v, 1);
}
function karier_gaji_teks($min, $max){
	if($min === null && $max === null){ return ''; }
	if($min !== null && $max !== null){
		if(abs((float)$min - (float)$max) < 1e-9){ return 'sekitar Rp ' . karier_angka($min) . ' juta/bulan'; }
		return 'Rp ' . karier_angka($min) . '-' . karier_angka($max) . ' juta/bulan';
	}
	$v = $min !== null ? $min : $max;
	return 'sekitar Rp ' . karier_angka($v) . ' juta/bulan';
}

// Validasi isian form admin (satu jalur + daftar tahapnya). Mengembalikan '' bila sah, atau pesan galat.
function karier_validasi($j, $tahapList){
	if(trim($j['nama']) === ''){ return 'Nama jalur wajib diisi.'; }
	$tipe = karier_tipe();
	if(!isset($tipe[$j['tipe']])){ return 'Tipe jalur tidak dikenali.'; }
	$ada = 0;
	foreach($tahapList as $t){
		if(trim($t['label']) === ''){ continue; }
		$ada++;
		if($t['gaji_min'] !== null && $t['gaji_max'] !== null && (float)$t['gaji_min'] > (float)$t['gaji_max']){
			return 'Pada tahap "' . $t['label'] . '", gaji minimum tidak boleh lebih besar dari maksimum.';
		}
	}
	if($ada === 0){ return 'Isi minimal satu tahap (beri label, misalnya "0-2 tahun").'; }
	return '';
}

// Gaya tampilan peta karier. Dipanggil sekali per halaman (karier_jalur.php, partials/karier.php).
function karier_css(){
?>
<style>
.kj-peta{background:#fff;border:1px solid #e3e6ef;border-radius:14px;padding:20px;margin-bottom:16px}
.kj-root{display:inline-flex;align-items:center;gap:8px;background:#f4f6ff;color:#2f3ca3;border:1px solid #d4d9f5;border-radius:999px;padding:8px 16px;font-weight:700;font-size:14px;margin-bottom:18px}
.kj-branches{display:flex;flex-wrap:wrap;gap:16px;position:relative;padding-top:18px}
.kj-branches::before{content:'';position:absolute;top:0;left:6%;right:6%;height:2px;background:#e2e5f0}
.kj-branch{flex:1 1 230px;min-width:230px;position:relative;border:1px solid #e3e6ef;border-radius:12px;padding:14px;background:#fbfbfe}
.kj-branch::before{content:'';position:absolute;top:-18px;left:50%;width:2px;height:18px;background:#e2e5f0}
.kj-bh h4{margin:6px 0 2px;font-size:15px}
.kj-tl{list-style:none;margin:12px 0 0;padding:0;border-left:2px solid #e2e5f0}
.kj-tl li{position:relative;padding:0 0 14px 16px;margin-left:2px}
.kj-tl li::before{content:'';position:absolute;left:-5px;top:3px;width:8px;height:8px;border-radius:50%;background:#3d4cc4}
.kj-tl li:last-child{padding-bottom:0}
.kj-lbl{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#68708f}
.kj-gaji{font-size:13px;color:#0b6b54;font-weight:700;margin-top:2px}
.kj-tl p{margin:4px 0 0;font-size:13.5px;line-height:1.5}
.kj-skill{margin-top:4px;font-size:12px;color:#68708f}
.kj-cocok{margin-top:12px;padding-top:12px;border-top:1px dashed #e2e5f0;font-size:13.5px}
@media(max-width:820px){.kj-branches::before,.kj-branch::before{display:none}}
</style>
<?php
}

// Kartu satu jalur (cabang) karier beserta garis waktu tahapannya.
function karier_kartu($j){
	$tipe = karier_tipe();
	$info = isset($tipe[$j['tipe']]) ? $tipe[$j['tipe']] : array($j['tipe'], 'b-none');
	echo '<div class="kj-branch"><div class="kj-bh"><span class="badge ' . $info[1] . '">' . h($info[0]) . '</span><h4>' . h($j['nama']) . '</h4>';
	if(!empty($j['ringkasan'])){ echo '<p class="muted" style="margin:2px 0 0;font-size:13px">' . h($j['ringkasan']) . '</p>'; }
	echo '</div><ul class="kj-tl">';
	foreach($j['tahap'] as $t){
		$gaji = karier_gaji_teks($t['gaji_min'], $t['gaji_max']);
		echo '<li><div class="kj-lbl">' . h($t['label']) . '</div>';
		if(!empty($t['peran'])){ echo '<b>' . h($t['peran']) . '</b>'; }
		if($gaji !== ''){ echo '<div class="kj-gaji">' . h($gaji) . '</div>'; }
		if(!empty($t['deskripsi'])){ echo '<p>' . h($t['deskripsi']) . '</p>'; }
		if(!empty($t['skill_kunci'])){ echo '<div class="kj-skill">Skill kunci: ' . h($t['skill_kunci']) . '</div>'; }
		echo '</li>';
	}
	echo '</ul>';
	if(!empty($j['cocok_untuk'])){ echo '<div class="kj-cocok"><b>Cocok untuk kamu yang...</b><p style="margin:4px 0 0">' . h($j['cocok_untuk']) . '</p></div>'; }
	echo '</div>';
}

// Peta satu program: simpul akar ("Lulus ...") + seluruh jalurnya berdampingan.
function karier_peta($namaProgram, $jalurList){
	echo '<div class="kj-peta"><div class="kj-root">&#127891; Lulus <b>' . h($namaProgram) . '</b></div><div class="kj-branches">';
	foreach($jalurList as $j){ karier_kartu($j); }
	echo '</div></div>';
}
