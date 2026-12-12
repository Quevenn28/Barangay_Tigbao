<?php
require_once __DIR__ . '/app/bootstrap.php';
$trackingResident = require_resident_auth();
$result = null;
$error = '';
$tracking = sanitize($_GET['tracking'] ?? $_POST['tracking'] ?? '');

if ($tracking) {
  // Check certificates
  $cert = Database::fetchOne("SELECT cr.*, r.full_name FROM certificate_requests cr JOIN residents r ON cr.resident_id = r.id WHERE cr.tracking_number = ? AND cr.resident_id=?", [$tracking, $trackingResident['id']]);
  // Check reports
  $report = Database::fetchOne("SELECT ir.*, r.full_name FROM issue_reports ir JOIN residents r ON ir.resident_id = r.id WHERE ir.tracking_number = ? AND ir.resident_id=?", [$tracking, $trackingResident['id']]);
  if ($cert) $result = ['type' => 'certificate', 'data' => $cert];
  elseif ($report) $result = ['type' => 'report', 'data' => $report];
  else $error = 'No request found with that tracking number.';
}
$barangay = get_setting('barangay_name');
$steps_cert = ['pending', 'processing', 'approved', 'released'];
$steps_rpt = ['pending', 'acknowledged', 'in_progress', 'resolved'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Track Request – Barangay Tigbao</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;
      background: #f8faff;
    }

    .step-line {
      display: flex;
      align-items: center;
      margin: 1.5rem 0;
    }

    .step {
      display: flex;
      flex-direction: column;
      align-items: center;
      flex: 1;
      position: relative;
    }

    .step-dot {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      border: 2px solid #e2e8f0;
      background: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .85rem;
      font-weight: 700;
      z-index: 1;
    }

    .step.done .step-dot {
      background: #1f8a37;
      border-color: #1f8a37;
      color: white;
    }

    .step.active .step-dot {
      background: #1f8a37;
      border-color: #1f8a37;
      color: white;
      box-shadow: 0 0 0 4px rgba(67, 189, 75, .2);
    }

    .step-label {
      font-size: .73rem;
      margin-top: .4rem;
      color: #64748b;
      font-weight: 500;
      text-align: center;
    }

    .step.active .step-label {
      color: #1f8a37;
      font-weight: 700;
    }

    .step-bar {
      flex: 1;
      height: 2px;
      background: #e2e8f0;
    }

    .step-bar.done {
      background: #1f8a37;
    }
  </style>
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
</head>

<body>
  <nav class="navbar navbar-expand-lg" style="background:white;border-bottom:1px solid #e2e8f0;padding:.75rem 0">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2 fw-800" href="<?= BASE_URL ?>">
        <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao logo" class="brand-logo brand-logo-sm">
        Barangay Tigbao
      </a>
      <div class="d-flex align-items-center gap-2">
        <button class="theme-btn" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
        <a href="index.php" class="btn btn-sm btn-outline-primary" style="border-radius:9px"><i class="bi bi-arrow-left me-1"></i>Home</a>
      </div>
    </div>
  </nav>

  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="text-center mb-5">
          <h3 class="fw-800">Track Your Request</h3>
          <p class="text-muted">Enter your tracking number to check the status of your certificate request or issue report.</p>
        </div>

        <form method="GET" class="mb-4">
          <div class="input-group" style="border-radius:14px;overflow:hidden;box-shadow:0 4px 24px rgba(67,189,75,.12)">
            <input type="text" name="tracking" class="form-control py-3 px-4" placeholder="e.g. CERT-2024-001234 or RPT-2024-001234" value="<?= h($tracking) ?>" style="border:none;font-size:1rem;border-right:none">
            <button class="btn btn-primary px-4" type="submit" style="border-radius:0 14px 14px 0;border:none;font-weight:700"><i class="bi bi-search me-2"></i>Track</button>
          </div>
        </form>

        <?php if ($error): ?>
          <div class="alert alert-danger border-0 rounded-4 text-center py-4">
            <i class="bi bi-search d-block mb-2" style="font-size:2rem;opacity:.5"></i>
            <strong><?= h($error) ?></strong><br>
            <small>Please check your tracking number and try again.</small>
          </div>
        <?php endif; ?>

        <?php if ($result): ?>
          <?php $d = $result['data']; ?>
          <div class="card border-0 shadow rounded-4">
            <div class="card-body p-4">
              <!-- HEADER -->
              <div class="d-flex align-items-start justify-content-between mb-3">
                <div>
                  <div class="fw-800 mb-1"><?= $result['type'] === 'certificate' ? cert_type_label($d['certificate_type']) : ucwords(str_replace('_', ' ', $d['category'])) . ' Report' ?></div>
                  <code style="font-size:.85rem;background:#f1f5f9;padding:4px 10px;border-radius:7px"><?= h($d['tracking_number']) ?></code>
                </div>
                <?= status_badge($d['status']) ?>
                <?php if ($result['type']==='certificate'): ?><p class="mt-2">Verification: <?= h($d['verification_status']) ?> · Payment: <?= h(status_label($d['payment_status'])) ?> · Fee: <?= $d['fee_due']===null?'Historical review required':'PHP '.h($d['fee_due']) ?></p><?php endif; ?>
              </div>

              <!-- INFO -->
              <div style="background:#f8faff;border-radius:12px;padding:1rem;margin-bottom:1.25rem">
                <div class="row g-2" style="font-size:.875rem">
                  <div class="col-6"><span class="text-muted">Applicant</span>
                    <div class="fw-600"><?= h($d['full_name']) ?></div>
                  </div>
                  <div class="col-6"><span class="text-muted">Date Filed</span>
                    <div class="fw-600"><?= format_date($d['request_date'] ?? $d['submitted_at']) ?></div>
                  </div>
                  <?php if ($result['type'] === 'certificate'): ?>
                    <div class="col-12"><span class="text-muted">Purpose</span>
                      <div class="fw-600"><?= h($d['purpose']) ?></div>
                    </div>
                    <?php if ($d['remarks']): ?><div class="col-12"><span class="text-muted">Remarks</span>
                        <div class="fw-600"><?= h($d['remarks']) ?></div>
                      </div><?php endif; ?>
                    <?php if ($d['release_date']): ?><div class="col-6"><span class="text-muted">Release Date</span>
                        <div class="fw-600 text-success"><?= format_date($d['release_date']) ?></div>
                      </div><?php endif; ?>
                  <?php else: ?>
                    <div class="col-12"><span class="text-muted">Location</span>
                      <div class="fw-600"><?= h($d['location']) ?></div>
                    </div>
                    <div class="col-12"><span class="text-muted">Description</span>
                      <div class="fw-600"><?= h(substr($d['description'], 0, 100)) ?>…</div>
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- PROGRESS STEPS -->
              <div class="mb-2">
                <div class="fw-700 small mb-3">Request Progress</div>
              </div>
              <?php
              $steps = $result['type'] === 'certificate' ? $steps_cert : $steps_rpt;
              $step_labels = ['pending' => 'Filed', 'processing' => 'Processing', 'approved' => 'Ready for Release', 'released' => 'Released', 'acknowledged' => 'Acknowledged', 'in_progress' => 'In Progress', 'resolved' => 'Resolved'];
              $cur_idx = array_search($d['status'], $steps);
              if ($cur_idx === false) $cur_idx = 0;
              ?>
              <div class="step-line">
                <?php foreach ($steps as $i => $step): ?>
                  <div class="step <?= $i < $cur_idx ? 'done' : ($i === $cur_idx ? 'active' : '') ?>">
                    <div class="step-dot"><?= $i < $cur_idx ? '<i class="bi bi-check"></i>' : ($i + 1) ?></div>
                    <div class="step-label"><?= $step_labels[$step] ?? ucfirst($step) ?></div>
                  </div>
                  <?php if ($i < count($steps) - 1): ?>
                    <div class="step-bar <?= $i < $cur_idx ? 'done' : '' ?>"></div>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>

              <?php if ($d['status'] === 'released' && $result['type'] === 'certificate'): ?>
                <div class="alert alert-success border-0 rounded-3 mt-3"><i class="bi bi-check-circle-fill me-2"></i><?= $d['released_at'] ? 'Release recorded on '.h($d['released_at']).'.' : 'Historical status retained. Contact the barangay office to confirm release details.' ?></div>
              <?php elseif ($d['status'] === 'approved' && $result['type'] === 'certificate'): ?>
                <div class="alert alert-success border-0 rounded-3 mt-3"><i class="bi bi-check-circle-fill me-2"></i><strong>Ready for release!</strong> The authorized recipient may claim the certificate at the barangay hall. Bring a valid ID.</div>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!$tracking): ?>
          <div class="row g-3 mt-2">
            <div class="col-md-6">
              <div style="background:white;border:1px solid #e2e8f0;border-radius:14px;padding:1.25rem;text-align:center">
                <i class="bi bi-file-earmark-text" style="font-size:1.5rem;color:var(--primary-dark);display:block;margin-bottom:.5rem"></i>
                <div class="fw-700 small">Certificate Tracking</div>
                <div class="text-muted" style="font-size:.8rem">Format: CERT-YYYY-XXXXXX</div>
              </div>
            </div>
            <div class="col-md-6">
              <div style="background:white;border:1px solid #e2e8f0;border-radius:14px;padding:1.25rem;text-align:center">
                <i class="bi bi-flag" style="font-size:1.5rem;color:#dc2626;display:block;margin-bottom:.5rem"></i>
                <div class="fw-700 small">Issue Report Tracking</div>
                <div class="text-muted" style="font-size:.8rem">Format: RPT-YYYY-XXXXXX</div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php require __DIR__ . '/views/partials/scripts.php'; ?>
</body>

</html>
