<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();

// Toggle active status via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_ajax_request()) {
    if (!verify_csrf()) json_error('Invalid CSRF', 403);
    $rid = (int)($_POST['resident_id'] ?? 0);
    $act = sanitize($_POST['action'] ?? '');
    if ($rid < 1 || !Database::fetchOne('SELECT id FROM residents WHERE id = ?', [$rid])) {
        json_error('Resident not found.', 404);
    }
    if ($act === 'toggle_status') {
        if (!resident_application_allows_login($rid)) json_error('Review and approve the registration before enabling this account.', 403);
        try {
            $reason = required_text($_POST, 'reason');
            Database::transaction(function () use($rid,$admin,$reason): void {
                $old = Database::fetchOne('SELECT is_active FROM residents WHERE id=? FOR UPDATE',[$rid]);
                Database::query('UPDATE residents SET is_active=NOT is_active WHERE id=?',[$rid]);
                audit_event($admin,'resident_account_status','resident',$rid,['active'=>(int)$old['is_active']],['active'=>$old['is_active']?0:1],$reason);
            });
        } catch (InvalidArgumentException $e) { json_error($e->getMessage()); }
        $r = Database::fetchOne("SELECT is_active FROM residents WHERE id = ?", [$rid]);
        json_success($r['is_active'] ? 'Account enabled.' : 'Account disabled.', ['is_active' => (int)$r['is_active']]);
    }
    if ($act === 'toggle_verified') {
        json_error('Use the official masterlist to review verification with a documented reason.', 403);
    }
    json_error('Unsupported action.');
}

$search = sanitize($_GET['q'] ?? '');
$purok_filter = sanitize($_GET['purok'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$where = "WHERE 1=1";
$params = [];
if ($search) { $where .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($purok_filter) { $where .= " AND purok = ?"; $params[] = $purok_filter; }

$directory = resident_directory_sql();
$sql = "SELECT r.*, (SELECT COUNT(*) FROM certificate_requests WHERE resident_id = r.account_id) as request_count, (SELECT COUNT(*) FROM issue_reports WHERE resident_id = r.account_id) as report_count FROM ($directory) r $where ORDER BY r.created_at DESC,r.resident_code";
$paged = Database::paginate($sql, $params, $page);
$residents = $paged['data'];
$puroks = Database::fetchAll("SELECT DISTINCT purok FROM ($directory) r ORDER BY purok");
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= h(csrf_token()) ?>">
<meta name="csrf-param" content="<?= h(CSRF_TOKEN_NAME) ?>">
<title>Residents – Admin</title>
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
.avatar{width:36px;height:36px;border-radius:10px;background:#eaf8e9;color:#1f8a37;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0;object-fit:cover;}
.toggle-btn{width:44px;height:24px;border-radius:100px;border:none;cursor:pointer;position:relative;transition:background .2s;}
.toggle-btn.on{background:#059669;}
.toggle-btn.off{background:#94a3b8;}
.toggle-btn::after{content:'';position:absolute;width:18px;height:18px;border-radius:50%;background:white;top:3px;transition:left .2s;}
.toggle-btn.on::after{left:23px;}
.toggle-btn.off::after{left:3px;}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open admin navigation"><i class="bi bi-list"></i></button>
    <h6 class="fw-700 mb-0"><i class="bi bi-people me-2" style="color:var(--primary)"></i>Resident Management</h6>
    <button class="theme-btn ms-auto me-2" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
    <span style="font-size:.82rem;color:var(--muted)"><?= number_format($paged['total']) ?> residents</span>
  </div>
  <div class="page">
    <p class="text-muted">Imported residents and online registrations appear here. Linked accounts are counted once.</p>
    <a href="resident-import.php" class="btn btn-outline-primary mb-3">Import residents</a>
    <a href="masterlist.php" class="btn btn-outline-primary mb-3">Manage masterlist</a>
    <?php if (staff_role($admin) === 'captain'): ?>
      <a href="resident-applications.php" class="btn btn-primary mb-3"><i class="bi bi-person-check me-2"></i>Review Registrations <span class="badge bg-light text-dark ms-2"><?= Database::count("SELECT COUNT(*) FROM resident_applications WHERE status = 'pending'") ?></span></a>
    <?php endif; ?>
    <div class="filter-bar">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-6">
          <div class="input-group">
            <span class="input-group-text" style="border-radius:9px 0 0 9px;border:1.5px solid var(--border);background:white"><i class="bi bi-search" style="color:var(--muted)"></i></span>
            <input type="text" name="q" class="form-control" placeholder="Search by name, email, phone..." value="<?= h($search) ?>" style="border-left:none;border-radius:0 9px 9px 0">
          </div>
        </div>
        <div class="col-md-3">
          <select name="purok" class="form-select">
            <option value="">All Puroks</option>
            <?php foreach ($puroks as $p): ?>
              <option value="<?= h($p['purok']) ?>" <?= $purok_filter===$p['purok']?'selected':'' ?>><?= h($p['purok']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary w-100" style="border-radius:9px">Search</button></div>
        <div class="col-md-1"><a href="residents.php" class="btn btn-outline-secondary w-100" style="border-radius:9px"><i class="bi bi-x"></i></a></div>
      </form>
    </div>

    <div class="tbl-card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.855rem">
          <thead style="background:var(--bg)">
            <tr>
              <th class="ps-3 py-3 fw-600" style="color:var(--muted);border:none">Resident</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Contact</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Purok</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Requests</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Verified</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Online account</th>
              <th class="py-3 pe-3 fw-600" style="color:var(--muted);border:none">Joined</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($residents as $r): ?>
            <?php $resident_photo = resident_photo_url($r); ?>
            <tr id="row_<?= h($r['resident_code']) ?>">
              <td class="ps-3">
                <div class="d-flex align-items-center gap-2">
                  <?php if ($resident_photo): ?>
                    <img src="<?= h($resident_photo) ?>" alt="<?= h($r['full_name']) ?> profile photo" class="avatar">
                  <?php else: ?>
                    <div class="avatar"><?= strtoupper(substr($r['full_name'],0,1)) ?></div>
                  <?php endif; ?>
                  <div>
                    <div class="fw-600" style="font-size:.84rem"><?= h($r['full_name']) ?></div>
                    <div class="small text-muted"><?= h($r['resident_code']) ?> · <?= h(ucfirst($r['residency_status'])) ?></div>
                    <div style="font-size:.73rem;color:var(--muted)"><?= h($r['address']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div style="font-size:.82rem"><?= h($r['email']) ?></div>
                <div style="font-size:.76rem;color:var(--muted)"><?= h($r['phone']) ?></div>
              </td>
              <td style="font-size:.82rem"><?= h($r['purok']) ?></td>
              <td>
                <span class="badge bg-primary rounded-pill"><?= $r['request_count'] ?> certs</span>
                <span class="badge bg-danger rounded-pill ms-1"><?= $r['report_count'] ?> reports</span>
              </td>
              <td>
                <a href="<?= $r['master_id'] ? 'masterlist.php?q='.urlencode($r['resident_code']) : 'resident-applications.php' ?>" class="btn btn-sm btn-outline-secondary"><?= $r['verification_status']==='verified'?'Verified':'Review' ?></a>
              </td>
              <td>
                <?php if ($r['account_id']): ?>
                <button class="toggle-btn <?= $r['account_active']?'on':'off' ?>" type="button" data-resident-toggle data-id="<?= (int)$r['account_id'] ?>" data-action="toggle_status" aria-pressed="<?= $r['account_active'] ? 'true' : 'false' ?>" title="Enable or disable account" aria-label="Toggle resident account status"></button>
                <?php else: ?><span class="text-muted">No online account</span><?php endif; ?>
              </td>
              <td class="pe-3 text-muted" style="font-size:.78rem">
                <?= format_date($r['created_at']) ?>
                <?php if ($r['account_id'] && $r['account_active'] && staff_role($admin) === 'captain'): ?>
                  <a class="d-block mt-2" href="reset-password.php?id=<?= (int) $r['account_id'] ?>">Reset password</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($residents)): ?>
            <tr><td colspan="7" class="text-center py-5 text-muted">No residents found.</td></tr>
          <?php endif; ?>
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

<?php
$include_alerts = true;
$page_scripts = ['assets/js/pages/admin-residents.js'];
require __DIR__ . '/../views/partials/scripts.php';
?>
</body>
</html>
