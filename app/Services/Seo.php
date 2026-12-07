<?php
namespace App\Services;

use App\Core\Request;

/**
 * Search-engine and social-sharing helpers: page titles, descriptions, canonical links, Open Graph / Twitter cards
 * and schema.org structured data (JSON-LD). Controllers pass an optional 'seo' array to their view:
 *   ['title' => full title, 'description' => ..., 'image' => url, 'type' => 'website|article', 'robots' => ..., 'jsonld' => [..]]
 */
class Seo
{
    public const TAGLINE = 'Learn it. Build it. Get hired.';
    public const DEFAULT_DESCRIPTION = 'Learn job-ready skills with self-paced and live online courses, earn certificates, and apply for verified jobs in Nigeria. Start learning free with AfriBolt Technologies.';

    /** Absolute site address, e.g. https://afribolt.com (APP_URL, or worked out from the request). */
    public static function site(): string
    {
        $base = rtrim((string) config('app.url', ''), '/');
        if ($base !== '') { return $base; }
        $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        return ($https ? 'https' : 'http') . '://' . $host . rtrim(Request::basePath(), '/');
    }

    public static function absolute(?string $pathOrUrl): ?string
    {
        if (!$pathOrUrl) { return null; }
        if (preg_match('#^https?://#i', $pathOrUrl)) { return $pathOrUrl; }
        return self::site() . '/' . ltrim($pathOrUrl, '/');
    }

    /** Plain-text description of at most $max characters, cut at a word. */
    public static function describe(?string $text, int $max = 158): string
    {
        $t = html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8');
        $t = preg_replace('/(\*\*|__|`|^#{1,6}\s*|^>\s*|^[-*]\s+)/m', '', $t);
        $t = trim(preg_replace('/\s+/u', ' ', (string) $t));
        if (mb_strlen($t) <= $max) { return $t; }
        $cut = mb_substr($t, 0, $max - 1);
        $sp = mb_strrpos($cut, ' ');
        return rtrim(($sp !== false && $sp > $max * 0.6 ? mb_substr($cut, 0, $sp) : $cut), " ,.;:-") . '…';
    }

    /** Canonical address of the current page: no tracking or filter parameters; only ?page=N for listings. */
    public static function canonical(): string
    {
        $path = '/' . trim(Request::capture()->path(), '/');
        $url = rtrim(self::site(), '/') . ($path === '/' ? '/' : $path);
        $page = (int) ($_GET['page'] ?? 1);
        if ($page > 1 && in_array($path, ['/courses', '/jobs'], true)) { $url .= '?page=' . $page; }
        return $url;
    }

    /** Search and filter result pages should not compete with the main listing in search results. */
    private static function isFiltered(): bool
    {
        foreach (['q', 'category', 'level', 'price', 'mode', 'rating', 'sort', 'state', 'type', 'posted'] as $k) {
            if (isset($_GET[$k]) && trim((string) $_GET[$k]) !== '') { return true; }
        }
        return false;
    }

    /** Everything the page head needs, with sensible defaults. */
    public static function meta(array $seo, string $title = ''): array
    {
        $siteName = (string) config('app.name', 'AfriBolt');
        $fullTitle = $seo['title'] ?? ($title !== '' ? $title . ' | ' . $siteName : $siteName);
        $robots = $seo['robots'] ?? (self::isFiltered() ? 'noindex,follow' : 'index,follow,max-image-preview:large');
        $desc = self::describe($seo['description'] ?? self::DEFAULT_DESCRIPTION, 160);
        return [
            'title' => $fullTitle, 'description' => $desc, 'robots' => $robots, 'canonical' => $seo['canonical'] ?? self::canonical(),
            'image' => self::absolute($seo['image'] ?? asset('img/og-default.png')), 'type' => $seo['type'] ?? 'website', 'siteName' => $siteName,
            'jsonld' => (array) ($seo['jsonld'] ?? []), 'indexable' => !str_contains($robots, 'noindex'),
            'defaultImage' => !isset($seo['image']),
        ];
    }

    /** schema.org JSON-LD script tags. JSON_HEX_TAG stops anything in the data from closing the script tag. */
    public static function ldScripts(array $items): string
    {
        $out = '';
        foreach ($items as $item) {
            if (!$item) { continue; }
            $out .= '<script type="application/ld+json">' . json_encode($item + ['@context' => 'https://schema.org'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . "</script>\n";
        }
        return $out;
    }

    public static function organization(): array
    {
        return [
            '@type' => 'Organization', '@id' => self::site() . '/#organization', 'name' => 'AfriBolt Technologies', 'url' => self::site() . '/',
            'logo' => self::absolute(asset('img/icon-512.png')), 'slogan' => 'Dream big, Achieve big',
            'description' => 'AfriBolt Technologies runs online courses, certificates, career support and a verified jobs board for learners in Nigeria.',
            'areaServed' => 'NG',
        ];
    }

    public static function website(): array
    {
        return ['@type' => 'WebSite', '@id' => self::site() . '/#website', 'name' => (string) config('app.name', 'AfriBolt'), 'url' => self::site() . '/', 'inLanguage' => 'en-NG',
            'publisher' => ['@id' => self::site() . '/#organization'],
            'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => self::site() . '/courses?q={search_term_string}'], 'query-input' => 'required name=search_term_string']];
    }

    /** @param array<int,array{0:string,1:string}> $crumbs [[name, path], ...] */
    public static function breadcrumbs(array $crumbs): array
    {
        $items = [];
        foreach (array_values($crumbs) as $i => [$name, $path]) { $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => self::absolute($path)]; }
        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    public static function course(array $c): array
    {
        $price = (float) ($c['price'] ?? 0);
        $ld = [
            '@type' => 'Course', 'name' => $c['title'], 'description' => self::describe($c['short_description'] ?: ($c['description'] ?? ''), 300) ?: $c['title'],
            'url' => self::site() . '/courses/' . $c['slug'], 'inLanguage' => 'en',
            'provider' => ['@type' => 'Organization', 'name' => 'AfriBolt Technologies', 'sameAs' => self::site() . '/'],
            'offers' => ['@type' => 'Offer', 'price' => number_format($price, 2, '.', ''), 'priceCurrency' => $c['price_currency'] ?? 'NGN', 'category' => $price > 0 ? 'Paid' : 'Free',
                         'availability' => 'https://schema.org/InStock', 'url' => self::site() . '/courses/' . $c['slug']],
            'hasCourseInstance' => ['@type' => 'CourseInstance', 'courseMode' => 'Online'],
        ];
        if (!empty($c['thumbnail_url'])) { $ld['image'] = self::absolute(asset($c['thumbnail_url'])); }
        if ((int) ($c['rating_count'] ?? 0) > 0) { $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => (float) $c['rating_avg'], 'reviewCount' => (int) $c['rating_count'], 'bestRating' => 5]; }
        return $ld;
    }

    /** JobPosting markup, only for jobs posted by verified companies on Afribolt itself (people can apply on the page). */
    public static function jobPosting(array $j): array
    {
        $types = ['full_time' => 'FULL_TIME', 'part_time' => 'PART_TIME', 'contract' => 'CONTRACTOR', 'internship' => 'INTERN', 'temporary' => 'TEMPORARY', 'volunteer' => 'VOLUNTEER'];
        $ld = [
            '@type' => 'JobPosting', 'title' => $j['title'], 'description' => nl2br(e((string) ($j['description'] ?: $j['summary']))),
            'datePosted' => gmdate('Y-m-d', strtotime(($j['published_at'] ?: $j['created_at'] ?? 'now') . ' UTC')),
            'employmentType' => $types[$j['employment_type'] ?? ''] ?? 'OTHER', 'directApply' => true,
            'hiringOrganization' => ['@type' => 'Organization', 'name' => $j['company'] ?: 'Employer'],
            'jobLocation' => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'NG'] + (!empty($j['state']) ? ['addressRegion' => $j['state']] : []) + (!empty($j['city']) ? ['addressLocality' => $j['city']] : [])],
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'AfriBolt', 'value' => (string) $j['id']],
        ];
        if (!empty($j['deadline_at'])) { $ld['validThrough'] = gmdate('c', strtotime($j['deadline_at'] . ' UTC')); }
        if (($j['work_mode'] ?? '') === 'remote') { $ld['jobLocationType'] = 'TELECOMMUTE'; $ld['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => 'NG']; }
        return $ld;
    }

    public static function faqPage(array $groups): array
    {
        $q = [];
        foreach ($groups as $items) {
            foreach ($items as [$question, $answer]) {
                $q[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(html_entity_decode(strip_tags((string) $answer), ENT_QUOTES, 'UTF-8'))]];
            }
        }
        return ['@type' => 'FAQPage', 'mainEntity' => $q];
    }
}
