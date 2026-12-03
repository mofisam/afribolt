<?php
namespace App\Controllers\Admin;

use App\Core\Database;
use App\Models\Testimonial;
use App\Services\{NotificationService, UploadService};

/** Add testimonials yourself, and approve or hide the ones students send in. */
class TestimonialController extends BaseAdminController
{
    protected array $roles = ['admin', 'content_manager'];
    private const STATUSES = ['pending' => 'Waiting for approval', 'published' => 'Published', 'rejected' => 'Hidden'];
    private const RULES = ['name' => 'required|max:120', 'role_line' => 'max:150', 'body' => 'required|min:10|max:800', 'rating' => 'integer', 'display_order' => 'integer'];

    public function index(): void
    {
        $where = ['1=1']; $p = [];
        if ($q = trim((string) $this->request->query('q', ''))) { $where[] = '(name LIKE ? OR body LIKE ?)'; array_push($p, "%{$q}%", "%{$q}%"); }
        if (($s = (string) $this->request->query('status', '')) !== '' && isset(self::STATUSES[$s])) { $where[] = 'status = ?'; $p[] = $s; }
        [$rows, $pager] = $this->paged('testimonials WHERE ' . implode(' AND ', $where), $p, '*', "FIELD(status,'pending','published','rejected'), display_order ASC, id DESC", 25);
        $pending = (int) Database::value("SELECT COUNT(*) FROM testimonials WHERE status = 'pending'");
        $this->page('admin/crud/index', [
            'title' => 'Testimonials', 'rows' => $rows, 'pager' => $pager,
            'intro' => '<p><strong>' . $pending . '</strong> waiting for approval. Published testimonials appear on <a class="underline text-bolt-dark" href="' . e(url('/testimonials')) . '" target="_blank" rel="noopener">the Testimonials page</a>. <a class="underline text-bolt-dark font-bold" href="' . e(url('/admin/testimonials/create')) . '">Add a testimonial</a></p>',
            'filters' => [['name' => 'q', 'label' => 'Name or words'], ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => self::STATUSES]],
            'columns' => [
                ['label' => 'From', 'html' => true, 'render' => fn($r) => '<strong>' . e($r['name']) . '</strong><br><span class="text-slate-500">' . e($r['role_line'] ?: '') . '</span>'],
                ['label' => 'Rating', 'render' => fn($r) => $r['rating'] ? str_repeat('★', (int) $r['rating']) . str_repeat('☆', 5 - (int) $r['rating']) : ''],
                ['label' => 'Feedback', 'render' => fn($r) => mb_strimwidth($r['body'], 0, 90, '...')],
                ['label' => 'Source', 'render' => fn($r) => $r['source'] === 'admin' ? 'Added by staff' : 'Student'],
                ['label' => 'Status', 'html' => true, 'render' => fn($r) => $this->badge(self::STATUSES[$r['status']], $r['status'] === 'published' ? 'badge-open' : ($r['status'] === 'rejected' ? 'badge-closed' : ''))],
            ],
            'actions' => function ($r) {
                $a = [['label' => 'Edit', 'url' => url('/admin/testimonials/' . $r['id'] . '/edit')]];
                if ($r['status'] !== 'published') { $a[] = ['label' => 'Publish', 'icon' => 'publish', 'url' => url('/admin/testimonials/' . $r['id'] . '/status'), 'post' => true, 'fields' => ['status' => 'published']]; }
                if ($r['status'] === 'published') { $a[] = ['label' => 'Unpublish', 'icon' => 'hide', 'url' => url('/admin/testimonials/' . $r['id'] . '/status'), 'post' => true, 'fields' => ['status' => 'rejected']]; }
                if ($r['status'] === 'pending') { $a[] = ['label' => 'Reject', 'url' => url('/admin/testimonials/' . $r['id'] . '/status'), 'post' => true, 'fields' => ['status' => 'rejected']]; }
                $a[] = ['label' => 'Delete', 'icon' => 'delete', 'danger' => true, 'url' => url('/admin/testimonials/' . $r['id'] . '/delete'), 'post' => true, 'confirm' => 'Delete this testimonial permanently?'];
                return $a;
            },
        ]);
    }

    public function create(): void { $this->page('admin/testimonials/form', ['title' => 'Add a testimonial', 't' => [], 'action' => url('/admin/testimonials')]); }

    public function edit(string $id): void
    {
        $t = Testimonial::find((int) $id) ?? $this->abort(404);
        $this->page('admin/testimonials/form', ['title' => 'Edit testimonial', 't' => $t, 'action' => url('/admin/testimonials/' . (int) $t['id'])]);
    }

    private function row(array $d, ?array $existing): array
    {
        $rating = ($d['rating'] ?? '') !== '' ? max(1, min(5, (int) $d['rating'])) : null;
        $row = ['name' => $d['name'], 'role_line' => $d['role_line'] ?: null, 'body' => $d['body'], 'rating' => $rating, 'display_order' => (int) ($d['display_order'] ?? 0),
                'status' => in_array($this->request->post('status'), array_keys(self::STATUSES), true) ? $this->request->post('status') : 'published'];
        $file = $this->request->file('photo');
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) { $row['photo_url'] = (new UploadService())->image($file, 1_000_000); }
        elseif ($this->request->post('remove_photo') === '1') { $row['photo_url'] = null; }
        return $row;
    }

    public function store(): void
    {
        $d = $this->validate(self::RULES, '/admin/testimonials/create');
        $id = Testimonial::create($this->row($d, null) + ['source' => 'admin']);
        $this->audit('testimonial.created', 'testimonial', (int) $id, null, ['name' => $d['name']]);
        $this->done('Testimonial added.', '/admin/testimonials');
    }

    public function update(string $id): void
    {
        $t = Testimonial::find((int) $id) ?? $this->abort(404);
        $d = $this->validate(self::RULES, '/admin/testimonials/' . (int) $t['id'] . '/edit');
        $row = $this->row($d, $t);
        Testimonial::update((int) $t['id'], $row);
        $this->notifyIfNowLive($t, $row['status']);
        $this->audit('testimonial.updated', 'testimonial', (int) $t['id'], null, ['status' => $row['status']]);
        $this->done('Saved.', '/admin/testimonials');
    }

    private function notifyIfNowLive(array $t, string $new): void
    {
        if ($t['status'] !== 'published' && $new === 'published' && $t['source'] === 'student' && !empty($t['user_id'])) {
            (new NotificationService())->toStudent((int) $t['user_id'], 'testimonial_live', 'Your feedback is live', 'Thank you for sharing your experience. Your testimonial is now on our website.', 'testimonial', (int) $t['id'], '/testimonials');
        }
    }

    public function status(string $id): void
    {
        $t = Testimonial::find((int) $id) ?? $this->abort(404);
        $new = (string) $this->request->post('status');
        if (!isset(self::STATUSES[$new])) { $this->abort(422); }
        Testimonial::update((int) $t['id'], ['status' => $new]);
        $this->notifyIfNowLive($t, $new);
        $this->audit('testimonial.status', 'testimonial', (int) $t['id'], ['status' => $t['status']], ['status' => $new]);
        $this->done('Testimonial ' . strtolower(self::STATUSES[$new]) . '.', '/admin/testimonials');
    }

    public function delete(string $id): void
    {
        $t = Testimonial::find((int) $id) ?? $this->abort(404);
        $this->audit('testimonial.deleted', 'testimonial', (int) $t['id'], null, ['name' => $t['name']]);
        $this->tryDelete(fn() => Testimonial::delete((int) $t['id']), 'Testimonial deleted.', '/admin/testimonials');
    }
}
