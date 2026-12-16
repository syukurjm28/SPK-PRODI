</main>
<footer class="foot">
	<div class="foot-in">
		<div class="foot-b"><b><?php echo APP_NAME ?></b><span>Sistem pendukung keputusan pemilihan program studi dengan metode AHP + TOPSIS.</span></div>
		<nav class="foot-l" aria-label="Tautan"><a href="metode.php">Cara kerja</a><a href="<?php echo h(PDDIKTI_URL_PRODI) ?>" target="_blank" rel="noopener">PDDikti</a></nav>
	</div>
	<p class="foot-n">Hasil bersifat rekomendasi pendukung keputusan, bukan keputusan akhir. Data prodi bersifat ilustrasi dan dapat disesuaikan admin.</p>
</footer>
<script src="assets/js/app.js?v=<?php echo (int)@filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
