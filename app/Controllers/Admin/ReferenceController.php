<?php
namespace App\Controllers\Admin;

use App\Core\{Auth, Database};
use App\Services\{MailService, NotificationService, ReferenceLetterService};

/** Reference letters carry AfriBolt's name, so an admin reads (and can edit) every one before it is released. */
class ReferenceController extends BaseAdminController
{
    protected array $roles = ['admin', 'content_manager'];

    private const STATUSES = ['pending_review' => 'Waiting for approval', 'awaiting_payment' => 'Awaiting payment', 'approved' => 'Approved', 'rejected' => 'Not approved'];

    private function row(string $id): array
    {
        return Database::one('SELECT r.*, u.first_name, u.last_name, u.email, o.is_free, o.amount, o.status AS order_status, o.paid_at
                              FROM reference_requests r JOIN users u ON u.id = r.user_id JOIN service_orders o ON o.id = r.order_id WHERE r.id = ?', [(int) $id]) ?? $this->abort(404);
    }

    public function index(): void
    {
        $where = ['1=1']; $p = [];
        if ($q = trim((string) $this->request->query('q', ''))) { $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR r.purpose LIKE ? OR r.reference_code LIKE ?)'; array_push($p, "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%"); }
        if (($s = (string) $this->request->query('status', '')) !== '' && isset(self::STATUSES[$s])) { $where[] = 'r.status = ?'; $p[] = $s; }
        [$rows, $pager] = $this->paged('reference_requests r JOIN users u ON u.id = r.user_id JOIN service_orders o ON o.id = r.order_id WHERE ' . implode(' AND ', $where), $p,
            'r.*, u.first_name, u.last_name, u.email, o.is_free, o.amount', "FIELD(r.status,'pending_review','awaiting_payment','approved','rejected'), r.id DESC", 25);
        $this->page('admin/crud/index', [
            'title' => 'Reference letters', 'rows' => $rows, 'pager' => $pager,
            'intro' => '<p>Nothing is released to a student until you approve it here. You can edit the wording first.</p>',
            'filters' => [['name' => 'q', 'label' => 'Name, email, purpose or reference no.'], ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => self::STATUSES]],
            'columns' => [
                ['label' => 'Student', 'html' => true, 'render' => fn($r) => '<strong>' . e($r['first_name'] . ' ' . $r['last_name']) . '</strong><br><span class="text-slate-500">' . e($r['email']) . '</span>'],
                ['label' => 'Purpose', 'render' => fn($r) => mb_strimwidth($r['purpose'], 0, 70, '...')],
                ['label' => 'Fee', 'render' => fn($r) => (int) $r['is_free'] ? 'Free (course student)' : '₦' . number_format((float) $r['amount'])],
                ['label' => 'Status', 'html' => true, 'render' => fn($r) => $this->badge(self::STATUSES[$r['status']], $r['status'] === 'approved' ? 'badge-open' : ($r['status'] === 'rejected' ? 'badge-closed' : ''))],
                ['label' => 'Decided by', 'render' => fn($r) => $r['reviewed_by_name'] ? $r['reviewed_by_name'] . ' (' . local_date($r['reviewed_at'], null, 'j M') . ')' : ''],
                ['label' => 'Requested', 'render' => fn($r) => local_date($r['created_at'], null, 'j M Y')],
            ],
            'actions' => fn($r) => [['label' => $r['status'] === 'pending_review' ? 'Review' : 'View', 'icon' => $r['status'] === 'pending_review' ? null : 'view', 'url' => url('/admin/references/' . $r['id'])]],
        ]);
    }

    public function show(string $id): void
    {
        $r = $this->row($id);
        $this->page('admin/references/show', ['title' => 'Reference letter', 'r' => $r, 'facts' => ReferenceLetterService::facts((int) $r['user_id']), 'statuses' => self::STATUSES]);
    }

    private function body(): string { return trim((string) $this->request->post('body', '')); }

    public function save(string $id): void
    {
        $r = $this->row($id); $back = '/admin/references/' . (int) $r['id'];
        if ($r['status'] === 'approved') { $this->done('An approved letter cannot be edited. Withdraw it first.', $back, 'error'); }
        $body = $this->body();
        if (mb_strlen($body) < 30 || mb_strlen($body) > 6000) { $this->done('The letter must be between 30 and 6,000 characters.', $back, 'error'); }
        Database::execute('UPDATE reference_requests SET body = ? WHERE id = ?', [$body, (int) $r['id']]);
        $this->done('Draft saved.', $back);
    }

    public function decide(string $id): void
    {
        $r = $this->row($id); $back = '/admin/references/' . (int) $r['id'];
        $admin = Auth::user('admin'); $adminName = trim($admin['first_name'] . ' ' . $admin['last_name']);
        $dec = (string) $this->request->post('decision'); $note = mb_substr(trim((string) $this->request->post('note', '')), 0, 500);
        $mail = new MailService();
        $who = ['name' => $r['first_name'], 'purpose' => $r['purpose']];

        if ($dec === 'approve') {
            if ($r['status'] !== 'pending_review') { $this->done('Only letters that are waiting for approval can be approved.', $back, 'error'); }
            $body = $this->body();
            if (mb_strlen($body) < 30 || mb_strlen($body) > 6000) { $this->done('The letter must be between 30 and 6,000 characters.', $back, 'error'); }
            if (str_contains($body, '[An AfriBolt reviewer')) { $this->done('Replace the bracketed placeholder text before approving.', $back, 'error'); }
            $code = ReferenceLetterService::newCode();
            Database::execute("UPDATE reference_requests SET status = 'approved', body = ?, reference_code = ?, reviewed_by_admin_id = ?, reviewed_by_name = ?, reviewed_at = UTC_TIMESTAMP(), review_note = NULL WHERE id = ?",
                [$body, $code, $this->adminId(), $adminName, (int) $r['id']]);
            $this->audit('reference.approved', 'reference_request', (int) $r['id'], null, ['code' => $code]);
            (new NotificationService())->toStudent((int) $r['user_id'], 'service_ready', 'Your reference letter is ready', 'Your reference letter has been approved. You can view and download it now.', 'reference', (int) $r['id'], '/student/tools/reference', false);
            try { $mail->queue((int) $r['user_id'], $r['email'], 'reference-released', 'Your Afribolt reference letter is ready', $who + ['code' => $code, 'link' => url('/student/tools/reference/' . (int) $r['id']), 'verifyLink' => url('/reference/' . $code)]); }
            catch (\Throwable $e) { error_log('Reference email not queued: ' . $e->getMessage()); }
            $this->done('Approved and released. ' . $r['first_name'] . ' has been emailed. It is signed with your name (' . $adminName . ').', '/admin/references');
        }
        if ($dec === 'reject') {
            if (!in_array($r['status'], ['pending_review', 'approved'], true)) { $this->done('This request cannot be rejected now.', $back, 'error'); }
            if ($note === '') { $this->done('Please write a short note so the student knows why.', $back, 'error'); }
            Database::execute("UPDATE reference_requests SET status = 'rejected', reviewed_by_admin_id = ?, reviewed_by_name = ?, reviewed_at = UTC_TIMESTAMP(), review_note = ? WHERE id = ?", [$this->adminId(), $adminName, $note, (int) $r['id']]);
            $this->audit('reference.rejected', 'reference_request', (int) $r['id'], ['status' => $r['status']], ['status' => 'rejected']);
            try { $mail->queue((int) $r['user_id'], $r['email'], 'reference-rejected', 'An update on your Afribolt reference letter', $who + ['note' => $note, 'paid' => !(int) $r['is_free']]); }
            catch (\Throwable $e) { error_log('Reference email not queued: ' . $e->getMessage()); }
            $this->done('Not approved. The student was emailed your note.' . ((int) $r['is_free'] ? '' : ' They paid for this, so record a refund under Payments.'), '/admin/references');
        }
        $this->abort(422);
    }
}
