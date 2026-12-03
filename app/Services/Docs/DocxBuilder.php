<?php
namespace App\Services\Docs;

/**
 * Builds a simple, clean .docx from "blocks" (no libraries needed, uses PHP's ZipArchive).
 * Block: ['t' => 'h1'|'h2'|'h3'|'p'|'li'|'gap', 'text' => string, 'lead' => optional bold text before it, 'bold' => bool, 'meta' => grey small text]
 */
final class DocxBuilder
{
    public static function available(): bool { return class_exists(\ZipArchive::class); }

    private static function x(string $s): string
    {
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s) ?? '';   // remove characters XML cannot hold
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function run(string $text, bool $bold = false, ?string $color = null, ?int $sizeHalfPts = null): string
    {
        if ($text === '') { return ''; }
        $rpr = ($bold ? '<w:b/>' : '') . ($color ? '<w:color w:val="' . $color . '"/>' : '') . ($sizeHalfPts ? '<w:sz w:val="' . $sizeHalfPts . '"/>' : '');
        return '<w:r>' . ($rpr !== '' ? '<w:rPr>' . $rpr . '</w:rPr>' : '') . '<w:t xml:space="preserve">' . self::x($text) . '</w:t></w:r>';
    }

    public static function fromBlocks(array $blocks): string
    {
        if (!self::available()) { throw new \RuntimeException('The PHP "zip" extension is not enabled on this server.'); }
        $body = '';
        foreach ($blocks as $b) {
            $t = $b['t'] ?? 'p'; $text = (string) ($b['text'] ?? ''); $lead = (string) ($b['lead'] ?? ''); $meta = (string) ($b['meta'] ?? '');
            if ($t === 'gap') { $body .= '<w:p/>'; continue; }
            if (in_array($t, ['h1', 'h2', 'h3'], true)) {
                $body .= '<w:p><w:pPr><w:pStyle w:val="Heading' . substr($t, 1) . '"/></w:pPr>' . self::run($text) . '</w:p>';
                continue;
            }
            $ppr = $t === 'li' ? '<w:pPr><w:spacing w:after="40"/><w:ind w:left="360" w:hanging="260"/></w:pPr>' : '<w:pPr><w:spacing w:after="80"/></w:pPr>';
            $runs = ($t === 'li' ? self::run("\u{2022}\t") : '') . self::run($lead, true) . self::run($lead !== '' && $text !== '' ? ' ' : '') . self::run($text, !empty($b['bold'])) . ($meta !== '' ? self::run('  ' . $meta, false, '64748B') : '');
            $body .= '<w:p>' . $ppr . $runs . '</w:p>';
        }
        $ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document ' . $ns . '><w:body>' . $body
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1000" w:right="1100" w:bottom="1000" w:left="1100" w:header="500" w:footer="500" w:gutter="0"/></w:sectPr></w:body></w:document>';
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles ' . $ns . '>'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/><w:sz w:val="22"/></w:rPr></w:rPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:pPr><w:spacing w:before="0" w:after="60"/></w:pPr><w:rPr><w:b/><w:color w:val="0A2540"/><w:sz w:val="40"/></w:rPr></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading2"><w:name w:val="heading 2"/><w:basedOn w:val="Normal"/><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="6" w:space="1" w:color="1B8CCB"/></w:pBdr><w:spacing w:before="240" w:after="100"/></w:pPr><w:rPr><w:b/><w:color w:val="0A2540"/><w:sz w:val="26"/></w:rPr></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading3"><w:name w:val="heading 3"/><w:basedOn w:val="Normal"/><w:pPr><w:spacing w:before="120" w:after="40"/></w:pPr><w:rPr><w:b/><w:sz w:val="23"/></w:rPr></w:style></w:styles>';
        $types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/></Types>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>';
        $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';

        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new \ZipArchive();
        if ($zip->open($tmp, \ZipArchive::OVERWRITE) !== true) { throw new \RuntimeException('Could not create the Word file.'); }
        $zip->addFromString('[Content_Types].xml', $types);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('word/document.xml', $document);
        $zip->addFromString('word/styles.xml', $styles);
        $zip->addFromString('word/_rels/document.xml.rels', $docRels);
        $zip->close();
        $data = (string) file_get_contents($tmp);
        @unlink($tmp);
        return $data;
    }
}
