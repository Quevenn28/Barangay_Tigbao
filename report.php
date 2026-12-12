<?php
require_once __DIR__ . '/app/bootstrap.php';
$resident = require_resident_auth();
$error = '';
$selected_category = sanitize($_POST['category'] ?? '');

$categories = issue_category_catalog();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verify_csrf()) {
    $error = 'Invalid request.';
  } else {
    $category = sanitize($_POST['category'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $latText=trim((string)($_POST['latitude'] ?? ''));
    $lngText=trim((string)($_POST['longitude'] ?? ''));
    $lat=$latText===''?null:filter_var($latText,FILTER_VALIDATE_FLOAT);
    $lng=$lngText===''?null:filter_var($lngText,FILTER_VALIDATE_FLOAT);

    if (!in_array($category, array_keys($categories), true)) {
      $error = 'Invalid category.';
    } elseif (empty($description) || strlen($description) < 20) {
      $error = 'Please provide a detailed description (min. 20 characters).';
    } elseif (empty($location)) {
      $error = 'Please specify the location.';
    } elseif (($lat===null)!==($lng===null) || $lat===false || $lng===false || ($lat!==null && ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180))) {
      $error = 'Invalid map coordinates. Use My Location again or remove the captured location and enter a landmark.';
    } else {
      $image = null;
      if (($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
        $up = upload_file($_FILES['image'], 'issues', ALLOWED_IMAGE_TYPES);
        if (!$up['success']) {
          $error = $up['message'];
        } elseif (@getimagesize($up['path'])===false) {
          delete_uploaded_file('issues',$up['filename']);
          $error='The photo could not be read. Choose a valid JPG, PNG or WebP image.';
        } else {
          $image = $up['filename'];
        }
      }
      if (!$error) {
        $tracking = generate_tracking('RPT');
        try {
          Database::transaction(function () use ($resident, $tracking, $category, $description, $location, $lat, $lng, $image): void {
            $id = Database::insert(
              "INSERT INTO issue_reports (resident_id, tracking_number, category, description, location, latitude, longitude, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
              [$resident['id'], $tracking, $category, $description, $location, $lat, $lng, $image]
            );
            create_notification(
              $resident['id'],
              'report_update',
              'Issue Report Submitted',
              "Your report ($tracking) has been submitted. We will acknowledge it within 24 hours.",
              $id,
              'report'
            );
            log_activity('resident', $resident['id'], 'issue_report', "Reported: $category");
          });
          header('Location: my-reports.php?success=1&tracking=' . urlencode($tracking));
          exit;
        } catch (Throwable $exception) {
          if ($image !== null) {
            delete_uploaded_file('issues', $image);
          }
          if (DEBUG_MODE) {
            error_log($exception->getMessage());
          }
          $error = 'Unable to submit your report right now. Please try again.';
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Report Issue – <?= h(APP_NAME) ?></title>
  <?php require __DIR__ . '/views/partials/head-dependencies.php'; ?>
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/pages/request.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/pages/report.css') ?>">
</head>

<body class="certificate-page report-page">
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="request-banner d-flex align-items-center gap-3 mb-4">
          <a href="dashboard.php" class="btn btn-sm btn-outline-secondary" style="border-radius:8px" aria-label="Back to dashboard"><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
          <a href="dashboard.php" class="brand-link d-flex align-items-center gap-2">
            <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao logo" class="brand-logo brand-logo-sm">
          </a>
          <div>
            <h4 class="fw-800 mb-0">Report a Community Issue</h4>
            <div class="text-muted small">Help improve our barangay</div>
          </div>
          <button class="theme-btn ms-auto" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
        </div>

        <?php if ($error): ?><div class="alert alert-danger border-0 rounded-3" data-swal-flash data-swal-type="error" data-swal-title="Unable to submit report" data-swal-message="<?= h($error) ?>"><i class="bi bi-exclamation-circle me-2"></i><?= h($error) ?></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="request-form report-form" data-issue-report-form>
          <?= csrf_field() ?>

          <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
              <fieldset class="border-0 p-0 m-0">
              <legend class="fw-700 mb-3 fs-6">Step 1: Select Issue Category</legend>
              <div class="row g-3">
                <?php foreach ($categories as $key => $cat): ?>
                  <div class="col-md-6 col-lg-4">
                    <input
                      type="radio"
                      class="btn-check cert-input"
                      name="category"
                      id="category_<?= h($key) ?>"
                      value="<?= h($key) ?>"
                      autocomplete="off"
                      <?= $selected_category === $key ? 'checked' : '' ?>
                      required
                    >
                    <label class="cert-card" for="category_<?= h($key) ?>">
                      <div class="cert-icon" style="background:<?= h($cat['color']) ?>18;color:<?= h($cat['color']) ?>"><i class="bi <?= h($cat['icon']) ?>" aria-hidden="true"></i></div>
                      <div class="cert-title"><?= h($cat['label']) ?></div>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
              </fieldset>
            </div>
          </div>

          <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
              <h6 class="fw-700 mb-3">Step 2: Issue Details</h6>
              <div class="mb-3">
                <label class="form-label fw-600">Description <span class="text-danger">*</span></label>
                <textarea name="description" class="form-control" rows="4" placeholder="Describe the issue in detail. Include when it started, how it affects the community, etc. (minimum 20 characters)" required><?= h($_POST['description'] ?? '') ?></textarea>
                <div class="form-text text-end" id="char_count">0 characters</div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600">Location <span class="text-danger">*</span></label>
                <input type="text" name="location" class="form-control" placeholder="e.g. Near the basketball court at Purok 3" value="<?= h($_POST['location'] ?? '') ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600">Photo Evidence <span class="text-muted small fw-400">(Optional – JPG, PNG, WebP, max 5MB)</span></label>
                <label class="img-preview d-block" id="img_drop" for="img_input" tabindex="0" data-image-picker aria-controls="img_input">
                  <img id="img_preview_el" src="" alt="Selected issue preview" style="max-height:160px;border-radius:8px;display:none;margin-bottom:0.5rem">
                  <div id="img_placeholder"><i class="bi bi-camera" style="font-size:2rem;color:#94a3b8;display:block;margin-bottom:0.5rem"></i>
                    <div class="text-muted small">Click to upload photo</div>
                  </div>
                </label>
                <input type="file" name="image" id="img_input" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" class="form-control mt-2" aria-label="Photo evidence" aria-describedby="image_status">
                <div id="image_status" class="small mt-2" role="status" aria-live="polite">Choose a JPG, PNG or WebP photo, up to 5 MB.</div>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-2" data-image-remove hidden>Remove photo</button>
              </div>
              <input type="hidden" name="latitude" id="lat_input" value="<?= h($_POST['latitude'] ?? '') ?>">
              <input type="hidden" name="longitude" id="lng_input" value="<?= h($_POST['longitude'] ?? '') ?>">
              <button type="button" class="btn btn-sm btn-outline-secondary" style="border-radius:8px" data-location-action><i class="bi bi-geo-alt me-1"></i>Use My Location</button>
              <button type="button" class="btn btn-sm btn-outline-secondary" data-location-clear>Remove captured location</button>
              <div id="loc_status" class="small text-muted mt-2" role="status" aria-live="polite"></div>
              <p class="form-text">Allow location access when asked. On a phone, use the HTTPS site address; a local-network HTTP address cannot request GPS. You can always type the issue's address or landmark instead.</p>
            </div>
          </div>

          <div class="alert alert-warning border-0 rounded-3 mb-4">
            <i class="bi bi-info-circle me-2"></i><small>Reports are reviewed by barangay officials. For emergencies, please call <strong><?= h(get_setting('contact_number')) ?></strong> or dial <strong>911</strong>.</small>
          </div>

          <button type="submit" class="btn btn-submit btn-lg w-100 py-2"><i class="bi bi-send me-2"></i>Submit Issue Report</button>
        </form>
      </div>
    </div>
  </main>
  <?php
  $include_alerts = true;
  $page_scripts = [];
  require __DIR__ . '/views/partials/scripts.php';
  ?>
  <script src="assets/js/pages/report.js?v=<?= (int)filemtime(__DIR__.'/assets/js/pages/report.js') ?>"></script>
</body>

</html>
