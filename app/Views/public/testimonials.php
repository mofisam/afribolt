<?php /** @var array $items */ ?>
<section class="bg-ink text-white">
  <div class="max-w-5xl mx-auto px-4 py-14 text-center">
    <p class="font-bold text-volt">Testimonials</p>
    <h1 class="mt-2 text-4xl md:text-5xl font-extrabold">What our students say</h1>
    <p class="mt-3 text-lg text-slate-200 max-w-2xl mx-auto">Real feedback from people learning and building their careers with Afribolt.</p>
    <a class="btn btn-accent mt-6" href="<?= e(url('/student/testimonials')) ?>">Share your experience</a>
  </div>
</section>
<section class="max-w-6xl mx-auto px-4 py-12" aria-label="Testimonials">
  <?php if (!$items): ?>
    <p class="text-center text-slate-600">Testimonials will appear here soon. Studying with us? <a class="underline text-bolt-dark font-bold" href="<?= e(url('/student/testimonials')) ?>">Be the first to share your story</a>.</p>
  <?php else: ?>
    <ul class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($items as $t): $initials = mb_strtoupper(mb_substr($t['name'], 0, 1)); ?>
        <li class="bg-white border border-slate-200 rounded-lg p-6 flex flex-col">
          <?php if ($t['rating']): ?><p class="text-volt text-xl tracking-wide" role="img" aria-label="<?= (int) $t['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $t['rating']) ?><span class="text-slate-300"><?= str_repeat('★', 5 - (int) $t['rating']) ?></span></p><?php endif; ?>
          <blockquote class="mt-2 flex-1 text-slate-800 leading-relaxed whitespace-pre-line">&ldquo;<?= e($t['body']) ?>&rdquo;</blockquote>
          <figcaption class="mt-5 flex items-center gap-3">
            <?php if ($t['photo_url']): ?><img class="w-12 h-12 rounded-full object-cover" src="<?= e(asset($t['photo_url'])) ?>" alt="" width="48" height="48" loading="lazy">
            <?php else: ?><span class="w-12 h-12 rounded-full bg-bolt text-white font-bold grid place-items-center" aria-hidden="true"><?= e($initials) ?></span><?php endif; ?>
            <span><span class="block font-bold"><?= e($t['name']) ?></span><?php if ($t['role_line']): ?><span class="block text-sm text-slate-600"><?= e($t['role_line']) ?></span><?php endif; ?></span>
          </figcaption>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
