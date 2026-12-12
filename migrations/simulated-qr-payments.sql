-- Apply once after the current payment and manual-bank-payment migrations.
-- Additive only: existing residents, staff accounts, requests, and payment history remain unchanged.
ALTER TABLE certificate_requests
 MODIFY payment_method ENUM('cash','gcash','card','bank_transfer','simulated_qr') NOT NULL DEFAULT 'cash';

ALTER TABLE payment_transactions
 MODIFY method ENUM('cash','gcash','card','bank_transfer','simulated_qr') NOT NULL DEFAULT 'cash';

ALTER TABLE certificate_requests
 ADD COLUMN simulated_treasurer_confirmed_at DATETIME NULL,
 ADD COLUMN simulated_treasurer_id INT NULL,
 ADD CONSTRAINT fk_simulated_treasurer FOREIGN KEY(simulated_treasurer_id) REFERENCES admin_users(admin_id);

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
CREATE TRIGGER simulated_payment_attempts_no_delete BEFORE DELETE ON simulated_payment_attempts FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Simulated payment transactions cannot be deleted';
