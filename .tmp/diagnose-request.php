<?php
require 'app/bootstrap.php';
$r=Database::fetchOne('SELECT r.*,m.full_name,m.address,m.purok FROM residents r JOIN resident_masterlist m ON m.account_id=r.id LIMIT 1');
$id=create_certificate_request($r,['request_for'=>'myself','certificate_type'=>'barangay_clearance','purpose'=>'notification diagnostic','payment_method'=>'cash'],null,generate_tracking('CERT'));
$notes=Database::fetchAll('SELECT role,title FROM staff_notifications WHERE request_id=? ORDER BY role',[$id]);
echo json_encode(['request_id'=>$id,'notifications'=>$notes],JSON_PRETTY_PRINT).PHP_EOL;
