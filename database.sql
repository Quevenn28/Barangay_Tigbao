-- BarangayConnect Database Schema
-- Version 1.0 | Production Ready

CREATE DATABASE IF NOT EXISTS barangayconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE barangayconnect;

-- =============================================
-- ADMIN USERS
-- =============================================
CREATE TABLE IF NOT EXISTS admin_users (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin','admin','staff') DEFAULT 'staff',
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- RESIDENTS
-- =============================================
CREATE TABLE IF NOT EXISTS residents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    purok VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    profile_photo VARCHAR(255) NULL,
    is_verified TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    verification_token VARCHAR(100) NULL,
    reset_token VARCHAR(100) NULL,
    reset_expires DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- CERTIFICATE REQUESTS
-- =============================================
CREATE TABLE IF NOT EXISTS certificate_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    resident_id INT NOT NULL,
    tracking_number VARCHAR(20) NOT NULL UNIQUE,
    certificate_type ENUM(
        'barangay_clearance',
        'certificate_of_residency',
        'indigency_certificate',
        'business_clearance',
        'good_moral_certificate'
    ) NOT NULL,
    purpose TEXT NOT NULL,
    supporting_docs VARCHAR(255) NULL,
    status ENUM('pending','processing','approved','rejected','released') DEFAULT 'pending',
    request_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    release_date DATE NULL,
    remarks TEXT NULL,
    processed_by INT NULL,
    qr_code VARCHAR(255) NULL,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES admin_users(admin_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- ISSUE REPORTS
-- =============================================
CREATE TABLE IF NOT EXISTS issue_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    resident_id INT NOT NULL,
    tracking_number VARCHAR(20) NOT NULL UNIQUE,
    category ENUM(
        'road_damage',
        'garbage',
        'flooding',
        'street_light',
        'noise_complaint',
        'public_safety',
        'other'
    ) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255) NOT NULL,
    latitude DECIMAL(10,8) NULL,
    longitude DECIMAL(11,8) NULL,
    image VARCHAR(255) NULL,
    resolution_image VARCHAR(255) NULL,
    status ENUM('pending','acknowledged','in_progress','resolved','closed') DEFAULT 'pending',
    priority ENUM('low','medium','high','critical') DEFAULT 'medium',
    remarks TEXT NULL,
    assigned_to INT NULL,
    submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES admin_users(admin_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- ANNOUNCEMENTS
-- =============================================
CREATE TABLE IF NOT EXISTS announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    image VARCHAR(255) NULL,
    category ENUM('general','event','notice','emergency','health','safety') DEFAULT 'general',
    posted_by INT NOT NULL,
    is_pinned TINYINT(1) DEFAULT 0,
    is_published TINYINT(1) DEFAULT 1,
    views INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES admin_users(admin_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- NOTIFICATIONS
-- =============================================
CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    resident_id INT NULL,
    admin_id INT NULL,
    type ENUM('request_update','report_update','announcement','system') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    reference_id INT NULL,
    reference_type VARCHAR(50) NULL,
    status ENUM('unread','read') DEFAULT 'unread',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admin_users(admin_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- ACTIVITY LOGS
-- =============================================
CREATE TABLE IF NOT EXISTS activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('resident','admin') NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- SETTINGS
-- =============================================
CREATE TABLE IF NOT EXISTS settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NOT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- DEFAULT DATA
-- =============================================


INSERT INTO admin_users (fullname, username, password, role) VALUES
('Barangay Administrator', 'admin', '$2y$12$.8CuDJi6dDflJoILvuLGwu0E7D5MwVjo2/Z68BXF2qSAPMELdkcq.', 'super_admin'),
('Juan dela Cruz', 'staff1', '$2y$12$.8CuDJi6dDflJoILvuLGwu0E7D5MwVjo2/Z68BXF2qSAPMELdkcq.', 'staff');




-- Indexes for performance
CREATE INDEX idx_cert_resident ON certificate_requests(resident_id);
CREATE INDEX idx_cert_status ON certificate_requests(status);
CREATE INDEX idx_cert_tracking ON certificate_requests(tracking_number);
CREATE INDEX idx_report_resident ON issue_reports(resident_id);
CREATE INDEX idx_report_status ON issue_reports(status);
CREATE INDEX idx_notif_resident ON notifications(resident_id);
CREATE INDEX idx_notif_status ON notifications(status);
CREATE INDEX idx_logs_user ON activity_logs(user_type, user_id);
-- Run once in the existing BarangayConnect database using phpMyAdmin.
CREATE TABLE IF NOT EXISTS password_resets (
    resident_id INT PRIMARY KEY,
    token_hash CHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE
) ENGINE=InnoDB;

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

-- Apply once after resident-applications.sql. Additive; no inferred payments.
ALTER TABLE admin_users MODIFY role ENUM('super_admin','admin','staff','captain','treasurer','secretary') NOT NULL DEFAULT 'staff';

CREATE TABLE resident_masterlist (
 id INT AUTO_INCREMENT PRIMARY KEY,
 resident_code VARCHAR(40) NOT NULL UNIQUE,
 account_id INT NULL UNIQUE,
 first_name VARCHAR(100) NOT NULL,
 middle_name VARCHAR(100) NOT NULL DEFAULT '',
 last_name VARCHAR(100) NOT NULL,
 suffix VARCHAR(20) NOT NULL DEFAULT '',
 full_name VARCHAR(200) NOT NULL,
 date_of_birth DATE NULL,
 sex VARCHAR(30) NULL,
 address VARCHAR(500) NOT NULL,
 purok VARCHAR(50) NOT NULL,
 contact_number VARCHAR(20) NULL,
 email VARCHAR(150) NULL,
 residency_status ENUM('active','inactive','relocated','deceased') NOT NULL DEFAULT 'active',
 verification_status ENUM('pending','verified') NOT NULL DEFAULT 'pending',
 source VARCHAR(80) NOT NULL,
 verified_by INT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(account_id) REFERENCES residents(id),
 FOREIGN KEY(verified_by) REFERENCES admin_users(admin_id),
 INDEX idx_master_match(full_name,date_of_birth),
 INDEX idx_master_eligibility(verification_status,residency_status)
) ENGINE=InnoDB;
-- Preserve existing verification decisions and IDs. Names are not guessed/split.
INSERT INTO resident_masterlist(resident_code,account_id,first_name,last_name,full_name,address,purok,contact_number,email,residency_status,verification_status,source)
 SELECT CONCAT('BC-',LPAD(r.id,8,'0')),r.id,'','',r.full_name,r.address,r.purok,NULLIF(r.phone,''),NULLIF(r.email,''),
 IF(r.is_active=1,'active','inactive'),IF(r.is_verified=1 AND (a.status IS NULL OR a.status='approved'),'verified','pending'),'legacy account'
 FROM residents r LEFT JOIN resident_applications a ON a.resident_id=r.id;

ALTER TABLE certificate_requests
 MODIFY status ENUM('pending','processing','approved','rejected','released','cancelled') DEFAULT 'pending',
 ADD requester_master_id INT NULL,
 ADD beneficiary_id INT NULL,
 ADD beneficiary_snapshot LONGTEXT NULL,
 ADD fee_due DECIMAL(12,2) NULL,
 ADD payment_status ENUM('legacy_review','pending','confirmed','exempt','reversed') NOT NULL DEFAULT 'legacy_review',
 ADD verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
 ADD exemption_reason VARCHAR(255) NULL,
 ADD representative_relationship VARCHAR(100) NULL,
 ADD representative_reason VARCHAR(1000) NULL,
 ADD authorization_reference VARCHAR(255) NULL,
 ADD authorized_recipient VARCHAR(200) NULL,
 ADD simulated_treasurer_confirmed_at DATETIME NULL,
 ADD simulated_treasurer_id INT NULL,
 ADD certificate_number VARCHAR(50) NULL UNIQUE,
 ADD prepared_by INT NULL,
 ADD prepared_at DATETIME NULL,
 ADD ready_at DATETIME NULL,
 ADD released_by INT NULL,
 ADD released_at DATETIME NULL,
 ADD signing_reference VARCHAR(255) NULL,
 ADD FOREIGN KEY(requester_master_id) REFERENCES resident_masterlist(id),
 ADD FOREIGN KEY(beneficiary_id) REFERENCES resident_masterlist(id),
 ADD FOREIGN KEY(simulated_treasurer_id) REFERENCES admin_users(admin_id),
 ADD FOREIGN KEY(prepared_by) REFERENCES admin_users(admin_id),
 ADD FOREIGN KEY(released_by) REFERENCES admin_users(admin_id),
 ADD INDEX idx_payment_queue(payment_status,verification_status,status);
UPDATE certificate_requests c JOIN resident_masterlist m ON m.account_id=c.resident_id SET c.requester_master_id=m.id,c.beneficiary_id=m.id;

CREATE TABLE payment_transactions (
 transaction_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 transaction_code VARCHAR(40) NOT NULL UNIQUE,
 request_id INT NOT NULL,
 required_fee DECIMAL(12,2) NOT NULL,
 amount_received DECIMAL(12,2) NOT NULL,
 method ENUM('cash') NOT NULL DEFAULT 'cash',
 receipt_reference VARCHAR(100) NOT NULL UNIQUE,
 treasurer_id INT NOT NULL,
 remarks VARCHAR(1000) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(request_id) REFERENCES certificate_requests(request_id),
 FOREIGN KEY(treasurer_id) REFERENCES admin_users(admin_id),
 INDEX idx_payment_date(created_at,treasurer_id)
) ENGINE=InnoDB;
CREATE TABLE payment_reversals (
 reversal_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 transaction_id BIGINT NOT NULL UNIQUE,
 requested_by INT NOT NULL,
 reason VARCHAR(1000) NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 decided_by INT NULL,
 decision_reason VARCHAR(1000) NULL,
 refund_reference VARCHAR(100) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 decided_at DATETIME NULL,
 FOREIGN KEY(transaction_id) REFERENCES payment_transactions(transaction_id),
 FOREIGN KEY(requested_by) REFERENCES admin_users(admin_id),
 FOREIGN KEY(decided_by) REFERENCES admin_users(admin_id)
) ENGINE=InnoDB;
CREATE TABLE audit_events (
 audit_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 actor_id INT NULL,
 actor_role VARCHAR(30) NOT NULL,
 action VARCHAR(100) NOT NULL,
 record_type VARCHAR(50) NOT NULL,
 record_id BIGINT NULL,
 previous_values LONGTEXT NULL,
 new_values LONGTEXT NULL,
 reason VARCHAR(1000) NULL,
 request_id INT NULL,
 ip_address VARCHAR(45) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit_filter(created_at,actor_id,action),
 INDEX idx_audit_request(request_id)
) ENGINE=InnoDB;
CREATE TABLE transaction_flags (
 flag_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 rule_code VARCHAR(80) NOT NULL,
 record_key VARCHAR(100) NOT NULL,
 request_id INT NULL,
 actor_id INT NULL,
 details VARCHAR(1000) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY idx_flag_rule(rule_code,record_key)
) ENGINE=InnoDB;
INSERT INTO transaction_flags(rule_code,record_key,request_id,details) SELECT 'legacy_unresolved',CONCAT('request:',request_id),request_id,'Historical fee/payment/beneficiary authorization requires review; no payment inferred.' FROM certificate_requests;
CREATE TABLE resident_imports (
 import_id INT AUTO_INCREMENT PRIMARY KEY,
 admin_id INT NOT NULL,
 total_rows INT NOT NULL,
 valid_rows INT NOT NULL,
 invalid_rows INT NOT NULL,
 duplicate_rows INT NOT NULL,
 imported_rows INT NOT NULL,
 authoritative TINYINT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(admin_id) REFERENCES admin_users(admin_id)
) ENGINE=InnoDB;

-- Apply after governance.sql. DDL user needs TRIGGER privilege.
CREATE TRIGGER audit_events_no_update BEFORE UPDATE ON audit_events FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Audit events are append-only';
CREATE TRIGGER audit_events_no_delete BEFORE DELETE ON audit_events FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Audit events are append-only';
CREATE TRIGGER activity_logs_no_update BEFORE UPDATE ON activity_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Activity logs are append-only';
CREATE TRIGGER activity_logs_no_delete BEFORE DELETE ON activity_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Activity logs are append-only';
CREATE TRIGGER payments_no_update BEFORE UPDATE ON payment_transactions FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Use documented reversal - original payments are immutable';
CREATE TRIGGER payments_no_delete BEFORE DELETE ON payment_transactions FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Payment records cannot be deleted';

-- Apply once after governance.sql (and governance-immutability.sql if installed).
ALTER TABLE certificate_requests ADD payment_method ENUM('cash','gcash','bank_transfer') NOT NULL DEFAULT 'cash';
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

-- Apply once after manual-gcash.sql. Older non-cash records remain available for reconciliation.
ALTER TABLE certificate_requests MODIFY payment_method ENUM('cash','gcash','bank_transfer','simulated_qr') NOT NULL DEFAULT 'cash';
ALTER TABLE payment_transactions MODIFY method ENUM('cash','gcash','bank_transfer','simulated_qr') NOT NULL DEFAULT 'cash';
ALTER TABLE gcash_submissions
 ADD payment_method ENUM('gcash','bank_transfer') NOT NULL DEFAULT 'gcash' AFTER request_id,
 ADD INDEX idx_manual_status(status,created_at),
 ADD INDEX idx_manual_method_reference(payment_method,reference_number);

CREATE TABLE simulated_payment_intents (
 intent_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 request_id INT NOT NULL UNIQUE,
 resident_id INT NOT NULL,
 payment_reference VARCHAR(40) NOT NULL UNIQUE,
 payment_token CHAR(64) NOT NULL UNIQUE,
 amount DECIMAL(12,2) NOT NULL,
 payment_method ENUM('simulated_qr') NOT NULL DEFAULT 'simulated_qr',
 qr_svg MEDIUMTEXT NOT NULL,
 status ENUM('pending','failed','awaiting_review','confirmed','rejected') NOT NULL DEFAULT 'pending',
 latest_payment_id BIGINT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 reviewed_by INT NULL,
 reviewed_at DATETIME NULL,
 review_remarks VARCHAR(1000) NULL,
 FOREIGN KEY(request_id) REFERENCES certificate_requests(request_id),
 FOREIGN KEY(resident_id) REFERENCES residents(id),
 FOREIGN KEY(reviewed_by) REFERENCES admin_users(admin_id),
 INDEX idx_sim_intent_status(status,updated_at)
) ENGINE=InnoDB;
CREATE TABLE simulated_payment_attempts (
 payment_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 intent_id BIGINT NOT NULL,
 request_id INT NOT NULL,
 resident_id INT NOT NULL,
 payment_reference VARCHAR(40) NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 payment_method ENUM('simulated_qr') NOT NULL DEFAULT 'simulated_qr',
 transaction_status ENUM('failed','awaiting_review','confirmed','rejected') NOT NULL,
 transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 treasurer_id INT NULL,
 treasurer_reviewed_at DATETIME NULL,
 treasurer_remarks VARCHAR(1000) NULL,
 FOREIGN KEY(intent_id) REFERENCES simulated_payment_intents(intent_id),
 FOREIGN KEY(request_id) REFERENCES certificate_requests(request_id),
 FOREIGN KEY(resident_id) REFERENCES residents(id),
 FOREIGN KEY(treasurer_id) REFERENCES admin_users(admin_id),
 INDEX idx_sim_review(transaction_status,treasurer_reviewed_at),
 INDEX idx_sim_request(request_id,payment_id)
) ENGINE=InnoDB;
CREATE TRIGGER simulated_payment_intents_protect BEFORE UPDATE ON simulated_payment_intents FOR EACH ROW SET NEW.request_id=OLD.request_id,NEW.resident_id=OLD.resident_id,NEW.payment_reference=OLD.payment_reference,NEW.payment_token=OLD.payment_token,NEW.amount=OLD.amount,NEW.payment_method=OLD.payment_method,NEW.qr_svg=OLD.qr_svg;
CREATE TRIGGER simulated_payment_intents_no_delete BEFORE DELETE ON simulated_payment_intents FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Simulated payment intents cannot be deleted';
CREATE TRIGGER simulated_payment_attempts_protect BEFORE UPDATE ON simulated_payment_attempts FOR EACH ROW SET NEW.intent_id=OLD.intent_id,NEW.request_id=OLD.request_id,NEW.resident_id=OLD.resident_id,NEW.payment_reference=OLD.payment_reference,NEW.amount=OLD.amount,NEW.payment_method=OLD.payment_method,NEW.transaction_date=OLD.transaction_date;
CREATE TRIGGER simulated_payment_attempts_no_delete BEFORE DELETE ON simulated_payment_attempts FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Simulated payment attempts cannot be deleted';

