<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/Support/Financials.php';
$admin = require_admin_auth();

// Monthly data — last 12 months
$monthly_certs = Database::fetchAll("
  SELECT DATE_FORMAT(MIN(request_date),'%b %Y') as label, MONTH(request_date) as mon, YEAR(request_date) as yr,
    COUNT(*) as total, SUM(status='approved') as approved, SUM(status='rejected') as rejected,
    SUM(status='released') as released
  FROM certificate_requests
  WHERE request_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
  GROUP BY YEAR(request_date), MONTH(request_date)
  ORDER BY yr, mon
");

$monthly_reports = Database::fetchAll("
  SELECT DATE_FORMAT(MIN(submitted_at),'%b %Y') as label, COUNT(*) as total,
    SUM(status='resolved') as resolved, SUM(status='pending') as pending_count
  FROM issue_reports
  WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
  GROUP BY YEAR(submitted_at), MONTH(submitted_at)
  ORDER BY YEAR(submitted_at), MONTH(submitted_at)
");

// Money uses the confirmed receipt and approved reversal ledger. Certificates
// are counted when their release is recorded, not when the request was made.
$moneyLedger = '(' . collection_ledger_sql() . ') ledger';
$moneyReports = [
    'Daily (last 30 days)' => Database::fetchAll("SELECT DATE(ledger.event_at) period,COUNT(CASE WHEN ledger.event_type='payment' THEN 1 END) receipts,COALESCE(SUM(ledger.gross),0) gross,COALESCE(SUM(ledger.reversal),0) reversed,COALESCE(SUM(ledger.net),0) net FROM $moneyLedger WHERE ledger.event_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY DATE(ledger.event_at) ORDER BY period DESC"),
    'Monthly (last 12 months)' => Database::fetchAll("SELECT DATE_FORMAT(ledger.event_at,'%Y-%m') period,COUNT(CASE WHEN ledger.event_type='payment' THEN 1 END) receipts,COALESCE(SUM(ledger.gross),0) gross,COALESCE(SUM(ledger.reversal),0) reversed,COALESCE(SUM(ledger.net),0) net FROM $moneyLedger WHERE ledger.event_at>=DATE_SUB(CURDATE(),INTERVAL 12 MONTH) GROUP BY period ORDER BY period DESC"),
    'Yearly' => Database::fetchAll("SELECT YEAR(ledger.event_at) period,COUNT(CASE WHEN ledger.event_type='payment' THEN 1 END) receipts,COALESCE(SUM(ledger.gross),0) gross,COALESCE(SUM(ledger.reversal),0) reversed,COALESCE(SUM(ledger.net),0) net FROM $moneyLedger GROUP BY YEAR(ledger.event_at) ORDER BY YEAR(ledger.event_at) DESC"),
];
$certificateReports = [
    'Daily (last 30 days)' => Database::fetchAll("SELECT DATE(released_at) period,COUNT(*) issued FROM certificate_requests WHERE status='released' AND released_at IS NOT NULL AND released_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY DATE(released_at) ORDER BY period DESC"),
    'Monthly (last 12 months)' => Database::fetchAll("SELECT DATE_FORMAT(released_at,'%Y-%m') period,COUNT(*) issued FROM certificate_requests WHERE status='released' AND released_at IS NOT NULL AND released_at>=DATE_SUB(CURDATE(),INTERVAL 12 MONTH) GROUP BY period ORDER BY period DESC"),
    'Yearly' => Database::fetchAll("SELECT YEAR(released_at) period,COUNT(*) issued FROM certificate_requests WHERE status='released' AND released_at IS NOT NULL GROUP BY YEAR(released_at) ORDER BY YEAR(released_at) DESC"),
];

// Top stats use the same resident directory as the dashboard and resident list.
$resident_summary = resident_directory_summary();
$stats = [
    'total_residents'  => (int)$resident_summary['total'],
    'new_this_month'   => (int)$resident_summary['new_this_month'],
    'total_certs'      => Database::count("SELECT COUNT(*) FROM certificate_requests"),
    'certs_this_month' => Database::count("SELECT COUNT(*) FROM certificate_requests WHERE MONTH(request_date)=MONTH(NOW()) AND YEAR(request_date)=YEAR(NOW())"),
    'total_reports'    => Database::count("SELECT COUNT(*) FROM issue_reports"),
    'resolved_reports' => Database::count("SELECT COUNT(*) FROM issue_reports WHERE status='resolved'"),
    'pending_certs'    => Database::count("SELECT COUNT(*) FROM certificate_requests WHERE status='pending'"),
    'pending_reports'  => Database::count("SELECT COUNT(*) FROM issue_reports WHERE status='pending'"),
];

// Cert type breakdown
$cert_breakdown = Database::fetchAll("SELECT certificate_type, status, COUNT(*) as cnt FROM certificate_requests GROUP BY certificate_type, status ORDER BY certificate_type");
$cert_types = ['barangay_clearance','certificate_of_residency','indigency_certificate','business_clearance'];
$cert_labels_map = ['barangay_clearance'=>'Clearance','certificate_of_residency'=>'Residency','indigency_certificate'=>'Indigency','business_clearance'=>'Business','good_moral_certificate'=>'Good Moral'];
$cert_matrix = [];
foreach ($cert_breakdown as $row) {
    $cert_matrix[$row['certificate_type']][$row['status']] = (int)$row['cnt'];
}
if (isset($cert_matrix['good_moral_certificate'])) {
    $cert_types[] = 'good_moral_certificate';
}

// Issue breakdown
$issue_breakdown = Database::fetchAll("SELECT category, status, COUNT(*) as cnt FROM issue_reports GROUP BY category, status");
$issue_matrix = [];
foreach ($issue_breakdown as $row) {
    $issue_matrix[$row['category']][$row['status']] = (int)$row['cnt'];
}

// Recent activity log
$logs = Database::fetchAll("SELECT l.*, CASE l.user_type WHEN 'admin' THEN (SELECT fullname FROM admin_users WHERE admin_id=l.user_id) ELSE (SELECT full_name FROM residents WHERE id=l.user_id) END as name FROM activity_logs l ORDER BY created_at DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Analytics & Reports – Admin</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:1.4rem;}
.stat-num{font-size:2rem;font-weight:800;}
.stat-lbl{font-size:.8rem;color:var(--muted);}
.chart-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.chart-head{padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.chart-head h6{font-weight:700;margin:0;font-size:.9rem;}
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open admin navigation"><i class="bi bi-list"></i></button>
    <h6 class="fw-700 mb-0"><i class="bi bi-bar-chart-line me-2" style="color:var(--primary)"></i>Reports & Analytics</h6>
    <div class="d-flex gap-2">
      <button class="theme-btn" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
      <button onclick="window.print()" class="btn btn-sm btn-outline-secondary" style="border-radius:9px"><i class="bi bi-printer me-1"></i>Print</button>
      <button onclick="exportCSV()" class="btn btn-sm btn-outline-success" style="border-radius:9px"><i class="bi bi-filetype-csv me-1"></i>Export CSV</button>
    </div>
  </div>

  <div class="page">
    <!-- KPI STATS -->
    <div class="row g-3 mb-4">
      <?php
      $kpis = [
        ['Total Residents', $stats['total_residents'], '+'.$stats['new_this_month'].' added this month', '#eaf8e9', '#1f8a37', 'bi-people-fill'],
        ['Total Cert. Requests', $stats['total_certs'], '+'.$stats['certs_this_month'].' this month', '#dcfce7', '#059669', 'bi-file-earmark-text-fill'],
        ['Pending Requests', $stats['pending_certs'], 'Need attention', '#fef9c3', '#854d0e', 'bi-clock-fill'],
        ['Pending Reports', $stats['pending_reports'], 'Awaiting action', '#fee2e2', '#dc2626', 'bi-flag-fill'],
        ['Total Reports Filed', $stats['total_reports'], '', '#f3e8ff', '#7c3aed', 'bi-exclamation-circle-fill'],
        ['Issues Resolved', $stats['resolved_reports'], round($stats['total_reports'] > 0 ? ($stats['resolved_reports']/$stats['total_reports'])*100 : 0).'% resolution rate', '#dcfce7', '#166534', 'bi-check-circle-fill'],
      ];
      foreach ($kpis as [$lbl,$val,$sub,$bg,$ic,$icon]): ?>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="stat-card">
            <div style="width:40px;height:40px;border-radius:10px;background:<?=$bg?>;color:<?=$ic?>;display:flex;align-items:center;justify-content:center;font-size:1.1rem;margin-bottom:.75rem"><i class="bi <?=$icon?>"></i></div>
            <div class="stat-num" style="color:var(--text)"><?=number_format($val)?></div>
            <div class="stat-lbl"><?=h($lbl)?></div>
            <?php if ($sub): ?><div style="font-size:.72rem;color:var(--muted);margin-top:2px"><?=h($sub)?></div><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- CHARTS ROW 1 -->
    <div class="row g-3 mb-4">
      <div class="col-lg-8">
        <div class="chart-card">
          <div class="chart-head"><h6><i class="bi bi-bar-chart-fill me-2" style="color:var(--primary)"></i>Monthly Certificate Requests (12 Months)</h6></div>
          <div class="p-3"><canvas id="certTrend" height="220"></canvas></div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="chart-card h-100">
          <div class="chart-head"><h6><i class="bi bi-pie-chart-fill me-2" style="color:#d97706"></i>Issue Report Trends</h6></div>
          <div class="p-3"><canvas id="reportTrend" height="220"></canvas></div>
        </div>
      </div>
    </div>

    <section class="table-card mb-4" aria-labelledby="finance-certificate-report-title">
      <div class="chart-head"><h6 id="finance-certificate-report-title"><i class="bi bi-cash-stack me-2" style="color:var(--primary)"></i>Money collected and certificates issued</h6></div>
      <div class="p-3"><p class="small text-muted">Money is grouped by receipt date; reversals are grouped by approval date and subtracted from net collections. Certificates count only when marked released, using the recorded release date.</p>
      <?php foreach ($moneyReports as $periodLabel => $rows): ?>
        <h3 class="h6 mt-3"><?=h($periodLabel)?> · money</h3><div class="table-responsive mb-4"><table class="table table-sm table-hover"><thead><tr><th>Period</th><th>Receipts</th><th>Collected (PHP)</th><th>Reversed (PHP)</th><th>Net (PHP)</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><td><?=h($row['period'])?></td><td><?=(int)$row['receipts']?></td><td><?=h(number_format((float)$row['gross'],2))?></td><td><?=h(number_format((float)$row['reversed'],2))?></td><td><strong><?=h(number_format((float)$row['net'],2))?></strong></td></tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="text-muted">No recorded money activity in this period.</td></tr><?php endif; ?></tbody></table></div>
      <?php endforeach; ?>
      <?php foreach ($certificateReports as $periodLabel => $rows): ?>
        <h3 class="h6 mt-3"><?=h($periodLabel)?> · certificates issued</h3><div class="table-responsive mb-4"><table class="table table-sm table-hover"><thead><tr><th>Period</th><th>Certificates issued</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><td><?=h($row['period'])?></td><td><?=(int)$row['issued']?></td></tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="2" class="text-muted">No certificates issued in this period.</td></tr><?php endif; ?></tbody></table></div>
      <?php endforeach; ?></div>
    </section>

    <!-- CERTIFICATE BREAKDOWN TABLE -->
    <div class="table-card mb-4">
      <div class="chart-head"><h6><i class="bi bi-table me-2" style="color:var(--primary)"></i>Certificate Requests by Type & Status</h6></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.85rem">
          <thead style="background:var(--bg)">
            <tr>
              <th class="ps-3 py-2 fw-600" style="color:var(--muted);border:none">Certificate Type</th>
              <th class="py-2 fw-600" style="color:#854d0e;border:none">Pending</th>
              <th class="py-2 fw-600" style="color:#1e40af;border:none">Processing</th>
              <th class="py-2 fw-600" style="color:#166534;border:none">Approved</th>
              <th class="py-2 fw-600" style="color:#991b1b;border:none">Rejected</th>
              <th class="py-2 fw-600" style="color:#475569;border:none">Released</th>
              <th class="py-2 pe-3 fw-600" style="color:var(--text);border:none">Total</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($cert_types as $ct):
            $row = $cert_matrix[$ct] ?? [];
            $total_row = array_sum($row);
            if ($total_row === 0) continue;
          ?>
            <tr>
              <td class="ps-3 fw-600"><?=$cert_labels_map[$ct]?></td>
              <td><?=($row['pending'] ?? 0)?></td>
              <td><?=($row['processing'] ?? 0)?></td>
              <td><?=($row['approved'] ?? 0)?></td>
              <td><?=($row['rejected'] ?? 0)?></td>
              <td><?=($row['released'] ?? 0)?></td>
              <td class="pe-3 fw-700"><?=$total_row?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ACTIVITY LOG -->
    <div class="table-card mb-4">
      <div class="chart-head"><h6><i class="bi bi-journal-text me-2" style="color:#7c3aed"></i>Recent Activity Log</h6></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.83rem">
          <thead style="background:var(--bg)">
            <tr>
              <th class="ps-3 py-2 fw-600" style="color:var(--muted);border:none">User</th>
              <th class="py-2 fw-600" style="color:var(--muted);border:none">Type</th>
              <th class="py-2 fw-600" style="color:var(--muted);border:none">Action</th>
              <th class="py-2 fw-600" style="color:var(--muted);border:none">Description</th>
              <th class="py-2 pe-3 fw-600" style="color:var(--muted);border:none">Time</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($logs as $log): ?>
            <tr>
              <td class="ps-3 fw-600"><?=h($log['name'] ?? 'Unknown')?></td>
              <td><span class="badge <?=$log['user_type']==='admin'?'bg-primary':'bg-secondary'?> rounded-pill"><?=ucfirst($log['user_type'])?></span></td>
              <td><code style="font-size:.78rem"><?=h($log['action'])?></code></td>
              <td style="color:var(--muted)"><?=h(substr($log['description'],0,60))?></td>
              <td class="pe-3 text-muted"><?=format_datetime($log['created_at'])?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($logs)): ?><tr><td colspan="5" class="text-center py-4 text-muted">No activity yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const certData = <?=json_encode(array_values($monthly_certs))?>;
const reportData = <?=json_encode(array_values($monthly_reports))?>;

new Chart(document.getElementById('certTrend'), {
  type: 'line',
  data: {
    labels: certData.map(d=>d.label),
    datasets: [
      {label:'Total',data:certData.map(d=>+d.total),borderColor:'#43bd4b',backgroundColor:'rgba(67,189,75,.1)',fill:true,tension:.4,pointRadius:4},
      {label:'Approved',data:certData.map(d=>+d.approved),borderColor:'#059669',backgroundColor:'transparent',tension:.4,pointRadius:4},
      {label:'Rejected',data:certData.map(d=>+d.rejected),borderColor:'#dc2626',backgroundColor:'transparent',tension:.4,pointRadius:4},
    ]
  },
  options:{responsive:true,plugins:{legend:{position:'bottom'}},scales:{x:{grid:{display:false}},y:{beginAtZero:true,grid:{color:'#f1f5f9'}}}}
});

new Chart(document.getElementById('reportTrend'), {
  type: 'bar',
  data: {
    labels: reportData.map(d=>d.label),
    datasets: [
      {label:'Total',data:reportData.map(d=>+d.total),backgroundColor:'#7c3aed',borderRadius:5},
      {label:'Resolved',data:reportData.map(d=>+d.resolved),backgroundColor:'#059669',borderRadius:5},
    ]
  },
  options:{responsive:true,plugins:{legend:{position:'bottom'}},scales:{x:{grid:{display:false}},y:{beginAtZero:true}}}
});

function exportCSV() {
  const rows = [['Month','Total Requests','Approved','Rejected','Released']];
  <?php foreach ($monthly_certs as $m): ?>
  rows.push(['<?=h($m['label'])?>',<?=(int)$m['total']?>,<?=(int)$m['approved']?>,<?=(int)$m['rejected']?>,<?=(int)($m['released']??0)?>]);
  <?php endforeach; ?>
  const csv = rows.map(r=>r.join(',')).join('\n');
  const blob = new Blob([csv],{type:'text/csv'});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'barangay_tigbao_report_<?=date('Y-m-d')?>.csv';
  a.click();
}
</script>
</body>
</html>
