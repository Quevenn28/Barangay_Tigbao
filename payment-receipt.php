<?php
require_once __DIR__.'/app/bootstrap.php';
$resident=auth_resident(); $staff=auth_admin();
$p=Database::fetchOne('SELECT p.*,c.resident_id,c.tracking_number,c.certificate_type,u.fullname treasurer FROM payment_transactions p JOIN certificate_requests c ON c.request_id=p.request_id LEFT JOIN admin_users u ON u.admin_id=p.treasurer_id WHERE p.transaction_id=?',[(int)($_GET['id'] ?? 0)]);
if (!$p || !(($resident && (int)$resident['id']===(int)$p['resident_id']) || ($staff && in_array(staff_role($staff),['treasurer','captain'],true)))) { http_response_code(404); exit('Acknowledgement not found.'); }
$reversal=Database::fetchOne("SELECT reversal_id FROM payment_reversals WHERE transaction_id=? AND status='approved'",[$p['transaction_id']]);
header('Cache-Control: private, no-store');
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Payment acknowledgement</title><style>body{font:16px system-ui;max-width:680px;margin:40px auto;padding:20px}dt{font-weight:bold;margin-top:14px}dd{margin:4px 0}@media print{button,a{display:none}}</style></head><body>
<h1>Payment acknowledgement</h1><p><?= h(get_setting('barangay_name','Barangay Tigbao')) ?></p>
<?php if ($p['method']==='simulated_qr'): ?><p><strong>PAID — confirmed by the Treasurer.</strong></p><?php endif; ?>
<?php if ($reversal): ?><strong>This payment has been reversed. This acknowledgement is not evidence of a currently cleared payment.</strong><?php endif; ?>
<dl><dt>Payment status</dt><dd>PAID</dd><dt>Acknowledgement number</dt><dd><?= h($p['transaction_code']) ?></dd><dt>Certificate request</dt><dd><?= h($p['tracking_number'].' / '.cert_type_label($p['certificate_type'])) ?></dd><dt>Amount received</dt><dd>PHP <?= h($p['amount_received']) ?></dd><dt>Payment method / reference</dt><dd><?= h(strtoupper($p['method']).' / '.$p['receipt_reference']) ?></dd><dt>Confirmed by</dt><dd><?= h($p['treasurer'] ?? 'Payment provider') ?></dd><dt>Recorded on</dt><dd><?= h($p['created_at']) ?></dd></dl>
<p>Please verify these details and contact the Treasurer if anything is incorrect. This system acknowledgement does not replace an official receipt required by the barangay.</p>
<button onclick="window.print()">Print / save as PDF</button> <a href="payment.php?id=<?= (int)$p['request_id'] ?>">Back to payment details</a>
</body></html>
