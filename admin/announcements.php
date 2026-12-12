<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();

// Only edit selection is read from the URL; every mutation requires POST + CSRF.
$action = sanitize($_GET['action'] ?? '');
$edit_id = $action === 'edit' ? max(0, (int) ($_GET['id'] ?? 0)) : 0;
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error_msg = 'Invalid request.'; }
    else {
        $post_action = sanitize($_POST['post_action'] ?? '');
        $posted_id = max(0, (int)($_POST['announcement_id'] ?? 0));
        $title = sanitize($_POST['title'] ?? '');
        $content = sanitize($_POST['content'] ?? '');
        $category = sanitize($_POST['category'] ?? 'general');
        $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;
        $is_published = isset($_POST['is_published']) ? 1 : 0;

        if (empty($title) || empty($content)) {
            $error_msg = 'Title and content are required.';
        } else {
            $image = null;
            if (!empty($_FILES['image']['name'])) {
                $up = upload_file($_FILES['image'], 'announcements', ALLOWED_IMAGE_TYPES);
                if (!$up['success']) { $error_msg = $up['message']; }
                else { $image = $up['filename']; }
            }
            if (!$error_msg) {
                if ($post_action === 'create') {
                    Database::insert("INSERT INTO announcements (title, content, category, image, posted_by, is_pinned, is_published) VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [$title, $content, $category, $image, $admin['admin_id'], $is_pinned, $is_published]);
                    $success_msg = 'Announcement posted successfully.';
                    log_activity('admin', $admin['admin_id'], 'create_announcement', "Posted: $title");
                } elseif ($post_action === 'edit' && $posted_id) {
                    $sql = "UPDATE announcements SET title=?, content=?, category=?, is_pinned=?, is_published=?";
                    $params = [$title, $content, $category, $is_pinned, $is_published];
                    if ($image) {
                        $sql .= ", image=?";
                        $params[] = $image;
                    }
                    $sql .= " WHERE announcement_id=?";
                    $params[] = $posted_id;
                    Database::query($sql, $params);
                    $success_msg = 'Announcement updated.';
                }
                $action = '';
            }
        }
    }
}

// Delete and pin changes are POST-only and protected against cross-site requests.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['post_action'] ?? '', ['delete', 'pin'], true)) {
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Invalid request.');
    }
    $post_action = (string) $_POST['post_action'];
    $posted_id = max(0, (int) ($_POST['announcement_id'] ?? 0));
    if ($posted_id > 0) {
        if ($post_action === 'delete') {
            Database::query('DELETE FROM announcements WHERE announcement_id = ?', [$posted_id]);
            header('Location: announcements.php?deleted=1');
        } else {
            Database::query('UPDATE announcements SET is_pinned = NOT is_pinned WHERE announcement_id = ?', [$posted_id]);
            header('Location: announcements.php');
        }
        exit;
    }
    http_response_code(400);
    exit('Invalid announcement.');
}

$edit_data = ($action === 'edit' && $edit_id) ? Database::fetchOne("SELECT * FROM announcements WHERE announcement_id = ?", [$edit_id]) : null;
$announcements = Database::fetchAll("SELECT a.*, au.fullname as author FROM announcements a JOIN admin_users au ON a.posted_by = au.admin_id ORDER BY a.is_pinned DESC, a.created_at DESC");
$categories = ['general','event','notice','emergency','health','safety'];
$cat_colors = ['general'=>'#1f8a37','event'=>'#43bd4b','notice'=>'#d97706','emergency'=>'#dc2626','health'=>'#7c3aed','safety'=>'#0891b2'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Announcements – Admin</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--primary:#43bd4b;--bg:#f6faf4;--surface:#fff;--border:#dce8d7;--text:#111111;--muted:#66715f;--sidebar-w:260px;}
body{font-family:'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;background:var(--bg);color:var(--text);}
.admin-sidebar{width:var(--sidebar-w);background:#0f172a;min-height:100vh;position:fixed;top:0;left:0;z-index:200;display:flex;flex-direction:column;}
.sidebar-brand{padding:1.25rem;border-bottom:1px solid #1e293b;display:flex;align-items:center;gap:10px;}
.brand-icon{width:36px;height:36px;background:var(--primary);border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;}
.brand-name{font-weight:800;font-size:1rem;color:white;}
.admin-nav{flex:1;padding:.5rem;}
.nav-sec{padding:.75rem 1rem .25rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#475569;}
.nav-link-item{display:flex;align-items:center;gap:10px;padding:.6rem .75rem;border-radius:10px;color:#94a3b8;text-decoration:none;font-weight:500;font-size:.875rem;transition:all .2s;margin-bottom:2px;}
.nav-link-item:hover,.nav-link-item.active{background:#1e293b;color:white;}
.nav-link-item i{font-size:1rem;width:20px;text-align:center;}
.main{margin-left:var(--sidebar-w);min-height:100vh;}
.topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:.8rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
.page{padding:1.75rem;}
.form-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:1.5rem;margin-bottom:1.5rem;}
.form-control,.form-select{border-radius:9px;border:1.5px solid var(--border);}
.form-control:focus,.form-select:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(67,189,75,.14);}
.ann-card{background:var(--surface);border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:.75rem;transition:all .2s;}
.ann-card:hover{border-color:var(--primary);transform:translateY(-1px);}
.cat-badge{border-radius:100px;padding:3px 10px;font-size:.73rem;font-weight:700;}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/layouts/admin.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../views/partials/admin-sidebar.php'; ?>

<div class="main">
  <div class="topbar">
    <button class="btn btn-sm d-md-none me-2" type="button" data-sidebar-toggle aria-label="Open admin navigation"><i class="bi bi-list"></i></button>
    <h6 class="fw-700 mb-0"><i class="bi bi-megaphone me-2" style="color:var(--primary)"></i>Announcements</h6>
    <div class="d-flex align-items-center gap-2">
      <button class="theme-btn" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
      <button class="btn btn-primary btn-sm" style="border-radius:9px" onclick="document.getElementById('formSection').scrollIntoView({behavior:'smooth'})">
        <i class="bi bi-plus-circle me-1"></i>New Announcement
      </button>
    </div>
  </div>

  <div class="page">
    <?php if (!empty($_GET['deleted'])): ?><div class="alert alert-success border-0 rounded-3 mb-3" data-swal-flash data-swal-type="success" data-swal-title="Deleted" data-swal-message="Announcement deleted."><i class="bi bi-check-circle me-2"></i>Announcement deleted.</div><?php endif; ?>
    <?php if ($success_msg): ?><div class="alert alert-success border-0 rounded-3 mb-3" data-swal-flash data-swal-type="success" data-swal-title="Saved" data-swal-message="<?= h($success_msg) ?>"><i class="bi bi-check-circle me-2"></i><?= h($success_msg) ?></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="alert alert-danger border-0 rounded-3 mb-3" data-swal-flash data-swal-type="error" data-swal-title="Unable to save" data-swal-message="<?= h($error_msg) ?>"><i class="bi bi-exclamation-circle me-2"></i><?= h($error_msg) ?></div><?php endif; ?>

    <div class="row g-4">
      <!-- LIST -->
      <div class="col-lg-7">
        <h6 class="fw-700 mb-3">All Announcements (<?= count($announcements) ?>)</h6>
        <?php if (empty($announcements)): ?>
          <div class="text-center py-5 text-muted" style="background:var(--surface);border:1px solid var(--border);border-radius:14px"><i class="bi bi-megaphone d-block mb-2" style="font-size:2rem;opacity:.3"></i>No announcements yet.</div>
        <?php endif; ?>
        <?php foreach ($announcements as $ann): $cc = $cat_colors[$ann['category']] ?? '#64748b'; ?>
          <div class="ann-card">
            <?php if ($ann['image']): ?>
              <img src="../uploads/announcements/<?= h($ann['image']) ?>" class="w-100" style="height:120px;object-fit:cover" alt="">
            <?php endif; ?>
            <div class="p-3">
              <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                  <?php if ($ann['is_pinned']): ?><i class="bi bi-pin-angle-fill text-danger" style="font-size:.9rem"></i><?php endif; ?>
                  <span class="cat-badge" style="background:<?= $cc ?>18;color:<?= $cc ?>"><?= h(ucfirst($ann['category'])) ?></span>
                  <?php if (!$ann['is_published']): ?><span class="cat-badge" style="background:#f1f5f9;color:#64748b">Draft</span><?php endif; ?>
                  <small class="text-muted"><?= format_date($ann['created_at']) ?></small>
                </div>
                <div class="d-flex gap-1 flex-shrink-0">
                  <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="post_action" value="pin"><input type="hidden" name="announcement_id" value="<?= (int)$ann['announcement_id'] ?>"><button class="btn btn-sm btn-outline-secondary" style="border-radius:7px;padding:3px 8px" title="<?= $ann['is_pinned']?'Unpin':'Pin' ?>"><i class="bi bi-pin<?= $ann['is_pinned']?'-angle-fill':'' ?>"></i></button></form>
                  <a href="?action=edit&id=<?= $ann['announcement_id'] ?>" class="btn btn-sm btn-outline-primary" style="border-radius:7px;padding:3px 8px"><i class="bi bi-pencil"></i></a>
                  <form method="POST" class="d-inline" data-swal-confirm data-swal-title="Delete announcement?" data-swal-text="This announcement will be removed permanently." data-swal-confirm-text="Yes, delete it"><?= csrf_field() ?><input type="hidden" name="post_action" value="delete"><input type="hidden" name="announcement_id" value="<?= (int)$ann['announcement_id'] ?>"><button class="btn btn-sm btn-outline-danger" style="border-radius:7px;padding:3px 8px"><i class="bi bi-trash"></i></button></form>
                </div>
              </div>
              <div class="fw-700 mb-1" style="font-size:.92rem"><?= h($ann['title']) ?></div>
              <div style="font-size:.82rem;color:var(--muted)"><?= h(substr($ann['content'],0,120)) ?>…</div>
              <div style="font-size:.75rem;color:var(--muted);margin-top:.5rem">By <?= h($ann['author']) ?> · <?= number_format($ann['views']) ?> views</div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- FORM -->
      <div class="col-lg-5" id="formSection">
        <div class="form-card sticky-top" style="top:80px">
          <h6 class="fw-700 mb-3"><?= $edit_data ? 'Edit Announcement' : 'Post New Announcement' ?></h6>
          <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="post_action" value="<?= $edit_data ? 'edit' : 'create' ?>">
            <?php if ($edit_data): ?><input type="hidden" name="announcement_id" value="<?= (int)$edit_data['announcement_id'] ?>"><?php endif; ?>
            <div class="mb-3">
              <label class="form-label fw-600 small">Title <span class="text-danger">*</span></label>
              <input type="text" name="title" class="form-control" value="<?= h($edit_data['title'] ?? $_POST['title'] ?? '') ?>" placeholder="Announcement title" required>
            </div>
            <div class="mb-3">
              <label class="form-label fw-600 small">Content <span class="text-danger">*</span></label>
              <textarea name="content" class="form-control" rows="5" placeholder="Write announcement content..." required><?= h($edit_data['content'] ?? $_POST['content'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-600 small">Category</label>
              <select name="category" class="form-select">
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat ?>" <?= (($edit_data['category'] ?? $_POST['category'] ?? 'general') === $cat)?'selected':'' ?>><?= ucfirst($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-600 small">Image (Optional)</label>
              <input type="file" name="image" class="form-control" accept="image/*">
            </div>
            <div class="mb-3 d-flex gap-3">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_pinned" id="pinned" <?= ($edit_data['is_pinned'] ?? 0)?'checked':'' ?>>
                <label class="form-check-label small fw-600" for="pinned"><i class="bi bi-pin me-1"></i>Pin this</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_published" id="published" <?= ($edit_data['is_published'] ?? 1)?'checked':'' ?>>
                <label class="form-check-label small fw-600" for="published"><i class="bi bi-eye me-1"></i>Publish</label>
              </div>
            </div>
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary flex-grow-1" style="border-radius:10px">
                <i class="bi bi-<?= $edit_data?'check-circle':'send' ?> me-2"></i><?= $edit_data?'Update Announcement':'Post Announcement' ?>
              </button>
              <?php if ($edit_data): ?>
                <a href="announcements.php" class="btn btn-outline-secondary" style="border-radius:10px">Cancel</a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php
$include_alerts = true;
require __DIR__ . '/../views/partials/scripts.php';
?>
</body>
</html>
