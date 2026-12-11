<?php
require 'config.php';
require_role('admin');
$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';
$saya = (int)user()['id'];

// kolom status sudah ada di skema bawaan; tambahkan bila database lama belum punya
try { if(!$db->query("show columns from users like 'status'")->fetch()){ $db->exec("alter table users add column status enum('aktif','nonaktif') not null default 'aktif'"); } } catch(Exception $e){}
function panjang_u($s){ return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s); }

// jumlah admin aktif selain $kecuali (agar selalu tersisa minimal satu admin yang bisa masuk)
function admin_aktif_lain($db, $kecuali){
	$q = $db->prepare("select count(*) from users where role='admin' and coalesce(status,'aktif')='aktif' and id<>?");
	$q->execute(array((int)$kecuali));
	return (int)$q->fetchColumn();
}
function pengguna_ambil($db, $id){
	$q = $db->prepare("select id, nama, username, role, sekolah, coalesce(status,'aktif') as status from users where id=?");
	$q->execute(array((int)$id));
	return $q->fetch();
}
function sandi_acak($n = 10){
	$alf = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // tanpa karakter yang mudah tertukar (0/O, 1/l/I)
	$s = '';
	for($i = 0; $i < $n; $i++){ $s .= $alf[random_int(0, strlen($alf) - 1)]; }
	return $s;
}

// ---------- tindakan cepat dari daftar ----------
if(is_post() && $aksi === ''){
	csrf_check();
	if(isset($_POST['hapus'])){
		$t = pengguna_ambil($db, (int)$_POST['hapus']);
		if(!$t){ flash('Pengguna tidak ditemukan.', 'err'); }
		else if((int)$t['id'] === $saya){ flash('Kamu tidak bisa menghapus akunmu sendiri.', 'err'); }
		else if($t['role'] === 'admin' && $t['status'] === 'aktif' && admin_aktif_lain($db, $t['id']) < 1){ flash('Harus tersisa minimal satu admin aktif.', 'err'); }
		else {
			$db->prepare("delete from users where id=?")->execute(array((int)$t['id']));
			flash('Pengguna @' . $t['username'] . ' beserta seluruh datanya dihapus.');
		}
	} else if(isset($_POST['status'])){
		$t = pengguna_ambil($db, (int)$_POST['status']);
		if(!$t){ flash('Pengguna tidak ditemukan.', 'err'); }
		else if((int)$t['id'] === $saya){ flash('Kamu tidak bisa menonaktifkan akunmu sendiri.', 'err'); }
		else {
			$baru = ($t['status'] === 'aktif') ? 'nonaktif' : 'aktif';
			if($baru === 'nonaktif' && $t['role'] === 'admin' && admin_aktif_lain($db, $t['id']) < 1){ flash('Harus tersisa minimal satu admin aktif.', 'err'); }
			else {
				$db->prepare("update users set status=? where id=?")->execute(array($baru, (int)$t['id']));
				flash('Akun @' . $t['username'] . ($baru === 'aktif' ? ' diaktifkan kembali.' : ' dinonaktifkan. Pengguna tidak bisa masuk sampai diaktifkan lagi.'));
			}
		}
	} else if(isset($_POST['reset'])){
		$t = pengguna_ambil($db, (int)$_POST['reset']);
		if(!$t){ flash('Pengguna tidak ditemukan.', 'err'); }
		else {
			$pw = sandi_acak();
			$db->prepare("update users set password=? where id=?")->execute(array(password_hash($pw, PASSWORD_DEFAULT), (int)$t['id']));
			flash('Password @' . $t['username'] . ' direset menjadi: ' . $pw . ' (catat dan berikan ke pengguna; tidak akan ditampilkan lagi).');
		}
	}
	redirect('pengguna.php' . (isset($_GET['role']) ? '?role=' . urlencode($_GET['role']) : ''));
}

// ---------- form tambah / ubah ----------
if($aksi === 'form'){
	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	$d = array('nama' => '', 'username' => '', 'role' => 'siswa', 'sekolah' => '', 'status' => 'aktif');
	if($id){
		$r = pengguna_ambil($db, $id);
		if($r){ $d = $r; } else { $id = 0; }
	}
	$diriSendiri = ($id && $id === $saya);
	$err = '';
	if(is_post()){
		csrf_check();
		$d['nama'] = isset($_POST['nama']) ? trim($_POST['nama']) : '';
		$d['username'] = isset($_POST['username']) ? trim($_POST['username']) : '';
		$d['sekolah'] = isset($_POST['sekolah']) ? trim($_POST['sekolah']) : '';
		$d['role'] = (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'admin' : 'siswa';
		$d['status'] = (isset($_POST['status']) && $_POST['status'] === 'nonaktif') ? 'nonaktif' : 'aktif';
		if($diriSendiri){ $d['role'] = 'admin'; $d['status'] = 'aktif'; }   // akun sendiri: peran dan status tidak bisa diturunkan
		$pw = isset($_POST['password']) ? (string)$_POST['password'] : '';
		$cek = $db->prepare("select count(*) from users where username=? and id<>?"); $cek->execute(array($d['username'], $id));
		$awal = $id ? pengguna_ambil($db, $id) : null;
		$tetapAdminAktif = ($d['role'] === 'admin' && $d['status'] === 'aktif');
		if($d['nama'] === '' || $d['username'] === ''){ $err = 'Nama dan username wajib diisi.'; }
		else if(panjang_u($d['nama']) > 100 || panjang_u($d['sekolah']) > 100){ $err = 'Nama dan sekolah maksimal 100 karakter.'; }
		else if(!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $d['username'])){ $err = 'Username 3-30 karakter: huruf, angka, titik, atau garis bawah.'; }
		else if($cek->fetchColumn() > 0){ $err = 'Username sudah dipakai pengguna lain.'; }
		else if(!$id && strlen($pw) < 8){ $err = 'Password minimal 8 karakter.'; }
		else if($id && $pw !== '' && strlen($pw) < 8){ $err = 'Password baru minimal 8 karakter (kosongkan bila tidak diubah).'; }
		else if($pw !== '' && strtolower($pw) === strtolower($d['username'])){ $err = 'Password tidak boleh sama dengan username.'; }
		else if($awal && $awal['role'] === 'admin' && $awal['status'] === 'aktif' && !$tetapAdminAktif && admin_aktif_lain($db, $id) < 1){ $err = 'Harus tersisa minimal satu admin aktif.'; }
		else {
			try {
				if($id){
					$db->prepare("update users set nama=?, username=?, role=?, sekolah=?, status=? where id=?")->execute(array($d['nama'], $d['username'], $d['role'], $d['sekolah'] === '' ? null : $d['sekolah'], $d['status'], $id));
					if($pw !== ''){ $db->prepare("update users set password=? where id=?")->execute(array(password_hash($pw, PASSWORD_DEFAULT), $id)); }
					if($diriSendiri){ $_SESSION['user']['nama'] = $d['nama']; $_SESSION['user']['username'] = $d['username']; }
					flash('Data pengguna tersimpan.');
				} else {
					$db->prepare("insert into users (nama, username, password, role, sekolah, status) values (?,?,?,?,?,?)")->execute(array($d['nama'], $d['username'], password_hash($pw, PASSWORD_DEFAULT), $d['role'], $d['sekolah'] === '' ? null : $d['sekolah'], $d['status']));
					flash('Pengguna @' . $d['username'] . ' ditambahkan.');
				}
				redirect('pengguna.php');
			} catch(PDOException $e){ $err = 'Username sudah dipakai pengguna lain.'; }
		}
	}
	$judul = $id ? 'Edit Pengguna' : 'Tambah Pengguna'; $nav = 'pengguna';
	include 'partials/header.php';
	?>
	<div class="ph"><div><h1><?php echo $id ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h1><p><?php echo $id ? 'Ubah data akun. Kosongkan password bila tidak ingin menggantinya.' : 'Buat akun admin atau siswa baru.' ?></p></div><div class="act"><a class="btn" href="pengguna.php"><?php echo ico('back') ?>Kembali</a></div></div>
	<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
	<form method="post" class="card fcard" autocomplete="off">
		<?php echo csrf_field() ?>
		<div class="fg">
			<div class="fld"><label class="l" for="nm">Nama lengkap</label><input type="text" id="nm" name="nama" maxlength="100" value="<?php echo h($d['nama']) ?>" required autofocus></div>
			<div class="fld"><label class="l" for="un">Username</label><input type="text" id="un" name="username" maxlength="30" value="<?php echo h($d['username']) ?>" required autocomplete="off"><small>3-30 karakter: huruf, angka, titik, atau garis bawah.</small></div>
			<div class="fld"><label class="l" for="rl">Peran</label>
				<select id="rl" name="role"<?php echo $diriSendiri ? ' disabled' : '' ?>>
					<option value="siswa" <?php echo $d['role'] === 'siswa' ? 'selected' : '' ?>>Siswa</option>
					<option value="admin" <?php echo $d['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
				</select>
				<?php if($diriSendiri){ ?><small>Peran akunmu sendiri tidak bisa diubah.</small><?php } else { ?><small>Admin dapat mengelola seluruh data dan pengguna.</small><?php } ?></div>
			<div class="fld"><label class="l" for="st">Status</label>
				<select id="st" name="status"<?php echo $diriSendiri ? ' disabled' : '' ?>>
					<option value="aktif" <?php echo $d['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
					<option value="nonaktif" <?php echo $d['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif (tidak bisa masuk)</option>
				</select></div>
			<div class="fld full"><label class="l" for="sk">Sekolah</label><input type="text" id="sk" name="sekolah" maxlength="100" value="<?php echo h($d['sekolah']) ?>"><small>Opsional, terutama untuk siswa.</small></div>
			<div class="fld full"><label class="l" for="pw"><?php echo $id ? 'Password baru' : 'Password' ?></label>
				<div class="pwrow"><input type="password" id="pw" name="password" minlength="8" autocomplete="new-password"<?php echo $id ? '' : ' required' ?>><button type="button" class="btn" id="pwGen">Buat acak</button></div>
				<small>Minimal 8 karakter. <?php echo $id ? 'Kosongkan bila tidak diubah.' : 'Berikan kepada pengguna dan sarankan menggantinya.' ?></small></div>
		</div>
		<div class="fa"><button type="submit" class="btn btn-p"><?php echo ico('check') ?>Simpan</button><a class="btn" href="pengguna.php">Batal</a></div>
	</form>
	<script>
	(function(){
		var b = document.getElementById('pwGen'), f = document.getElementById('pw');
		if(!b || !f){ return; }
		b.addEventListener('click', function(){
			var a = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789', s = '', x = new Uint32Array(10);
			(window.crypto || window.msCrypto).getRandomValues(x);
			for(var i = 0; i < x.length; i++){ s += a.charAt(x[i] % a.length); }
			f.type = 'text'; f.value = s; f.focus(); f.select();
		});
	})();
	</script>
	<?php
	include 'partials/footer.php';
	exit;
}

// ---------- daftar ----------
$semua = $db->query("select u.id, u.nama, u.username, u.role, u.sekolah, u.dibuat, coalesce(u.status,'aktif') as status,
	(select count(*) from analisis a where a.id_user=u.id) as jml
	from users u order by (u.role='admin') desc, u.id desc")->fetchAll();
$hit = array('semua' => count($semua), 'admin' => 0, 'siswa' => 0, 'nonaktif' => 0);
foreach($semua as $r){ $hit[$r['role']]++; if($r['status'] === 'nonaktif'){ $hit['nonaktif']++; } }
$f = (isset($_GET['role']) && isset($hit[$_GET['role']])) ? $_GET['role'] : 'semua';
$rows = array();
foreach($semua as $r){
	if($f === 'semua' || ($f === 'nonaktif' && $r['status'] === 'nonaktif') || $f === $r['role']){ $rows[] = $r; }
}
$tab = array('semua' => 'Semua', 'admin' => 'Admin', 'siswa' => 'Siswa', 'nonaktif' => 'Nonaktif');
function inisial($nama){
	$p = preg_split('/\s+/', trim($nama)); $s = '';
	foreach(array_slice($p, 0, 2) as $w){ $s .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($w, 0, 1)) : strtoupper(substr($w, 0, 1)); }
	return $s === '' ? '?' : $s;
}
$judul = 'Pengguna'; $nav = 'pengguna';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Kelola Pengguna</h1><p>Tambah, ubah, nonaktifkan, atau hapus akun admin dan siswa.</p></div>
	<div class="act"><a class="btn btn-p" href="pengguna.php?aksi=form"><?php echo ico('plus') ?>Tambah Pengguna</a></div></div>

<div class="ustats">
	<div class="ustat"><b><?php echo $hit['semua'] ?></b><span>Total akun</span></div>
	<div class="ustat"><b><?php echo $hit['admin'] ?></b><span>Admin</span></div>
	<div class="ustat"><b><?php echo $hit['siswa'] ?></b><span>Siswa</span></div>
	<div class="ustat"><b><?php echo $hit['nonaktif'] ?></b><span>Nonaktif</span></div>
</div>
<div class="utabs" role="tablist" aria-label="Saring pengguna">
	<?php foreach($tab as $k => $lb){ ?><a href="pengguna.php<?php echo $k === 'semua' ? '' : '?role=' . $k ?>" class="<?php echo $f === $k ? 'on' : '' ?>"><?php echo $lb ?> <span><?php echo $hit[$k] ?></span></a><?php } ?>
</div>

<div class="tcard"><div class="tw"><table class="t">
	<thead><tr><th>Pengguna</th><th>Peran</th><th>Sekolah</th><th>Status</th><th>Terdaftar</th><th class="c">Analisis</th><th class="r" width="260">Aksi</th></tr></thead>
	<tbody>
	<?php if(!count($rows)){ ?><tr><td colspan="7" class="empty">Tidak ada pengguna pada filter ini.</td></tr><?php } ?>
	<?php foreach($rows as $r){ $diri = ((int)$r['id'] === $saya); ?>
	<tr>
		<td><div class="ucell"><span class="uav <?php echo $r['role'] === 'admin' ? 'admin' : '' ?>"><?php echo h(inisial($r['nama'])) ?></span>
			<div><b><?php echo h($r['nama']) ?></b><?php echo $diri ? ' <span class="badge b-ok">Anda</span>' : '' ?><br><span class="muted">@<?php echo h($r['username']) ?></span></div></div></td>
		<td><span class="badge <?php echo $r['role'] === 'admin' ? 'b-mid' : 'b-ok' ?>"><?php echo $r['role'] === 'admin' ? 'Admin' : 'Siswa' ?></span></td>
		<td><?php echo $r['sekolah'] ? h($r['sekolah']) : '<span class="muted">-</span>' ?></td>
		<td><span class="badge <?php echo $r['status'] === 'aktif' ? 'b-top' : 'b-low' ?>"><?php echo $r['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?></span></td>
		<td class="tgl"><span class="muted"><?php echo h(date('d M Y', strtotime($r['dibuat']))) ?></span></td>
		<td class="c"><?php echo (int)$r['jml'] ?></td>
		<td class="r"><span class="acts">
			<a class="btn btn-s btn-w" href="pengguna.php?aksi=form&amp;id=<?php echo (int)$r['id'] ?>" title="Edit"><?php echo ico('edit') ?></a>
			<form method="post"><?php echo csrf_field() ?><button class="btn btn-s btn-v2" name="reset" value="<?php echo (int)$r['id'] ?>" title="Buat password acak baru" data-confirm="Reset password @<?php echo h($r['username']) ?>? Password lama tidak berlaku lagi.">Reset PW</button></form>
			<?php if(!$diri){ ?>
			<form method="post"><?php echo csrf_field() ?><button class="btn btn-s" name="status" value="<?php echo (int)$r['id'] ?>" <?php echo $r['status'] === 'aktif' ? 'data-confirm="Nonaktifkan akun @' . h($r['username']) . '? Pengguna tidak bisa masuk."' : '' ?>><?php echo $r['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
			<form method="post"><?php echo csrf_field() ?><button class="btn btn-s btn-r" name="hapus" value="<?php echo (int)$r['id'] ?>" title="Hapus" data-confirm="Hapus @<?php echo h($r['username']) ?> beserta seluruh datanya? Tindakan ini tidak bisa dibatalkan."><?php echo ico('trash') ?></button></form>
			<?php } ?>
		</span></td>
	</tr>
	<?php } ?>
	</tbody>
</table></div></div>
<?php include 'partials/footer.php'; ?>
