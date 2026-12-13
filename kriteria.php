<?php
require 'config.php';
require_role('admin');
require_once __DIR__ . '/lib/kriteria_bakat.php';
$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';
$SUMBER = array(
	'minat' => 'Minat siswa', 'akademik' => 'Nilai rapor siswa', 'lokasi' => 'Lokasi kampus (wilayah kuliah pilihan siswa)',
	'prospek' => 'Prospek kerja (atribut program, skala 1-5)', 'gaji' => 'Potensi penghasilan (atribut program, skala 1-5)',
	'biaya' => 'Biaya kuliah (skala 1-5)', 'persaingan' => 'Persaingan masuk (peminat per kursi SNBT)',
	'akreditasi' => 'Akreditasi prodi (Unggul/A, Baik Sekali/B, Baik/C)', 'kustom' => 'Kustom (nilai diisi manual per prodi)',
	'bakat' => 'Kecocokan tipe minat RIASEC siswa dengan program (tes minat)',
	'tuntutan' => 'Kesesuaian kemampuan belajar siswa dengan tuntutan program (tes kemampuan belajar)',
);
$KHUSUS = array('minat', 'akademik', 'lokasi', 'bakat', 'tuntutan');   // dihitung dari isian siswa: tidak dapat dihapus
$jAktif = (int)$db->query("select count(*) from kriteria where aktif=1")->fetchColumn();
$CATATAN = 'Perubahan himpunan kriteria aktif membuat siswa perlu menyimpan ulang perbandingan AHP (pasangan baru terisi "sama penting").';

// ---- aksi POST: hapus & aktif/nonaktif ----
if(is_post() && (isset($_POST['hapus']) || isset($_POST['toggle']))){
	csrf_check();
	$id = (int)(isset($_POST['hapus']) ? $_POST['hapus'] : $_POST['toggle']);
	$q = $db->prepare("select * from kriteria where id=?"); $q->execute(array($id));
	$k = $q->fetch();
	if(!$k){ flash('Kriteria tidak ditemukan.', 'err'); redirect('kriteria.php'); }
	if(isset($_POST['hapus'])){
		$dobelQ = $db->prepare("select count(*) from kriteria where sumber=?"); $dobelQ->execute(array($k['sumber']));
		if(in_array($k['sumber'], $KHUSUS) && (int)$dobelQ->fetchColumn() < 2){ flash('Kriteria ' . $k['nama'] . ' tidak dapat dihapus, hanya dapat dinonaktifkan.', 'err'); }
		else if($k['aktif'] && $jAktif <= MIN_KRITERIA){ flash('Minimal ' . MIN_KRITERIA . ' kriteria harus aktif.', 'err'); }
		else { $db->prepare("delete from kriteria where id=?")->execute(array($id)); flash('Kriteria dihapus. ' . $CATATAN, 'warn'); }
	} else {
		if($k['aktif'] && $jAktif <= MIN_KRITERIA){ flash('Minimal ' . MIN_KRITERIA . ' kriteria harus aktif.', 'err'); }
		else if(!$k['aktif'] && $jAktif >= MAKS_KRITERIA){ flash('Maksimal ' . MAKS_KRITERIA . ' kriteria aktif.', 'err'); }
		else { $db->prepare("update kriteria set aktif=? where id=?")->execute(array($k['aktif'] ? 0 : 1, $id)); flash('Status kriteria diubah. ' . $CATATAN, 'warn'); }
	}
	redirect('kriteria.php');
}

// ---- form tambah/ubah ----
if($aksi === 'form'){
	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	$d = array('kode' => '', 'nama' => '', 'jenis' => 'benefit', 'sumber' => 'kustom', 'keterangan' => '', 'aktif' => ($jAktif < MAKS_KRITERIA ? 1 : 0));
	if($id){
		$q = $db->prepare("select * from kriteria where id=?"); $q->execute(array($id));
		$r = $q->fetch();
		if($r){ $d = $r; } else { $id = 0; }
	}
	$khusus = in_array($d['sumber'], $KHUSUS);
	if(!$id){
		$nx = (int)$db->query("select coalesce(max(id),0)+1 from kriteria")->fetchColumn();
		$d['kode'] = 'C' . $nx;
	}
	$err = '';
	if(is_post()){
		csrf_check();
		$d['kode'] = strtoupper(trim($_POST['kode']));
		$d['nama'] = trim($_POST['nama']);
		$d['keterangan'] = trim($_POST['keterangan']);
		$d['aktif'] = isset($_POST['aktif']) ? 1 : 0;
		if(!$khusus){
			$d['jenis'] = ($_POST['jenis'] === 'cost') ? 'cost' : 'benefit';
			$sm = $_POST['sumber'];
			$d['sumber'] = (isset($SUMBER[$sm]) && !in_array($sm, $KHUSUS)) ? $sm : 'kustom';
		} else { $d['jenis'] = 'benefit'; }
		$cek = $db->prepare("select count(*) from kriteria where kode=? and id<>?"); $cek->execute(array($d['kode'], $id));
		$dup = 0;
		if($d['sumber'] !== 'kustom'){
			$c2 = $db->prepare("select count(*) from kriteria where sumber=? and id<>?"); $c2->execute(array($d['sumber'], $id)); $dup = (int)$c2->fetchColumn();
		}
		$sebelum = $id ? (int)$db->query("select aktif from kriteria where id=" . $id)->fetchColumn() : 0;
		$aktifBaru = $jAktif - $sebelum + $d['aktif'];
		if(!preg_match('/^[A-Z0-9]{1,8}$/', $d['kode'])){ $err = 'Kode 1-8 karakter huruf besar/angka.'; }
		else if($d['nama'] === ''){ $err = 'Nama kriteria wajib diisi.'; }
		else if($cek->fetchColumn() > 0){ $err = 'Kode sudah dipakai kriteria lain.'; }
		else if($dup > 0){ $err = 'Sumber data ini sudah dipakai kriteria lain. Gunakan sumber "Kustom" untuk kriteria tambahan.'; }
		else if($aktifBaru > MAKS_KRITERIA){ $err = 'Maksimal ' . MAKS_KRITERIA . ' kriteria aktif.'; }
		else if($aktifBaru < MIN_KRITERIA){ $err = 'Minimal ' . MIN_KRITERIA . ' kriteria harus aktif.'; }
		else {
			if($id){
				$u = $db->prepare("update kriteria set kode=?, nama=?, jenis=?, sumber=?, keterangan=?, aktif=? where id=?");
				$u->execute(array($d['kode'], $d['nama'], $d['jenis'], $d['sumber'], $d['keterangan'], $d['aktif'], $id));
			} else {
				$u = $db->prepare("insert into kriteria (kode,nama,jenis,sumber,keterangan,aktif) values (?,?,?,?,?,?)");
				$u->execute(array($d['kode'], $d['nama'], $d['jenis'], $d['sumber'], $d['keterangan'], $d['aktif']));
			}
			flash('Kriteria tersimpan. ' . ($d['sumber'] === 'kustom' ? 'Isi nilainya per prodi di menu Prodi. ' : '') . $CATATAN, 'warn');
			redirect('kriteria.php');
		}
	}
	$judul = $id ? 'Edit Kriteria' : 'Tambah Kriteria'; $nav = 'kriteria';
	include 'partials/header.php';
	?>
	<div class="ph"><div><h1><?php echo $id ? 'Edit Kriteria' : 'Tambah Kriteria' ?></h1><p>Kriteria aktif menjadi dasar perbandingan AHP dan perhitungan TOPSIS.</p></div>
		<div class="act"><a class="btn" href="kriteria.php"><?php echo ico('back') ?>Kembali</a></div></div>
	<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
	<form method="post" class="card fcard">
		<?php echo csrf_field() ?>
		<div class="fg">
			<div class="fld"><label class="l" for="kode">Kode</label><input type="text" id="kode" name="kode" maxlength="8" value="<?php echo h($d['kode']) ?>" required></div>
			<div class="fld"><label class="l" for="nama">Nama kriteria</label><input type="text" id="nama" name="nama" maxlength="60" value="<?php echo h($d['nama']) ?>" required autofocus></div>
			<div class="fld"><label class="l" for="jenis">Jenis</label>
				<select id="jenis" name="jenis" <?php echo $khusus ? 'disabled' : '' ?>>
					<option value="benefit" <?php echo $d['jenis'] === 'benefit' ? 'selected' : '' ?>>Benefit (makin besar makin baik)</option>
					<option value="cost" <?php echo $d['jenis'] === 'cost' ? 'selected' : '' ?>>Cost (makin kecil makin baik)</option>
				</select><?php if($khusus){ ?><small>Kriteria personal selalu benefit.</small><?php } ?></div>
			<div class="fld"><label class="l" for="sumber">Sumber nilai</label>
				<select id="sumber" name="sumber" <?php echo $khusus ? 'disabled' : '' ?>>
					<?php foreach($SUMBER as $k => $v){ if(in_array($k, $KHUSUS) && $d['sumber'] !== $k){ continue; } ?>
					<option value="<?php echo $k ?>" <?php echo $d['sumber'] === $k ? 'selected' : '' ?>><?php echo h($v) ?></option>
					<?php } ?>
				</select><small>"Kustom": nilai diisi manual untuk setiap prodi pada menu Prodi.</small></div>
			<div class="fld full"><label class="l" for="ket">Keterangan</label><input type="text" id="ket" name="keterangan" maxlength="250" value="<?php echo h($d['keterangan']) ?>"></div>
			<div class="fld full"><label style="display:flex;gap:10px;align-items:center;font-weight:600"><input type="checkbox" name="aktif" value="1" <?php echo $d['aktif'] ? 'checked' : '' ?> style="width:18px;height:18px">Aktif (dipakai dalam analisis)</label></div>
		</div>
		<div class="fa"><button type="submit" class="btn btn-p btn-lg">Simpan</button><a href="kriteria.php" class="btn btn-lg">Batal</a></div>
	</form>
	<?php
	include 'partials/footer.php'; exit;
}

// ---- paket kriteria ----
if(is_post() && isset($_POST['paket'])){
	csrf_check();
	if($_POST['paket'] === 'tuntutan'){
		$hasil = kriteria_paket_tuntutan($db);
		$ok = 'Kriteria Kesesuaian Tuntutan Belajar diaktifkan. Siswa perlu mengikuti tes kemampuan belajar dan menyimpan ulang Prioritas; analisis lama tetap tersimpan. Tinjau nilai tuntutan tiap program di menu Data > Tuntutan Belajar.';
	} else {
		$hasil = kriteria_paket_bakat($db);
		$ok = 'Paket Passion & Bakat diterapkan. Siswa perlu mengikuti tes minat RIASEC dan menyimpan ulang Prioritas; analisis lama tetap tersimpan.';
	}
	if($hasil === true){ flash($ok); } else { flash($hasil, 'err'); }
	redirect('kriteria.php');
}

// ---- daftar ----
$rows = kriteria_list($db, true);
$judul = 'Kriteria'; $nav = 'kriteria';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Kriteria Penilaian</h1><p>Atur kriteria yang dipakai dalam AHP dan TOPSIS. Aktif: <?php echo $jAktif ?> dari maksimal <?php echo MAKS_KRITERIA ?>.</p></div>
	<div class="act"><a class="btn btn-p" href="kriteria.php?aksi=form"><?php echo ico('plus') ?>Tambah Kriteria</a></div></div>
<?php
$nAktif = 0; $jmlSumber = array();
foreach($rows as $rr){ if($rr['aktif']){ $nAktif++; } $jmlSumber[$rr['sumber']] = (isset($jmlSumber[$rr['sumber']]) ? $jmlSumber[$rr['sumber']] : 0) + 1; }
$dobel = array();
foreach($jmlSumber as $sm => $c){ if($c > 1 && $sm !== 'kustom'){ $dobel[] = isset($SUMBER[$sm]) ? $sm : $sm; } }
if($nAktif > MAKS_KRITERIA){ ?>
<div class="alert al-r"><b>Kriteria aktif <?php echo $nAktif ?>, melebihi batas <?php echo MAKS_KRITERIA ?>.</b> Analisis siswa tidak bisa dihitung sampai jumlahnya paling banyak <?php echo MAKS_KRITERIA ?>. Nonaktifkan kriteria yang tidak dipakai (misalnya Persaingan Masuk dan Potensi Penghasilan) atau hapus yang terduplikasi, lalu minta siswa menyimpan ulang Prioritas.</div>
<?php } ?>
<?php if(count($dobel)){ ?>
<div class="alert al-y">Ada lebih dari satu kriteria dengan sumber yang sama (<?php echo h(implode(', ', $dobel)) ?>), kemungkinan akibat menjalankan SQL migrasi lebih dari sekali. Hapus yang kembar lewat tombol hapus pada baris kriteria.</div>
<?php } ?>
<?php $ps = kriteria_paket_status($db); $paketSelesai = ($ps['bakat'] && !$ps['persaingan'] && !$ps['gaji']); ?>
<div class="card paket">
	<div><b>Paket Passion &amp; Bakat</b>
		<p class="muted">Menonaktifkan Persaingan Masuk dan Potensi Penghasilan (datanya sulit diperoleh), lalu mengaktifkan kriteria Kecocokan Tipe Minat (RIASEC) agar peringkat lebih mengikuti passion dan kecenderungan siswa. Persaingan tetap dipakai sebagai kartu risiko di halaman Hasil. Semua bisa diatur ulang dari tabel di bawah.</p></div>
	<?php if(!$paketSelesai){ ?>
	<form method="post"><?php echo csrf_field() ?><button class="btn btn-p" name="paket" value="bakat" data-confirm="Terapkan paket? Persaingan Masuk dan Potensi Penghasilan dinonaktifkan, Kecocokan Tipe Minat diaktifkan. Siswa harus menyimpan ulang Prioritas dan mengikuti tes minat.">Terapkan paket</button></form>
	<?php } else { ?><span class="badge b-top">Sudah diterapkan</span><?php } ?>
</div>
<div class="card paket">
	<div><b>Kesesuaian Tuntutan Belajar</b>
		<p class="muted">Menambah kriteria yang membandingkan kemampuan belajar siswa (hitungan, hafalan, praktik, kreativitas; dari tes 16 pernyataan) dengan tuntutan tiap program, agar peringkat lebih dekat ke kemampuan. Nilai tuntutan program diisi di menu Data &gt; Tuntutan Belajar dan perlu Anda tinjau.</p></div>
	<?php if(!$ps['tuntutan']){ ?>
	<form method="post"><?php echo csrf_field() ?><button class="btn btn-p" name="paket" value="tuntutan" data-confirm="Aktifkan kriteria Kesesuaian Tuntutan Belajar? Siswa harus mengikuti tes kemampuan belajar dan menyimpan ulang Prioritas.">Aktifkan kriteria</button></form>
	<?php } else { ?><span class="badge b-top">Aktif</span><?php } ?>
</div>
<div class="alert al-y"><?php echo h($CATATAN) ?></div>
<div class="tcard"><div class="tw"><table class="t">
	<thead><tr><th>Kode</th><th>Kriteria</th><th>Jenis</th><th>Sumber nilai</th><th class="c">Status</th><th class="r" width="190">Aksi</th></tr></thead>
	<tbody>
	<?php foreach($rows as $k){ ?>
	<tr style="<?php echo $k['aktif'] ? '' : 'opacity:.55' ?>">
		<td><b><?php echo h($k['kode']) ?></b></td>
		<td><b><?php echo h($k['nama']) ?></b><br><span class="muted"><?php echo h($k['keterangan']) ?></span></td>
		<td><span class="badge <?php echo $k['jenis'] === 'cost' ? 'b-mid' : 'b-top' ?>"><?php echo h($k['jenis']) ?></span></td>
		<td class="muted"><?php echo h($SUMBER[$k['sumber']]) ?></td>
		<td class="c"><span class="badge <?php echo $k['aktif'] ? 'b-top' : 'b-none' ?>"><?php echo $k['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
		<td class="r"><span class="acts">
			<form method="post" style="display:inline"><?php echo csrf_field() ?><button class="btn btn-s" name="toggle" value="<?php echo (int)$k['id'] ?>"><?php echo $k['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
			<a class="btn btn-s btn-w" href="kriteria.php?aksi=form&id=<?php echo (int)$k['id'] ?>" title="Edit"><?php echo ico('edit') ?></a>
			<?php if(!in_array($k['sumber'], $KHUSUS) || $jmlSumber[$k['sumber']] > 1){ ?>
			<form method="post" style="display:inline"><?php echo csrf_field() ?><button class="btn btn-s btn-r" name="hapus" value="<?php echo (int)$k['id'] ?>" title="Hapus" data-confirm="Hapus kriteria ini beserta nilai kustom dan perbandingan AHP terkait?"><?php echo ico('trash') ?></button></form>
			<?php } ?>
		</span></td>
	</tr>
	<?php } ?>
	</tbody>
</table></div></div>
<?php include 'partials/footer.php'; ?>
