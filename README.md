# AfriBolt Technologies: Online Learning Platform

Plain-PHP MVC (no framework, no Composer): HTML / Tailwind / JS / PHP 8.1+ / MySQL 8.0.16+ via MySQLi.
Built from the project requirements doc and `live_online_educational_platform_schema.sql` (included in `database/schema.sql`).

## Quick start (local)

1. **Database**
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/migrations/001_create_enquiries.sql
   mysql -u root -p < database/migrations/002_announcements_instructor_author.sql
   mysql -u root -p < database/migrations/003_self_paced_learning.sql
   mysql -u root -p < database/migrations/004_jobs.sql
   mysql -u root -p < database/migrations/005_career_launch.sql
   mysql -u root -p < database/migrations/006_announcement_seen.sql
   mysql -u root -p < database/migrations/007_career_launch_users.sql
   mysql -u root -p < database/migrations/008_career_launch_payment_link.sql
   mysql -u root -p < database/migrations/009_career_launch_paystack_email_notifications.sql
   mysql -u root -p < database/migrations/010_employers.sql
   mysql -u root -p < database/migrations/011_certificates_reminders_contact_files.sql
   mysql -u root -p < database/migrations/012_enquiry_replies.sql
   mysql -u root -p < database/migrations/013_testimonials_and_paid_services.sql
   mysql -u root -p afribolt < database/migrations/014_analytics_and_cv_retry.sql
   ```
2. **Config**: `cp .env.example .env`, then set `DB_*`, `APP_URL`, and `SEED_ADMIN_PASSWORD`.
3. **Seed**
   ```bash
   php database/seed.php --sample      # admin + gateway row + a sample course/cohort (drop --sample for production)
   ```
4. **Run**
   ```bash
   php -S localhost:8000 -t public
   ```
   - Site: http://localhost:8000
   - Admin: http://localhost:8000/admin/login (email/password from `.env`)
5. **Styles**: in development the layouts load the Tailwind CDN. For production download the
   [standalone Tailwind CLI](https://github.com/tailwindlabs/tailwindcss/releases) and run:
   `./tailwindcss -i resources/css/input.css -o public/assets/css/tailwind.css --minify`
   (then set `APP_ENV=production`).

## How a request flows

`public/index.php` -> `App` (config, session, errors) -> `Router` (routes/*.php, CSRF, middleware) ->
`Controller` (thin) -> `Service` (business rules) -> `Model` (SQL only) -> `View` inside a layout.

| Folder | Purpose |
|---|---|
| `app/Core` | The mini-framework: Router, Request/Response, Database (MySQLi), Model base, View, Session, Csrf, Validator, Auth |
| `app/Controllers` | Public, Auth, Student, Admin, Instructor, Webhook |
| `app/Services` | Registration policy, enrolment (transaction-safe capacity), payments, webhooks, join access, countdowns, notifications, mail, audit |
| `app/Models` | One per table, all prepared statements |
| `app/Views` | layouts, partials, pages, emails, errors |
| `cron/` | Email queue, class reminders, releasing unpaid seats, cohort status updates |

## Rules enforced in code (from the requirements)

- All timestamps stored in **UTC**; converted for display with `local_date()` (`app/Helpers/date.php`). Countdowns are computed in the browser from a UTC target (never stored as seconds).
- Capacity and duplicate checks run inside a DB transaction with the cohort row locked (`EnrolmentService`).
- A paid enrolment is only confirmed after **server-side verification** with the provider (`PaymentService::verifyAndConfirm`), used by both the browser callback and the webhook.
- Webhooks are idempotent via `payment_webhook_events` (unique gateway + event id) and verified by HMAC signature.
- Meeting URLs never appear in page HTML. Only `POST /student/sessions/{id}/join` returns one, after enrolment + join-window checks (`JoinAccessService`).
- Passwords use `password_hash`; every query is a prepared statement; every view output goes through `e()`.

## Cron (UTC server clock is fine)

```
* * * * *     php /path/to/cron/send_queued_emails.php
*/10 * * * *  php /path/to/cron/session_reminders.php
*/15 * * * *  php /path/to/cron/expire_pending_payments.php
*/15 * * * *  php /path/to/cron/update_cohort_statuses.php
0 * * * *     php /path/to/cron/learning_reminders.php
```
Set `APP_URL` so links inside emails are correct when sent from cron.

## Payments

`app/Services/Gateways/PaystackGateway.php` is an **example adapter** (the gateway is still to be confirmed with the client).
Add the keys to `.env`, and point the provider's webhook to `https://YOUR-DOMAIN/webhooks/paystack`.

## What is built

Public site, student accounts and dashboard, enrolment + payment + webhook flow, all services, cron jobs, seed, **and the full admin area and instructor portal**:

| Admin module | What it does | Roles (super admin always allowed) |
|---|---|---|
| Cohorts | Create/edit with dates, registration window, late registration, capacity, waitlist, fee, payment rule; status changes; assign instructors; audited | admin, content_manager |
| Class sessions | Add one or a weekly series, meeting link/ID/encrypted passcode, join-window minutes, reschedule/postpone/cancel (notifies students) | admin, content_manager |
| Courses, Categories | CRUD, publish/unpublish/archive, thumbnail upload | admin, content_manager |
| Instructors | Accounts + assignment (instructor portal login at `/instructor/login`) | admin |
| Students | Search, profile, enrolments, suspend/activate/close | admin, finance_manager, content_manager (view); admin changes status |
| Enrolments | Filters, manual confirm (note required), promote from waitlist, cancel, complete, notes | admin, finance_manager |
| Payments | Filters, provider response, re-verify with provider, record a manual refund | admin, finance_manager (refund: finance_manager) |
| Announcements | Per-cohort or global, schedule/expiry, notifies the cohort on first publish | admin, content_manager |
| Attendance | Mark per session (joins via the platform are pre-filled) | admin, content_manager (and instructors for their cohorts) |
| Reports | Registrations by status, revenue by month, cohort fill rate, CSV export | admin, finance_manager |
| Audit log, Email log | Read-only history; retry failed emails | admin |
| Gateways | Enable/disable, public key, currencies, webhook URL + recent webhook events | finance_manager |
| Settings | `platform_settings` editor (default timezone/currency feed new cohorts/sessions) | admin |
| Admin users | Create admins and assign roles | super_admin only |

Admin sidebar: grouped sections with icons, role-aware links, "needs attention" badges (enrolments to review, classes this week with no meeting link, failed emails), a mobile drawer and a collapsible icon rail (remembered per browser).

Instructor portal (`/instructor`): dashboard with stats and a "no meeting link" warning; per cohort they can add/edit meeting link, ID, passcode and recording link, start/finish a class, mark attendance, export the roster (CSV) and see each student's attendance rate; post announcements to their own cohorts (students are notified; they can archive their own posts); edit their profile and change their password. Instructors cannot change class times, cancel classes, fees or enrolments. Those stay with admins.

New in this update: set `APP_KEY` in `.env` (needed only if you store meeting passcodes):
`php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"`

### Known limits (by design, until confirmed with the client)
- "Record a refund" only records a refund you already paid out; it does not call the gateway.
- Deposit/instalment payment plans are not offered at checkout (the cohort form hides that setting).
- Instructors have no self-service password reset yet (admin sets the password).

## Jobs board (Nigeria) with AI

`/jobs` lists openings collected automatically, cleaned and categorised by AI, with scam checks, saved jobs and personal recommendations. The site is now positioned around **learning at your own pace first**, with live cohorts as the alternative.

**How it works**
1. **Collect:** `cron/jobs_sync.php` (every 30 min) pulls from every enabled source in *Admin > Job sources*: RSS/Atom feeds, the Jooble API, any JSON API (field-mapped in settings), or pages exposing schema.org `JobPosting` data. Requests identify themselves (`AfriBoltJobsBot`), honour robots.txt, rate-limit per host and refuse private network addresses.
2. **Clean:** HTML is stripped, places/states, pay, type and level are parsed with rules, and duplicates (same title + company + state) are skipped.
3. **AI:** Claude (`ANTHROPIC_API_KEY`) rewrites a short plain-text summary in its own words, normalises the title, picks a category, extracts skills, salary, deadline and state, and gives a **scam-risk** and **quality** score. Job text is treated as untrusted data (prompt-injection safe) and every field is validated before saving. Rules can only *raise* the scam score.
4. **Publish or hold:** low-risk, good-quality jobs publish automatically; risky/low-quality ones wait in *Admin > Jobs* for review. Without an AI key, rule-based cleaning is used and far fewer jobs auto-publish.
5. **Recommend:** each learner is scored against their chosen interests/skills and the topics of the courses they take; Claude writes a one-line "why this fits you" and a tip for the top matches (only interests/skills are sent, never names or emails). Job pages also suggest your courses that build the skills a job asks for. `cron/jobs_digest.php` emails opted-in learners.

**Testing a source:** in *Admin > Job sources* press **Test** to see exactly what a source returns (HTTP status, counts, first posting) without saving anything. For Jooble the system tries several endpoints and locations and tells you which worked. If Jooble returns nothing for Nigeria, check that the key is enabled for Nigeria in your Jooble account, or add another source: a RapidAPI **JSearch** example (covers Nigeria) is in the settings examples, and any RSS feed or JSON API can be added the same way.

**Important:** only add sources whose terms allow automated access (official APIs, public feeds, or written permission). The site shows our own short summary plus a link to the original posting and never republishes full job text. Set `ANTHROPIC_API_KEY` (and optionally `JOOBLE_API_KEY`) in `.env`; costs are capped by `ai_max_per_run` in `config/jobs.php`. Run `php database/seed.php --sample` for sample jobs and a disabled Jooble source.

## Self-paced courses (Udemy-style)

Every course has a **delivery mode**: live cohorts, self-paced (on demand), or both.

- **Catalog and course page:** search, filters (category, level, price, rating, live vs self-paced), sort; course page with promo video, what you'll learn, curriculum accordion with free previews, instructor, reviews, sale countdown and a sticky buy card.
- **Learner experience:** `My learning` with progress; a lesson player (video via YouTube/Vimeo/direct MP4, articles, quizzes with a 70% pass mark, downloadable files); progress and resume saved automatically; reviews and ratings; a printable **certificate** with a public verification link (`/certificate/CODE`).
- **Access:** free enrol, one-time purchase (same payment provider, verified server-side), admin grant, or automatically for confirmed live-cohort students (switchable per course). Lifetime access.
- **Admin:** Courses -> *Curriculum* builds sections and lessons (reorder, free preview, publish/draft), uploads downloadable files (stored privately), and quiz questions. *Self-paced learners* grants/revokes access; *Reviews* hides abusive reviews. Payments, reports and CSV exports include course purchases.
- **Not included yet (good next steps):** instructors authoring their own courses, learner Q&A, coupons, a shopping cart/wishlist, video upload/streaming hosting (use YouTube unlisted or Vimeo for now), subtitles.

`php database/seed.php --sample` also creates a sample self-paced course with article and quiz lessons. Add a video lesson from the Curriculum screen.

## Policy pages (FAQ, Privacy, Terms, Refunds)

Drafted from how the platform actually behaves (seat confirmed only after payment verification, join window, waitlist, card data never stored). The *business* terms are proposals, **not legal advice**: refund windows and percentages, retention periods, minimum age, governing law, hosting location. While `LEGAL_DRAFT=true` in `.env`, each of these is highlighted in yellow with a "Draft for review" banner. Get the client (and ideally a Nigerian lawyer) to confirm them, edit the wording in `app/Views/public/pages/`, then set `LEGAL_DRAFT=false` to remove the highlights and banner. FAQ answers live in `PageController::faq()`.

## Before going live

- Document root must be `public/` (the root `.htaccess` is only a fallback). Serve over HTTPS.
- `APP_ENV=production`, `APP_DEBUG=false`, change the seeded admin password, delete the sample cohort.
- Replace TODO policy/FAQ pages with approved text. Confirm: gateway + currencies, join window, refund policy, email provider (`MailService::deliver`).
- Add login rate-limiting by IP (current throttle is per-session) and role checks per admin role (`Auth::adminHasRole`).
- Back up the database and test a restore.


## Faster course building (admin)

- **Quiz questions from a .txt file**: Admin > Courses > Curriculum > open a quiz lesson > "Import many questions". Sample: `/admin/import-samples/quiz`. Preview first, then append or replace.
- **Whole course outline from a .txt file**: Curriculum > "Import outline (.txt)" (sections, videos, articles, quizzes with questions). Sample: `/admin/import-samples/outline`. Imports as drafts unless you tick "publish complete lessons".
- **Publish all drafts**: one button on the Curriculum page (only lessons that are complete).
- **Duplicate course**: Courses list > Duplicate (copies settings, sections, lessons, quiz questions into a new draft; uploaded files are not copied).
- **Delete a job source**: Admin > Job sources > Delete (keeps its jobs) or "Delete + its jobs".
- **Career Launch** (`/career-accelerator`): public programme page with the six stages, value table and founding-price registration form. Registrations land in Admin > People > Career Launch (run migration 005). The team sends the payment link, then marks the person *Paid*; the "places left" counter counts only *Paid*.

## Email (SMTP)

Set `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION` (`tls` for 587, `ssl` for 465), `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS` in `.env`, then use Admin > Email log > "Send a test email". Queued emails go out through `cron/send_queued_emails.php` (run it every minute).

## Student notification bell

The bell sits in the student header (and in the lesson player). Its number = unread notifications + new general announcements. Run `database/migrations/006_announcement_seen.sql` so the announcement part works (the bell still shows notifications without it).

- **Publish all pending jobs**: Admin > Jobs shows "Publish all pending (N)" (and "except flagged" when some are risky). Jobs whose deadline has passed are skipped.

- **Career Launch needs an account**: visitors without one are sent to sign up / log in and come back to the join form, which already knows their name, email and phone. Admin > Career Launch moves paid students through the six stages (they get a notification each time) and the student dashboard shows their progress. Run migration 007.
- **Career Launch payment link**: Admin > Career Launch > Add payment link (run migration 008). The student gets an email, a notification and a Pay now button on their dashboard. Email log > Resend sends any logged email again.

## Email design

All emails share `app/Views/layouts/email.php`. Templates in `app/Views/emails/` use three small pieces: `_button.php`, `_details.php` (key facts box) and `_fallback.php` (copy-paste link). Add `<!--preheader:Short inbox preview text-->` at the top of a template to set the line shown next to the subject in the inbox.

## Career Launch price, timer and Paystack

- **Price & offer timer**: Admin > Career Launch > "Change price & offer timer". Set the founding price, an end date and time, the number of founding places and the regular price that applies afterwards. Students see a live countdown; the price switches by itself when it runs out (or when the places are all paid).
- **Paystack**: put `PAYSTACK_PUBLIC_KEY` and `PAYSTACK_SECRET_KEY` in `.env`, then in the Paystack dashboard (Settings > API Keys & Webhooks) set the webhook URL to `https://YOUR-DOMAIN/webhooks/paystack`. Students press **Pay now** on their dashboard; when Paystack confirms, Stage 2 unlocks and they get a receipt email. Run migration 009 (it also adds the Paystack gateway row the webhook needs).
- **Emails for notifications and announcements**: every new notification emails the student ("You have a new notification from Afribolt"); announcements say "You have one announcement from Afribolt". An announcement for "Everyone" emails all active students. Students can switch these emails off on their profile page. Emails are sent by `cron/send_queued_emails.php` (run every minute, 60 per run).

## Employers (companies posting jobs)

- Companies register at `/employer/register`, complete their profile and upload documents (CAC certificate and a director/authorised-person ID are required) at `/employer/verification`, then submit for review. Documents are stored privately in `storage/private_uploads/employer_docs` and can only be opened by admins (Admin > Jobs > Employers).
- Admins approve, ask for changes, or reject (the company is emailed). Only **verified** companies can post jobs at `/employer/jobs`.
- Admin > Employers has a switch: review every employer job before it goes live, or let verified companies publish instantly.
- Students apply on Afribolt (note + optional PDF/Word CV) and follow their applications at `/student/applications`. Employers see applicants, download CVs (private storage) and set a status (shortlisted, interview, not selected, hired); students are notified.
- Make sure `storage/private_uploads` is writable by the web server and is NOT inside the public web root. Run migration 010.

## Admin tables: more-options menu and Delete

Admin tables show the main action(s) as buttons and put the rest behind a three-dots menu. Every delete checks that nothing still depends on the record and explains what to do instead when it cannot be removed (for example: archive a course that has learners, cancel a class that has attendance, suspend a student who has payments). Payments, enrolments, learner access and audit logs are never deletable, because they are your financial records.

## Editing the welcome email

Admin > System > Email templates > Welcome email. Write the subject, heading, message and an optional button; use placeholders like `{first_name}` and `{courses_link}`. You can preview it, send yourself a test, or reset to the default wording. No database migration is needed (wording is stored in platform settings).

## Certificate fee with free places, reminders, contact files

- **Certificate fee**: Admin > Courses > Edit has *Certificate fee* and *Free certificates for the first ... learners*. Free places are claimed when someone enrols in the free self-paced route. Learners without a place finish the course for free and pay for the certificate (Paystack) from My learning or the lesson page. Learners who bought the course, joined a live cohort, or were granted access always get the certificate included, and so does anyone who enrolled before the fee was set. A fee of 0 keeps certificates free for everyone.
- **Completion email**: sent the first time a learner finishes a course, with the certificate link (or the link to pay for it).
- **"Pick up where you left off" email**: `cron/learning_reminders.php` (run hourly) emails learners who have not opened a course for 2 days, once per quiet stretch, never for finished courses or people quiet for over 30 days, and it respects the profile switch for emails.
- **Contact form attachment**: visitors can attach a PDF, Word (.docx), JPG or PNG up to 5 MB. Staff read messages and download files at Admin > People > Enquiries. Make sure PHP's `upload_max_filesize` and `post_max_size` allow at least 5 MB.

## Replying to contact-form messages

Open a message at Admin > People > Enquiries and write your reply on the page. It is emailed to the visitor straight away, signed with your name, and kept under the message with who sent it and when. The Enquiries list shows who replied last. When the visitor answers the email, the reply goes to `MAIL_REPLY_TO` (a shared support mailbox) if you set one in `.env`, otherwise to the email address of the admin who replied. Run migration 012.

## Testimonials, AI CV revamp, reference letters, file converters

- **Testimonials**: public page `/testimonials`. Students send feedback from `/student/testimonials`; staff add their own and approve or hide student ones at Admin > People > Testimonials.
- **Paid services** (Admin > Money > Paid services): set the price, how many days a purchase stays valid, and a sale start/end date for the **AI CV revamp**. It is **paid only**: no free access, not even for course students. The AI step refuses to run unless the order was confirmed by Paystack, not refunded, and still valid. Needs `ANTHROPIC_API_KEY` and Paystack keys. The uploaded CV is deleted as soon as the new one is made.
- **Reference letters**: free for course students (switchable), otherwise paid. Every letter waits for an admin to read, edit and approve it (Admin > People > Reference letters); it is then signed with that admin's name and can be checked at `/reference/{code}`.
- **File converters** (PDF to Word, Word to PDF, JPEG to GIF): unlocked by a course registration or a valid paid service. Best quality needs LibreOffice and `pdftotext` on the server; otherwise a basic text-only fallback is used (shown on the Paid services page). Files are never stored.
- Run migration 013. The converters and paid services are OFF until you switch them on.

## Look, SEO and email logo

- **Styling**: `public/assets/css/polish.css` (loaded after `app.css`) gives the public site, student, employer and sign-in pages a sleeker look: glassy sticky header, refined buttons and forms, soft card shadows, a subtle hero glow, gradient footer. The admin area is unchanged. Remove the `polish.css` link in `app/Views/partials/head.php` to switch it off.
- **SEO**: every page gets a title, description, canonical link, robots rule, Open Graph / Twitter card and (where it applies) structured data: Organization and WebSite on the home page, Course and breadcrumbs on course pages, JobPosting on jobs posted by verified employers, FAQPage on the FAQ. Pages can pass a `seo` array from their controller (see `app/Services/Seo.php`). Logged-in areas, sign-in pages and search/filter result pages are set to `noindex`.
- **/sitemap.xml and /robots.txt** are generated automatically. robots.txt blocks everything unless `APP_ENV=production`. Set **`APP_URL`** in `.env` to your live address (for example `https://www.afribolt.com`): sitemap, social previews and the email logo all need it. Optionally set `GOOGLE_SITE_VERIFICATION`, then submit `/sitemap.xml` in Google Search Console.
- **Speed**: `asset()` now adds a version number to CSS/JS/images, so `public/.htaccess` can cache them for a year safely. The logo is a 25 KB PNG (was a 1280 px JPEG cropped with CSS). Build Tailwind for production as before (`npm run build` or the standalone CLI) and use `APP_ENV=production`.
- **Email logo**: emails use `public/assets/img/logo-email.png` on a white header. It must load from a full public address, so `APP_URL` has to be your live https address (images do not show on `localhost`).
