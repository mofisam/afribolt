<?php
/** The AfriBolt wordmark. $width in px. Lightweight PNG (replaces the old square JPEG that had to be cropped with CSS). */
$w = (int) ($width ?? 150);
?>
<img src="<?= e(asset('img/logo-wordmark.png')) ?>" alt="AfriBolt Technologies" width="<?= $w ?>" height="<?= (int) round($w * 186 / 560) ?>" decoding="async" style="display:inline-block;vertical-align:middle;max-width:100%;height:auto">
