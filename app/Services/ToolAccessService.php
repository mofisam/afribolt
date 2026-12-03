<?php
namespace App\Services;

use App\Core\Database;

/**
 * Who may use what. Tools stay locked until the person has registered for a course OR paid for a service.
 * - File converters: unlocked by any course registration, or by a paid service that is still valid.
 * - Reference letter: free for course students (if switched on), otherwise a paid request.
 * - AI CV revamp: paid only, for everyone. Nothing unlocks it except paying for it.
 */
class ToolAccessService
{
    /** Registered for at least one course (self-paced access or a confirmed live-cohort place). */
    public static function hasCourse(int $userId): bool
    {
        if ((int) Database::value("SELECT COUNT(*) FROM course_access WHERE user_id = ? AND status = 'active'", [$userId]) > 0) { return true; }
        return (int) Database::value("SELECT COUNT(*) FROM enrolments WHERE student_id = ? AND status IN ('confirmed','completed')", [$userId]) > 0;
    }

    /** A real (not free) purchase that is still inside its validity period. */
    public static function hasActivePaidService(int $userId): bool
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM service_orders WHERE user_id = ? AND is_free = 0 AND paid_at IS NOT NULL
             AND status IN ('active','completed')
             AND (valid_until > UTC_TIMESTAMP() OR (valid_until IS NULL AND paid_at > UTC_TIMESTAMP() - INTERVAL 30 DAY))", [$userId]) > 0;
    }

    public static function convertersUnlocked(int $userId): bool
    {
        return self::hasCourse($userId) || self::hasActivePaidService($userId);
    }

    public static function usageToday(int $userId, string $tool): int
    {
        try { return (int) Database::value("SELECT COUNT(*) FROM tool_usage WHERE user_id = ? AND tool = ? AND created_at >= UTC_DATE()", [$userId, $tool]); }
        catch (\Throwable $e) { return 0; }
    }

    public static function logUsage(int $userId, string $tool): void
    {
        try { Database::execute('INSERT INTO tool_usage (user_id, tool) VALUES (?, ?)', [$userId, $tool]); } catch (\Throwable $e) {}
    }
}
