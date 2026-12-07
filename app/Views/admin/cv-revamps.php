<?php /** @var array $rows */ ?>
<h1 class="text-3xl font-extrabold">CV revamps needing help</h1>
<p class="text-slate-600">Paid CVs the student can no longer finish. Retrying can take up to three minutes.</p>
<?php if (!$rows): ?><p class="mt-4 bg-white border rounded-lg p-4">Nothing needs your attention.</p><?php else: ?>
<div class="mt-4 bg-white border rounded-lg overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50 text-left"><tr><th class="p-3">Student</th><th class="p-3">Job</th><th class="p-3">Attempts</th><th class="p-3">Why</th><th class="p-3"></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="border-t">
  <td class="p-3"><?= e($r['first_name'] . ' ' . $r['last_name']) ?><br><span class="text-slate-500"><?= e($r['email']) ?></span></td>
  <td class="p-3"><?= e($r['job_title']) ?></td><td class="p-3"><?= (int) $r['attempts'] ?></td>
  <td class="p-3"><?= e($r['status'] === 'processing' ? 'Stopped while processing' : ($r['error_message'] ?: 'Purchase expired before it was made')) ?></td>
  <td class="p-3"><form method="post" action="<?= e(url('/admin/cv-revamps/' . (int) $r['id'] . '/retry')) ?>" onsubmit="this.querySelector('button').disabled=true"><?= csrf_field() ?><button class="btn btn-primary !py-2" type="submit">Retry</button></form></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
