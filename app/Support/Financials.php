<?php
declare(strict_types=1);

function collection_ledger_sql(): string
{
    return "SELECT p.transaction_id,p.request_id,p.treasurer_id,p.method,p.created_at event_at,p.amount_received gross,0 reversal,p.amount_received net,'payment' event_type FROM payment_transactions p
        UNION ALL SELECT p.transaction_id,p.request_id,p.treasurer_id,p.method,v.decided_at event_at,0 gross,p.amount_received reversal,-p.amount_received net,'reversal' event_type FROM payment_reversals v JOIN payment_transactions p ON p.transaction_id=v.transaction_id WHERE v.status='approved'";
}
function monitor_transactions(): void
{
    Database::query("INSERT IGNORE INTO transaction_flags(rule_code,record_key,request_id,details)
        SELECT 'processing_without_clearance',CONCAT('request:',request_id),request_id,'Processed certificate lacks verified payment/exemption or signed release authorization.' FROM certificate_requests WHERE status IN ('processing','approved','released') AND (verification_status<>'verified' OR fee_due IS NULL OR NOT ((status<>'released' AND payment_method IN ('cash','simulated_qr') AND payment_status='pending' AND fee_due>0) OR (payment_status='confirmed' AND fee_due>0) OR (payment_status='exempt' AND fee_due=0 AND exemption_reason IS NOT NULL)) OR (status IN ('approved','released') AND signing_reference IS NULL))");
    Database::query("INSERT IGNORE INTO transaction_flags(rule_code,record_key,request_id,details)
        SELECT 'incorrect_amount',CONCAT('transaction:',p.transaction_id),p.request_id,'Payment amount differs from stored required fee.' FROM payment_transactions p JOIN certificate_requests c ON c.request_id=p.request_id WHERE p.amount_received<>p.required_fee OR p.required_fee<>c.fee_due");
    Database::query("INSERT IGNORE INTO transaction_flags(rule_code,record_key,request_id,details)
        SELECT 'ledger_mismatch',CONCAT('request:',c.request_id),c.request_id,'Confirmed request does not have exactly one unreversed matching payment.' FROM certificate_requests c LEFT JOIN (SELECT p.request_id,COUNT(*) n FROM payment_transactions p LEFT JOIN payment_reversals v ON v.transaction_id=p.transaction_id AND v.status='approved' WHERE v.reversal_id IS NULL GROUP BY p.request_id) x ON x.request_id=c.request_id WHERE (c.payment_status='confirmed' AND COALESCE(x.n,0)<>1) OR COALESCE(x.n,0)>1");
    Database::query("INSERT IGNORE INTO transaction_flags(rule_code,record_key,actor_id,details)
        SELECT 'unusual_reversals',CONCAT('staff:',requested_by,':',DATE(created_at)),requested_by,'Three or more reversal requests in one day; review circumstances.' FROM payment_reversals GROUP BY requested_by,DATE(created_at) HAVING COUNT(*)>=3");
    Database::query("INSERT IGNORE INTO transaction_flags(rule_code,record_key,actor_id,details)
        SELECT 'repeated_denials',CONCAT('staff:',actor_id,':',DATE(created_at)),actor_id,'Three or more unauthorized access attempts in one day.' FROM audit_events WHERE action='unauthorized_access' GROUP BY actor_id,DATE(created_at) HAVING COUNT(*)>=3");
}
function financial_filters(array $input): array
{
    $from=sanitize($input['from']??date('Y-m-01')); $to=sanitize($input['to']??date('Y-m-d'));
    foreach([$from,$to] as $date) { $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date); if(!$d || $d->format('Y-m-d')!==$date) throw new InvalidArgumentException('Invalid report date.'); }
    if($from>$to) throw new InvalidArgumentException('Start date must precede end date.');
    return [$from,$to];
}
