<?php
namespace App\Controllers\Public;

use App\Core\{Controller, Database};

/** What students say about Afribolt. Only published testimonials are shown. */
class TestimonialController extends Controller
{
    public function index(): void
    {
        try { $items = Database::all("SELECT * FROM testimonials WHERE status = 'published' ORDER BY display_order ASC, id DESC LIMIT 100"); }
        catch (\Throwable $e) { $items = []; } // migration 013 not run yet
        $this->view('public/testimonials', ['title' => 'Testimonials', 'items' => $items]);
    }
}
