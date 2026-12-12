<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();

$page   = max(1,(int)($_GET['page'] ?? 1));
$type   = sanitize($_GET['type'] ?? '');
$search = sanitize($_GET['q'] ?? '');
$from = sanitize($_GET['from'] ?? '');
$to = sanitize($_GET['to'] ?? '');
$error = '';
foreach ([$from,$to] as $date) {
    if ($date==='') continue;
    $parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    if (!$parsed || $parsed->format('Y-m-d')!==$date || $date<'1000-01-01' || $date>'9998-12-31') $error='Enter valid From and Through dates.';
}
if (!$error && $from!=='' && $to!=='' && $from>$to) $error='From date must be on or before Through date.';

$where  = "WHERE 1=1";
$params = [];
if ($type)   { $where .= " AND l.user_type=?"; $params[] = $type; }
if ($search) { $where .= " AND (l.action LIKE ? OR l.description LIKE ?)"; $params=array_merge($params,["%$search%","%$search%"]); }
if ($error) $where.=' AND 1=0';
else {
    if ($from!=='') { $where.=' AND l.created_at>=?'; $params[]=$from; }
    if ($to!=='') { $where.=' AND l.created_at<DATE_ADD(?,INTERVAL 1 DAY)'; $params[]=$to; }
}

$sql  = "SELECT l.*, CASE l.user_type WHEN 'admin' THEN (SELECT fullname FROM admin_users WHERE admin_id=l.user_id) ELSE (SELECT full_name FROM residents WHERE id=l.user_id) END as name FROM activity_logs l $where ORDER BY l.created_at DESC";
$paged = Database::paginate($sql, $params, $page, 30);
$logs  = $paged['data'];
$auditWhere="e.actor_role IN ('treasurer','secretary')"; $auditParams=[];
if ($error || ($type!=='' && $type!=='admin')) $auditWhere.=' AND 1=0';
if (!$error) {
    if ($from!=='') { $auditWhere.=' AND e.created_at>=?'; $auditParams[]=$from; }
    if ($to!=='') { $auditWhere.=' AND e.created_at<DATE_ADD(?,INTERVAL 1 DAY)'; $auditParams[]=$to; }
}
if ($search!=='') { $auditWhere.=' AND (e.action LIKE ? OR e.reason LIKE ? OR u.fullname LIKE ? OR c.tracking_number LIKE ?)'; array_push($auditParams,...array_fill(0,4,'%'.$search.'%')); }
$auditPage=max(1,(int)($_GET['audit_page'] ?? 1));
$audit=Database::paginate("SELECT e.*,u.fullname,c.tracking_number FROM audit_events e LEFT JOIN admin_users u ON u.admin_id=e.actor_id LEFT JOIN certificate_requests c ON c.request_id=e.request_id WHERE $auditWhere ORDER BY e.created_at DESC,e.audit_id DESC",$auditParams,$auditPage,30);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Activity Logs – Admin</title>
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
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open admin navigation"><i class="bi bi-list"></i></button>
    <h6 class="fw-700 mb-0"><i class="bi bi-journal-text me-2" style="color:#7c3aed"></i>Activity Logs</h6>
    <button class="theme-btn ms-auto me-2" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
    <span style="font-size:.82rem;color:var(--muted)"><?=number_format($paged['total'])?> total events</span>
  </div>
  <div class="page">
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?><div class="filter-bar">
      <p class="small text-muted">Filter both activity sections. Dates use Asia/Manila and include the whole Through date. Leave dates blank to search all dates.</p>
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3"><label for="activity-from" class="form-label">From</label><input id="activity-from" type="date" name="from" class="form-control" value="<?= h($from) ?>"></div>
        <div class="col-md-3"><label for="activity-to" class="form-label">Through</label><input id="activity-to" type="date" name="to" class="form-control" value="<?= h($to) ?>"></div>
        <div class="col-md-6">
          <div class="input-group">
            <span class="input-group-text" style="border-radius:9px 0 0 9px;border:1.5px solid var(--border);background:white"><i class="bi bi-search" style="color:var(--muted)"></i></span>
            <input type="text" name="q" class="form-control" placeholder="Search actions, staff, reasons or reference..." aria-label="Search activity" value="<?=h($search)?>" style="border-left:none;border-radius:0 9px 9px 0">
          </div>
        </div>
        <div class="col-md-3">
          <select name="type" class="form-select" aria-label="User type">
            <option value="">All Users</option>
            <option value="admin" <?=$type==='admin'?'selected':''?>>Admin</option>
            <option value="resident" <?=$type==='resident'?'selected':''?>>Resident</option>
          </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary w-100" style="border-radius:9px">Filter</button></div>
        <div class="col-md-1"><a href="logs.php" aria-label="Reset filters" class="btn btn-outline-secondary w-100" style="border-radius:9px"><i class="bi bi-x"></i></a></div>
      </form>
    </div>

    <section class="tbl-card p-3 mb-3"><h2 class="h5">Treasurer and Secretary actions</h2><div class="table-responsive"><table class="table"><thead><tr><th>When</th><th>Staff / role</th><th>Action</th><th>Request</th><th>Reason</th></tr></thead><tbody>
    <?php foreach ($audit['data'] as $event): ?><tr><td><?= h($event['created_at']) ?></td><td><?= h(($event['fullname'] ?? '').' / '.$event['actor_role']) ?></td><td><?= h($event['action']) ?></td><td><?= h($event['tracking_number']) ?></td><td><?= h($event['reason']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
<?php if (!$audit['data']): ?><p class="text-muted">No staff actions match these filters.</p><?php endif; ?>
<p class="small text-muted"><?= (int)$audit['total'] ?> matching staff actions · Page <?= $auditPage ?> of <?= $audit['last_page'] ?></p>
<div class="d-flex gap-1 flex-wrap"><?php for ($p=1;$p<=$audit['last_page'];$p++): ?><a class="btn btn-sm <?= $p===$auditPage?'btn-primary':'btn-outline-secondary' ?>" href="?<?= h(http_build_query(array_merge($_GET,['audit_page'=>$p]))) ?>"><?= $p ?></a><?php endfor; ?></div>
</section>
    <div class="tbl-card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.845rem">
          <thead style="background:var(--bg)">
            <tr>
              <th class="ps-3 py-3 fw-600" style="color:var(--muted);border:none">User</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Type</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Action</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">Description</th>
              <th class="py-3 fw-600" style="color:var(--muted);border:none">IP Address</th>
              <th class="py-3 pe-3 fw-600" style="color:var(--muted);border:none">Timestamp</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($logs as $log): ?>
            <tr>
              <td class="ps-3 fw-600"><?=h($log['name'] ?? 'Unknown')?></td>
              <td>
                <span class="badge <?=$log['user_type']==='admin'?'bg-primary':'bg-secondary'?> rounded-pill" style="font-size:.72rem">
                  <?=ucfirst($log['user_type'])?>
                </span>
              </td>
              <td><code style="font-size:.78rem;background:#f1f5f9;padding:2px 7px;border-radius:5px"><?=h($log['action'])?></code></td>
              <td style="color:var(--muted);max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=h($log['description'])?></td>
              <td style="font-family:monospace;font-size:.78rem;color:var(--muted)"><?=h($log['ip_address'] ?? '-')?></td>
              <td class="pe-3" style="color:var(--muted);white-space:nowrap"><?=format_datetime($log['created_at'])?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($logs)): ?><tr><td colspan="6" class="text-center py-5 text-muted">No activity logs found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($paged['last_page'] > 1): ?>
      <div class="px-3 py-3 border-top d-flex align-items-center justify-content-between">
        <small class="text-muted">Page <?=$page?> of <?=$paged['last_page']?></small>
        <div class="d-flex gap-1">
          <?php for ($p=1;$p<=$paged['last_page'];$p++): ?>
            <a href="?<?=http_build_query(array_merge($_GET,['page'=>$p]))?>" class="btn btn-sm <?=$p===$page?'btn-primary':'btn-outline-secondary'?>" style="border-radius:7px;min-width:34px"><?=$p?></a>
          <?php endfor; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../views/partials/scripts.php'; ?>
</body>
</html>
