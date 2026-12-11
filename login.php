<?php
require 'config.php';
if(user()){ redirect(home_url()); }

// Pembatasan percobaan masuk, dua lapis:
//  1) database: per IP + username dan per IP (tidak bisa diakali dengan membuang cookie);
//  2) sesi: 5 kali gagal -> ditahan 5 menit (lapisan tambahan bila tabel database tidak tersedia).
define('LOGIN_MAKS_GAGAL', 5);
define('LOGIN_JEDA', 300);
define('LOGIN_MAKS_AKUN', 8);      // gagal per IP + username dalam jendela waktu
define('LOGIN_MAKS_IP', 60);       // gagal per IP dalam jendela waktu (longgar: satu sekolah sering memakai satu IP)
define('LOGIN_JENDELA', 900);      // 15 menit
// hash palsu agar waktu respons sama baik username ada maupun tidak (mencegah penebakan username lewat waktu)
define('LOGIN_HASH_PALSU', '$2y$10$GRQ6o9pCbrLmQFd9OSPPVeYtO.Uyhdv.ygS2nad5CeAy3u1w9qrIK');

$err = '';
if(is_post()){
	csrf_check();
	$un = isset($_POST['username']) ? trim($_POST['username']) : '';
	$pw = isset($_POST['password']) ? (string)$_POST['password'] : '';
	$ip = ip_klien();
	$kAkun = 'u:' . sha1($ip . '|' . strtolower($un));
	$kIp = 'i:' . sha1($ip);
	$kunci = isset($_SESSION['login_kunci']) ? (int)$_SESSION['login_kunci'] : 0;
	if($kunci > time()){
		$err = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . (int)ceil(($kunci - time()) / 60) . ' menit.';
	} else if(percobaan_hitung($db, $kAkun, LOGIN_JENDELA) >= LOGIN_MAKS_AKUN || percobaan_hitung($db, $kIp, LOGIN_JENDELA) >= LOGIN_MAKS_IP){
		$err = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . (int)(LOGIN_JENDELA / 60) . ' menit.';
	} else {
		$st = $db->prepare("select * from users where username=? limit 1");
		$st->execute(array($un));
		$u = $st->fetch();
		$cocok = password_verify($pw, $u ? $u['password'] : LOGIN_HASH_PALSU);
		if($u && $cocok && isset($u['status']) && $u['status'] === 'nonaktif'){
			$err = 'Akun ini dinonaktifkan. Hubungi admin.';
		} else if($u && $cocok){
			if(password_needs_rehash($u['password'], PASSWORD_DEFAULT)){
				$db->prepare("update users set password=? where id=?")->execute(array(password_hash($pw, PASSWORD_DEFAULT), (int)$u['id']));
			}
			session_regenerate_id(true);
			percobaan_hapus($db, $kAkun);
			unset($_SESSION['login_gagal'], $_SESSION['login_kunci']);
			$_SESSION['user'] = array('id' => (int)$u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role']);
			redirect(home_url());
		}
		if($err === ''){
		percobaan_catat($db, $kAkun); percobaan_catat($db, $kIp);
		$_SESSION['login_gagal'] = (isset($_SESSION['login_gagal']) ? (int)$_SESSION['login_gagal'] : 0) + 1;
		if($_SESSION['login_gagal'] >= LOGIN_MAKS_GAGAL){
			$_SESSION['login_gagal'] = 0;
			$_SESSION['login_kunci'] = time() + LOGIN_JEDA;
			$err = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . (int)(LOGIN_JEDA / 60) . ' menit.';
		} else {
			$err = 'Username atau password salah.';
		}
		}
	}
}
$judul = 'Masuk'; $nav = '';
include 'partials/header.php';
?>
<div class="card narrow auth"><div class="auth-ico"><?php echo ico('user') ?></div>
	<h2 style="font-size:22px;margin-bottom:4px">Selamat datang kembali</h2>
	<p class="muted" style="margin-bottom:20px">Masuk untuk melanjutkan analisis prodi.</p>
	<?php if($err != ''){ ?><div class="alert al-r"><?php echo h($err) ?></div><?php } ?>
	<form method="post" autocomplete="off">
		<?php echo csrf_field() ?>
		<div class="fld" style="margin-bottom:16px"><label class="l" for="username">Username</label><input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? h($_POST['username']) : '' ?>" required autofocus></div>
		<div class="fld"><label class="l" for="password">Password</label><input type="password" id="password" name="password" required></div>
		<div class="fa"><button type="submit" class="btn btn-p btn-lg" style="flex:1">Masuk</button></div>
	</form>
	<p class="muted" style="margin-top:16px;text-align:center">Belum punya akun? <a href="register.php">Daftar</a></p>
</div>
<?php include 'partials/footer.php'; ?>
