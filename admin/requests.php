<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();

// Captain review; payment and processing remain separated by role.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_ajax_request()) {
    if (!verify_csrf()) json_error('Invalid CSRF token', 403);
    try {
        review_certificate((int)($_POST['request_id'] ?? 0), $admin, sanitize($_POST['status'] ?? ''), sanitize($_POST['remarks'] ?? ''));
        json_success('Review saved.');
    } catch (Throwable $e) {
        json_error($e instanceof InvalidArgumentException ? $e->getMessage() : 'Unable to save review.');
    }
}
// Filters
$status_filter = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$selected_request_id = max(0, (int)($_GET['id'] ?? 0));

$where = "WHERE 1=1";
$params = [];
if ($status_filter) { $where .= " AND cr.status = ?"; $params[] = $status_filter; }
if ($search) { $where .= " AND (r.full_name LIKE ? OR cr.tracking_number LIKE ? OR cr.certificate_type LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]); }

$sql = "SELECT cr.*, r.full_name, r.email, r.phone, r.purok FROM certificate_requests cr JOIN residents r ON cr.resident_id = r.id $where ORDER BY cr.request_date DESC";
$paged = Database::paginate($sql, $params, $page);
$requests = $paged['data'];
$selected_request = $selected_request_id
    ? Database::fetchOne("SELECT cr.*, r.full_name, r.email, r.phone, r.purok FROM certificate_requests cr JOIN residents r ON cr.resident_id = r.id WHERE cr.request_id = ?", [$selected_request_id])
    : null;
$status_colors = ['pending'=>'bp','processing'=>'bpr','approved'=>'ba','rejected'=>'br','released'=>'bl'];
$certificate_labels = array_map(static fn(array $certificate): string => $certificate['label'], certificate_catalog());
$status_labels = array_combine(
    ['pending', 'processing', 'approved', 'rejected', 'released'],
    array_map('status_label', ['pending', 'processing', 'approved', 'rejected', 'released'])
);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Certificate Requests – Admin</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--primary:#43bd4b;--bg:#f6faf4;--surface:#fff;--border:#dce8d7;--text:#111111;--muted:#66715f;--sidebar-w:260px;}
body{font-family:'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;background:var(--bg);color:var(--text);}
.admin-sidebar{width:var(--sidebar-w);background:#0f172a;color:#94a3b8;min-height:100vh;position:fixed;top:0;left:0;z-index:200;display:flex;flex-direction:column;}
.sidebar-brand{padding:1.25rem;border-bottom:1px solid #1e293b;display:flex;align-items:center;gap:10px;}
.brand-icon{width:36px;height:36px;background:var(--primary);border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;font-size:1rem;}
.brand-name{font-weight:800;font-size:1rem;color:white;}
.nav-sec{padding:.75rem 1rem .25rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#475569;}
.admin-nav{flex:1;padding:.5rem;}
.nav-link-item{display:flex;align-items:center;gap:10px;padding:.6rem .75rem;border-radius:10px;color:#94a3b8;text-decoration:none;font-weight:500;font-size:.875rem;transition:all .2s;margin-bottom:2px;}
.nav-link-item:hover,.nav-link-item.active{background:#1e293b;color:white;}
.nav-link-item i{font-size:1rem;width:20px;text-align:center;}
.main{margin-left:var(--sidebar-w);min-height:100vh;}
.topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:.8rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
.page{padding:1.75rem;}
.filter-bar{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.25rem;}
.form-control,.form-select{border-radius:9px;border:1.5px solid var(--border);padding:.5rem .9rem;font-size:.875rem;}
.form-control:focus,.form-select:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(67,189,75,.14);}
.badge-status{border-radius:100px;padding:3px 10px;font-size:.73rem;font-weight:700;}
.bp{background:#fef9c3;color:#854d0e;}.bpr{background:#dbeafe;color:#1e40af;}.ba{background:#dcfce7;color:#166534;}.br{background:#fee2e2;color:#991b1b;}.bl{background:#f1f5f9;color:#475569;}
.tbl-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.avatar{width:34px;height:34px;border-radius:9px;background:#eaf8e9;color:#1f8a37;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.82rem;flex-shrink:0;}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open admin navigation"><i class="bi bi-list"></i></button>
    <h6 class="fw-700 mb-0"><i class="bi bi-file-earmark-check me-2" style="color:var(--primary)"></i>Certificate Requests</h6>
    <button class="theme-btn ms-auto me-2" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
    <span style="font-size:.82rem;color:var(--muted)"><?= number_format($paged['total']) ?> total records</span>
  </div>
  <div class="page">
    <!-- FILTERS -->
    <div class="filter-bar">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
          <div class="input-group">
            <span class="input-group-text" style="border-radius:9px 0 0 9px;border:1.5px solid var(--border);background:white"><i class="bi bi-search" style="color:var(--muted)"></i></span>
            <input type="text" name="q" class="form-control" placeholder="Search by name, tracking number..." value="<?= h($search) ?>" style="border-left:none;border-radius:0 9px 9px 0">
          </div>
        </div>
        <div class="col-md-3">
          <select name="status" class="form-select">
            <option value="">All Statuses</option>
            <?php foreach (['pending','processing','approved','rejected','released'] as $s): ?>
              <option value="<?= $s ?>" <?= $status_filter===$s?'selected':'' ?>><?= h(status_label($s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-primary w-100" style="border-radius:9px">Filter</button>
        </div>
        <div class="col-md-2">
          <a href="requests.php" class="btn btn-outline-secondary w-100" style="border-radius:9px">Reset</a>
        </div>
      </form>
    </div>

    <!-- TABLE -->
    <div class="tbl-card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.855rem">
          <thead style="background:var(--bg)">
            <tr>
              <th class="ps-3 py-3 fw-600" style="color:var(--muted);border:none">Resident</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Certificate</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Tracking No.</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Date Filed</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Status</th>
              <th class="py-3 pe-3 fw-600" style="color:var(--muted);border:none">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($requests as $r): ?>
            <tr>
              <td class="ps-3">
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar"><?= strtoupper(substr($r['full_name'],0,1)) ?></div>
                  <div>
                    <div class="fw-600" style="font-size:.84rem"><?= h($r['full_name']) ?></div>
                    <div style="font-size:.74rem;color:var(--muted)"><?= h($r['purok']) ?> · <?= h($r['phone']) ?></div>
                  </div>
                </div>
              </td>
              <td style="font-size:.82rem"><?= cert_type_label($r['certificate_type']) ?></td>
              <td><code style="font-size:.78rem;background:#f1f5f9;padding:3px 8px;border-radius:6px"><?= h($r['tracking_number']) ?></code></td>
              <td style="color:var(--muted);font-size:.8rem"><?= format_date($r['request_date']) ?></td>
              <td><span class="badge-status <?= $status_colors[$r['status']] ?? 'bl' ?>"><?= h(status_label($r['status'])) ?></span></td>
              <td class="pe-3">
                <button
                  type="button"
                  class="btn btn-sm btn-primary"
                  style="border-radius:8px;font-size:.78rem"
                  data-request-open
                  data-request-id="<?= (int)$r['request_id'] ?>"
                  data-request='<?= h(json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>'
                >
                  <i class="bi bi-pencil-square me-1"></i>View request
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($requests)): ?>
            <tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-inbox d-block mb-2" style="font-size:1.5rem;opacity:.4"></i>No requests found.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- PAGINATION -->
      <?php if ($paged['last_page'] > 1): ?>
      <div class="px-3 py-3 border-top d-flex align-items-center justify-content-between">
        <small class="text-muted">Page <?= $page ?> of <?= $paged['last_page'] ?> · <?= $paged['total'] ?> records</small>
        <div class="d-flex gap-1">
          <?php for ($p = 1; $p <= $paged['last_page']; $p++): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$p])) ?>" class="btn btn-sm <?= $p===$page?'btn-primary':'btn-outline-secondary' ?>" style="border-radius:7px;min-width:34px"><?= $p ?></a>
          <?php endfor; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- MANAGE MODAL -->
<div class="modal fade" id="manageModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content" style="border-radius:16px;border:none">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-700">Certificate Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body pt-2" id="modal_body"></div>
    </div>
  </div>
</div>

<script type="application/json" id="admin-request-config"><?= json_encode([
  'canReview' => staff_role($admin)==='secretary',
  'csrfParam' => CSRF_TOKEN_NAME,
  'csrfToken' => csrf_token(),
  'selectedRequestId' => $selected_request_id,
  'selectedRequest' => $selected_request,
  'certificateLabels' => $certificate_labels,
  'statusLabels' => $status_labels,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>
<?php
$include_bootstrap = true;
$include_alerts = true;
$page_scripts = ['assets/js/pages/admin-requests.js'];
require __DIR__ . '/../views/partials/scripts.php';
?>
</body>
</html>
