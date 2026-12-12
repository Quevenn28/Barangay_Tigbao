<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();
if (staff_role($admin) !== 'captain') { http_response_code(403); exit('Administrator access required.'); }
$error = '';
$id = max(0, (int) ($_GET['id'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verify_csrf()) throw new InvalidArgumentException('Invalid request. Refresh the page and try again.');
        $decision = $_POST['decision'] ?? '';
        $notes = $_POST['notes'] ?? '';
        if (!is_string($decision) || !is_string($notes)) throw new InvalidArgumentException('Invalid review details.');
        if ($decision === 'approved' && ($_POST['identity_reviewed'] ?? '') !== '1') throw new InvalidArgumentException('Review the valid ID and authoritative residency evidence before approval.');
        review_resident_application($id, $decision, trim($notes), $admin, sanitize($_POST['master_code'] ?? '') ?: null);
        header('Location: resident-applications.php?id=' . $id . '&status=' . $decision . '&saved=1'); exit;
    } catch (Throwable $exception) {
        $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to save the review. Please try again.';
        if (!($exception instanceof InvalidArgumentException)) error_log($exception->getMessage());
    }
}
$status = $_GET['status'] ?? 'pending';
if (!in_array($status, ['pending', 'approved', 'rejected'], true)) $status = 'pending';
$paged = Database::paginate('SELECT a.resident_id, a.status, a.submitted_at, r.full_name, r.purok FROM resident_applications a JOIN residents r ON r.id = a.resident_id WHERE a.status = ? ORDER BY a.submitted_at ASC', [$status], max(1, (int) ($_GET['page'] ?? 1)));
$application = $id ? Database::fetchOne('SELECT a.*, r.full_name, r.profile_photo, u.fullname AS reviewer FROM resident_applications a JOIN residents r ON r.id = a.resident_id LEFT JOIN admin_users u ON u.admin_id = a.reviewed_by WHERE a.resident_id = ?', [$id]) : null;
$details = $application ? json_decode($application['details'], true) : [];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Registration Reviews &ndash; Admin</title>
  <?php require __DIR__ . '/../views/partials/head-dependencies.php'; ?>
  <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>"><link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>
<main class="main">
  <div class="topbar d-flex align-items-center gap-3"><button class="btn btn-sm d-md-none" type="button" data-sidebar-toggle aria-label="Open navigation"><i class="bi bi-list"></i></button><h1 class="h6 fw-bold mb-0">Resident Registration Reviews</h1><button class="theme-btn ms-auto" data-theme-toggle type="button" aria-label="Toggle dark mode"><i class="bi bi-moon-fill"></i></button></div>
  <div class="page">
    <h2 class="h4 fw-bold">Verify barangay residency</h2><p class="text-muted">Review the applicant's details and valid ID against barangay records before approving access.</p>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
    <?php if (isset($_GET['saved'])): ?><div class="alert alert-success" role="status">Review saved. Approved residents can now sign in; rejected applications remain blocked.</div><?php endif; ?>
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Application status">
      <?php foreach (['pending', 'approved', 'rejected'] as $filter): ?><a href="?status=<?= $filter ?>" class="btn <?= $status === $filter ? 'btn-primary' : 'btn-outline-secondary' ?>" <?= $status === $filter ? 'aria-current="page"' : '' ?>><?= ucfirst($filter) ?></a><?php endforeach; ?>
    </nav>
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="list-group">
          <?php foreach ($paged['data'] as $row): ?><a class="list-group-item list-group-item-action <?= $id === (int) $row['resident_id'] ? 'active' : '' ?>" href="?<?= h(http_build_query(['id' => $row['resident_id'], 'status' => $status, 'page' => $paged['page']])) ?>"><strong class="d-block"><?= h($row['full_name']) ?></strong><small><?= h($row['purok']) ?> &middot; <?= h(format_date($row['submitted_at'])) ?></small></a><?php endforeach; ?>
          <?php if (!$paged['data']): ?><div class="list-group-item text-muted">No <?= h($status) ?> applications.</div><?php endif; ?>
        </div>
        <?php if ($paged['last_page'] > 1): ?><nav class="d-flex flex-wrap gap-2 mt-3" aria-label="Application pages"><?php for ($p = 1; $p <= $paged['last_page']; $p++): ?><a class="btn btn-sm btn-outline-secondary" href="?status=<?= h($status) ?>&amp;page=<?= $p ?>"><?= $p ?></a><?php endfor; ?></nav><?php endif; ?>
      </div>
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm"><div class="card-body p-4">
          <?php if ($application): ?>
            <div class="d-flex align-items-center gap-3 mb-4">
              <?php if ($application['profile_photo']): ?><img src="<?= h(resident_photo_url($application)) ?>" width="72" height="72" class="rounded-circle object-fit-cover" alt="Applicant profile photo"><?php endif; ?>
              <div><h3 class="h5 fw-bold mb-1"><?= h($application['full_name']) ?></h3><span class="badge <?= $application['status'] === 'approved' ? 'bg-success' : ($application['status'] === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?>"><?= h(ucfirst($application['status'])) ?></span></div>
            </div>
            <dl class="row g-3">
              <?php foreach (registration_fields() as $key => [$label]): ?><div class="col-sm-6"><dt class="small text-muted"><?= h($label) ?></dt><dd class="mb-0 text-break"><?= h($details[$key] ?? '') ?: 'Not provided' ?></dd></div><?php endforeach; ?>
            </dl>
            <a class="btn btn-outline-primary my-3" href="resident-id.php?id=<?= $id ?>" target="_blank" rel="noopener">View Valid ID <i class="bi bi-box-arrow-up-right ms-1"></i></a>
            <?php if ($application['status'] === 'pending'): ?>
              <form method="POST" class="border-top pt-3">
                <?= csrf_field() ?>
                <label class="form-label" for="notes">Review notes / rejection reason</label><textarea class="form-control mb-3" id="notes" name="notes" maxlength="2000" rows="3" aria-describedby="notes-help"><?= h(is_string($_POST['notes'] ?? '') ? ($_POST['notes'] ?? '') : '') ?></textarea>
                <label class="form-label">Existing masterlist resident ID (leave blank only for a new resident)<input name="master_code" class="form-control" maxlength="40"></label>
                <label class="d-block my-3"><input type="checkbox" name="identity_reviewed" value="1"> I checked the applicant’s ID and authoritative residency evidence. A name/date match alone is insufficient.</label>
                <p id="notes-help" class="small text-muted">A reason is required when rejecting. Existing resident records are linked only after this identity review.</p>
                <div class="d-flex flex-wrap gap-2"><button class="btn btn-success" name="decision" value="approved">Approve Residency</button><button class="btn btn-outline-danger" name="decision" value="rejected">Reject Application</button></div>
              </form>
            <?php else: ?>
              <div class="border-top pt-3"><p class="small text-muted">Reviewed by <?= h($application['reviewer'] ?? 'Administrator') ?> on <?= h(format_datetime($application['reviewed_at'])) ?>.</p><p class="text-break"><?= nl2br(h($application['review_notes'] ?? '')) ?></p></div>
            <?php endif; ?>
          <?php else: ?><p class="text-muted mb-0">Select an application to review its details and attached ID.</p><?php endif; ?>
        </div></div>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../views/partials/scripts.php'; ?>
</body></html>
