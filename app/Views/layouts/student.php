<?php
use App\Core\{Auth, Request, View};
$path = Request::capture()->path();
$unread = 0;
try { $unread = (new App\Services\NotificationService())->badgeCount((int) Auth::id('student')); } catch (\Throwable $e) {}
$icons = [
  'dash' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
  'learn' => '<circle cx="12" cy="12" r="10"/><path d="M10 8l6 4-6 4z"/>',
  'jobs' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>',
  'courses' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
  'alerts' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
  'me' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
];
$tabs = [['/student/dashboard', 'Home', 'dash'], ['/student/learning', 'Learning', 'learn'], ['/student/jobs', 'Jobs', 'jobs'], ['/student/notifications', 'Alerts', 'alerts'], ['/student/profile', 'Profile', 'me']];
$cur = fn(string $href) => $path === $href || ($href !== '/courses' && str_starts_with($path, $href)) || ($href === '/courses' && str_starts_with($path, '/courses'));
?>
<!doctype html>
<html lang="en">
<head><?= View::partial('partials/head', ['title' => $title ?? '', 'seo' => ['robots' => 'noindex,nofollow']]) ?></head>
<body class="bg-slate-50 min-h-screen pb-24 md:pb-0 site-ui">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:p-3 focus:bg-volt focus:z-50">Skip to content</a>
<header class="site-header">
  <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
    <a href="<?= e(url('/student/dashboard')) ?>" aria-label="My dashboard"><?= View::partial('partials/logo', ['width' => 130]) ?></a>
    <nav class="hidden md:flex items-center gap-6" aria-label="Student">
      <a class="nav-link" href="<?= e(url('/courses')) ?>">Courses</a>
      <?php foreach ($tabs as [$href, $label]): if ($href === '/student/notifications') { continue; } /* the bell in the header replaces this link */ ?>
        <a class="nav-link" href="<?= e(url($href)) ?>" <?= $cur($href) ? 'aria-current="page"' : '' ?>><?= e(['Home' => 'Dashboard', 'Learning' => 'My learning', 'Alerts' => 'Notifications'][$label] ?? $label) ?><?php if ($href === '/student/notifications' && $unread): ?> <span class="adm-badge"><?= (int) $unread ?></span><?php endif; ?></a>
      <?php endforeach; ?>
      <a class="nav-link" href="<?= e(url('/student/tools')) ?>" <?= str_starts_with($path, '/student/tools') ? 'aria-current="page"' : '' ?>>Tools</a>
    </nav>
    <div class="flex items-center gap-2">
      <?= View::partial('partials/bell', ['count' => $unread]) ?>
      <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn btn-ghost !py-1.5 !px-3 text-sm" type="submit">Log out</button></form>
    </div>
  </div>
</header>
<main id="main" class="max-w-5xl mx-auto px-4 py-6 md:py-8">
  <?= View::partial('partials/flash') ?>
  <?= $content ?>
</main>
<nav class="btabs" aria-label="Student">
  <?php foreach ($tabs as [$href, $label, $ic]): ?>
    <a class="btab" href="<?= e(url($href)) ?>" <?= $cur($href) ? 'aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$ic] ?></svg><span><?= e($label) ?></span>
      <?php if ($href === '/student/notifications' && $unread): ?><span class="dot"><?= $unread > 9 ? '9+' : (int) $unread ?><span class="sr-only"> unread</span></span><?php endif; ?>
    </a>
  <?php endforeach; ?>
</nav>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<script src="<?= e(asset('js/countdown.js')) ?>" defer></script>
<script src="<?= e(asset('js/join-class.js')) ?>" defer></script>
</body>
</html>
