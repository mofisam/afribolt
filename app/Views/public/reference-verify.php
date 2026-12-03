<?php /** @var string $code @var ?array $r @var bool $valid */ ?>
<section class="max-w-xl mx-auto px-4 py-14">
  <h1 class="text-3xl font-extrabold">Verify a reference letter</h1>
  <p class="mt-1 text-slate-600">Reference number: <strong><?= e($code) ?></strong></p>
  <?php if ($valid): ?>
    <div class="mt-6 rounded-lg border border-green-300 bg-green-50 p-6" role="status">
      <p class="text-xl font-bold text-green-800">&#10003; This is a genuine AfriBolt reference letter</p>
      <dl class="mt-3 space-y-1"><div><dt class="inline text-slate-600">Issued to: </dt><dd class="inline font-bold"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></dd></div>
        <div><dt class="inline text-slate-600">Issued on: </dt><dd class="inline font-bold"><?= e(local_date($r['reviewed_at'], null, 'j F Y')) ?></dd></div>
        <div><dt class="inline text-slate-600">Issued by: </dt><dd class="inline font-bold">AfriBolt Technologies</dd></div></dl>
      <p class="mt-3 text-sm text-slate-700">Compare these details with the letter you were given. If anything differs, the letter may have been altered.</p>
    </div>
  <?php else: ?>
    <div class="mt-6 rounded-lg border border-red-300 bg-red-50 p-6" role="status"><p class="text-xl font-bold text-red-800">We could not confirm this letter</p>
      <p class="mt-1">There is no valid AfriBolt reference letter with this number. It may be mistyped, withdrawn, or not genuine. Please <a class="underline font-bold" href="<?= e(url('/contact')) ?>">contact us</a> to check.</p></div>
  <?php endif; ?>
</section>
