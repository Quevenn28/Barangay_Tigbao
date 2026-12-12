<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();

// Stats
$resident_summary = resident_directory_summary();
$total_residents = (int)$resident_summary['total'];
$total_requests  = Database::count("SELECT COUNT(*) FROM certificate_requests");
$pending_requests= Database::count("SELECT COUNT(*) FROM certificate_requests WHERE status='pending'");
$total_reports   = Database::count("SELECT COUNT(*) FROM issue_reports");
$pending_reports = Database::count("SELECT COUNT(*) FROM issue_reports WHERE status='pending'");
$resolved_reports= Database::count("SELECT COUNT(*) FROM issue_reports WHERE status='resolved'");
$total_announcements = Database::count("SELECT COUNT(*) FROM announcements WHERE is_published=1");

// Monthly cert requests (last 6 months)
$monthly = Database::fetchAll("
    SELECT DATE_FORMAT(MIN(request_date),'%b') as month,
           MONTH(request_date) as mon,
           COUNT(*) as total,
           SUM(status='approved') as approved,
           SUM(status='rejected') as rejected
    FROM certificate_requests
    WHERE request_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY YEAR(request_date), MONTH(request_date)
    ORDER BY YEAR(request_date), MONTH(request_date)
");

// Cert type breakdown
$cert_types = Database::fetchAll("SELECT certificate_type, COUNT(*) as cnt FROM certificate_requests GROUP BY certificate_type ORDER BY cnt DESC");

// Issue category breakdown
$issue_cats = Database::fetchAll("SELECT category, COUNT(*) as cnt FROM issue_reports GROUP BY category ORDER BY cnt DESC");

// Recent activity
$recent_requests = Database::fetchAll("
    SELECT cr.*, r.full_name, r.purok FROM certificate_requests cr
    JOIN residents r ON cr.resident_id = r.id
    ORDER BY cr.request_date DESC LIMIT 8
");
$recent_reports = Database::fetchAll("
    SELECT ir.*, r.full_name FROM issue_reports ir
    JOIN residents r ON ir.resident_id = r.id
    ORDER BY ir.submitted_at DESC LIMIT 5
");
$barangay = get_setting('barangay_name');

function cert_label_short(string $t): string {
    return ['barangay_clearance'=>'Clearance','certificate_of_residency'=>'Residency','indigency_certificate'=>'Indigency','business_clearance'=>'Business','good_moral_certificate'=>'Good Moral'][$t] ?? ucfirst($t);
}
function cat_label(string $c): string {
    return ['road_damage'=>'Road Damage','garbage'=>'Garbage','flooding'=>'Flooding','street_light'=>'Street Light','noise_complaint'=>'Noise','public_safety'=>'Public Safety','other'=>'Other'][$c] ?? ucfirst($c);
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard – Barangay Tigbao</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
:root{--primary:#43bd4b;--primary-dark:#1f8a37;--primary-light:#eaf8e9;--bg:#f6faf4;--surface:#fff;--border:#dce8d7;--text:#111111;--muted:#66715f;--radius:14px;--sidebar-w:260px;}
body{font-family:'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;background:var(--bg);color:var(--text);}
.admin-sidebar{width:var(--sidebar-w);background:#0f172a;color:#94a3b8;min-height:100vh;position:fixed;top:0;left:0;z-index:200;display:flex;flex-direction:column;transition:transform .3s;}
.sidebar-brand{padding:1.25rem;border-bottom:1px solid #1e293b;display:flex;align-items:center;gap:10px;}
.brand-icon{width:36px;height:36px;background:var(--primary);border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;font-size:1rem;}
.brand-name{font-weight:800;font-size:1rem;color:white;}
.nav-sec{padding:.75rem 1rem .25rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#475569;}
.admin-nav{flex:1;padding:.5rem;}
.nav-link-item{display:flex;align-items:center;gap:10px;padding:.6rem .75rem;border-radius:10px;color:#94a3b8;text-decoration:none;font-weight:500;font-size:.875rem;transition:all .2s;margin-bottom:2px;}
.nav-link-item:hover,.nav-link-item.active{background:#1e293b;color:white;}
.nav-link-item i{font-size:1rem;width:20px;text-align:center;}
.badge-count{margin-left:auto;background:#dc2626;color:white;border-radius:100px;padding:1px 7px;font-size:.7rem;font-weight:700;}
.sidebar-foot{padding:1rem;border-top:1px solid #1e293b;}
.main{margin-left:var(--sidebar-w);min-height:100vh;}
.topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:.8rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
.page{padding:1.75rem;}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:1.4rem;display:flex;align-items:center;gap:1rem;}
.stat-icon{width:52px;height:52px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0;}
.stat-num{font-size:1.8rem;font-weight:800;line-height:1;}
.stat-lbl{font-size:.8rem;color:var(--muted);margin-top:3px;}
.stat-chg{font-size:.75rem;font-weight:600;}
.section-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;}
.section-head{padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.section-head h6{font-weight:700;margin:0;font-size:.9rem;}
.data-row{padding:.8rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:.75rem;transition:background .15s;}
.data-row:last-child{border-bottom:none;}
.data-row:hover{background:var(--bg);}
.avatar{width:36px;height:36px;border-radius:10px;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0;}
.badge-status{border-radius:100px;padding:3px 10px;font-size:.73rem;font-weight:700;}
.bp{background:#fef9c3;color:#854d0e;}.bpr{background:#dbeafe;color:#1e40af;}.ba{background:#dcfce7;color:#166534;}.br{background:#fee2e2;color:#991b1b;}.bl{background:#f1f5f9;color:#475569;}
.bi-pill{background:#fce7f3;color:#9d174d;}.bac{background:#dcfce7;color:#166534;}.bip{background:#dbeafe;color:#1e40af;}.brs{background:#dcfce7;color:#166534;}
@media(max-width:768px){.admin-sidebar{transform:translateX(-100%)}.admin-sidebar.open{transform:translateX(0)}.main{margin-left:0}}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
</head>
<body>
<!-- SIDEBAR -->
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-sm d-md-none" id="toggleSidebar" style="border:1px solid var(--border)"><i class="bi bi-list"></i></button>
      <div>
        <div class="fw-700">Admin Dashboard</div>
        <div style="font-size:.78rem;color:var(--muted)"><?= date('l, F j, Y') ?></div>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <button class="theme-btn" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
      <a href="../index.php" target="_blank" class="btn btn-sm" style="border:1px solid var(--border);border-radius:8px;font-size:.82rem"><i class="bi bi-box-arrow-up-right me-1"></i>View Site</a>
      <div class="dropdown">
        <button class="btn btn-sm d-flex align-items-center gap-2" style="border:1px solid var(--border)" data-bs-toggle="dropdown">
          <div style="width:28px;height:28px;background:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-size:.75rem;font-weight:700"><?= strtoupper(substr($admin['fullname'],0,1)) ?></div>
          <span class="d-none d-md-inline" style="font-size:.85rem"><?= h(explode(' ',$admin['fullname'])[0]) ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><span class="dropdown-item-text small text-muted"><?= h($admin['role']) ?></span></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
        </ul>
      </div>
    </div>
  </div>

    <!-- STAT CARDS -->
    <div class="row g-3 mb-4">
      <?php
      $stats = [
        ['icon'=>'bi-people-fill','bg'=>'#eaf8e9','ic'=>'#1f8a37','val'=>$total_residents,'lbl'=>'Total Residents','href'=>'residents.php'],
        ['icon'=>'bi-file-earmark-text-fill','bg'=>'#dcfce7','ic'=>'#059669','val'=>$total_requests,'lbl'=>'Total Requests','href'=>'requests.php'],
        ['icon'=>'bi-clock-fill','bg'=>'#fef9c3','ic'=>'#854d0e','val'=>$pending_requests,'lbl'=>'Pending Requests','href'=>'requests.php?status=pending'],
        ['icon'=>'bi-flag-fill','bg'=>'#fee2e2','ic'=>'#dc2626','val'=>$pending_reports,'lbl'=>'Pending Reports','href'=>'reports.php?status=pending'],
        ['icon'=>'bi-check-circle-fill','bg'=>'#dcfce7','ic'=>'#166534','val'=>$resolved_reports,'lbl'=>'Resolved Issues','href'=>'reports.php?status=resolved'],
        ['icon'=>'bi-megaphone-fill','bg'=>'#f3e8ff','ic'=>'#7c3aed','val'=>$total_announcements,'lbl'=>'Announcements','href'=>'announcements.php'],
      ];
      foreach ($stats as $s): ?>
        <div class="col-6 col-md-4 col-xl-2">
          <a href="<?= $s['href'] ?>" class="stat-card d-flex text-decoration-none" style="flex-direction:column;align-items:flex-start;gap:.5rem">
            <div class="stat-icon" style="background:<?= $s['bg'] ?>;color:<?= $s['ic'] ?>"><i class="bi <?= $s['icon'] ?>"></i></div>
            <div>
              <div class="stat-num" style="color:var(--text)"><?= number_format($s['val']) ?></div>
              <div class="stat-lbl"><?= $s['lbl'] ?></div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>

    <p class="text-muted small">Resident totals include imported masterlist entries and online registrations, counting linked residents once. <?= (int)$resident_summary['verified'] ?> verified · <?= (int)$resident_summary['online_accounts'] ?> with online accounts. <a href="residents.php">View all residents</a></p>
    <!-- CHARTS -->
    <div class="row g-3 mb-4">
      <div class="col-lg-7">
        <div class="section-card">
          <div class="section-head">
            <h6><i class="bi bi-bar-chart-fill me-2" style="color:var(--primary)"></i>Monthly Certificate Requests (6 Months)</h6>
          </div>
          <div class="p-3"><canvas id="monthlyChart" height="220"></canvas></div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="row g-3">
          <div class="col-12">
            <div class="section-card">
              <div class="section-head"><h6><i class="bi bi-pie-chart-fill me-2" style="color:var(--primary)"></i>By Certificate Type</h6></div>
              <div class="p-3"><canvas id="certChart" height="160"></canvas></div>
            </div>
          </div>
          <div class="col-12">
            <div class="section-card">
              <div class="section-head"><h6><i class="bi bi-pie-chart me-2" style="color:#dc2626"></i>Issue Categories</h6></div>
              <div class="p-3"><canvas id="issueChart" height="160"></canvas></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- RECENT REQUESTS + REPORTS -->
    <div class="row g-3">
      <div class="col-lg-7">
        <div class="section-card">
          <div class="section-head">
            <h6><i class="bi bi-list-check me-2" style="color:var(--primary)"></i>Recent Certificate Requests</h6>
            <a href="requests.php" class="btn btn-sm btn-outline-primary" style="border-radius:8px;font-size:.8rem">Manage All</a>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:.85rem">
              <thead style="background:var(--bg)"><tr>
                <th class="px-3 py-2 fw-600" style="color:var(--muted);border:none">Resident</th>
                <th class="py-2 fw-600" style="color:var(--muted);border:none">Certificate</th>
                <th class="py-2 fw-600" style="color:var(--muted);border:none">Date</th>
                <th class="py-2 fw-600" style="color:var(--muted);border:none">Status</th>
                <th class="py-2 pe-3" style="border:none"></th>
              </tr></thead>
              <tbody>
              <?php foreach ($recent_requests as $r): ?>
                <tr>
                  <td class="px-3">
                    <div class="d-flex align-items-center gap-2">
                      <div class="avatar"><?= strtoupper(substr($r['full_name'],0,1)) ?></div>
                      <div><div class="fw-600" style="font-size:.83rem"><?= h($r['full_name']) ?></div><div style="font-size:.73rem;color:var(--muted)"><?= h($r['purok']) ?></div></div>
                    </div>
                  </td>
                  <td style="font-size:.8rem"><?= cert_label_short($r['certificate_type']) ?></td>
                  <td style="color:var(--muted);font-size:.78rem"><?= date('M d', strtotime($r['request_date'])) ?></td>
                  <td>
                    <?php $sc = ['pending'=>'bp','processing'=>'bpr','approved'=>'ba','rejected'=>'br','released'=>'bl']; ?>
                    <span class="badge-status <?= $sc[$r['status']] ?? 'bl' ?>"><?= h(status_label($r['status'])) ?></span>
                  </td>
                  <td class="pe-3">
                    <a href="requests.php?id=<?= $r['request_id'] ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:7px;font-size:.75rem;padding:3px 10px">Manage</a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($recent_requests)): ?><tr><td colspan="5" class="text-center py-4 text-muted">No requests yet.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="section-card">
          <div class="section-head">
            <h6><i class="bi bi-flag me-2" style="color:#dc2626"></i>Recent Issue Reports</h6>
            <a href="reports.php" class="btn btn-sm btn-outline-danger" style="border-radius:8px;font-size:.8rem">Manage All</a>
          </div>
          <?php foreach ($recent_reports as $r): ?>
            <div class="data-row">
              <div class="avatar" style="background:#fee2e2;color:#dc2626"><?= strtoupper(substr($r['full_name'],0,1)) ?></div>
              <div class="flex-grow-1 min-w-0">
                <div class="fw-600 text-truncate" style="font-size:.83rem"><?= cat_label($r['category']) ?></div>
                <div class="text-truncate" style="font-size:.76rem;color:var(--muted)"><?= h(substr($r['description'],0,50)) ?>…</div>
              </div>
              <?php $sc2=['pending'=>'bi-pill','acknowledged'=>'bac','in_progress'=>'bip','resolved'=>'brs','closed'=>'bl']; ?>
              <span class="badge-status <?= $sc2[$r['status']] ?? 'bl' ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span>
              <a href="reports.php?id=<?= $r['report_id'] ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:7px;font-size:.75rem;padding:3px 10px">Manage</a>
            </div>
          <?php endforeach; ?>
          <?php if (empty($recent_reports)): ?><div class="text-center py-4 text-muted small">No reports yet.</div><?php endif; ?>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="section-card mt-3">
          <div class="section-head"><h6><i class="bi bi-lightning-fill me-2" style="color:#d97706"></i>Quick Actions</h6></div>
          <div class="p-3 d-flex flex-column gap-2">
            <a href="announcements.php?action=new" class="btn btn-outline-primary w-100" style="border-radius:10px;font-size:.85rem;text-align:left"><i class="bi bi-plus-circle me-2"></i>Post Announcement</a>
            <a href="requests.php?status=pending" class="btn btn-outline-warning w-100" style="border-radius:10px;font-size:.85rem;text-align:left"><i class="bi bi-hourglass-split me-2"></i>Review Pending Requests (<?= $pending_requests ?>)</a>
            <a href="reports.php?status=pending" class="btn btn-outline-danger w-100" style="border-radius:10px;font-size:.85rem;text-align:left"><i class="bi bi-flag me-2"></i>Review Issue Reports (<?= $pending_reports ?>)</a>
            <a href="analytics.php" class="btn btn-outline-secondary w-100" style="border-radius:10px;font-size:.85rem;text-align:left"><i class="bi bi-download me-2"></i>Export Reports</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('toggleSidebar')?.addEventListener('click',()=>document.getElementById('sidebar').classList.toggle('open'));

// Monthly Chart
const monthly = <?= json_encode(array_values($monthly)) ?>;
new Chart(document.getElementById('monthlyChart'), {
  type: 'bar',
  data: {
    labels: monthly.map(m => m.month),
    datasets: [
      { label: 'Approved', data: monthly.map(m => parseInt(m.approved)), backgroundColor: '#059669', borderRadius: 6 },
      { label: 'Total', data: monthly.map(m => parseInt(m.total)), backgroundColor: '#43bd4b', borderRadius: 6 },
      { label: 'Rejected', data: monthly.map(m => parseInt(m.rejected)), backgroundColor: '#dc2626', borderRadius: 6 },
    ]
  },
  options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#f1f5f9' } } } }
});

// Cert type donut
const certData = <?= json_encode(array_values($cert_types)) ?>;
const certLabels = { barangay_clearance:'Clearance', certificate_of_residency:'Residency', indigency_certificate:'Indigency', business_clearance:'Business', good_moral_certificate:'Good Moral' };
new Chart(document.getElementById('certChart'), {
  type: 'doughnut',
  data: {
    labels: certData.map(d => certLabels[d.certificate_type] || d.certificate_type),
    datasets: [{ data: certData.map(d => parseInt(d.cnt)), backgroundColor: ['#43bd4b','#059669','#d97706','#ea580c','#7c3aed'], borderWidth: 0, hoverOffset: 4 }]
  },
  options: { responsive: true, plugins: { legend: { position: 'right', labels: { font: { size: 11 } } } }, cutout: '65%' }
});

// Issue category donut
const issueData = <?= json_encode(array_values($issue_cats)) ?>;
const issueLabels = { road_damage:'Road Damage', garbage:'Garbage', flooding:'Flooding', street_light:'Street Light', noise_complaint:'Noise', public_safety:'Safety', other:'Other' };
new Chart(document.getElementById('issueChart'), {
  type: 'doughnut',
  data: {
    labels: issueData.map(d => issueLabels[d.category] || d.category),
    datasets: [{ data: issueData.map(d => parseInt(d.cnt)), backgroundColor: ['#dc2626','#ea580c','#0891b2','#d97706','#7c3aed','#059669','#64748b'], borderWidth: 0, hoverOffset: 4 }]
  },
  options: { responsive: true, plugins: { legend: { position: 'right', labels: { font: { size: 11 } } } }, cutout: '65%' }
});
</script>
</body>
</html>
