<?php
require_once __DIR__ . '/app/bootstrap.php';
$resident = require_resident_auth();

// Notification state changes are POST-only and protected against cross-site requests.
$openedNotification = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'])) {
    if (!verify_csrf()) { http_response_code(403); exit('Invalid request.'); }
    Database::query("UPDATE notifications SET status='read' WHERE resident_id=?", [$resident['id']]);
    header('Location: notifications.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark'])) {
    if (!verify_csrf()) { http_response_code(403); exit('Invalid request.'); }
    $notificationId = max(0, (int) $_POST['mark']);
    Database::query("UPDATE notifications SET status='read' WHERE notification_id=? AND resident_id=?", [$notificationId, $resident['id']]);
    $openedNotification = Database::fetchOne('SELECT reference_type,reference_id FROM notifications WHERE notification_id=? AND resident_id=?',[$notificationId,$resident['id']]);
    if ($openedNotification && $openedNotification['reference_type']==='payment_receipt') {
        header('Location: payment-receipt.php?id='.(int)$openedNotification['reference_id']); exit;
    }
}

$page  = max(1,(int)($_GET['page'] ?? 1));
$paged = Database::paginate("SELECT * FROM notifications WHERE resident_id=? ORDER BY created_at DESC", [$resident['id']], $page, 15);
$notifs = $paged['data'];
$unread = get_unread_count($resident['id']);

$type_icons = ['request_update'=>'bi-file-earmark-text','report_update'=>'bi-flag','announcement'=>'bi-megaphone','system'=>'bi-info-circle'];
$type_colors = ['request_update'=>'#1f8a37,#eaf8e9','report_update'=>'#dc2626,#fee2e2','announcement'=>'#d97706,#fef9c3','system'=>'#7c3aed,#f3e8ff'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications – Barangay Tigbao</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
body{font-family:'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;background:#f8faff;color:#0f172a;}
.sidebar{width:240px;background:#fff;border-right:1px solid #e2e8f0;min-height:100vh;position:fixed;top:0;left:0;z-index:100;}
.main-content{margin-left:240px;}
.topbar{background:#fff;border-bottom:1px solid #e2e8f0;padding:.85rem 1.5rem;position:sticky;top:0;z-index:99;}
.page{padding:1.5rem;}
.notif-item{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1rem 1.25rem;margin-bottom:.6rem;display:flex;gap:1rem;transition:all .2s;cursor:pointer;}
.notif-item.unread{border-color:#1f8a37;background:#fbfef9;}
.notif-item:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(67,189,75,.1);}
.notif-icon{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;}
.unread-dot{width:8px;height:8px;border-radius:50%;background:#1f8a37;flex-shrink:0;margin-top:6px;}
@media(max-width:768px){.sidebar{transform:translateX(-100%)}.main-content{margin-left:0}}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/resident.css') ?>">
</head>
<body>
<?php require __DIR__ . '/views/partials/resident-sidebar.php'; ?>

<div class="main-content">
  <div class="topbar d-flex align-items-center justify-content-between">
    <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open resident navigation"><i class="bi bi-list"></i></button>
    <h6 class="fw-700 mb-0">
      <i class="bi bi-bell me-2" style="color:var(--primary-dark)"></i>Notifications
      <?php if ($unread>0): ?><span class="badge bg-danger ms-2"><?=$unread?> unread</span><?php endif; ?>
    </h6>
    <button class="theme-btn ms-auto me-2" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
    <?php if ($unread>0): ?>
      <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="mark_all" value="1"><button class="btn btn-sm btn-outline-secondary" style="border-radius:9px">
        <i class="bi bi-check2-all me-1"></i>Mark all read
      </button></form>
    <?php endif; ?>
  </div>
  <div class="page">
    <div style="max-width:640px">
      <?php if (empty($notifs)): ?>
        <div class="text-center py-5" style="background:#fff;border:1px solid #e2e8f0;border-radius:16px">
          <i class="bi bi-bell-slash d-block mb-2" style="font-size:2.5rem;opacity:.3;color:#64748b"></i>
          <h6 class="fw-700 mb-1">No notifications yet</h6>
          <p class="text-muted small">We'll notify you about your certificate requests and issue reports here.</p>
        </div>
      <?php endif; ?>

      <?php foreach ($notifs as $n):
        [$ic,$ibg] = explode(',', $type_colors[$n['type']] ?? '#64748b,#f1f5f9');
        $icon = $type_icons[$n['type']] ?? 'bi-bell';
        $unread_n = $n['status'] === 'unread';
      ?>
        <form method="POST" class="p-0 mb-2"><input type="hidden" name="mark" value="<?= (int)$n['notification_id'] ?>"><?= csrf_field() ?><button type="submit" class="notif-item text-start w-100 text-decoration-none <?=$unread_n?'unread':''?>" style="color:inherit">
          <div class="notif-icon" style="background:<?=$ibg?>;color:<?=$ic?>"><i class="bi <?=$icon?>"></i></div>
          <div class="flex-grow-1">
            <div class="fw-<?=$unread_n?'700':'500'?>" style="font-size:.9rem;margin-bottom:2px"><?=h($n['title'])?></div>
            <div style="font-size:.83rem;color:#475569"><?=h($n['message'])?></div>
            <div style="font-size:.75rem;color:#94a3b8;margin-top:4px">
              <i class="bi bi-clock me-1"></i><?=format_datetime($n['created_at'])?>
            </div>
          </div>
          <?php if ($unread_n): ?>
            <div class="unread-dot flex-shrink-0"></div>
          <?php endif; ?>
        </button></form>
      <?php endforeach; ?>

      <?php if ($paged['last_page'] > 1): ?>
        <div class="d-flex gap-1 justify-content-center mt-4">
          <?php for ($p=1;$p<=$paged['last_page'];$p++): ?>
            <a href="?page=<?=$p?>" class="btn btn-sm <?=$p===$page?'btn-primary':'btn-outline-secondary'?>" style="border-radius:7px;min-width:34px"><?=$p?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/views/partials/scripts.php'; ?>
</body>
</html>
