<?php
require_once __DIR__.'/app/bootstrap.php';
$token=(string)($_GET['t'] ?? $_POST['t'] ?? '');
$intent=simulated_payment_intent_by_token($token);
if (!$intent) { http_response_code(404); exit('Payment link not found.'); }
$error=''; $resultMessage='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf()) { http_response_code(403); $error='Invalid security token. Refresh the page and try again.'; }
    else try {
        $status=simulate_payment($token,'success');
        $intent=simulated_payment_intent_by_token($token);
        $resultMessage='Your payment was submitted to the Treasurer for confirmation. You will be notified after it is reviewed.';
    } catch (Throwable $e) {
    $error=$e instanceof InvalidArgumentException?$e->getMessage():'Unable to record this payment result. Please try again.';
        error_log('Simulated payment action failed: '.$e->getMessage());
    }
}
$canAttempt=in_array($intent['status'],['pending','failed','rejected'],true) && in_array($intent['request_status'],['pending','processing','approved'],true);
?>
<!DOCTYPE html><html lang="en" data-bs-theme="<?= app_theme() ?>"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Simulated payment – <?= h(APP_NAME) ?></title><?php require __DIR__.'/views/partials/head-dependencies.php'; ?><link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>"></head><body><main class="container py-5" style="max-width:720px">
<h1 class="h3">QR payment</h1><p class="badge text-bg-warning">Payment status is subject to Treasurer confirmation</p>
<?php if($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if($resultMessage): ?><div class="alert alert-info" role="status"><?= h($resultMessage) ?></div><?php endif; ?>
<section class="card card-body mb-3"><h2 class="h5">Payment details</h2><p class="mb-0">Request: <?= h($intent['tracking_number']) ?><br>Payment reference: <?= h($intent['payment_reference']) ?><br>Resident: <?= h($intent['resident_name']) ?><br>Certificate: <?= h(cert_type_label($intent['certificate_type'])) ?><br>Amount: PHP <?= h($intent['amount']) ?><br>Status: <?= h(strtoupper(str_replace('_',' ',$intent['status']))) ?></p></section>
<?php if($intent['status']==='awaiting_review'): ?><div class="alert alert-warning">Your payment is waiting for Treasurer confirmation. Certificate processing can continue after it is confirmed.</div>
<?php elseif($intent['status']==='confirmed'): ?><div class="alert alert-success">The Treasurer confirmed this payment. You can return to <a href="my-requests.php">My Requests</a>.</div>
<?php elseif($intent['status']==='rejected'): ?><div class="alert alert-danger">The Treasurer did not confirm this payment. Reason: <?= h($intent['review_remarks'] ?? '') ?></div>
<?php elseif($intent['verification_status']!=='verified'): ?><div class="alert alert-info">You can submit payment now. The Treasurer will wait for Secretary verification before confirming payment; certificate processing also requires both reviews.</div>
<?php endif; ?>
<?php if($canAttempt): ?><section class="card card-body"><h2 class="h5">Pay PHP <?= h($intent['amount']) ?></h2><p>Submit this payment for Treasurer confirmation. The Treasurer will review it before certificate processing.</p><form method="post" class="d-flex flex-wrap gap-2"><?= csrf_field() ?><input type="hidden" name="t" value="<?= h($token) ?>"><button class="btn btn-success" type="submit">Pay</button></form></section><?php endif; ?>
</main></body></html>
