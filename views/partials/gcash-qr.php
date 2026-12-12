<dialog id="gcash-qr-dialog" style="border:0;border-radius:16px;max-width:min(94vw,460px);padding:24px;text-align:center" aria-labelledby="gcash-qr-title">
<h2 id="gcash-qr-title" class="h4">Scan with GCash</h2>
<?php if (manual_gcash_ready() && get_setting('gcash_qr_file')): ?>
<img src="<?= h(BASE_URL.'/uploads/gcash-qr/'.rawurlencode(basename(get_setting('gcash_qr_file')))) ?>" alt="Barangay GCash receiving QR" style="display:block;width:100%;max-width:300px;margin:16px auto">
<p><strong><?= h(get_setting('gcash_account_name')) ?></strong><br><?= h(get_setting('gcash_account_number')) ?></p>
<?php else: ?><p>The Treasurer has not configured a GCash QR code yet. Please contact the barangay office.</p><?php endif; ?>
<p><?= h($gcashQrMessage ?? 'Submit and verify your certificate request first. Your payment page will show the exact amount to send. Do not pay twice.') ?></p>
<p>After sending payment, submit your GCash reference and screenshot. Scanning the QR does not confirm payment.</p>
<form method="dialog"><button class="btn btn-primary">Close</button></form>
</dialog>
<script src="<?= asset_url('assets/js/pages/gcash-qr.js') ?>" defer></script>
