<?php
/** Public + auth routes. $router is provided by App::run(). */
use App\Controllers\Public\{JobController, HomeController, AboutController, CourseController, CohortController, OpportunitiesController, ContactController, PageController, TestimonialController, ReferenceVerifyController, SeoController};
use App\Controllers\Auth\{LoginController, RegisterController, VerifyEmailController, PasswordResetController};
use App\Middleware\GuestOnly;

$router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
$router->get('/robots.txt', [SeoController::class, 'robots']);
$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [AboutController::class, 'index']);
$router->get('/courses', [CourseController::class, 'index']);
$router->get('/courses/{slug}', [CourseController::class, 'show']);
$router->get('/courses/{slug}/preview/{lessonId}', [CourseController::class, 'preview']);
$router->get('/certificate/{code}', [\App\Controllers\Public\CertificateController::class, 'show']);
$router->get('/cohorts/{code}', [CohortController::class, 'show']);
$router->get('/jobs', [JobController::class, 'index']);
$router->get('/jobs/{slug}', [JobController::class, 'show']);
$router->get('/jobs/{slug}/apply', [JobController::class, 'apply']);
$router->get('/testimonials', [TestimonialController::class, 'index']);
$router->get('/reference/{code}', [ReferenceVerifyController::class, 'show']);
$router->get('/career-accelerator', [OpportunitiesController::class, 'index']);
$router->get('/career-accelerator/join', [OpportunitiesController::class, 'join']);
$router->post('/career-accelerator/register', [OpportunitiesController::class, 'register']);
$router->get('/contact', [ContactController::class, 'show']);
$router->post('/contact', [ContactController::class, 'submit']);
$router->get('/faq', [PageController::class, 'faq']);
$router->get('/privacy', [PageController::class, 'privacy']);
$router->get('/terms', [PageController::class, 'terms']);
$router->get('/refund-policy', [PageController::class, 'refund']);

$router->get('/login', [LoginController::class, 'show'], [GuestOnly::class]);
$router->post('/login', [LoginController::class, 'submit'], [GuestOnly::class]);
$router->get('/register', [RegisterController::class, 'show'], [GuestOnly::class]);
$router->post('/register', [RegisterController::class, 'submit'], [GuestOnly::class]);
$router->post('/logout', [LoginController::class, 'logout']);
$router->get('/verify-email/{token}', [VerifyEmailController::class, 'verify']);
$router->get('/forgot-password', [PasswordResetController::class, 'forgot']);
$router->post('/forgot-password', [PasswordResetController::class, 'sendLink']);
$router->get('/reset-password/{token}', [PasswordResetController::class, 'form']);
$router->post('/reset-password/{token}', [PasswordResetController::class, 'reset']);
