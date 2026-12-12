<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/bootstrap.php';
if (!str_starts_with(DB_NAME,'barangayconnect_test_') || DB_PORT!==3307) throw new RuntimeException('Use isolated test database.');
$n=0;
function check_manual(bool $ok,string $label): void { global $n; if (!$ok) throw new RuntimeException('FAIL: '.$label); $n++; }
function deny_manual(callable $fn,string $label): void { try { $fn(); } catch (InvalidArgumentException $e) { check_manual(true,$label); return; } throw new RuntimeException('FAIL: '.$label); }
$f=json_decode(file_get_contents(__DIR__.'/../.tmp/test-fixtures.json'),true);
$resident=Database::fetchOne('SELECT * FROM residents WHERE id=?',[$f['resident']]);
foreach (['captain','treasurer','secretary'] as $role) $$role=Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=?',[$f[$role]]);
$input=['request_for'=>'myself','certificate_type'=>'barangay_clearance','purpose'=>'Manual GCash test','payment_method'=>'gcash'];
deny_manual(fn()=>create_certificate_request($resident,array_replace($input,['payment_method'=>'card']),null,generate_tracking('CERT')),'Card blocked on server');
$id=create_certificate_request($resident,$input,null,generate_tracking('CERT'));
$r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=?',[$id]);
$proof='bc_'.bin2hex(random_bytes(16)).'.png';
file_put_contents(UPLOAD_PATH.'payment-proofs/'.$proof,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aH1sAAAAASUVORK5CYII='));
$data=['reference_number'=>'1234567890'.str_pad((string)$id,6,'0',STR_PAD_LEFT),'amount'=>$r['fee_due']];
try {
    update_setting('gcash_account_name',''); update_setting('gcash_account_number','');
    deny_manual(fn()=>submit_gcash_payment($id,(int)$resident['id'],$data,$proof),'Unconfigured account blocks submission');
    update_setting('gcash_account_name','Test Barangay'); update_setting('gcash_account_number','09123456789');
    deny_manual(fn()=>submit_gcash_payment($id,(int)$resident['id']+10000,$data,$proof),'Ownership enforced');
    deny_manual(fn()=>submit_gcash_payment($id,(int)$resident['id'],array_replace($data,['amount'=>'0.01']),$proof),'Wrong amount rejected');
    submit_gcash_payment($id,(int)$resident['id'],$data,$proof);
    $s=latest_gcash_submission($id);
    check_manual($s['status']==='pending' && !payment_cleared(Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=?',[$id])),'Upload never clears payment');
    deny_manual(fn()=>submit_gcash_payment($id,(int)$resident['id'],$data,$proof),'Double submission blocked');
    deny_manual(fn()=>change_unpaid_payment_method($id,(int)$resident['id'],'cash'),'Submitted payment cannot switch to cash');
    deny_manual(fn()=>process_certificate($id,$secretary,['status'=>'processing']),'Unverified payment blocks processing');
    $approval=['decision'=>'confirm','received'=>'1'];
    deny_manual(fn()=>review_gcash_payment((int)$s['submission_id'],$captain,$approval),'Captain cannot collect GCash');
    deny_manual(fn()=>review_gcash_payment((int)$s['submission_id'],$treasurer,['decision'=>'confirm','amount'=>$r['fee_due']]),'Actual receipt acknowledgement required');
    deny_manual(fn()=>review_gcash_payment((int)$s['submission_id'],$treasurer,['decision'=>'reject','reason'=>'']),'Rejection requires reason');
    review_gcash_payment((int)$s['submission_id'],$treasurer,['decision'=>'reject','reason'=>'Reference does not match receipt']);
    check_manual(latest_gcash_submission($id)['status']==='rejected','Rejection saved');
    submit_gcash_payment($id,(int)$resident['id'],$data,$proof);
    $s=latest_gcash_submission($id);
    review_gcash_payment((int)$s['submission_id'],$treasurer,$approval);
    check_manual(payment_cleared(Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=?',[$id])),'Treasurer confirmation clears payment');
    deny_manual(fn()=>review_gcash_payment((int)$s['submission_id'],$treasurer,$approval),'Duplicate confirmation blocked');
    check_manual(Database::count('SELECT COUNT(*) FROM payment_transactions WHERE request_id=?',[$id])===1,'Single ledger entry');
    $id2=create_certificate_request($resident,$input,null,generate_tracking('CERT'));
    deny_manual(fn()=>submit_gcash_payment($id2,(int)$resident['id'],$data,$proof),'Confirmed reference cannot be reused');
    process_certificate($id,$secretary,['status'=>'processing']);
    check_manual(Database::fetchOne('SELECT status FROM certificate_requests WHERE request_id=?',[$id])['status']==='processing','Confirmed GCash unlocks processing');
    change_unpaid_payment_method($id2,(int)$resident['id'],'cash');
    check_manual(Database::fetchOne('SELECT payment_method FROM certificate_requests WHERE request_id=?',[$id2])['payment_method']==='cash','Unpaid untouched request can switch to cash');
    change_unpaid_payment_method($id2,(int)$resident['id'],'gcash');
    echo "PASS: $n manual GCash integration checks.\n";
} finally { unlink(UPLOAD_PATH.'payment-proofs/'.$proof); }
