<?php
namespace App\Controllers\Admin;

use App\Core\Database;
use App\Services\CvRevampService;

/** Paid CV revamps that failed for good: see why, and run them again for the student. */
class CvRevampController extends BaseAdminController
{
    protected array $roles = ['admin', 'finance_manager'];

    private function stuck(string $extra = '', array $p = []): array
    {
        return Database::all('SELECT r.*, o.valid_until, u.first_name, u.last_name, u.email FROM cv_revamps r JOIN service_orders o ON o.id = r.order_id JOIN users u ON u.id = r.user_id
            WHERE ' . CvRevampService::NEEDS_ADMIN . $extra . ' ORDER BY r.id', $p);
    }

    public function index(): void
    {
        $this->page('admin/cv-revamps', ['title' => 'CV revamps needing help', 'rows' => $this->stuck()]);
    }

    /** Admin retries ignore the attempt limit and expiry, but only for paid, unrefunded orders. */
    public function retry(string $id): void
    {
        $back = '/admin/cv-revamps';
        $r = $this->stuck(' AND r.id = ?', [(int) $id])[0] ?? null;
        if (!$r) { $this->done('That CV no longer needs a retry.', $back, 'error'); }
        $this->audit('cv_revamp.retried', 'cv_revamp', (int) $r['id'], null, ['attempt' => (int) $r['attempts'] + 1]);
        $ok = (new CvRevampService())->run($r);
        if ($ok === null) { $this->done('This CV is already being processed.', $back, 'error'); }
        $ok ? $this->done('CV created. The student has been notified.', $back)
            : $this->done('The retry failed too. See the reason in the list.', $back, 'error');
    }
}
