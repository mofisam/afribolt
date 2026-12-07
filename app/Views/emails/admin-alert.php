<!--preheader:<?= e($subject) ?>-->
<h1 style="margin:0 0 14px;font-size:24px;color:#0A2540"><?= e($subject) ?></h1>
<p>Hi <?= e($name) ?>,</p>
<p><?= e($message) ?></p>
<?= App\Core\View::partial('emails/_button', ['url' => $link, 'label' => 'Open in admin']) ?>
