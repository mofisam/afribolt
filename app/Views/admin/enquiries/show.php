<?php /** @var array $e @var array $statuses @var array $types */ ?>
<div class="max-w-3xl">
  <a class="text-sm underline text-bolt-dark" href="<?= e(url('/admin/enquiries')) ?>">&larr; Enquiries</a>
  <div class="mt-1 flex flex-wrap items-center gap-3"><h1 class="text-3xl font-extrabold"><?= e($e['subject'] ?: $types[$e['enquiry_type']]) ?></h1><span class="badge <?= $e['status'] === 'closed' ? 'badge-closed' : ($e['status'] === 'contacted' ? 'badge-open' : '') ?>"><?= e($statuses[$e['status']]) ?></span></div>
  <p class="text-slate-600"><?= e($types[$e['enquiry_type']]) ?> &middot; received <?= e(local_date($e['created_at'], null, 'j M Y, g:i A')) ?></p>

  <section class="mt-5 bg-white border rounded-lg p-5" aria-labelledby="from-h">
    <h2 id="from-h" class="font-bold text-lg">From</h2>
    <p class="mt-1"><strong><?= e($e['full_name']) ?></strong></p>
    <p><a class="underline text-bolt-dark" href="mailto:<?= e($e['email']) ?>?subject=<?= rawurlencode('Re: ' . ($e['subject'] ?: 'Your message to Afribolt')) ?>"><?= e($e['email']) ?></a><?= $e['phone'] ? ' &middot; ' . e($e['phone']) : '' ?></p>
    <a class="btn btn-primary mt-3 !py-2" href="mailto:<?= e($e['email']) ?>?subject=<?= rawurlencode('Re: ' . ($e['subject'] ?: 'Your message to Afribolt')) ?>">Reply by email</a>
  </section>

  <section class="mt-5 bg-white border rounded-lg p-5" aria-labelledby="msg-h">
    <h2 id="msg-h" class="font-bold text-lg">Message</h2>
    <p class="mt-2 whitespace-pre-line"><?= e($e['message']) ?></p>
    <?php if (!empty($e['attachment_stored'])): ?>
      <div class="mt-4 rounded-lg bg-bolt-tint p-3 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm"><strong>&#128206; <?= e($e['attachment_name']) ?></strong><br><span class="text-slate-600"><?= e(number_format(($e['attachment_size'] ?? 0) / 1024)) ?> KB</span></p>
        <a class="btn btn-ghost !py-1.5" href="<?= e(url('/admin/enquiries/' . (int) $e['id'] . '/attachment')) ?>">Download</a>
      </div>
      <p class="mt-1 text-xs text-slate-500">Files come from the public. Open them with care. Downloads are recorded in the audit log.</p>
    <?php endif; ?>
  </section>

  <section class="mt-5 bg-white border rounded-lg p-5 flex flex-wrap items-center gap-3" aria-label="Actions">
    <?php foreach ($statuses as $k => $l): if ($k === $e['status']) { continue; } ?>
      <form method="post" action="<?= e(url('/admin/enquiries/' . (int) $e['id'] . '/status')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= e($k) ?>"><button class="btn btn-ghost !py-1.5" type="submit"><?= $k === 'new' ? 'Reopen' : ($k === 'closed' ? 'Close' : 'Mark contacted') ?></button></form>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('/admin/enquiries/' . (int) $e['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this message<?= !empty($e['attachment_stored']) ? ' and its attachment' : '' ?>?')"><?= csrf_field() ?><button class="underline text-red-700 font-bold" type="submit">Delete</button></form>
  </section>
</div>
