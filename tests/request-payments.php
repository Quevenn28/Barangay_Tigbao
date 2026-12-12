<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/bootstrap.php';
require __DIR__.'/../app/Support/Financials.php';
if (!str_starts_with(DB_NAME,'barangayconnect_test_') || DB_PORT!==3307) throw new RuntimeException('Use the isolated test database.');
$n=0;
function expect(bool $ok,string $label): void { global $n; if(!$ok) throw new RuntimeException('FAIL: '. $label); $n++; }
function reject(callable $fn,string $label): void { try { $fn(); } catch(InvalidArgumentException $e) { expect(true,$label); return; } throw new RuntimeException('FAIL: '. $label); }
$fixture=json_decode(file_get_contents(__DIR__.'/../.tmp/test-fixtures.json'),true);
$resident=Database::fetchOne('SELECT * FROM residents WHERE id=?',[$fixture['resident']]);
foreach(['captain','treasurer','secretary'] as $role) $$role=Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=?',[$fixture[$role]]);
$input=['request_for'=>'myself','certificate_type'=>'barangay_clearance','purpose'=>'Payment workflow regression','payment_method'=>'cash'];
$id=create_certificate_request($resident,$input,null,generate_tracking('CERT'));
expect(Database::count('SELECT COUNT(*) FROM staff_notifications WHERE request_id=?',[$id])===2,'Both staff roles notified of submission');
process_certificate($id,$secretary,['status'=>'processing']);
process_certificate($id,$secretary,['status'=>'approved','signing_reference'=>'SIGNED-CASH']);
$release=['status'=>'released','recipient'=>$resident['full_name'],'identity_checked'=>'1'];
reject(fn()=>process_certificate($id,$secretary,$release),'Unpaid approved cash certificate cannot be released');
$r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=?',[$id]);
expect($r['status']==='approved' && !payment_cleared($r),'Denied release preserves status and print block');
monitor_transactions();
expect(Database::count("SELECT COUNT(*) FROM transaction_flags WHERE request_id=? AND rule_code='processing_without_clearance'",[$id])===0,'Valid unpaid cash preparation is not flagged');
confirm_payment($id,$treasurer,['amount'=>$r['fee_due'],'received'=>'1','receipt_reference'=>'CASH-LATE-'.$id]);
process_certificate($id,$secretary,$release);
expect(Database::fetchOne('SELECT status FROM certificate_requests WHERE request_id=?',[$id])['status']==='released','Treasurer can collect after preparation and unlock release');
reject(fn()=>create_certificate_request($resident,array_replace($input,['payment_method'=>'invalid']),null,generate_tracking('CERT')),'Invalid method rejected');
echo "PASS: $n payment workflow integration checks.\n";
