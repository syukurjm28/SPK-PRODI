<?php
// Kartu "Ringkasan untuk kamu" pada halaman Hasil. Memakai $db, $row, $det.
// Urutan: cache hasil AI -> panggil AI (hanya untuk siswa pemilik, dan bila kunci tersedia) -> teks statis.
require_once 'lib/ringkasan_ai.php';

// kartu hanya tampil bila data hasil lengkap (analisis lama / rusak dilewati tanpa error)
$rai_ok = is_array($det) && isset($det['topsis']['data'], $det['kriteria'], $det['bobot']) && count($det['topsis']['data']) > 0;
if($rai_ok){
$rai_teks = null; $rai_sumber = '';
try{
	$q = $db->prepare("select teks from ringkasan_ai where id_analisis=?");
	$q->execute(array((int)$row['id']));
	$hit = $q->fetchColumn();
	if($hit !== false){ $rai_teks = (string)$hit; $rai_sumber = 'ai'; }
} catch(Exception $e){}

if($rai_teks === null){
	// bila panggilan AI gagal, jangan diulang di setiap muat ulang halaman: tunggu 10 menit (per sesi)
	$rai_blok = isset($_SESSION['rai_jeda'][(int)$row['id']]) && $_SESSION['rai_jeda'][(int)$row['id']] > time();
	$ai = (is_admin() || $rai_blok) ? null : rai_panggil_ai($det);
	if($ai === null && !is_admin() && !$rai_blok){ $_SESSION['rai_jeda'][(int)$row['id']] = time() + 600; }
	if($ai !== null){
		$rai_teks = $ai; $rai_sumber = 'ai';
		try{
			$db->prepare("insert into ringkasan_ai (id_analisis, teks) values (?,?)")->execute(array((int)$row['id'], $ai));
		} catch(Exception $e){}
	} else {
		$rai_teks = rai_teks_statis($det); $rai_sumber = 'statis';
	}
}
?>
<div class="card" style="margin-bottom:20px">
	<h2>Ringkasan untuk kamu</h2>
	<?php foreach(preg_split("/\n\s*\n/", trim($rai_teks)) as $para){ ?>
		<p style="margin-bottom:10px;line-height:1.6"><?php echo nl2br(h(trim($para))) ?></p>
	<?php } ?>
	<p class="muted" style="font-size:12.5px;margin-top:6px">
		<?php echo $rai_sumber === 'ai' ? 'Disusun dengan bantuan AI dari data hasil analisis.' : 'Disusun otomatis dari data hasil analisis.' ?>
	</p>
</div>
<?php } ?>
