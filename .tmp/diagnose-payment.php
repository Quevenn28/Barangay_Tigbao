<?php
require 'app/bootstrap.php';
$staff=Database::fetchOne("SELECT * FROM admin_users WHERE role='treasurer' AND is_active=1 LIMIT 1");
$r=Database::fetchOne("SELECT * FROM certificate_requests WHERE payment_status='pending' AND payment_method='cash' AND verification_status='verified' ORDER BY request_id DESC LIMIT 1");
if (!$staff || !$r) { echo "No suitable row\n"; exit; }
$input=['amount'=>$r['fee_due'],'receipt_reference'=>'DIAG-'.bin2hex(random_bytes(5)),'received'=>'1'];
try { confirm_payment((int)$r['request_id'],$staff,$input); echo "confirmed {$r['request_id']}\n"; } catch(Throwable $e) { echo get_class($e).': '.$e->getMessage()."\n".$e->getTraceAsString(); }
