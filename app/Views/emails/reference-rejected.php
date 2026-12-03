<!--preheader:An update on your reference letter request.-->
<h1 style="margin:0 0 14px;font-size:26px;line-height:1.3;color:#0A2540">An update on your reference letter</h1>
<p style="margin:0 0 16px">Hi <?= e($name) ?>, we reviewed your reference letter request for <strong><?= e($purpose) ?></strong> and could not approve it this time.</p>
<?php if (!empty($note)): ?><?= App\Core\View::partial('emails/_details', ['rows' => ['Note from our team' => $note]]) ?><?php endif; ?>
<?= App\Core\View::partial('emails/_button', ['url' => url('/contact'), 'label' => 'Contact us']) ?>
<?php if (!empty($paid)): ?><p style="margin:0;font-size:14px;color:#475569">You paid for this request, so we will arrange a refund. If you do not hear from us soon, please get in touch.</p><?php endif; ?>
