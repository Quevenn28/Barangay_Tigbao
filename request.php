<?php
require_once __DIR__ . '/app/bootstrap.php';
$resident = require_resident_auth();
$masterIdentity = Database::fetchOne('SELECT full_name,address,purok FROM resident_masterlist WHERE account_id=?', [$resident['id']]);
if ($masterIdentity) $resident = array_replace($resident, $masterIdentity);

$error = '';
$type = sanitize($_POST['certificate_type'] ?? $_GET['type'] ?? '');

$cert_types = certificate_options();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verify_csrf()) {
    $error = 'Invalid request.';
  } else {
    $cert_type = sanitize($_POST['certificate_type'] ?? '');
    $purpose = sanitize($_POST['purpose'] ?? '');

    if (!isset($cert_types[$cert_type])) {
      $error = 'Invalid certificate type.';
    } elseif (empty($purpose)) {
      $error = 'Please state your purpose.';
    } else {
      $tracking = generate_tracking('CERT');
      $doc_file = null;
      if (!empty($_FILES['supporting_docs']['name'])) {
        $up = upload_file($_FILES['supporting_docs'], 'certificates', ALLOWED_DOC_TYPES);
        if (!$up['success']) {
          $error = $up['message'];
        } else {
          $doc_file = $up['filename'];
        }
      }
      if (!$error) {
        try {
          if (($_POST['request_for'] ?? '') === 'another') {
            audit_event($resident, 'beneficiary_lookup', 'masterlist', null);
          }
          $id = Database::transaction(function () use ($resident, $tracking, $cert_type, $purpose, $doc_file, $cert_types): int {
            $id = create_certificate_request($resident, $_POST, $doc_file, $tracking);
            create_notification(
              $resident['id'],
              'request_update',
              'Certificate Request Received',
              "Your request for {$cert_types[$cert_type]['label']} (Tracking: $tracking) has been received. Processing time: {$cert_types[$cert_type]['days']} business days.",
              $id,
              'certificate'
            );
            log_activity('resident', $resident['id'], 'cert_request', "Requested: $cert_type");
            return $id;
          });
          header('Location: my-requests.php?success=1&tracking=' . urlencode($tracking));
          exit;
        } catch (Throwable $exception) {
          error_log('Certificate request submission failed: ' . $exception->getMessage());
          if ($doc_file !== null) {
            delete_uploaded_file('certificates', $doc_file);
          }
          $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to submit your request right now. Please try again.';
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Request Certificate – <?= h(APP_NAME) ?></title>
  <?php require __DIR__ . '/views/partials/head-dependencies.php'; ?>
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/pages/request.css') ?>">
</head>

<body class="certificate-page">
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <header class="request-banner d-flex align-items-center gap-3 mb-4">
          <a href="dashboard.php" class="btn btn-sm btn-outline-secondary" style="border-radius:8px" aria-label="Back to dashboard"><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
          <a href="dashboard.php" class="brand-link d-flex align-items-center gap-2">
            <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao logo" class="brand-logo brand-logo-sm">
          </a>
          <div>
            <h4 class="fw-800 mb-0">Request a Certificate</h4>
            <div class="text-muted small">Online certificate application</div>
          </div>
          <button class="theme-btn ms-auto" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
        </header>

        <?php if ($error): ?><div class="alert alert-danger border-0 rounded-3" data-swal-flash data-swal-type="error" data-swal-title="Unable to submit request" data-swal-message="<?= h($error) ?>"><i class="bi bi-exclamation-circle me-2"></i><?= h($error) ?></div><?php endif; ?>

        <form id="request-form" method="POST" enctype="multipart/form-data" class="request-form" data-certificate-request-form>
          <?= csrf_field() ?>
          <div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body p-4">
            <label for="request-for" class="form-label fw-bold">Who is this certificate for?</label>
            <select id="request-for" name="request_for" class="form-select" required><option value="myself">For Myself</option><option value="another" <?= ($_POST['request_for'] ?? '') === 'another' ? 'selected' : '' ?>>For Another Resident</option></select>
            <div class="mt-3" id="representative-fields"><p>For another resident, provide their exact resident ID and full name. Upload signed authorization below. The Captain reviews consent before payment. Business and good moral certificates require personal application.</p>
            <?php foreach (['beneficiary_code'=>'Beneficiary barangay resident ID','beneficiary_name'=>'Beneficiary full name','relationship'=>'Relationship to beneficiary','representative_reason'=>'Reason for requesting on their behalf'] as $field=>$label): ?><label class="form-label d-block"><?= h($label) ?><input name="<?= $field ?>" class="form-control" maxlength="<?= $field==='representative_reason'?1000:($field==='beneficiary_code'?40:200) ?>" value="<?= h($_POST[$field] ?? '') ?>"></label><?php endforeach; ?>
            </div>
          </div></div>
          <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
              <fieldset class="border-0 p-0 m-0">
              <legend class="fw-700 mb-3 fs-6">Step 1: Select Certificate Type</legend>
              <div class="row g-3">
                <?php foreach ($cert_types as $key => $ct): ?>
                  <div class="col-md-6 col-lg-4">
                    <input
                      type="radio"
                      class="btn-check cert-input"
                      name="certificate_type"
                      id="cert_<?= h($key) ?>"
                      value="<?= h($key) ?>"
                      autocomplete="off"
                      <?= $type === $key ? 'checked' : '' ?>
                      required>
                    <label class="cert-card" for="cert_<?= h($key) ?>">
                      <div class="cert-icon" style="background:<?= $ct['color'] ?>18;color:<?= $ct['color'] ?>"><i class="bi <?= $ct['icon'] ?>"></i></div>
                      <div class="cert-title"><?= h($ct['label']) ?></div>
                      <div class="cert-fee">Fee: <?= (float) $ct['fee'] <= 0 ? 'FREE' : 'PHP ' . number_format((float) $ct['fee'], 2) ?> · <?= (int) $ct['days'] ?> days</div>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
              </fieldset>
            </div>
          </div>

          <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
              <h6 class="fw-700 mb-3">Step 2: Applicant Information</h6>
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="applicant-name" class="form-label fw-600 small">Full Name</label>
                  <input id="applicant-name" type="text" class="form-control request-readonly" value="<?= h($resident['full_name']) ?>" readonly>
                </div>
                <div class="col-md-6">
                  <label for="applicant-address" class="form-label fw-600 small">Address</label>
                  <input id="applicant-address" type="text" class="form-control request-readonly" value="<?= h($resident['address'] . ', ' . $resident['purok']) ?>" readonly>
                </div>
                <div class="col-md-6">
                  <label for="applicant-email" class="form-label fw-600 small">Email</label>
                  <input id="applicant-email" type="email" class="form-control request-readonly" value="<?= h($resident['email']) ?>" readonly>
                </div>
                <div class="col-md-6">
                  <label for="applicant-phone" class="form-label fw-600 small">Phone</label>
                  <input id="applicant-phone" type="text" class="form-control request-readonly" value="<?= h($resident['phone']) ?>" readonly>
                </div>
              </div>
            </div>
          </div>

          <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
              <h6 class="fw-700 mb-3">Step 3: Request Details</h6>
              <div class="mb-3">
                <label for="request-purpose" class="form-label fw-600">Purpose of Request <span class="text-danger">*</span></label>
                <textarea id="request-purpose" name="purpose" class="form-control" rows="3" placeholder="Example: For employment purposes, bank account opening, scholarship application..." required><?= h($_POST['purpose'] ?? '') ?></textarea>
              </div>
              <div class="mb-3">
                <label for="supporting-docs" class="form-label fw-600">Supporting Documents <span class="text-muted small fw-400">(Optional &ndash; PDF, JPG, PNG, max 5 MB)</span></label>
                <input type="file" id="supporting-docs" name="supporting_docs" aria-describedby="upload-help" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                <div id="upload-help" class="form-text">Upload any supporting documents like valid ID, proof of residency, etc.</div>
              </div>
            </div>
          </div>

          <div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body p-4">
            <label for="payment-method" class="form-label fw-bold">Step 4: Payment method</label>
            <select id="payment-method" name="payment_method" class="form-select" required>
              <option value="simulated_qr">QR payment</option>
              <option value="cash">Cash</option>
            </select>
            <p class="form-text">For QR payments, submit the result on the QR page for Treasurer confirmation. For cash, pay the Treasurer at the barangay office; they will record the amount received. Free certificates require no payment.</p>
          </div></div>
          <!-- FEE INFO -->
          <div class="alert alert-info border-0 rounded-3 mb-4" id="fee_info" role="status" aria-live="polite" aria-atomic="true" hidden>
            <div class="d-flex align-items-center gap-3">
              <i class="bi bi-info-circle-fill" style="font-size:1.25rem"></i>
              <div>
                <div class="fw-700" id="fee_label">Processing Fee</div>
                <div class="small" id="fee_detail">Treasurer confirmation is required before QR payments are cleared for certificate processing.</div>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-submit btn-lg w-100 py-2"><i class="bi bi-send me-2"></i>Submit Certificate Request</button>
        </form>
      </div>
    </div>
  </main>

  <script type="application/json" id="certificate-options"><?= json_encode(
    array_map(
      static fn(array $certificate): array => [
        'fee' => (float) $certificate['fee'],
        'label' => $certificate['label'],
        'days' => (int) $certificate['days'],
      ],
      $cert_types
    ),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
  ) ?></script>
  <?php
  $include_alerts = true;
  $page_scripts = ['assets/js/pages/request.js'];
  require __DIR__ . '/views/partials/scripts.php';
  ?>
</body>

</html>
