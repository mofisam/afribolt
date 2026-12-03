<?php /** @var array $offer @var bool $payReady @var array $mine */
$label = ['awaiting_payment' => 'Waiting for payment', 'paid' => 'Paid, preparing', 'processing' => 'Preparing', 'ready' => 'Ready', 'failed' => 'Needs a retry'];
?>
<div class="max-w-3xl mx-auto">
  <a class="text-sm underline text-bolt-dark" href="<?= e(url('/student/tools')) ?>">&larr; Tools</a>
  <h1 class="mt-1 text-3xl font-extrabold">AI CV revamp</h1>
  <p class="text-slate-700 max-w-prose">Upload your CV and paste the job you are applying for. Our AI rewrites and formats your CV professionally to match that job, using only what is already in your CV. You get a Word file and a PDF.</p>

  <?php if (!$offer['open']): ?>
    <div class="mt-5 rounded-lg border border-amber-300 bg-amber-50 p-5" role="status"><p class="font-bold">&#128274; Not available right now</p><p><?= e($offer['reason']) ?></p></div>
  <?php else: ?>
    <div class="mt-5 rounded-lg bg-bolt-tint p-4 flex flex-wrap items-center justify-between gap-3">
      <p><strong class="text-2xl"><?= e($offer['label']) ?></strong> <span class="text-slate-700">per CV, paid once</span><br>
        <span class="text-sm text-slate-600">After you pay you have <?= (int) $offer['valid_days'] ?> day<?= (int) $offer['valid_days'] === 1 ? '' : 's' ?> to use it.</span></p>
      <?php if ($offer['ends_iso']): ?><p class="cd-box"><span>Offer ends in</span> <strong class="cd" data-countdown="<?= e($offer['ends_iso']) ?>"><?= e($offer['ends_label']) ?></strong></p><?php endif; ?>
    </div>

    <?php if (!$payReady): ?><p class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4">Online payment is not switched on yet, so you cannot order right now.</p><?php else: ?>
    <form method="post" action="<?= e(url('/student/tools/cv-revamp')) ?>" enctype="multipart/form-data" class="mt-5 bg-white border rounded-lg p-5 space-y-4" novalidate>
      <?= csrf_field() ?>
      <div><label class="label" for="cv">Your current CV (PDF or Word .docx, up to 4 MB)</label><input class="field" type="file" id="cv" name="cv" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required></div>
      <div><label class="label" for="job_title">Job you are applying for</label><input class="field" id="job_title" name="job_title" maxlength="150" value="<?= e(old('job_title')) ?>" placeholder="e.g. Customer Success Officer" required><?= field_error('job_title') ?></div>
      <div><label class="label" for="job_description">Paste the job description</label><textarea class="field" id="job_description" name="job_description" rows="9" maxlength="8000" required placeholder="Paste the full job advert here (at least a few lines)&hellip;"><?= e(old('job_description')) ?></textarea><?= field_error('job_description') ?></div>
      <div class="rounded-lg bg-slate-50 border p-3 text-sm text-slate-700">
        <p><strong>Good to know</strong></p>
        <ul class="list-disc pl-5 mt-1 space-y-1"><li>We never invent experience, qualifications or skills. If the job asks for something your CV does not show, we tell you instead of adding it.</li><li>Please read your new CV carefully before you send it to anyone.</li><li>Your uploaded CV is deleted as soon as the new one is made. We do not use your CV to train anything.</li></ul>
      </div>
      <button class="btn btn-accent" type="submit">Pay <?= e($offer['label']) ?> &amp; revamp my CV</button>
    </form>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($mine): ?>
    <h2 class="mt-8 font-bold text-xl">My CVs</h2>
    <ul class="mt-3 space-y-2">
      <?php foreach ($mine as $m): ?>
        <li class="bg-white border rounded-lg p-3 flex flex-wrap items-center justify-between gap-2"><span><strong><?= e($m['job_title']) ?></strong><br><span class="text-sm text-slate-600"><?= e(local_date($m['created_at'], null, 'j M Y')) ?> &middot; <?= e($label[$m['status']] ?? $m['status']) ?></span></span>
          <a class="btn btn-ghost !py-1.5" href="<?= e(url('/student/tools/cv-revamp/' . (int) $m['id'])) ?>">Open</a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
<script src="<?= e(asset('js/countdown.js')) ?>" defer></script>
