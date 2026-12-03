<!--preheader:Your reference letter has been approved and is ready.-->
<h1 style="margin:0 0 14px;font-size:26px;line-height:1.3;color:#0A2540">Your reference letter is ready</h1>
<p style="margin:0 0 16px">Hi <?= e($name) ?>, our team has approved your reference letter for <strong><?= e($purpose) ?></strong>. You can view it, print it, or download it as a PDF.</p>
<?= App\Core\View::partial('emails/_details', ['rows' => ['Reference number' => $code]]) ?>
<?= App\Core\View::partial('emails/_button', ['url' => $link, 'label' => 'View my letter']) ?>
<p style="margin:0;font-size:14px;color:#475569">Anyone can confirm the letter is genuine at <a href="<?= e($verifyLink) ?>" style="color:#0F6BA0"><?= e($verifyLink) ?></a>.</p>
