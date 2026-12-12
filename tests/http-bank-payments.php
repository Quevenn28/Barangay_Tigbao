<?php
require __DIR__.'/http-manual-gcash.php';
$form=visit($captain,'admin/payment-settings.php');
$configured=visit($captain,'admin/payment-settings.php',['bc_csrf_token'=>token($form),'bank_name'=>'Test Bank','bank_account_name'=>'Barangay Test Account','bank_account_number'=>'00123456789','payment_instructions'=>'Use the exact certificate fee and keep your transfer receipt.']);
web_check(str_contains($configured['body'],'Receiving details saved.'),'Admin configures bank and instructions');
$GLOBALS['bc_settings_cache']=[];
$bankInput=['request_for'=>'myself','certificate_type'=>'barangay_clearance','purpose'=>'Bank transfer test','payment_method'=>'bank_transfer'];
$bankId=create_certificate_request($residentRow,$bankInput,null,generate_tracking('CERT'));
$bank=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=?',[$bankId]);
$bankForm=visit($resident,'payment.php?id='.$bankId);
web_check(str_contains($bankForm['body'],'Test Bank') && str_contains($bankForm['body'],'keep your transfer receipt'),'Resident sees bank instructions');
$pdf=__DIR__.'/../.tmp/transfer-receipt.pdf';
$invalid=__DIR__.'/../.tmp/not-a-receipt.jpg';
$oversized=__DIR__.'/../.tmp/oversized-receipt.pdf';
file_put_contents($pdf,"%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
file_put_contents($invalid,'<?php echo "executable"; ?>');
file_put_contents($oversized,"%PDF-1.4\n".str_repeat('x',MAX_FILE_SIZE));
$bankFields=['bc_csrf_token'=>token($bankForm),'action'=>'submit','id'=>$bankId,'payment_method'=>'bank_transfer','reference_number'=>'BANK-TEST-'.$bankId,'amount'=>$bank['fee_due']];
try {
    foreach ([$invalid,$oversized] as $bad) {
        multipart_manual($resident,'payment.php?id='.$bankId,$bankFields+['proof'=>new CURLFile($bad,'application/pdf',basename($bad))]);
        web_check(latest_gcash_submission($bankId)===null,'Executable or oversized receipt rejected');
    }
    $upload=multipart_manual($resident,'payment.php?id='.$bankId,$bankFields+['proof'=>new CURLFile($pdf,'application/pdf','receipt.pdf')]);
    web_check($upload['status']===303,'PDF bank receipt accepted');
    $s=latest_gcash_submission($bankId);
    web_check($s['payment_method']==='bank_transfer' && $s['status']==='pending','Bank submission is pending and retains method');
    web_check(Database::count('SELECT COUNT(*) FROM payment_transactions WHERE request_id=?',[$bankId])===0,'Unverified bank submission does not create paid ledger entry');
    $proof=visit($resident,'payment-proof.php?id='.$s['submission_id']);
    web_check($proof['status']===200 && str_starts_with($proof['body'],'%PDF-'),'Owner can retrieve PDF proof');
    web_check(visit($anon,'payment-proof.php?id='.$s['submission_id'])['status']===404,'PDF proof protected from anonymous access');
    $page=visit($treasurer,'admin/payments.php?q='.urlencode($bank['tracking_number']));
    $approve=['bc_csrf_token'=>token($page),'action'=>'gcash_review','submission_id'=>$s['submission_id'],'decision'=>'confirm','received'=>'1'];
    // Two pending claims can exist, but only one can ever verify the same reference.
    $secondId=create_certificate_request($residentRow,$bankInput,null,generate_tracking('CERT'));
    $secondForm=visit($resident,'payment.php?id='.$secondId);
    $secondFields=array_replace($bankFields,['bc_csrf_token'=>token($secondForm),'id'=>$secondId]);
    multipart_manual($resident,'payment.php?id='.$secondId,$secondFields+['proof'=>new CURLFile($pdf,'application/pdf','receipt.pdf')]);
    $second=latest_gcash_submission($secondId);
    web_check(visit($treasurer,'admin/payments.php',$approve)['status']===302,'Treasurer verifies bank payment');
    $verified=latest_gcash_submission($bankId);
    web_check($verified['status']==='confirmed' && (int)$verified['reviewed_by']===(int)$f['treasurer'] && $verified['reviewed_at']!==null,'Verifier and timestamp recorded');
    $txn=Database::fetchOne('SELECT * FROM payment_transactions WHERE request_id=?',[$bankId]);
    web_check($txn['method']==='bank_transfer' && $txn['amount_received']===$bank['fee_due'],'Bank method and amount recorded in ledger');
    visit($treasurer,'admin/payments.php',$approve);
    web_check(Database::count('SELECT COUNT(*) FROM payment_transactions WHERE request_id=?',[$bankId])===1,'Repeated verification creates no duplicate transaction');
    visit($treasurer,'admin/payments.php',array_replace($approve,['submission_id'=>$second['submission_id']]));
    web_check(latest_gcash_submission($secondId)['status']==='pending' && Database::fetchOne('SELECT payment_status FROM certificate_requests WHERE request_id=?',[$secondId])['payment_status']==='pending','Reused reference cannot verify a second request');
    web_check(str_contains(visit($resident,'payment.php?id='.$bankId)['body'],'Verified'),'Resident sees verified bank history');
    web_check(str_contains(visit($captain,'admin/payments.php?q='.urlencode($bank['tracking_number']))['body'],'Bank transfer'),'Admin sees bank verification record');
    echo "PASS: $checks total HTTP checks with bank transfers, PDFs and duplicate verification protection.\n";
} finally { foreach ([$pdf,$invalid,$oversized] as $file) if (is_file($file)) unlink($file); }
