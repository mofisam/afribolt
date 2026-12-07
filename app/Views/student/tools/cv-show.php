<?php /** @var array $r @var ?array $cv @var bool $expired @var bool $usable @var int $max @var array $offer */
$rid = (int) $r['id']; $st = $r['status'];
?>
<div class="max-w-3xl mx-auto">
  <a class="text-sm underline text-bolt-dark no-print" href="<?= e(url('/student/tools/cv-revamp')) ?>">&larr; My CVs</a>
  <h1 class="mt-1 text-2xl font-extrabold no-print">CV for: <?= e($r['job_title']) ?></h1>

  <?php if ($st === 'awaiting_payment'): ?>
    <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-5" role="status">
      <p class="font-bold">Waiting for your payment</p>
      <p>Your CV and job description are saved. Complete the payment to start. Nothing is processed until you have paid.</p>
      <?php if ($offer['open']): ?><form method="post" action="<?= e(url('/student/tools/cv-revamp/' . $rid . '/pay')) ?>" class="mt-3"><?= csrf_field() ?><button class="btn btn-accent" type="submit">Pay <?= e($offer['label']) ?></button></form>
      <?php else: ?><p class="mt-2 text-sm"><?= e($offer['reason']) ?></p><?php endif; ?>
    </div>

  <?php elseif ($expired): ?>
    <div class="mt-4 rounded-lg border border-red-300 bg-red-50 p-5" role="status"><p class="font-bold">This purchase has expired</p>
      <p>Each purchase is valid for a limited time and this one ran out before the CV was made. Please contact us if you think this is a mistake.</p></div>

  <?php elseif ($st === 'paid' || $st === 'processing'): ?>
    <div class="mt-4 rounded-lg border bg-white p-6 text-center" role="status" aria-live="polite">
      <p class="text-3xl" aria-hidden="true">&#9203;</p>
      <p class="mt-2 font-bold text-lg">Preparing your CV&hellip;</p>
      <p class="text-slate-600">This usually takes under a minute. Please keep this page open.</p>
      <?php if ($st === 'paid' && $usable): ?>
        <form id="gen" method="post" action="<?= e(url('/student/tools/cv-revamp/' . $rid . '/process')) ?>" class="mt-3"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Start now</button></form>
        <script>setTimeout(function(){var f=document.getElementById('gen'); if(f){f.querySelector('button').disabled=true; f.submit();}},700);</script>
      <?php else: ?><p class="mt-3 text-sm text-slate-600">Still working. <a class="underline" href="">Refresh this page</a> in a moment.</p><?php endif; ?>
    </div>

  <?php elseif ($st === 'failed'): ?>
    <div class="mt-4 rounded-lg border border-red-300 bg-red-50 p-5" role="alert"><p class="font-bold">We could not finish your CV this time</p>
      <p>Your payment is safe.<?php if ((int) $r['attempts'] < $max && $usable): ?> You can try again (attempt <?= (int) $r['attempts'] + 1 ?> of <?= (int) $max ?>).<?php endif; ?></p>
      <?php if ((int) $r['attempts'] < $max && $usable): ?><form method="post" action="<?= e(url('/student/tools/cv-revamp/' . $rid . '/process')) ?>" class="mt-3"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Try again</button></form>
      <?php else: ?><p class="mt-2">Please <a class="underline font-bold" href="<?= e(url('/contact')) ?>">contact us</a> and we will sort it out.</p><?php endif; ?></div>

  <?php elseif ($st === 'ready' && $cv): $c = $cv['contact']; ?>
    <div class="mt-4 flex flex-wrap gap-3 no-print">
      <a class="btn btn-primary !py-2" href="<?= e(url('/student/tools/cv-revamp/' . $rid . '/download/docx')) ?>">Download Word (.docx)</a>
      <a class="btn btn-primary !py-2" href="<?= e(url('/student/tools/cv-revamp/' . $rid . '/download/pdf')) ?>">Download PDF</a>
      <button class="btn btn-ghost !py-2" type="button" onclick="window.print()">Print</button>
    </div>
    <p class="mt-3 text-sm text-amber-900 rounded bg-amber-50 border border-amber-200 p-3 no-print"><strong>Please check it.</strong> Read every line and make sure your dates, titles and details are right before you send it to an employer.</p>

    <article class="mt-4 bg-white border rounded-lg p-8 cv-sheet" aria-label="Your revamped CV">
      <h2 class="text-3xl font-extrabold text-ink"><?= e($cv['name']) ?></h2>
      <?php if ($cv['headline'] !== ''): ?><p class="font-semibold"><?= e($cv['headline']) ?></p><?php endif; ?>
      <?php $contact = array_values(array_filter([$c['email'], $c['phone'], $c['location'], ...$c['links']])); if ($contact): ?><p class="text-sm text-slate-600"><?= e(implode('  |  ', $contact)) ?></p><?php endif; ?>
      <?php if ($cv['summary'] !== ''): ?><h3 class="cv-h">Professional summary</h3><p><?= e($cv['summary']) ?></p><?php endif; ?>
      <?php if ($cv['skills']): ?><h3 class="cv-h">Key skills</h3><p><?= e(implode('  |  ', $cv['skills'])) ?></p><?php endif; ?>
      <?php if ($cv['experience']): ?><h3 class="cv-h">Work experience</h3>
        <?php foreach ($cv['experience'] as $e): ?><div class="mb-3"><p><strong><?= e(trim($e['title'] . ($e['title'] !== '' && $e['company'] !== '' ? ', ' : '') . $e['company'])) ?></strong> <span class="text-sm text-slate-500"><?= e(trim($e['dates'] . ($e['location'] !== '' ? '  ' . $e['location'] : ''))) ?></span></p>
          <ul class="list-disc pl-5 mt-1 space-y-0.5"><?php foreach ($e['bullets'] as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul></div><?php endforeach; ?><?php endif; ?>
      <?php if ($cv['education']): ?><h3 class="cv-h">Education</h3><?php foreach ($cv['education'] as $e): ?><p><strong><?= e($e['qualification']) ?></strong> <?= e($e['institution']) ?> <span class="text-sm text-slate-500"><?= e($e['dates']) ?></span><?= $e['details'] !== '' ? '<br><span class="text-sm">' . e($e['details']) . '</span>' : '' ?></p><?php endforeach; ?><?php endif; ?>
      <?php if ($cv['certifications']): ?><h3 class="cv-h">Certifications</h3><ul class="list-disc pl-5"><?php foreach ($cv['certifications'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($cv['projects']): ?><h3 class="cv-h">Projects</h3><?php foreach ($cv['projects'] as $p): ?><p><strong><?= e($p['name']) ?></strong> <?= e($p['details']) ?></p><?php endforeach; ?><?php endif; ?>
      <?php if ($cv['languages']): ?><h3 class="cv-h">Languages</h3><p><?= e(implode('  |  ', $cv['languages'])) ?></p><?php endif; ?>
    </article>

    <?php $m = $cv['match']; if ($m['strengths'] || $m['gaps'] || $m['suggestions']): ?>
    <section class="mt-5 bg-white border rounded-lg p-5 no-print" aria-labelledby="m-h"><h2 id="m-h" class="font-bold text-xl">How you match this job</h2>
      <?php foreach (['strengths' => 'Your strengths for this job', 'gaps' => 'What the job asks for that your CV does not show', 'suggestions' => 'Tips to improve'] as $k => $title): if (!$m[$k]) { continue; } ?>
        <h3 class="mt-3 font-semibold"><?= e($title) ?></h3><ul class="list-disc pl-5 mt-1 space-y-0.5"><?php foreach ($m[$k] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul>
      <?php endforeach; ?></section>
    <?php endif; ?>
  <?php endif; ?>
</div>
<style>@media print { header, nav, footer, .no-print, .btab { display: none !important; } .cv-sheet { border: 0 !important; padding: 0 !important; } body { background: #fff !important; } } .cv-h { margin: 1.1rem 0 .4rem; padding-bottom: .15rem; border-bottom: 2px solid #1B8CCB; font-size: 1.05rem; font-weight: 800; color: #0A2540; }</style>
