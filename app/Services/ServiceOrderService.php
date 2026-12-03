<?php
namespace App\Services;

use App\Core\Database;

/** Orders for the paid services (AI CV revamp, reference letters) and what happens when they are paid. */
class ServiceOrderService
{
    public function create(int $userId, string $service, float $amount, bool $free = false): int
    {
        Database::execute("INSERT INTO service_orders (user_id, service, status, amount, currency, is_free, paid_at) VALUES (?,?,?,?,?,?,?)",
            [$userId, $service, $free ? 'active' : 'awaiting_payment', $amount, 'NGN', $free ? 1 : 0, $free ? utc_now() : null]);
        return Database::insertId();
    }

    /** Called inside the payment transaction once Paystack has confirmed the money. */
    public function onPaid(int $orderId, array $payment): void
    {
        $o = Database::one('SELECT * FROM service_orders WHERE id = ? FOR UPDATE', [$orderId]);
        if (!$o || $o['paid_at']) { return; }
        $valid = null;
        if ($o['service'] === 'cv_revamp') { $valid = gmdate('Y-m-d H:i:s', time() + max(1, (int) ServiceSettings::get('cv_revamp')['valid_days']) * 86400); }
        Database::execute("UPDATE service_orders SET status = 'active', paid_at = UTC_TIMESTAMP(), valid_until = ? WHERE id = ?", [$valid, $orderId]);
        $notes = new NotificationService();
        if ($o['service'] === 'cv_revamp') {
            $cv = Database::one('SELECT id FROM cv_revamps WHERE order_id = ?', [$orderId]);
            Database::execute("UPDATE cv_revamps SET status = 'paid' WHERE order_id = ? AND status = 'awaiting_payment'", [$orderId]);
            $notes->toStudent((int) $o['user_id'], 'service_paid', 'Payment received: CV revamp', 'Thank you. Your CV is being prepared. Open it to see the result.', 'cv_revamp', (int) ($cv['id'] ?? 0), '/student/tools/cv-revamp/' . (int) ($cv['id'] ?? 0), false);
        } else {
            Database::execute("UPDATE reference_requests SET status = 'pending_review' WHERE order_id = ? AND status = 'awaiting_payment'", [$orderId]);
            $notes->toStudent((int) $o['user_id'], 'service_paid', 'Payment received: reference letter', 'Thank you. Your request is with our team for approval. We will email you when your letter is released.', 'reference', null, '/student/tools/reference', false);
        }
    }
}
