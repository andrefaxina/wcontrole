<?php
include_once('fpdf.php');
include_once('phplot.php');
require_once('tablefpdf.php');
require_once('code128.php');

// Stream handler to read from global variables
class VariableStream
{
	private $varname;
	private $position;

	function stream_open($path, $mode, $options, &$opened_path)
	{
		$url = parse_url($path);
		$this->varname = $url['host'];
		if (!isset($GLOBALS[$this->varname])) {
			trigger_error('Global variable ' . $this->varname . ' does not exist', E_USER_WARNING);
			return false;
		}
		$this->position = 0;
		return true;
	}

	function stream_read($count)
	{
		$ret = substr($GLOBALS[$this->varname], $this->position, $count);
		$this->position += strlen($ret);
		return $ret;
	}

	function stream_eof()
	{
		return $this->position >= strlen($GLOBALS[$this->varname]);
	}

	function stream_tell()
	{
		return $this->position;
	}

	function stream_seek($offset, $whence)
	{
		if ($whence == SEEK_SET) {
			$this->position = $offset;
			return true;
		}
		return false;
	}

	function stream_stat()
	{
		return array();
	}
}

class Relatorio extends FPDF
{
	function __construct($orientation = 'P', $unit = 'mm', $format = 'A4',$register=true)
	{
		parent::__construct($orientation, $unit, $format);
		// Register var stream protocol
		if ($register) stream_wrapper_register('var', 'VariableStream');
	}

	function SubHeader1()
	{
		// To be implemented in your own inherited class
	}

	function SubHeader2()
	{
		// To be implemented in your own inherited class
	}

	function SubHeader3()
	{
		// To be implemented in your own inherited class
	}


	function AfterSubHeader1()
	{
		// To be implemented in your own inherited class
	}

	function SubTotal1()
	{
		// To be implemented in your own inherited class		
	}

	function SubTotal2()
	{
		// To be implemented in your own inherited class		
	}

	function SubTotal3()
	{
		// To be implemented in your own inherited class		
	}

	function MemImage($data, $x = null, $y = null, $w = 0, $h = 0, $link = '')
	{
		// Display the image contained in $data
		$v = 'img' . md5($data);
		$GLOBALS[$v] = $data;
		$a = getimagesize('var://' . $v);
		if (!$a)
			$this->Error('Invalid image data');
		$type = substr(strstr($a['mime'], '/'), 1);
		$this->Image('var://' . $v, $x, $y, $w, $h, $type, $link);
		unset($GLOBALS[$v]);
	}

	function GDImage($im, $x = null, $y = null, $w = 0, $h = 0, $link = '')
	{
		ob_start();
		imagepng($im);
		$data = ob_get_clean();
		$this->MemImage($data, $x, $y, $w, $h, $link);
	}

	function SetFillColorHexa($hex)
	{
		$r = hexdec(substr($hex, 1, 2));
		$g = hexdec(substr($hex, 3, 2));
		$b = hexdec(substr($hex, 5, 2));

		if (($r == 0 && $g == 0 && $b == 0) || $g === null)
			$this->FillColor = sprintf('%.3F g', $r / 255);
		else
			$this->FillColor = sprintf('%.3F %.3F %.3F rg', $r / 255, $g / 255, $b / 255);
		$this->ColorFlag = ($this->FillColor != $this->TextColor);
		if ($this->page > 0)
			$this->_out($this->FillColor);
	}

	function Lns($space = 5)
	{
		$this->Ln();
		$this->Cell(0, $space, '', 0, 2);
	}

	function GetPageWidthUtil()
	{
		return ($this->GetPageWidth() - $this->lMargin);
	}

	function Separator($lx = 0, $rx = 0)
	{
		if ($rx == 0)
			$rx = $this->GetPageWidth() - $this->lMargin;
		else
			$rx = $this->lMargin + $rx;
		$this->Line(($this->lMargin + $lx), $this->GetY(), $rx, $this->GetY());
	}

	function FitCell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '')
	{
		$txt = utf8_decode($txt);
		//Output a cell
		$k = $this->k;
		if ($this->y + $h > $this->PageBreakTrigger && !$this->InHeader && !$this->InFooter && $this->AcceptPageBreak()) {
			//Automatic page break
			$x = $this->x;
			$ws = $this->ws;
			if ($ws > 0) {
				$this->ws = 0;
				$this->_out('0 Tw');
			}
			$this->AddPage($this->CurOrientation, $this->CurPageSize);
			$this->x = $x;
			if ($ws > 0) {
				$this->ws = $ws;
				$this->_out(sprintf('%.3F Tw', $ws * $k));
			}
		}
		if ($w == 0)
			$w = $this->w - $this->rMargin - $this->x;
		$s = '';
		// begin change Cell function
		if ($fill || $border > 0) {
			if ($fill)
				$op = ($border > 0) ? 'B' : 'f';
			else
				$op = 'S';
			if ($border > 1) {
				$s = sprintf('q %.2F w %.2F %.2F %.2F %.2F re %s Q ', $border,
					$this->x * $k, ($this->h - $this->y) * $k, $w * $k, -$h * $k, $op);
			} else
				$s = sprintf('%.2F %.2F %.2F %.2F re %s ', $this->x * $k, ($this->h - $this->y) * $k, $w * $k, -$h * $k, $op);
		}
		if (is_string($border)) {
			$x = $this->x;
			$y = $this->y;
			if (is_int(strpos($border, 'L')))
				$s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->h - $y) * $k, $x * $k, ($this->h - ($y + $h)) * $k);
			else if (is_int(strpos($border, 'l')))
				$s .= sprintf('q 2 w %.2F %.2F m %.2F %.2F l S Q ', $x * $k, ($this->h - $y) * $k, $x * $k, ($this->h - ($y + $h)) * $k);

			if (is_int(strpos($border, 'T')))
				$s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->h - $y) * $k, ($x + $w) * $k, ($this->h - $y) * $k);
			else if (is_int(strpos($border, 't')))
				$s .= sprintf('q 2 w %.2F %.2F m %.2F %.2F l S Q ', $x * $k, ($this->h - $y) * $k, ($x + $w) * $k, ($this->h - $y) * $k);

			if (is_int(strpos($border, 'R')))
				$s .= sprintf('%.2F %.2F m %.2F %.2F l S ', ($x + $w) * $k, ($this->h - $y) * $k, ($x + $w) * $k, ($this->h - ($y + $h)) * $k);
			else if (is_int(strpos($border, 'r')))
				$s .= sprintf('q 2 w %.2F %.2F m %.2F %.2F l S Q ', ($x + $w) * $k, ($this->h - $y) * $k, ($x + $w) * $k, ($this->h - ($y + $h)) * $k);

			if (is_int(strpos($border, 'B')))
				$s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->h - ($y + $h)) * $k, ($x + $w) * $k, ($this->h - ($y + $h)) * $k);
			else if (is_int(strpos($border, 'b')))
				$s .= sprintf('q 2 w %.2F %.2F m %.2F %.2F l S Q ', $x * $k, ($this->h - ($y + $h)) * $k, ($x + $w) * $k, ($this->h - ($y + $h)) * $k);
		}
		if (trim($txt) != '') {
			$cr = substr_count($txt, "\n");
			if ($cr > 0) { // Multi line
				$txts = explode("\n", $txt);
				$lines = count($txts);
				for ($l = 0; $l < $lines; $l++) {
					$txt = $txts[$l];
					$w_txt = $this->GetStringWidth($txt);
					if ($align == 'R')
						$dx = $w - $w_txt - $this->cMargin;
					elseif ($align == 'C')
						$dx = ($w - $w_txt) / 2;
					else
						$dx = $this->cMargin;

					$txt = str_replace(')', '\\)', str_replace('(', '\\(', str_replace('\\', '\\\\', $txt)));
					if ($this->ColorFlag)
						$s .= 'q ' . $this->TextColor . ' ';
					$s .= sprintf('BT %.2F %.2F Td (%s) Tj ET ',
						($this->x + $dx) * $k,
						($this->h - ($this->y + .5 * $h + (.7 + $l - $lines / 2) * $this->FontSize)) * $k,
						$txt);
					if ($this->underline)
						$s .= ' ' . $this->_dounderline($this->x + $dx, $this->y + .5 * $h + .3 * $this->FontSize, $txt);
					if ($this->ColorFlag)
						$s .= ' Q ';
					if ($link)
						$this->Link($this->x + $dx, $this->y + .5 * $h - .5 * $this->FontSize, $w_txt, $this->FontSize, $link);
				}
			} else { // Single line
				$w_txt = $this->GetStringWidth($txt);
				$Tz = 100;
				if ($w_txt > $w - 2 * $this->cMargin) { // Need compression
					$Tz = ($w - 2 * $this->cMargin) / $w_txt * 100;
					$w_txt = $w - 2 * $this->cMargin;
				}
				if ($align == 'R')
					$dx = $w - $w_txt - $this->cMargin;
				elseif ($align == 'C')
					$dx = ($w - $w_txt) / 2;
				else
					$dx = $this->cMargin;
				$txt = str_replace(')', '\\)', str_replace('(', '\\(', str_replace('\\', '\\\\', $txt)));
				if ($this->ColorFlag)
					$s .= 'q ' . $this->TextColor . ' ';
				$s .= sprintf('q BT %.2F %.2F Td %.2F Tz (%s) Tj ET Q ',
					($this->x + $dx) * $k,
					($this->h - ($this->y + .5 * $h + .3 * $this->FontSize)) * $k,
					$Tz, $txt);
				if ($this->underline)
					$s .= ' ' . $this->_dounderline($this->x + $dx, $this->y + .5 * $h + .3 * $this->FontSize, $txt);
				if ($this->ColorFlag)
					$s .= ' Q ';
				if ($link)
					$this->Link($this->x + $dx, $this->y + .5 * $h - .5 * $this->FontSize, $w_txt, $this->FontSize, $link);
			}
		}
		// end change Cell function
		if ($s)
			$this->_out($s);
		$this->lasth = $h;
		if ($ln > 0) {
			//Go to next line
			$this->y += $h;
			if ($ln == 1)
				$this->x = $this->lMargin;
		} else
			$this->x += $w;
	}

	function Code128($x, $y, $code, $w, $h)
	{
		$code128 = new PDF_Code128($this);
		$code128->Code128($x, $y, $code, $w, $h);
	}

	function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '')
	{
		$txt = utf8_decode($txt);
		parent::Cell($w, $h, $txt, $border, $ln, $align, $fill, $link);
	}

	function RoundedRect($x, $y, $w, $h, $r, $corners = '1234', $style = '')
	{
		$k = $this->k;
		$hp = $this->h;
		if ($style == 'F')
			$op = 'f';
		elseif ($style == 'FD' || $style == 'DF')
			$op = 'B';
		else
			$op = 'S';
		$MyArc = 4 / 3 * (sqrt(2) - 1);
		$this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));

		$xc = $x + $w - $r;
		$yc = $y + $r;
		$this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
		if (strpos($corners, '2') === false)
			$this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $y) * $k));
		else
			$this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);

		$xc = $x + $w - $r;
		$yc = $y + $h - $r;
		$this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
		if (strpos($corners, '3') === false)
			$this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - ($y + $h)) * $k));
		else
			$this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);

		$xc = $x + $r;
		$yc = $y + $h - $r;
		$this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
		if (strpos($corners, '4') === false)
			$this->_out(sprintf('%.2F %.2F l', ($x) * $k, ($hp - ($y + $h)) * $k));
		else
			$this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);

		$xc = $x + $r;
		$yc = $y + $r;
		$this->_out(sprintf('%.2F %.2F l', ($x) * $k, ($hp - $yc) * $k));
		if (strpos($corners, '1') === false) {
			$this->_out(sprintf('%.2F %.2F l', ($x) * $k, ($hp - $y) * $k));
			$this->_out(sprintf('%.2F %.2F l', ($x + $r) * $k, ($hp - $y) * $k));
		} else
			$this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
		$this->_out($op);
	}

	function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
	{
		$h = $this->h;
		$this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $x1 * $this->k, ($h - $y1) * $this->k,
			$x2 * $this->k, ($h - $y2) * $this->k, $x3 * $this->k, ($h - $y3) * $this->k));
	}

}
?>