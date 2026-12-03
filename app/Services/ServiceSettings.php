<?php
namespace App\Services;

use App\Core\Database;
use App\Models\PlatformSetting;

/**
 * Admin-controlled settings for the paid services (Admin > Money > Paid services), stored in platform_settings
 * as service.<service>.<field>. Paid services start switched OFF until an admin sets a price and turns them on.
 */
class ServiceSettings
{
    public const DEFAULTS = [
        'cv_revamp'        => ['enabled' => '0', 'price' => '0', 'starts_at' => '', 'ends_at' => '', 'valid_days' => '30'],
        'reference_letter' => ['enabled' => '0', 'price' => '0', 'free_for_learners' => '1'],
        'converters'       => ['enabled' => '1', 'daily_limit' => '20'],
    ];

    private static function key(string $svc, string $field): string { return "service.{$svc}.{$field}"; }

    public static function get(string $svc): array
    {
        $out = self::DEFAULTS[$svc] ?? [];
        try {
            foreach ($out as $f => $d) {
                $v = PlatformSetting::value(self::key($svc, $f));
                if ($v !== null) { $out[$f] = (string) $v; }
            }
        } catch (\Throwable $e) { /* settings table unavailable: defaults */ }
        return $out;
    }

    public static function save(string $svc, array $values, ?int $adminId): void
    {
        foreach (array_keys(self::DEFAULTS[$svc] ?? []) as $f) {
            if (!array_key_exists($f, $values)) { continue; }
            $full = self::key($svc, $f); $v = (string) $values[$f];
            $row = PlatformSetting::findBy('setting_key', $full);
            if ($row) { PlatformSetting::update((int) $row['id'], ['setting_value' => $v, 'updated_by_admin_id' => $adminId]); }
            else { PlatformSetting::create(['setting_key' => $full, 'setting_value' => $v, 'value_type' => 'string', 'description' => 'Paid service setting (edit under Admin > Paid services)', 'is_public' => 0, 'updated_by_admin_id' => $adminId]); }
        }
    }

    public static function naira(float $n): string { return '₦' . number_format($n, $n == floor($n) ? 0 : 2); }

    /** Is the AI CV revamp on sale right now? Also says why not. */
    public static function cvOffer(): array
    {
        $s = self::get('cv_revamp'); $price = (float) $s['price']; $now = time();
        $startTs = $s['starts_at'] !== '' ? strtotime($s['starts_at'] . ' UTC') : null;
        $endTs = $s['ends_at'] !== '' ? strtotime($s['ends_at'] . ' UTC') : null;
        $reason = null;
        if ($s['enabled'] !== '1' || $price <= 0) { $reason = 'The CV revamp is not available yet. Please check back soon.'; }
        elseif ($startTs && $startTs > $now) { $reason = 'The CV revamp opens on ' . local_date($s['starts_at'], null, 'j M Y, g:i A') . '.'; }
        elseif ($endTs && $endTs <= $now) { $reason = 'The CV revamp offer ended on ' . local_date($s['ends_at'], null, 'j M Y, g:i A') . '.'; }
        return [
            'open' => $reason === null, 'reason' => $reason, 'price' => $price, 'label' => self::naira($price), 'valid_days' => max(1, (int) $s['valid_days']),
            'ends_at' => $s['ends_at'] ?: null, 'ends_iso' => ($reason === null && $endTs) ? gmdate('c', $endTs) : null,
            'ends_label' => ($reason === null && $endTs) ? local_date($s['ends_at'], null, 'D j M Y, g:i A') : null, 'starts_at' => $s['starts_at'] ?: null,
        ];
    }

    /** Reference letters: price for people who are not course students, and whether students get it free. */
    public static function referenceOffer(): array
    {
        $s = self::get('reference_letter'); $price = (float) $s['price'];
        $on = $s['enabled'] === '1';
        return ['open' => $on, 'price' => $price, 'label' => self::naira($price), 'free_for_learners' => $s['free_for_learners'] === '1',
                'reason' => $on ? null : 'Reference letter requests are not open yet. Please check back soon.'];
    }
}
