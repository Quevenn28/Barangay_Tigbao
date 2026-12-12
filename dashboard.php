<?php
require_once __DIR__ . '/app/bootstrap.php';
$resident = require_resident_auth();

$pending = Database::count("SELECT COUNT(*) FROM certificate_requests WHERE resident_id = ? AND status = 'pending'", [$resident['id']]);
$approved = Database::count("SELECT COUNT(*) FROM certificate_requests WHERE resident_id = ? AND status = 'approved'", [$resident['id']]);
$total_certs = Database::count("SELECT COUNT(*) FROM certificate_requests WHERE resident_id = ?", [$resident['id']]);
$total_reports = Database::count("SELECT COUNT(*) FROM issue_reports WHERE resident_id = ?", [$resident['id']]);
$unread = get_unread_count($resident['id']);

$recent_certs = Database::fetchAll("SELECT * FROM certificate_requests WHERE resident_id = ? ORDER BY request_date DESC LIMIT 5", [$resident['id']]);
$recent_reports = Database::fetchAll("SELECT * FROM issue_reports WHERE resident_id = ? ORDER BY submitted_at DESC LIMIT 3", [$resident['id']]);
$notifications = Database::fetchAll("SELECT * FROM notifications WHERE resident_id = ? ORDER BY created_at DESC LIMIT 8", [$resident['id']]);
$announcements = Database::fetchAll("SELECT * FROM announcements WHERE is_published = 1 ORDER BY is_pinned DESC, created_at DESC LIMIT 3");

// Mark notifications read
if (!empty($_GET['mark_read'])) {
    Database::query("UPDATE notifications SET status = 'read' WHERE resident_id = ?", [$resident['id']]);
    header('Location: dashboard.php'); exit;
}
$barangay = get_setting('barangay_name');
$welcome = !empty($_GET['welcome']);
$photo_url = resident_photo_url($resident);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Dashboard – Barangay Tigbao</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root { --primary:#43bd4b; --primary-light:#eaf8e9; --bg:#f6faf4; --surface:#fff; --border:#dce8d7; --text:#111111; --muted:#66715f; --radius:16px; }
[data-bs-theme="dark"] { --bg:#0d130d; --surface:#151b15; --border:#2e3a2c; --text:#f5f8f3; --muted:#a4b09c; --primary-light:rgba(67,189,75,0.16); }
body { font-family:'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif; background:var(--bg); color:var(--text); }
.sidebar { width:260px; background:var(--surface); border-right:1px solid var(--border); min-height:100vh; position:fixed; top:0; left:0; z-index:100; display:flex; flex-direction:column; transition:transform 0.3s; }
.sidebar-brand { padding:1.5rem 1.25rem; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; }
.brand-icon { width:36px;height:36px;background:var(--primary);border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;font-size:1rem; }
.brand-name { font-weight:800; font-size:1.05rem; color:var(--text); }
.nav-section { padding:1rem 1rem 0.25rem; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--muted); }
.sidebar-nav { flex:1; padding:0.5rem; }
.nav-item a { display:flex; align-items:center; gap:10px; padding:0.65rem 0.75rem; border-radius:10px; color:var(--muted); text-decoration:none; font-weight:500; font-size:0.9rem; transition:all 0.2s; }
.nav-item a:hover, .nav-item a.active { background:var(--primary-light); color:var(--primary); }
.nav-item a i { font-size:1.05rem; width:20px; text-align:center; }
.sidebar-footer { padding:1rem; border-top:1px solid var(--border); }
.main-content { margin-left:260px; min-height:100vh; }
.topbar { background:var(--surface); border-bottom:1px solid var(--border); padding:0.85rem 1.5rem; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:99; }
.page-content { padding:1.75rem; }
.stat-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:1.5rem; transition:all 0.2s; }
.stat-card:hover { border-color:var(--primary); transform:translateY(-2px); box-shadow:0 8px 24px rgba(67,189,75,0.1); }
.stat-icon { width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.25rem; }
.stat-val { font-size:2rem; font-weight:800; margin:0.5rem 0 0; }
.stat-lbl { font-size:0.8rem; color:var(--muted); font-weight:500; }
.section-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); overflow:hidden; }
.section-head { padding:1rem 1.25rem; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; }
.section-head h6 { font-weight:700; margin:0; font-size:0.95rem; }
.request-row { padding:0.9rem 1.25rem; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:1rem; transition:background 0.15s; }
.request-row:last-child { border-bottom:none; }
.request-row:hover { background:var(--bg); }
.req-icon { width:38px;height:38px;border-radius:10px;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;flex-shrink:0; }
.badge-pending { background:#fef9c3;color:#854d0e; }
.badge-processing { background:#dbeafe;color:#1e40af; }
.badge-approved { background:#dcfce7;color:#166534; }
.badge-rejected { background:#fee2e2;color:#991b1b; }
.badge-released { background:#f1f5f9;color:#475569; }
.badge-status { border-radius:100px; padding:3px 10px; font-size:0.75rem; font-weight:700; }
.notif-item { padding:0.8rem 1.25rem; border-bottom:1px solid var(--border); display:flex; gap:10px; }
.notif-dot { width:8px;height:8px;border-radius:50%;background:var(--primary);flex-shrink:0;margin-top:5px; }
.notif-dot.read { background:var(--border); }
.announce-item { padding:1rem 1.25rem; border-bottom:1px solid var(--border); }
.announce-item:last-child { border-bottom:none; }
.quick-action { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:1.25rem; text-align:center; text-decoration:none; color:var(--text); transition:all 0.2s; display:flex; flex-direction:column; align-items:center; gap:0.5rem; }
.quick-action:hover { border-color:var(--primary); color:var(--primary); transform:translateY(-2px); }
.quick-action .qa-icon { width:48px;height:48px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.3rem; }
.quick-action .qa-label { font-weight:600; font-size:0.83rem; }
.welcome-banner { background:linear-gradient(135deg,#111111,#1f8a37,#43bd4b); border-radius:var(--radius); padding:1.5rem 2rem; color:white; margin-bottom:1.5rem; position:relative; overflow:hidden; }
.welcome-banner::before { content:'';position:absolute;right:-20px;top:-20px;width:140px;height:140px;background:rgba(255,255,255,0.08);border-radius:50%; }
.topbar-avatar { width:28px;height:28px;background:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-size:0.75rem;font-weight:700;object-fit:cover; }
@media(max-width:768px) { .sidebar{transform:translateX(-100%);} .sidebar.open{transform:translateX(0);} .main-content{margin-left:0;} }
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/resident.css') ?>">
</head>
<body>
<?php require __DIR__ . '/views/partials/resident-sidebar.php'; ?>

<!-- MAIN -->
<div class="main-content">
  <div class="topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-sm d-md-none" id="toggleSidebar" style="border:1px solid var(--border)"><i class="bi bi-list"></i></button>
      <div>
        <div class="fw-700" style="font-size:1rem">My Dashboard</div>
        <div style="font-size:0.78rem;color:var(--muted)"><?= date('l, F j, Y') ?></div>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <button class="theme-btn" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
      <a href="notifications.php" class="btn btn-sm position-relative" style="border:1px solid var(--border)">
        <i class="bi bi-bell"></i>
        <?php if ($unread > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem"><?= $unread ?></span><?php endif; ?>
      </a>
      <div class="dropdown">
        <button class="btn btn-sm d-flex align-items-center gap-2" style="border:1px solid var(--border)" data-bs-toggle="dropdown">
          <?php if ($photo_url): ?>
            <img src="<?= h($photo_url) ?>" alt="<?= h($resident['full_name']) ?> profile photo" class="topbar-avatar">
          <?php else: ?>
            <div class="topbar-avatar"><?= strtoupper(substr($resident['full_name'], 0, 1)) ?></div>
          <?php endif; ?>
          <span class="d-none d-md-inline" style="font-size:0.85rem"><?= h(explode(' ', $resident['full_name'])[0]) ?></span>
          <i class="bi bi-chevron-down" style="font-size:0.7rem"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
        </ul>
      </div>
    </div>
  </div>

  <div class="page-content">
    <?php if ($welcome): ?>
    <div class="welcome-banner">
      <div class="position-relative">
        <h5 class="fw-800 mb-1">Welcome to Barangay Tigbao, <?= h(explode(' ', $resident['full_name'])[0]) ?>! 🎉</h5>
        <p class="mb-2 opacity-90" style="font-size:0.9rem">You can now request certificates and report community issues online.</p>
        <a href="request.php" class="btn btn-sm btn-light fw-600" style="border-radius:8px">Request your first certificate <i class="bi bi-arrow-right ms-1"></i></a>
      </div>
    </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background:var(--primary-light);color:var(--primary-dark)"><i class="bi bi-file-earmark-text"></i></div>
          <div class="stat-val"><?= $total_certs ?></div>
          <div class="stat-lbl">Total Requests</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef9c3;color:#854d0e"><i class="bi bi-clock-history"></i></div>
          <div class="stat-val"><?= $pending ?></div>
          <div class="stat-lbl">Pending</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background:#dcfce7;color:#166534"><i class="bi bi-check-circle"></i></div>
          <div class="stat-val"><?= $approved ?></div>
          <div class="stat-lbl">Approved</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="stat-icon" style="background:#fce7f3;color:#9d174d"><i class="bi bi-flag"></i></div>
          <div class="stat-val"><?= $total_reports ?></div>
          <div class="stat-lbl">Reports Filed</div>
        </div>
      </div>
    </div>

    <!-- QUICK ACTIONS -->
    <div class="mb-4">
      <h6 class="fw-700 mb-3">Quick Actions</h6>
      <div class="row g-3">
        <?php
        $actions = [
          ['href'=>'request.php?type=barangay_clearance','icon'=>'bi-file-earmark-check','bg'=>'var(--primary-light)','color'=>'var(--primary-dark)','label'=>'Barangay Clearance'],
          ['href'=>'request.php?type=certificate_of_residency','icon'=>'bi-house-check','bg'=>'#dcfce7','color'=>'#059669','label'=>'Residency Cert.'],
          ['href'=>'request.php?type=indigency_certificate','icon'=>'bi-heart','bg'=>'#fce7f3','color'=>'#db2777','label'=>'Indigency Cert.'],
          ['href'=>'request.php?type=business_clearance','icon'=>'bi-briefcase','bg'=>'#fff7ed','color'=>'#ea580c','label'=>'Business Clearance'],
          ['href'=>'report.php','icon'=>'bi-exclamation-triangle','bg'=>'#fee2e2','color'=>'#dc2626','label'=>'Report Issue'],
        ];
        foreach ($actions as $a): ?>
          <div class="col-6 col-md-4 col-lg-2">
            <a href="<?= $a['href'] ?>" class="quick-action">
              <div class="qa-icon" style="background:<?= $a['bg'] ?>;color:<?= $a['color'] ?>"><i class="bi <?= $a['icon'] ?>"></i></div>
              <div class="qa-label"><?= $a['label'] ?></div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- RECENT REQUESTS + NOTIFICATIONS -->
    <div class="row g-3 mb-4">
      <div class="col-lg-8">
        <div class="section-card">
          <div class="section-head">
            <h6><i class="bi bi-list-check me-2" style="color:var(--primary)"></i>Recent Certificate Requests</h6>
            <a href="my-requests.php" class="btn btn-sm btn-outline-primary" style="border-radius:8px;font-size:0.8rem">View All</a>
          </div>
          <?php if (empty($recent_certs)): ?>
            <div class="text-center py-5 text-muted">
              <i class="bi bi-inbox" style="font-size:2rem;opacity:0.4;display:block;margin-bottom:0.5rem"></i>
              No requests yet. <a href="request.php" style="color:var(--primary)">Make your first request →</a>
            </div>
          <?php else: ?>
            <?php foreach ($recent_certs as $r): ?>
              <div class="request-row">
                <div class="req-icon"><i class="bi bi-file-earmark-text"></i></div>
                <div class="flex-grow-1 min-w-0">
                  <div class="fw-600 text-truncate" style="font-size:0.9rem"><?= cert_type_label($r['certificate_type']) ?></div>
                  <div style="font-size:0.78rem;color:var(--muted)"><?= h($r['tracking_number']) ?> · <?= format_date($r['request_date']) ?></div>
                </div>
                <span class="badge-status badge-<?= $r['status'] ?>"><?= h(status_label($r['status'])) ?></span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="section-card h-100">
          <div class="section-head">
            <h6><i class="bi bi-bell me-2" style="color:var(--primary)"></i>Notifications <?php if ($unread > 0): ?><span class="badge bg-danger ms-1"><?= $unread ?></span><?php endif; ?></h6>
            <?php if ($unread > 0): ?><a href="?mark_read=1" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;font-size:0.75rem">Mark all read</a><?php endif; ?>
          </div>
          <?php if (empty($notifications)): ?>
            <div class="text-center py-4 text-muted small"><i class="bi bi-bell-slash d-block mb-2" style="font-size:1.5rem;opacity:0.4"></i>No notifications</div>
          <?php else: ?>
            <?php foreach ($notifications as $n): ?>
              <div class="notif-item">
                <div class="notif-dot <?= $n['status'] === 'read' ? 'read' : '' ?>"></div>
                <div>
                  <div style="font-size:0.83rem;font-weight:<?= $n['status'] === 'unread' ? '600' : '400' ?>"><?= h($n['title']) ?></div>
                  <div style="font-size:0.76rem;color:var(--muted)"><?= h(substr($n['message'], 0, 60)) ?>…</div>
                  <div style="font-size:0.72rem;color:var(--muted);margin-top:2px"><?= format_datetime($n['created_at']) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ANNOUNCEMENTS -->
    <div class="section-card mb-4">
      <div class="section-head">
        <h6><i class="bi bi-megaphone me-2" style="color:var(--primary)"></i>Latest Announcements</h6>
        <a href="announcements.php" class="btn btn-sm btn-outline-primary" style="border-radius:8px;font-size:0.8rem">View All</a>
      </div>
      <?php foreach ($announcements as $ann): ?>
        <div class="announce-item">
          <div class="d-flex align-items-start gap-2">
            <?php if ($ann['is_pinned']): ?><i class="bi bi-pin-angle-fill text-danger mt-1" style="font-size:0.85rem"></i><?php endif; ?>
            <div>
              <div class="fw-600" style="font-size:0.9rem"><?= h($ann['title']) ?></div>
              <div style="font-size:0.8rem;color:var(--muted)"><?= h(substr($ann['content'], 0, 100)) ?>…</div>
              <div style="font-size:0.75rem;color:var(--muted);margin-top:3px"><i class="bi bi-calendar2 me-1"></i><?= format_date($ann['created_at']) ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (empty($announcements)): ?>
        <div class="text-center py-4 text-muted small">No announcements.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
$include_bootstrap = true;
require __DIR__ . '/views/partials/scripts.php';
?>
</body>
</html>
