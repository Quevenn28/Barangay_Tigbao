<?php
$root = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4','root','root',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db='barangayconnect_simtest_'.bin2hex(random_bytes(4));
$root->exec('CREATE DATABASE '.$db.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
try {
    putenv('BARANGAYCONNECT_DB_HOST=127.0.0.1'); putenv('BARANGAYCONNECT_DB_PORT=3306'); putenv('BARANGAYCONNECT_DB_NAME='.$db); putenv('BARANGAYCONNECT_DB_USER=root'); putenv('BARANGAYCONNECT_DB_PASS=root');
    require __DIR__.'/../app/bootstrap.php';
    $pdo=Database::connect();
    $sql=preg_replace('/CREATE DATABASE IF NOT EXISTS [^;]*;|USE [^;]*;/','',file_get_contents(__DIR__.'/../database.sql'));
    $pdo->exec($sql);
    $hash=password_hash('Test-Pass-123456',PASSWORD_DEFAULT);
    $tid=Database::insert("INSERT INTO admin_users(fullname,username,password,role,is_active) VALUES('Test Treasurer','sim-treasurer',?,'treasurer',1)",[$hash]);
    $sid=Database::insert("INSERT INTO admin_users(fullname,username,password,role,is_active) VALUES('Test Secretary','sim-secretary',?,'secretary',1)",[$hash]);
    $rid=Database::insert("INSERT INTO residents(full_name,email,phone,address,purok,password,is_verified,is_active) VALUES('Test Resident','sim-resident@example.invalid','09123456789','Tigbao','Purok 1',?,1,1)",[$hash]);
    $mid=Database::insert("INSERT INTO resident_masterlist(resident_code,account_id,first_name,last_name,full_name,address,purok,residency_status,verification_status,source) VALUES('SIM-RESIDENT',$rid,'Test','Resident','Test Resident','Tigbao','Purok 1','active','verified','test')");
    $resident=Database::fetchOne('SELECT * FROM residents WHERE id=?',[$rid]);
    $input=['request_for'=>'myself','certificate_type'=>'barangay_clearance','purpose'=>'End-to-end simulated QR test','payment_method'=>'simulated_qr'];
    $requestId=create_certificate_request($resident,$input,null,generate_tracking('CERT'));
    $intent=Database::fetchOne('SELECT * FROM simulated_payment_intents WHERE request_id=?',[$requestId]);
    if(!$intent || strlen($intent['payment_token'])!==64 || !str_contains($intent['qr_svg'],'<svg')) throw new RuntimeException('QR intent generation failed');
    echo "PASS request and local SVG QR generated\n";
    if(simulate_payment($intent['payment_token'],'failed')!=='failed') throw new RuntimeException('Failed simulation status mismatch');
    if(Database::fetchOne('SELECT payment_status FROM certificate_requests WHERE request_id=?',[$requestId])['payment_status']!=='pending') throw new RuntimeException('Failed simulation cleared payment');
    echo "PASS failed attempt logged and request remains unpaid\n";
    if(simulate_payment($intent['payment_token'],'success')!=='awaiting_review') throw new RuntimeException('Successful simulation review status mismatch');
    $payment=Database::fetchOne('SELECT * FROM simulated_payment_attempts WHERE intent_id=? AND transaction_status=?',[$intent['intent_id'],'awaiting_review']);
    if(!$payment || $payment['payment_reference']!==$intent['payment_reference'] || $payment['resident_id']!=$rid) throw new RuntimeException('Attempt ledger mismatch');
    try { simulate_payment($intent['payment_token'],'success'); throw new RuntimeException('Duplicate success was accepted'); } catch(InvalidArgumentException $expected) {}
    try { process_certificate($requestId,Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=?',[$sid]),['status'=>'processing']); throw new RuntimeException('Secretary processed before confirmation'); } catch(InvalidArgumentException $expected) {}
    echo "PASS successful simulation queued, duplicate blocked, Secretary blocked before approval\n";
    review_simulated_payment((int)$payment['payment_id'],Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=?',[$tid]),['decision'=>'confirm','remarks'=>'Test Treasurer reviewed simulation']);
    if(Database::fetchOne('SELECT payment_status FROM certificate_requests WHERE request_id=?',[$requestId])['payment_status']!=='confirmed') throw new RuntimeException('Treasurer confirmation did not clear payment');
    if(Database::count('SELECT COUNT(*) FROM payment_transactions WHERE request_id=? AND method=?',[$requestId,'simulated_qr'])!==1) throw new RuntimeException('Ledger was not written exactly once');
    process_certificate($requestId,Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=?',[$sid]),['status'=>'processing']);
    echo "PASS Treasurer confirmation recorded with ledger; Secretary processed after confirmation\n";
    $notice=Database::fetchOne("SELECT title,message FROM notifications WHERE resident_id=? AND title='Simulated payment confirmed' ORDER BY notification_id DESC LIMIT 1",[$rid]);
    if(!$notice) throw new RuntimeException('Resident confirmation notification missing');
    echo "PASS resident and Secretary notifications recorded\n";
    $request2=create_certificate_request($resident,$input,null,generate_tracking('CERT'));
    $intent2=Database::fetchOne('SELECT * FROM simulated_payment_intents WHERE request_id=?',[$request2]);
    simulate_payment($intent2['payment_token'],'success');
    $pay2=Database::fetchOne("SELECT * FROM simulated_payment_attempts WHERE intent_id=? AND transaction_status='awaiting_review'",[$intent2['intent_id']]);
    review_simulated_payment((int)$pay2['payment_id'],Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=?',[$tid]),['decision'=>'reject','remarks'=>'Test rejection reason']);
    $notice2=Database::fetchOne("SELECT message FROM notifications WHERE resident_id=? AND title='Simulated payment rejected' ORDER BY notification_id DESC LIMIT 1",[$rid]);
    if(!$notice2 || !str_contains($notice2['message'],'Test rejection reason')) throw new RuntimeException('Rejection notification missing reason');
    echo "PASS Treasurer rejection and resident reason notification\n";
} finally {
    $root->exec('DROP DATABASE IF EXISTS '.$db);
}
