<?php /** @var array $e @var array $statuses @var array $types @var array $replies @var string $replyTo @var string $meName */ ?>
<div class="max-w-3xl">
  <a class="text-sm underline text-bolt-dark" href="<?= e(url('/admin/enquiries')) ?>">&larr; Enquiries</a>
  <div class="mt-1 flex flex-wrap items-center gap-3"><h1 class="text-3xl font-extrabold"><?= e($e['subject'] ?: $types[$e['enquiry_type']]) ?></h1><span class="badge <?= $e['status'] === 'closed' ? 'badge-closed' : ($e['status'] === 'contacted' ? 'badge-open' : '') ?>"><?= e($statuses[$e['status']]) ?></span></div>
  <p class="text-slate-600"><?= e($types[$e['enquiry_type']]) ?> &middot; received <?= e(local_date($e['created_at'], null, 'j M Y, g:i A')) ?></p>

  <section class="mt-5 bg-white border rounded-lg p-5" aria-labelledby="from-h">
    <h2 id="from-h" class="font-bold text-lg">From</h2>
    <p class="mt-1"><strong><?= e($e['full_name']) ?></strong></p>
    <p><a class="underline text-bolt-dark" title="Opens your own email app" href="mailto:<?= e($e['email']) ?>?subject=<?= rawurlencode('Re: ' . ($e['subject'] ?: 'Your message to Afribolt')) ?>"><?= e($e['email']) ?></a><?= $e['phone'] ? ' &middot; ' . e($e['phone']) : '' ?></p>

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

  <section class="mt-5" aria-labelledby="thread-h">
    <h2 id="thread-h" class="font-bold text-lg">Replies<?= $replies ? ' (' . count($replies) . ')' : '' ?></h2>
    <?php if (!$replies): ?><p class="mt-1 text-slate-600">No reply has been sent yet.</p><?php endif; ?>
    <ul class="mt-2 space-y-3">
      <?php foreach ($replies as $r): ?>
        <li class="bg-white border border-l-4 border-l-bolt rounded-lg p-4">
          <p class="text-sm text-slate-600"><strong class="text-ink"><?= e($r['admin_name']) ?></strong> replied &middot; <?= e(local_date($r['created_at'], null, 'j M Y, g:i A')) ?>
            <?php if ($r['delivery'] === 'sent'): ?><span class="badge badge-open">Email sent</span><?php else: ?><span class="badge">Waiting to send</span><?php endif; ?></p>
          <p class="mt-1 text-sm font-semibold"><?= e($r['subject']) ?></p>
          <p class="mt-2 whitespace-pre-line"><?= e($r['body']) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="mt-5 bg-white border rounded-lg p-5" aria-labelledby="reply-h">
    <h2 id="reply-h" class="font-bold text-lg">Reply to <?= e(explode(' ', trim($e['full_name']))[0]) ?></h2>
    <p class="text-sm text-slate-600">This is emailed to <strong><?= e($e['email']) ?></strong> from Afribolt and signed with your name (<strong><?= e($meName) ?></strong>). If they reply to the email it goes to <strong><?= e($replyTo) ?></strong>.</p>
    <form method="post" action="<?= e(url('/admin/enquiries/' . (int) $e['id'] . '/reply')) ?>" class="mt-3 space-y-3" novalidate>
      <?= csrf_field() ?>
      <div><label class="label" for="subject">Subject</label><input class="field" type="text" id="subject" name="subject" maxlength="200" value="<?= e(old('subject', 'Re: ' . ($e['subject'] ?: 'Your message to Afribolt'))) ?>"></div>
      <div><label class="label" for="body">Your reply</label><textarea class="field" id="body" name="body" rows="8" maxlength="5000" required placeholder="Hi <?= e(explode(' ', trim($e['full_name']))[0]) ?>,"><?= e(old('body')) ?></textarea></div>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="close_after" value="1"> Close this message after sending</label>
      <button class="btn btn-primary" type="submit" onclick="return confirm('Send this reply to <?= e($e['email']) ?> now?')">Send reply</button>
    </form>
  </section>

  <section class="mt-5 bg-white border rounded-lg p-5 flex flex-wrap items-center gap-3" aria-label="Actions">
    <?php foreach ($statuses as $k => $l): if ($k === $e['status']) { continue; } ?>
      <form method="post" action="<?= e(url('/admin/enquiries/' . (int) $e['id'] . '/status')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= e($k) ?>"><button class="btn btn-ghost !py-1.5" type="submit"><?= $k === 'new' ? 'Reopen' : ($k === 'closed' ? 'Close' : 'Mark contacted') ?></button></form>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('/admin/enquiries/' . (int) $e['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this message<?= !empty($e['attachment_stored']) ? ' and its attachment' : '' ?>?')"><?= csrf_field() ?><button class="underline text-red-700 font-bold" type="submit">Delete</button></form>
  </section>
</div>
