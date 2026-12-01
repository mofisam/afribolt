<?php
namespace App\Controllers\Admin;

use App\Core\{Auth, Database};
use App\Models\Enquiry;
use App\Services\{MailService, PrivateUploadService};

/** Messages sent through the public Contact form, including any attached document. */
class EnquiryController extends BaseAdminController
{
    protected array $roles = ['admin', 'content_manager'];

    private const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'];
    private const TYPES = ['general' => 'General', 'course' => 'Course question', 'career_consultation' => 'Career consultation'];

    public function index(): void
    {
        $where = ['1=1']; $p = [];
        if ($q = trim((string) $this->request->query('q', ''))) { $where[] = '(full_name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)'; array_push($p, "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%"); }
        if (($s = (string) $this->request->query('status', '')) !== '' && isset(self::STATUSES[$s])) { $where[] = 'status = ?'; $p[] = $s; }
        [$rows, $pager] = $this->paged('enquiries WHERE ' . implode(' AND ', $where), $p, '*', "FIELD(status,'new','contacted','closed'), created_at DESC", 25);
        $this->page('admin/crud/index', [
            'title' => 'Enquiries', 'rows' => $rows, 'pager' => $pager,
            'filters' => [['name' => 'q', 'label' => 'Name, email or words'], ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => self::STATUSES]],
            'columns' => [
                ['label' => 'From', 'html' => true, 'render' => fn($r) => '<strong>' . e($r['full_name']) . '</strong><br><a class="underline" href="mailto:' . e($r['email']) . '">' . e($r['email']) . '</a>'],
                ['label' => 'Message', 'html' => true, 'render' => fn($r) => '<span class="font-semibold">' . e($r['subject'] ?: self::TYPES[$r['enquiry_type']]) . '</span><br><span class="text-slate-600">' . e(mb_strimwidth((string) $r['message'], 0, 90, '...')) . '</span>'],
                ['label' => 'File', 'html' => true, 'render' => fn($r) => $r['attachment_stored'] ? '<span title="' . e($r['attachment_name']) . '">&#128206; Yes</span>' : '<span class="text-slate-400">No</span>'],
                ['label' => 'Replied by', 'html' => true, 'render' => fn($r) => !empty($r['last_replied_by']) ? '<strong>' . e($r['last_replied_by']) . '</strong><br><span class="text-slate-500">' . e(local_date($r['last_reply_at'], null, 'j M, g:i A')) . '</span>' : '<span class="text-slate-400">Not yet</span>'],
                ['label' => 'Status', 'html' => true, 'render' => fn($r) => $this->badge(self::STATUSES[$r['status']], $r['status'] === 'closed' ? 'badge-closed' : ($r['status'] === 'contacted' ? 'badge-open' : ''))],
                ['label' => 'Received', 'render' => fn($r) => local_date($r['created_at'], null, 'j M Y, g:i A')],
            ],
            'actions' => function ($r) {
                $a = [['label' => 'View', 'url' => url('/admin/enquiries/' . $r['id'])]];
                foreach (['contacted' => 'Mark contacted', 'closed' => 'Close', 'new' => 'Reopen'] as $st => $label) {
                    if ($st !== $r['status']) { $a[] = ['label' => $label, 'url' => url('/admin/enquiries/' . $r['id'] . '/status'), 'post' => true, 'fields' => ['status' => $st, 'back' => 'list']]; }
                }
                $a[] = ['label' => 'Delete', 'icon' => 'delete', 'danger' => true, 'url' => url('/admin/enquiries/' . $r['id'] . '/delete'), 'post' => true, 'confirm' => 'Delete this message' . ($r['attachment_stored'] ? ' and its attachment' : '') . '?'];
                return $a;
            },
        ]);
    }

    public function show(string $id): void
    {
        $e = Enquiry::find((int) $id) ?? $this->abort(404);
        if ($e['status'] === 'new') { Enquiry::update((int) $e['id'], ['status' => 'contacted']); $e['status'] = 'contacted'; } // opening it counts as seen
        try { $replies = Database::all('SELECT * FROM enquiry_replies WHERE enquiry_id = ? ORDER BY created_at, id', [(int) $e['id']]); }
        catch (\Throwable $ex) { $replies = []; } // migration 012 not run yet
        $admin = Auth::user('admin');
        $this->page('admin/enquiries/show', ['title' => 'Message from ' . $e['full_name'], 'e' => $e, 'statuses' => self::STATUSES, 'types' => self::TYPES,
            'replies' => $replies, 'replyTo' => config('mail.reply_to') ?: ($admin['email'] ?? ''), 'meName' => trim(($admin['first_name'] ?? '') . ' ' . ($admin['last_name'] ?? ''))]);
    }

    /** Write back to the person from the admin area. The email is sent at once, signed with the admin's name, and the reply is kept. */
    public function reply(string $id): void
    {
        $e = Enquiry::find((int) $id) ?? $this->abort(404);
        $back = '/admin/enquiries/' . (int) $e['id'];
        $subject = trim((string) $this->request->post('subject', ''));
        $body = trim((string) $this->request->post('body', ''));
        if ($subject === '') { $subject = 'Re: ' . ($e['subject'] ?: 'Your message to Afribolt'); }
        if (mb_strlen($body) < 2 || mb_strlen($body) > 5000 || mb_strlen($subject) > 200) {
            \App\Core\Session::flashInput(['subject' => $subject, 'body' => $body]);
            $this->done('Write your reply (up to 5,000 characters) and keep the subject under 200 characters.', $back, 'error');
        }
        $admin = Auth::user('admin');
        $adminName = trim($admin['first_name'] . ' ' . $admin['last_name']);
        $replyTo = config('mail.reply_to') ?: $admin['email'];

        $mail = new MailService();
        $logId = $mail->queue(null, $e['email'], 'enquiry-reply', $subject, [
            'name' => explode(' ', trim($e['full_name']))[0], 'body' => $body, 'adminName' => $adminName,
            'original' => $e['message'], 'sentOn' => local_date($e['created_at'], null, 'j M Y'), 'personal' => true, '_replyTo' => $replyTo,
        ]);
        $delivery = 'sent'; $err = null;
        try { $mail->resend($logId); }
        catch (\Throwable $ex) {
            $delivery = 'queued'; $err = $ex->getMessage();
            Database::execute("UPDATE email_logs SET status = 'queued' WHERE id = ?", [$logId]); // the scheduled job will try again
        }
        Database::execute('INSERT INTO enquiry_replies (enquiry_id, admin_user_id, admin_name, subject, body, email_log_id, delivery) VALUES (?,?,?,?,?,?,?)',
            [(int) $e['id'], $this->adminId(), $adminName, $subject, $body, $logId, $delivery]);
        $close = $this->request->post('close_after') === '1';
        Database::execute('UPDATE enquiries SET last_reply_at = UTC_TIMESTAMP(), last_replied_by = ?, status = ? WHERE id = ?', [$adminName, $close ? 'closed' : 'contacted', (int) $e['id']]);
        $this->audit('enquiry.replied', 'enquiry', (int) $e['id'], null, ['to' => $e['email'], 'delivery' => $delivery]);

        if ($delivery === 'sent') { $this->done('Reply sent to ' . $e['email'] . ($close ? ' and the message was closed.' : '.'), $back); }
        $this->done('Your reply is saved, but the email could not be sent right now (' . $err . '). We will keep trying automatically, or use Email log > Resend.', $back, 'error');
    }

    public function status(string $id): void
    {
        $e = Enquiry::find((int) $id) ?? $this->abort(404);
        $new = (string) $this->request->post('status');
        if (!isset(self::STATUSES[$new])) { $this->abort(422); }
        Enquiry::update((int) $e['id'], ['status' => $new]);
        $this->done('Marked as ' . strtolower(self::STATUSES[$new]) . '.', $this->request->post('back') === 'list' ? '/admin/enquiries' : '/admin/enquiries/' . (int) $e['id']);
    }

    /** Staff open the attachment through here (it is never a public URL). */
    public function attachment(string $id): void
    {
        $e = Enquiry::find((int) $id) ?? $this->abort(404);
        if (empty($e['attachment_stored'])) { $this->abort(404); }
        $this->audit('enquiry.attachment_viewed', 'enquiry', (int) $e['id'], null, ['file' => $e['attachment_name']]);
        (new PrivateUploadService())->stream('enquiry_attachments', $e['attachment_stored'], $e['attachment_name'] ?: 'attachment', $e['attachment_mime'] ?: 'application/octet-stream');
    }

    public function delete(string $id): void
    {
        $e = Enquiry::find((int) $id) ?? $this->abort(404);
        $this->audit('enquiry.deleted', 'enquiry', (int) $e['id'], null, ['from' => $e['email']]);
        $this->tryDelete(function () use ($e) {
            Enquiry::delete((int) $e['id']);
            if (!empty($e['attachment_stored'])) { (new PrivateUploadService())->delete('enquiry_attachments', $e['attachment_stored']); }
        }, 'Message deleted.', '/admin/enquiries');
    }
}
