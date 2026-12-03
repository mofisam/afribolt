<?php /** @var array $cv @var array $ref @var bool $convOn @var bool $convUnlocked @var bool $hasCourse */ ?>
<div class="max-w-4xl mx-auto">
  <h1 class="text-3xl font-extrabold">Tools</h1>
  <p class="text-slate-600">Helpful extras for your learning and your job search.</p>

  <div class="mt-6 grid md:grid-cols-3 gap-5">
    <section class="bg-white border rounded-lg p-5 flex flex-col" aria-labelledby="t-cv">
      <p class="text-3xl" aria-hidden="true">&#128196;</p>
      <h2 id="t-cv" class="mt-2 font-bold text-xl">AI CV revamp</h2>
      <p class="mt-1 text-slate-700 flex-1">Upload your CV and a job description. We rewrite and format your CV professionally to match that job, without inventing anything.</p>
      <?php if ($cv['open']): ?>
        <p class="mt-3"><span class="badge">Paid service</span> <strong><?= e($cv['label']) ?></strong> per CV</p>
        <?php if ($cv['ends_label']): ?><p class="text-sm text-amber-800">Offer ends <?= e($cv['ends_label']) ?></p><?php endif; ?>
        <a class="btn btn-accent mt-3" href="<?= e(url('/student/tools/cv-revamp')) ?>">Revamp my CV</a>
      <?php else: ?>
        <p class="mt-3 text-sm text-slate-600"><span class="badge">Locked</span> <?= e($cv['reason']) ?></p>
      <?php endif; ?>
    </section>

    <section class="bg-white border rounded-lg p-5 flex flex-col" aria-labelledby="t-ref">
      <p class="text-3xl" aria-hidden="true">&#9993;&#65039;</p>
      <h2 id="t-ref" class="mt-2 font-bold text-xl">Reference letter</h2>
      <p class="mt-1 text-slate-700 flex-1">Request an official reference letter from Afribolt. Every letter is checked and approved by our team before it is released.</p>
      <?php if ($ref['open']): ?>
        <p class="mt-3"><?php if ($hasCourse && $ref['free_for_learners']): ?><span class="badge badge-open">Free for course students</span> <strong>That is you</strong><?php else: ?><span class="badge">Paid service</span> <strong><?= e($ref['label']) ?></strong><?php endif; ?></p>
        <a class="btn btn-accent mt-3" href="<?= e(url('/student/tools/reference')) ?>">Request a letter</a>
      <?php else: ?>
        <p class="mt-3 text-sm text-slate-600"><span class="badge">Locked</span> <?= e($ref['reason']) ?></p>
      <?php endif; ?>
    </section>

    <section class="bg-white border rounded-lg p-5 flex flex-col" aria-labelledby="t-conv">
      <p class="text-3xl" aria-hidden="true">&#128260;</p>
      <h2 id="t-conv" class="mt-2 font-bold text-xl">File converters</h2>
      <p class="mt-1 text-slate-700 flex-1">PDF to Word, Word to PDF, and JPEG to GIF. Your files are deleted as soon as the conversion is done.</p>
      <?php if (!$convOn): ?>
        <p class="mt-3 text-sm text-slate-600"><span class="badge">Switched off</span> The converters are not available right now.</p>
      <?php elseif ($convUnlocked): ?>
        <p class="mt-3"><span class="badge badge-open">Unlocked</span></p>
        <a class="btn btn-accent mt-3" href="<?= e(url('/student/tools/convert')) ?>">Open converters</a>
      <?php else: ?>
        <p class="mt-3 text-sm text-slate-600"><span class="badge">Locked</span> Register for a course or pay for a service to unlock.</p>
        <a class="btn btn-ghost mt-3" href="<?= e(url('/courses')) ?>">Browse courses</a>
      <?php endif; ?>
    </section>
  </div>
</div>
