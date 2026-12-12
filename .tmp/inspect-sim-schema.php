<?php
require 'app/bootstrap.php';
echo 'staff='.Database::count('SELECT COUNT(*) FROM admin_users').PHP_EOL;
echo 'qr_intents='.Database::count("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=? AND table_name='simulated_payment_intents'",[DB_NAME]).PHP_EOL;
foreach(Database::fetchAll('SELECT role,COUNT(*) n FROM admin_users GROUP BY role') as $row) echo $row['role'].'='.$row['n'].PHP_EOL;
echo Database::fetchOne("SHOW COLUMNS FROM certificate_requests LIKE 'payment_method'")['Type'].PHP_EOL;
echo Database::fetchOne("SHOW COLUMNS FROM payment_transactions LIKE 'method'")['Type'].PHP_EOL;
