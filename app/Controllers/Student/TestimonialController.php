<?php
namespace App\Controllers\Student;

use App\Core\{Auth, Controller, Database, Session};
use App\Models\Testimonial;
use App\Services\UploadService;

/** Students share feedback. It is shown on the Testimonials page only after an admin approves it. */
class TestimonialController extends Controller
{
    private const MAX_PER_STUDENT = 3;

    public function form(): void
    {
        $uid = (int) Auth::id('student'); $s = Auth::user('student');
        $this->view('student/testimonial', [
            'title' => 'Share your feedback', 'mine' => Database::all('SELECT * FROM testimonials WHERE user_id = ? ORDER BY id DESC', [$uid]),
            'defaultName' => trim($s['first_name'] . ' ' . mb_substr((string) $s['last_name'], 0, 1) . ($s['last_name'] !== '' ? '.' : '')), 'max' => self::MAX_PER_STUDENT,
        ], 'student');
    }

    public function store(): void
    {
        $uid = (int) Auth::id('student'); $back = '/student/testimonials';
        if ((int) Database::value('SELECT COUNT(*) FROM testimonials WHERE user_id = ?', [$uid]) >= self::MAX_PER_STUDENT) {
            Session::flash('error', 'You have already shared ' . self::MAX_PER_STUDENT . ' testimonials. Thank you!'); $this->redirect($back);
        }
        $d = $this->validate(['name' => 'required|max:120', 'role_line' => 'max:150', 'body' => 'required|min:20|max:800', 'rating' => 'required|integer'], $back);
        $rating = (int) $d['rating'];
        if ($rating < 1 || $rating > 5) { Session::flashInput($d); Session::flash('error', 'Please choose a rating from 1 to 5.'); $this->redirect($back); }
        if ($this->request->post('consent') !== '1') { Session::flashInput($d); Session::flash('error', 'Please tick the box to let us publish your feedback.'); $this->redirect($back); }
        $photo = null;
        $file = $this->request->file('photo');
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try { $photo = (new UploadService())->image($file, 1_000_000); }
            catch (\Throwable $e) { Session::flashInput($d); Session::flash('error', 'Your photo: ' . $e->getMessage()); $this->redirect($back); }
        }
        Testimonial::create(['user_id' => $uid, 'name' => $d['name'], 'role_line' => $d['role_line'] ?: null, 'body' => $d['body'], 'rating' => $rating, 'photo_url' => $photo, 'status' => 'pending', 'source' => 'student']);
        Session::flash('success', 'Thank you! Your feedback was sent. It will appear on our Testimonials page once our team has approved it.');
        $this->redirect($back);
    }
}
