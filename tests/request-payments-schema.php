<?php
if (PHP_SAPI!=='cli') exit;
$pdo=new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$name='barangayconnect_test_payments_schema_'.date('YmdHis');
$pdo->exec('CREATE DATABASE '.$name.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE '.$name);
$sql=preg_replace('/CREATE DATABASE IF NOT EXISTS [^;]*;|USE [^;]*;/','',file_get_contents(__DIR__.'/../database.sql'));
$pdo->exec($sql);
foreach(['staff_notifications','payment_transactions','gcash_submissions','simulated_payment_intents','simulated_payment_attempts'] as $table) $pdo->query('SELECT * FROM '.$table.' LIMIT 0');
$pdo->query('SELECT payment_method FROM certificate_requests LIMIT 0');
$pdo->query('SELECT payment_method,reviewed_by,reviewed_at FROM gcash_submissions LIMIT 0');
$column=$pdo->query("SHOW COLUMNS FROM certificate_requests LIKE 'payment_method'")->fetch(PDO::FETCH_ASSOC);
if (!str_contains($column['Type'],'bank_transfer')) throw new RuntimeException('Bank transfer method missing.');
echo "PASS: Full fresh schema includes payment workflow and governance migrations.\n";
