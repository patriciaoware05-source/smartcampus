<?php
/**
 * libs/simple_pdf.php
 * Minimal dependency-free PDF generator for simple transcript reports.
 * Supports basic text, lines, and page breaks. Not a full PDF library.
 */
class SimplePDF {
    private $pages = [];
    private $current = '';
    private $y = 800;
    private $pageW = 595.28; // A4
    private $pageH = 841.89;
    private $margin = 40;
    private $fontSize = 11;
    private $fonts = [];
    private $objOffsets = [];

    public function addPage(): void {
        if ($this->current !== '' || empty($this->pages)) {
            if ($this->current !== '') $this->pages[] = $this->current;
        }
        $this->current = '';
        $this->y = $this->pageH - $this->margin;
        $this->setFont(11);
    }
    public function setFont(int $size): void { $this->fontSize = $size; }
    private function ensurePage(): void { if ($this->current === '' && $this->y >= $this->pageH - $this->margin) { /* first addPage called */ } }
    private function esc(string $s): string {
        $s = str_replace(['\\','(',')',"\r","\n"], ['\\\\','\\(','\\)',' ',' '], $s);
        // keep basic latin1; replace unknown chars
        $out = '';
        for ($i=0;$i<strlen($s);$i++) { $c=ord($s[$i]); $out .= ($c>=32 && $c<=126) ? $s[$i] : '?'; }
        return $out;
    }
    public function text(float $x, string $txt): void {
        if ($this->y < $this->margin + 20) { $this->pages[] = $this->current; $this->current=''; $this->y = $this->pageH - $this->margin; }
        $this->current .= sprintf("BT /F1 %d Tf %.2f %.2f Td (%s) Tj ET\n", $this->fontSize, $x, $this->y, $this->esc($txt));
    }
    public function line(float $x1, float $y1, float $x2, float $y2): void {
        $this->current .= sprintf("%.2f %.2f m %.2f %.2f l S\n", $x1, $y1, $x2, $y2);
    }
    public function ln(float $h=14): void { $this->y -= $h; if ($this->y < $this->margin + 20) { $this->pages[] = $this->current; $this->current=''; $this->y = $this->pageH - $this->margin; } }
    public function cellRow(array $cols, array $widths, float $x=40): void {
        $pos = $x;
        foreach ($cols as $i=>$c) { $this->text($pos, (string)$c); $pos += $widths[$i]; }
        $this->ln(16);
    }
    public function getY(): float { return $this->y; }

    public function output(string $filename='document.pdf'): void {
        if ($this->current !== '') $this->pages[] = $this->current;
        $nPages = count($this->pages);
        $objects = [];
        $objects[] = "<< /Type /Catalog /Pages 2 0 R >>"; // 1
        $kids = '';
        for ($i=0;$i<$nPages;$i++) $kids .= (3 + $i*2) . " 0 R ";
        $objects[] = "<< /Type /Pages /Kids [{$kids}] /Count {$nPages} >>"; // 2
        $fontObjNum = 3 + $nPages*2;
        for ($i=0;$i<$nPages;$i++) {
            $contentObjNum = 3 + $nPages*2 + 1 + $i;
            $pageObjNum = 3 + $i*2;
            $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$this->pageW} {$this->pageH}] /Resources << /Font << /F1 {$fontObjNum} 0 R >> >> /Contents {$contentObjNum} 0 R >>"; // page
            $objects[] = null; // placeholder for content stream
        }
        $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>"; // font
        for ($i=0;$i<$nPages;$i++) {
            $stream = $this->pages[$i];
            $len = strlen($stream);
            $objects[2 + $i*2 + 1] = "<< /Length {$len} >>\nstream\n{$stream}endstream";
        }
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $idx=>$obj) {
            $offsets[] = strlen($pdf);
            $pdf .= ($idx+1) . " 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects)+1) . "\n0000000000 65535 f \n";
        for ($i=1;$i<=count($objects);$i++) $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        $pdf .= "trailer\n<< /Size " . (count($objects)+1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_\-.]/','_',$filename) . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }
}
