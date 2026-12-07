<?php
namespace App\Controllers\Admin;

use App\Core\Database;
use App\Models\Course;

/** Everyone taking one course (self-paced and live cohorts) and how far they have got. */
class CourseStudentsController extends BaseAdminController
{
    protected array $roles = ['admin', 'content_manager'];

    private function students(int $courseId): array
    {
        $lessons = (int) Database::value("SELECT COUNT(*) FROM lessons WHERE course_id = ? AND status = 'published'", [$courseId]);
        $rows = Database::all("SELECT u.id, u.first_name, u.last_name, u.email,
              ca.status AS access_status, ca.completed_at, ca.last_accessed_at,
              (SELECT GROUP_CONCAT(h.cohort_name SEPARATOR ', ') FROM enrolments e JOIN cohorts h ON h.id = e.cohort_id WHERE e.student_id = u.id AND h.course_id = ? AND e.status IN ('confirmed','completed')) AS cohorts,
              (SELECT COUNT(*) FROM lesson_progress p JOIN lessons l ON l.id = p.lesson_id AND l.status = 'published' WHERE p.user_id = u.id AND p.course_id = ? AND p.completed_at IS NOT NULL) AS done,
              (SELECT ROUND(AVG(quiz_best_score)) FROM lesson_progress p WHERE p.user_id = u.id AND p.course_id = ?) AS quiz,
              (SELECT SUM(a.attendance_status IN ('present','late')) FROM session_attendance a JOIN enrolments e ON e.id = a.enrolment_id JOIN cohorts h ON h.id = e.cohort_id WHERE e.student_id = u.id AND h.course_id = ?) AS attended,
              (SELECT SUM(a.attendance_status <> 'excused') FROM session_attendance a JOIN enrolments e ON e.id = a.enrolment_id JOIN cohorts h ON h.id = e.cohort_id WHERE e.student_id = u.id AND h.course_id = ?) AS marked
            FROM users u LEFT JOIN course_access ca ON ca.user_id = u.id AND ca.course_id = ?
            WHERE (ca.id IS NOT NULL AND ca.status <> 'pending')
               OR EXISTS (SELECT 1 FROM enrolments e JOIN cohorts h ON h.id = e.cohort_id WHERE e.student_id = u.id AND h.course_id = ? AND e.status IN ('confirmed','completed'))
            ORDER BY u.first_name, u.last_name", array_fill(0, 7, $courseId));
        foreach ($rows as &$r) {
            $r['lessons'] = $lessons;
            $r['percent'] = $lessons ? (int) floor(100 * $r['done'] / $lessons) : null;
            $r['attendance'] = $r['marked'] > 0 ? (int) round(100 * $r['attended'] / $r['marked']) : null;
        }
        return $rows;
    }

    public function index(string $id): void
    {
        $course = Course::find((int) $id) ?? $this->abort(404);
        $this->page('admin/course-students', ['title' => 'Students: ' . $course['title'], 'course' => $course, 'rows' => $this->students((int) $course['id'])]);
    }

    public function export(string $id): void
    {
        $course = Course::find((int) $id) ?? $this->abort(404);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="course_' . (int) $course['id'] . '_students.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Name', 'Email', 'Cohort', 'Lessons done', 'Lessons', 'Progress %', 'Quiz average %', 'Attendance %', 'Completed (UTC)']);
        foreach ($this->students((int) $course['id']) as $r) {
            fputcsv($out, array_map(fn($v) => is_string($v) && $v !== '' && strpbrk($v[0], '=+-@') !== false ? "'" . $v : $v,
                [$r['first_name'] . ' ' . $r['last_name'], $r['email'], $r['cohorts'] ?? 'Self-paced', $r['done'], $r['lessons'], $r['percent'], $r['quiz'], $r['attendance'], $r['completed_at']]));
        }
        exit;
    }
}
