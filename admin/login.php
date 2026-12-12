<?php
require_once __DIR__ . '/../app/bootstrap.php';
if ($signedIn = auth_admin()) { header('Location: '.staff_home($signedIn)); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request.'; }
    else {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $admin = Database::fetchOne("SELECT * FROM admin_users WHERE username = ? AND is_active = 1", [$username]);
        $attempts = Database::count("SELECT COUNT(*) FROM audit_events WHERE action='staff_login_failed' AND ip_address=? AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)", [substr($_SERVER['REMOTE_ADDR'] ?? '',0,45)]);
        if ($attempts < 10 && $admin && is_string($password) && password_verify($password, $admin['password']) && in_array(staff_role($admin), ['captain','treasurer','secretary'], true)) {
            login_admin($admin['admin_id']);
            Database::query("UPDATE admin_users SET last_login = NOW() WHERE admin_id = ?", [$admin['admin_id']]);
            log_activity('admin', $admin['admin_id'], 'login', 'Admin logged in');
            audit_event($admin, 'staff_login_success', 'staff', (int)$admin['admin_id']);
            if (is_ajax_request()) {
                json_success('Signed in to the staff portal.', ['redirect' => staff_home($admin)]);
            }
            header('Location: '.staff_home($admin));
            exit;
        }
        audit_event(null, 'staff_login_failed', 'authentication', null);
        $error = 'Unable to sign in. Check your credentials and assigned role, or try again later.';
    }
    if ($error && is_ajax_request()) {
        json_error($error);
    }
}
$barangay = get_setting('barangay_name', 'Barangay San Isidro');
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login – Barangay Tigbao</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
body { font-family:'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif; background:#0f172a; min-height:100vh; display:flex; align-items:center; justify-content:center; }
.login-wrap { width:420px; }
.card { background:#1e293b; border:1px solid #334155; border-radius:20px; color:#f1f5f9; }
.form-control { background:#0f172a; border:1.5px solid #334155; color:#f1f5f9; border-radius:10px; padding:0.7rem 1rem 0.7rem 2.75rem; }
.form-control:focus { background:#0f172a; border-color:#43bd4b; color:#f1f5f9; box-shadow:0 0 0 3px rgba(67,189,75,0.22); }
.form-control::placeholder { color:#64748b; }
.input-wrap { position:relative; }
.input-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#64748b; }
.btn-login { background:linear-gradient(135deg,#1f8a37,#43bd4b); border:none; border-radius:12px; font-weight:700; padding:0.75rem; width:100%; color:white; }
.admin-badge { display:inline-flex; align-items:center; gap:8px; background:rgba(67,189,75,0.16); color:#9df2a3; border:1px solid rgba(67,189,75,0.32); border-radius:100px; padding:6px 16px; font-size:0.82rem; font-weight:600; margin-bottom:1.5rem; }
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
</head>
<body class="auth-page">
<button class="theme-btn auth-theme-toggle" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
<div class="login-wrap">
  <div class="text-center mb-4">
    <a href="<?= BASE_URL ?>" class="brand-link d-inline-flex mb-3">
      <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao logo" class="auth-logo">
    </a>
    <h4 style="color:white;font-weight:800;margin-bottom:0.25rem">Admin Portal</h4>
    <p style="color:#64748b;font-size:0.875rem"><?= h($barangay) ?></p>
  </div>
  <div class="card p-4">
    <div class="text-center mb-4">
      <span class="admin-badge"><i class="bi bi-shield-fill-check"></i> Authorized Personnel Only</span>
    </div>
    <?php if ($error): ?><div class="alert alert-danger border-0 rounded-3 py-2 small" data-swal-flash data-swal-type="error" data-swal-title="Admin sign in failed" data-swal-message="<?= h($error) ?>"><i class="bi bi-exclamation-circle me-2"></i><?= h($error) ?></div><?php endif; ?>
    <form method="POST" data-auth-form data-loading-title="Signing in" data-loading-message="Checking admin credentials..." data-success-title="Admin access granted" data-default-redirect="dashboard.php" data-submit-text="Signing in...">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label small fw-600" style="color:#94a3b8">Username</label>
        <div class="input-wrap"><i class="bi bi-person"></i><input type="text" name="username" class="form-control" placeholder="admin" value="<?= h($_POST['username'] ?? '') ?>" required autocomplete="username"></div>
      </div>
      <div class="mb-4">
        <label class="form-label small fw-600" style="color:#94a3b8">Password</label>
        <div class="input-wrap"><i class="bi bi-lock"></i><input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password"></div>
      </div>
      <button type="submit" class="btn btn-login"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Admin Panel</button>
    </form>
  </div>
  <div class="text-center mt-3">
    <a href="../index.php" style="color:#64748b;font-size:0.85rem"><i class="bi bi-arrow-left me-1"></i>Back to Website</a>
  </div>
</div>
<?php
$include_alerts = true;
$page_scripts = ['assets/js/features/auth.js'];
require __DIR__ . '/../views/partials/scripts.php';
?>
</body>
</html>
