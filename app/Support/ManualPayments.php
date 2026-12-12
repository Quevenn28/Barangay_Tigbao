<?php
declare(strict_types=1);

function manual_gcash_ready(): bool
{
    return get_setting('gcash_account_name')!=='' && preg_match('/^09[0-9]{9}$/D',get_setting('gcash_account_number'))===1;
}

function manual_payment_ready(string $method): bool
{
    return $method==='gcash' ? manual_gcash_ready() : ($method==='bank_transfer' && get_setting('bank_name')!=='' && get_setting('bank_account_name')!=='' && get_setting('bank_account_number')!=='');
}

function manual_payment_account(string $method): string
{
    return $method==='gcash' ? get_setting('gcash_account_name').' / '.get_setting('gcash_account_number') : get_setting('bank_name').' / '.get_setting('bank_account_name').' / '.get_setting('bank_account_number');
}

function manual_payment_label(string $method): string { return $method==='bank_transfer'?'Bank transfer':'GCash'; }
function manual_submission_label(string $status): string { return match($status) { 'confirmed'=>'Verified','rejected'=>'Rejected',default=>'Pending' }; }
function payment_receipt_types(): array { return ['image/jpeg','image/png','application/pdf']; }
function manual_payment_reference(string $method,string $reference): string { return ($method==='bank_transfer'?'BANK-':'GCASH-').$reference; }

function latest_gcash_submission(int $id): ?array
{
    return Database::fetchOne('SELECT * FROM gcash_submissions WHERE request_id=? ORDER BY submission_id DESC LIMIT 1',[$id]);
}

function submit_gcash_payment(int $id, int $residentId, array $input, string $proof): void
{
    $request=Database::fetchOne('SELECT payment_method FROM certificate_requests WHERE request_id=? AND resident_id=?',[$id,$residentId]);
    $method=(string)($input['payment_method'] ?? $request['payment_method'] ?? '');
    if (!in_array($method,['gcash','bank_transfer'],true) || !$request || $request['payment_method']!==$method) throw new InvalidArgumentException('Select the payment method recorded on your request.');
    if (!manual_payment_ready($method)) throw new InvalidArgumentException('The barangay has not configured this receiving account yet.');
    $path=UPLOAD_PATH.'payment-proofs/'.$proof;
    if (!preg_match('/^bc_[a-f0-9]{32}\.(jpg|png|pdf)$/D',$proof) || !is_file($path) || filesize($path)>MAX_FILE_SIZE || !in_array((new finfo(FILEINFO_MIME_TYPE))->file($path),payment_receipt_types(),true)) throw new InvalidArgumentException('Upload a valid JPG, PNG or PDF receipt, up to 5 MB.');
    $reference=required_text($input,'reference_number',30);
    $reference=strtoupper($reference);
    if (!preg_match($method==='gcash'?'/^[0-9]{10,30}$/D':'/^[A-Z0-9][A-Z0-9-]{3,29}$/D',$reference)) throw new InvalidArgumentException('Enter a valid transaction reference (GCash: 10–30 digits; bank: 4–30 letters, digits or hyphens).');
    $amount=money_decimal(money_cents(required_text($input,'amount',20)));
    Database::transaction(function () use ($id,$residentId,$reference,$amount,$proof,$method): void {
        $r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? AND resident_id=? FOR UPDATE',[$id,$residentId]);
        if (!$r || $r['payment_method']!==$method || $r['verification_status']!=='verified' || !in_array($r['status'],['pending','processing','approved'],true) || !in_array($r['payment_status'],['pending','reversed'],true) || $r['fee_due']===null || money_cents($amount)<=0 || $amount!==$r['fee_due']) throw new InvalidArgumentException('Request is not eligible, or the amount does not match the required fee.');
        $latest=latest_gcash_submission($id);
        if ($latest && $latest['status']==='pending') throw new InvalidArgumentException('Your submission is already awaiting Treasurer verification.');
        if (Database::fetchOne('SELECT transaction_id FROM payment_transactions WHERE receipt_reference=?',[manual_payment_reference($method,$reference)])) throw new InvalidArgumentException('This payment reference has already been recorded.');
        Database::query('INSERT INTO gcash_submissions(request_id,payment_method,reference_number,amount,proof_file,receiving_account) VALUES(?,?,?,?,?,?)',[$id,$method,$reference,$amount,$proof,manual_payment_account($method)]);
        audit_event(['id'=>$residentId],$method.'_submitted','certificate',$id,[],['reference'=>$reference],'Awaiting actual receipt verification',$id);
        Database::query('INSERT INTO staff_notifications(role,request_id,title,message) VALUES(?,?,?,?)',['treasurer',$id,manual_payment_label($method).' awaiting verification',$r['tracking_number'].' has a payment submission to review.']);
    });
}

function review_gcash_payment(int $submissionId, array $staff, array $input): void
{
    assert_role($staff,['treasurer']);
    $decision=$input['decision'] ?? '';
    if (!in_array($decision,['confirm','reject'],true)) throw new InvalidArgumentException('Choose a valid payment decision.');
    $reason=$decision==='reject'?required_text($input,'reason'):'';
    if ($decision==='confirm' && ($input['received'] ?? '')!=='1') throw new InvalidArgumentException('Verify the actual incoming transaction in the receiving account first.');
    try { Database::transaction(function () use ($submissionId,$staff,$input,$decision,$reason): void {
        $s=Database::fetchOne('SELECT * FROM gcash_submissions WHERE submission_id=?',[$submissionId]);
        if (!$s) throw new InvalidArgumentException('Submission not found.');
        $id=(int)$s['request_id'];
        $r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? FOR UPDATE',[$id]);
        $s=Database::fetchOne('SELECT * FROM gcash_submissions WHERE submission_id=? FOR UPDATE',[$submissionId]);
        if ($s['status']!=='pending' || $r['payment_method']!==$s['payment_method'] || !in_array($r['payment_status'],['pending','reversed'],true)) throw new InvalidArgumentException('This submission has already been reviewed or payment is cleared.');
        if ($decision==='confirm') {
            if ($r['verification_status']!=='verified' || !in_array($r['status'],['pending','processing','approved'],true) || $s['amount']!==$r['fee_due'] || !eligible_master(Database::fetchOne('SELECT * FROM resident_masterlist WHERE id=?',[$r['beneficiary_id']]))) throw new InvalidArgumentException('Request is no longer eligible for payment.');
            $transactionId=Database::insert("INSERT INTO payment_transactions(transaction_code,request_id,required_fee,amount_received,method,receipt_reference,treasurer_id,remarks) VALUES(?,?,?,?,?,?,?,?)",['PAY-'.bin2hex(random_bytes(12)),$id,$r['fee_due'],$s['amount'],$s['payment_method'],manual_payment_reference($s['payment_method'],$s['reference_number']),$staff['admin_id'],'Actual incoming transfer verified; submission #'.$submissionId]);
            Database::query("UPDATE certificate_requests SET payment_status='confirmed' WHERE request_id=?",[$id]);
        }
        $status=$decision==='confirm'?'confirmed':'rejected';
        Database::query('UPDATE gcash_submissions SET status=?,reason=?,reviewed_by=?,reviewed_at=NOW() WHERE submission_id=?',[$status,$reason,$staff['admin_id'],$submissionId]);
        audit_event($staff,$s['payment_method'].'_'.$status,'certificate',$id,[],['submission_id'=>$submissionId],$reason,$id);
        notify_request_staff($id,manual_payment_label($s['payment_method']).' '.manual_submission_label($status),$r['tracking_number'].' payment '.manual_submission_label($status).'.');
        $notificationTitle=$status==='confirmed'?manual_payment_label($s['payment_method']).' payment verified':'Payment submission rejected';
        $notificationMessage=$status==='confirmed'
            ? $r['tracking_number'].': Payment received and verified. Your payment acknowledgement is available in Payment details.'
            : $r['tracking_number'].': Your '.manual_payment_label($s['payment_method']).' payment submission was rejected. Reason: '.$reason.' You may submit corrected proof.';
        create_notification((int)$r['resident_id'],'request_update',$notificationTitle,$notificationMessage,$status==='confirmed'?$transactionId:$id,$status==='confirmed'?'payment_receipt':'certificate');
    }); } catch (PDOException $e) {
        if ($e->getCode()==='23000') throw new InvalidArgumentException('This transaction reference has already been recorded.');
        throw $e;
    }
}

function change_unpaid_payment_method(int $id, int $residentId, string $method): void
{
    if (!in_array($method,['cash','gcash','bank_transfer'],true)) throw new InvalidArgumentException('Choose cash, GCash or bank transfer.');
    Database::transaction(function () use ($id,$residentId,$method): void {
        $r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? AND resident_id=? FOR UPDATE',[$id,$residentId]);
        if (!$r || !in_array($r['status'],['pending','processing','approved'],true) || $r['payment_status']!=='pending') throw new InvalidArgumentException('Payment method cannot be changed.');
        if (Database::fetchOne('SELECT submission_id FROM gcash_submissions WHERE request_id=?',[$id])) throw new InvalidArgumentException('A payment attempt already exists. Contact the Treasurer before changing methods.');
        Database::query('UPDATE certificate_requests SET payment_method=? WHERE request_id=?',[$method,$id]);
        audit_event(['id'=>$residentId],'payment_method_changed','certificate',$id,['method'=>$r['payment_method']],['method'=>$method],'',$id);
    });
}
