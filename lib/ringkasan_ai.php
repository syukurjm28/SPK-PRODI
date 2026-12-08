<?php
// Ringkasan naratif hasil rekomendasi. Memakai AI bila AI_API_KEY sudah diisi di config.php;
// bila kunci kosong, panggilan gagal, atau tidak ada koneksi, otomatis memakai teks statis dari data hasil.
// Hanya hasil AI yang disimpan (tabel ringkasan_ai), agar teks statis selalu mengikuti data terbaru.
// Informasi tambahan: TIDAK memengaruhi nilai V TOPSIS maupun bobot AHP.

function rai_skor01($x, $k, $mm){
	$lo = $mm[$k['id']][0]; $hi = $mm[$k['id']][1];
	if($hi - $lo < 1e-9){ return 0.5; }
	return $k['jenis'] === 'cost' ? ($hi - $x) / ($hi - $lo) : ($x - $lo) / ($hi - $lo);
}
function rai_mm($det, $kr, $data){
	$mm = array();
	foreach($kr as $k){
		if(isset($det['minmax'][$k['id']])){ $mm[$k['id']] = $det['minmax'][$k['id']]; continue; }
		$vals = array(); foreach($data as $d){ $vals[] = $d['x'][$k['id']]; }
		$mm[$k['id']] = array(min($vals), max($vals));
	}
	return $mm;
}
// dua kriteria yang paling menyumbang nilai prodi (skor ternormalisasi x bobot)
function rai_kekuatan($d, $kr, $mm, $bobot){
	$c = array();
	foreach($kr as $k){ $c[$k['nama']] = rai_skor01($d['x'][$k['id']], $k, $mm) * $bobot[$k['id']]; }
	arsort($c);
	return array_slice(array_keys($c), 0, 2);
}

// Fakta terstruktur dari hasil analisis: dipakai untuk teks statis dan untuk prompt AI.
function rai_data($det, $n = 3){
	$kr = $det['kriteria']; $bobot = $det['bobot']; $data = $det['topsis']['data'];
	$mm = rai_mm($det, $kr, $data);

	$pri = array();
	foreach($kr as $k){ $pri[] = array('nama' => $k['nama'], 'bobot' => $bobot[$k['id']]); }
	usort($pri, function($a, $b){ return $a['bobot'] < $b['bobot'] ? 1 : -1; });

	$top = array();
	foreach(array_slice($data, 0, $n) as $d){
		$top[] = array(
			'peringkat' => (int)$d['rank'],
			'nama'      => (string)$d['nama'],
			'pt'        => (string)$d['pt'],
			'kota'      => (string)$d['kota'],
			'v'         => (float)$d['v'],
			'akr'       => !empty($d['akr']) ? (string)$d['akr'] : '',
			'resmi'     => !empty($d['resmi']),
			'kuat'      => rai_kekuatan($d, $kr, $mm, $bobot),
		);
	}
	return array('prioritas' => array_slice($pri, 0, 3), 'top' => $top);
}

// Teks statis: selalu tersedia, tanpa AI. Kalimatnya netral (tidak memakai sapaan kamu/siswa).
function rai_teks_statis($det){
	$d = rai_data($det);
	$t = $d['top'];
	if(!count($t)){ return 'Belum ada prodi yang bisa diringkas.'; }

	$p = array();
	$p[] = 'Berdasarkan prioritas yang ditetapkan, ' . $t[0]['nama'] . ' di ' . $t[0]['pt'] . ' (' . $t[0]['kota'] . ') berada di peringkat teratas dengan nilai V ' . number_format($t[0]['v'], 4)
		. '. Kekuatan utamanya ada pada ' . implode(' dan ', $t[0]['kuat']) . '.';
	if(count($t) > 1){
		$p[] = 'Peringkat berikutnya adalah ' . $t[1]['nama'] . ' di ' . $t[1]['pt'] . ' (V ' . number_format($t[1]['v'], 4) . '), dengan kekuatan pada '
			. implode(' dan ', $t[1]['kuat']) . '. Bandingkan keduanya dari sisi yang paling penting bagi prioritas tersebut.';
	}
	$adaEstimasi = false;
	foreach($t as $x){ if(!$x['resmi']){ $adaEstimasi = true; } }
	$p[] = $adaEstimasi
		? 'Sebagian nilai pada prodi teratas masih estimasi, jadi pastikan akreditasi, kurikulum, dan daya tampung di situs resmi kampus sebelum memutuskan.'
		: 'Sebelum memutuskan, cocokkan akreditasi dan informasi prodi di PDDikti.';
	return implode("\n\n", $p);
}

// Prompt untuk AI: hanya memakai fakta yang diberikan, tanpa markdown.
function rai_prompt($d){
	$fakta = array();
	$fakta[] = 'Prioritas tertinggi: ' . implode(', ', array_map(function($x){ return $x['nama'] . ' ' . round($x['bobot'] * 100) . '%'; }, $d['prioritas'])) . '.';
	foreach($d['top'] as $x){
		$fakta[] = 'Peringkat ' . $x['peringkat'] . ': ' . $x['nama'] . ' di ' . $x['pt'] . ' (' . $x['kota'] . '), nilai V ' . number_format($x['v'], 4)
			. ', akreditasi ' . ($x['akr'] !== '' ? $x['akr'] : 'belum diketahui')
			. ', data ' . ($x['resmi'] ? 'resmi' : 'sebagian estimasi')
			. ', kekuatan utama: ' . implode(' dan ', $x['kuat']) . '.';
	}
	return "Tulis ringkasan untuk siswa SMA yang sedang memilih program studi.\n"
		. "Aturan:\n"
		. "- Gunakan HANYA fakta di bawah. Jangan menambah angka, nama, atau klaim lain.\n"
		. "- Jangan menebak keinginan, tujuan, atau kondisi siswa di luar fakta (misalnya kalimat seperti \"keinginan Anda untuk ...\").\n"
		. "- Tulis 2 sampai 3 paragraf pendek dalam bahasa Indonesia yang sederhana, tanpa markdown dan tanpa daftar poin.\n"
		. "- Jelaskan mengapa prodi peringkat teratas cocok berdasarkan prioritas dan kekuatannya, lalu bandingkan singkat dengan peringkat berikutnya.\n"
		. "- Bila ada nilai estimasi atau akreditasi belum diketahui, sebut itu satu kali saja.\n"
		. "- Ajakan memverifikasi di PDDikti dan peringatan bahwa ini bukan jaminan diterima atau prospek kerja cukup ditulis satu kali, di paragraf terakhir.\n\n"
		. "Fakta:\n" . implode("\n", $fakta);
}

// Konfigurasi penyedia AI (dibaca dari config.php; semua opsional kecuali AI_API_KEY).
//   AI_PROVIDER = 'groq' (gratis, tanpa kartu), 'gemini' (gratis, tergantung akun), atau 'anthropic' (berbayar)
//   AI_MODEL    = nama model; default sesuai penyedia
//   AI_ENDPOINT = (opsional) ganti alamat API, dipakai untuk pengujian
function rai_konfig(){
	$prov = defined('AI_PROVIDER') ? strtolower(trim((string)AI_PROVIDER)) : 'gemini';
	if(!in_array($prov, array('gemini', 'anthropic', 'groq'), true)){ $prov = 'gemini'; }
	$defModel = array('gemini' => 'gemini-2.5-flash', 'anthropic' => 'claude-haiku-5-5', 'groq' => 'openai/gpt-oss-120b');
	$model = defined('AI_MODEL') && trim((string)AI_MODEL) !== '' ? trim((string)AI_MODEL) : $defModel[$prov];
	$kunci = defined('AI_API_KEY') ? trim((string)AI_API_KEY) : '';
	return array('provider' => $prov, 'model' => $model, 'kunci' => $kunci);
}

// Kirim satu prompt ke penyedia. Mengembalikan array: ok, kode HTTP, teks, pesan galat.
function rai_kirim($prompt){
	$k = rai_konfig();
	if($k['kunci'] === ''){ return array('ok' => false, 'kode' => 0, 'teks' => null, 'pesan' => 'AI_API_KEY kosong'); }
	if(!function_exists('curl_init')){ return array('ok' => false, 'kode' => 0, 'teks' => null, 'pesan' => 'ekstensi curl tidak aktif'); }

	if($k['provider'] === 'anthropic'){
		$url = defined('AI_ENDPOINT') ? AI_ENDPOINT : 'https://api.anthropic.com/v1/messages';
		$body = json_encode(array('model' => $k['model'], 'max_tokens' => 700,
			'messages' => array(array('role' => 'user', 'content' => $prompt))));
		$header = array('Content-Type: application/json', 'x-api-key: ' . $k['kunci'], 'anthropic-version: 2023-06-01');
	} elseif($k['provider'] === 'groq'){
		$url = defined('AI_ENDPOINT') ? AI_ENDPOINT : 'https://api.groq.com/openai/v1/chat/completions';
		// model penalaran: beri ruang lebih agar token tidak habis untuk berpikir sebelum teks keluar
		$body = json_encode(array('model' => $k['model'], 'max_tokens' => 2000,
			'messages' => array(array('role' => 'user', 'content' => $prompt))));
		$header = array('Content-Type: application/json', 'Authorization: Bearer ' . $k['kunci']);
	} else {
		$url = defined('AI_ENDPOINT') ? AI_ENDPOINT
			: 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($k['model']) . ':generateContent';
		$body = json_encode(array(
			'contents' => array(array('parts' => array(array('text' => $prompt)))),
			'generationConfig' => array('maxOutputTokens' => 700),
		));
		$header = array('Content-Type: application/json', 'x-goog-api-key: ' . $k['kunci']);
	}

	$ch = curl_init($url);
	curl_setopt_array($ch, array(
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => $body,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_TIMEOUT => 30,
		CURLOPT_HTTPHEADER => $header,
	));
	$res = curl_exec($ch);
	$kode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$galat = curl_error($ch);
	curl_close($ch);

	if($res === false){ return array('ok' => false, 'kode' => 0, 'teks' => null, 'pesan' => 'jaringan: ' . $galat); }
	$j = json_decode($res, true);
	if($kode !== 200){
		$pesan = is_array($j) && isset($j['error']['message']) ? $j['error']['message'] : substr((string)$res, 0, 300);
		return array('ok' => false, 'kode' => $kode, 'teks' => null, 'pesan' => $pesan);
	}

	$teks = '';
	if($k['provider'] === 'anthropic'){
		if(isset($j['content']) && is_array($j['content'])){
			foreach($j['content'] as $blok){ if(isset($blok['type']) && $blok['type'] === 'text'){ $teks .= $blok['text']; } }
		}
	} elseif($k['provider'] === 'groq'){
		if(isset($j['choices'][0]['message']['content'])){ $teks = (string)$j['choices'][0]['message']['content']; }
	} else {
		if(isset($j['candidates'][0]['content']['parts']) && is_array($j['candidates'][0]['content']['parts'])){
			foreach($j['candidates'][0]['content']['parts'] as $bagian){ if(isset($bagian['text'])){ $teks .= $bagian['text']; } }
		}
	}
	$teks = trim($teks);
	if($teks === ''){ return array('ok' => false, 'kode' => $kode, 'teks' => null, 'pesan' => 'respons kosong (mungkin diblokir filter keamanan)'); }
	return array('ok' => true, 'kode' => $kode, 'teks' => $teks, 'pesan' => '');
}

// Dipakai partials/ringkasan_ai.php. Mengembalikan teks AI, atau null bila gagal (pemanggil memakai teks statis).
function rai_panggil_ai($det){
	$r = rai_kirim(rai_prompt(rai_data($det)));
	return $r['ok'] ? $r['teks'] : null;
}
