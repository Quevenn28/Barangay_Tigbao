<?php
if(PHP_SAPI!=='cli') exit;
// Isolated fixture database only. Does not connect to the application's live database.
$pdo=new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$testName='barangayconnect_test_'.date('YmdHis');
$pdo->exec('CREATE DATABASE '.$testName.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE '.$testName);
file_put_contents(__DIR__.'/../.tmp/test-db.txt',$testName);
$sql=file_get_contents(__DIR__.'/../database.sql');
$sql=preg_replace('/CREATE DATABASE IF NOT EXISTS [^;]*;|USE [^;]*;/','',$sql);
$parts=explode('-- Apply once after resident-applications.sql.',$sql,2);
$pdo->exec($parts[0]);
$pdo->exec('DELETE FROM admin_users'); // Remove demo staff only in this isolated fixture.
$hash=password_hash('Test-Captain-123',PASSWORD_DEFAULT);
$s=$pdo->prepare("INSERT INTO admin_users(fullname,username,password,role) VALUES('Migration Captain','migration-captain',?,'super_admin')"); $s->execute([$hash]);
$s=$pdo->prepare("INSERT INTO residents(full_name,email,phone,address,purok,password,is_verified) VALUES('Legacy Resident','legacy@example.invalid','','Test address','Purok 1',?,1)"); $s->execute([$hash]);
$pdo->exec("INSERT INTO certificate_requests(resident_id,tracking_number,certificate_type,purpose,status) VALUES(1,'LEGACY-TEST','barangay_clearance','Migration test','released')");
foreach(['governance.sql','governance-immutability.sql','request-payments.sql','manual-gcash.sql','manual-bank-payments.sql','simulated-qr-payments.sql'] as $file) {
    $pdo->exec(file_get_contents(__DIR__.'/../migrations/'.$file));
}
echo "Isolated schema and legacy fixture migrated.\n";
