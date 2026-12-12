-- Apply once after governance.sql (and governance-immutability.sql if installed).
ALTER TABLE certificate_requests ADD payment_method ENUM('cash','gcash','card') NOT NULL DEFAULT 'cash';
ALTER TABLE payment_transactions MODIFY method ENUM('cash','gcash','card') NOT NULL DEFAULT 'cash', MODIFY treasurer_id INT NULL;
CREATE TABLE staff_notifications (
 notification_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 role ENUM('treasurer','secretary') NOT NULL,
 request_id INT NOT NULL,
 title VARCHAR(150) NOT NULL,
 message VARCHAR(1000) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(request_id) REFERENCES certificate_requests(request_id),
 INDEX idx_staff_notifications(role,notification_id)
) ENGINE=InnoDB;
