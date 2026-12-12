-- Additive migration: existing resident accounts keep their current access.
CREATE TABLE IF NOT EXISTS resident_applications (
    resident_id INT PRIMARY KEY,
    details LONGTEXT NOT NULL,
    valid_id VARCHAR(255) NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    review_notes TEXT NULL,
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES admin_users(admin_id) ON DELETE SET NULL,
    INDEX idx_application_status (status, submitted_at)
) ENGINE=InnoDB;
