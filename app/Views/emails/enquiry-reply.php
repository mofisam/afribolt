<!--preheader:<?= e(mb_strimwidth(preg_replace('/\s+/', ' ', $body), 0, 110, '...')) ?>-->
<p style="margin:0 0 16px">Hi <?= e($name) ?>,</p>
<div style="margin:0 0 20px;font-size:16px;line-height:1.65"><?= nl2br(e($body)) ?></div>
<p style="margin:0 0 24px">Kind regards,<br><strong><?= e($adminName) ?></strong><br>Afribolt Support</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0;border-left:4px solid #cbd5e1;background:#f8fafc"><tr><td style="padding:12px 16px;font-size:14px;line-height:1.55;color:#475569">
  <strong style="color:#334155">Your message<?= !empty($sentOn) ? ' on ' . e($sentOn) : '' ?>:</strong><br><?= nl2br(e(mb_strimwidth((string) $original, 0, 1500, '...'))) ?>
</td></tr></table>
