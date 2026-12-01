-- Admins reply to contact-form messages from the admin area; every reply is kept with the name of the admin who sent it.
-- Run after 011.
USE live_learning_platform;

ALTER TABLE email_logs ADD COLUMN reply_to VARCHAR(191) NULL AFTER subject;

ALTER TABLE enquiries
    ADD COLUMN last_reply_at DATETIME NULL,
    ADD COLUMN last_replied_by VARCHAR(150) NULL;

CREATE TABLE enquiry_replies (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    enquiry_id BIGINT UNSIGNED NOT NULL,
    admin_user_id BIGINT UNSIGNED NULL,
    admin_name VARCHAR(150) NOT NULL,        -- name at the time, so history stays correct if the admin is later removed
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    email_log_id BIGINT UNSIGNED NULL,
    delivery ENUM('sent','queued') NOT NULL DEFAULT 'sent',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_enquiry_replies_enquiry (enquiry_id, created_at),
    CONSTRAINT fk_enquiry_replies_enquiry FOREIGN KEY (enquiry_id) REFERENCES enquiries (id) ON DELETE CASCADE,
    CONSTRAINT fk_enquiry_replies_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users (id) ON DELETE SET NULL
) ENGINE=InnoDB;
