<?php
// 0 * * * *  php /path/to/afribolt-platform/cron/learning_reminders.php      (hourly is plenty)
// "Pick up where you left off": emails learners who have not opened their course for 2 days.
// - once per quiet stretch (they are only reminded again after they come back and go quiet again)
// - not for finished courses, not for learners quiet for over 30 days (so switching this on does not email the past)
// - respects the "email me" switch on the student's profile
require __DIR__ . '/bootstrap.php';

use App\Core\Database;
use App\Services\{LearningService, MailService};

const QUIET_DAYS = 2;
const GIVE_UP_DAYS = 30;
const MAX_PER_RUN = 300;

$seen = 'COALESCE(ca.last_accessed_at, ca.enrolled_at, ca.created_at)';
$sql = "SELECT ca.id AS access_id, ca.user_id, ca.course_id, {$seen} AS last_seen, u.email, u.first_name, c.title, c.slug
        FROM course_access ca
        JOIN users u ON u.id = ca.user_id AND u.account_status = 'active' AND u.deleted_at IS NULL %s
        JOIN courses c ON c.id = ca.course_id AND c.deleted_at IS NULL AND c.status = 'published' AND c.lessons_count > 0
        WHERE ca.status = 'active' AND ca.completed_at IS NULL
          AND {$seen} <= UTC_TIMESTAMP() - INTERVAL " . QUIET_DAYS . " DAY
          AND {$seen} >= UTC_TIMESTAMP() - INTERVAL " . GIVE_UP_DAYS . " DAY
          AND (ca.reminder_sent_at IS NULL OR ca.reminder_sent_at < {$seen})
        ORDER BY last_seen LIMIT " . MAX_PER_RUN;
try { $rows = Database::all(sprintf($sql, 'AND u.email_notifications = 1')); }
catch (\Throwable $e) { $rows = Database::all(sprintf($sql, '')); } // email_notifications column not there yet

$learning = new LearningService();
$mail = new MailService();
$sent = 0;
foreach ($rows as $r) {
    try {
        $curriculum = $learning->curriculum((int) $r['course_id']);
        $flat = $learning->flat($curriculum);
        if (!$flat) { continue; }
        $progress = $learning->progressMap((int) $r['user_id'], (int) $r['course_id']);
        $sum = $learning->summary((int) $r['user_id'], (int) $r['course_id']);
        $nextId = $learning->resumeLessonId((int) $r['user_id'], ['id' => (int) $r['course_id']], $flat, $progress);
        $title = '';
        foreach ($flat as $l) { if ((int) $l['id'] === $nextId) { $title = $l['title']; break; } }
        $mail->queue((int) $r['user_id'], $r['email'], 'learning-reminder', 'Pick up where you left off: ' . $r['title'],
            ['name' => $r['first_name'], 'course' => $r['title'], 'percent' => (int) $sum['percent'], 'lessonTitle' => $title, 'link' => url('/learn/' . $r['slug'])]);
        Database::execute('UPDATE course_access SET reminder_sent_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $r['access_id']]);
        $sent++;
    } catch (\Throwable $e) {
        fwrite(STDERR, 'Reminder failed for access ' . $r['access_id'] . ': ' . $e->getMessage() . "\n");
    }
}
echo gmdate('c') . " queued {$sent} learning reminder(s)\n";
