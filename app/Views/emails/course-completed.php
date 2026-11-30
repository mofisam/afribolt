<!--preheader:<?= !empty($certLink) ? 'Your certificate is ready to view and share.' : 'Congratulations on finishing ' . e($course) . '.' ?>-->
<h1 style="margin:0 0 14px;font-size:26px;line-height:1.3;color:#0A2540">Congratulations, <?= e($name) ?>! &#127881;</h1>
<p style="margin:0 0 16px">You completed <strong><?= e($course) ?></strong>. That is a real achievement, and you did it at your own pace.</p>
<?php if (!empty($certLink)): ?>
<p style="margin:0 0 16px">Your certificate is ready. Open it to print it, save it as a PDF, or share the verification link with employers.</p>
<?= App\Core\View::partial('emails/_button', ['url' => $certLink, 'label' => 'View my certificate']) ?>
<?= App\Core\View::partial('emails/_fallback', ['url' => $certLink]) ?>
<?php elseif (($due ?? 0) > 0): ?>
<p style="margin:0 0 16px">Your certificate is waiting for you. It costs <strong><?= e($dueLabel) ?></strong>, paid once. As soon as the payment is confirmed you can open and share it.</p>
<?= App\Core\View::partial('emails/_button', ['url' => $payLink, 'label' => 'Get my certificate', 'color' => '#C2410C']) ?>
<p style="margin:0;font-size:14px;color:#475569">Open <strong>My learning</strong> and press <em>Get certificate</em> next to the course.</p>
<?php else: ?>
<?= App\Core\View::partial('emails/_button', ['url' => url('/courses'), 'label' => 'Find your next course']) ?>
<?php endif; ?>
<p style="margin:16px 0 0;font-size:14px;color:#475569">Ready for the next step? Browse <a href="<?= e(url('/jobs')) ?>" style="color:#0F6BA0">jobs</a> or <a href="<?= e(url('/courses')) ?>" style="color:#0F6BA0">more courses</a>.</p>
