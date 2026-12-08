<?php
// Variabel opsional sebelum include: $judul (judul halaman), $nav (menu aktif)
$judul = isset($judul) ? $judul : APP_NAME;
$nav   = isset($nav) ? $nav : '';
$u = user();
$menu = array();
if($u && $u['role'] === 'admin'){
	$menu = array('admin' => array('admin.php', 'Dasbor'), 'kriteria' => array('kriteria.php', 'Kriteria'), 'pt' => array('pt.php', 'Kampus'), 'program' => array('program.php', 'Program'), 'karier' => array('karier.php', 'Karier'), 'prodi' => array('prodi.php', 'Prodi'), 'siswa' => array('siswa.php', 'Siswa'), 'metode' => array('metode.php', 'Metode'));
} else if($u){
	$menu = array('dashboard' => array('dashboard.php', 'Beranda'), 'riasec' => array('riasec.php', 'Tes Minat'), 'profil' => array('profil.php', 'Data Diri'), 'ahp' => array('ahp.php', 'Prioritas'), 'hasil' => array('hasil.php', 'Hasil'), 'karier' => array('karier_jalur.php', 'Karier') , 'bakat' => array('bakat.php', 'Cocok Bakat'),'bandingkan' => array('bandingkan.php', 'Bandingkan'), 'metode' => array('metode.php', 'Metode'));
} else {
	$menu = array('home' => array('index.php', 'Beranda'), 'metode' => array('metode.php', 'Metode'));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo h($judul) ?> | <?php echo APP_NAME ?></title>
	<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link href="assets/css/app.css" rel="stylesheet">
	<link href="assets/css/tema.css" rel="stylesheet">
</head>
<body>
<header class="top">
	<div class="bar">
		<a class="brand" href="<?php echo $u ? home_url() : 'index.php' ?>">
			<span class="logo"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9l10-5 10 5-10 5L2 9z"/><path d="M6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5"/><path d="M22 9v6"/></svg></span>
			<span><?php echo APP_NAME ?></span>
		</a>
		<button class="burger" id="burger" aria-label="Menu"><?php echo ico('menu') ?></button>
		<nav class="links" id="links">
			<?php foreach($menu as $key => $m){ ?>
				<a href="<?php echo $m[0] ?>" class="<?php echo $nav === $key ? 'on' : '' ?>"><?php echo $m[1] ?></a>
			<?php } ?>
			<?php if($u){ ?>
				<span class="sp"></span>
				<span class="me"><?php echo h($u['nama']) ?></span>
				<form method="post" action="logout.php" style="display:inline-flex;margin:0"><?php echo csrf_field() ?><button type="submit" class="btn btn-s">Keluar</button></form>
			<?php } else { ?>
				<span class="sp"></span>
				<a href="login.php" class="btn btn-s">Masuk</a>
				<a href="register.php" class="btn btn-s btn-p">Daftar</a>
			<?php } ?>
		</nav>
	</div>
</header>
<main class="wrap">
<?php
if(!empty($_SESSION['flash'])){
	$f = $_SESSION['flash']; unset($_SESSION['flash']);
	$cls = array('ok' => 'al-g', 'err' => 'al-r', 'warn' => 'al-y');
	echo '<div class="alert ' . (isset($cls[$f[0]]) ? $cls[$f[0]] : 'al-g') . '">' . h($f[1]) . '</div>';
}
?>
