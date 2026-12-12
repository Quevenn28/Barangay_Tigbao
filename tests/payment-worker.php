<?php
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/bootstrap.php';
if(!str_starts_with(DB_NAME,'barangayconnect_test_') || DB_PORT!==3307) exit(2);
$fixture=json_decode(file_get_contents(__DIR__.'/../.tmp/test-fixtures.json'),true);
$staff=Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=?',[$fixture['treasurer']]);
while(microtime(true)<(float)$argv[1]) usleep(10000);
$fee=Database::fetchOne('SELECT fee_due FROM certificate_requests WHERE request_id=?',[$fixture['unpaid_request']])['fee_due'];
try { confirm_payment($fixture['unpaid_request'],$staff,['amount'=>$fee,'receipt_reference'=>'CONCURRENT-'.$argv[2],'received'=>'1']); echo "CONFIRMED\n"; }
catch(InvalidArgumentException $e) { echo "REJECTED: ".$e->getMessage()."\n"; }
