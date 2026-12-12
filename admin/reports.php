<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();

// AJAX status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    if (!verify_csrf()) json_error('Invalid CSRF', 403);
    $action = sanitize($_POST['action'] ?? '');
    $id = (int)($_POST['report_id'] ?? 0);
    if ($action !== 'update_status') json_error('Invalid action', 400);
    $status = sanitize($_POST['status'] ?? '');
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $validStatuses = ['pending','acknowledged','in_progress','resolved','closed'];
    $validPriorities = ['low','medium','high','critical'];
    $nextStatus = ['pending'=>'acknowledged','acknowledged'=>'in_progress','in_progress'=>'resolved','resolved'=>'closed'];
    if (!in_array($status, $validStatuses, true)) json_error('Invalid status');
    if (!in_array($priority, $validPriorities, true)) json_error('Invalid priority');
    if (mb_strlen($remarks) > 5000) json_error('Remarks must be 5,000 characters or fewer.');

    $uploaded = null;
    if (isset($_FILES['resolution_image']) && (int)($_FILES['resolution_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = upload_file($_FILES['resolution_image'], 'issues', ['image/jpeg','image/png','image/webp']);
        if (!$up['success']) json_error($up['message'], 422);
        $uploaded = $up['filename'];
    }

    try {
        Database::transaction(function () use ($admin, $id, $status, $priority, $remarks, $uploaded, $nextStatus): void {
            $report = Database::fetchOne('SELECT * FROM issue_reports WHERE report_id=? FOR UPDATE', [$id]);
            if (!$report) throw new InvalidArgumentException('Report not found.');
            $current = $report['status'];
            if ($status !== $current && ($nextStatus[$current] ?? null) !== $status) {
                throw new InvalidArgumentException($current === 'closed' ? 'Closed reports cannot be changed.' : 'Move the report to the next status in order.');
            }
            if ($current === 'closed') throw new InvalidArgumentException('Closed reports cannot be changed.');
            if ($status === 'resolved' && $remarks === '') throw new InvalidArgumentException('Add a resolution note before resolving this report.');
            $resImg = $uploaded ?? $report['resolution_image'];
            $assignedTo = $report['assigned_to'] ?: (int)$admin['admin_id'];
            Database::query('UPDATE issue_reports SET status=?, remarks=?, priority=?, resolution_image=?, assigned_to=? WHERE report_id=?',
                [$status, $remarks, $priority, $resImg, $assignedTo, $id]);
            if ($status !== $current) {
                $statusMap = ['acknowledged'=>'has been acknowledged','in_progress'=>'is being worked on','resolved'=>'has been resolved','closed'=>'is now closed'];
                create_notification((int)$report['resident_id'], 'report_update', 'Issue Report Update',
                    "Your report ({$report['tracking_number']}) {$statusMap[$status]}." . ($remarks !== '' ? " Note: $remarks" : ''), $id, 'report');
            }
            audit_event($admin, 'report_updated', 'report', $id,
                ['status'=>$current,'priority'=>$report['priority'],'remarks'=>$report['remarks'],'resolution_image'=>$report['resolution_image'],'assigned_to'=>$report['assigned_to']],
                ['status'=>$status,'priority'=>$priority,'remarks'=>$remarks,'resolution_image'=>$resImg,'assigned_to'=>$assignedTo], $remarks);
            log_activity('admin', (int)$admin['admin_id'], 'report_update', "Report #$id: $current -> $status");
        });
    } catch (InvalidArgumentException $e) {
        if ($uploaded !== null) delete_uploaded_file('issues', $uploaded);
        json_error($e->getMessage(), 422);
    } catch (Throwable $e) {
        if ($uploaded !== null) delete_uploaded_file('issues', $uploaded);
        throw $e;
    }
    json_success('Report updated.');
}
$status_filter = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['q'] ?? '');
$page = max(1,(int)($_GET['page'] ?? 1));
$selected_report_id = max(0, (int)($_GET['id'] ?? 0));

$where = "WHERE 1=1";
$params = [];
if ($status_filter) { $where .= " AND ir.status = ?"; $params[] = $status_filter; }
if ($search) { $where .= " AND (r.full_name LIKE ? OR ir.tracking_number LIKE ? OR ir.location LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }

$sql = "SELECT ir.*, r.full_name, r.purok, r.phone FROM issue_reports ir JOIN residents r ON ir.resident_id = r.id $where ORDER BY FIELD(ir.status,'pending','acknowledged','in_progress','resolved','closed'), ir.submitted_at DESC";
$paged = Database::paginate($sql, $params, $page);
$reports = $paged['data'];
$selected_report = $selected_report_id
    ? Database::fetchOne("SELECT ir.*, r.full_name, r.purok, r.phone FROM issue_reports ir JOIN residents r ON ir.resident_id = r.id WHERE ir.report_id = ?", [$selected_report_id])
    : null;

$cat_labels = ['road_damage'=>'Road Damage','garbage'=>'Garbage','flooding'=>'Flooding','street_light'=>'Street Light','noise_complaint'=>'Noise Complaint','public_safety'=>'Public Safety','other'=>'Other'];
$priority_colors = ['low'=>'#059669,#dcfce7','medium'=>'#d97706,#fef9c3','high'=>'#ea580c,#fff7ed','critical'=>'#dc2626,#fee2e2'];
$status_colors2 = ['pending'=>'#854d0e,#fef9c3','acknowledged'=>'#1e40af,#dbeafe','in_progress'=>'#7c3aed,#f3e8ff','resolved'=>'#166534,#dcfce7','closed'=>'#475569,#f1f5f9'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Issue Reports â€“ Admin</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--primary:#43bd4b;--bg:#f6faf4;--surface:#fff;--border:#dce8d7;--text:#111111;--muted:#66715f;--sidebar-w:260px;}
body{font-family:'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;background:var(--bg);color:var(--text);}
.admin-sidebar{width:var(--sidebar-w);background:#0f172a;min-height:100vh;position:fixed;top:0;left:0;z-index:200;display:flex;flex-direction:column;}
.sidebar-brand{padding:1.25rem;border-bottom:1px solid #1e293b;display:flex;align-items:center;gap:10px;}
.brand-icon{width:36px;height:36px;background:var(--primary);border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;}
.brand-name{font-weight:800;font-size:1rem;color:white;}
.admin-nav{flex:1;padding:.5rem;}
.nav-sec{padding:.75rem 1rem .25rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#475569;}
.nav-link-item{display:flex;align-items:center;gap:10px;padding:.6rem .75rem;border-radius:10px;color:#94a3b8;text-decoration:none;font-weight:500;font-size:.875rem;transition:all .2s;margin-bottom:2px;}
.nav-link-item:hover,.nav-link-item.active{background:#1e293b;color:white;}
.nav-link-item i{width:20px;text-align:center;}
.main{margin-left:var(--sidebar-w);min-height:100vh;}
.topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:.8rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
.page{padding:1.75rem;}
.filter-bar{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.25rem;}
.form-control,.form-select{border-radius:9px;border:1.5px solid var(--border);font-size:.875rem;}
.form-control:focus,.form-select:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(67,189,75,.14);}
.tbl-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.badge-s{border-radius:100px;padding:3px 10px;font-size:.73rem;font-weight:700;}
.avatar{width:34px;height:34px;border-radius:9px;background:#fee2e2;color:#dc2626;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.82rem;flex-shrink:0;}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open admin navigation"><i class="bi bi-list"></i></button>
    <h6 class="fw-700 mb-0"><i class="bi bi-flag me-2" style="color:#dc2626"></i>Issue Reports</h6>
    <button class="theme-btn ms-auto me-2" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
    <span style="font-size:.82rem;color:var(--muted)"><?= $paged['total'] ?> total reports</span>
  </div>
  <div class="page">
    <div class="filter-bar">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
          <div class="input-group">
            <span class="input-group-text" style="border-radius:9px 0 0 9px;border:1.5px solid var(--border);background:white"><i class="bi bi-search" style="color:var(--muted)"></i></span>
            <input type="text" name="q" class="form-control" placeholder="Search by resident, tracking, location..." value="<?= h($search) ?>" style="border-left:none;border-radius:0 9px 9px 0">
          </div>
        </div>
        <div class="col-md-3">
          <select name="status" class="form-select">
            <option value="">All Statuses</option>
            <?php foreach (['pending','acknowledged','in_progress','resolved','closed'] as $s): ?>
              <option value="<?= $s ?>" <?= $status_filter===$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary w-100" style="border-radius:9px">Filter</button></div>
        <div class="col-md-2"><a href="reports.php" class="btn btn-outline-secondary w-100" style="border-radius:9px">Reset</a></div>
      </form>
    </div>

    <div class="tbl-card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.855rem">
          <thead style="background:var(--bg)">
            <tr>
              <th class="ps-3 py-3 fw-600" style="color:var(--muted);border:none">Resident</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Category</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Location</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Priority</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Status</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Date</th>
              <th class="py-3 pe-3" style="border:none"></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($reports as $r):
            [$ptc,$pbg] = explode(',', $priority_colors[$r['priority']] ?? '#64748b,#f1f5f9');
            [$stc,$sbg] = explode(',', $status_colors2[$r['status']] ?? '#64748b,#f1f5f9');
          ?>
            <tr>
              <td class="ps-3">
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar"><?= strtoupper(substr($r['full_name'],0,1)) ?></div>
                  <div>
                    <div class="fw-600" style="font-size:.83rem"><?= h($r['full_name']) ?></div>
                    <div style="font-size:.73rem;color:var(--muted)"><?= h($r['purok']) ?></div>
                  </div>
                </div>
              </td>
              <td style="font-size:.82rem"><?= h($cat_labels[$r['category']] ?? $r['category']) ?></td>
              <td style="font-size:.8rem;max-width:150px" class="text-truncate"><?= h($r['location']) ?></td>
              <td><span class="badge-s" style="color:<?= $ptc ?>;background:<?= $pbg ?>"><?= ucfirst($r['priority']) ?></span></td>
              <td><span class="badge-s" style="color:<?= $stc ?>;background:<?= $sbg ?>"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span></td>
              <td style="color:var(--muted);font-size:.78rem"><?= format_date($r['submitted_at']) ?></td>
              <td class="pe-3">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-danger"
                  style="border-radius:8px;font-size:.78rem"
                  data-report-id="<?= (int)$r['report_id'] ?>"
                  data-report='<?= h(json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>'
                  onclick="openReport(JSON.parse(this.dataset.report))"
                >
                  <i class="bi bi-pencil-square me-1"></i>Manage
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($reports)): ?><tr><td colspan="7" class="text-center py-5 text-muted">No reports found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($paged['last_page'] > 1): ?>
      <div class="px-3 py-3 border-top d-flex align-items-center justify-content-between">
        <small class="text-muted">Page <?= $page ?> of <?= $paged['last_page'] ?></small>
        <div class="d-flex gap-1">
          <?php for ($p=1;$p<=$paged['last_page'];$p++): ?>
            <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>" class="btn btn-sm <?= $p===$page?'btn-primary':'btn-outline-secondary' ?>" style="border-radius:7px;min-width:34px"><?= $p ?></a>
          <?php endfor; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- MODAL -->
<div class="modal fade" id="reportModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content" style="border-radius:16px;border:none">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-700">Manage Issue Report</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body pt-0" id="report_modal_body"></div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const rModal = new bootstrap.Modal(document.getElementById('reportModal'));
const CSRF = '<?= csrf_token() ?>';
const selectedReportId = <?= $selected_report_id ?>;
const selectedReport = <?= json_encode($selected_report, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const catLabels = {road_damage:'Road Damage',garbage:'Garbage',flooding:'Flooding',street_light:'Street Light',noise_complaint:'Noise Complaint',public_safety:'Public Safety',other:'Other'};

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[char]));
}

function openReport(r) {
    const statuses = ['pending','acknowledged','in_progress','resolved','closed'];
    const priorities = ['low','medium','high','critical'];
    document.getElementById('report_modal_body').innerHTML = `
    <div class="row g-3 mb-3">
      <div class="col-md-6"><div style="background:#f8faff;border-radius:12px;padding:1rem">
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#64748b;margin-bottom:.5rem">Resident</div>
        <div class="fw-700">${escapeHtml(r.full_name)}</div>
        <div style="font-size:.82rem;color:#64748b">${escapeHtml(r.purok)} &middot; ${escapeHtml(r.phone)}</div>
      </div></div>
      <div class="col-md-6"><div style="background:#f8faff;border-radius:12px;padding:1rem">
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:#64748b;margin-bottom:.5rem">Report Info</div>
        <div class="fw-700">${escapeHtml(catLabels[r.category] || r.category)}</div>
        <div style="font-size:.82rem;color:#64748b">Tracking: <code>${escapeHtml(r.tracking_number)}</code></div>
      </div></div>
    </div>
    <div style="background:#f8faff;border-radius:12px;padding:1rem;margin-bottom:1rem;font-size:.875rem">
      <div class="fw-600 mb-1">Description</div><p style="color:#475569;margin:0">${escapeHtml(r.description)}</p>
      <div class="fw-600 mt-2 mb-1">Location</div><p style="color:#475569;margin:0">${escapeHtml(r.location)}</p>
    </div>
    ${r.image ? `<div class="mb-3"><img src="../uploads/issues/${encodeURIComponent(r.image)}" class="img-fluid rounded-3" style="max-height:200px;object-fit:cover" alt=""></div>` : ''}
    <div class="row g-2 mb-3">
      <div class="col-md-6"><label class="form-label fw-600 small">Update Status</label>
        <select class="form-select" id="rpt_status" style="border-radius:9px;border:1.5px solid #e2e8f0">
          ${statuses.map(s=>`<option value="${s}" ${s===r.status?'selected':''}>${s.replace(/_/g,' ').replace(/\b\w/g,l=>l.toUpperCase())}</option>`).join('')}
        </select></div>
      <div class="col-md-6"><label class="form-label fw-600 small">Priority</label>
        <select class="form-select" id="rpt_priority" style="border-radius:9px;border:1.5px solid #e2e8f0">
          ${priorities.map(p=>`<option value="${p}" ${p===r.priority?'selected':''}>${p.charAt(0).toUpperCase()+p.slice(1)}</option>`).join('')}
        </select></div>
    </div>
    <div class="mb-3"><label class="form-label fw-600 small">Remarks / Update for Resident</label>
      <textarea class="form-control" id="rpt_remarks" rows="3" style="border-radius:9px;border:1.5px solid #e2e8f0">${escapeHtml(r.remarks||'')}</textarea></div>
    <div class="mb-3"><label class="form-label fw-600 small">Resolution Image (Optional)</label>
      <input type="file" class="form-control" id="rpt_img" accept="image/*" style="border-radius:9px;border:1.5px solid #e2e8f0"></div>
    <button class="btn btn-danger w-100" style="border-radius:10px" onclick="saveReport(${r.report_id})"><i class="bi bi-check-circle me-2"></i>Save Changes</button>
    <div id="rpt_msg" class="mt-2"></div>
    `;
    rModal.show();
}

function saveReport(id) {
    const fd = new FormData();
    fd.append('action','update_status');
    fd.append('report_id',id);
    fd.append('status',document.getElementById('rpt_status').value);
    fd.append('priority',document.getElementById('rpt_priority').value);
    fd.append('remarks',document.getElementById('rpt_remarks').value);
    const img = document.getElementById('rpt_img');
    if (img.files[0]) fd.append('resolution_image',img.files[0]);
    fd.append('<?= CSRF_TOKEN_NAME ?>','<?= csrf_token() ?>');
    fetch('reports.php',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body:fd})
    .then(r=>r.json()).then(d=>{
        const msg = document.getElementById('rpt_msg');
        msg.innerHTML = '';
        if (d.success) {
            rModal.hide();
            BcAlert.success(d.message, 'Report updated').then(() => location.reload());
            return;
        }
        BcAlert.error(d.message, 'Unable to update report');
    }).catch(() => {
        BcAlert.error('Unable to update this report. Please refresh and try again.', 'Unable to update report');
    });
}

if (selectedReportId > 0) {
    document.addEventListener('DOMContentLoaded', () => {
        const trigger = document.querySelector(`[data-report-id="${selectedReportId}"]`);
        if (trigger) {
            trigger.click();
            return;
        }
        if (selectedReport) {
            openReport(selectedReport);
        }
    });
}
</script>
<?= sweetalert_assets() ?>
</body>
</html>
