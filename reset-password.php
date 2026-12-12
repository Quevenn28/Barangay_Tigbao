<?php
require_once __DIR__ . '/app/bootstrap.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$token = $_POST['token'] ?? $_GET['token'] ?? '';
$validToken = is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token);
$reset = null;
$error = '';
$success = false;
if ($validToken) {
    try {
        $reset = Database::fetchOne('SELECT p.* FROM password_resets p JOIN residents r ON r.id = p.resident_id WHERE p.token_hash = ? AND p.expires_at > NOW() AND r.is_active = 1 AND p.password_hash = r.password', [hash('sha256', $token)]);
    } catch (PDOException $exception) {
        $error = 'Password recovery is temporarily unavailable. Contact the barangay office.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reset) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!verify_csrf()) $error = 'Invalid request. Refresh and try again.';
    elseif (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) $error = 'Use a password between 8 and 72 bytes long.';
    elseif ($password !== $confirm) $error = 'Passwords do not match.';
    else {
        // One atomic update consumes the credential by changing the bound password hash.
        $updated = Database::query('UPDATE residents r JOIN password_resets p ON p.resident_id = r.id SET r.password = ? WHERE p.token_hash = ? AND p.expires_at > NOW() AND r.is_active = 1 AND r.password = p.password_hash', [password_hash($password, PASSWORD_BCRYPT), hash('sha256', $token)]);
        $success = $updated->rowCount() === 1;
        if ($success) {
            unset($_SESSION['resident_id'], $_SESSION['resident_password_version']);
            session_regenerate_id(true);
            log_activity('resident', (int) $reset['resident_id'], 'password_reset', 'Password reset completed');
        } else { $reset = null; }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset password - Barangay Tigbao</title>
<?php require __DIR__ . '/views/partials/head-dependencies.php'; ?>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
</head>
<body><main class="container py-5" style="max-width:560px"><div class="card p-4">
<h1 class="h4">Reset your password</h1>
<?php if ($success): ?>
<div class="alert alert-success">Your password has been changed. Sign in with your new password.</div>
<a href="login.php" class="btn btn-primary">Sign in</a>
<?php else: ?>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($reset): ?>
<form method="post" action="reset-password.php">
<?= csrf_field() ?>
<input type="hidden" name="token" value="<?= h($token) ?>">
<label for="password" class="form-label">New password (at least 8 characters)</label>
<input id="password" name="password" type="password" class="form-control mb-3" autocomplete="new-password" minlength="8" maxlength="72" required>
<label for="confirm-password" class="form-label">Confirm new password</label>
<input id="confirm-password" name="confirm_password" type="password" class="form-control mb-3" autocomplete="new-password" minlength="8" maxlength="72" required>
<button class="btn btn-primary" type="submit">Save new password</button>
</form>
<?php else: ?>
<p>This reset link is invalid, expired, or already used.</p><a href="forgot-password.php">Get password reset help</a>
<?php endif; ?>
<?php endif; ?>
</div></main>
<?php require __DIR__ . '/views/partials/scripts.php'; ?>
</body></html>
