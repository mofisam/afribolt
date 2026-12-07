-- Website traffic (no IP addresses or cookies stored) and CV revamp retry tracking. Run after 013, with your database selected.

ALTER TABLE cv_revamps ADD COLUMN processing_started_at DATETIME NULL AFTER attempts;

CREATE TABLE page_views (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    path VARCHAR(190) NOT NULL,
    referrer_host VARCHAR(120) NULL,
    visitor_hash CHAR(64) NOT NULL,          -- changes every day, so nobody can be followed over time
    device ENUM('mobile','desktop') NOT NULL DEFAULT 'desktop',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_views_date (created_at)
) ENGINE=InnoDB;
