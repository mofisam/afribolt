-- Testimonials, paid AI CV revamp, reference letters (with admin approval) and file-conversion tool usage.
-- Run after 012. Needs MySQL 8.0.19+ / MariaDB 10.2+ (DROP CONSTRAINT).
USE live_learning_platform;

CREATE TABLE testimonials (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    name VARCHAR(120) NOT NULL,
    role_line VARCHAR(150) NULL,            -- e.g. "Customer Service Basics graduate"
    body TEXT NOT NULL,
    rating TINYINT UNSIGNED NULL,           -- 1-5
    photo_url VARCHAR(255) NULL,
    status ENUM('pending','published','rejected') NOT NULL DEFAULT 'pending',
    source ENUM('student','admin') NOT NULL DEFAULT 'student',
    display_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_testimonials_status (status, display_order, created_at),
    CONSTRAINT fk_testimonials_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- One row per purchase of a paid service (or a free reference-letter entitlement for course students).
CREATE TABLE service_orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    service ENUM('cv_revamp','reference_letter') NOT NULL,
    status ENUM('awaiting_payment','active','completed','cancelled','expired') NOT NULL DEFAULT 'awaiting_payment',
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    currency CHAR(3) NOT NULL DEFAULT 'NGN',
    is_free TINYINT(1) NOT NULL DEFAULT 0,
    paid_at DATETIME NULL,
    valid_until DATETIME NULL,              -- last moment the purchase can be used
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_service_orders_user (user_id, service, status),
    CONSTRAINT fk_service_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cv_revamps (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    job_title VARCHAR(150) NOT NULL,
    job_description TEXT NOT NULL,
    cv_original_name VARCHAR(255) NULL,
    cv_stored_name VARCHAR(80) NULL,        -- removed as soon as the new CV is made
    cv_mime VARCHAR(100) NULL,
    status ENUM('awaiting_payment','paid','processing','ready','failed') NOT NULL DEFAULT 'awaiting_payment',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    result_json LONGTEXT NULL,
    error_message VARCHAR(300) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cv_revamps_order (order_id),
    KEY idx_cv_revamps_user (user_id, created_at),
    CONSTRAINT fk_cv_revamps_order FOREIGN KEY (order_id) REFERENCES service_orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_cv_revamps_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reference_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    purpose VARCHAR(200) NOT NULL,
    addressee VARCHAR(150) NULL,
    student_notes VARCHAR(1000) NULL,       -- what the student wants mentioned; only admins see it
    body TEXT NOT NULL,                     -- the letter text; an admin may edit it before approving
    status ENUM('awaiting_payment','pending_review','approved','rejected') NOT NULL DEFAULT 'awaiting_payment',
    reference_code VARCHAR(30) NULL,
    reviewed_by_admin_id BIGINT UNSIGNED NULL,
    reviewed_by_name VARCHAR(150) NULL,     -- name printed on the letter
    reviewed_at DATETIME NULL,
    review_note VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reference_order (order_id),
    UNIQUE KEY uq_reference_code (reference_code),
    KEY idx_reference_status (status, created_at),
    CONSTRAINT fk_reference_order FOREIGN KEY (order_id) REFERENCES service_orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_reference_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_reference_admin FOREIGN KEY (reviewed_by_admin_id) REFERENCES admin_users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE tool_usage (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    tool VARCHAR(30) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tool_usage (user_id, tool, created_at),
    CONSTRAINT fk_tool_usage_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Paystack payments for the services above.
ALTER TABLE payments DROP CONSTRAINT chk_payment_target;
ALTER TABLE payments
    MODIFY payment_type ENUM('course_fee','deposit','balance','refund','adjustment','career_launch','certificate','service') NOT NULL DEFAULT 'course_fee',
    ADD COLUMN service_order_id BIGINT UNSIGNED NULL AFTER career_launch_id,
    ADD KEY idx_payments_service_order (service_order_id),
    ADD CONSTRAINT fk_payments_service_order FOREIGN KEY (service_order_id) REFERENCES service_orders (id) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE payments
    ADD CONSTRAINT chk_payment_target CHECK (enrolment_id IS NOT NULL OR course_access_id IS NOT NULL OR career_launch_id IS NOT NULL OR service_order_id IS NOT NULL);
