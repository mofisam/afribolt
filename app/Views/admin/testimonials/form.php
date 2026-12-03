<?php /** @var array $t @var string $action */
$v = fn(string $k, $d = '') => old($k, $t[$k] ?? $d);
$isEdit = !empty($t['id']);
?>
<div class="max-w-2xl">
  <a class="text-sm underline text-bolt-dark" href="<?= e(url('/admin/testimonials')) ?>">&larr; Testimonials</a>
  <h1 class="mt-1 text-3xl font-extrabold"><?= $isEdit ? 'Edit testimonial' : 'Add a testimonial' ?></h1>
  <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="mt-5 bg-white border rounded-lg p-5 grid sm:grid-cols-2 gap-4" novalidate>
    <?= csrf_field() ?>
    <div><label class="label" for="name">Name</label><input class="field" id="name" name="name" maxlength="120" value="<?= e($v('name')) ?>" required><?= field_error('name') ?></div>
    <div><label class="label" for="role_line">Course or role (optional)</label><input class="field" id="role_line" name="role_line" maxlength="150" value="<?= e($v('role_line')) ?>"><?= field_error('role_line') ?></div>
    <div class="sm:col-span-2"><label class="label" for="body">Testimonial</label><textarea class="field" id="body" name="body" rows="6" maxlength="800" required><?= e($v('body')) ?></textarea><?= field_error('body') ?></div>
    <div><label class="label" for="rating">Rating</label><select class="field" id="rating" name="rating"><option value="">No rating</option><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= (string) $v('rating', '5') === (string) $i ? 'selected' : '' ?>><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select></div>
    <div><label class="label" for="display_order">Order (smaller shows first)</label><input class="field" type="number" id="display_order" name="display_order" value="<?= e($v('display_order', '0')) ?>"></div>
    <div><label class="label" for="status">Show on the website?</label><select class="field" id="status" name="status"><?php foreach (['published' => 'Yes, published', 'pending' => 'Waiting', 'rejected' => 'No, hidden'] as $k => $l): ?><option value="<?= $k ?>" <?= $v('status', 'published') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <div><label class="label" for="photo">Photo (optional, JPG or PNG, up to 1 MB)</label><input class="field" type="file" id="photo" name="photo" accept="image/jpeg,image/png">
      <?php if (!empty($t['photo_url'])): ?><label class="mt-1 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_photo" value="1"> Remove the current photo</label><?php endif; ?></div>
    <div class="sm:col-span-2 flex flex-wrap gap-3"><button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save' : 'Add testimonial' ?></button><a class="btn btn-ghost" href="<?= e(url('/admin/testimonials')) ?>">Cancel</a></div>
  </form>
</div>
