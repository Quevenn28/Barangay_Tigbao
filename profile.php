<?php
require_once __DIR__ . '/app/bootstrap.php';
$resident = require_resident_auth();
$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verify_csrf()) {
    $error = 'Invalid request.';
  } else {
    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'update_profile') {
      $full_name = sanitize($_POST['full_name'] ?? '');
      $phone     = sanitize($_POST['phone'] ?? '');
      $address   = sanitize($_POST['address'] ?? '');
      $purok     = sanitize($_POST['purok'] ?? '');
      if (empty($full_name) || empty($phone) || empty($address) || empty($purok)) {
        $error = 'All fields are required.';
      } else {
        Database::query(
          "UPDATE residents SET full_name=?, phone=?, address=?, purok=? WHERE id=?",
          [$full_name, $phone, $address, $purok, $resident['id']]
        );
        log_activity('resident', $resident['id'], 'profile_update', 'Updated profile info');
        $success = 'Profile updated successfully.';
        $resident = auth_resident(); // Refresh
      }
    }

    if ($action === 'update_photo') {
      if (empty($_FILES['profile_photo']['name'])) {
        $error = 'Please choose a profile photo.';
      } else {
        $up = upload_file($_FILES['profile_photo'], 'profile', ALLOWED_IMAGE_TYPES);
        if (!$up['success']) {
          $error = $up['message'];
        } else {
          Database::query("UPDATE residents SET profile_photo=? WHERE id=?", [$up['filename'], $resident['id']]);
          log_activity('resident', $resident['id'], 'profile_photo_update', 'Updated profile photo');
          $success = 'Profile photo updated successfully.';
          $resident = auth_resident();
        }
      }
    }

    if ($action === 'remove_photo') {
      Database::query("UPDATE residents SET profile_photo=NULL WHERE id=?", [$resident['id']]);
      log_activity('resident', $resident['id'], 'profile_photo_remove', 'Removed profile photo');
      $success = 'Profile photo removed successfully.';
      $resident = auth_resident();
    }

    if ($action === 'change_password') {
      $current  = $_POST['current_password'] ?? '';
      $new_pw   = $_POST['new_password'] ?? '';
      $confirm  = $_POST['confirm_password'] ?? '';
      if (!password_verify($current, $resident['password'])) {
        $error = 'Current password is incorrect.';
      } elseif (strlen($new_pw) < 8) {
        $error = 'New password must be at least 8 characters.';
      } elseif ($new_pw !== $confirm) {
        $error = 'New passwords do not match.';
      } else {
        $hashed = password_hash($new_pw, PASSWORD_BCRYPT);
        Database::query("UPDATE residents SET password=? WHERE id=?", [$hashed, $resident['id']]);
        $_SESSION['resident_password_version'] = hash('sha256', $hashed);
        log_activity('resident', $resident['id'], 'password_change', 'Changed password');
        $success = 'Password changed successfully.';
      }
    }
  }
}

$total_certs   = Database::count("SELECT COUNT(*) FROM certificate_requests WHERE resident_id=?", [$resident['id']]);
$total_reports = Database::count("SELECT COUNT(*) FROM issue_reports WHERE resident_id=?", [$resident['id']]);
$photo_url = resident_photo_url($resident);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile – Barangay Tigbao</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;
      background: #f8faff;
      color: #0f172a;
    }

    .sidebar {
      width: 240px;
      background: #fff;
      border-right: 1px solid #e2e8f0;
      min-height: 100vh;
      position: fixed;
      top: 0;
      left: 0;
      z-index: 100;
    }

    .main-content {
      margin-left: 240px;
    }

    .topbar {
      background: #fff;
      border-bottom: 1px solid #e2e8f0;
      padding: .85rem 1.5rem;
      position: sticky;
      top: 0;
      z-index: 99;
    }

    .page {
      padding: 1.5rem;
    }

    .profile-hero {
      background: linear-gradient(135deg, #111111, #1f8a37, #43bd4b);
      border-radius: 16px;
      padding: 2rem;
      color: white;
      margin-bottom: 1.5rem;
      position: relative;
      overflow: hidden;
    }

    .profile-hero::before {
      content: '';
      position: absolute;
      right: -30px;
      top: -30px;
      width: 160px;
      height: 160px;
      border-radius: 50%;
      background: rgba(255, 255, 255, .08);
    }

    .avatar-lg {
      width: 72px;
      height: 72px;
      border-radius: 18px;
      background: rgba(255, 255, 255, .2);
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.75rem;
      font-weight: 800;
      border: 3px solid rgba(255, 255, 255, .3);
      object-fit: cover;
      flex-shrink: 0;
    }

    .profile-photo-preview {
      width: 104px;
      height: 104px;
      border-radius: 22px;
      object-fit: cover;
      background: var(--primary-light);
      border: 2px solid var(--border);
      color: var(--primary-dark);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      font-weight: 800;
    }

    .form-card {
      background: #fff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      padding: 1.5rem;
      margin-bottom: 1rem;
    }

    .form-control,
    .form-select {
      border-radius: 9px;
      border: 1.5px solid #e2e8f0;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: #1f8a37;
      box-shadow: 0 0 0 3px rgba(67, 189, 75, .14);
    }

    @media(max-width:768px) {
      .sidebar {
        transform: translateX(-100%)
      }

      .main-content {
        margin-left: 0
      }
    }
  </style>
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/layouts/resident.css') ?>">
</head>

<body>
  <?php require __DIR__ . '/views/partials/resident-sidebar.php'; ?>

  <div class="main-content">
    <div class="topbar">
      <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open resident navigation"><i class="bi bi-list"></i></button>
      <div class="d-flex align-items-center justify-content-between">
        <h6 class="fw-700 mb-0"><i class="bi bi-person-circle me-2" style="color:var(--primary-dark)"></i>My Profile</h6>
        <button class="theme-btn" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
      </div>
    </div>
    <div class="page">
      <?php if ($success): ?><div class="alert alert-success border-0 rounded-3 mb-3" data-swal-flash data-swal-type="success" data-swal-title="Profile saved" data-swal-message="<?= h($success) ?>"><i class="bi bi-check-circle me-2"></i><?= h($success) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger border-0 rounded-3 mb-3" data-swal-flash data-swal-type="error" data-swal-title="Unable to save profile" data-swal-message="<?= h($error) ?>"><i class="bi bi-exclamation-circle me-2"></i><?= h($error) ?></div><?php endif; ?>

      <!-- HERO -->
      <div class="profile-hero">
        <div class="d-flex align-items-center gap-3 position-relative">
          <?php if ($photo_url): ?>
            <img src="<?= h($photo_url) ?>" alt="<?= h($resident['full_name']) ?> profile photo" class="avatar-lg">
          <?php else: ?>
            <div class="avatar-lg"><?= strtoupper(substr($resident['full_name'], 0, 1)) ?></div>
          <?php endif; ?>
          <div>
            <h4 class="fw-800 mb-1"><?= h($resident['full_name']) ?></h4>
            <div style="opacity:.85;font-size:.9rem"><i class="bi bi-envelope me-1"></i><?= h($resident['email']) ?></div>
            <div style="opacity:.85;font-size:.9rem"><i class="bi bi-geo-alt me-1"></i><?= h($resident['purok']) ?></div>
          </div>
          <div class="ms-auto d-none d-md-flex gap-3">
            <div class="text-center">
              <div style="font-size:1.75rem;font-weight:800"><?= $total_certs ?></div>
              <div style="font-size:.8rem;opacity:.8">Requests</div>
            </div>
            <div class="text-center">
              <div style="font-size:1.75rem;font-weight:800"><?= $total_reports ?></div>
              <div style="font-size:.8rem;opacity:.8">Reports</div>
            </div>
            <div class="text-center">
              <div style="font-size:.85rem;font-weight:700;background:rgba(255,255,255,.15);border-radius:8px;padding:4px 10px"><?= format_date($resident['created_at']) ?></div>
              <div style="font-size:.78rem;opacity:.8">Member since</div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <!-- EDIT PROFILE -->
        <div class="col-lg-7">
          <div class="form-card">
            <h6 class="fw-700 mb-3"><i class="bi bi-person me-2" style="color:var(--primary-dark)"></i>Personal Information</h6>
            <form method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_profile">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label fw-600 small">Full Name</label>
                  <input type="text" name="full_name" class="form-control" value="<?= h($resident['full_name']) ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600 small">Email <span class="text-muted">(cannot change)</span></label>
                  <input type="email" class="form-control" value="<?= h($resident['email']) ?>" disabled style="background:#f8faff">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600 small">Phone Number</label>
                  <input type="tel" name="phone" class="form-control" value="<?= h($resident['phone']) ?>" required>
                </div>
                <div class="col-md-8">
                  <label class="form-label fw-600 small">Home Address</label>
                  <input type="text" name="address" class="form-control" value="<?= h($resident['address']) ?>" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-600 small">Purok</label>
                  <select name="purok" class="form-select" required>
                    <?php for ($i = 1; $i <= 10; $i++): ?>
                      <option value="Purok <?= $i ?>" <?= $resident['purok'] === "Purok $i" ? 'selected' : '' ?>>Purok <?= $i ?></option>
                    <?php endfor; ?>
                  </select>
                </div>
                <div class="col-12">
                  <button type="submit" class="btn btn-primary" style="border-radius:10px;font-weight:700">
                    <i class="bi bi-save me-2"></i>Save Changes
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- CHANGE PASSWORD -->
        <div class="col-lg-5">
          <div class="form-card">
            <h6 class="fw-700 mb-3"><i class="bi bi-camera me-2" style="color:var(--primary-dark)"></i>Profile Photo</h6>
            <div class="d-flex align-items-center gap-3 mb-3">
              <?php if ($photo_url): ?>
                <img src="<?= h($photo_url) ?>" alt="<?= h($resident['full_name']) ?> profile photo" class="profile-photo-preview">
              <?php else: ?>
                <div class="profile-photo-preview"><?= strtoupper(substr($resident['full_name'], 0, 1)) ?></div>
              <?php endif; ?>
              <div class="small text-muted">Upload a JPG, PNG, or WebP image up to 5MB.</div>
            </div>
            <form method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-2">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_photo">
              <input type="file" name="profile_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
              <button type="submit" class="btn btn-primary w-100" style="border-radius:10px;font-weight:700">
                <i class="bi bi-upload me-2"></i>Upload Photo
              </button>
            </form>
            <?php if ($photo_url): ?>
              <form method="POST" class="mt-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove_photo">
                <button type="submit" class="btn btn-outline-secondary w-100" style="border-radius:10px;font-weight:700">
                  <i class="bi bi-x-circle me-2"></i>Remove Photo
                </button>
              </form>
            <?php endif; ?>
          </div>

          <div class="form-card">
            <h6 class="fw-700 mb-3"><i class="bi bi-shield-lock me-2" style="color:#dc2626"></i>Change Password</h6>
            <form method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="change_password">
              <div class="mb-3">
                <label class="form-label fw-600 small">Current Password</label>
                <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600 small">New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="Min. 8 characters" required>
              </div>
              <div class="mb-4">
                <label class="form-label fw-600 small">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
              </div>
              <button type="submit" class="btn btn-outline-danger w-100" style="border-radius:10px;font-weight:700">
                <i class="bi bi-key me-2"></i>Change Password
              </button>
            </form>
          </div>

          <!-- ACCOUNT INFO -->
          <div class="form-card">
            <h6 class="fw-700 mb-3"><i class="bi bi-info-circle me-2" style="color:#d97706"></i>Account Info</h6>
            <div class="d-flex flex-column gap-2" style="font-size:.875rem">
              <div class="d-flex justify-content-between">
                <span class="text-muted">Status</span>
                <span class="fw-600 text-success"><i class="bi bi-check-circle me-1"></i>Active</span>
              </div>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Verified</span>
                <span class="fw-600 <?= $resident['is_verified'] ? 'text-success' : 'text-warning' ?>">
                  <?= $resident['is_verified'] ? '<i class="bi bi-patch-check me-1"></i>Verified' : '<i class="bi bi-clock me-1"></i>Pending' ?>
                </span>
              </div>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Member Since</span>
                <span class="fw-600"><?= format_date($resident['created_at']) ?></span>
              </div>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Total Certificates</span>
                <span class="fw-600"><?= $total_certs ?></span>
              </div>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Reports Filed</span>
                <span class="fw-600"><?= $total_reports ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php
  $include_alerts = true;
  require __DIR__ . '/views/partials/scripts.php';
  ?>
</body>

</html>
