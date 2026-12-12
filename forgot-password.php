<?php
require_once __DIR__ . '/app/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot password - Barangay Tigbao</title>
<?php require __DIR__ . '/views/partials/head-dependencies.php'; ?>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
</head>
<body>
<main class="container py-5" style="max-width:560px">
  <div class="card border-0 shadow-sm rounded-4 p-4">
    <h1 class="h4">Forgot your password?</h1>
    <p>Visit the barangay office during office hours and ask for an account password reset. Bring identification so staff can verify that the account belongs to you.</p>
    <p>After verification, an administrator will give you a private reset link. Open it within one hour to choose your new password. Never share your password with staff.</p>
    <dl>
      <dt>Office address</dt><dd><?= h(get_setting('address')) ?></dd>
      <dt>Office hours</dt><dd><?= h(get_setting('office_hours')) ?></dd>
      <dt>Contact number</dt><dd><?= h(get_setting('contact_number')) ?></dd>
    </dl>
    <a href="login.php" class="btn btn-primary">Back to sign in</a>
  </div>
</main>
<?php require __DIR__ . '/views/partials/scripts.php'; ?>
</body>
</html>
