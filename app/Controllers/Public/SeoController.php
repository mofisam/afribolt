<?php
namespace App\Controllers\Public;

use App\Core\{Controller, Database};
use App\Services\Seo;

/** /sitemap.xml and /robots.txt */
class SeoController extends Controller
{
    private const STATIC_PAGES = ['/' => 1.0, '/courses' => 0.9, '/jobs' => 0.9, '/career-accelerator' => 0.8, '/testimonials' => 0.6, '/employers' => 0.6, '/about' => 0.5, '/contact' => 0.5, '/faq' => 0.5, '/privacy' => 0.2, '/terms' => 0.2, '/refund-policy' => 0.2];

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        if (config('app.env') !== 'production') { echo "User-agent: *\nDisallow: /\n"; exit; } // never let a test site be indexed
        echo "User-agent: *\n"
           . "Disallow: /admin\nDisallow: /student/\nDisallow: /student\$\nDisallow: /employer/\nDisallow: /employer\$\nDisallow: /instructor\n"
           . "Disallow: /webhooks/\nDisallow: /login\nDisallow: /register\nDisallow: /forgot-password\nDisallow: /reset-password/\nDisallow: /verify-email/\nDisallow: /logout\n"
           . "Disallow: /certificate/\nDisallow: /reference/\nDisallow: /career-accelerator/join\nDisallow: /*/apply\$\n"
           . "Allow: /assets/\n\nSitemap: " . Seo::site() . "/sitemap.xml\n";
        exit;
    }

    public function sitemap(): void
    {
        $site = Seo::site();
        $urls = [];
        foreach (self::STATIC_PAGES as $path => $prio) { $urls[] = [$site . ($path === '/' ? '/' : $path), null, $prio, $path === '/' ? 'daily' : 'weekly']; }
        try {
            foreach (Database::all("SELECT slug, updated_at FROM courses WHERE status = 'published' AND deleted_at IS NULL ORDER BY id DESC LIMIT 5000") as $r) { $urls[] = [$site . '/courses/' . $r['slug'], $r['updated_at'], 0.8, 'weekly']; }
            foreach (Database::all("SELECT slug, COALESCE(updated_at, published_at) AS m FROM jobs WHERE status = 'published' AND (deadline_at IS NULL OR deadline_at > UTC_TIMESTAMP()) ORDER BY published_at DESC LIMIT 5000") as $r) { $urls[] = [$site . '/jobs/' . $r['slug'], $r['m'], 0.6, 'daily']; }
        } catch (\Throwable $e) { error_log('Sitemap query failed: ' . $e->getMessage()); }

        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        $x = fn($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $mod, $prio, $freq]) {
            echo '  <url><loc>' . $x($loc) . '</loc>' . ($mod ? '<lastmod>' . gmdate('Y-m-d', strtotime($mod . ' UTC')) . '</lastmod>' : '') . '<changefreq>' . $freq . '</changefreq><priority>' . number_format($prio, 1) . "</priority></url>\n";
        }
        echo "</urlset>\n";
        exit;
    }
}
