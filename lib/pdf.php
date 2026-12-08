<?php
// MiniPDF: penulis PDF sederhana tanpa pustaka luar (font Helvetica standar, A4).
// Koordinat dihitung dari kiri-atas halaman, satuan point (1/72 inci).
class MiniPDF {
	public $W = 595.28;
	public $H = 841.89;
	private $pages = array();
	private $cur = -1;
	private $bold = false;
	private $size = 10;
	private static $WH = array(278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,761,556,0,222,556,333,1000,556,556,333,1000,667,333,1000,0,611,0,0,222,222,333,333,350,556,1000,333,1000,500,333,944,0,500,667,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500);
	private static $WB = array(278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,761,556,0,278,556,500,1000,556,556,333,1000,667,333,1000,0,611,0,0,278,278,500,500,350,556,1000,333,1000,556,333,944,0,500,667,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556);

	public function addPage(){ $this->pages[] = ''; $this->cur = count($this->pages) - 1; }
	public function pageCount(){ return count($this->pages); }
	public function gotoPage($i){ $this->cur = $i; }
	private function add($s){ $this->pages[$this->cur] .= $s . "\n"; }
	private function n($v){ return sprintf('%.2F', $v); }
	private function rgb($c){ return $this->n($c[0] / 255) . ' ' . $this->n($c[1] / 255) . ' ' . $this->n($c[2] / 255); }

	public function font($bold, $size){ $this->bold = $bold; $this->size = $size; }
	public function fill($c){ $this->add($this->rgb($c) . ' rg'); }
	public function stroke($c){ $this->add($this->rgb($c) . ' RG'); }

	// $y = sisi atas persegi; $style: 'F' isi, 'S' garis, 'FD' keduanya
	public function rect($x, $y, $w, $h, $style = 'F'){
		$op = ($style === 'S') ? 'S' : (($style === 'FD') ? 'B' : 'f');
		$this->add($this->n($x) . ' ' . $this->n($this->H - $y - $h) . ' ' . $this->n($w) . ' ' . $this->n($h) . ' re ' . $op);
	}
	public function line($x1, $y1, $x2, $y2, $wd = 0.5){
		$this->add($this->n($wd) . ' w ' . $this->n($x1) . ' ' . $this->n($this->H - $y1) . ' m ' . $this->n($x2) . ' ' . $this->n($this->H - $y2) . ' l S');
	}

	// UTF-8 -> Windows-1252 (karakter di luar itu diganti '?')
	public static function enc($s){
		$s = (string)$s;
		$r = false;
		if(function_exists('iconv')){ $r = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s); }
		if($r === false || $r === null){ $r = preg_replace('/[^\x20-\x7E]/', '?', $s); }
		return preg_replace('/[\x00-\x1F]/', ' ', $r);
	}
	public function width($s){
		$e = self::enc($s);
		$t = $this->bold ? self::$WB : self::$WH;
		$w = 0;
		for($i = 0, $n = strlen($e); $i < $n; $i++){
			$c = ord($e[$i]);
			if($c >= 32){ $w += $t[$c - 32]; }
		}
		return $w * $this->size / 1000;
	}
	// $y = garis dasar teks (dari atas)
	public function text($x, $y, $s, $align = 'L'){
		$w = $this->width($s);
		if($align === 'R'){ $x -= $w; } else if($align === 'C'){ $x -= $w / 2; }
		$e = str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), self::enc($s));
		$this->add('BT /' . ($this->bold ? 'F2' : 'F1') . ' ' . $this->n($this->size) . ' Tf ' . $this->n($x) . ' ' . $this->n($this->H - $y) . ' Td (' . $e . ') Tj ET');
	}
	// potong dengan "..." agar muat dalam $maxW
	public function fit($s, $maxW){
		if($this->width($s) <= $maxW){ return $s; }
		$chars = preg_split('//u', (string)$s, -1, PREG_SPLIT_NO_EMPTY);
		if(!$chars){ return ''; }
		$out = '';
		foreach($chars as $c){
			if($this->width($out . $c . '...') > $maxW){ break; }
			$out .= $c;
		}
		return $out . '...';
	}
	// bungkus teks per kata menjadi maksimal $maxLines baris
	public function wrap($s, $maxW, $maxLines = 99){
		$words = preg_split('/\s+/', trim((string)$s), -1, PREG_SPLIT_NO_EMPTY);
		$lines = array(); $cur = '';
		foreach($words as $w){
			$try = $cur === '' ? $w : $cur . ' ' . $w;
			if($this->width($try) <= $maxW || $cur === ''){ $cur = $try; }
			else { $lines[] = $cur; $cur = $w; }
		}
		if($cur !== ''){ $lines[] = $cur; }
		if(count($lines) > $maxLines){
			$lines = array_slice($lines, 0, $maxLines);
			$lines[$maxLines - 1] = $this->fit($lines[$maxLines - 1] . ' ...', $maxW);
		}
		return $lines;
	}

	// tulis nomor halaman di setiap halaman
	public function footers($label){
		$total = count($this->pages);
		for($i = 0; $i < $total; $i++){
			$this->cur = $i;
			$this->stroke(array(226, 229, 240)); $this->line(40, $this->H - 40, $this->W - 40, $this->H - 40, 0.5);
			$this->font(false, 8); $this->fill(array(104, 112, 143));
			$this->text(40, $this->H - 27, $label);
			$this->text($this->W - 40, $this->H - 27, 'Halaman ' . ($i + 1) . ' dari ' . $total, 'R');
		}
	}

	public function output($filename){
		$n = count($this->pages);
		$out = "%PDF-1.4\n";
		$off = array();
		$obj = function($num, $body) use (&$out, &$off){
			$off[$num] = strlen($out);
			$out .= $num . " 0 obj\n" . $body . "\nendobj\n";
		};
		$obj(1, '<< /Type /Catalog /Pages 2 0 R >>');
		$kids = '';
		for($i = 0; $i < $n; $i++){ $kids .= (5 + 2 * $i) . ' 0 R '; }
		$obj(2, '<< /Type /Pages /Kids [' . $kids . '] /Count ' . $n . ' >>');
		$obj(3, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
		$obj(4, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');
		for($i = 0; $i < $n; $i++){
			$po = 5 + 2 * $i; $co = $po + 1; $c = $this->pages[$i];
			$obj($po, '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $co . ' 0 R >>');
			$obj($co, '<< /Length ' . strlen($c) . " >>\nstream\n" . $c . 'endstream');
		}
		$total = 4 + 2 * $n;
		$xr = strlen($out);
		$out .= "xref\n0 " . ($total + 1) . "\n0000000000 65535 f \n";
		for($k = 1; $k <= $total; $k++){ $out .= sprintf("%010d 00000 n \n", $off[$k]); }
		$out .= "trailer\n<< /Size " . ($total + 1) . " /Root 1 0 R >>\nstartxref\n" . $xr . "\n%%EOF";

		while(ob_get_level() > 0){ ob_end_clean(); }
		header('Content-Type: application/pdf');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Content-Length: ' . strlen($out));
		header('Cache-Control: private, max-age=0, must-revalidate');
		echo $out;
		exit;
	}
}
