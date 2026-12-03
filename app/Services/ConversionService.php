<?php
namespace App\Services;

use App\Services\Docs\{DocxBuilder, DocxReader, SimplePdf};

/**
 * File converters. Each uses the best engine the server has and says which one it used:
 *  - Word to PDF : LibreOffice (best) -> built-in basic text converter (.docx only)
 *  - PDF to Word : pdftotext -> AI reading of the PDF (also handles scans)
 *  - JPEG to GIF : PHP GD
 * Nothing is stored: the uploaded file is deleted as soon as the result is sent.
 */
class ConversionService
{
    public static function canExec(): bool
    {
        $off = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        return function_exists('proc_open') && !in_array('proc_open', $off, true);
    }

    private static function find(array $names): ?string
    {
        if (!self::canExec()) { return null; }
        foreach (['/usr/bin/', '/usr/local/bin/', '/bin/', '/opt/libreoffice/program/', '/usr/lib/libreoffice/program/'] as $dir) {
            foreach ($names as $n) { if (is_file($dir . $n) && is_executable($dir . $n)) { return $dir . $n; } }
        }
        return null;
    }

    /** What this server can do (shown to admins so there are no surprises). */
    public static function engines(): array
    {
        return [
            'zip' => class_exists(\ZipArchive::class),
            'gd' => function_exists('imagecreatefromjpeg') && function_exists('imagegif'),
            'libreoffice' => self::find(['soffice', 'libreoffice']),
            'pdftotext' => self::find(['pdftotext']),
            'ai' => AiService::enabled(),
        ];
    }

    /** Run a command without a shell. @return array{0:int,1:string,2:string} exit code, stdout, stderr */
    private static function run(array $cmd, int $timeout = 90): array
    {
        $p = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['HOME' => sys_get_temp_dir(), 'PATH' => '/usr/bin:/bin:/usr/local/bin']);
        if (!is_resource($p)) { return [127, '', 'Could not start the converter.']; }
        stream_set_blocking($pipes[1], false); stream_set_blocking($pipes[2], false);
        $out = ''; $err = ''; $start = time();
        while (true) {
            $out .= (string) stream_get_contents($pipes[1]); $err .= (string) stream_get_contents($pipes[2]);
            $st = proc_get_status($p);
            if (!$st['running']) { break; }
            if (time() - $start > $timeout) { proc_terminate($p, 9); $err .= ' Timed out.'; break; }
            usleep(100000);
        }
        $out .= (string) stream_get_contents($pipes[1]); $err .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        $code = proc_close($p);
        return [$code, $out, $err];
    }

    /** @return array{data:string, engine:string, ext:string, mime:string} */
    public function jpgToGif(string $path): array
    {
        if (!self::engines()['gd']) { throw new \RuntimeException('Image conversion is not available on this server (the PHP GD extension is off).'); }
        $info = @getimagesize($path);
        if (!$info || $info[2] !== IMAGETYPE_JPEG) { throw new \RuntimeException('That does not look like a JPEG image.'); }
        if ($info[0] * $info[1] > 24000000) { throw new \RuntimeException('The image is too large to convert. Please use one under about 24 megapixels.'); }
        $im = @imagecreatefromjpeg($path);
        if (!$im) { throw new \RuntimeException('The JPEG could not be read.'); }
        ob_start(); imagegif($im); $data = (string) ob_get_clean(); imagedestroy($im);
        return ['data' => $data, 'engine' => 'GD', 'ext' => 'gif', 'mime' => 'image/gif'];
    }

    public function wordToPdf(string $path, string $ext): array
    {
        $e = self::engines();
        if ($e['libreoffice']) {
            $outDir = sys_get_temp_dir() . '/afb_conv_' . bin2hex(random_bytes(6)); @mkdir($outDir, 0700, true);
            [$code] = self::run([$e['libreoffice'], '--headless', '--norestore', '--nolockcheck', '-env:UserInstallation=file://' . $outDir . '/profile', '--convert-to', 'pdf', '--outdir', $outDir, $path], 120);
            $pdf = $outDir . '/' . pathinfo($path, PATHINFO_FILENAME) . '.pdf';
            $data = is_file($pdf) ? (string) file_get_contents($pdf) : '';
            self::rrmdir($outDir);
            if ($data !== '' && str_starts_with($data, '%PDF')) { return ['data' => $data, 'engine' => 'LibreOffice (full formatting)', 'ext' => 'pdf', 'mime' => 'application/pdf']; }
        }
        if ($ext !== 'docx') { throw new \RuntimeException('Old .doc files need LibreOffice, which this server does not have. Please save the file as .docx and try again.'); }
        if (!$e['zip']) { throw new \RuntimeException('Word conversion is not available on this server.'); }
        $blocks = [];
        foreach (DocxReader::blocks($path) as $b) { $blocks[] = $b; if ($b['t'] === 'p') { $blocks[] = ['t' => 'gap']; } }
        if (!$blocks) { throw new \RuntimeException('The Word file has no text to convert.'); }
        return ['data' => SimplePdf::fromBlocks($blocks), 'engine' => 'Basic converter (text only: images, tables and fancy layouts are not kept)', 'ext' => 'pdf', 'mime' => 'application/pdf'];
    }

    public function pdfToWord(string $path): array
    {
        $e = self::engines();
        $head = (string) file_get_contents($path, false, null, 0, 5);
        if ($head !== '%PDF-') { throw new \RuntimeException('That does not look like a PDF file.'); }
        $blocks = [];
        if ($e['pdftotext']) {
            [, $text] = self::run([$e['pdftotext'], '-layout', '-enc', 'UTF-8', $path, '-'], 90);
            $blocks = self::textToBlocks($text);
            if (mb_strlen(trim($text)) >= 30 && $blocks) { return ['data' => DocxBuilder::fromBlocks($blocks), 'engine' => 'Text extraction (text only: images and exact layout are not kept)', 'ext' => 'docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']; }
        }
        if ($e['ai'] && filesize($path) <= 4 * 1048576) { // scanned or unusual PDFs: let the AI read it
            $res = AiService::json(
                'You convert documents. Transcribe the attached PDF faithfully into structured blocks. Keep the original order and wording. Do not summarise, translate, correct or add anything. Return ONLY JSON: {"blocks":[{"t":"h1|h2|h3|p|li","text":"..."}]}. Use h1/h2/h3 only for real headings, li for list items, p for everything else.',
                [['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode((string) file_get_contents($path))]], ['type' => 'text', 'text' => 'Convert this document.']],
                8000, (string) config('tools.convert_model', 'claude-haiku-5-5'), 120);
            foreach ((array) ($res['blocks'] ?? []) as $b) {
                $t = in_array($b['t'] ?? '', ['h1', 'h2', 'h3', 'p', 'li'], true) ? $b['t'] : 'p';
                if (trim((string) ($b['text'] ?? '')) !== '') { $blocks[] = ['t' => $t, 'text' => trim((string) $b['text'])]; }
            }
            if ($blocks) { return ['data' => DocxBuilder::fromBlocks($blocks), 'engine' => 'AI reading (text only: images and exact layout are not kept)', 'ext' => 'docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']; }
        }
        throw new \RuntimeException('We could not read any text in this PDF. It may be a scan, and this server cannot read scans yet.');
    }

    /** Turn extracted plain text into paragraphs; short ALL-CAPS lines become headings. */
    private static function textToBlocks(string $text): array
    {
        $blocks = [];
        foreach (preg_split('/\n\s*\n/', str_replace("\f", "\n\n", $text)) as $para) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $para)), fn($l) => $l !== ''));
            if (!$lines) { continue; }
            if (count($lines) === 1 && mb_strlen($lines[0]) <= 60 && $lines[0] === mb_strtoupper($lines[0]) && preg_match('/\p{L}/u', $lines[0])) { $blocks[] = ['t' => 'h2', 'text' => $lines[0]]; continue; }
            $isList = count(array_filter($lines, fn($l) => preg_match('/^([-\x{2022}*]|\d+[.)])\s+/u', $l))) === count($lines);
            if ($isList) { foreach ($lines as $l) { $blocks[] = ['t' => 'li', 'text' => preg_replace('/^([-\x{2022}*]|\d+[.)])\s+/u', '', $l)]; } continue; }
            $blocks[] = ['t' => 'p', 'text' => preg_replace('/\s+/', ' ', implode(' ', $lines))];
        }
        return $blocks;
    }

    private static function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) { return; }
        foreach (scandir($dir) ?: [] as $f) { if ($f === '.' || $f === '..') { continue; } $p = $dir . '/' . $f; is_dir($p) ? self::rrmdir($p) : @unlink($p); }
        @rmdir($dir);
    }
}
