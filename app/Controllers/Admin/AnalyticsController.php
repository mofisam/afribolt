<?php
namespace App\Controllers\Admin;

use App\Core\Database;

class AnalyticsController extends BaseAdminController
{
    protected array $roles = ['admin', 'finance_manager'];

    public function index(): void
    {
        $days = (int) $this->request->query('days', 30);
        if (!in_array($days, [7, 30, 90, 365], true)) { $days = 30; }
        $since = gmdate('Y-m-d 00:00:00', time() - ($days - 1) * 86400);
        $all = fn(string $sql) => Database::all($sql, [$since]);
        $count = fn(string $sql) => (int) Database::value($sql, [$since]);

        $traffic = null;
        try {
            $traffic = [
                'totals' => Database::one('SELECT COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visits FROM page_views WHERE created_at >= ?', [$since]),
                'daily' => $all('SELECT DATE(created_at) AS label, COUNT(DISTINCT visitor_hash) AS n FROM page_views WHERE created_at >= ? GROUP BY label ORDER BY label DESC'),
                'pages' => $all('SELECT path AS label, COUNT(*) AS n FROM page_views WHERE created_at >= ? GROUP BY path ORDER BY n DESC LIMIT 15'),
                'sources' => $all('SELECT referrer_host AS label, COUNT(*) AS n FROM page_views WHERE created_at >= ? AND referrer_host IS NOT NULL GROUP BY referrer_host ORDER BY n DESC LIMIT 10'),
                'devices' => $all('SELECT device AS label, COUNT(*) AS n FROM page_views WHERE created_at >= ? GROUP BY device ORDER BY n DESC'),
            ];
        } catch (\Throwable $e) { error_log('Analytics traffic: ' . $e->getMessage()); } // migration 014 not run

        $this->page('admin/analytics', ['title' => 'Analytics', 'days' => $days, 'traffic' => $traffic,
            'totals' => [
                'New students' => $count('SELECT COUNT(*) FROM users WHERE created_at >= ?'),
                'Cohort registrations' => $count('SELECT COUNT(*) FROM enrolments WHERE registered_at >= ?'),
                'Self-paced enrolments' => $count("SELECT COUNT(*) FROM course_access WHERE status = 'active' AND enrolled_at >= ?"),
                'Course completions' => $count('SELECT COUNT(*) FROM course_access WHERE completed_at >= ?'),
                'Enquiries' => $count('SELECT COUNT(*) FROM enquiries WHERE created_at >= ?'),
            ],
            'revenue' => $all("SELECT currency, SUM(amount - refunded_amount) AS net, COUNT(*) AS n FROM payments WHERE status IN ('successful','partially_refunded','refunded') AND paid_at >= ? GROUP BY currency"),
            'courses' => $all('SELECT c.title AS label, COUNT(*) AS n FROM (
                    SELECT user_id, course_id FROM course_access WHERE status = \'active\' AND enrolled_at >= ?
                    UNION SELECT e.student_id, h.course_id FROM enrolments e JOIN cohorts h ON h.id = e.cohort_id WHERE e.status IN (\'confirmed\',\'completed\') AND e.registered_at >= \'' . $since . '\'
                ) x JOIN courses c ON c.id = x.course_id GROUP BY c.id ORDER BY n DESC LIMIT 10'),
        ]);
    }
}
