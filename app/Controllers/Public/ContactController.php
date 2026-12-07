<?php
namespace App\Controllers\Public;

use App\Core\{Controller, Session};
use App\Models\Enquiry;
use App\Services\PrivateUploadService;
use App\Services\Seo;

class ContactController extends Controller
{
    public function show(): void
    {
        $this->view('public/contact', ['title' => 'Contact us', 'seo' => ['description' => 'Questions about a course, a certificate, a job or a career consultation? Send AfriBolt a message and our team will reply by email.'], 'type' => $this->request->query('type', 'general')]);
    }

    public function submit(): void
    {
        // Honeypot: real people never fill the hidden "website" field
        if ($this->request->post('website')) {
            $this->redirect('/contact');
        }
        $data = $this->validate([
            'full_name' => 'required|max:150',
            'email'     => 'required|email|max:191',
            'phone'     => 'phone',
            'subject'   => 'max:200',
            'message'   => 'required|min:10|max:3000',
            'enquiry_type' => 'in:general,course,career_consultation',
        ], '/contact');

        // optional attachment (PDF, Word, JPG or PNG, up to 5 MB), stored privately: only staff can open it
        $att = null; $file = $this->request->file('attachment');
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $att = (new PrivateUploadService())->save($file, 'enquiry_attachments', PrivateUploadService::CONTACT_TYPES, 5 * 1048576);
            if (is_string($att)) { Session::flashInput($data); Session::flash('error', 'Your attachment: ' . $att); $this->redirect('/contact'); }
        }

        Enquiry::create([
            'attachment_name' => $att['original'] ?? null, 'attachment_stored' => $att['stored'] ?? null, 'attachment_mime' => $att['mime'] ?? null, 'attachment_size' => $att['size'] ?? null,
            'enquiry_type' => $data['enquiry_type'] ?: 'general',
            'full_name' => $data['full_name'], 'email' => strtolower($data['email']), 'phone' => $data['phone'],
            'subject' => $data['subject'], 'message' => $data['message'], 'ip_address' => $this->request->ip(),
        ]);
        Session::flash('success', 'Thanks! We received your message' . ($att ? ' and your attachment' : '') . ' and will reply soon.');
        $this->redirect('/contact');
    }
}
