<?php
require_once __DIR__ . '/app/bootstrap.php';
$resident = require_resident_auth();
$page = max(1,(int)($_GET['page'] ?? 1));
$status_filter = sanitize($_GET['status'] ?? '');

$where = "WHERE resident_id = ?";
$params = [$resident['id']];
if ($status_filter) { $where .= " AND status = ?"; $params[] = $status_filter; }

$sql = "SELECT * FROM issue_reports $where ORDER BY submitted_at DESC";
$paged = Database::paginate($sql, $params, $page);
$reports = $paged['data'];

$tracking_new = sanitize($_GET['tracking'] ?? '');

$cat_labels = ['road_damage'=>'Road Damage','garbage'=>'Garbage Concerns','flooding'=>'Flooding','street_light'=>'Street Light Problem','noise_complaint'=>'Noise Complaint','public_safety'=>'Public Safety','other'=>'Other'];
$cat_icons  = ['road_damage'=>'bi-cone-striped','garbage'=>'bi-trash','flooding'=>'bi-water','street_light'=>'bi-lightbulb','noise_complaint'=>'bi-volume-up','public_safety'=>'bi-shield-exclamation','other'=>'bi-three-dots'];
$cat_colors = ['road_damage'=>'#ea580c','garbage'=>'#059669','flooding'=>'#0891b2','street_light'=>'#d97706','noise_complaint'=>'#7c3aed','public_safety'=>'#dc2626','other'=>'#64748b'];
$status_steps = ['pending','acknowledged','in_progress','resolved'];
$status_labels = ['pending'=>'Pending','acknowledged'=>'Acknowledged','in_progress'=>'In Progress','resolved'=>'Resolved','closed'=>'Closed'];
$status_colors = ['pending'=>'#854d0e,#fef9c3','acknowledged'=>'#1e40af,#dbeafe','in_progress'=>'#7c3aed,#f3e8ff','resolved'=>'#166534,#dcfce7','closed'=>'#475569,#f1f5f9'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Reports – Barangay Tigbao</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
body{font-family:'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;background:#f8faff;color:#0f172a;}
.sidebar{width:240px;background:#fff;border-right:1px solid #e2e8f0;min-height:100vh;position:fixed;top:0;left:0;z-index:100;}
.main-content{margin-left:240px;}
.topbar{background:#fff;border-bottom:1px solid #e2e8f0;padding:.85rem 1.5rem;position:sticky;top:0;z-index:99;}
.page{padding:1.5rem;}
.report-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;margin-bottom:.75rem;transition:all .2s;}
.report-card:hover{border-color:#1f8a37;box-shadow:0 4px 16px rgba(67,189,75,.1);}
.report-img{width:100%;height:140px;object-fit:cover;}
.step-mini{display:flex;align-items:center;gap:4px;margin-top:.75rem;}
.step-dot-sm{width:22px;height:22px;border-radius:50%;border:2px solid #e2e8f0;background:#fff;display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:700;flex-shrink:0;}
.step-dot-sm.done{background:#1f8a37;border-color:#1f8a37;color:#fff;}
.step-dot-sm.active{background:#1f8a37;border-color:#1f8a37;color:#fff;box-shadow:0 0 0 3px rgba(67,189,75,.2);}
.step-bar-sm{flex:1;height:2px;background:#e2e8f0;}
.step-bar-sm.done{background:#1f8a37;}
.badge-s{border-radius:100px;padding:3px 10px;font-size:.73rem;font-weight:700;}
@media(max-width:768px){.sidebar{transform:translateX(-100%)}.main-content{margin-left:0}}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/resident.css') ?>">
</head>
<body>
<?php require __DIR__ . '/views/partials/resident-sidebar.php'; ?>

<!-- MAIN -->
<div class="main-content">
  <div class="topbar d-flex align-items-center justify-content-between">
    <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open resident navigation"><i class="bi bi-list"></i></button>
    <h6 class="fw-700 mb-0"><i class="bi bi-clipboard2-data me-2" style="color:#dc2626"></i>My Issue Reports</h6>
    <button class="theme-btn ms-auto me-2" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
    <a href="report.php" class="btn btn-danger btn-sm" style="border-radius:9px"><i class="bi bi-plus me-1"></i>Report Issue</a>
  </div>
  <div class="page">
    <?php if ($tracking_new): ?>
      <div class="alert alert-success border-0 rounded-3 mb-3" data-swal-flash data-swal-type="success" data-swal-title="Issue report submitted" data-swal-message="Your tracking number is <?= h($tracking_new) ?>. Barangay officials will acknowledge your report within 24 hours.">
        <div class="d-flex align-items-start gap-3">
          <i class="bi bi-check-circle-fill mt-1" style="font-size:1.2rem"></i>
          <div>
            <div class="fw-700">Issue Report Submitted!</div>
            <div class="small">Tracking number: <code class="fw-700"><?=h($tracking_new)?></code></div>
            <div class="small">Barangay officials will acknowledge your report within 24 hours.</div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- STATUS FILTER TABS -->
    <div class="d-flex gap-2 flex-wrap mb-4">
      <a href="my-reports.php" class="btn btn-sm <?=!$status_filter?'btn-danger':'btn-outline-secondary'?>" style="border-radius:100px">All</a>
      <?php foreach (['pending','acknowledged','in_progress','resolved','closed'] as $s): ?>
        <a href="?status=<?=$s?>" class="btn btn-sm <?=$status_filter===$s?'btn-danger':'btn-outline-secondary'?>" style="border-radius:100px"><?=ucwords(str_replace('_',' ',$s))?></a>
      <?php endforeach; ?>
    </div>

    <?php if (empty($reports)): ?>
      <div class="text-center py-5" style="background:#fff;border:1px solid #e2e8f0;border-radius:16px">
        <i class="bi bi-flag d-block mb-2" style="font-size:2.5rem;opacity:.3;color:#dc2626"></i>
        <h6 class="fw-700 mb-1">No reports filed yet</h6>
        <p class="text-muted small">Help improve your community by reporting issues.</p>
        <a href="report.php" class="btn btn-danger btn-sm" style="border-radius:10px">Report an Issue</a>
      </div>
    <?php endif; ?>

    <div class="row g-3">
    <?php foreach ($reports as $r):
      [$stc,$sbg] = explode(',', $status_colors[$r['status']] ?? '#64748b,#f1f5f9');
      $cc = $cat_colors[$r['category']] ?? '#64748b';
      $ci = $cat_icons[$r['category']] ?? 'bi-three-dots';
      $cur_idx = array_search($r['status'], $status_steps);
    ?>
      <div class="col-md-6">
        <div class="report-card">
          <?php if ($r['image']): ?>
            <img src="uploads/issues/<?=h($r['image'])?>" class="report-img" alt="">
          <?php else: ?>
            <div style="height:80px;background:<?=$cc?>18;display:flex;align-items:center;justify-content:center">
              <i class="bi <?=$ci?>" style="font-size:2rem;color:<?=$cc?>"></i>
            </div>
          <?php endif; ?>
          <div class="p-3">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
              <div>
                <div class="fw-700" style="font-size:.92rem"><?=h($cat_labels[$r['category']] ?? $r['category'])?></div>
                <div style="font-size:.76rem;color:#64748b"><i class="bi bi-geo-alt me-1"></i><?=h($r['location'])?></div>
              </div>
              <span class="badge-s flex-shrink-0" style="color:<?=$stc?>;background:<?=$sbg?>"><?=ucwords(str_replace('_',' ',$r['status']))?></span>
            </div>
            <p style="font-size:.82rem;color:#475569;margin-bottom:.75rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden"><?=h($r['description'])?></p>

            <!-- MINI PROGRESS -->
            <div class="step-mini">
              <?php foreach ($status_steps as $i => $step): ?>
                <div class="step-dot-sm <?= $i < $cur_idx ? 'done' : ($i === $cur_idx ? 'active' : '') ?>">
                  <?= $i < $cur_idx ? '✓' : ($i+1) ?>
                </div>
                <?php if ($i < count($status_steps)-1): ?>
                  <div class="step-bar-sm <?= $i < $cur_idx ? 'done' : '' ?>"></div>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>

            <?php if ($r['remarks']): ?>
              <div class="mt-2 p-2 rounded-3" style="background:#fff7ed;font-size:.78rem;color:#92400e">
                <i class="bi bi-chat-text me-1"></i><strong>Admin note:</strong> <?=h($r['remarks'])?>
              </div>
            <?php endif; ?>
            <?php if ($r['resolution_image']): ?>
              <div class="mt-2">
                <a href="uploads/issues/<?=h($r['resolution_image'])?>" target="_blank" class="btn btn-sm btn-outline-success" style="border-radius:8px;font-size:.78rem">
                  <i class="bi bi-image me-1"></i>View Resolution Photo
                </a>
              </div>
            <?php endif; ?>

            <div class="d-flex align-items-center justify-content-between mt-2">
              <div style="font-size:.75rem;color:#94a3b8">
                <i class="bi bi-calendar2 me-1"></i><?=format_date($r['submitted_at'])?>
                · <code style="font-size:.72rem"><?=h($r['tracking_number'])?></code>
              </div>
              <a href="track.php?tracking=<?=h($r['tracking_number'])?>" class="btn btn-sm btn-outline-primary" style="border-radius:8px;font-size:.75rem;padding:3px 10px">Track</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    </div>

    <?php if ($paged['last_page'] > 1): ?>
      <div class="d-flex gap-1 justify-content-center mt-4">
        <?php for ($p=1;$p<=$paged['last_page'];$p++): ?>
          <a href="?<?=http_build_query(array_merge($_GET,['page'=>$p]))?>" class="btn btn-sm <?=$p===$page?'btn-primary':'btn-outline-secondary'?>" style="border-radius:7px;min-width:34px"><?=$p?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php
$include_alerts = true;
require __DIR__ . '/views/partials/scripts.php';
?>
</body>
</html>
