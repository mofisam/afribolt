<?php /** @var array $r @var array $facts @var array $statuses */
$pending = $r['status'] === 'pending_review';
?>
<div class="max-w-4xl">
  <a class="text-sm underline text-bolt-dark" href="<?= e(url('/admin/references')) ?>">&larr; Reference letters</a>
  <div class="mt-1 flex flex-wrap items-center gap-3"><h1 class="text-3xl font-extrabold"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></h1>
    <span class="badge <?= $r['status'] === 'approved' ? 'badge-open' : ($r['status'] === 'rejected' ? 'badge-closed' : '') ?>"><?= e($statuses[$r['status']]) ?></span></div>
  <p class="text-slate-600"><a class="underline" href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a> &middot; requested <?= e(local_date($r['created_at'], null, 'j M Y')) ?>
    &middot; <?= (int) $r['is_free'] ? 'Free (course student)' : 'Paid ₦' . e(number_format((float) $r['amount'])) . ($r['paid_at'] ? '' : ' (not yet paid)') ?></p>
  <?php if ($r['status'] === 'approved'): ?><p class="mt-2 rounded bg-green-50 border border-green-300 p-3"><strong>Approved by <?= e($r['reviewed_by_name']) ?></strong> on <?= e(local_date($r['reviewed_at'], null, 'j M Y, g:i A')) ?> &middot; <?= e($r['reference_code']) ?> &middot; <a class="underline" target="_blank" rel="noopener" href="<?= e(url('/reference/' . $r['reference_code'])) ?>">public verification page</a></p><?php endif; ?>
  <?php if ($r['status'] === 'rejected' && $r['review_note']): ?><p class="mt-2 rounded bg-red-50 border border-red-300 p-3"><strong>Not approved by <?= e($r['reviewed_by_name']) ?>:</strong> <?= e($r['review_note']) ?></p><?php endif; ?>

  <div class="mt-5 grid md:grid-cols-2 gap-5">
    <section class="bg-white border rounded-lg p-4" aria-labelledby="req-h"><h2 id="req-h" class="font-bold text-lg">The request</h2>
      <dl class="mt-2 text-sm space-y-1"><div><dt class="text-slate-500 inline">Purpose: </dt><dd class="inline font-semibold"><?= e($r['purpose']) ?></dd></div><div><dt class="text-slate-500 inline">Addressed to: </dt><dd class="inline font-semibold"><?= e($r['addressee'] ?: 'Not given') ?></dd></div></dl>
      <?php if ($r['student_notes']): ?><p class="mt-2 text-sm"><strong>Student's notes:</strong><br><span class="whitespace-pre-line"><?= e($r['student_notes']) ?></span></p><?php endif; ?></section>
    <section class="bg-white border rounded-lg p-4" aria-labelledby="rec-h"><h2 id="rec-h" class="font-bold text-lg">What our records show</h2>
      <?php if (!$facts['courses'] && !$facts['cohorts']): ?><p class="mt-2 text-sm text-amber-800">No courses or classes on record. Only approve if you personally know this person.</p><?php endif; ?>
      <ul class="mt-2 text-sm space-y-1">
        <?php foreach ($facts['courses'] as $c): ?><li><strong><?= e($c['title']) ?></strong>: <?= $c['completed_at'] ? 'completed ' . e(local_date($c['completed_at'], null, 'j M Y')) : (int) $c['percent'] . '% complete' ?></li><?php endforeach; ?>
        <?php foreach ($facts['cohorts'] as $h): ?><li><strong><?= e($h['title']) ?></strong> (live, <?= e($h['cohort_name']) ?>): <?= e($h['status']) ?></li><?php endforeach; ?>
      </ul></section>
  </div>

  <section class="mt-5 bg-white border rounded-lg p-5" aria-labelledby="letter-h">
    <h2 id="letter-h" class="font-bold text-lg">The letter</h2>
    <?php if ($pending): ?>
      <p class="text-sm text-slate-600">Check every statement is true. You can edit the text. Leave a blank line between paragraphs and start a line with <code>- </code> for a list item. When you approve, the letter is signed with <strong>your name</strong>.</p>
      <form method="post" class="mt-3 space-y-3">
        <?= csrf_field() ?>
        <textarea class="field font-mono text-sm" name="body" rows="18" maxlength="6000" aria-label="Letter text"><?= e($r['body']) ?></textarea>
        <div><label class="label" for="note">Note to the student (required if you do not approve)</label><input class="field" id="note" name="note" maxlength="500" placeholder="e.g. We have no record of you completing a project with us."></div>
        <div class="flex flex-wrap gap-3">
          <button class="btn btn-primary" type="submit" formaction="<?= e(url('/admin/references/' . (int) $r['id'] . '/decide')) ?>" name="decision" value="approve" onclick="return confirm('Approve and release this letter? It will carry AfriBolt\'s name and your signature.')">Approve &amp; release</button>
          <button class="btn btn-ghost" type="submit" formaction="<?= e(url('/admin/references/' . (int) $r['id'] . '/save')) ?>">Save draft</button>
          <button class="btn btn-ghost !text-red-700" type="submit" formaction="<?= e(url('/admin/references/' . (int) $r['id'] . '/decide')) ?>" name="decision" value="reject" onclick="return confirm('Reject this request and email the student?')">Do not approve</button>
        </div>
      </form>
    <?php else: ?>
      <pre class="mt-2 whitespace-pre-wrap font-sans text-sm bg-slate-50 border rounded p-3"><?= e($r['body']) ?></pre>
      <?php if ($r['status'] === 'approved'): ?>
        <form method="post" action="<?= e(url('/admin/references/' . (int) $r['id'] . '/decide')) ?>" class="mt-3 flex flex-wrap items-end gap-3" onsubmit="return confirm('Withdraw this letter? It will stop verifying as genuine.')"><?= csrf_field() ?><input type="hidden" name="decision" value="reject">
          <div class="grow"><label class="label" for="wn">Withdraw this letter (reason shown to the student)</label><input class="field" id="wn" name="note" maxlength="500" required></div><button class="btn btn-ghost !text-red-700" type="submit">Withdraw</button></form>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>
