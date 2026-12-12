<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h($title) ?> – Barangay Tigbao</title>
<?php require __DIR__.'/head-dependencies.php'; ?>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>"><link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
<style>
.workflow-form{display:flex;gap:.65rem;flex-wrap:wrap;align-items:end}.workflow-form label{display:block;font-size:.875rem}.workflow-form input,.workflow-form select,.workflow-form textarea{max-width:100%}.table td{vertical-align:middle}
.workflow-card{background:var(--surface,#fff);border:1px solid var(--border,#dce8d7);border-radius:16px;padding:1.25rem;margin-bottom:1rem;box-shadow:0 8px 24px rgba(20,45,25,.05)}
.staff-notifications{padding:0;overflow:hidden}.staff-notifications summary{display:flex;align-items:center;gap:.7rem;padding:1.15rem 1.25rem;cursor:pointer;list-style:none}.staff-notifications summary::-webkit-details-marker{display:none}.staff-notifications summary:after{content:'+';margin-left:auto;color:var(--muted);font-size:1.2rem}.staff-notifications[open] summary:after{content:'−'}.staff-notifications-title{font-weight:750}.staff-notifications-count{display:inline-flex;min-width:1.6rem;height:1.6rem;align-items:center;justify-content:center;padding:0 .4rem;border-radius:999px;background:var(--primary,#1f7a3a);color:#fff;font-size:.75rem}.staff-notification-list{display:grid;gap:.65rem;padding:0 1rem 1rem}.staff-notification{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.25rem 1rem;align-items:center;padding:.85rem 1rem;border:1px solid var(--border,#dce8d7);border-radius:12px;background:var(--bg,#f6faf4)}.staff-notification strong{display:block}.staff-notification p{margin:.25rem 0 0;color:var(--muted);font-size:.92rem}.staff-notification time{color:var(--muted);font-size:.78rem}.staff-notification a{white-space:nowrap}.workflow-card .workflow-form{margin-top:1rem}.workflow-card>h2,.workflow-card>h3{margin-bottom:.65rem}.workflow-intro{max-width:75ch;color:var(--muted)}
@media(max-width:600px){.staff-notification{grid-template-columns:1fr}.staff-notification a{justify-self:start}}
</style>
</head><body><?php require __DIR__.'/admin-sidebar.php'; ?>
<main class="main"><div class="topbar d-flex align-items-center gap-3"><button class="btn d-md-none" data-sidebar-toggle aria-label="Open navigation"><i class="bi bi-list"></i></button><h1 class="h5 mb-0"><?= h($title) ?></h1><span class="ms-auto"><?= h(ucfirst(staff_role($admin))) ?> · <?= h($admin['fullname']) ?></span></div><div class="page">
<?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert alert-success" role="status">Changes saved.</div><?php endif; ?>
<?php if (in_array(staff_role($admin),['treasurer','secretary'],true)):
$staffAlerts=Database::fetchAll('SELECT n.*,c.tracking_number FROM staff_notifications n JOIN certificate_requests c ON c.request_id=n.request_id WHERE n.role=? ORDER BY n.notification_id DESC LIMIT 10',[staff_role($admin)]); ?>
<details class="workflow-card staff-notifications">
<summary><span class="bi bi-bell" aria-hidden="true"></span><span class="staff-notifications-title">Recent updates</span><span class="staff-notifications-count"><?= count($staffAlerts) ?></span></summary>
<div class="staff-notification-list">
<?php foreach ($staffAlerts as $alert): ?><article class="staff-notification"><div><strong><?= h($alert['title']) ?></strong><p><?= h($alert['message']) ?></p></div><div><time datetime="<?= h(date(DATE_ATOM,strtotime($alert['created_at']))) ?>"><?= h(date('M j, Y · g:i a',strtotime($alert['created_at']))) ?></time><br><a class="btn btn-sm btn-outline-primary mt-2" href="<?= staff_role($admin)==='secretary'?'processing.php':'payments.php' ?>?q=<?= urlencode($alert['tracking_number']) ?>">Open request <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></div></article><?php endforeach; ?>
<?php if (!$staffAlerts): ?><p class="mb-0">No recent updates yet. New requests and payment changes will appear here.</p><?php endif; ?>
</div></details>
<?php endif; ?>
