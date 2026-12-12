<?php
require_once __DIR__.'/app/bootstrap.php';
$s=Database::fetchOne('SELECT s.*,c.resident_id FROM gcash_submissions s JOIN certificate_requests c ON c.request_id=s.request_id WHERE s.submission_id=?',[(int)($_GET['id'] ?? 0)]);
$resident=auth_resident(); $staff=auth_admin();
if (!$s || !(($resident && (int)$resident['id']===(int)$s['resident_id']) || ($staff && in_array(staff_role($staff),['captain','treasurer'],true)))) { http_response_code(404); exit('Proof not found.'); }
$path=UPLOAD_PATH.'payment-proofs/'.basename($s['proof_file']);
if (!is_file($path)) { http_response_code(404); exit('Proof not found.'); }
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime,array_merge(payment_receipt_types(),['image/webp']),true)) { http_response_code(404); exit; }
header('Content-Type: '.$mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Security-Policy: sandbox');
header('Content-Disposition: '.($mime==='application/pdf'?'attachment':'inline').'; filename="payment-proof.'.pathinfo($path,PATHINFO_EXTENSION).'"');
readfile($path);
