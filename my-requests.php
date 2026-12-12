<?php
require_once __DIR__ . '/app/bootstrap.php';
$resident = require_resident_auth();
$page = max(1, (int)($_GET['page'] ?? 1));
$status_filter = sanitize($_GET['status'] ?? '');

$where = "WHERE cr.resident_id = ?";
$params = [$resident['id']];
if ($status_filter) {
  $where .= " AND cr.status = ?";
  $params[] = $status_filter;
}

$sql = "SELECT cr.* FROM certificate_requests cr $where ORDER BY cr.request_date DESC";
$paged = Database::paginate($sql, $params, $page);
$requests = $paged['data'];

$tracking_new = sanitize($_GET['tracking'] ?? '');
$new_request_event = null;
if ($tracking_new && isset($_GET['success'])) {
  $new_request_event = Database::fetchOne(
    "SELECT request_id, resident_id, tracking_number, certificate_type, status, request_date FROM certificate_requests WHERE tracking_number = ? AND resident_id = ? LIMIT 1",
    [$tracking_new, $resident['id']]
  );
}
$status_colors = ['pending' => '#854d0e,#fef9c3', 'processing' => '#1e40af,#dbeafe', 'approved' => '#166534,#dcfce7', 'rejected' => '#991b1b,#fee2e2', 'released' => '#475569,#f1f5f9'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Requests – Barangay Tigbao</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;
      background: #f8faff;
      color: #0f172a;
    }

    .sidebar {
      width: 240px;
      background: #fff;
      border-right: 1px solid #e2e8f0;
      min-height: 100vh;
      position: fixed;
      top: 0;
      left: 0;
      z-index: 100;
    }

    .main-content {
      margin-left: 240px;
    }

    .topbar {
      background: #fff;
      border-bottom: 1px solid #e2e8f0;
      padding: .85rem 1.5rem;
      position: sticky;
      top: 0;
      z-index: 99;
    }

    .page {
      padding: 1.5rem;
    }

    .req-card {
      background: #fff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      padding: 1.25rem;
      margin-bottom: .75rem;
      transition: all .2s;
    }

    .req-card:hover {
      border-color: #1f8a37;
      transform: translateY(-1px);
      box-shadow: 0 4px 16px rgba(67, 189, 75, .1);
    }

    .badge-s {
      border-radius: 100px;
      padding: 4px 12px;
      font-size: .75rem;
      font-weight: 700;
    }

    @media(max-width:768px) {
      .sidebar {
        transform: translateX(-100%)
      }

      .main-content {
        margin-left: 0
      }
    }
  </style>
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/layouts/resident.css') ?>">
</head>

<body>
  <?php require __DIR__ . '/views/partials/resident-sidebar.php'; ?>

  <div class="main-content">
    <div class="topbar d-flex align-items-center justify-content-between">
      <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open resident navigation"><i class="bi bi-list"></i></button>
      <h6 class="fw-700 mb-0"><i class="bi bi-list-check me-2" style="color:var(--primary-dark)"></i>My Certificate Requests</h6>
      <button class="theme-btn ms-auto me-2" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
      <a href="request.php" class="btn btn-primary btn-sm" style="border-radius:9px"><i class="bi bi-plus me-1"></i>New Request</a>
    </div>
    <div class="page">
      <?php if ($tracking_new): ?>
        <div class="alert alert-success border-0 rounded-3 mb-3" data-swal-flash data-swal-type="success" data-swal-title="Request submitted" data-swal-message="Your tracking number is <?= h($tracking_new) ?>. Save it to monitor your request status.">
          <div class="d-flex align-items-start gap-3">
            <i class="bi bi-check-circle-fill mt-1" style="font-size:1.2rem"></i>
            <div>
              <div class="fw-700">Request Submitted Successfully!</div>
              <div class="small">Your tracking number: <code class="fw-700"><?= h($tracking_new) ?></code></div>
              <div class="small">Save this tracking number to monitor your request status.</div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- FILTERS -->
      <div class="d-flex gap-2 flex-wrap mb-4">
        <a href="my-requests.php" class="btn btn-sm <?= !$status_filter ? 'btn-primary' : 'btn-outline-secondary' ?>" style="border-radius:100px">All</a>
        <?php foreach (['pending', 'processing', 'approved', 'released', 'rejected'] as $s): ?>
          <a href="?status=<?= $s ?>" class="btn btn-sm <?= $status_filter === $s ? 'btn-primary' : 'btn-outline-secondary' ?>" style="border-radius:100px"><?= h(status_label($s)) ?></a>
        <?php endforeach; ?>
      </div>

      <?php if (empty($requests)): ?>
        <div class="text-center py-5" style="background:#fff;border:1px solid #e2e8f0;border-radius:16px">
          <i class="bi bi-inbox d-block mb-2" style="font-size:2.5rem;opacity:.3;color:#64748b"></i>
          <h6 class="fw-700 mb-1">No requests yet</h6>
          <p class="text-muted small">Start by requesting a barangay certificate.</p>
          <a href="request.php" class="btn btn-primary btn-sm" style="border-radius:10px">Request Certificate</a>
        </div>
      <?php endif; ?>

      <?php foreach ($requests as $r):
        [$tc, $bg] = explode(',', $status_colors[$r['status']] ?? '#475569,#f1f5f9');
      ?>
        <div class="req-card">
          <div class="d-flex align-items-start justify-content-between gap-3">
            <div class="flex-grow-1">
              <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <span class="fw-700" style="font-size:.95rem"><?= cert_type_label($r['certificate_type']) ?></span>
                <span class="badge-s" style="color:<?= $tc ?>;background:<?= $bg ?>"><?= h(status_label($r['status'])) ?></span>
                <div class="small mt-2">Method: <?= h(strtoupper($r['payment_method'])) ?> · Verification: <?= h($r['verification_status']) ?> · Payment: <?= h(status_label($r['payment_status'])) ?> · <?= $r['fee_due']===null?'Historical review required':'PHP '.h($r['fee_due']) ?></div>
              </div>
              <div class="d-flex align-items-center gap-3 flex-wrap" style="font-size:.82rem;color:#64748b">
                <span><i class="bi bi-tag me-1"></i><code style="font-size:.78rem"><?= h($r['tracking_number']) ?></code></span>
                <span><i class="bi bi-calendar2 me-1"></i><?= format_date($r['request_date']) ?></span>
                <?php if ($r['release_date']): ?><span class="text-success"><i class="bi bi-check-circle me-1"></i>Pickup: <?= format_date($r['release_date']) ?></span><?php endif; ?>
              </div>
              <?php if ($r['purpose']): ?><div style="font-size:.82rem;color:#64748b;margin-top:.4rem"><i class="bi bi-info-circle me-1"></i><?= h(substr($r['purpose'], 0, 80)) ?>…</div><?php endif; ?>
              <?php if ($r['remarks']): ?><div class="mt-2 p-2 rounded-3" style="background:#fff7ed;font-size:.82rem;color:#92400e"><i class="bi bi-chat-text me-1"></i><strong>Admin note:</strong> <?= h($r['remarks']) ?></div><?php endif; ?>
              <?php if ($r['payment_status']==='pending' && $r['payment_method']==='simulated_qr'): ?><p class="small text-warning mt-2">Open payment details to view the QR and record your payment result. Treasurer confirmation is required before processing.</p><?php elseif ($r['payment_status']==='pending' && $r['payment_method']==='cash'): ?><p class="small text-warning mt-2">Pay the Treasurer before collecting your certificate. Release is blocked until payment is confirmed.</p><?php endif; ?>
              <?php if (in_array($r['payment_method'],['cash','gcash','card','bank_transfer','simulated_qr'],true) && $r['payment_status']!=='exempt'): ?><a class="btn btn-sm btn-primary mt-2" href="payment.php?id=<?= (int)$r['request_id'] ?>">Payment details / history</a><?php endif; ?>
              <?php if ($r['status'] === 'released'): ?>
                <div class="mt-2 p-2 rounded-3" style="background:#dcfce7;font-size:.82rem;color:#166534">
                  <i class="bi bi-check-circle me-1"></i><?= $r['released_at'] ? 'Release recorded on '.h($r['released_at']).'.' : 'Historical status retained. Contact the barangay office to confirm release details.' ?>
                </div>
              <?php endif; ?>
            </div>
            <a href="track.php?tracking=<?= h($r['tracking_number']) ?>" class="btn btn-sm btn-outline-primary flex-shrink-0" style="border-radius:9px"><i class="bi bi-search me-1"></i>Track</a>
          </div>
        </div>
      <?php endforeach; ?>

      <!-- PAGINATION -->
      <?php if ($paged['last_page'] > 1): ?>
        <div class="d-flex gap-1 justify-content-center mt-3">
          <?php for ($p = 1; $p <= $paged['last_page']; $p++): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>" class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-outline-secondary' ?>" style="border-radius:7px;min-width:34px"><?= $p ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($new_request_event): ?>
    <!-- Activity 3: Event data passed from PHP to JavaScript after a successful request. -->
    <script type="application/json" id="certificate-request-event-data"><?= json_encode([
      'requestId' => (int) $new_request_event['request_id'],
      'residentId' => (int) $new_request_event['resident_id'],
      'trackingNumber' => $new_request_event['tracking_number'],
      'certificateType' => $new_request_event['certificate_type'],
      'status' => $new_request_event['status'],
      'requestDate' => $new_request_event['request_date'],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>
  <?php endif; ?>
  <?php
  $include_alerts = true;
  $page_scripts = ['assets/js/pages/my-requests.js'];
  require __DIR__ . '/views/partials/scripts.php';
  ?>
</body>

</html>
