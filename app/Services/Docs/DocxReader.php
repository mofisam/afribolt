<?php
namespace App\Services\Docs;

/** Reads the text of a .docx as simple blocks (headings, paragraphs, list items). */
final class DocxReader
{
    public static function blocks(string $path): array
    {
        if (!class_exists(\ZipArchive::class)) { throw new \RuntimeException('The PHP "zip" extension is not enabled on this server.'); }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) { throw new \RuntimeException('This does not look like a valid Word (.docx) file.'); }
        $stat = $zip->statName('word/document.xml');
        if (!$stat || $stat['size'] > 15 * 1048576) { $zip->close(); throw new \RuntimeException('The Word file is empty or too large.'); } // also stops zip bombs
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $dom = new \DOMDocument();
        if (!@$dom->loadXML($xml, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR)) { throw new \RuntimeException('The Word file could not be read.'); }
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $blocks = [];
        foreach ($xp->query('//w:body//w:p') as $p) {
            $text = '';
            foreach ($xp->query('.//w:t | .//w:tab | .//w:br', $p) as $n) {
                $text .= $n->nodeName === 'w:t' ? $n->textContent : ($n->nodeName === 'w:tab' ? "\t" : "\n");
            }
            $text = trim($text);
            if ($text === '') { continue; }
            $style = (string) $xp->evaluate('string(w:pPr/w:pStyle/@w:val)', $p);
            $isList = $xp->query('w:pPr/w:numPr', $p)->length > 0;
            $bold = $xp->query('w:r[1]/w:rPr/w:b', $p)->length > 0;
            if (preg_match('/^Heading\s*([1-3])/i', $style, $m)) { $t = 'h' . $m[1]; }
            elseif (strcasecmp($style, 'Title') === 0) { $t = 'h1'; }
            elseif ($isList || preg_match('/^List/i', $style)) { $t = 'li'; }
            else { $t = 'p'; }
            $blocks[] = ['t' => $t, 'text' => $text, 'bold' => $bold && $t === 'p' && mb_strlen($text) < 90];
        }
        return $blocks;
    }

    /** Plain text of the document (for sending to the AI). */
    public static function text(string $path): string
    {
        return implode("\n", array_map(fn($b) => ($b['t'] === 'li' ? '- ' : '') . $b['text'], self::blocks($path)));
    }
}
