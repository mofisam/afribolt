<?php /** @var array $r @var array $student */ ?>
<div class="max-w-3xl mx-auto">
  <a class="text-sm underline text-bolt-dark no-print" href="<?= e(url('/student/tools/reference')) ?>">&larr; My requests</a>
  <div class="mt-2 flex flex-wrap gap-3 no-print">
    <a class="btn btn-primary !py-2" href="<?= e(url('/student/tools/reference/' . (int) $r['id'] . '/pdf')) ?>">Download PDF</a>
    <button class="btn btn-ghost !py-2" type="button" onclick="window.print()">Print</button>
  </div>
  <article class="mt-4 bg-white border rounded-lg p-10 letter-sheet" aria-label="Reference letter">
    <header class="border-b-2 border-bolt pb-3 mb-6"><p class="text-2xl font-extrabold text-ink">AfriBolt Technologies</p><p class="text-sm text-slate-600">Learn it. Build it. Get hired.</p></header>
    <p class="text-sm text-slate-600"><?= e(local_date($r['reviewed_at'], null, 'j F Y')) ?><br>Reference no: <strong><?= e($r['reference_code']) ?></strong></p>
    <div class="mt-5 space-y-4 leading-relaxed">
      <?php foreach (preg_split('/\n{2,}/', trim($r['body'])) as $para): $lines = preg_split('/\R/', trim($para)); ?>
        <div>
          <?php foreach ($lines as $line): $line = rtrim($line); if ($line === '') { continue; } ?>
            <?php if (str_starts_with($line, '- ')): ?><p class="pl-5 relative"><span class="absolute left-1">&bull;</span><?= e(substr($line, 2)) ?></p><?php else: ?><p><?= e($line) ?></p><?php endif; ?>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="mt-10"><p class="font-bold"><?= e($r['reviewed_by_name']) ?></p><p class="text-sm text-slate-600">Authorised signatory, AfriBolt Technologies</p></div>
    <p class="mt-8 pt-3 border-t text-xs text-slate-500">Verify this letter at <?= e(url('/reference/' . $r['reference_code'])) ?></p>
  </article>
</div>
<style>@media print { header, nav, footer, .no-print, .btab { display: none !important; } .letter-sheet { border: 0 !important; padding: 0 !important; } body { background: #fff !important; } }</style>
