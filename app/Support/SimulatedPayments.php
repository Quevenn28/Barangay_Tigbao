<?php
declare(strict_types=1);

require_once __DIR__.'/../Lib/QrCode/Ecl.php';
require_once __DIR__.'/../Lib/QrCode/Mode.php';
require_once __DIR__.'/../Lib/QrCode/QrSegment.php';
require_once __DIR__.'/../Lib/QrCode/QrCode.php';

use KrivArt\QrCode\Ecl;
use KrivArt\QrCode\QrCode;

function create_simulated_payment_intent(int $requestId, int $residentId, string $trackingNumber, string $residentName, string $certificateType, string $amount): void
{
    $token=bin2hex(random_bytes(32));
    $reference='BT-'.strtoupper(bin2hex(random_bytes(8)));
    $url=BASE_URL.'/simulated-payment.php?t='.$token;
    $qr=QrCode::encodeText($url,new Ecl(Ecl::MEDIUM))->toSvgString(4);
    Database::query('INSERT INTO simulated_payment_intents(request_id,resident_id,payment_reference,payment_token,amount,qr_svg) VALUES(?,?,?,?,?,?)',[$requestId,$residentId,$reference,$token,$amount,$qr]);
}

function simulated_payment_intent_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return null;
    return Database::fetchOne('SELECT i.*,c.tracking_number,c.certificate_type,c.verification_status,c.status request_status,r.full_name resident_name FROM simulated_payment_intents i JOIN certificate_requests c ON c.request_id=i.request_id JOIN residents r ON r.id=i.resident_id WHERE i.payment_token=?',[$token]);
}

function simulate_payment(string $token, string $result): string
{
    if (!in_array($result,['success','failed'],true)) throw new InvalidArgumentException('Choose a valid test result.');
    $intent=simulated_payment_intent_by_token($token);
    if (!$intent) throw new InvalidArgumentException('This payment QR is invalid or unavailable.');
    return Database::transaction(function () use ($intent,$result): string {
        $request=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? FOR UPDATE',[(int)$intent['request_id']]);
        $i=Database::fetchOne('SELECT * FROM simulated_payment_intents WHERE intent_id=? FOR UPDATE',[(int)$intent['intent_id']]);
        if (!$request || !$i || $request['payment_method']!=='simulated_qr' || !in_array($request['status'],['pending','processing','approved'],true) || !in_array($request['payment_status'],['pending','reversed'],true) || $request['fee_due']!==$i['amount']) throw new InvalidArgumentException('This request is not eligible for payment.');
        if (in_array($i['status'],['awaiting_review','confirmed'],true)) throw new InvalidArgumentException('A successful simulation is already awaiting Treasurer review or confirmed.');
        $status=$result==='success'?'awaiting_review':'failed';
        $paymentId=Database::insert('INSERT INTO simulated_payment_attempts(intent_id,request_id,resident_id,payment_reference,amount,transaction_status) VALUES(?,?,?,?,?,?)',[(int)$i['intent_id'],(int)$request['request_id'],(int)$request['resident_id'],$i['payment_reference'],$i['amount'],$status]);
        Database::query('UPDATE simulated_payment_intents SET status=?,latest_payment_id=?,reviewed_by=NULL,reviewed_at=NULL,review_remarks=NULL WHERE intent_id=?',[$status,$paymentId,(int)$i['intent_id']]);
        if ($result==='success') {
            notify_request_staff((int)$request['request_id'],'Payment awaiting review',$request['tracking_number'].' has a payment result awaiting Treasurer review.');
            create_notification((int)$request['resident_id'],'request_update','Payment submitted for review','Your payment result is awaiting Treasurer confirmation.',$request['request_id'],'certificate');
        } else {
            create_notification((int)$request['resident_id'],'request_update','Payment unsuccessful',$request['tracking_number'].': the payment was not confirmed. No payment was recorded as received. You may try again.',$request['request_id'],'certificate');
        }
        audit_event(null,'simulated_payment_'.$result,'payment',$paymentId,[],['status'=>$status,'amount'=>$i['amount']],'SIMULATED / TEST ONLY',$request['request_id']);
        return $status;
    });
}

function review_simulated_payment(int $paymentId, array $staff, array $input): void
{
    assert_role($staff,['treasurer']);
    $decision=required_text($input,'decision',20);
    if (!in_array($decision,['confirm','reject'],true)) throw new InvalidArgumentException('Choose confirm or reject.');
    $remarks=required_text($input,'remarks',1000);
    Database::transaction(function () use ($paymentId,$staff,$decision,$remarks): void {
        $payment=Database::fetchOne('SELECT * FROM simulated_payment_attempts WHERE payment_id=? FOR UPDATE',[$paymentId]);
        if (!$payment) throw new InvalidArgumentException('Simulated payment was not found.');
        $request=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? FOR UPDATE',[(int)$payment['request_id']]);
        $intent=Database::fetchOne('SELECT * FROM simulated_payment_intents WHERE intent_id=? FOR UPDATE',[(int)$payment['intent_id']]);
        if (!$request || !$intent || $intent['status']!=='awaiting_review' || (int)$intent['latest_payment_id']!==$paymentId || $payment['transaction_status']!=='awaiting_review') throw new InvalidArgumentException('This simulated payment has already been reviewed or is no longer current.');
        if ($request['verification_status']!=='verified') throw new InvalidArgumentException('Secretary verification is required before Treasurer payment review.');
        if ($decision==='confirm') {
            if ($request['fee_due']!==$intent['amount'] || !in_array($request['payment_status'],['pending','reversed'],true)) throw new InvalidArgumentException('Request eligibility or amount has changed.');
            $code='PAY-'.bin2hex(random_bytes(12));
            Database::insert('INSERT INTO payment_transactions(transaction_code,request_id,required_fee,amount_received,method,receipt_reference,treasurer_id,remarks) VALUES(?,?,?,?,?,?,?,?)',[$code,(int)$request['request_id'],$intent['amount'],$intent['amount'],'simulated_qr',$intent['payment_reference'],$staff['admin_id'],'SIMULATED / TEST ONLY. '.$remarks]);
            Database::query("UPDATE certificate_requests SET payment_status='confirmed',simulated_treasurer_confirmed_at=NOW(),simulated_treasurer_id=? WHERE request_id=?",[$staff['admin_id'],(int)$request['request_id']]);
            Database::query("UPDATE simulated_payment_attempts SET transaction_status='confirmed',treasurer_id=?,treasurer_reviewed_at=NOW(),treasurer_remarks=? WHERE payment_id=?",[$staff['admin_id'],$remarks,$paymentId]);
            Database::query("UPDATE simulated_payment_intents SET status='confirmed',reviewed_by=?,reviewed_at=NOW(),review_remarks=? WHERE intent_id=?",[$staff['admin_id'],$remarks,(int)$intent['intent_id']]);
            notify_request_staff((int)$request['request_id'],'Certificate ready for processing',$request['tracking_number'].' has a Treasurer-confirmed payment and is ready for Secretary processing.');
            create_notification((int)$request['resident_id'],'request_update','Payment confirmed','Payment for '.$request['tracking_number'].' was reviewed and confirmed by the Treasurer.',$request['request_id'],'certificate');
            audit_event($staff,'simulated_payment_confirmed','payment',$paymentId,['status'=>'awaiting_review'],['status'=>'confirmed'],$remarks,(int)$request['request_id']);
        } else {
            Database::query("UPDATE simulated_payment_attempts SET transaction_status='rejected',treasurer_id=?,treasurer_reviewed_at=NOW(),treasurer_remarks=? WHERE payment_id=?",[$staff['admin_id'],$remarks,$paymentId]);
            Database::query("UPDATE simulated_payment_intents SET status='rejected',reviewed_by=?,reviewed_at=NOW(),review_remarks=? WHERE intent_id=?",[$staff['admin_id'],$remarks,(int)$intent['intent_id']]);
            create_notification((int)$request['resident_id'],'request_update','Payment needs attention','Payment for '.$request['tracking_number'].' was not confirmed. Reason: '.$remarks.' Please contact the Treasurer.',$request['request_id'],'certificate');
            audit_event($staff,'simulated_payment_rejected','payment',$paymentId,['status'=>'awaiting_review'],['status'=>'rejected'],$remarks,(int)$request['request_id']);
        }
    });
}
