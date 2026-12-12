-- Safe to apply again. Apply after request-payments.sql.
CREATE TABLE IF NOT EXISTS gcash_submissions (
 submission_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 request_id INT NOT NULL,
 reference_number VARCHAR(30) NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 proof_file VARCHAR(100) NOT NULL,
 receiving_account VARCHAR(250) NOT NULL,
 status ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
 reason VARCHAR(1000) NULL,
 reviewed_by INT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at DATETIME NULL,
 FOREIGN KEY(request_id) REFERENCES certificate_requests(request_id),
 FOREIGN KEY(reviewed_by) REFERENCES admin_users(admin_id),
 INDEX idx_gcash_request(request_id,submission_id),
 INDEX idx_gcash_reference(reference_number)
) ENGINE=InnoDB;
