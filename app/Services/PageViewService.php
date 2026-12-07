<?php
namespace App\Services;

use App\Core\{Auth, Database};

/** Counts page visits for Admin > Analytics. Must never break a page. */
class PageViewService
{
    public static function track(string $path): void
    {
        // private areas, files, and links that carry a secret code are never recorded
        if (preg_match('#^/(admin|instructor|employer|webhooks|verify-email|reset-password|certificate|reference)(/|$)#', $path) || str_contains($path, '.') || str_contains($path, '/download')) { return; }
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|curl|wget|monitor|facebookexternalhit/i', $ua) || Auth::id('admin')) { return; }
        register_shutdown_function(static function () use ($path, $ua): void {
            if (http_response_code() !== 200) { return; } // skips redirects and error pages
            try {
                $ref = strtolower((string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST));
                if ($ref === strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0])) { $ref = ''; }
                $hash = hash('sha256', gmdate('Y-m-d') . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $ua . '|' . config('app.key', ''));
                Database::execute('INSERT INTO page_views (path, referrer_host, visitor_hash, device) VALUES (?,?,?,?)',
                    [mb_substr(preg_replace('#/\d+(?=/|$)#', '/{id}', $path), 0, 190), $ref !== '' ? mb_substr($ref, 0, 120) : null, $hash, preg_match('/mobi|android|iphone/i', $ua) ? 'mobile' : 'desktop']);
            } catch (\Throwable $e) { error_log('Page view not recorded: ' . $e->getMessage()); }
        });
    }
}
