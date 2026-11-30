<!--preheader:<?= (int) $percent > 0 ? 'You are ' . (int) $percent . '% through ' . e($course) . '. Pick up where you left off.' : 'Your course is ready when you are.' ?>-->
<h1 style="margin:0 0 14px;font-size:26px;line-height:1.3;color:#0A2540"><?= (int) $percent > 0 ? 'Pick up where you left off' : 'Ready to start?' ?></h1>
<p style="margin:0 0 16px">Hi <?= e($name) ?>, <?= (int) $percent > 0 ? 'you have not been back to <strong>' . e($course) . '</strong> for a couple of days. You are already <strong>' . (int) $percent . '% of the way through</strong>, so keep the momentum going.' : 'you signed up for <strong>' . e($course) . '</strong> but have not started yet. The first lesson takes just a few minutes.' ?></p>
<?php if (!empty($lessonTitle)): ?>
<?= App\Core\View::partial('emails/_details', ['rows' => ['Up next' => $lessonTitle]]) ?>
<?php endif; ?>
<?= App\Core\View::partial('emails/_button', ['url' => $link, 'label' => (int) $percent > 0 ? 'Continue learning' : 'Start the course']) ?>
<p style="margin:0;font-size:13px;color:#475569">Short on time? Even one lesson counts. You can switch these reminders off any time in your <a href="<?= e(url('/student/profile')) ?>" style="color:#0F6BA0">profile</a>.</p>
