<?php
declare(strict_types=1);

function staff_role(array $staff): string
{
    return in_array($staff['role'] ?? '', ['super_admin', 'admin', 'captain'], true) ? 'captain' : ($staff['role'] ?? 'unassigned');
}
function staff_home(array $staff): string
{
    return match (staff_role($staff)) { 'treasurer' => 'payments.php', 'secretary' => 'processing.php', default => 'dashboard.php' };
}
function staff_route_allowed(array $staff, string $route): bool
{
    $role = staff_role($staff);
    if ($route === 'logout.php') return true;
    if ($role === 'captain') return $route!=='print-certificate.php';
    return in_array($route, match ($role) {
        'treasurer' => ['payments.php','payment-settings.php'],
        'secretary' => ['processing.php', 'print-certificate.php','requests.php','document.php'],
        default => [],
    }, true);
}
function assert_role(array $staff, array $roles): void
{
    // Re-read account: posted IDs/roles and stale sessions cannot grant authority.
    $live = Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=? AND is_active=1', [(int)($staff['admin_id'] ?? 0)]);
    if (!$live || !in_array(staff_role($live), $roles, true)) throw new InvalidArgumentException('You are not authorized to perform this action.');
}
function audit_event(?array $actor, string $action, string $type, ?int $id, array $before = [], array $after = [], string $reason = '', ?int $requestId = null): void
{
    Database::query('INSERT INTO audit_events(actor_id,actor_role,action,record_type,record_id,previous_values,new_values,reason,request_id,ip_address) VALUES(?,?,?,?,?,?,?,?,?,?)', [
        $actor['admin_id'] ?? $actor['id'] ?? null, isset($actor['admin_id']) ? staff_role($actor) : ($actor ? 'resident' : 'anonymous'), $action,$type,$id,
        json_encode($before, JSON_THROW_ON_ERROR), json_encode($after, JSON_THROW_ON_ERROR),mb_substr($reason,0,1000),$requestId,substr($_SERVER['REMOTE_ADDR'] ?? '',0,45),
    ]);
}
function flag_transaction(string $rule, string $key, string $detail, ?int $request = null, ?int $actor = null): void
{
    Database::query('INSERT IGNORE INTO transaction_flags(rule_code,record_key,details,request_id,actor_id) VALUES(?,?,?,?,?)',[$rule,$key,$detail,$request,$actor]);
}
function money_cents(string $value): int
{
    if (!preg_match('/^(0|[1-9][0-9]{0,9})(?:\.([0-9]{1,2}))?$/D', $value, $m)) throw new InvalidArgumentException('Enter a valid non-negative amount with at most two decimals.');
    return (int)$m[1]*100+(int)str_pad($m[2] ?? '',2,'0');
}
function money_decimal(int $cents): string { return intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT); }
function required_text(array $input, string $key, int $limit = 1000): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) || trim($value)==='' || mb_strlen($value)>$limit) throw new InvalidArgumentException('Provide a valid '.str_replace('_',' ',$key).' (maximum '.$limit.' characters).');
    return trim($value);
}
function eligible_master(?array $row): bool { return $row && $row['verification_status']==='verified' && $row['residency_status']==='active'; }
function payment_cleared(array $request): bool
{
    if ($request['fee_due']===null || $request['verification_status']!=='verified') return false;
    if (($request['payment_method'] ?? '') === 'simulated_qr' && empty($request['simulated_treasurer_confirmed_at'])) return false;
    return ($request['payment_status']==='confirmed' && money_cents((string)$request['fee_due'])>0)
        || ($request['payment_status']==='exempt' && money_cents((string)$request['fee_due'])===0 && !empty($request['exemption_reason']));
}
function create_certificate_request(array $resident, array $input, ?string $document, string $tracking): int
{
    return Database::transaction(function () use ($resident,$input,$document,$tracking): int {
        $account = Database::fetchOne('SELECT * FROM residents WHERE id=? FOR UPDATE',[$resident['id']]);
        $self = Database::fetchOne('SELECT * FROM resident_masterlist WHERE account_id=? FOR UPDATE',[$resident['id']]);
        if (!$account || !$account['is_active'] || !eligible_master($self)) throw new InvalidArgumentException('Your resident masterlist record must be active and verified. Please contact the barangay office.');
        $type = required_text($input,'certificate_type',80);
        $catalog = certificate_catalog();
        if (!isset($catalog[$type])) throw new InvalidArgumentException('Invalid certificate type.');
        $for = required_text($input,'request_for',20);
        if (!in_array($for,['myself','another'],true)) throw new InvalidArgumentException('Choose who this certificate is for.');
        $beneficiary = $self;
        $relationship = $reason = null;
        if ($for==='another') {
            // No search endpoint: exact ID plus full name; no masterlist data returned.
            $attempts = Database::count("SELECT COUNT(*) FROM audit_events WHERE actor_role='resident' AND actor_id=? AND action='beneficiary_lookup' AND created_at>DATE_SUB(NOW(),INTERVAL 1 HOUR)",[$resident['id']]);
            if ($attempts>=10) throw new InvalidArgumentException('Too many beneficiary checks. Please contact the barangay office.');
            if ($type==='business_clearance' || $type==='good_moral_certificate') throw new InvalidArgumentException('This certificate requires a personal application and appearance.');
            $beneficiary = Database::fetchOne('SELECT * FROM resident_masterlist WHERE resident_code=? AND full_name=? FOR UPDATE',[required_text($input,'beneficiary_code',40),required_text($input,'beneficiary_name',200)]);
            if (!eligible_master($beneficiary)) throw new InvalidArgumentException('The beneficiary could not be verified as an eligible resident. Please contact the barangay office for assistance.');
            $relationship=required_text($input,'relationship',100);
            $reason=required_text($input,'representative_reason');
            if (!$document) throw new InvalidArgumentException('Upload signed consent or authorization for the representative request.');
        }
        $fee=money_decimal(money_cents((string)get_setting($catalog[$type]['fee_setting'],$catalog[$type]['default_fee'])));
        if (isset($input['fee_due']) && sanitize($input['fee_due']) !== $fee) {
            flag_transaction('unauthorized_fee_input',bin2hex(random_bytes(12)),'Submitted fee was ignored; configured fee applied.',null,(int)$resident['id']);
        }
        // The resident HTTP route forces simulated_qr. Legacy methods remain available to controlled migrations.
        $method=(string)($input['payment_method'] ?? 'cash');
        if (!in_array($method,['cash','gcash','bank_transfer','simulated_qr'],true)) throw new InvalidArgumentException('Choose a supported payment method.');
        $exempt = money_cents($fee)===0;
        $snapshot=json_encode(array_intersect_key($beneficiary,array_flip(['resident_code','full_name','address','purok'])),JSON_THROW_ON_ERROR);
        $id=Database::insert('INSERT INTO certificate_requests(resident_id,tracking_number,certificate_type,purpose,supporting_docs,requester_master_id,beneficiary_id,beneficiary_snapshot,fee_due,payment_status,verification_status,exemption_reason,representative_relationship,representative_reason,authorized_recipient,payment_method) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[
            $resident['id'],$tracking,$type,required_text($input,'purpose',2000),$document,$self['id'],$beneficiary['id'],$snapshot,$fee,$exempt?'exempt':'pending',
            $for==='another' || in_array($type,['business_clearance','good_moral_certificate'],true)?'pending':'verified',
            $exempt?'Configured zero fee: '.$catalog[$type]['fee_setting']:null,$relationship,$reason,$self['full_name'],$method,
        ]);
        if (!$exempt && $method==='simulated_qr') create_simulated_payment_intent($id,(int)$resident['id'],$tracking,$self['full_name'],$type,$fee);
        audit_event($resident,'certificate_requested','certificate',$id,[],['beneficiary_id'=>$beneficiary['id'],'fee'=>$fee],'',$id);
        notify_request_staff($id,'New certificate request',$tracking.' submitted. Payment method: '.$method.'.');
        return $id;
    });
}
function review_certificate(int $id, array $staff, string $decision, string $reference): void
{
    assert_role($staff,['secretary']);
    if (!in_array($decision,['verify','reject','cancel'],true) || trim($reference)==='' || mb_strlen($reference)>1000) throw new InvalidArgumentException('A valid decision and review reason are required.');
    Database::transaction(function () use ($id,$staff,$decision,$reference): void {
        $r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? FOR UPDATE',[$id]);
        if (!$r || in_array($r['status'],['released','rejected','cancelled'],true)) throw new InvalidArgumentException('This request cannot be reviewed.');
        if ($decision==='verify') {
            if ($r['verification_status']!=='pending' || $r['fee_due']===null) throw new InvalidArgumentException('Legacy requests require a new application; no historical fee will be inferred.');
            $b=Database::fetchOne('SELECT * FROM resident_masterlist WHERE id=? FOR UPDATE',[$r['beneficiary_id']]);
            if (!eligible_master($b)) throw new InvalidArgumentException('Beneficiary is not eligible.');
            if ($r['representative_relationship'] && !$r['supporting_docs']) throw new InvalidArgumentException('Authorization evidence is required.');
            Database::query("UPDATE certificate_requests SET verification_status='verified',authorization_reference=? WHERE request_id=?",[$reference,$id]);
        } else {
            if ($r['payment_status']==='confirmed') throw new InvalidArgumentException('Reverse the payment before cancelling or rejecting this request.');
            Database::query('UPDATE certificate_requests SET status=?,remarks=? WHERE request_id=?',[$decision==='reject'?'rejected':'cancelled',$reference,$id]);
        }
        audit_event($staff,'request_'.$decision,'certificate',$id,['status'=>$r['status'],'verification'=>$r['verification_status']],['decision'=>$decision],$reference,$id);
        if ($decision==='reject') {
            create_notification((int)$r['resident_id'],'request_update','Certificate request rejected','Request '.$r['tracking_number'].' was rejected. Reason: '.$reference.' Please review the reason and contact the barangay office if you need help.',$id,'certificate');
        } else {
            create_notification((int)$r['resident_id'],'request_update','Certificate review updated','Request '.$r['tracking_number'].' review: '.$decision.'.',$id,'certificate');
        }
    });
}
function confirm_payment(int $id, array $staff, array $input): void
{
    assert_role($staff,['treasurer']);
    try {
        Database::transaction(function () use ($id,$staff,$input): void {
            $r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? FOR UPDATE',[$id]);
            if (!$r || !in_array($r['status'],['pending','processing','approved'],true) || ($r['payment_method'] ?? 'cash')!=='cash' || $r['verification_status']!=='verified' || !in_array($r['payment_status'],['pending','reversed'],true) || $r['fee_due']===null) throw new InvalidArgumentException('Request is not eligible for payment, or payment was already confirmed.');
            $b=Database::fetchOne('SELECT * FROM resident_masterlist WHERE id=? FOR UPDATE',[$r['beneficiary_id']]);
            if (!eligible_master($b)) throw new InvalidArgumentException('Beneficiary must be active and verified.');
            $amount=money_cents(required_text($input,'amount',20));
            if ($amount<=0 || $amount!==money_cents((string)$r['fee_due'])) throw new InvalidArgumentException('Amount received must equal the stored required fee.');
            if (($input['received'] ?? '')!=='1') throw new InvalidArgumentException('Confirm that cash was actually received.');
            $transactionCode='PAY-'.bin2hex(random_bytes(12));
            $receipt='AUTO-'.$transactionCode;
            $tid=Database::insert('INSERT INTO payment_transactions(transaction_code,request_id,required_fee,amount_received,receipt_reference,treasurer_id,remarks) VALUES(?,?,?,?,?,?,NULL)',[
                $transactionCode,$id,$r['fee_due'],money_decimal($amount),$receipt,$staff['admin_id'],
            ]);
            Database::query("UPDATE certificate_requests SET payment_status='confirmed' WHERE request_id=?",[$id]);
            notify_request_staff($id,'Cash payment confirmed',$r['tracking_number'].' payment confirmed by the Treasurer.');
            audit_event($staff,'payment_confirmed','payment',$tid,['payment_status'=>$r['payment_status']],['amount'=>money_decimal($amount),'receipt'=>$receipt],'Cash receipt verified',$id);
            create_notification((int)$r['resident_id'],'request_update','Payment confirmed','Payment for '.$r['tracking_number'].' has been recorded. Your certificate is queued for processing.',$id,'certificate');
        });
    } catch (Throwable $e) {
        $rule = $e instanceof PDOException && $e->getCode()==='23000' ? 'duplicate_receipt' : (str_contains($e->getMessage(),'Amount received') ? 'incorrect_amount_attempt' : (str_contains($e->getMessage(),'already confirmed') ? 'duplicate_payment_attempt' : 'payment_attempt'));
        flag_transaction($rule,bin2hex(random_bytes(12)),'Rejected payment attempt: invalid amount, duplicate, or ineligible request.',$id,(int)$staff['admin_id']);
        audit_event($staff,'payment_rejected','certificate',$id,[],[],'Invalid or duplicate payment attempt',$id);
        if ($e instanceof PDOException && $e->getCode()==='23000') throw new InvalidArgumentException('Receipt reference already exists.');
        throw $e;
    }
}
function request_reversal(int $transactionId, array $staff, string $reason): void
{
    assert_role($staff,['treasurer']);
    if (trim($reason)==='' || mb_strlen($reason)>1000) throw new InvalidArgumentException('Provide a correction/reversal reason.');
    Database::transaction(function () use ($transactionId,$staff,$reason): void {
        $p=Database::fetchOne('SELECT * FROM payment_transactions WHERE transaction_id=?',[$transactionId]);
        if (!$p) throw new InvalidArgumentException('Payment not found.');
        $r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? FOR UPDATE',[$p['request_id']]);
        if ($r['status']!=='pending' || $r['payment_status']!=='confirmed') throw new InvalidArgumentException('Only payments for certificates not yet processed may be reversed.');
        if (Database::fetchOne('SELECT reversal_id FROM payment_reversals WHERE transaction_id=?',[$transactionId])) throw new InvalidArgumentException('A reversal request already exists.');
        $rid=Database::insert('INSERT INTO payment_reversals(transaction_id,requested_by,reason) VALUES(?,?,?)',[$transactionId,$staff['admin_id'],$reason]);
        audit_event($staff,'payment_correction_requested','reversal',$rid,[],['transaction_id'=>$transactionId],$reason,(int)$p['request_id']);
    });
}
function decide_reversal(int $id, array $staff, array $input): void
{
    assert_role($staff,['treasurer']);
    $decision=required_text($input,'decision',20);
    if (!in_array($decision,['approved','rejected'],true)) throw new InvalidArgumentException('Invalid reversal decision.');
    $reason=required_text($input,'reason');
    $refund=$decision==='approved'?required_text($input,'refund_reference',100):null;
    Database::transaction(function () use ($id,$staff,$decision,$reason,$refund): void {
        $p=Database::fetchOne('SELECT p.* FROM payment_transactions p JOIN payment_reversals v ON v.transaction_id=p.transaction_id WHERE v.reversal_id=?',[$id]);
        if (!$p) throw new InvalidArgumentException('Reversal not found.');
        $r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? FOR UPDATE',[$p['request_id']]);
        $v=Database::fetchOne('SELECT * FROM payment_reversals WHERE reversal_id=? FOR UPDATE',[$id]);
        if ($v['status']!=='pending' || $r['status']!=='pending') throw new InvalidArgumentException('Reversal cannot be decided after processing or a prior decision.');
        Database::query('UPDATE payment_reversals SET status=?,decided_by=?,decision_reason=?,refund_reference=?,decided_at=NOW() WHERE reversal_id=?',[$decision,$staff['admin_id'],$reason,$refund,$id]);
        if ($decision==='approved') Database::query("UPDATE certificate_requests SET payment_status='reversed' WHERE request_id=?",[$p['request_id']]);
        audit_event($staff,'reversal_'.$decision,'reversal',$id,['status'=>'pending'],['status'=>$decision,'amount'=>$p['amount_received']],$reason,(int)$p['request_id']);
        create_notification((int)$r['resident_id'],'request_update','Payment review updated','Payment reversal for '.$r['tracking_number'].': '.$decision.'.',(int)$p['request_id'],'certificate');
    });
}
function process_certificate(int $id, array $staff, array $input): void
{
    assert_role($staff,['secretary']);
    Database::transaction(function () use ($id,$staff,$input): void {
        $r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? FOR UPDATE',[$id]);
        if (!$r || !certificate_can_prepare($r)) throw new InvalidArgumentException('The Treasurer must confirm the cash payment before the Secretary can process the certificate.');
        if (!in_array(($r['payment_method'] ?? 'cash'),['cash','simulated_qr'],true)) throw new InvalidArgumentException('This payment method cannot enter certificate processing.');
        if (($input['status'] ?? '')==='released' && !payment_cleared($r)) throw new InvalidArgumentException('Payment must be confirmed before release.');
        $b=Database::fetchOne('SELECT * FROM resident_masterlist WHERE id=? FOR UPDATE',[$r['beneficiary_id']]);
        if (!eligible_master($b)) throw new InvalidArgumentException('Beneficiary is no longer eligible.');
        if (Database::count("SELECT COUNT(*) FROM payment_reversals v JOIN payment_transactions p ON p.transaction_id=v.transaction_id WHERE p.request_id=? AND v.status='pending'",[$id])) throw new InvalidArgumentException('Resolve the pending payment correction before processing.');
        $next=required_text($input,'status',20);
        $allowed=['pending'=>'processing','processing'=>'approved','approved'=>'released'];
        if (($allowed[$r['status']] ?? null)!==$next) throw new InvalidArgumentException('Invalid certificate status transition.');
        $signing=$r['signing_reference']; $recipient=$r['authorized_recipient'];
        if ($next==='approved') $signing=required_text($input,'signing_reference',255);
        if ($next==='released') {
            if (!$signing || ($input['identity_checked'] ?? '')!=='1') throw new InvalidArgumentException('Signed authorization and recipient identity verification are required.');
            $recipient=required_text($input,'recipient',200);
            if (mb_strtolower($recipient)!==mb_strtolower((string)$r['authorized_recipient'])) throw new InvalidArgumentException('Release only to the recorded authorized recipient.');
        }
        $number=$r['certificate_number'] ?: 'CERT-'.date('Y').'-'.str_pad((string)$id,8,'0',STR_PAD_LEFT);
        Database::query('UPDATE certificate_requests SET status=?,certificate_number=?,prepared_by=COALESCE(prepared_by,?),processed_by=?,signing_reference=?,released_by=?,released_at=?,release_date=? WHERE request_id=?',[
            $next,$number,$staff['admin_id'],$staff['admin_id'],$signing,$next==='released'?$staff['admin_id']:null,$next==='released'?date('Y-m-d H:i:s'):null,$next==='released'?date('Y-m-d'):null,$id,
        ]);
        if ($next === 'processing') Database::query('UPDATE certificate_requests SET prepared_at=NOW() WHERE request_id=?',[$id]);
        if ($next === 'approved') Database::query('UPDATE certificate_requests SET ready_at=NOW() WHERE request_id=?',[$id]);
        audit_event($staff,'certificate_'.$next,'certificate',$id,['status'=>$r['status']],['status'=>$next,'certificate_number'=>$number],$next==='released'?'Authorized recipient identity checked':'',$id);
        notify_request_staff($id,'Certificate status updated',$r['tracking_number'].': '.status_label($next).'.');
        create_notification((int)$r['resident_id'],'request_update','Certificate status updated','Request '.$r['tracking_number'].': '.status_label($next).'.'.(!payment_cleared($r)?' Payment is required before release.':''),$id,'certificate');
    });
}
