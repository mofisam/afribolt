<?php
namespace App\Services;

use App\Core\Database;
use App\Models\{CourseAccess, User};

/**
 * Certificate rules. A course can charge for its certificate (courses.certificate_price). The first N learners to
 * enrol get it free (courses.certificate_free_slots); everyone else on the free self-paced route pays after they
 * finish. Learners who bought the course, joined via a live cohort, or were granted access by an admin always get
 * the certificate included, and so does anyone who joined before the fee was introduced.
 */
class CertificateService
{
    /** How much this learner still has to pay for the certificate (0 = nothing, it is free or already paid). */
    public static function amountDue(array $access, array $course): float
    {
        if (!(int) ($course['has_certificate'] ?? 0)) { return 0.0; }
        $price = (float) ($course['certificate_price'] ?? 0);
        if ($price <= 0) { return 0.0; }
        if (($access['source'] ?? '') !== 'free') { return 0.0; }
        if (!empty($access['certificate_free']) || !empty($access['certificate_paid_at'])) { return 0.0; }
        $since = $course['certificate_fee_since'] ?? null;
        $joined = $access['created_at'] ?? ($access['access_created_at'] ?? null);
        if ($since && $joined && $joined < $since) { return 0.0; } // joined before the fee existed
        return $price;
    }

    /** Free places for this course: ['free' => total, 'claimed' => taken, 'left' => remaining]. */
    public static function slots(array $course): array
    {
        $free = (int) ($course['certificate_free_slots'] ?? 0);
        if ($free <= 0 || (float) ($course['certificate_price'] ?? 0) <= 0) { return ['free' => 0, 'claimed' => 0, 'left' => 0]; }
        try { $claimed = (int) Database::value('SELECT COUNT(*) FROM course_access WHERE course_id = ? AND certificate_free = 1', [(int) $course['id']]); }
        catch (\Throwable $e) { $claimed = 0; }
        return ['free' => $free, 'claimed' => $claimed, 'left' => max(0, $free - $claimed)];
    }

    /** Try to give this learner one of the free places. One statement, so two people cannot take the last place together. */
    public function claimFreeSlot(int $accessId, array $course): bool
    {
        $free = (int) ($course['certificate_free_slots'] ?? 0);
        if ($free <= 0 || (float) ($course['certificate_price'] ?? 0) <= 0) { return false; }
        $n = Database::execute(
            'UPDATE course_access SET certificate_free = 1 WHERE id = ? AND certificate_free = 0
             AND (SELECT n FROM (SELECT COUNT(*) AS n FROM course_access WHERE course_id = ? AND certificate_free = 1) t) < ?',
            [$accessId, (int) $course['id'], $free]);
        return $n > 0;
    }

    public static function newCode(): string { return 'AFB-C-' . strtoupper(bin2hex(random_bytes(5))); }

    /** Money-formatted label such as "₦20,000". */
    public static function label(float $amount, string $currency = 'NGN'): string
    {
        $sym = ['NGN' => '₦', 'USD' => '$', 'GBP' => '£', 'EUR' => '€'][strtoupper($currency)] ?? strtoupper($currency) . ' ';
        return $sym . number_format($amount, $amount == floor($amount) ? 0 : 2);
    }

    /** Email: course finished. Links to the certificate, or to the page where it can be paid for. */
    public function sendCompletionEmail(int $userId, array $course, ?string $code, float $due): void
    {
        $u = User::find($userId);
        if (!$u) { return; }
        try {
            (new MailService())->queue($userId, $u['email'], 'course-completed',
                $code ? 'Your certificate is ready: ' . $course['title'] : 'You completed ' . $course['title'] . '!',
                ['name' => $u['first_name'], 'course' => $course['title'], 'certLink' => $code ? url('/certificate/' . $code) : null,
                 'due' => $due, 'dueLabel' => $due > 0 ? self::label($due, $course['price_currency'] ?? 'NGN') : '',
                 'payLink' => url('/student/learning'), 'hasCertificate' => (bool) (int) ($course['has_certificate'] ?? 0)]);
        } catch (\Throwable $e) { error_log('Completion email not queued: ' . $e->getMessage()); }
    }

    /** Called inside the payment transaction once Paystack confirms a certificate payment. */
    public function onPaid(int $accessId, array $payment): void
    {
        $a = Database::one('SELECT * FROM course_access WHERE id = ? FOR UPDATE', [$accessId]);
        if (!$a) { return; }
        $code = $a['certificate_code'] ?: self::newCode();
        CourseAccess::update($accessId, ['certificate_paid_at' => utc_now(), 'certificate_code' => $code]);
        $course = \App\Models\Course::find((int) $a['course_id']);
        (new NotificationService())->toStudent((int) $a['user_id'], 'certificate_ready', 'Your certificate is ready',
            'Payment received. You can now open your certificate for ' . $course['title'] . '.', 'course', (int) $a['course_id'], '/student/learning', false);
        $this->sendCompletionEmail((int) $a['user_id'], $course, $code, 0.0);
    }
}
