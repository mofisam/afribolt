<?php
namespace App\Controllers\Admin;

use App\Core\{Auth, Session, View};
use App\Services\{EmailTemplateService as T, MailService};

/** Lets admins write the wording of automatic emails (today: the welcome email) without touching code. */
class EmailTemplateController extends BaseAdminController
{
    protected array $roles = ['admin'];

    private function known(string $code): string
    {
        if (!isset(T::TEMPLATES[$code])) { $this->abort(404); }
        return $code;
    }

    /** What the form sent (trimmed). */
    private function input(): array
    {
        $v = [];
        foreach (T::FIELDS as $f) { $v[$f] = trim((string) $this->request->post($f, '')); }
        return $v;
    }

    private function problems(array $v): array
    {
        $p = [];
        if ($v['subject'] === '' || mb_strlen($v['subject']) > 150) { $p[] = 'The subject is required (up to 150 characters).'; }
        if ($v['heading'] === '' || mb_strlen($v['heading']) > 150) { $p[] = 'The heading is required (up to 150 characters).'; }
        if ($v['body'] === '' || mb_strlen($v['body']) > 5000) { $p[] = 'The message is required (up to 5,000 characters).'; }
        if (mb_strlen($v['button_label']) > 40) { $p[] = 'The button text can be at most 40 characters.'; }
        if ($v['button_url'] !== '' && !preg_match('#^(\{[a-z_]+\}|https?://\S+|/\S*)$#i', $v['button_url'])) {
            $p[] = 'The button link must start with https://, with /, or be a placeholder such as {courses_link}.';
        }
        return $p;
    }

    public function index(): void
    {
        $rows = [];
        foreach (T::TEMPLATES as $code => $m) { $rows[] = ['code' => $code, 'name' => $m['name'], 'description' => $m['description'], 'custom' => T::isCustomised($code)]; }
        $this->page('admin/crud/index', [
            'title' => 'Email templates', 'rows' => $rows, 'pager' => null,
            'intro' => '<p>Write the wording of automatic emails. They are sent inside the standard Afribolt email design, so you only write the words.</p>',
            'columns' => [
                ['label' => 'Email', 'html' => true, 'render' => fn($r) => '<strong>' . e($r['name']) . '</strong>'],
                ['label' => 'When it is sent', 'render' => fn($r) => $r['description']],
                ['label' => 'Wording', 'html' => true, 'render' => fn($r) => $this->badge($r['custom'] ? 'Customised' : 'Default', $r['custom'] ? 'badge-open' : '')],
            ],
            'actions' => fn($r) => [['label' => 'Edit', 'url' => url('/admin/email-templates/' . $r['code'])]],
        ]);
    }

    public function edit(string $code): void
    {
        $code = $this->known($code);
        $admin = Auth::user('admin');
        $this->page('admin/email-templates/edit', [
            'title' => T::TEMPLATES[$code]['name'], 'code' => $code, 'meta' => T::TEMPLATES[$code], 'tpl' => T::get($code),
            'custom' => T::isCustomised($code), 'placeholders' => T::placeholders(), 'adminEmail' => $admin['email'] ?? '',
        ]);
    }

    public function save(string $code): void
    {
        $code = $this->known($code);
        $v = $this->input(); $back = '/admin/email-templates/' . $code;
        if ($problems = $this->problems($v)) {
            Session::flashInput($v);
            $this->done(implode(' ', $problems), $back, 'error');
        }
        T::save($code, $v, $this->adminId());
        $this->audit('email_template.saved', 'email_template', null, null, ['code' => $code]);
        $this->done('Saved. New emails use this wording straight away.', $back);
    }

    /** Render what the email will look like with the wording currently in the form (nothing is saved). */
    private function renderFor(string $code, array $v, array $person): array
    {
        T::$override = [$code => $v];
        try {
            $subject = T::subject($code, $person);
            $html = View::capture('emails/' . $code, ['name' => $person['first_name'], 'lastName' => $person['last_name'], 'subject' => $subject, 'recipient' => $person['email'] ?? ''], 'email');
        } finally { T::$override = null; }
        return [$subject, $html];
    }

    public function preview(string $code): never
    {
        $code = $this->known($code);
        [, $html] = $this->renderFor($code, $this->input(), ['first_name' => 'Ada', 'last_name' => 'Obi', 'email' => 'ada@example.com']);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }

    public function test(string $code): void
    {
        $code = $this->known($code);
        $to = trim((string) $this->request->post('test_email', ''));
        $back = '/admin/email-templates/' . $code;
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { Session::flashInput($this->input()); $this->done('Enter a valid email address to send the test to.', $back, 'error'); }
        $admin = Auth::user('admin');
        [$subject, $html] = $this->renderFor($code, $this->input(), ['first_name' => $admin['first_name'] ?? 'Ada', 'last_name' => $admin['last_name'] ?? '', 'email' => $to]);
        try { (new MailService())->sendNow($to, '[Test] ' . $subject, $html); }
        catch (\Throwable $e) { Session::flashInput($this->input()); $this->done('The test email could not be sent: ' . $e->getMessage(), $back, 'error'); }
        Session::flashInput($this->input());
        $this->done('Test email sent to ' . $to . '. Your edits are NOT saved yet. Press Save when you are happy.', $back);
    }

    public function reset(string $code): void
    {
        $code = $this->known($code);
        T::reset($code);
        $this->audit('email_template.reset', 'email_template', null, null, ['code' => $code]);
        $this->done('Back to the default wording.', '/admin/email-templates/' . $code);
    }
}
