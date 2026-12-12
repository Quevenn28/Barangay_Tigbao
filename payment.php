<?php
require_once __DIR__.'/app/bootstrap.php';
$resident=require_resident_auth();
$id=(int)($_GET['id'] ?? 0);
$r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=? AND resident_id=?',[$id,$resident['id']]);
if (!$r) { http_response_code(404); exit('Request not found.'); }
$submission=latest_gcash_submission($id);
$intent=Database::fetchOne('SELECT * FROM simulated_payment_intents WHERE request_id=? AND resident_id=?',[$id,$resident['id']]);
$submissionHistory=Database::paginate('SELECT s.*,u.fullname verifier FROM gcash_submissions s LEFT JOIN admin_users u ON u.admin_id=s.reviewed_by WHERE s.request_id=? ORDER BY s.submission_id DESC',[$id],max(1,(int)($_GET['history_page'] ?? 1)));
$eligible=in_array($r['status'],['pending','processing','approved'],true) && in_array($r['payment_status'],['pending','reversed'],true);
?>
<!DOCTYPE html><html lang="en" data-bs-theme="<?= app_theme() ?>"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Certificate payment</title><?php require __DIR__.'/views/partials/head-dependencies.php'; ?><link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>"></head><body><main class="container py-5" style="max-width:760px">
<h1 class="h3">Certificate payment</h1>
<p><?= h($r['tracking_number']) ?> · <?= h($r['payment_method']==='cash'?'CASH':'LEGACY '.strtoupper($r['payment_method'])) ?> · PHP <?= h($r['fee_due']) ?></p>
<section class="card card-body mb-3"><h2 class="h5">Payment status</h2><p class="mb-1"><strong><?= h($r['payment_status']==='confirmed'?'Confirmed by Treasurer':status_label($r['payment_status'])) ?></strong></p>
<?php if ($r['payment_method']==='simulated_qr' && $intent): ?>
<p><strong>Payment status is recorded in the system. Treasurer confirmation is required before it counts as paid.</strong></p>
<p class="mb-1">Request: <?= h($r['tracking_number']) ?><br>Payment reference: <?= h($intent['payment_reference']) ?><br>Resident: <?= h($resident['full_name']) ?><br>Certificate: <?= h(cert_type_label($r['certificate_type'])) ?><br>Amount: PHP <?= h($intent['amount']) ?></p>
<p>Payment status: <strong><?= h(strtoupper(str_replace('_',' ',$intent['status']))) ?></strong></p>
<?php if (in_array($intent['status'],['pending','failed','rejected'],true)): ?><p>Scan this QR code to record your payment result.</p><img class="img-fluid border rounded bg-white p-2" style="width:260px" src="data:image/svg+xml;base64,<?= base64_encode($intent['qr_svg']) ?>" alt="Payment QR code"><p class="small text-muted mt-2">Treasurer confirmation is required before the payment counts as paid.</p><a class="btn btn-outline-primary" href="simulated-payment.php?t=<?= h($intent['payment_token']) ?>">Open payment page</a>
<?php elseif ($intent['status']==='awaiting_review'): ?><p class="mb-0">Payment is awaiting Treasurer confirmation.<?php if($r['verification_status']!=='verified'): ?> Secretary verification is still required before Treasurer review and certificate processing.<?php else: ?> It does not count as paid until confirmed.<?php endif; ?></p>
<?php elseif ($intent['status']==='confirmed'): ?><p class="mb-2">PAID — Treasurer confirmed this payment. The Secretary can now process the certificate.</p><?php $receipt=Database::fetchOne("SELECT transaction_id FROM payment_transactions WHERE request_id=? AND method='simulated_qr' ORDER BY transaction_id DESC LIMIT 1",[$id]); ?><?php if($receipt): ?><a class="btn btn-outline-success" href="payment-receipt.php?id=<?= (int)$receipt['transaction_id'] ?>">View / download paid receipt</a><?php endif; ?>
<?php endif; ?>
<?php elseif ($eligible && $r['payment_method']==='cash'): ?><p class="mb-0">Pay PHP <?= h($r['fee_due']) ?> in cash at the barangay office. The Treasurer records the payment after receiving the cash.</p>
<?php elseif ($eligible): ?><p class="mb-0">This request uses a legacy non-cash payment method. Online payments are no longer accepted. Contact the barangay Treasurer to reconcile this request; do not submit another payment.</p>
<?php elseif ($r['payment_status']==='confirmed'): ?><p class="mb-0">The Treasurer recorded the payment. The Secretary can now process and print the certificate.</p>
<?php endif; ?></section>
<?php if ($submission): ?><section class="card card-body mb-3"><h2 class="h5">Legacy payment submission</h2><p>Reference: <?= h($submission['reference_number']) ?><br>PHP <?= h($submission['amount']) ?> · <?= h(manual_submission_label($submission['status'])) ?><br>Receiving account: <?= h($submission['receiving_account']) ?></p><a href="payment-proof.php?id=<?= (int)$submission['submission_id'] ?>" target="_blank" rel="noopener">View submitted proof</a><?php if ($submission['reason']): ?><p class="mt-2 mb-0">Treasurer feedback: <?= h($submission['reason']) ?></p><?php endif; ?></section><?php endif; ?>
<?php foreach (Database::fetchAll('SELECT transaction_id,transaction_code FROM payment_transactions WHERE request_id=? ORDER BY transaction_id DESC',[$id]) as $receipt): ?><p><a class="btn btn-outline-success" href="payment-receipt.php?id=<?= (int)$receipt['transaction_id'] ?>">View payment acknowledgement <?= h($receipt['transaction_code']) ?></a></p><?php endforeach; ?>
<h2 class="h5 mt-4">Payment submission history</h2><div class="table-responsive"><table class="table"><thead><tr><th>Method / reference</th><th>Amount</th><th>Status</th><th>Submitted / reviewed</th><th>Treasurer / reason</th><th>Receipt</th></tr></thead><tbody>
<?php foreach ($submissionHistory['data'] as $item): ?><tr><td><?= h(manual_payment_label($item['payment_method'])) ?><br><?= h($item['reference_number']) ?></td><td>PHP <?= h($item['amount']) ?></td><td><?= h(manual_submission_label($item['status'])) ?></td><td><?= h($item['created_at']) ?><br><?= h($item['reviewed_at']) ?></td><td><?= h($item['verifier']) ?><br><?= h($item['reason']) ?></td><td><a href="payment-proof.php?id=<?= (int)$item['submission_id'] ?>" target="_blank" rel="noopener">View receipt</a></td></tr><?php endforeach; ?>
</tbody></table><?php if (!$submissionHistory['data']): ?><p>No legacy submissions.</p><?php endif; ?></div>
<?php for ($page=1;$page<=$submissionHistory['last_page'];$page++): ?><a class="btn btn-sm btn-outline-secondary" href="?id=<?= $id ?>&amp;history_page=<?= $page ?>"><?= $page ?></a><?php endfor; ?> <a href="my-requests.php">Back to My Requests</a></main></body></html>
