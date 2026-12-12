<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/bootstrap.php';
$pdo=Database::connect();
$pdo->query('SELECT payment_method FROM certificate_requests LIMIT 0');
$pdo->query('SELECT request_id FROM online_checkouts LIMIT 0');
$pdo->exec(file_get_contents(__DIR__.'/../migrations/manual-gcash.sql'));
foreach (['certificate_requests','payment_transactions','gcash_submissions'] as $table) {
    echo $table.': '.implode(', ',array_column($pdo->query('SHOW COLUMNS FROM '.$table)->fetchAll(),'Field')).PHP_EOL;
}
if (!$pdo->query("SHOW COLUMNS FROM gcash_submissions LIKE 'payment_method'")->fetch()) {
    $pdo->exec(file_get_contents(__DIR__.'/../migrations/manual-bank-payments.sql'));
}
echo 'Manual GCash schema ready in '.DB_NAME.' on port '.DB_PORT.PHP_EOL;
