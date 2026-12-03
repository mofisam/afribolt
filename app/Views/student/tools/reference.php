<?php /** @var array $offer @var bool $free @var array $mine @var array $labels @var bool $payReady */
$tone = ['approved' => 'badge-open', 'rejected' => 'badge-closed'];
?>
<div class="max-w-3xl mx-auto">
  <a class="text-sm underline text-bolt-dark" href="<?= e(url('/student/tools')) ?>">&larr; Tools</a>
  <h1 class="mt-1 text-3xl font-extrabold">Reference letter</h1>
  <p class="text-slate-700 max-w-prose">Request an official reference letter from Afribolt Technologies. Because the letter carries our name, every request is checked and approved by our team before it is released.</p>

  <?php if (!$offer['open']): ?>
    <div class="mt-5 rounded-lg border border-amber-300 bg-amber-50 p-5" role="status"><p class="font-bold">&#128274; Not available right now</p><p><?= e($offer['reason']) ?></p></div>
  <?php else: ?>
    <div class="mt-5 rounded-lg <?= $free ? 'bg-green-50 border border-green-300' : 'bg-bolt-tint' ?> p-4" role="status">
      <?php if ($free): ?><p><strong class="text-green-800">&#10003; Free for you.</strong> You are registered for a course, so there is nothing to pay.</p>
      <?php else: ?><p><strong class="text-2xl"><?= e($offer['label']) ?></strong> <span class="text-slate-700">one-time fee, paid when you submit the request.</span><br>
        <span class="text-sm text-slate-600">It is free for students registered for a course. <a class="underline" href="<?= e(url('/courses')) ?>">Browse courses</a></span></p><?php endif; ?>
    </div>

    <?php if (!$free && !$payReady): ?><p class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4">Online payment is not switched on yet, so you cannot order right now.</p><?php else: ?>
    <form method="post" action="<?= e(url('/student/tools/reference')) ?>" class="mt-5 bg-white border rounded-lg p-5 space-y-4" novalidate>
      <?= csrf_field() ?>
      <div><label class="label" for="purpose">What is the letter for?</label><input class="field" id="purpose" name="purpose" maxlength="200" value="<?= e(old('purpose')) ?>" placeholder="e.g. a job application as a Customer Service Officer" required><?= field_error('purpose') ?></div>
      <div><label class="label" for="addressee">Who is it addressed to? (optional)</label><input class="field" id="addressee" name="addressee" maxlength="150" value="<?= e(old('addressee')) ?>" placeholder="e.g. The Hiring Manager, Acme Ltd"><?= field_error('addressee') ?></div>
      <div><label class="label" for="student_notes">Anything we should know? (optional, only our team sees this)</label><textarea class="field" id="student_notes" name="student_notes" rows="4" maxlength="1000" placeholder="e.g. projects you completed with us, or how we know you"><?= e(old('student_notes')) ?></textarea><?= field_error('student_notes') ?></div>
      <p class="text-sm text-slate-600">The letter states facts from our records (your courses and progress). It is a record of your time with us, not a guarantee of a job.</p>
      <button class="btn btn-accent" type="submit"><?= $free ? 'Request my letter' : 'Pay ' . e($offer['label']) . ' &amp; request' ?></button>
    </form>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($mine): ?>
    <h2 class="mt-8 font-bold text-xl">My requests</h2>
    <ul class="mt-3 space-y-3">
      <?php foreach ($mine as $m): ?>
        <li class="bg-white border rounded-lg p-4">
          <div class="flex flex-wrap items-start justify-between gap-2"><div><p class="font-bold"><?= e($m['purpose']) ?></p><p class="text-sm text-slate-600">Requested <?= e(local_date($m['created_at'], null, 'j M Y')) ?><?= $m['reference_code'] ? ' &middot; ' . e($m['reference_code']) : '' ?></p></div>
            <span class="badge <?= $tone[$m['status']] ?? '' ?>"><?= e($labels[$m['status']]) ?></span></div>
          <?php if ($m['status'] === 'rejected' && $m['review_note']): ?><p class="mt-2 text-sm rounded bg-slate-50 border p-2"><strong>Note from our team:</strong> <?= e($m['review_note']) ?></p><?php endif; ?>
          <?php if ($m['status'] === 'approved'): ?><div class="mt-3 flex flex-wrap gap-3"><a class="btn btn-primary !py-1.5" href="<?= e(url('/student/tools/reference/' . (int) $m['id'])) ?>">View letter</a><a class="btn btn-ghost !py-1.5" href="<?= e(url('/student/tools/reference/' . (int) $m['id'] . '/pdf')) ?>">Download PDF</a></div><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
