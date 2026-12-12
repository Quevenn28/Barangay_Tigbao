-- Apply once after manual-gcash.sql. Existing records remain GCash.
ALTER TABLE certificate_requests MODIFY payment_method ENUM('cash','gcash','card','bank_transfer') NOT NULL DEFAULT 'cash';
ALTER TABLE payment_transactions MODIFY method ENUM('cash','gcash','card','bank_transfer') NOT NULL DEFAULT 'cash';
ALTER TABLE gcash_submissions
 ADD payment_method ENUM('gcash','bank_transfer') NOT NULL DEFAULT 'gcash' AFTER request_id,
 ADD INDEX idx_manual_status(status,created_at),
 ADD INDEX idx_manual_method_reference(payment_method,reference_number);
