-- Run once in the existing BarangayConnect database using phpMyAdmin.
CREATE TABLE IF NOT EXISTS password_resets (
    resident_id INT PRIMARY KEY,
    token_hash CHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE
) ENGINE=InnoDB;
