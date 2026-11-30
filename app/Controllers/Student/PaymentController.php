<?php
namespace App\Controllers\Student;

use App\Core\{Auth, Controller, Session};
use App\Models\{Enrolment, Payment};
use App\Services\PaymentService;

class PaymentController extends Controller
{
    /** POST /student/enrolments/{id}/pay: create attempt, redirect to the gateway. */
    public function start(string $id): void
    {
        $student = Auth::user('student');
        $enrolment = Enrolment::findOwned((int) $id, (int) $student['id']) ?? $this->abort(404);
        try {
            $this->redirect((new PaymentService())->initiate($enrolment, $student));
        } catch (\RuntimeException $e) {
            error_log('Payment start failed: ' . $e->getMessage());
            Session::flash('error', 'We could not start the payment. Please try again shortly.');
            $this->redirect('/student/dashboard');
        }
    }

    /** GET /student/payments/callback?reference=...: browser returns here; we still verify server-side. */
    public function callback(): void
    {
        $reference = (string) ($this->request->query('reference') ?? $this->request->query('trxref') ?? '');
        $payment = $reference ? Payment::findByReference($reference) : null;
        $uid = (int) Auth::id('student');

        $course = null; $owned = false; $career = false;
        if ($payment && !empty($payment['career_launch_id'])) {
            $career = (bool) \App\Core\Database::one('SELECT id FROM career_launch_registrations WHERE id = ? AND user_id = ?', [(int) $payment['career_launch_id'], $uid]);
            $owned = $career;
        } elseif ($payment && $payment['enrolment_id']) {
            $owned = (bool) Enrolment::findOwned((int) $payment['enrolment_id'], $uid);
        } elseif ($payment && $payment['course_access_id']) {
            $course = \App\Core\Database::one('SELECT c.slug FROM course_access ca JOIN courses c ON c.id = ca.course_id WHERE ca.id = ? AND ca.user_id = ?', [(int) $payment['course_access_id'], $uid]);
            $owned = (bool) $course;
        }
        if (!$owned) {
            Session::flash('error', 'Payment reference not found.');
            $this->redirect('/student/dashboard');
        }
        $result = (new PaymentService())->verifyAndConfirm($reference);
        if ($career) {
            Session::flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Payment confirmed. Stage 2 is now unlocked. Welcome to Career Launch!' : $result['message']);
            $this->redirect('/student/dashboard');
        }
        if ($course && ($payment['payment_type'] ?? '') === 'certificate') {
            Session::flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Payment confirmed. Your certificate is ready. Press Certificate on your course.' : $result['message']);
            $this->redirect('/student/learning');
        }
        if ($course) {
            Session::flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Payment confirmed. Enjoy the course!' : $result['message']);
            $this->redirect($result['ok'] ? '/learn/' . $course['slug'] : '/courses/' . $course['slug']);
        }
        Session::flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Payment confirmed. Your seat is secured!' : $result['message']);
        $this->redirect('/student/dashboard');
    }
}
