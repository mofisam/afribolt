<?php /** @var array $course @var array $rows */
$pct = fn($v) => $v === null ? '-' : (int) $v . '%';
$n = count($rows); $finished = count(array_filter($rows, fn($r) => $r['completed_at']));
$avg = $n && $rows[0]['percent'] !== null ? (int) round(array_sum(array_column($rows, 'percent')) / $n) : null;
?>
<a class="text-sm underline" href="<?= e(url('/admin/courses')) ?>">&larr; Courses</a>
<h1 class="text-3xl font-extrabold"><?= e($course['title']) ?></h1>
<p class="text-slate-600"><?= $n ?> students &middot; <?= $finished ?> completed &middot; average progress <?= $pct($avg) ?></p>
<?php if (!$rows): ?><p class="mt-4 bg-white border rounded-lg p-4">No students yet.</p><?php else: ?>
<p class="mt-2"><a class="underline font-bold" href="<?= e(url('/admin/courses/' . (int) $course['id'] . '/students/export')) ?>">Download CSV</a></p>
<div class="mt-3 bg-white border rounded-lg overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50 text-left"><tr><th class="p-3">Student</th><th class="p-3">Cohort</th><th class="p-3">Lesson progress</th><th class="p-3">Quiz average</th><th class="p-3">Attendance</th><th class="p-3">Last lesson opened</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="border-t">
  <td class="p-3"><a class="underline" href="<?= e(url('/admin/students/' . (int) $r['id'])) ?>"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></a><br><span class="text-slate-500"><?= e($r['email']) ?></span></td>
  <td class="p-3"><?= e($r['cohorts'] ?? 'Self-paced') ?><?= in_array($r['access_status'], ['revoked', 'refunded'], true) ? '<br><span class="badge badge-closed">' . e($r['access_status']) . '</span>' : '' ?></td>
  <td class="p-3"><?php if ($r['percent'] === null): ?>No lessons<?php else: ?><progress max="100" value="<?= (int) $r['percent'] ?>"></progress> <?= (int) $r['percent'] ?>% (<?= (int) $r['done'] ?>/<?= (int) $r['lessons'] ?>)<?php endif; ?></td>
  <td class="p-3"><?= $pct($r['quiz']) ?></td><td class="p-3"><?= $pct($r['attendance']) ?></td>
  <td class="p-3"><?= $r['last_accessed_at'] ? e(local_date($r['last_accessed_at'], null, 'j M Y')) : 'Never' ?></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
