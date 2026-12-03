<?php
namespace App\Services;

use App\Core\Database;

/**
 * Reference letters. The draft only states facts from AfriBolt's own records (registration date, courses, progress,
 * certificates, cohorts). An admin reads and may edit it, then approves it: nothing is released before that.
 */
class ReferenceLetterService
{
    /** Free for course students (when switched on), otherwise the request has to be paid for. */
    public static function isFreeFor(int $userId): bool
    {
        return ServiceSettings::referenceOffer()['free_for_learners'] && ToolAccessService::hasCourse($userId);
    }

    /** What our records say about this person, for the admin and for the draft. */
    public static function facts(int $userId): array
    {
        $u = Database::one('SELECT first_name, last_name, created_at FROM users WHERE id = ?', [$userId]) ?? [];
        $courses = Database::all("SELECT c.id AS course_id, c.title, ca.created_at AS joined_at, ca.completed_at, ca.certificate_code
                                  FROM course_access ca JOIN courses c ON c.id = ca.course_id WHERE ca.user_id = ? AND ca.status = 'active' ORDER BY ca.created_at", [$userId]);
        $learning = new LearningService();
        foreach ($courses as &$c) {
            $c['percent'] = (int) ($learning->summary($userId, (int) $c['course_id'])['percent'] ?? 0);
        }
        unset($c);
        $cohorts = Database::all("SELECT h.cohort_name, h.start_at, h.end_at, e.status, co.title
                                  FROM enrolments e JOIN cohorts h ON h.id = e.cohort_id JOIN courses co ON co.id = h.course_id
                                  WHERE e.student_id = ? AND e.status IN ('confirmed','completed') ORDER BY h.start_at", [$userId]);
        return ['user' => $u, 'courses' => $courses, 'cohorts' => $cohorts];
    }

    private static function d(?string $utc): string { return $utc ? local_date($utc, null, 'j F Y') : ''; }

    /** The starting text of the letter (plain text: blank line = new paragraph, "- " = list item). */
    public static function draft(int $userId, string $purpose, ?string $addressee): string
    {
        $f = self::facts($userId); $name = trim(($f['user']['first_name'] ?? '') . ' ' . ($f['user']['last_name'] ?? ''));
        $p = [];
        $p[] = $addressee ? 'Dear ' . $addressee . ',' : 'To whom it may concern,';
        $p[] = "This letter confirms that {$name} is registered with AfriBolt Technologies" . (!empty($f['user']['created_at']) ? ' (since ' . self::d($f['user']['created_at']) . ')' : '') . '.';
        $items = [];
        foreach ($f['courses'] as $c) {
            $line = '- ' . $c['title'] . ': joined ' . self::d($c['joined_at']);
            $line .= $c['completed_at'] ? ', completed ' . self::d($c['completed_at']) . ($c['certificate_code'] ? ' (certificate ' . $c['certificate_code'] . ')' : '') : ', ' . (int) $c['percent'] . '% complete';
            $items[] = $line;
        }
        foreach ($f['cohorts'] as $h) {
            $items[] = '- ' . $h['title'] . ' (live class, ' . $h['cohort_name'] . '): ' . self::d($h['start_at']) . ($h['end_at'] ? ' to ' . self::d($h['end_at']) : '') . ', ' . ($h['status'] === 'completed' ? 'completed' : 'enrolled');
        }
        if ($items) { $p[] = "Our records show the following learning activity:\n" . implode("\n", $items); }
        else { $p[] = '[An AfriBolt reviewer will add the details of how AfriBolt knows this person before this letter is approved.]'; }
        $p[] = 'This letter is issued at the request of ' . $name . ' for the following purpose: ' . $purpose . '.';
        $p[] = 'It confirms the participation and progress recorded by AfriBolt Technologies and is not a guarantee of employment. Its authenticity can be checked online using the reference number printed below.';
        $p[] = 'Yours faithfully,';
        return implode("\n\n", $p);
    }

    /** Letter text to printable blocks. */
    public static function blocks(array $req, array $student): array
    {
        $b = [['t' => 'h1', 'text' => 'AfriBolt Technologies'], ['t' => 'p', 'text' => 'Learn it. Build it. Get hired.  |  ' . preg_replace('#^https?://#', '', rtrim(url('/'), '/'))], ['t' => 'rule'], ['t' => 'gap']];
        $b[] = ['t' => 'p', 'text' => ($req['reviewed_at'] ? self::d($req['reviewed_at']) : self::d(utc_now()))];
        if (!empty($req['reference_code'])) { $b[] = ['t' => 'p', 'lead' => 'Reference no:', 'text' => $req['reference_code']]; }
        $b[] = ['t' => 'gap'];
        foreach (preg_split('/\n{2,}/', trim((string) $req['body'])) as $para) {
            foreach (preg_split('/\R/', trim($para)) as $line) {
                $line = rtrim($line);
                if ($line === '') { continue; }
                if (str_starts_with($line, '- ')) { $b[] = ['t' => 'li', 'text' => substr($line, 2)]; } else { $b[] = ['t' => 'p', 'text' => $line]; }
            }
            $b[] = ['t' => 'gap'];
        }
        if (!empty($req['reviewed_by_name'])) { $b[] = ['t' => 'gap']; $b[] = ['t' => 'p', 'lead' => $req['reviewed_by_name'], 'text' => ''];  $b[] = ['t' => 'p', 'text' => 'Authorised signatory, AfriBolt Technologies']; }
        if (!empty($req['reference_code'])) { $b[] = ['t' => 'gap']; $b[] = ['t' => 'rule']; $b[] = ['t' => 'p', 'text' => 'Verify this letter: ' . url('/reference/' . $req['reference_code'])]; }
        return $b;
    }

    public static function newCode(): string { return 'AFB-REF-' . strtoupper(bin2hex(random_bytes(4))); }
}
