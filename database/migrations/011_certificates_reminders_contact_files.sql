-- 1) Certificate fee + free places per course; each learner's free-certificate / paid status.
-- 2) Reminder tracking for "pick up where you left off" emails.
-- 3) File attachments on contact-form messages.
-- Run after 010.
USE live_learning_platform;

ALTER TABLE courses
    ADD COLUMN certificate_price DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER has_certificate,
    ADD COLUMN certificate_free_slots INT UNSIGNED NOT NULL DEFAULT 0 AFTER certificate_price,
    ADD COLUMN certificate_fee_since DATETIME NULL AFTER certificate_free_slots;

ALTER TABLE course_access
    ADD COLUMN certificate_free TINYINT(1) NOT NULL DEFAULT 0 AFTER certificate_code,
    ADD COLUMN certificate_paid_at DATETIME NULL AFTER certificate_free,
    ADD COLUMN reminder_sent_at DATETIME NULL AFTER certificate_paid_at,
    ADD KEY idx_access_reminder (status, completed_at, last_accessed_at);

ALTER TABLE payments
    MODIFY payment_type ENUM('course_fee','deposit','balance','refund','adjustment','career_launch','certificate') NOT NULL DEFAULT 'course_fee';

ALTER TABLE enquiries
    ADD COLUMN attachment_name VARCHAR(255) NULL AFTER message,
    ADD COLUMN attachment_stored VARCHAR(80) NULL AFTER attachment_name,
    ADD COLUMN attachment_mime VARCHAR(100) NULL AFTER attachment_stored,
    ADD COLUMN attachment_size INT UNSIGNED NULL AFTER attachment_mime;
