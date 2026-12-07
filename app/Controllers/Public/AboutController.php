<?php
namespace App\Controllers\Public;

use App\Core\Controller;
use App\Services\Seo;

class AboutController extends Controller
{
    public function index(): void
    {
        $this->view('public/about', ['title' => 'About AfriBolt Technologies', 'seo' => ['description' => 'AfriBolt Technologies helps Nigerians build job-ready skills with practical online courses, recognised certificates and career support. Dream big, achieve big.', 'jsonld' => [Seo::breadcrumbs([['Home', '/'], ['About', '/about']])]]]);
    }
}
