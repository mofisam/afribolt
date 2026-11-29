<?php
namespace App\Services;

use App\Core\Database;
use App\Models\PlatformSetting;

/**
 * Admin-editable email wording. Today: the welcome email. Saved wording lives in platform_settings
 * (keys email_template.<code>.<field>); anything not saved falls back to the defaults below.
 *
 * Body format (safe, no HTML needed): blank line = new paragraph, "- item" = bullet, "1. item" = numbered,
 * **bold**, *italic*, [link text](https://...), and {placeholders} such as {first_name}.
 */
class EmailTemplateService
{
    public const TEMPLATES = [
        'welcome' => ['name' => 'Welcome email', 'description' => 'Sent to a student right after they create an account.'],
    ];

    public const FIELDS = ['subject', 'heading', 'body', 'button_label', 'button_url'];

    /** Used by the admin live preview / test send so unsaved edits can be shown without saving. */
    public static ?array $override = null;

    public static function defaults(string $code): array
    {
        return match ($code) {
            'welcome' => [
                'subject' => 'Welcome to Afribolt',
                'heading' => 'Welcome to Afribolt, {first_name}',
                'body' => "Your account is ready. Here are three good ways to get started:\n\n1. **Pick a course.** Learn at your own pace and earn a certificate.\n2. **Complete your profile.** It helps us match you to the right jobs.\n3. **Explore jobs.** Browse openings checked by our team.\n\nWant to go further? [Career Launch]({career_link}) takes you from learning to a job-ready CV.",
                'button_label' => 'Browse courses',
                'button_url' => '{courses_link}',
            ],
            default => [],
        };
    }

    /** Placeholder => what it becomes. Shown to the admin next to the editor. */
    public static function placeholders(): array
    {
        return [
            '{first_name}' => 'The student\'s first name', '{last_name}' => 'Their last name', '{full_name}' => 'First and last name',
            '{site_name}' => 'Afribolt', '{dashboard_link}' => 'Link to their dashboard', '{courses_link}' => 'Link to the courses page',
            '{jobs_link}' => 'Link to the jobs page', '{career_link}' => 'Link to Career Launch', '{profile_link}' => 'Link to their profile',
        ];
    }

    private static function key(string $code, string $field): string { return "email_template.{$code}.{$field}"; }

    /** Saved wording merged over the defaults. */
    public static function get(string $code): array
    {
        $tpl = self::defaults($code);
        if (self::$override !== null && isset(self::$override[$code])) { return self::$override[$code] + $tpl; }
        try {
            foreach (self::FIELDS as $f) {
                $v = PlatformSetting::value(self::key($code, $f));
                if ($v !== null) { $tpl[$f] = (string) $v; }
            }
        } catch (\Throwable $e) { /* settings table unavailable: defaults */ }
        return $tpl;
    }

    public static function isCustomised(string $code): bool
    {
        try { return (int) Database::value("SELECT COUNT(*) FROM platform_settings WHERE setting_key LIKE ?", ['email_template.' . $code . '.%']) > 0; }
        catch (\Throwable $e) { return false; }
    }

    public static function save(string $code, array $values, ?int $adminId): void
    {
        foreach (self::FIELDS as $f) {
            $full = self::key($code, $f); $v = (string) ($values[$f] ?? '');
            $row = PlatformSetting::findBy('setting_key', $full);
            if ($row) { PlatformSetting::update((int) $row['id'], ['setting_value' => $v, 'updated_by_admin_id' => $adminId]); }
            else { PlatformSetting::create(['setting_key' => $full, 'setting_value' => $v, 'value_type' => 'string', 'description' => 'Email template wording (edit under Admin > Email templates)', 'is_public' => 0, 'updated_by_admin_id' => $adminId]); }
        }
    }

    public static function reset(string $code): void
    {
        Database::execute('DELETE FROM platform_settings WHERE setting_key LIKE ?', ['email_template.' . $code . '.%']);
    }

    public static function vars(array $person): array
    {
        $first = trim((string) ($person['first_name'] ?? '')); $last = trim((string) ($person['last_name'] ?? ''));
        return [
            '{first_name}' => $first !== '' ? $first : 'there', '{last_name}' => $last, '{full_name}' => trim($first . ' ' . $last) ?: 'there', '{site_name}' => 'Afribolt',
            '{dashboard_link}' => url('/student/dashboard'), '{courses_link}' => url('/courses'), '{jobs_link}' => url('/jobs'),
            '{career_link}' => url('/career-accelerator'), '{profile_link}' => url('/student/profile'),
        ];
    }

    public static function fill(string $text, array $vars): string { return strtr($text, $vars); }

    /** The subject line for an email about this person. */
    public static function subject(string $code, array $person): string
    {
        return trim(self::fill(self::get($code)['subject'], self::vars($person))) ?: 'Welcome to Afribolt';
    }

    /** Add inline styles (email apps ignore stylesheets) to the HTML produced by render_content(). */
    private static function styled(string $html): string
    {
        $html = strtr($html, [
            '<p>' => '<p style="margin:0 0 16px">', '<ul>' => '<ul style="margin:0 0 16px;padding-left:22px">', '<ol>' => '<ol style="margin:0 0 16px;padding-left:22px">',
            '<li>' => '<li style="margin:0 0 8px">', '<h2>' => '<h2 style="margin:0 0 12px;font-size:22px;color:#0A2540">', '<h3>' => '<h3 style="margin:0 0 10px;font-size:18px;color:#0A2540">',
            '<h4>' => '<h4 style="margin:0 0 8px;font-size:16px;color:#0A2540">', '<blockquote>' => '<blockquote style="margin:0 0 16px;padding:8px 14px;border-left:4px solid #1B8CCB;background:#F1F7FB">',
        ]);
        return str_replace('<a href=', '<a style="color:#0F6BA0" href=', $html);
    }

    /** Everything the email view needs, with placeholders filled in and the body safely converted to HTML. */
    public static function parts(string $code, array $person): array
    {
        $t = self::get($code); $v = self::vars($person);
        $btnUrl = trim(self::fill($t['button_url'], $v));
        if ($btnUrl !== '' && $btnUrl[0] === '/') { $btnUrl = url($btnUrl); }
        if (!preg_match('#^https?://#i', $btnUrl)) { $btnUrl = ''; } // never output javascript: or other odd links
        return [
            'heading' => self::fill($t['heading'], $v),
            'body_html' => self::styled(render_content(self::fill($t['body'], $v))),
            'button_label' => trim($t['button_label']), 'button_url' => $btnUrl,
            'preheader' => trim(mb_substr(preg_replace('/\s+/', ' ', strip_tags(self::fill($t['body'], $v))), 0, 110)),
        ];
    }
}
