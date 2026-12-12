<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();
if (staff_role($admin) !== 'captain') { header('Location: dashboard.php'); exit; }

$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request.'; }
    else {
        $keys = ['barangay_name','municipality','province','region','captain_name','contact_number','email','address','office_hours','clearance_fee','residency_fee','indigency_fee','business_fee','good_moral_fee','processing_days','smtp_host','smtp_port','smtp_user','sms_api_key'];
        try {
            if (isset($_POST['gcash_account_name']) || isset($_POST['gcash_account_number']) || isset($_FILES['gcash_qr'])) throw new InvalidArgumentException('Use Payment instructions to configure receiving details.');
            Database::transaction(function () use ($keys): void {
                foreach ($keys as $k) if (isset($_POST[$k])) update_setting($k,sanitize($_POST[$k]));
            });            $success = 'Settings saved successfully.';
        } catch (Throwable $e) {
            if (!empty($qr)) delete_uploaded_file('gcash-qr',$qr);
            $error = $e instanceof InvalidArgumentException?$e->getMessage():'Unable to save settings.';
        }
    }
}
$settings = [];
$rows = Database::fetchAll("SELECT setting_key, setting_value FROM settings");
foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];
function sv(string $k, string $d = ''): string { global $settings; return htmlspecialchars($settings[$k] ?? $d, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings – Admin</title>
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
.topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:.8rem 1.5rem;position:sticky;top:0;z-index:100;}
.page{padding:1.75rem;}
.settings-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;margin-bottom:1.25rem;overflow:hidden;}
.settings-head{padding:1rem 1.5rem;border-bottom:1px solid var(--border);background:var(--bg);}
.settings-body{padding:1.5rem;}
.form-control,.form-select{border-radius:9px;border:1.5px solid var(--border);}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(67,189,75,.14);}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>

<div class="main">
  <div class="topbar d-flex align-items-center justify-content-between">
    <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open admin navigation"><i class="bi bi-list"></i></button>
    <h6 class="fw-700 mb-0"><i class="bi bi-gear me-2" style="color:var(--primary)"></i>System Settings</h6>
    <button class="theme-btn" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
  </div>
  <div class="page">
    <?php if ($success): ?><div class="alert alert-success border-0 rounded-3 mb-3" data-swal-flash data-swal-type="success" data-swal-title="Settings saved" data-swal-message="<?= h($success) ?>"><i class="bi bi-check-circle me-2"></i><?= h($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger border-0 rounded-3 mb-3" data-swal-flash data-swal-type="error" data-swal-title="Unable to save settings" data-swal-message="<?= h($error) ?>"><i class="bi bi-exclamation-circle me-2"></i><?= h($error) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div class="settings-card">
        <div class="settings-head"><h6 class="fw-700 mb-0"><i class="bi bi-buildings me-2" style="color:var(--primary)"></i>Barangay Information</h6></div>
        <div class="settings-body">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label fw-600 small">Barangay Name</label><input type="text" name="barangay_name" class="form-control" value="<?= sv('barangay_name') ?>"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">Municipality / City</label><input type="text" name="municipality" class="form-control" value="<?= sv('municipality') ?>"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">Province</label><input type="text" name="province" class="form-control" value="<?= sv('province') ?>"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">Region</label><input type="text" name="region" class="form-control" value="<?= sv('region') ?>"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">Barangay Captain</label><input type="text" name="captain_name" class="form-control" value="<?= sv('captain_name') ?>"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">Contact Number</label><input type="text" name="contact_number" class="form-control" value="<?= sv('contact_number') ?>"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">Email Address</label><input type="email" name="email" class="form-control" value="<?= sv('email') ?>"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">Office Hours</label><input type="text" name="office_hours" class="form-control" value="<?= sv('office_hours') ?>"></div>
            <div class="col-12"><label class="form-label fw-600 small">Full Address</label><input type="text" name="address" class="form-control" value="<?= sv('address') ?>"></div>
          </div>
        </div>
      </div>

      <div class="settings-card">
        <div class="settings-head"><h6 class="fw-700 mb-0"><i class="bi bi-cash me-2" style="color:#059669"></i>Certificate Fees (₱)</h6></div>
        <div class="settings-body">
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label fw-600 small">Barangay Clearance</label><div class="input-group"><span class="input-group-text">₱</span><input type="number" name="clearance_fee" class="form-control" value="<?= sv('clearance_fee','50') ?>" step="0.01"></div></div>
            <div class="col-md-4"><label class="form-label fw-600 small">Certificate of Residency</label><div class="input-group"><span class="input-group-text">₱</span><input type="number" name="residency_fee" class="form-control" value="<?= sv('residency_fee','50') ?>" step="0.01"></div></div>
            <div class="col-md-4"><label class="form-label fw-600 small">Indigency Certificate</label><div class="input-group"><span class="input-group-text">₱</span><input type="number" name="indigency_fee" class="form-control" value="<?= sv('indigency_fee','0') ?>" step="0.01"></div></div>
            <div class="col-md-4"><label class="form-label fw-600 small">Business Clearance</label><div class="input-group"><span class="input-group-text">₱</span><input type="number" name="business_fee" class="form-control" value="<?= sv('business_fee','200') ?>" step="0.01"></div></div>
            <div class="col-md-4"><label class="form-label fw-600 small">Processing Days</label><input type="number" name="processing_days" class="form-control" value="<?= sv('processing_days','3') ?>" min="1" max="30"></div>
          </div>
        </div>
      </div>

      <div class="settings-card">
        <div class="settings-head"><h6 class="fw-700 mb-0"><i class="bi bi-envelope me-2" style="color:#d97706"></i>Email & SMS Notifications</h6></div>
        <div class="settings-body">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label fw-600 small">SMTP Host</label><input type="text" name="smtp_host" class="form-control" value="<?= sv('smtp_host','smtp.gmail.com') ?>" placeholder="smtp.gmail.com"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">SMTP Port</label><input type="number" name="smtp_port" class="form-control" value="<?= sv('smtp_port','587') ?>"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">SMTP Username</label><input type="email" name="smtp_user" class="form-control" value="<?= sv('smtp_user') ?>" placeholder="noreply@gmail.com"></div>
            <div class="col-md-6"><label class="form-label fw-600 small">SMS API Key</label><input type="text" name="sms_api_key" class="form-control" value="<?= sv('sms_api_key') ?>" placeholder="SMS gateway API key"></div>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary px-5 py-2" style="border-radius:12px;font-weight:700"><i class="bi bi-save me-2"></i>Save All Settings</button>
    </form>
  </div>
</div>
<?php
$include_alerts = true;
require __DIR__ . '/../views/partials/scripts.php';
?>
</body>
</html>
