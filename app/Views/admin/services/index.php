<?php /** @var string $tz @var array $cv @var array $cvInput @var array $offer @var array $ref @var array $conv @var array $engines @var array $orders */
$chk = fn($v) => $v === '1' ? 'checked' : '';
$ok = fn($b) => $b ? '<span class="text-green-700 font-bold">Yes</span>' : '<span class="text-red-700 font-bold">No</span>';
$payReady = (string) config('payment.paystack.secret_key', '') !== '';
?>
<div class="max-w-4xl">
  <h1 class="text-3xl font-extrabold">Paid services</h1>
  <p class="text-slate-600">Set the price, how long each purchase lasts, and an end date. Paid services stay switched off until you turn them on.</p>
  <?php if (!$payReady): ?><p class="mt-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm"><strong>Paystack is not set up yet.</strong> Add your Paystack keys in <code>.env</code> or students cannot pay.</p><?php endif; ?>

  <form method="post" action="<?= e(url('/admin/services')) ?>" class="mt-5 space-y-6" novalidate>
    <?= csrf_field() ?>

    <section class="bg-white border rounded-lg p-5" aria-labelledby="cv-h">
      <div class="flex flex-wrap items-center justify-between gap-2"><h2 id="cv-h" class="font-bold text-xl">AI CV revamp <span class="text-sm font-normal text-slate-600">(paid only, for everyone)</span></h2>
        <?php if ($offer['open']): ?><span class="badge badge-open">On sale now</span><?php else: ?><span class="badge badge-closed">Closed</span><?php endif; ?></div>
      <?php if (!$offer['open']): ?><p class="text-sm text-slate-600"><?= e($offer['reason']) ?></p><?php endif; ?>
      <label class="mt-3 flex items-center gap-2"><input type="checkbox" name="cv_enabled" value="1" <?= $chk($cv['enabled']) ?>> <strong>Switch the CV revamp on</strong></label>
      <div class="mt-3 grid sm:grid-cols-2 gap-4">
        <div><label class="label" for="cv_price">Price per CV (&#8358;)</label><input class="field" type="number" min="0" step="1" id="cv_price" name="cv_price" value="<?= e((string) (int) $cv['price']) ?>"></div>
        <div><label class="label" for="cv_valid_days">Each purchase is valid for (days)</label><input class="field" type="number" min="1" max="365" id="cv_valid_days" name="cv_valid_days" value="<?= e($cv['valid_days']) ?>">
          <p class="mt-1 text-sm text-slate-600">How long a student has to use it after paying.</p></div>
        <div><label class="label" for="cv_starts">Sale opens (optional)</label><input class="field" type="datetime-local" id="cv_starts" name="cv_starts" value="<?= e($cvInput['starts']) ?>"></div>
        <div><label class="label" for="cv_ends">Sale ends on (date and time)</label><input class="field" type="datetime-local" id="cv_ends" name="cv_ends" value="<?= e($cvInput['ends']) ?>">
          <label class="mt-1 flex items-center gap-2 text-sm"><input type="checkbox" name="cv_clear_end" value="1"> No end date</label></div>
      </div>
      <p class="mt-2 text-sm text-slate-600">Times are in <strong><?= e($tz) ?></strong>. After the end date nobody can buy it (people who already paid keep their validity period). Students see a countdown while the sale is open.</p>
    </section>

    <section class="bg-white border rounded-lg p-5" aria-labelledby="rf-h">
      <h2 id="rf-h" class="font-bold text-xl">Reference letters <span class="text-sm font-normal text-slate-600">(always approved by an admin first)</span></h2>
      <label class="mt-3 flex items-center gap-2"><input type="checkbox" name="ref_enabled" value="1" <?= $chk($ref['enabled']) ?>> <strong>Accept reference letter requests</strong></label>
      <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="ref_free" value="1" <?= $chk($ref['free_for_learners']) ?>> Free for students registered for a course</label>
      <div class="mt-3 max-w-xs"><label class="label" for="ref_price">Price for everyone else (&#8358;)</label><input class="field" type="number" min="0" step="1" id="ref_price" name="ref_price" value="<?= e((string) (int) $ref['price']) ?>">
        <p class="mt-1 text-sm text-slate-600">0 means only course students can request a letter.</p></div>
    </section>

    <section class="bg-white border rounded-lg p-5" aria-labelledby="cn-h">
      <h2 id="cn-h" class="font-bold text-xl">File converters <span class="text-sm font-normal text-slate-600">(unlocked by a course registration or a paid service)</span></h2>
      <label class="mt-3 flex items-center gap-2"><input type="checkbox" name="conv_enabled" value="1" <?= $chk($conv['enabled']) ?>> <strong>Converters are on</strong></label>
      <div class="mt-3 max-w-xs"><label class="label" for="conv_limit">Conversions per student per day</label><input class="field" type="number" min="1" max="500" id="conv_limit" name="conv_limit" value="<?= e($conv['daily_limit']) ?>"></div>
      <p class="mt-3 text-sm font-semibold">What this server can do</p>
      <ul class="mt-1 text-sm space-y-1">
        <li>Word to PDF with full formatting (LibreOffice): <?= $ok((bool) $engines['libreoffice']) ?> <span class="text-slate-500"><?= $engines['libreoffice'] ? '' : '(without it, a basic text-only converter is used for .docx)' ?></span></li>
        <li>PDF to Word, text extraction (pdftotext): <?= $ok((bool) $engines['pdftotext']) ?> <span class="text-slate-500"><?= $engines['pdftotext'] ? '' : '(without it, the AI reads the PDF instead)' ?></span></li>
        <li>AI available (Anthropic key): <?= $ok($engines['ai']) ?> &nbsp; Word files (zip extension): <?= $ok($engines['zip']) ?> &nbsp; JPEG to GIF (GD): <?= $ok($engines['gd']) ?></li>
      </ul>
    </section>

    <button class="btn btn-primary" type="submit">Save</button>
  </form>

  <section class="mt-8" aria-labelledby="ord-h"><h2 id="ord-h" class="font-bold text-xl">Recent orders</h2>
    <?php if (!$orders): ?><p class="mt-2 text-slate-600">No orders yet.</p><?php else: ?>
    <div class="mt-2 bg-white border rounded-lg overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50 text-left"><tr><th class="p-3">Student</th><th class="p-3">Service</th><th class="p-3">Amount</th><th class="p-3">Status</th><th class="p-3">Paid</th><th class="p-3">Valid until</th></tr></thead><tbody>
      <?php foreach ($orders as $o): ?><tr class="border-t"><td class="p-3"><?= e($o['first_name'] . ' ' . $o['last_name']) ?><br><span class="text-slate-500"><?= e($o['email']) ?></span></td>
        <td class="p-3"><?= $o['service'] === 'cv_revamp' ? 'AI CV revamp' : 'Reference letter' ?></td><td class="p-3"><?= (int) $o['is_free'] ? 'Free' : '₦' . e(number_format((float) $o['amount'])) ?></td>
        <td class="p-3"><?= e($o['status']) ?></td><td class="p-3"><?= $o['paid_at'] ? e(local_date($o['paid_at'], null, 'j M Y')) : '' ?></td><td class="p-3"><?= $o['valid_until'] ? e(local_date($o['valid_until'], null, 'j M Y')) : '' ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></section>
</div>
