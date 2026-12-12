<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();
if (staff_role($admin) !== 'captain') {
    http_response_code(403);
    exit('Only administrators can issue password reset links.');
}
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$resident = Database::fetchOne('SELECT id, full_name, email, password FROM residents WHERE id = ? AND is_active = 1', [(int) ($_GET['id'] ?? 0)]);
if (!$resident) { http_response_code(404); exit('Active resident not found.'); }
$error = '';
$link = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) $error = 'Invalid request. Refresh and try again.';
    elseif (($_POST['identity_verified'] ?? '') !== '1') $error = 'Verify the resident identity before continuing.';
    elseif (!is_string($_POST['admin_password'] ?? null) || !password_verify($_POST['admin_password'], $admin['password'])) $error = 'Administrator password is incorrect.';
    else {
        try {
            $token = bin2hex(random_bytes(32));
            Database::query('INSERT INTO password_resets (resident_id, token_hash, password_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR)) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), password_hash = VALUES(password_hash), expires_at = VALUES(expires_at)', [$resident['id'], hash('sha256', $token), $resident['password']]);
            log_activity('admin', $admin['admin_id'], 'password_reset_issued', 'Issued reset link for resident ID ' . $resident['id']);
            $link = BASE_URL . '/reset-password.php?token=' . $token;
        } catch (PDOException $exception) {
            $error = 'Unable to issue a reset link. Check that the password-resets.sql migration has been imported.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Issue password reset - Barangay Tigbao</title>
<?php require __DIR__ . '/../views/partials/head-dependencies.php'; ?>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
</head>
<body><main class="container py-5" style="max-width:620px">
<div class="card p-4">
<h1 class="h4">Issue password reset</h1>
<p><?= h($resident['full_name']) ?> &middot; <?= h($resident['email']) ?></p>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($link): ?>
<div class="alert alert-success">Reset link created. Give it privately to the verified resident. It expires in one hour and works once. Any previous reset link has been replaced.</div>
<label for="reset-link" class="form-label">Private reset link</label>
<textarea id="reset-link" class="form-control mb-3" rows="4" readonly><?= h($link) ?></textarea>
<?php else: ?>
<form method="post">
<?= csrf_field() ?>
<div class="form-check mb-3"><input id="verified" name="identity_verified" value="1" type="checkbox" class="form-check-input" required><label for="verified" class="form-check-label">I verified this resident's identity in person against their account records.</label></div>
<label for="admin-password" class="form-label">Confirm your administrator password</label>
<input id="admin-password" name="admin_password" type="password" autocomplete="current-password" class="form-control mb-3" required>
<button class="btn btn-primary" type="submit">Generate reset link</button>
</form>
<?php endif; ?>
<a href="residents.php" class="mt-3">Back to residents</a>
</div></main>
<?php require __DIR__ . '/../views/partials/scripts.php'; ?>
</body></html>
