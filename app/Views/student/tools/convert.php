<?php /** @var bool $on @var bool $unlocked @var int $left @var int $limit @var array $kinds @var array $engines @var array $cv */
$meta = [
  'word-to-pdf' => ['Word to PDF', 'Turn a Word document into a PDF.', '.docx,.doc', $engines['libreoffice'] ? 'Keeps your formatting.' : 'Basic mode: keeps the text and headings, but not images, tables or fancy layouts. Use a .docx file.'],
  'pdf-to-word' => ['PDF to Word', 'Turn a PDF into an editable Word file.', '.pdf', 'Keeps the text. Images and exact layout are not kept.' . ((!$engines['pdftotext'] && !$engines['ai']) ? ' Scanned PDFs may not work.' : '')],
  'jpg-to-gif'  => ['JPEG to GIF', 'Turn a JPEG photo into a GIF image.', '.jpg,.jpeg', $engines['gd'] ? 'GIF has only 256 colours, so photos can look less smooth.' : 'Not available on this server right now.'],
];
?>
<div class="max-w-4xl mx-auto">
  <a class="text-sm underline text-bolt-dark" href="<?= e(url('/student/tools')) ?>">&larr; Tools</a>
  <h1 class="mt-1 text-3xl font-extrabold">File converters</h1>
  <p class="text-slate-600">Files up to 5 MB. We delete your file as soon as the conversion is finished.</p>

  <?php if (!$on): ?>
    <p class="mt-6 rounded-lg border border-amber-300 bg-amber-50 p-4">The converters are switched off right now. Please check back later.</p>
  <?php elseif (!$unlocked): ?>
    <div class="mt-6 rounded-lg border border-amber-300 bg-amber-50 p-5" role="status">
      <p class="font-bold text-lg">&#128274; The converters are locked</p>
      <p class="mt-1">They unlock when you register for a course, or when you pay for one of our services (such as the AI CV revamp).</p>
      <div class="mt-3 flex flex-wrap gap-3"><a class="btn btn-primary !py-2" href="<?= e(url('/courses')) ?>">Browse courses</a><?php if ($cv['open']): ?><a class="btn btn-ghost !py-2" href="<?= e(url('/student/tools/cv-revamp')) ?>">Get a CV revamp (<?= e($cv['label']) ?>)</a><?php endif; ?></div>
    </div>
  <?php else: ?>
    <p class="mt-4 text-sm text-slate-600"><strong><?= (int) $left ?></strong> of <?= (int) $limit ?> conversions left today.</p>
    <div class="mt-4 grid md:grid-cols-3 gap-5">
      <?php foreach ($meta as $kind => [$name, $desc, $accept, $note]): ?>
        <form method="post" action="<?= e(url('/student/tools/convert/' . $kind)) ?>" enctype="multipart/form-data" class="bg-white border rounded-lg p-5 flex flex-col gap-3">
          <?= csrf_field() ?>
          <h2 class="font-bold text-xl"><?= e($name) ?></h2>
          <p class="text-slate-700"><?= e($desc) ?></p>
          <div><label class="label" for="f-<?= e($kind) ?>">Choose file</label><input class="field" type="file" id="f-<?= e($kind) ?>" name="file" accept="<?= e($accept) ?>" required <?= $left <= 0 ? 'disabled' : '' ?>></div>
          <p class="text-sm text-slate-600 flex-1"><?= e($note) ?></p>
          <button class="btn btn-primary" type="submit" <?= $left <= 0 ? 'disabled' : '' ?>>Convert and download</button>
        </form>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
