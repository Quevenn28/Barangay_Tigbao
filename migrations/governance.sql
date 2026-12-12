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
 ADD certificate_number VARCHAR(50) NULL UNIQUE,
 ADD prepared_by INT NULL,
 ADD prepared_at DATETIME NULL,
 ADD ready_at DATETIME NULL,
 ADD released_by INT NULL,
 ADD released_at DATETIME NULL,
 ADD signing_reference VARCHAR(255) NULL,
 ADD FOREIGN KEY(requester_master_id) REFERENCES resident_masterlist(id),
 ADD FOREIGN KEY(beneficiary_id) REFERENCES resident_masterlist(id),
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
