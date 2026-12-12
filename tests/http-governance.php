<?php
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/bootstrap.php';
if(!str_starts_with(DB_NAME,'barangayconnect_test_') || DB_PORT!==3307) exit(2);
$f=json_decode(file_get_contents(__DIR__.'/../.tmp/test-fixtures.json'),true);
$checks=0;
function web_check(bool $ok,string $label): void { global $checks; if(!$ok) throw new RuntimeException('FAIL: '.$label); $checks++; }
function browser(): CurlHandle { $c=curl_init(); curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false]); return $c; }
function visit(CurlHandle $c,string $path,?array $post=null,bool $ajax=false): array {
    curl_setopt_array($c,[CURLOPT_URL=>(getenv('BC_TEST_BASE_URL') ?: 'http://127.0.0.1:8766').'/'.$path,CURLOPT_POST=>$post!==null,CURLOPT_HTTPHEADER=>$ajax?['X-Requested-With: XMLHttpRequest']:[]]);
    if($post!==null) curl_setopt($c,CURLOPT_POSTFIELDS,http_build_query($post)); else curl_setopt($c,CURLOPT_HTTPGET,true);
    $body=curl_exec($c); if($body===false) throw new RuntimeException(curl_error($c));
    web_check(!preg_match('/(Fatal error|Warning:|Uncaught (PDOException|TypeError))/',$body),'No PHP errors: '.$path);
    return ['body'=>$body,'status'=>curl_getinfo($c,CURLINFO_RESPONSE_CODE),'redirect'=>curl_getinfo($c,CURLINFO_REDIRECT_URL)];
}
function token(array $response): string {
    preg_match('/name="bc_csrf_token" value="([a-f0-9]+)"/',$response['body'],$m);
    if(!isset($m[1])) throw new RuntimeException('CSRF token missing from rendered form.'); return $m[1];
}
function sign_in(CurlHandle $c,string $user,string $pass,bool $resident=false): array {
    $path=$resident?'login.php':'admin/login.php';
    $csrf=token(visit($c,$path));
    return visit($c,$path,['bc_csrf_token'=>$csrf,$resident?'email':'username'=>$user,'password'=>$pass]);
}
$anon=browser();
web_check(visit($anon,'admin/staff.php')['status']===302,'Anonymous staff access redirects');
web_check(visit($anon,'track.php?tracking=LEGACY-TEST')['status']===302,'Anonymous tracking requires login');
$noCsrf=visit($anon,'admin/login.php',['username'=>'migration-captain','password'=>$f['captain_password']],true);
web_check($noCsrf['status']===400 && str_contains($noCsrf['body'],'Invalid request'),'CSRF-less login rejected');
$captain=browser(); $treasurer=browser(); $secretary=browser(); $resident=browser();
web_check(str_ends_with(sign_in($captain,'migration-captain',$f['captain_password'])['redirect'],'/admin/dashboard.php'),'Captain login redirect');
web_check(str_ends_with(sign_in($treasurer,'test-treasurer',$f['staff_password'])['redirect'],'/admin/payments.php'),'Treasurer login redirect');
web_check(str_ends_with(sign_in($secretary,'test-secretary',$f['staff_password'])['redirect'],'/admin/processing.php'),'Secretary login redirect');
web_check(str_ends_with(sign_in($resident,'requester@example.invalid',$f['resident_password'],true)['redirect'],'/dashboard.php'),'Resident login redirect');
foreach(['dashboard.php','staff.php','masterlist.php','resident-import.php','payments.php','processing.php','financials.php','requests.php','residents.php','resident-applications.php','logs.php','analytics.php','settings.php','reports.php','announcements.php','council.php'] as $path) web_check(visit($captain,'admin/'.$path)['status']===200,'Captain page '.$path);
foreach(['staff.php','settings.php','resident-import.php','residents.php','requests.php','processing.php','financials.php','print-certificate.php?id='.$f['print_request']] as $path) web_check(visit($treasurer,'admin/'.$path)['status']===403,'Treasurer denied '.$path);
foreach(['staff.php','payments.php','masterlist.php','resident-import.php','settings.php'] as $path) web_check(visit($secretary,'admin/'.$path)['status']===403,'Secretary denied '.$path);
web_check(visit($treasurer,'admin/payments.php')['status']===200,'Treasurer payment page');
web_check(visit($secretary,'admin/processing.php')['status']===200,'Secretary processing page');
$print=visit($secretary,'admin/print-certificate.php?id='.$f['print_request']);
web_check($print['status']===200 && str_contains($print['body'],'Beneficiary Resident') && !str_contains($print['body'],'Requester Resident'),'Certificate prints beneficiary identity');
web_check(visit($captain,'admin/print-certificate.php?id='.$f['print_request'])['status']===403,'Captain cannot generate certificate');
web_check(visit($secretary,'admin/print-certificate.php?id='.$f['unpaid_request'])['status']===403,'Unprocessed certificate download blocked');
web_check(visit($resident,'admin/payments.php')['status']===302,'Resident cannot access staff pages');
foreach(['dashboard.php','request.php','my-requests.php','profile.php','notifications.php','my-reports.php','report.php'] as $path) web_check(visit($resident,$path)['status']===200,'Resident page '.$path);
$tracking=visit($resident,'track.php?tracking=LEGACY-TEST');
web_check(!str_contains($tracking['body'],'Legacy Resident') && str_contains($tracking['body'],'No request found'),'Tracking IDOR blocked');
$own=Database::fetchOne('SELECT tracking_number FROM certificate_requests WHERE request_id=?',[$f['print_request']]);
web_check(str_contains(visit($resident,'track.php?tracking='.urlencode($own['tracking_number']))['body'],'Payment:'),'Resident tracks payment state');
web_check(visit($treasurer,'admin/payments.php',['action'=>'confirm','request_id'=>$f['unpaid_request'],'amount'=>'75.00','receipt_reference'=>'HTTP-CSRF','received'=>'1'])['status']===200,'Invalid-CSRF form renders safely');
web_check(Database::count("SELECT COUNT(*) FROM payment_transactions WHERE receipt_reference='HTTP-CSRF'")===0,'Invalid CSRF cannot write payment');
$secretaryPage=visit($captain,'admin/processing.php')['body'];
web_check(!str_contains($secretaryPage,'Mark ready for release') && !str_contains($secretaryPage,'Record release'),'Captain has no processing controls');
$treasurerPage=visit($treasurer,'admin/payments.php')['body'];
web_check(!str_contains($treasurerPage,'Mark ready for release') && !str_contains($treasurerPage,'Record release'),'Treasurer dashboard has no Secretary actions');
$csrf=str_repeat('a',64); // Route authorization must reject even before CSRF validation.
web_check(visit($secretary,'admin/payments.php',['bc_csrf_token'=>$csrf,'action'=>'confirm','request_id'=>$f['unpaid_request'],'amount'=>'75','receipt_reference'=>'HTTP-ROLE','received'=>'1'])['status']===403,'Forged role payment blocked');
$before=Database::count('SELECT COUNT(*) FROM admin_users');
visit($captain,'admin/staff.php',['fullname'=>'CSRF test','username'=>'csrf-test','password'=>'Fake-password-123','role'=>'captain','active'=>'1']);
web_check(Database::count('SELECT COUNT(*) FROM admin_users')===$before,'Staff creation CSRF enforced');
$filters=visit($captain,'admin/financials.php?from='.date('Y-m-01').'&to='.date('Y-m-d').'&staff='.$f['treasurer'].'&type=barangay_clearance&event=payment&status=released');
web_check($filters['status']===200,'Combined report filters execute');
web_check(str_contains(visit($captain,'admin/financials.php?from=not-a-date')['body'],'Invalid report date'),'Invalid dates reported safely');
foreach(['captain'=>'admin/dashboard.php','treasurer'=>'admin/payments.php','secretary'=>'admin/processing.php','resident'=>'request.php'] as $actor=>$path) file_put_contents(__DIR__.'/../.tmp/preview-'.$actor.'.html',visit($$actor,$path)['body']);
$requestForm=visit($resident,'request.php');
web_check(str_contains($requestForm['body'],'QR payment simulation (TEST ONLY)') && !str_contains($requestForm['body'],'value="gcash"') && !str_contains($requestForm['body'],'value="card"'),'Resident request uses local simulated QR payment');
$submitted=visit($resident,'request.php',['bc_csrf_token'=>token($requestForm),'request_for'=>'myself','certificate_type'=>'barangay_clearance','purpose'=>'HTTP cash request','payment_method'=>'cash']);
web_check($submitted['status']===302,'Cash request submits successfully');
$latest=Database::fetchOne('SELECT * FROM certificate_requests WHERE resident_id=? ORDER BY request_id DESC LIMIT 1',[$f['resident']]);
web_check($latest['payment_method']==='simulated_qr' && Database::count('SELECT COUNT(*) FROM simulated_payment_intents WHERE request_id=?',[$latest['request_id']])===1,'Resident submission creates a simulated QR intent');
web_check(str_contains(visit($secretary,'admin/processing.php')['body'],$latest['tracking_number']),'Secretary sees new unpaid request');
$residentRow=Database::fetchOne('SELECT * FROM residents WHERE id=?',[$f['resident']]);
$cashDetails=create_certificate_request($residentRow,['request_for'=>'myself','certificate_type'=>'barangay_clearance','purpose'=>'HTTP cash details','payment_method'=>'cash'],null,generate_tracking('CERT'));
$checkout=visit($resident,'payment.php?id='.$cashDetails);
web_check($checkout['status']===200 && str_contains($checkout['body'],'in cash at the barangay office'),'Payment details support cash only');
web_check(visit($resident,'payment.php?id=1')['status']===404,'Payment ownership enforced');
$cashId=create_certificate_request($residentRow,['request_for'=>'myself','certificate_type'=>'barangay_clearance','purpose'=>'HTTP correction','payment_method'=>'cash'],null,generate_tracking('CERT'));
$cash=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=?',[$cashId]);
$treasurerRow=Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=?',[$f['treasurer']]);
confirm_payment($cashId,$treasurerRow,['amount'=>$cash['fee_due'],'receipt_reference'=>'HTTP-CORRECTION-'.$cashId,'received'=>'1']);
$history=visit($treasurer,'admin/payments.php?q='.urlencode($cash['tracking_number']));
web_check(str_contains($history['body'],'Request reversal'),'Treasurer sees correction control');
$transaction=Database::fetchOne('SELECT transaction_id FROM payment_transactions WHERE request_id=?',[$cashId]);
$correction=visit($treasurer,'admin/payments.php',['bc_csrf_token'=>token($history),'action'=>'reversal','transaction_id'=>$transaction['transaction_id'],'reason'=>'Receipt correction']);
web_check($correction['status']===302,'Treasurer can submit correction through HTTP');
web_check(Database::fetchOne('SELECT payment_status FROM certificate_requests WHERE request_id=?',[$cashId])['payment_status']==='confirmed','Correction requires Captain decision before reversing payment');
echo "PASS: $checks HTTP checks.\n";
