<?php
// Bidang filter kampus (dipakai di profil.php dan hasil.php). Butuh: $opsi = filter_opsi($db), $flt = filter_siswa($db, $uid)
?>
<div class="fld">
	<label class="l">Jenis perguruan tinggi</label>
	<div class="pills">
		<label class="pill"><input type="radio" name="f_jenis" value="" <?php echo $flt['jenis'] === '' ? 'checked' : '' ?>><span>Semua</span></label>
		<?php foreach(array('PTN', 'PTS') as $j){ $n = $opsi['jenis'][$j]; ?>
		<label class="pill" title="<?php echo $n ? '' : 'Belum ada data prodi ' . $j . '. Admin dapat menambahkannya.' ?>"><input type="radio" name="f_jenis" value="<?php echo $j ?>" <?php echo $flt['jenis'] === $j ? 'checked' : '' ?> <?php echo $n ? '' : 'disabled' ?>><span><?php echo $j ?> <small class="muted">(<?php echo $n ? $n . ' prodi' : 'belum ada data' ?>)</small></span></label>
		<?php } ?>
	</div>
</div>
<div class="fld" style="margin-top:18px">
	<label class="l">Wilayah kampus</label>
	<div class="pills">
		<?php foreach($opsi['prov'] as $p => $n){ ?>
		<label class="pill"><input type="checkbox" name="f_prov[]" value="<?php echo h($p) ?>" <?php echo in_array($p, $flt['prov']) ? 'checked' : '' ?>><span><?php echo h($p) ?> <small class="muted">(<?php echo (int)$n ?>)</small></span></label>
		<?php } ?>
	</div>
	<small>Boleh pilih lebih dari satu. Tanpa pilihan berarti semua wilayah.</small>
</div>
