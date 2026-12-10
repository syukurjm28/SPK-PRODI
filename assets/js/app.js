(function(){
	// menu mobile
	var bg = document.getElementById('burger'), ln = document.getElementById('links');
	if(bg && ln){ bg.addEventListener('click', function(){ ln.classList.toggle('open'); }); }

	// konfirmasi pada tombol berbahaya
	Array.prototype.forEach.call(document.querySelectorAll('[data-confirm]'), function(el){
		el.addEventListener('click', function(e){ if(!confirm(el.getAttribute('data-confirm'))){ e.preventDefault(); } });
	});

	// ---------- AHP langsung (pratinjau bobot & konsistensi) ----------
	var form = document.getElementById('ahpForm');
	if(!form || !window.KRI){ return; }
	var n = KRI.length;
	var sliders = Array.prototype.slice.call(form.querySelectorAll('input[type=range]'));
	var RI = {1:0,2:0,3:0.58,4:0.90,5:1.12,6:1.24,7:1.32,8:1.41,9:1.45,10:1.49};

	function nilai(s){ s = parseInt(s, 10); if(s === 0){ return 1; } return s < 0 ? Math.abs(s) + 1 : 1 / (s + 1); }
	function teks(s, a, b){
		s = parseInt(s, 10);
		if(s === 0){ return 'Sama penting'; }
		var m = Math.abs(s) + 1, nm = s < 0 ? a : b;
		var t = m <= 2 ? 'sedikit lebih penting' : m <= 4 ? 'cukup lebih penting' : m <= 6 ? 'jelas lebih penting' : m <= 8 ? 'sangat lebih penting' : 'mutlak lebih penting';
		return nm + ' ' + t + ' (' + m + 'x)';
	}
	function hitung(){
		var A = [], i, j;
		for(i = 0; i < n; i++){ A.push([]); for(j = 0; j < n; j++){ A[i].push(1); } }
		sliders.forEach(function(el){
			var a = +el.getAttribute('data-i'), b = +el.getAttribute('data-j'), v = nilai(el.value);
			A[a][b] = v; A[b][a] = 1 / v;
		});
		// bobot = vektor eigen utama (prosedur baku Saaty, metode pangkat); selaras dengan lib/ahp.php (AHP_METODE = 'eigen').
		// Bila AHP_METODE di server diubah menjadi 'rata', ubah EIGEN di bawah menjadi false agar pratinjau sama dengan hasil.
		var EIGEN = true, w = [], lam = 0, s, t, d, jum, v;
		if(EIGEN){
			for(i = 0; i < n; i++){ w.push(1 / n); }
			for(t = 0; t < 1000; t++){
				v = []; jum = 0;
				for(i = 0; i < n; i++){ s = 0; for(j = 0; j < n; j++){ s += A[i][j] * w[j]; } v.push(s); jum += s; }
				d = 0;
				for(i = 0; i < n; i++){ v[i] /= jum; d = Math.max(d, Math.abs(v[i] - w[i])); }
				w = v;
				if(d < 1e-12){ break; }
			}
		} else {
			var cs = [];
			for(j = 0; j < n; j++){ s = 0; for(i = 0; i < n; i++){ s += A[i][j]; } cs.push(s); }
			for(i = 0; i < n; i++){ s = 0; for(j = 0; j < n; j++){ s += A[i][j] / cs[j]; } w.push(s / n); }
		}
		for(i = 0; i < n; i++){ s = 0; for(j = 0; j < n; j++){ s += A[i][j] * w[j]; } lam += s / w[i]; }
		lam /= n;
		var ci = n > 1 ? (lam - n) / (n - 1) : 0, cr = RI[n] > 0 ? Math.max(0, ci / RI[n]) : 0;
		return {w: w, cr: cr};
	}
	function render(){
		sliders.forEach(function(el){
			var box = el.closest('.pair'), v = parseInt(el.value, 10);
			box.querySelector('.read').textContent = teks(v, el.getAttribute('data-a'), el.getAttribute('data-b'));
			box.classList.toggle('left', v < 0); box.classList.toggle('right', v > 0);
		});
		var r = hitung();
		r.w.forEach(function(x, i){
			var row = document.getElementById('w' + i);
			row.querySelector('.bar').style.width = (x * 100).toFixed(1) + '%';
			row.querySelector('b').textContent = (x * 100).toFixed(1) + '%';
		});
		var cr = document.getElementById('crVal'), bd = document.getElementById('crBadge');
		cr.textContent = r.cr.toFixed(3);
		bd.textContent = r.cr <= 0.1 ? 'Konsisten' : 'Kurang konsisten';
		bd.className = 'badge ' + (r.cr <= 0.1 ? 'b-top' : 'b-low');
	}
	sliders.forEach(function(el){ el.addEventListener('input', render); });
	render();
})();

// menu admin berkelompok: tutup saat klik di luar
(function(){
	document.addEventListener('click', function(e){
		Array.prototype.forEach.call(document.querySelectorAll('details.dd[open]'), function(d){ if(!d.contains(e.target)){ d.removeAttribute('open'); } });
	});
})();

// tabel admin panjang: kolom cari otomatis (disaring di peramban; dilewati bila halaman sudah punya pencarian server)
(function(){
	if(!document.body.classList.contains('admin-page') || document.querySelector('form.tbar input[name=q]')){ return; }
	Array.prototype.forEach.call(document.querySelectorAll('.tcard'), function(c){
		var t = c.querySelector('table.t'); if(!t || !t.tBodies.length){ return; }
		var rows = Array.prototype.filter.call(t.tBodies[0].rows, function(r){ return !r.querySelector('td.empty'); });
		if(rows.length < 8){ return; }
		var bar = document.createElement('div'); bar.className = 'tsearch';
		bar.innerHTML = '<input type="search" placeholder="Cari di tabel ini..." aria-label="Cari di tabel"><span class="muted"></span>';
		c.insertBefore(bar, c.firstChild);
		var inp = bar.querySelector('input'), info = bar.querySelector('span');
		function saring(){
			var q = inp.value.trim().toLowerCase(), n = 0;
			rows.forEach(function(r){ var ok = !q || r.textContent.toLowerCase().indexOf(q) > -1; r.style.display = ok ? '' : 'none'; if(ok){ n++; } });
			info.textContent = n + ' dari ' + rows.length + ' baris';
		}
		inp.addEventListener('input', saring); saring();
	});
})();
