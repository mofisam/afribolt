<?php
namespace App\Controllers\Student;

use App\Core\{Auth, Controller, Session};
use App\Services\{ConversionService, ServiceSettings, ToolAccessService};

/** The student's Tools area: overview of the paid services and the file converters. */
class ToolsController extends Controller
{
    private const KINDS = [
        'word-to-pdf' => ['label' => 'Word to PDF', 'exts' => ['docx', 'doc'], 'mimes' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/msword', 'application/CDFV2', 'application/x-ole-storage', 'application/octet-stream']],
        'pdf-to-word' => ['label' => 'PDF to Word', 'exts' => ['pdf'], 'mimes' => ['application/pdf']],
        'jpg-to-gif'  => ['label' => 'JPEG to GIF', 'exts' => ['jpg', 'jpeg'], 'mimes' => ['image/jpeg']],
    ];

    public function hub(): void
    {
        $uid = (int) Auth::id('student');
        $conv = ServiceSettings::get('converters');
        $this->view('student/tools/hub', [
            'title' => 'Tools', 'cv' => ServiceSettings::cvOffer(), 'ref' => ServiceSettings::referenceOffer(),
            'convOn' => $conv['enabled'] === '1', 'convUnlocked' => ToolAccessService::convertersUnlocked($uid), 'hasCourse' => ToolAccessService::hasCourse($uid),
        ], 'student');
    }

    public function convertPage(): void
    {
        $uid = (int) Auth::id('student');
        $conv = ServiceSettings::get('converters');
        $limit = max(1, (int) $conv['daily_limit']);
        $this->view('student/tools/convert', [
            'title' => 'File converters', 'on' => $conv['enabled'] === '1', 'unlocked' => ToolAccessService::convertersUnlocked($uid),
            'left' => max(0, $limit - ToolAccessService::usageToday($uid, 'convert')), 'limit' => $limit, 'kinds' => self::KINDS,
            'engines' => ConversionService::engines(), 'cv' => ServiceSettings::cvOffer(),
        ], 'student');
    }

    public function convert(string $kind): void
    {
        $k = self::KINDS[$kind] ?? $this->abort(404);
        $uid = (int) Auth::id('student');
        $back = '/student/tools/convert';
        $conv = ServiceSettings::get('converters');
        if ($conv['enabled'] !== '1') { Session::flash('error', 'The converters are switched off right now.'); $this->redirect($back); }
        if (!ToolAccessService::convertersUnlocked($uid)) { Session::flash('error', 'The converters are locked until you register for a course or pay for a service.'); $this->redirect($back); }
        if (ToolAccessService::usageToday($uid, 'convert') >= max(1, (int) $conv['daily_limit'])) { Session::flash('error', 'You have used all your conversions for today. Please come back tomorrow.'); $this->redirect($back); }

        $file = $this->request->file('file');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { Session::flash('error', 'Choose a file first.'); $this->redirect($back); }
        if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) { Session::flash('error', 'The file could not be uploaded. It may be too large.'); $this->redirect($back); }
        if ((int) $file['size'] > (int) config('tools.max_upload_bytes', 5 * 1048576)) { Session::flash('error', 'The file is too large (max 5 MB).'); $this->redirect($back); }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($ext, $k['exts'], true) || !in_array($mime, $k['mimes'], true)) {
            Session::flash('error', $k['label'] . ' needs a ' . strtoupper(implode(' or ', $k['exts'])) . ' file.'); $this->redirect($back);
        }

        $tmp = sys_get_temp_dir() . '/afb_up_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $tmp)) { Session::flash('error', 'The file could not be processed. Please try again.'); $this->redirect($back); }
        try {
            @set_time_limit(180);
            $svc = new ConversionService();
            $r = match ($kind) { 'word-to-pdf' => $svc->wordToPdf($tmp, $ext), 'pdf-to-word' => $svc->pdfToWord($tmp), default => $svc->jpgToGif($tmp) };
        } catch (\Throwable $e) {
            @unlink($tmp);
            Session::flash('error', 'Conversion failed: ' . $e->getMessage()); $this->redirect($back);
        }
        @unlink($tmp);

        ToolAccessService::logUsage($uid, 'convert');
        $base = preg_replace('/[^A-Za-z0-9._ -]/', '_', pathinfo((string) $file['name'], PATHINFO_FILENAME)) ?: 'converted';
        header('Content-Type: ' . $r['mime']);
        header('Content-Length: ' . strlen($r['data']));
        header('Content-Disposition: attachment; filename="' . $base . '.' . $r['ext'] . '"');
        header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store'); header('X-Converter: ' . preg_replace('/[^A-Za-z0-9 ()\-]/', '', $r['engine']));
        echo $r['data'];
        exit;
    }
}
