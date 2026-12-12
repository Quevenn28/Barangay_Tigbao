<?php
require_once __DIR__ . '/app/bootstrap.php';
if (auth_resident()) { header('Location: dashboard.php'); exit; }

$error = '';
$redirect = safe_local_redirect($_GET['redirect'] ?? 'dashboard.php', 'dashboard.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Invalid request.'; }
    else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $resident = Database::fetchOne("SELECT * FROM residents WHERE email = ?", [$email]);
        if ($resident && password_verify($password, $resident['password'])) {
            $application = Database::fetchOne('SELECT status FROM resident_applications WHERE resident_id = ?', [$resident['id']]);
            if ($application && $application['status'] !== 'approved') {
                $error = $application['status'] === 'pending'
                    ? 'Your registration is pending admin approval. You can sign in after your residency has been verified.'
                    : 'Your registration was not approved. Please contact the barangay office for assistance.';
            } elseif (!$resident['is_active']) {
                $error = 'Your account is disabled. Please contact the barangay office.';
            } else {
            login_resident($resident['id']);
            log_activity('resident', $resident['id'], 'login', 'Resident logged in');
            if (is_ajax_request()) {
                json_success('Signed in successfully.', ['redirect' => $redirect]);
            }
            header('Location: ' . $redirect);
            exit;
            }
        }
        if (!$error) $error = 'Invalid email or password.';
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
<title>Login – Barangay Tigbao</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
body { font-family: 'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif; background: linear-gradient(135deg, #111111 0%, #1f8a37 58%, #43bd4b 100%); min-height: 100vh; display: flex; align-items: center; }
.login-card { background: white; border-radius: 24px; box-shadow: 0 24px 64px rgba(0,0,0,0.15); overflow: hidden; }
.login-left { background: linear-gradient(135deg, #0f172a, #1e3a6e); padding: 3rem 2rem; color: white; display: flex; flex-direction: column; justify-content: center; }
.login-right { padding: 3rem 2.5rem; }
.form-control { border-radius: 10px; padding: 0.7rem 1rem 0.7rem 2.75rem; border: 1.5px solid #e2e8f0; }
.form-control:focus { border-color: #1f8a37; box-shadow: 0 0 0 3px rgba(67,189,75,0.14); }
.input-wrap { position: relative; }
.input-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
.btn-login { background: linear-gradient(135deg, #1f8a37, #43bd4b); border: none; border-radius: 12px; font-weight: 700; padding: 0.75rem; width: 100%; }
.feature-item { display: flex; align-items: center; gap: 12px; padding: 0.75rem 0; }
.feature-item i { width: 36px; height: 36px; background: rgba(255,255,255,0.12); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1rem; }
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
</head>
<body class="auth-page">
<button class="theme-btn auth-theme-toggle" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
<div class="container py-4">
  <div class="row justify-content-center">
    <div class="col-lg-9">
      <div class="login-card">
        <div class="row g-0">
          <div class="col-md-5 login-left d-none d-md-flex">
            <div>
              <a href="<?= BASE_URL ?>" class="brand-link d-inline-flex mb-4">
                <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao logo" class="auth-logo">
              </a>
              <h3 class="fw-800 mb-1">Barangay Tigbao</h3>
              <p class="opacity-75 mb-3 small"><?= h($barangay) ?> Digital Services</p>
              <hr style="border-color:rgba(255,255,255,0.2)">
              <div class="feature-item"><i class="bi bi-file-earmark-check"></i><div><strong>Certificate Requests</strong><br><small class="opacity-75">Online, no lines</small></div></div>
              <div class="feature-item"><i class="bi bi-exclamation-circle"></i><div><strong>Issue Reporting</strong><br><small class="opacity-75">Track in real time</small></div></div>
              <div class="feature-item"><i class="bi bi-megaphone"></i><div><strong>Announcements</strong><br><small class="opacity-75">Stay informed</small></div></div>
              <div class="feature-item"><i class="bi bi-bell"></i><div><strong>Notifications</strong><br><small class="opacity-75">Get instant updates</small></div></div>
            </div>
          </div>
          <div class="col-md-7 login-right">
            <div class="text-center d-md-none mb-4">
              <a href="<?= BASE_URL ?>" class="brand-link d-inline-flex">
                <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao logo" class="auth-logo">
              </a>
            </div>
            <h4 class="fw-800 mb-1">Welcome back!</h4>
            <p class="text-muted mb-4 small">Sign in to access barangay services.</p>
            <?php if ($error): ?><div class="alert alert-danger border-0 rounded-3 py-2 small" data-swal-flash data-swal-type="error" data-swal-title="Sign in failed" data-swal-message="<?= h($error) ?>"><i class="bi bi-exclamation-circle me-2"></i><?= h($error) ?></div><?php endif; ?>
            <?php if (!empty($_GET['pending'])): ?><div class="alert alert-info border-0 rounded-3 py-2 small" role="status"><i class="bi bi-hourglass-split me-2"></i>Application submitted. Your account requires admin approval before you can log in. Please wait for the barangay office to verify your residency.</div><?php endif; ?>
            <form method="POST" data-auth-form data-loading-title="Signing in" data-loading-message="Checking your account..." data-success-title="Welcome back" data-default-redirect="dashboard.php" data-submit-text="Signing in...">
              <?= csrf_field() ?>
              <div class="mb-3">
                <label class="form-label fw-600 small">Email Address</label>
                <div class="input-wrap"><i class="bi bi-envelope"></i><input type="email" name="email" class="form-control" placeholder="your@email.com" value="<?= h($_POST['email'] ?? '') ?>" required></div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600 small">Password</label>
                <div class="input-wrap"><i class="bi bi-lock"></i><input type="password" name="password" class="form-control" placeholder="••••••••" required></div>
              </div>
              <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check"><input class="form-check-input" type="checkbox" id="remember"><label class="form-check-label small" for="remember">Remember me</label></div>
                <a href="forgot-password.php" class="small text-brand">Forgot password?</a>
              </div>
              <button type="submit" class="btn btn-login"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In</button>
            </form>
            <div class="text-center mt-3">
              <small class="text-muted">Don't have an account? <a href="register.php" class="fw-600 text-brand">Register</a></small>
            </div>
            <hr class="my-3">
            <div class="text-center">
              <a href="admin/login.php" class="small text-muted"><i class="bi bi-shield-lock me-1"></i>Admin Login</a>
            </div>
          </div>
        </div>
      </div>
      <div class="text-center mt-3"><a href="index.php" class="text-white opacity-75 small"><i class="bi bi-arrow-left me-1"></i>Back to Home</a></div>
    </div>
  </div>
</div>
<?php
$include_alerts = true;
$page_scripts = ['assets/js/features/auth.js'];
require __DIR__ . '/views/partials/scripts.php';
?>
</body>
</html>
