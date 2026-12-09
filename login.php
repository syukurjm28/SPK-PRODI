<?php
require 'config.php';
if(user()){ redirect(home_url()); }

// Pembatasan percobaan masuk: 5 kali gagal -> ditahan 5 menit (dihitung per sesi browser).
define('LOGIN_MAKS_GAGAL', 5);
define('LOGIN_JEDA', 300);

$err = '';
if(is_post()){
	csrf_check();
	$kunci = isset($_SESSION['login_kunci']) ? (int)$_SESSION['login_kunci'] : 0;
	if($kunci > time()){
		$err = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . (int)ceil(($kunci - time()) / 60) . ' menit.';
	} else {
		$un = isset($_POST['username']) ? trim($_POST['username']) : '';
		$pw = isset($_POST['password']) ? (string)$_POST['password'] : '';
		$st = $db->prepare("select * from users where username=? limit 1");
		$st->execute(array($un));
		$u = $st->fetch();
		if($u && password_verify($pw, $u['password'])){
			session_regenerate_id(true);
			unset($_SESSION['login_gagal'], $_SESSION['login_kunci']);
			$_SESSION['user'] = array('id' => (int)$u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role']);
			redirect(home_url());
		}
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
