<?php
namespace App\Controllers\Student;

use App\Core\{Auth, Controller, Database, Session};
use App\Services\Docs\{DocxBuilder, SimplePdf};
use App\Services\{CvRevampService, NotificationService, PaymentService, PrivateUploadService, ServiceOrderService, ServiceSettings};

/**
 * AI CV revamp. PAID ONLY: nobody gets it free (not even course students). The AI step refuses to run unless the
 * order was really paid (Paystack-confirmed), is not refunded, and is still inside its validity period.
 */
class CvRevampController extends Controller
{
    private const MAX_ATTEMPTS = 3;
    private const DIR = 'cv_revamp';

    private function payReady(): bool { return (string) config('payment.paystack.secret_key', '') !== ''; }

    private function own(string $id): array
    {
        return Database::one('SELECT r.*, o.status AS order_status, o.paid_at, o.valid_until, o.is_free, o.amount
                              FROM cv_revamps r JOIN service_orders o ON o.id = r.order_id WHERE r.id = ? AND r.user_id = ?', [(int) $id, (int) Auth::id('student')]) ?? $this->abort(404);
    }

    /** Truly paid, and still usable? */
    private function usable(array $r): bool
    {
        return (int) $r['is_free'] === 0 && !empty($r['paid_at']) && $r['order_status'] === 'active'
            && (empty($r['valid_until']) || strtotime($r['valid_until'] . ' UTC') > time());
    }

    public function index(): void
    {
        $uid = (int) Auth::id('student');
        $this->view('student/tools/cv-index', [
            'title' => 'AI CV revamp', 'offer' => ServiceSettings::cvOffer(), 'payReady' => $this->payReady(),
            'mine' => Database::all('SELECT r.id, r.job_title, r.status, r.created_at, o.status AS order_status, o.valid_until FROM cv_revamps r JOIN service_orders o ON o.id = r.order_id WHERE r.user_id = ? ORDER BY r.id DESC LIMIT 20', [$uid]),
        ], 'student');
    }

    public function create(): void
    {
        $student = Auth::user('student'); $uid = (int) $student['id']; $back = '/student/tools/cv-revamp';
        $offer = ServiceSettings::cvOffer();
        if (!$offer['open']) { Session::flash('error', $offer['reason']); $this->redirect($back); }
        if (!$this->payReady()) { Session::flash('error', 'Online payment is not switched on yet. Please contact us.'); $this->redirect($back); }
        $d = $this->validate(['job_title' => 'required|max:150', 'job_description' => 'required|min:80|max:8000'], $back);
        $up = (new PrivateUploadService())->save($this->request->file('cv'), self::DIR, PrivateUploadService::CV_TYPES, 4 * 1048576);
        if (is_string($up)) { Session::flashInput($d); Session::flash('error', 'Your CV: ' . $up); $this->redirect($back); }

        $orders = new ServiceOrderService();
        $orderId = $orders->create($uid, 'cv_revamp', (float) $offer['price'], false);
        Database::execute('INSERT INTO cv_revamps (order_id, user_id, job_title, job_description, cv_original_name, cv_stored_name, cv_mime, status) VALUES (?,?,?,?,?,?,?,?)',
            [$orderId, $uid, $d['job_title'], $d['job_description'], $up['original'], $up['stored'], $up['mime'], 'awaiting_payment']);
        $revampId = Database::insertId();
        try {
            $this->redirect((new PaymentService())->initiateService(['id' => $orderId], $student, (float) $offer['price']));
        } catch (\RuntimeException $e) {
            error_log('CV revamp payment start failed: ' . $e->getMessage());
            Database::execute('DELETE FROM service_orders WHERE id = ?', [$orderId]); // cv_revamps row goes with it
            (new PrivateUploadService())->delete(self::DIR, $up['stored']);
            Session::flash('error', 'We could not start the payment. Please try again shortly.'); $this->redirect($back);
        }
    }

    /** Paid for nothing yet? Let them pay again for the same upload (at today's price). */
    public function pay(string $id): void
    {
        $r = $this->own($id); $student = Auth::user('student');
        $offer = ServiceSettings::cvOffer();
        if ($r['status'] !== 'awaiting_payment' || $r['order_status'] !== 'awaiting_payment') { $this->redirect('/student/tools/cv-revamp/' . (int) $r['id']); }
        if (!$offer['open'] || !$this->payReady()) { Session::flash('error', $offer['reason'] ?? 'Payment is not available right now.'); $this->redirect('/student/tools/cv-revamp/' . (int) $r['id']); }
        Database::execute('UPDATE service_orders SET amount = ? WHERE id = ?', [(float) $offer['price'], (int) $r['order_id']]);
        try { $this->redirect((new PaymentService())->initiateService(['id' => (int) $r['order_id']], $student, (float) $offer['price'])); }
        catch (\RuntimeException $e) { error_log('CV revamp payment restart failed: ' . $e->getMessage()); Session::flash('error', 'We could not start the payment. Please try again shortly.'); $this->redirect('/student/tools/cv-revamp/' . (int) $r['id']); }
    }

    public function show(string $id): void
    {
        $r = $this->own($id);
        $expired = in_array($r['status'], ['paid', 'failed'], true) && !$this->usable($r);
        $cv = ($r['status'] === 'ready' && $r['result_json']) ? json_decode($r['result_json'], true) : null;
        $this->view('student/tools/cv-show', ['title' => 'Your CV', 'r' => $r, 'cv' => $cv, 'expired' => $expired, 'usable' => $this->usable($r), 'max' => self::MAX_ATTEMPTS, 'offer' => ServiceSettings::cvOffer()], 'student');
    }

    /** Runs the AI. Only for a genuinely paid, unrefunded, unexpired order that has attempts left. */
    public function process(string $id): void
    {
        $r = $this->own($id); $to = '/student/tools/cv-revamp/' . (int) $r['id'];
        if (!$this->usable($r) || !in_array($r['status'], ['paid', 'failed'], true) || (int) $r['attempts'] >= self::MAX_ATTEMPTS || empty($r['cv_stored_name'])) { $this->redirect($to); }
        // claim the job so a double-click cannot run it twice
        $claimed = Database::execute("UPDATE cv_revamps SET status = 'processing', attempts = attempts + 1, error_message = NULL WHERE id = ? AND status IN ('paid','failed')", [(int) $r['id']]);
        if ($claimed < 1) { $this->redirect($to); }
        @set_time_limit(200); @ignore_user_abort(true);
        try {
            $cv = (new CvRevampService())->generate($r);
        } catch (\Throwable $e) {
            error_log('CV revamp failed (#' . $r['id'] . '): ' . $e->getMessage());
            Database::execute("UPDATE cv_revamps SET status = 'failed', error_message = ? WHERE id = ?", ['We could not finish your CV this time.', (int) $r['id']]);
            Session::flash('error', 'We could not finish your CV this time. You have not lost your payment: please try again.');
            $this->redirect($to);
        }
        Database::execute("UPDATE cv_revamps SET status = 'ready', result_json = ?, completed_at = UTC_TIMESTAMP(), cv_stored_name = NULL WHERE id = ?", [json_encode($cv, JSON_UNESCAPED_UNICODE), (int) $r['id']]);
        Database::execute("UPDATE service_orders SET status = 'completed' WHERE id = ?", [(int) $r['order_id']]);
        (new PrivateUploadService())->delete(self::DIR, (string) $r['cv_stored_name']); // we no longer need the original upload
        (new NotificationService())->toStudent((int) $r['user_id'], 'service_ready', 'Your revamped CV is ready', 'Your CV for "' . $r['job_title'] . '" is ready to view and download.', 'cv_revamp', (int) $r['id'], $to);
        $this->redirect($to);
    }

    public function download(string $id, string $fmt): void
    {
        $r = $this->own($id);
        // a refunded order loses its downloads
        if ($r['status'] !== 'ready' || !$r['result_json'] || $r['order_status'] === 'cancelled' || (int) $r['is_free'] === 1) { $this->abort(404); }
        $cv = json_decode($r['result_json'], true); $blocks = CvRevampService::blocks($cv);
        $name = 'CV - ' . (preg_replace('/[^A-Za-z0-9 _-]/', '', $cv['name']) ?: 'revamped');
        if ($fmt === 'docx') { $data = DocxBuilder::fromBlocks($blocks); $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'; }
        elseif ($fmt === 'pdf') { $data = SimplePdf::fromBlocks($blocks); $mime = 'application/pdf'; }
        else { $this->abort(404); }
        header('Content-Type: ' . $mime); header('Content-Length: ' . strlen($data));
        header('Content-Disposition: attachment; filename="' . $name . '.' . $fmt . '"'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
        echo $data;
        exit;
    }
}
