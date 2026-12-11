<?php
require 'config.php';
require_role('admin');

if(is_post() && isset($_POST['hapus'])){
	csrf_check();
	$del = $db->prepare("delete from users where id=? and role='siswa'");
	$del->execute(array((int)$_POST['hapus']));
	flash('Data siswa dihapus.');
	redirect('siswa.php');
}
$rows = $db->query("select u.id, u.nama, u.username, u.sekolah, u.dibuat,
	(select count(*) from analisis a where a.id_user=u.id) as jml,
	(select a.id from analisis a where a.id_user=u.id order by a.id desc limit 1) as last_id,
	(select a.top_prodi from analisis a where a.id_user=u.id order by a.id desc limit 1) as top
	from users u where u.role='siswa' order by u.id desc")->fetchAll();
$judul = 'Siswa'; $nav = 'siswa';
include 'partials/header.php';
?>
<div class="ph"><div><h1>Data Siswa</h1><p>Siswa yang terdaftar beserta rekomendasi terakhirnya.</p></div><div class="act"><a class="btn" href="pengguna.php?role=siswa"><?php echo ico('user') ?>Kelola Pengguna</a></div></div>
<div class="tcard"><div class="tw"><table class="t">
	<thead><tr><th>Siswa</th><th>Sekolah</th><th class="c">Analisis</th><th>Peringkat 1 terakhir</th><th class="r" width="170">Aksi</th></tr></thead>
	<tbody>
	<?php if(!count($rows)){ ?><tr><td colspan="5" class="empty">Belum ada siswa terdaftar.</td></tr><?php } ?>
	<?php foreach($rows as $r){ ?>
	<tr>
		<td><b><?php echo h($r['nama']) ?></b><br><span class="muted">@<?php echo h($r['username']) ?></span></td>
		<td><?php echo h($r['sekolah']) ?></td>
		<td class="c"><?php echo (int)$r['jml'] ?></td>
		<td><?php echo $r['top'] ? '<b>' . h($r['top']) . '</b>' : '<span class="muted">-</span>' ?></td>
		<td class="r"><span class="acts">
			<?php if($r['last_id']){ ?><a class="btn btn-s" href="hasil.php?id=<?php echo (int)$r['last_id'] ?>">Hasil</a><?php } ?>
			<form method="post" style="display:inline"><?php echo csrf_field() ?><button class="btn btn-s btn-r" name="hapus" value="<?php echo (int)$r['id'] ?>" data-confirm="Hapus siswa ini beserta seluruh datanya?"><?php echo ico('trash') ?></button></form>
		</span></td>
	</tr>
	<?php } ?>
	</tbody>
</table></div></div>
<?php include 'partials/footer.php'; ?>
