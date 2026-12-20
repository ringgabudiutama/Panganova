<?php
declare(strict_types=1);

/**
 * Pembuat PDF kecil tanpa pustaka luar (A4, satuan mm, titik awal kiri-atas).
 * Mendukung: teks Helvetica biasa/tebal, kotak berwarna, garis, gambar JPEG, banyak halaman.
 */
final class Pdf
{
    private const K = 72 / 25.4; // mm -> pt
    private const W = 210.0;
    private const H = 297.0;
    private array $pages = [];
    private string $buf = '';
    private array $images = [];
    private bool $bold = false;
    private float $size = 10;
    private array $fill = [0, 0, 0];
    private array $textColor = [0, 0, 0];

    private const WN = [32 => 278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584];
    private const WB = [32 => 278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584];

    public function addPage(): void
    {
        if ($this->buf !== '') $this->pages[] = $this->buf;
        $this->buf = '';
    }

    public function font(bool $bold, float $size): void { $this->bold = $bold; $this->size = $size; }
    public function color(int $r, int $g, int $b): void { $this->textColor = [$r, $g, $b]; }
    public function fillColor(int $r, int $g, int $b): void { $this->fill = [$r, $g, $b]; }

    private static function enc(string $s): string
    {
        $s = strtr($s, ['–' => '-', '—' => '-', '×' => 'x', '≤' => '<=', '·' => '-', '…' => '...', '’' => "'", '“' => '"', '”' => '"']);
        $c = @iconv('UTF-8', 'CP1252//TRANSLIT', $s);
        return $c === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $c;
    }

    public function width(string $s): float
    {
        $w = 0;
        $tbl = $this->bold ? self::WB : self::WN;
        foreach (str_split(self::enc($s)) as $ch) $w += $tbl[ord($ch)] ?? 556;
        return $w * $this->size / 1000 / self::K;
    }

    private function rgb(array $c, string $op): string
    {
        return sprintf('%.3F %.3F %.3F %s', $c[0] / 255, $c[1] / 255, $c[2] / 255, $op);
    }

    /** Tulis teks; $align: L, R (x = tepi kanan) atau C (x = tengah). */
    public function text(float $x, float $y, string $s, string $align = 'L'): void
    {
        if ($align === 'R') $x -= $this->width($s);
        if ($align === 'C') $x -= $this->width($s) / 2;
        $t = str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], self::enc($s));
        $this->buf .= sprintf("BT %s /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
            $this->rgb($this->textColor, 'rg'), $this->bold ? 'F2' : 'F1', $this->size, $x * self::K, (self::H - $y) * self::K, $t);
    }

    /** Teks yang dibungkus ke beberapa baris; mengembalikan y setelah baris terakhir. */
    public function para(float $x, float $y, float $w, string $s, float $lh = 5): float
    {
        $line = '';
        foreach (preg_split('/\s+/', trim($s)) as $word) {
            $try = $line === '' ? $word : $line . ' ' . $word;
            if ($this->width($try) > $w && $line !== '') {
                $this->text($x, $y, $line);
                $y += $lh;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') { $this->text($x, $y, $line); $y += $lh; }
        return $y;
    }

    public function rect(float $x, float $y, float $w, float $h, bool $fill = true): void
    {
        $this->buf .= sprintf("%s %.2F %.2F %.2F %.2F re %s\n", $this->rgb($this->fill, $fill ? 'rg' : 'RG'),
            $x * self::K, (self::H - $y - $h) * self::K, $w * self::K, $h * self::K, $fill ? 'f' : 'S');
    }

    public function line(float $x1, float $y1, float $x2, float $y2, float $width = 0.2): void
    {
        $this->buf .= sprintf("%.2F w %s %.2F %.2F m %.2F %.2F l S\n", $width * self::K, $this->rgb($this->fill, 'RG'),
            $x1 * self::K, (self::H - $y1) * self::K, $x2 * self::K, (self::H - $y2) * self::K);
    }

    public function jpeg(string $file, float $x, float $y, float $w): void
    {
        $info = @getimagesize($file);
        if (!$info || $info[2] !== IMAGETYPE_JPEG) return;
        $key = md5($file);
        if (!isset($this->images[$key])) {
            $this->images[$key] = ['data' => file_get_contents($file), 'w' => $info[0], 'h' => $info[1], 'n' => count($this->images) + 1,
                                   'cs' => ($info['channels'] ?? 3) === 1 ? 'DeviceGray' : 'DeviceRGB'];
        }
        $im = $this->images[$key];
        $h = $w * $im['h'] / $im['w'];
        $this->buf .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /I%d Do Q\n", $w * self::K, $h * self::K, $x * self::K, (self::H - $y - $h) * self::K, $im['n']);
    }

    public function output(): string
    {
        if ($this->buf !== '' || !$this->pages) $this->pages[] = $this->buf;
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $n = 5;
        $xo = '';
        $streams = [];
        foreach ($this->images as $im) {
            $streams[$n] = $im['data'];
            $objs[$n] = sprintf('<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /%s /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>',
                $im['w'], $im['h'], $im['cs'], strlen($im['data']));
            $xo .= sprintf('/I%d %d 0 R ', $im['n'], $n);
            $n++;
        }
        $kids = [];
        foreach ($this->pages as $content) {
            $z = gzcompress($content);
            $streams[$n] = $z;
            $objs[$n] = '<< /Length ' . strlen($z) . ' /Filter /FlateDecode >>';
            $objs[$n + 1] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << %s>> >> /Contents %d 0 R >>',
                self::W * self::K, self::H * self::K, $xo, $n);
            $kids[] = ($n + 1) . ' 0 R';
            $n += 2;
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $off = [];
        foreach ($objs as $i => $o) {
            $off[$i] = strlen($out);
            $out .= $i . " 0 obj\n" . $o . "\n";
            if (isset($streams[$i])) $out .= "stream\n" . $streams[$i] . "\nendstream\n";
            $out .= "endobj\n";
        }
        $xref = strlen($out);
        $max = max(array_keys($objs));
        $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) $out .= sprintf("%010d 00000 n \n", $off[$i] ?? 0);
        $out .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R /Info << /Producer (PANGANOVA) >> >>\nstartxref\n" . $xref . "\n%%EOF";
        return $out;
    }
}
