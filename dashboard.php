<?php
// Pengarah (bukan lagi halaman Beranda): membawa siswa ke langkah yang belum selesai.
require 'config.php';
require_once 'lib/riasec.php';
require_role('siswa');
$uid = user()['id'];
$st = status_siswa($db, $uid);
if(!$st['profil']){ redirect(($st['data_diri'] && $st['tes_berikut']) ? $st['tes_berikut'] : 'profil.php'); }
if(!$st['ahp']){ redirect('ahp.php'); }
$q = $db->prepare("select count(*) from analisis where id_user=?"); $q->execute(array($uid));
if((int)$q->fetchColumn() > 0){ redirect('hasil.php'); }

// profil dan prioritas lengkap, tetapi belum pernah dihitung
$judul = 'Mulai'; $nav = 'hasil';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Halo, <?php echo h(user()['nama']) ?></h1><p>Profil dan prioritasmu sudah lengkap. Tinggal menghitung rekomendasi.</p></div></div>
<?php $langkah_aktif = 'hasil'; $langkah_cta = true; include 'partials/langkah.php'; ?>
<?php include 'partials/footer.php'; ?>
