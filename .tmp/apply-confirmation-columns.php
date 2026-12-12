<?php
$pdo = new PDO('mysql:host=localhost;port=3306;dbname=barangayconnect;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$before = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
$pdo->exec('ALTER TABLE certificate_requests ADD COLUMN simulated_treasurer_confirmed_at DATETIME NULL, ADD COLUMN simulated_treasurer_id INT NULL, ADD CONSTRAINT fk_simulated_treasurer FOREIGN KEY(simulated_treasurer_id) REFERENCES admin_users(admin_id)');
$after = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
echo "staff_accounts_before=$before\nstaff_accounts_after=$after\n";
