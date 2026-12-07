<?php
/**
 * Page head: title, description, canonical, robots, social cards, icons, fonts, styles, structured data.
 * @var string $title   short page title (the site name is added)
 * @var array  $seo     optional overrides, see App\Services\Seo
 */
use App\Services\Seo;
$m = Seo::meta($seo ?? [], $title ?? '');
$ld = $m['jsonld'];
if (($seo['home'] ?? false) === true) { array_unshift($ld, ['@graph' => [Seo::organization(), Seo::website()]]); }
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($m['title']) ?></title>
<meta name="description" content="<?= e($m['description']) ?>">
<meta name="robots" content="<?= e($m['robots']) ?>">
<link rel="canonical" href="<?= e($m['canonical']) ?>">
<meta name="theme-color" content="#0A2540">
<?php if ($v = (string) config('app.google_verification', '')): ?><meta name="google-site-verification" content="<?= e($v) ?>">
<?php endif; ?>
<?php if ($m['indexable']): ?>
<meta property="og:site_name" content="<?= e($m['siteName']) ?>">
<meta property="og:locale" content="en_NG">
<meta property="og:type" content="<?= e($m['type']) ?>">
<meta property="og:title" content="<?= e($m['title']) ?>">
<meta property="og:description" content="<?= e($m['description']) ?>">
<meta property="og:url" content="<?= e($m['canonical']) ?>">
<meta property="og:image" content="<?= e($m['image']) ?>">
<?php if ($m['defaultImage']): ?><meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<?php endif; ?>
<meta property="og:image:alt" content="<?= e($m['siteName']) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($m['title']) ?>">
<meta name="twitter:description" content="<?= e($m['description']) ?>">
<meta name="twitter:image" content="<?= e($m['image']) ?>">
<?php endif; ?>
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('img/favicon-32.png')) ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?= e(asset('img/icon-192.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700&family=Raleway:ital,wght@0,500;0,700;0,800;1,500&display=swap" rel="stylesheet">
<?php if (config('app.env') === 'production'): ?>
<link rel="stylesheet" href="<?= e(asset('css/tailwind.css')) ?>">
<?php else: ?>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: {
  colors: { bolt: { DEFAULT: '#1B8CCB', dark: '#0F6BA0', tint: '#EAF5FC' }, ink: '#0A2540', spark: '#F26B21', volt: '#FFC800' },
  fontFamily: { display: ['Raleway', 'system-ui', 'sans-serif'], sans: ['"Nunito Sans"', 'system-ui', 'sans-serif'] } } } };
</script>
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/polish.css')) ?>">
<?= Seo::ldScripts($ld) ?>
