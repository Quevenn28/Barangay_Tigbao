<?php
require_once __DIR__.'/../app/bootstrap.php';
$admin=require_admin_auth();
assert_role($admin,['captain','treasurer']);
$title='Cash payment instructions'; $error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        if (!verify_csrf()) throw new InvalidArgumentException('Invalid CSRF token.');
        $instructions=$_POST['payment_instructions'] ?? '';
        if (!is_string($instructions) || mb_strlen(trim($instructions))>2000) throw new InvalidArgumentException('Instructions must be 2,000 characters or fewer.');
        $instructions=trim($instructions);
        Database::transaction(function () use ($admin,$instructions): void {
            $old=get_setting('payment_instructions');
            update_setting('payment_instructions',$instructions);
            if ($old!==$instructions) audit_event($admin,'cash_payment_instructions_changed','setting',null,['payment_instructions'=>$old],['payment_instructions'=>$instructions]);
        });
        $success='Cash payment instructions saved.';
    } catch (Throwable $e) {
        $error=$e instanceof InvalidArgumentException?$e->getMessage():'Unable to save cash payment instructions.';
    }
}
$instructions=get_setting('payment_instructions');
require __DIR__.'/../views/partials/governance-header.php';
?>
<?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="workflow-card"><h2 class="h5">QR payments</h2><p>New certificate requests use a local QR code to record a payment result. The Treasurer reviews the result and confirms the payment before certificate processing. Legacy cash requests can still be recorded in the Payments queue.</p>
<form method="post"><?= csrf_field() ?><label class="form-label" for="payment-instructions">Optional office guidance for legacy cash payments</label><textarea class="form-control mb-3" id="payment-instructions" name="payment_instructions" rows="6" maxlength="2000"><?= h($instructions) ?></textarea><button class="btn btn-primary">Save instructions</button></form></section>
<a href="payments.php">Back to payments</a>
<?php require __DIR__.'/../views/partials/governance-footer.php'; ?>
