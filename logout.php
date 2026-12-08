<?php
require 'config.php';
// Keluar hanya lewat POST dengan token CSRF, agar tidak bisa dipicu dari tautan atau gambar di situs lain.
if(is_post() && isset($_POST['csrf']) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf'])){
	$_SESSION = array();
	if(ini_get('session.use_cookies')){
		$p = session_get_cookie_params();
		setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
	}
	session_destroy();
	redirect('login.php');
}
redirect(user() ? home_url() : 'login.php');
