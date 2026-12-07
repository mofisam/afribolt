<?php
namespace App\Controllers\Public;

use App\Core\{Controller, Database};
use App\Services\Seo;

/** Anyone (for example an employer) can check that a reference letter is genuine. Shows only the bare facts. */
class ReferenceVerifyController extends Controller
{
    public function show(string $code): void
    {
        $r = Database::one("SELECT r.reference_code, r.status, r.reviewed_at, u.first_name, u.last_name, o.status AS order_status
                            FROM reference_requests r JOIN users u ON u.id = r.user_id JOIN service_orders o ON o.id = r.order_id WHERE r.reference_code = ?", [$code]);
        $valid = $r && $r['status'] === 'approved' && $r['order_status'] !== 'cancelled';
        $this->view('public/reference-verify', ['title' => 'Verify a reference letter', 'seo' => ['robots' => 'noindex,nofollow'], 'code' => $code, 'r' => $r, 'valid' => $valid]);
    }
}
