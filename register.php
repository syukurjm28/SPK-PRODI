<?php
require 'config.php';
if(user()){ redirect(home_url()); }
$err = ''; $nama = ''; $sekolah = ''; $un = '';
if(is_post()){
	csrf_check();
	$nama = isset($_POST['nama']) ? trim($_POST['nama']) : ''; $sekolah = isset($_POST['sekolah']) ? trim($_POST['sekolah']) : ''; $un = isset($_POST['username']) ? trim($_POST['username']) : ''; $pw = isset($_POST['password']) ? (string)$_POST['password'] : '';
	$kDaftar = 'r:' . sha1(ip_klien());
	$cek = $db->prepare("select count(*) from users where username=?"); $cek->execute(array($un));
	if(percobaan_hitung($db, $kDaftar, 3600) >= 60){ $err = 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi dalam beberapa saat.'; }
	else if($nama === '' || $un === ''){ $err = 'Nama dan username wajib diisi.'; }
	else if(!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $un)){ $err = 'Username 3-30 karakter: huruf, angka, titik, atau garis bawah.'; }
	else if(strlen($pw) < 8){ $err = 'Password minimal 8 karakter.'; }
	else if(strtolower($pw) === strtolower($un)){ $err = 'Password tidak boleh sama dengan username.'; }
	else if($cek->fetchColumn() > 0){ $err = 'Username sudah dipakai.'; }
	else {
		$ins = $db->prepare("insert into users (nama, username, password, role, sekolah) values (?,?,?,'siswa',?)");
		$ins->execute(array($nama, $un, password_hash($pw, PASSWORD_DEFAULT), $sekolah));
		percobaan_catat($db, $kDaftar);
		flash('Akun berhasil dibuat. Silakan masuk.');
		redirect('login.php');
	}
}
$judul = 'Daftar'; $nav = '';
include 'partials/header.php';
?>
<div class="card narrow auth"><div class="auth-ico"><?php echo ico('user') ?></div>
	<h2 style="font-size:22px;margin-bottom:4px">Buat akun siswa</h2>
	<p class="muted" style="margin-bottom:20px">Gratis, hanya butuh satu menit.</p>
	<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
	<form method="post" autocomplete="off">
		<?php echo csrf_field() ?>
		<div class="fg">
			<div class="fld full"><label class="l" for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?php echo h($nama) ?>" required autofocus></div>
			<div class="fld full"><label class="l" for="sekolah">Asal sekolah</label><input type="text" id="sekolah" name="sekolah" placeholder="Contoh: SMA Negeri 1 ..." value="<?php echo h($sekolah) ?>"></div>
			<div class="fld"><label class="l" for="username">Username</label><input type="text" id="username" name="username" value="<?php echo h($un) ?>" required></div>
			<div class="fld"><label class="l" for="password">Password</label><input type="password" id="password" name="password" required><small>Minimal 8 karakter.</small></div>
		</div>
		<div class="fa"><button type="submit" class="btn btn-p btn-lg" style="flex:1">Daftar</button></div>
	</form>
	<p class="muted" style="margin-top:16px;text-align:center">Sudah punya akun? <a href="login.php">Masuk</a></p>
</div>
<?php include 'partials/footer.php'; ?>
