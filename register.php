<?php
require_once __DIR__ . '/app/bootstrap.php';
if (auth_resident()) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $savedFiles = [];
    try {
        if (!verify_csrf()) throw new InvalidArgumentException('Invalid request. Refresh this page and try again.');
        $registration = validate_registration($_POST);
        $details = $registration['details'];
        if (Database::count('SELECT COUNT(*) FROM residents WHERE email = ?', [$details['email']])) throw new InvalidArgumentException('This email is already registered.');
        if (empty($_FILES['valid_id']) || ($_FILES['valid_id']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) throw new InvalidArgumentException('Attach a valid ID for residency review.');
        $idUpload = upload_file($_FILES['valid_id'], 'resident-ids', ALLOWED_DOC_TYPES);
        if (!$idUpload['success']) throw new InvalidArgumentException('Valid ID: ' . $idUpload['message']);
        $savedFiles[] = ['resident-ids', $idUpload['filename']];
        $photo = null;
        if (isset($_FILES['profile_photo']) && ($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $photoUpload = upload_file($_FILES['profile_photo'], 'profile', ALLOWED_IMAGE_TYPES);
            if (!$photoUpload['success']) throw new InvalidArgumentException('Profile photo: ' . $photoUpload['message']);
            $photo = $photoUpload['filename'];
            $savedFiles[] = ['profile', $photo];
        }
        Database::transaction(function () use ($registration, $details, $idUpload, $photo): void {
            $id = Database::insert('INSERT INTO residents (full_name,email,phone,address,purok,password,profile_photo,is_active,is_verified) VALUES (?,?,?,?,?,?,?,0,0)', [$registration['full_name'], $details['email'], $details['phone'], 'Barangay Tigbao', $details['purok'], $registration['password'], $photo]);
            Database::query('INSERT INTO resident_applications (resident_id,details,valid_id) VALUES (?,?,?)', [$id, json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $idUpload['filename']]);
            log_activity('resident', $id, 'registration_submitted', 'Resident registration pending admin review');
        });
        if (is_ajax_request()) json_success('Application submitted. An administrator must verify your residency before you can sign in.', ['redirect' => 'login.php?pending=1']);
        header('Location: login.php?pending=1'); exit;
    } catch (Throwable $exception) {
        foreach ($savedFiles as [$directory, $filename]) delete_uploaded_file($directory, $filename);
        $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to submit your application. Please try again.';
        if (!($exception instanceof InvalidArgumentException)) error_log($exception->getMessage());
        if (is_ajax_request()) json_error($error);
    }
}
$barangay = get_setting('barangay_name', 'Barangay Tigbao');
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Resident Registration &ndash; Barangay Tigbao</title>
  <?php require __DIR__ . '/views/partials/head-dependencies.php'; ?>
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/pages/register.css') ?>">
</head>
<body class="registration-page">
<main class="container py-4 py-md-5">
  <header class="d-flex align-items-center gap-3 mb-4 registration-header">
    <a href="index.php"><img src="<?= barangay_logo_url() ?>" class="brand-logo" alt="Barangay Tigbao logo"></a>
    <div><h1 class="h4 fw-bold mb-1">Resident Registration</h1><p class="mb-0 small"><?= h($barangay) ?></p></div>
    <button class="theme-btn ms-auto" data-theme-toggle type="button" aria-label="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
  </header>
  <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4 p-lg-5">
    <div class="alert alert-info mb-4"><i class="bi bi-info-circle me-2" aria-hidden="true"></i>Note: Your account requires admin approval before you can log in. Barangay staff will review your details and valid ID to confirm your residency.</div>
    <p class="small text-muted">Fields marked * are required. Optional personal information may be left blank.</p>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?> Please select your attachments again before resubmitting.</div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data" data-auth-form="registration" data-loading-title="Submitting application" data-loading-message="Uploading your documents and saving your details..." data-success-title="Application submitted" data-default-redirect="login.php?pending=1" data-submit-text="Submitting...">
      <?= csrf_field() ?>
      <div class="row g-4">
        <?php foreach (registration_fields() as $key => [$label, $type, $required]): $value = is_string($_POST[$key] ?? '') ? ($_POST[$key] ?? '') : ''; ?>
          <div class="col-sm-6 col-lg-3">
            <label class="form-label small" for="reg-<?= $key ?>"><?= h($label) ?><?= $required ? ' <span class="text-danger">*</span>' : '' ?></label>
            <?php if (is_array($type)): ?>
              <select class="form-select" id="reg-<?= $key ?>" name="<?= $key ?>" <?= $required ? 'required' : '' ?>>
                <option value="">Select an option</option>
                <?php foreach ($type as $option): if ($option === '') continue; ?><option value="<?= h($option) ?>" <?= $value === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?>
              </select>
            <?php else: ?>
              <input class="form-control" type="<?= $type ?>" id="reg-<?= $key ?>" name="<?= $key ?>" value="<?= h($value) ?>" <?= $required ? 'required' : '' ?> maxlength="<?= $key === 'email' ? 150 : 200 ?>" <?= $type === 'number' ? 'min="' . ($key === 'family_members' ? '1' : '0') . '" max="130" step="1"' : '' ?> <?= $type === 'date' ? 'max="' . date('Y-m-d') . '"' : '' ?> <?= $key === 'phone' ? 'pattern="09[0-9]{9}" inputmode="tel"' : '' ?> <?= $key === 'address' ? 'placeholder="House / street, Barangay Tigbao"' : '' ?>>
            <?php endif; ?>
          </div>
          <?php if ($key === 'birthdate'): ?><div class="col-sm-6 col-lg-3"><label class="form-label small" for="reg-age">Age</label><input class="form-control" id="reg-age" readonly aria-describedby="age-help"><small class="form-text" id="age-help">Calculated from birthdate.</small></div><?php endif; ?>
        <?php endforeach; ?>
        <div class="col-sm-6 col-lg-3"><label class="form-label small" for="valid-id">Attach Valid ID <span class="text-danger">*</span></label><input class="form-control" type="file" id="valid-id" name="valid_id" accept=".pdf,.jpg,.jpeg,.png" required aria-describedby="id-help"><div class="form-text" id="id-help">PDF, JPG or PNG, max 5 MB. For admin review only.</div></div>
        <div class="col-sm-6 col-lg-3"><label class="form-label small" for="profile-photo">Profile Image (optional)</label><input class="form-control" type="file" id="profile-photo" name="profile_photo" accept="image/jpeg,image/png,image/webp" aria-describedby="profile-help"><div class="form-text" id="profile-help">JPG, PNG or WebP, max 5 MB.</div></div>
        <div class="col-sm-6 col-lg-3"><label class="form-label small" for="password">Password <span class="text-danger">*</span></label><input class="form-control" type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required placeholder="At least 8 characters"></div>
        <div class="col-sm-6 col-lg-3"><label class="form-label small" for="confirm-password">Confirm Password <span class="text-danger">*</span></label><input class="form-control" type="password" id="confirm-password" name="confirm_password" data-match-field="password" autocomplete="new-password" required></div>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="terms" name="terms" value="1" required <?= ($_POST['terms'] ?? '') === '1' ? 'checked' : '' ?>><label class="form-check-label small" for="terms">I agree to the <a href="#termsModal" data-bs-toggle="modal" data-bs-target="#termsModal">Terms of Service</a> and acknowledge the <a href="#privacyModal" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>.</label></div></div>
        <div class="col-12 d-flex flex-wrap align-items-center gap-3"><button type="submit" class="btn btn-primary px-4 py-2">Submit for Admin Review</button><a href="login.php">Already registered? Sign in</a></div>
      </div>
    </form>
  </div></div>
  <a class="d-inline-block mt-3 registration-back" href="index.php"><i class="bi bi-arrow-left me-1"></i>Back to Home</a>
</main>
<?php require __DIR__ . '/views/partials/registration-policies.php'; ?>
<?php $include_bootstrap = true; $include_alerts = true; $page_scripts = ['assets/js/features/auth.js', 'assets/js/pages/register.js']; require __DIR__ . '/views/partials/scripts.php'; ?>
</body></html>
