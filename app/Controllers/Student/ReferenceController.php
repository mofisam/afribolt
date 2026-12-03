<?php
namespace App\Controllers\Student;

use App\Core\{Auth, Controller, Database, Session};
use App\Services\Docs\SimplePdf;
use App\Services\{PaymentService, ReferenceLetterService, ServiceOrderService, ServiceSettings};

/** Reference letter requests. Free for course students, paid for everyone else; always approved by an admin before release. */
class ReferenceController extends Controller
{
    private const MAX_OPEN = 3;
    private const LABELS = ['awaiting_payment' => 'Waiting for payment', 'pending_review' => 'With our team for approval', 'approved' => 'Approved', 'rejected' => 'Not approved'];

    private function own(string $id): array
    {
        return Database::one('SELECT r.*, o.status AS order_status FROM reference_requests r JOIN service_orders o ON o.id = r.order_id WHERE r.id = ? AND r.user_id = ?', [(int) $id, (int) Auth::id('student')]) ?? $this->abort(404);
    }

    public function index(): void
    {
        $uid = (int) Auth::id('student');
        $this->view('student/tools/reference', [
            'title' => 'Reference letter', 'offer' => ServiceSettings::referenceOffer(), 'free' => ReferenceLetterService::isFreeFor($uid),
            'mine' => Database::all('SELECT * FROM reference_requests WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$uid]), 'labels' => self::LABELS,
            'payReady' => (string) config('payment.paystack.secret_key', '') !== '',
        ], 'student');
    }

    public function create(): void
    {
        $student = Auth::user('student'); $uid = (int) $student['id']; $back = '/student/tools/reference';
        $offer = ServiceSettings::referenceOffer();
        if (!$offer['open']) { Session::flash('error', $offer['reason']); $this->redirect($back); }
        $d = $this->validate(['purpose' => 'required|max:200', 'addressee' => 'max:150', 'student_notes' => 'max:1000'], $back);
        if ((int) Database::value("SELECT COUNT(*) FROM reference_requests WHERE user_id = ? AND status IN ('awaiting_payment','pending_review')", [$uid]) >= self::MAX_OPEN) {
            Session::flash('error', 'You already have ' . self::MAX_OPEN . ' requests waiting. Please wait for those first.'); $this->redirect($back);
        }
        $free = ReferenceLetterService::isFreeFor($uid);
        if (!$free && ((float) $offer['price'] <= 0 || (string) config('payment.paystack.secret_key', '') === '')) {
            Session::flash('error', 'Paid reference letters are not available right now. Please contact us.'); $this->redirect($back);
        }
        $orderId = (new ServiceOrderService())->create($uid, 'reference_letter', $free ? 0.0 : (float) $offer['price'], $free);
        Database::execute('INSERT INTO reference_requests (order_id, user_id, purpose, addressee, student_notes, body, status) VALUES (?,?,?,?,?,?,?)',
            [$orderId, $uid, $d['purpose'], $d['addressee'] ?: null, $d['student_notes'] ?: null, ReferenceLetterService::draft($uid, $d['purpose'], $d['addressee'] ?: null), $free ? 'pending_review' : 'awaiting_payment']);

        if ($free) {
            Session::flash('success', 'Request sent. It is free for you as a course student. Our team will check and approve it, and we will email you when it is ready.');
            $this->redirect($back);
        }
        try { $this->redirect((new PaymentService())->initiateService(['id' => $orderId], $student, (float) $offer['price'])); }
        catch (\RuntimeException $e) {
            error_log('Reference payment start failed: ' . $e->getMessage());
            Database::execute('DELETE FROM service_orders WHERE id = ?', [$orderId]);
            Session::flash('error', 'We could not start the payment. Please try again shortly.'); $this->redirect($back);
        }
    }

    /** The released letter (printable page). Only after an admin approved it. */
    public function show(string $id): void
    {
        $r = $this->own($id);
        if ($r['status'] !== 'approved' || $r['order_status'] === 'cancelled') { Session::flash('error', 'This letter has not been released.'); $this->redirect('/student/tools/reference'); }
        $this->view('student/tools/reference-letter', ['title' => 'Reference letter', 'r' => $r, 'student' => Auth::user('student'), 'blocks' => ReferenceLetterService::blocks($r, Auth::user('student'))], 'student');
    }

    public function pdf(string $id): void
    {
        $r = $this->own($id);
        if ($r['status'] !== 'approved' || $r['order_status'] === 'cancelled') { $this->abort(404); }
        $data = SimplePdf::fromBlocks(ReferenceLetterService::blocks($r, Auth::user('student')));
        header('Content-Type: application/pdf'); header('Content-Length: ' . strlen($data));
        header('Content-Disposition: attachment; filename="' . $r['reference_code'] . '.pdf"'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
        echo $data;
        exit;
    }
}
