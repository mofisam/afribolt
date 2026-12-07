<?php /** @var int $days @var ?array $traffic @var array $totals @var array $revenue @var array $courses */
$card = fn(string $label, string $value) => '<div class="bg-white border rounded-lg p-4"><p class="text-sm text-slate-600">' . e($label) . '</p><p class="text-2xl font-extrabold">' . e($value) . '</p></div>';
$bars = function (string $title, array $rows) {
    echo '<section class="bg-white border rounded-lg p-4"><h2 class="font-bold">' . e($title) . '</h2>';
    $max = $rows ? max(1, (int) max(array_column($rows, 'n'))) : 1;
    foreach ($rows as $r) {
        echo '<div class="mt-2 text-sm"><div class="flex justify-between gap-3"><span class="truncate">' . e((string) $r['label']) . '</span><strong>' . (int) $r['n'] . '</strong></div>'
            . '<div style="height:6px;border-radius:3px;background:#1B8CCB;width:' . round(100 * $r['n'] / $max) . '%"></div></div>';
    }
    if (!$rows) { echo '<p class="mt-2 text-sm text-slate-600">No data yet.</p>'; }
    echo '</section>';
};
?>
<h1 class="text-3xl font-extrabold">Analytics</h1>
<p class="mt-2 flex gap-3"><?php foreach ([7, 30, 90, 365] as $d): ?><a class="<?= $d === $days ? 'font-extrabold' : 'underline' ?>" href="<?= e(url('/admin/analytics?days=' . $d)) ?>">Last <?= $d ?> days</a><?php endforeach; ?></p>
<div class="mt-4 grid gap-3 grid-cols-2 lg:grid-cols-4">
<?php if ($traffic) { echo $card('Page views', number_format((int) $traffic['totals']['views'])) . $card('Daily visitors (added up)', number_format((int) $traffic['totals']['visits'])); }
foreach ($totals as $k => $v) { echo $card($k, number_format($v)); }
foreach ($revenue as $r) { echo $card('Net revenue (' . $r['currency'] . '), ' . (int) $r['n'] . ' payments', number_format((float) $r['net'], 2)); } ?>
</div>
<?php if (!$traffic): ?><p class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-3">Run migration 014 to start recording visits.</p><?php endif; ?>
<div class="mt-4 grid gap-4 lg:grid-cols-2">
<?php $bars('Most popular courses (new students)', $courses);
if ($traffic) { $bars('Most viewed pages', $traffic['pages']); $bars('Where visitors come from', $traffic['sources']); $bars('Page views by device', $traffic['devices']); $bars('Visitors per day (UTC)', $traffic['daily']); } ?>
</div>
