<?php
namespace App\Services\Docs;

/**
 * A tiny PDF writer: text only, A4, Helvetica, automatic line wrapping and page breaks.
 * Used for the built-in Word-to-PDF fallback, CVs and reference letters. Latin characters only (WinAnsi).
 * Blocks: ['t' => 'h1'|'h2'|'h3'|'p'|'li'|'gap'|'rule', 'text' => string, 'lead' => bold prefix, 'meta' => small grey text, 'align' => 'left'|'center']
 */
final class SimplePdf
{
    private const PAGE_W = 595.28, PAGE_H = 841.89, MARGIN_X = 56.0, MARGIN_TOP = 60.0, MARGIN_BOTTOM = 56.0;
    /** Helvetica character widths (1/1000 em) for ASCII 32..126 */
    private const W = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,
        667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,
        556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];

    private static function encode(string $s): string
    {
        $s = strtr($s, ["\u{20A6}" => 'N', "\u{2018}" => "'", "\u{2019}" => "'", "\u{201C}" => '"', "\u{201D}" => '"', "\u{2013}" => '-', "\u{2014}" => '-', "\u{2026}" => '...', "\u{00A0}" => ' ', "\t" => '    ']);
        $out = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        if ($out === false) { $out = mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8'); }
        return preg_replace('/[\x00-\x08\x0B-\x1F]/', '', $out) ?? '';
    }

    private static function width(string $s, float $size, bool $bold): float
    {
        $w = 0.0;
        for ($i = 0, $n = strlen($s); $i < $n; $i++) { $c = ord($s[$i]); $w += ($c >= 32 && $c <= 126) ? self::W[$c - 32] : 556; }
        return $w * $size / 1000 * ($bold ? 1.07 : 1.0);
    }

    /** @return string[] */
    private static function wrap(string $text, float $size, bool $bold, float $maxW): array
    {
        $lines = [];
        foreach (preg_split('/\R/', $text) as $para) {
            $line = '';
            foreach (preg_split('/\s+/', trim($para)) as $word) {
                if ($word === '') { continue; }
                while (self::width($word, $size, $bold) > $maxW && strlen($word) > 1) { // a single very long word: cut it
                    $cut = strlen($word);
                    while ($cut > 1 && self::width(substr($word, 0, $cut), $size, $bold) > $maxW) { $cut--; }
                    if ($line !== '') { $lines[] = $line; $line = ''; }
                    $lines[] = substr($word, 0, $cut); $word = substr($word, $cut);
                }
                $try = $line === '' ? $word : $line . ' ' . $word;
                if (self::width($try, $size, $bold) <= $maxW) { $line = $try; } else { $lines[] = $line; $line = $word; }
            }
            $lines[] = $line;
        }
        return $lines;
    }

    private static function esc(string $s): string { return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s); }

    public static function fromBlocks(array $blocks): string
    {
        $pages = []; $cur = ''; $y = self::PAGE_H - self::MARGIN_TOP; $maxW = self::PAGE_W - 2 * self::MARGIN_X;
        $newPage = function () use (&$pages, &$cur, &$y) { $pages[] = $cur; $cur = ''; $y = self::PAGE_H - self::MARGIN_TOP; };
        $style = ['h1' => [20.0, true, 8.0], 'h2' => [13.0, true, 6.0], 'h3' => [11.0, true, 3.0], 'p' => [10.5, false, 4.0], 'li' => [10.5, false, 2.5]];

        foreach ($blocks as $b) {
            $t = $b['t'] ?? 'p';
            if ($t === 'gap') { $y -= 8; continue; }
            if ($t === 'rule') {
                if ($y < self::MARGIN_BOTTOM + 10) { $newPage(); }
                $cur .= sprintf("0.7 w %.2F %.2F m %.2F %.2F l S\n", self::MARGIN_X, $y, self::PAGE_W - self::MARGIN_X, $y); $y -= 10; continue;
            }
            [$size, $bold, $after] = $style[$t] ?? $style['p'];
            $before = $t === 'h2' ? 10.0 : ($t === 'h1' ? 0.0 : 0.0);
            $y -= $before;
            $indent = $t === 'li' ? 16.0 : 0.0;
            $lead = self::encode((string) ($b['lead'] ?? '')); $text = self::encode((string) ($b['text'] ?? '')); $meta = self::encode((string) ($b['meta'] ?? ''));
            $center = ($b['align'] ?? '') === 'center';
            $full = ($lead !== '' ? $lead . ' ' : '') . $text . ($meta !== '' ? '  ' . $meta : '');
            $leadWords = $lead !== '' ? strlen($lead) : 0;
            $lines = self::wrap($full, $size, $bold, $maxW - $indent);
            $first = true; $consumed = 0;
            foreach ($lines as $line) {
                if ($y - $size < self::MARGIN_BOTTOM) { $newPage(); }
                $x = self::MARGIN_X + $indent;
                if ($center) { $x = max(self::MARGIN_X, (self::PAGE_W - self::width($line, $size, $bold)) / 2); }
                $y -= $size * 1.3;
                if ($t === 'li' && $first) { $cur .= sprintf("BT /F1 %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $size, self::MARGIN_X + 4, $y, self::esc(chr(149))); }
                // bold lead-in on the first line(s)
                if ($lead !== '' && $consumed < $leadWords) {
                    $part = substr($line, 0, min(strlen($line), $leadWords - $consumed)); $rest = (string) substr($line, strlen($part));
                    $cur .= sprintf("BT /F2 %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $size, $x, $y, self::esc($part));
                    if ($rest !== '') { $cur .= sprintf("BT /F1 %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $size, $x + self::width($part, $size, true), $y, self::esc($rest)); }
                } else {
                    $cur .= sprintf("BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $y, self::esc($line));
                }
                $consumed += strlen($line) + 1; $first = false;
            }
            $y -= $after;
        }
        $pages[] = $cur;

        // assemble objects: 1 catalog, 2 pages, 3 Helvetica, 4 Helvetica-Bold, then page/content pairs
        $objs = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>', 4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
        $kids = [];
        foreach ($pages as $i => $stream) {
            $pid = 5 + 2 * $i; $cid = 6 + 2 * $i; $kids[] = $pid . ' 0 R';
            $objs[$pid] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', self::PAGE_W, self::PAGE_H, $cid);
            $objs[$cid] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);

        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $offsets = [];
        foreach ($objs as $id => $body) { $offsets[$id] = strlen($out); $out .= $id . " 0 obj\n" . $body . "\nendobj\n"; }
        $xref = strlen($out); $n = max(array_keys($objs)) + 1;
        $out .= "xref\n0 {$n}\n0000000000 65535 f \n";
        for ($i = 1; $i < $n; $i++) { $out .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0); }
        return $out . "trailer\n<< /Size {$n} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
