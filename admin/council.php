<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();
if (staff_role($admin) !== 'captain') { header('Location: dashboard.php'); exit; }
$members = council_members();
$error = '';
$slot = is_string($_GET['slot'] ?? null) ? $_GET['slot'] : 'captain';
if (!isset($members[$slot])) $slot = 'captain';
$official = $members[$slot];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPhoto = null;
    try {
        if (!verify_csrf()) throw new InvalidArgumentException('Invalid request. Refresh the page and try again.');
        $details = validate_council_member($_POST);
        $details['photo'] = isset($_POST['remove_photo']) ? '' : $official['photo'];
        $official = array_merge($official, $details);
        if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_file($_FILES['photo'], 'council', ALLOWED_IMAGE_TYPES);
            if (!$upload['success']) throw new InvalidArgumentException($upload['message']);
            $newPhoto = $upload['filename'];
            $details['photo'] = $newPhoto;
        }
        Database::transaction(function () use ($slot, $details, $admin): void {
            update_setting('council_' . $slot, json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            if ($slot === 'captain') update_setting('captain_name', $details['name']);
            log_activity('admin', (int) $admin['admin_id'], 'council_update', 'Updated council position: ' . $slot);
        });
        header('Location: council.php?slot=' . urlencode($slot) . '&saved=1');
        exit;
    } catch (Throwable $exception) {
        if ($newPhoto !== null) delete_uploaded_file('council', $newPhoto);
        $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to save this official. Please try again.';
        if (!($exception instanceof InvalidArgumentException)) error_log($exception->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Barangay Council &ndash; Admin</title>
  <?php require __DIR__ . '/../views/partials/head-dependencies.php'; ?>
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/pages/council.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>
<main class="main">
  <div class="topbar d-flex align-items-center justify-content-between">
    <button class="btn btn-sm d-md-none" type="button" data-sidebar-toggle aria-label="Open admin navigation"><i class="bi bi-list"></i></button>
    <h1 class="h6 fw-bold mb-0">Barangay Council</h1>
    <button class="theme-btn" data-theme-toggle type="button" aria-label="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
  </div>
  <div class="page">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
      <div><h2 class="h4 fw-bold">Manage council officials</h2><p class="text-muted mb-0">Select a position to edit its official. When a term ends, replace the name, portrait, and term dates, then save.</p></div>
      <a class="btn btn-outline-primary" href="../index.php#council">View public chart</a>
    </div>
    <?php if (isset($_GET['saved'])): ?><div class="alert alert-success" role="status">Official updated. The homepage chart now shows your changes.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
    <div class="row g-4">
      <div class="col-lg-5">
        <nav class="list-group" aria-label="Council positions">
          <?php foreach ($members as $key => $member): ?>
            <a class="list-group-item list-group-item-action <?= $key === $slot ? 'active' : '' ?>" href="?slot=<?= h($key) ?>" <?= $key === $slot ? 'aria-current="page"' : '' ?>>
              <span class="d-block fw-bold"><?= h($member['name']) ?></span>
              <small><?= h($member['role']) ?><?= str_starts_with($key, 'kagawad_') ? ' · Seat ' . substr($key, -1) : '' ?></small>
              <?php if ($status = council_term_status($member)): ?><span class="badge bg-warning text-dark ms-2"><?= h($status) ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>
      <div class="col-lg-7">
        <form method="POST" enctype="multipart/form-data" class="card border-0 shadow-sm rounded-4">
          <div class="card-body p-4">
            <?= csrf_field() ?>
            <h3 class="h5 fw-bold mb-3">Edit official</h3>
            <p class="small text-muted">Saving replaces the details for this chart position. Clear the old photo when changing officials, or upload a new portrait.</p>
            <?php foreach (['name' => 'Full name', 'role' => 'Position title', 'committee' => 'Committee / responsibilities'] as $field => $label): ?>
              <div class="mb-3"><label class="form-label" for="<?= $field ?>"><?= h($label) ?></label><input class="form-control" id="<?= $field ?>" name="<?= $field ?>" value="<?= h($official[$field]) ?>" maxlength="<?= ['name' => 120, 'role' => 100, 'committee' => 200][$field] ?>" <?= $field !== 'committee' ? 'required' : '' ?>></div>
            <?php endforeach; ?>
            <div class="row g-3 mb-3">
              <?php foreach (['term_start' => 'Term starts', 'term_end' => 'Term ends'] as $field => $label): ?>
                <div class="col-sm-6"><label class="form-label" for="<?= $field ?>"><?= h($label) ?></label><input class="form-control" type="date" id="<?= $field ?>" name="<?= $field ?>" value="<?= h($official[$field]) ?>"></div>
              <?php endforeach; ?>
              <p class="small text-muted mb-0">Dates are optional. Ended terms are labeled on the chart until you update the official.</p>
            </div>
            <?php if ($official['photo']): ?><img class="council-avatar mb-3" src="<?= asset_url('uploads/council/' . rawurlencode($official['photo'])) ?>" alt="Current portrait"><?php endif; ?>
            <div class="mb-3"><label class="form-label" for="photo">Portrait</label><input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help"><div id="photo-help" class="form-text">JPG, PNG, or WebP, up to 5 MB. Leave empty to keep the current portrait.</div></div>
            <div class="form-check mb-4"><input type="checkbox" class="form-check-input" id="remove-photo" name="remove_photo" value="1"><label class="form-check-label" for="remove-photo">Remove current portrait</label></div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-save me-2"></i>Save official</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../views/partials/scripts.php'; ?>
</body>
</html>
