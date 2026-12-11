<?php
// ============================================================
//  Arah Kampus - SPK Pemilihan Prodi (AHP + TOPSIS)
//  Sesuaikan koneksi database di bawah bila perlu.
// ============================================================
$DB_HOST = 'localhost';
$DB_NAME = 'spk_prodi';
$DB_USER = 'root';
$DB_PASS = '';

// Pengaturan lokal yang tidak ikut Git (kata sandi database, kunci AI): salin config.local.php.contoh menjadi config.local.php
if(file_exists(__DIR__ . '/config.local.php')){ require __DIR__ . '/config.local.php'; }

define('APP_NAME', 'Arah Kampus');

// Pesan galat rinci hanya di komputer lokal (localhost) atau baris perintah; di server publik disembunyikan dan dicatat ke log.
if(!defined('APP_DEBUG')){
	define('APP_DEBUG', PHP_SAPI === 'cli' || (isset($_SERVER['REMOTE_ADDR']) && in_array($_SERVER['REMOTE_ADDR'], array('127.0.0.1', '::1'), true)));
}
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set('Asia/Jakarta');

// Sesi: cookie tidak bisa dibaca JavaScript dan tidak ikut terkirim dari situs lain
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
if(PHP_VERSION_ID >= 70300){
	session_set_cookie_params(array('lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax'));
} else {
	ini_set('session.cookie_secure', $https ? '1' : '0');
}
// Header keamanan dasar
if(PHP_SAPI !== 'cli' && !headers_sent()){
	header('X-Content-Type-Options: nosniff');
	header('X-Frame-Options: SAMEORIGIN');
	header('Referrer-Policy: strict-origin-when-cross-origin');
	header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
	header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
	if($https){ header('Strict-Transport-Security: max-age=15552000'); }
}
session_start();
// halaman setelah masuk tidak disimpan di cache peramban (mencegah tampil lagi lewat tombol Back setelah keluar)
if(PHP_SAPI !== 'cli' && isset($_SESSION['user']) && !headers_sent()){ header('Cache-Control: private, no-store'); }

try {
	$db = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, array(
		PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
	));
	$db->exec("SET time_zone = '+07:00'");   // selaras dengan zona waktu PHP (tanggal kedaluwarsa akreditasi, waktu analisis)
} catch (PDOException $e) {
	die('<h3>Koneksi database gagal</h3><p>Pastikan MySQL di XAMPP menyala dan file <code>database/spk_prodi.sql</code> sudah di-import. '
		. (APP_DEBUG ? ' Detail: ' . htmlspecialchars($e->getMessage()) : '') . '</p>');
}

require_once __DIR__ . '/lib/ahp.php';
require_once __DIR__ . '/lib/topsis.php';
require_once __DIR__ . '/lib/analisis.php';
require_once __DIR__ . '/lib/keamanan.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($u){ header('Location: ' . $u); exit; }
function flash($msg, $type = 'ok'){ $_SESSION['flash'] = array($type, $msg); }
function user(){ return isset($_SESSION['user']) ? $_SESSION['user'] : null; }
function is_admin(){ $u = user(); return $u && $u['role'] === 'admin'; }
function home_url(){ return is_admin() ? 'admin.php' : 'dashboard.php'; }

function require_login(){ if(!user()){ redirect('login.php'); } sesi_segarkan(); }
function require_role($role){
	require_login();
	if(user()['role'] !== $role){ redirect(home_url()); }
}

function csrf_token(){
	if(empty($_SESSION['csrf'])){ $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
	return $_SESSION['csrf'];
}
function csrf_field(){ return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(){
	$ok = isset($_POST['csrf']) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
	if(!$ok){ http_response_code(400); die('Token keamanan tidak valid. Silakan muat ulang halaman.'); }
}
function is_post(){ return $_SERVER['REQUEST_METHOD'] === 'POST'; }

// Ikon SVG sederhana (stroke)
function ico($name){
	static $p = array(
		'check' => '<path d="M5 12l5 5L20 7"/>',
		'plus'  => '<path d="M12 5v14M5 12h14"/>',
		'edit'  => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>',
		'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		'back'  => '<path d="M15 6l-6 6 6 6"/>',
		'next'  => '<path d="M9 6l6 6-6 6"/>',
		'play'  => '<path d="M7 4l13 8-13 8V4z"/>',
		'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
		'book'  => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5z"/><path d="M8 7h7"/>',
		'scale' => '<path d="M12 3v18M6 21h12M5 8h14M5 8l-3 7a3 3 0 0 0 6 0L5 8zM19 8l-3 7a3 3 0 0 0 6 0l-3-7z"/>',
		'trophy'=> '<path d="M8 4h8v5a4 4 0 0 1-8 0V4zM8 6H4v2a3 3 0 0 0 4 3M16 6h4v2a3 3 0 0 1-4 3M12 13v4M8 21h8M10 17h4"/>',
		'menu'  => '<path d="M4 6h16M4 12h16M4 18h16"/>',
	);
	return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . (isset($p[$name]) ? $p[$name] : '') . '</svg>';
}

// ---- Tautan ke PDDikti (https://pddikti.kemdiktisaintek.go.id) ----
// PDDikti tidak menyediakan API publik resmi, sehingga aplikasi ini menautkan prodi ke halaman pencarian PDDikti
// untuk diverifikasi manual. Bila pola tautan situs berubah, cukup ubah dua konstanta berikut ({q} = kata kunci).
define('PDDIKTI_URL_CARI', 'https://pddikti.kemdiktisaintek.go.id/search/{q}');
define('PDDIKTI_URL_PRODI', 'https://pddikti.kemdiktisaintek.go.id/program-studi');
function pddikti_kunci($prodi, $pt){ return trim($prodi . ' ' . $pt); }
function pddikti_link($prodi, $pt){ return str_replace('{q}', rawurlencode(pddikti_kunci($prodi, $pt)), PDDIKTI_URL_CARI); }
function pddikti_tag($prodi, $pt, $label = 'PDDikti'){
	return '<a class="pddikti" href="' . h(pddikti_link($prodi, $pt)) . '" target="_blank" rel="noopener" title="Cek prodi ini di PDDikti: ' . h(pddikti_kunci($prodi, $pt)) . '">' . $label . ' &#8599;</a>';
}



