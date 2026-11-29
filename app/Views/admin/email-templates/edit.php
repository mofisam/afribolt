<?php /** @var string $code @var array $meta @var array $tpl @var bool $custom @var array $placeholders @var string $adminEmail */
$v = fn(string $k) => old($k, $tpl[$k] ?? '');
?>
<div class="max-w-4xl">
  <a class="text-sm underline text-bolt-dark" href="<?= e(url('/admin/email-templates')) ?>">&larr; Email templates</a>
  <div class="mt-1 flex flex-wrap items-center gap-3"><h1 class="text-3xl font-extrabold"><?= e($meta['name']) ?></h1><span class="badge <?= $custom ? 'badge-open' : '' ?>"><?= $custom ? 'Customised' : 'Default wording' ?></span></div>
  <p class="text-slate-600"><?= e($meta['description']) ?> The wording below goes inside the standard Afribolt email design (logo, colours, footer).</p>

  <div class="mt-5 grid lg:grid-cols-[1fr_16rem] gap-6 items-start">
    <form id="tpl-form" method="post" action="<?= e(url('/admin/email-templates/' . $code)) ?>" class="bg-white border rounded-lg p-5 space-y-4" novalidate>
      <?= csrf_field() ?>
      <div><label class="label" for="subject">Email subject</label><input class="field" type="text" id="subject" name="subject" value="<?= e($v('subject')) ?>" maxlength="150" required>
        <p class="mt-1 text-sm text-slate-600">What people see in their inbox list.</p></div>
      <div><label class="label" for="heading">Heading</label><input class="field" type="text" id="heading" name="heading" value="<?= e($v('heading')) ?>" maxlength="150" required>
        <p class="mt-1 text-sm text-slate-600">The big title at the top of the email.</p></div>
      <div><label class="label" for="body">Message</label><textarea class="field" id="body" name="body" rows="12" maxlength="5000" required><?= e($v('body')) ?></textarea>
        <p class="mt-1 text-sm text-slate-600">Leave a blank line between paragraphs. Start a line with <code>- </code> for bullets or <code>1. </code> for numbers. Use <code>**bold**</code> and <code>[link text](https://example.com)</code>.</p></div>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="label" for="button_label">Button text (optional)</label><input class="field" type="text" id="button_label" name="button_label" value="<?= e($v('button_label')) ?>" maxlength="40"></div>
        <div><label class="label" for="button_url">Button link</label><input class="field" type="text" id="button_url" name="button_url" value="<?= e($v('button_url')) ?>" maxlength="300" placeholder="{courses_link} or https://..."></div>
      </div>
      <p class="text-sm text-slate-600">No button text or no link means no button is shown.</p>

      <div class="rounded-lg bg-bolt-tint p-4">
        <label class="label" for="test_email">Send a test to</label>
        <div class="flex flex-wrap gap-2"><input class="field max-w-xs" type="email" id="test_email" name="test_email" value="<?= e(old('test_email', $adminEmail)) ?>">
          <button class="btn btn-ghost !py-2" type="submit" formaction="<?= e(url('/admin/email-templates/' . $code . '/test')) ?>">Send test email</button></div>
        <p class="mt-1 text-sm text-slate-600">Uses the wording above, even if you have not saved it yet.</p>
      </div>

      <div class="flex flex-wrap gap-3">
        <button class="btn btn-primary" type="submit">Save</button>
        <button class="btn btn-ghost" type="submit" formaction="<?= e(url('/admin/email-templates/' . $code . '/preview')) ?>" formtarget="_blank">Preview in a new tab</button>
      </div>
    </form>

    <aside class="bg-white border rounded-lg p-4 text-sm" aria-labelledby="ph-h">
      <h2 id="ph-h" class="font-bold">Placeholders</h2>
      <p class="text-slate-600">Type these in the subject, heading, message or button link. Each is replaced for every person. Press one to insert it where your cursor is.</p>
      <ul class="mt-3 space-y-2">
        <?php foreach ($placeholders as $ph => $what): ?>
          <li><button type="button" class="font-mono text-bolt-dark underline" data-ph="<?= e($ph) ?>"><?= e($ph) ?></button><br><span class="text-slate-600"><?= e($what) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($custom): ?>
        <form method="post" action="<?= e(url('/admin/email-templates/' . $code . '/reset')) ?>" class="mt-5 pt-4 border-t" onsubmit="return confirm('Throw away your wording and go back to the default?')"><?= csrf_field() ?>
          <button class="underline text-red-700 font-bold" type="submit">Reset to default wording</button></form>
      <?php endif; ?>
    </aside>
  </div>
</div>
<script>
(function () {
  var form = document.getElementById('tpl-form'), last = document.getElementById('body');
  form.querySelectorAll('input[type=text], textarea').forEach(function (el) { el.addEventListener('focus', function () { last = el; }); });
  document.querySelectorAll('[data-ph]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.getAttribute('data-ph'), s = last.selectionStart || 0, e = last.selectionEnd || 0;
      last.value = last.value.slice(0, s) + t + last.value.slice(e);
      last.focus(); last.selectionStart = last.selectionEnd = s + t.length;
    });
  });
})();
</script>
