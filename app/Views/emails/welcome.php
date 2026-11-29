<?php
// Wording comes from Admin > Email templates > Welcome email (falls back to the built-in text).
$t = \App\Services\EmailTemplateService::parts('welcome', ['first_name' => $name ?? '', 'last_name' => $lastName ?? '']);
?>
<!--preheader:<?= e($t['preheader']) ?>-->
<h1 style="margin:0 0 14px;font-size:26px;line-height:1.3;color:#0A2540"><?= e($t['heading']) ?></h1>
<?= $t['body_html'] ?>
<?php if ($t['button_label'] !== '' && $t['button_url'] !== ''): ?>
<?= App\Core\View::partial('emails/_button', ['url' => $t['button_url'], 'label' => $t['button_label']]) ?>
<?php endif; ?>
