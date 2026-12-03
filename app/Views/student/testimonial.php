<?php /** @var array $mine @var string $defaultName @var int $max */
$label = ['pending' => 'Waiting for approval', 'published' => 'Published', 'rejected' => 'Not published'];
?>
<div class="max-w-2xl mx-auto">
  <h1 class="text-3xl font-extrabold">Share your feedback</h1>
  <p class="text-slate-600">Tell others what learning with Afribolt has been like. Our team approves each testimonial before it appears on the website.</p>

  <?php if (count($mine) < $max): ?>
  <form method="post" action="<?= e(url('/student/testimonials')) ?>" enctype="multipart/form-data" class="mt-5 bg-white border rounded-lg p-5 space-y-4" novalidate>
    <?= csrf_field() ?>
    <div><label class="label" for="name">Name to show</label><input class="field" id="name" name="name" maxlength="120" value="<?= e(old('name', $defaultName)) ?>" required><?= field_error('name') ?>
      <p class="mt-1 text-sm text-slate-600">We suggest your first name and the first letter of your surname.</p></div>
    <div><label class="label" for="role_line">What did you study or do? (optional)</label><input class="field" id="role_line" name="role_line" maxlength="150" value="<?= e(old('role_line')) ?>" placeholder="e.g. Customer Service Basics graduate"><?= field_error('role_line') ?></div>
    <fieldset><legend class="label">Your rating</legend>
      <div class="flex flex-wrap gap-4"><?php for ($i = 5; $i >= 1; $i--): ?><label class="inline-flex items-center gap-1"><input type="radio" name="rating" value="<?= $i ?>" <?= (string) old('rating', '5') === (string) $i ? 'checked' : '' ?>> <?= $i ?> <span aria-hidden="true">&#9733;</span><span class="sr-only"> star<?= $i > 1 ? 's' : '' ?></span></label><?php endfor; ?></div><?= field_error('rating') ?></fieldset>
    <div><label class="label" for="body">Your feedback</label><textarea class="field" id="body" name="body" rows="6" minlength="20" maxlength="800" required placeholder="What did you learn? How has it helped you?"><?= e(old('body')) ?></textarea><?= field_error('body') ?></div>
    <div><label class="label" for="photo">Your photo (optional, JPG or PNG, up to 1 MB)</label><input class="field" type="file" id="photo" name="photo" accept="image/jpeg,image/png"></div>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="consent" value="1" class="mt-1" required><span>I am happy for Afribolt to publish this feedback, my name<?= '' ?> and my photo (if I add one) on its website.</span></label>
    <button class="btn btn-primary" type="submit">Send my feedback</button>
  </form>
  <?php else: ?><p class="mt-5 rounded-lg border bg-white p-4">You have shared <?= (int) $max ?> testimonials already. Thank you!</p><?php endif; ?>

  <?php if ($mine): ?>
    <h2 class="mt-8 font-bold text-xl">Your feedback</h2>
    <ul class="mt-3 space-y-3"><?php foreach ($mine as $m): ?>
      <li class="bg-white border rounded-lg p-4"><div class="flex flex-wrap justify-between gap-2"><span class="text-volt" aria-label="<?= (int) $m['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $m['rating']) ?></span><span class="badge <?= $m['status'] === 'published' ? 'badge-open' : ($m['status'] === 'rejected' ? 'badge-closed' : '') ?>"><?= e($label[$m['status']]) ?></span></div>
        <p class="mt-1 whitespace-pre-line"><?= e($m['body']) ?></p></li><?php endforeach; ?></ul>
  <?php endif; ?>
</div>
