<?php
require_once __DIR__ . '/app/bootstrap.php';
$resident = auth_resident();

$search   = sanitize($_GET['q'] ?? '');
$category = sanitize($_GET['cat'] ?? '');
$page     = max(1,(int)($_GET['page'] ?? 1));

$where  = "WHERE is_published = 1";
$params = [];
if ($search)   { $where .= " AND (title LIKE ? OR content LIKE ?)"; $params = array_merge($params,["%$search%","%$search%"]); }
if ($category) { $where .= " AND category = ?"; $params[] = $category; }

$sql   = "SELECT a.*, au.fullname as author FROM announcements a JOIN admin_users au ON a.posted_by = au.admin_id $where ORDER BY a.is_pinned DESC, a.created_at DESC";
$paged = Database::paginate($sql, $params, $page, 9);
$anns  = $paged['data'];

$categories = ['general','event','notice','emergency','health','safety'];
$cat_colors = ['general'=>'#1f8a37','event'=>'#43bd4b','notice'=>'#d97706','emergency'=>'#dc2626','health'=>'#7c3aed','safety'=>'#0891b2'];
$barangay   = get_setting('barangay_name');

// Increment views
foreach ($anns as $ann) {
    Database::query("UPDATE announcements SET views = views + 1 WHERE announcement_id = ?", [$ann['announcement_id']]);
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Announcements – Barangay Tigbao</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--primary:#43bd4b;--bg:#f6faf4;--surface:#fff;--border:#dce8d7;--text:#111111;--muted:#66715f;}
body{font-family:'Open Sans', 'Public Sans', 'Helvetica Neue', Arial, sans-serif;background:var(--bg);color:var(--text);}
.navbar{background:rgba(255,255,255,.9);backdrop-filter:blur(16px);border-bottom:1px solid var(--border);padding:.75rem 0;position:sticky;top:0;z-index:100;}
.hero-bar{background:linear-gradient(135deg,#111111,#1f8a37,#43bd4b);padding:3rem 0;color:white;text-align:center;}
.search-wrap{max-width:520px;margin:1.5rem auto 0;}
.search-wrap input{border:none;border-radius:12px 0 0 12px;padding:.75rem 1.25rem;font-size:1rem;}
.search-wrap button{border:none;border-radius:0 12px 12px 0;background:#0f172a;color:white;padding:.75rem 1.5rem;font-weight:700;}
.cat-pill{border-radius:100px;padding:6px 16px;font-size:.82rem;font-weight:600;border:1.5px solid transparent;cursor:pointer;text-decoration:none;transition:all .2s;}
.ann-card{background:var(--surface);border:1px solid var(--border);border-radius:16px;overflow:hidden;transition:all .3s;height:100%;display:flex;flex-direction:column;}
.ann-card:hover{transform:translateY(-3px);box-shadow:0 8px 32px rgba(67,189,75,.12);}
.ann-card-body{padding:1.25rem;flex:1;display:flex;flex-direction:column;}
.ann-title{font-weight:700;font-size:.95rem;margin-bottom:.4rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.ann-excerpt{font-size:.83rem;color:var(--muted);display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;flex:1;}
.cat-badge{border-radius:100px;padding:3px 10px;font-size:.72rem;font-weight:700;}
.pinned-banner{background:linear-gradient(90deg,#dc2626,#b91c1c);color:white;font-size:.78rem;font-weight:700;padding:4px 14px;display:flex;align-items:center;gap:6px;}
</style>
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-800" href="<?= BASE_URL ?>">
      <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao logo" class="brand-logo brand-logo-sm">
      Barangay Tigbao
    </a>
    <div class="d-flex gap-2 ms-auto">
      <button class="theme-btn" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
      <a href="index.php" class="btn btn-sm btn-outline-secondary" style="border-radius:9px"><i class="bi bi-house me-1"></i>Home</a>
      <?php if ($resident): ?>
        <a href="dashboard.php" class="btn btn-sm btn-primary" style="border-radius:9px"><i class="bi bi-grid me-1"></i>Dashboard</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-sm btn-primary" style="border-radius:9px">Sign In</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="hero-bar">
  <h2 class="fw-800 mb-1">Barangay Announcements</h2>
  <p style="opacity:.85;font-size:.95rem"><?=h($barangay)?> · Stay informed with the latest news and updates</p>
  <form method="GET" class="search-wrap">
    <?php if ($category): ?><input type="hidden" name="cat" value="<?=h($category)?>"> <?php endif; ?>
    <div class="input-group">
      <input type="text" name="q" placeholder="Search announcements..." value="<?=h($search)?>">
      <button type="submit"><i class="bi bi-search me-1"></i>Search</button>
    </div>
  </form>
</div>

<div class="container py-4">
  <!-- CATEGORY FILTERS -->
  <div class="d-flex gap-2 flex-wrap mb-4 align-items-center">
    <span style="font-size:.82rem;font-weight:600;color:var(--muted)">Filter:</span>
    <a href="announcements.php<?=$search?"?q=".urlencode($search):''?>" class="cat-pill <?=!$category?'btn-primary text-white':'btn-outline-secondary'?>" style="border-color:<?=!$category?'#1f8a37':'#e2e8f0'?>">All</a>
    <?php foreach ($categories as $cat):
      $cc = $cat_colors[$cat] ?? '#64748b';
      $active = $category === $cat;
    ?>
      <a href="?cat=<?=$cat?><?=$search?'&q='.urlencode($search):''?>" class="cat-pill" style="color:<?=$active?'white':$cc?>;background:<?=$active?$cc:'transparent'?>;border-color:<?=$cc?>">
        <?=ucfirst($cat)?>
      </a>
    <?php endforeach; ?>
    <?php if ($search || $category): ?>
      <a href="announcements.php" class="cat-pill" style="color:#64748b;border-color:#e2e8f0">
        <i class="bi bi-x me-1"></i>Clear filters
      </a>
    <?php endif; ?>
  </div>

  <!-- RESULTS INFO -->
  <div class="d-flex align-items-center justify-content-between mb-3">
    <small class="text-muted"><?=number_format($paged['total'])?> announcement<?=$paged['total']!=1?'s':''?> found</small>
    <?php if ($search): ?><small class="text-muted">Results for "<strong><?=h($search)?></strong>"</small><?php endif; ?>
  </div>

  <!-- CARDS -->
  <?php if (empty($anns)): ?>
    <div class="text-center py-5">
      <i class="bi bi-megaphone d-block mb-2" style="font-size:3rem;opacity:.3;color:var(--muted)"></i>
      <h5 class="fw-700 mb-1">No announcements found</h5>
      <p class="text-muted">Try a different search term or category filter.</p>
      <a href="announcements.php" class="btn btn-primary btn-sm" style="border-radius:10px">View All</a>
    </div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($anns as $ann):
        $cc = $cat_colors[$ann['category']] ?? '#64748b';
      ?>
        <div class="col-md-6 col-lg-4">
          <div class="ann-card">
            <?php if ($ann['is_pinned']): ?>
              <div class="pinned-banner"><i class="bi bi-pin-angle-fill"></i>Pinned Announcement</div>
            <?php endif; ?>
            <?php if ($ann['image']): ?>
              <img src="uploads/announcements/<?=h($ann['image'])?>" style="width:100%;height:160px;object-fit:cover" alt="">
            <?php else: ?>
              <div style="height:80px;background:<?=$cc?>15;display:flex;align-items:center;justify-content:center">
                <i class="bi bi-megaphone" style="font-size:2rem;color:<?=$cc?>"></i>
              </div>
            <?php endif; ?>
            <div class="ann-card-body">
              <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="cat-badge" style="background:<?=$cc?>18;color:<?=$cc?>"><?=h(ucfirst($ann['category']))?></span>
                <small class="text-muted"><?=format_date($ann['created_at'])?></small>
              </div>
              <div class="ann-title"><?=h($ann['title'])?></div>
              <p class="ann-excerpt"><?=h($ann['content'])?></p>
              <div class="d-flex align-items-center justify-content-between mt-3 pt-2" style="border-top:1px solid var(--border)">
                <small class="text-muted"><i class="bi bi-person me-1"></i><?=h($ann['author'])?></small>
                <small class="text-muted"><i class="bi bi-eye me-1"></i><?=number_format($ann['views'])?> views</small>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- PAGINATION -->
    <?php if ($paged['last_page'] > 1): ?>
      <div class="d-flex gap-2 justify-content-center mt-5">
        <?php for ($p=1;$p<=$paged['last_page'];$p++): ?>
          <a href="?<?=http_build_query(array_merge($_GET,['page'=>$p]))?>" class="btn <?=$p===$page?'btn-primary':'btn-outline-secondary'?>" style="border-radius:10px;min-width:40px"><?=$p?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- FOOTER -->
<footer style="background:#0f172a;color:#94a3b8;padding:2rem 0;margin-top:3rem;text-align:center">
  <small>&copy; <?=date('Y')?> <?=h($barangay)?> – Barangay Tigbao. All rights reserved.</small>
</footer>
<?php require __DIR__ . '/views/partials/scripts.php'; ?>
</body>
</html>
