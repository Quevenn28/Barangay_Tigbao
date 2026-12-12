<?php
require_once __DIR__ . '/app/bootstrap.php';
$resident = auth_resident();
$announcements = Database::fetchAll("SELECT a.*, au.fullname as posted_by_name FROM announcements a JOIN admin_users au ON a.posted_by = au.admin_id WHERE a.is_published = 1 ORDER BY a.is_pinned DESC, a.created_at DESC LIMIT 6");
$barangay_name = get_setting('barangay_name', 'Barangay Tigbao, Libagon Southern Leyte');
$captain_name = get_setting('captain_name', 'Hon. Maria Santos');
$contact = get_setting('contact_number', '0917-123-4567');
$weather = barangay_weather();
$weather_time = $weather && !empty($weather['current']['time']) ? strtotime((string) $weather['current']['time']) : false;
$weather_age_minutes = $weather_time !== false ? max(0, (int) floor((time() - $weather_time) / 60)) : null;
$total_residents = Database::count("SELECT COUNT(*) FROM residents WHERE is_active = 1");
$total_requests = Database::count("SELECT COUNT(*) FROM certificate_requests");
$resolved_issues = Database::count("SELECT COUNT(*) FROM issue_reports WHERE status = 'resolved'");
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= app_theme() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($barangay_name) ?> – Barangay Tigbao</title>
<link rel="icon" type="image/jpeg"
      href="<?= asset_url('assets/img/Barangay tigbao logo.jpg') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>?v=weather-20261206">
<link rel="stylesheet" href="<?= asset_url('assets/css/pages/council.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/pages/about.css') ?>">
</head>
<body>
<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="<?= BASE_URL ?>">
      <img
        src="<?= barangay_logo_url() ?>"
        alt="Barangay Tigbao logo"
        class="brand-logo"
      >
      Barangay Tigbao
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav mx-auto gap-1">
        <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
        <li class="nav-item"><a class="nav-link" href="#services"><i class="bi bi-grid-3x3-gap me-1"></i>Services</a></li>
        <li class="nav-item"><a class="nav-link" href="#announcements"><i class="bi bi-megaphone me-1"></i>Announcements</a></li>
        <li class="nav-item"><a class="nav-link" href="track.php"><i class="bi bi-search me-1"></i>Track Request</a></li>
        <li class="nav-item"><a class="nav-link" href="#contact"><i class="bi bi-telephone me-1"></i>Contact</a></li>
        <li class="nav-item"><a class="nav-link" href="#council"><i class="bi bi-diagram-3 me-1"></i>Council</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <button class="theme-btn" id="themeToggle" data-theme-toggle type="button" title="Toggle dark mode"><i class="bi bi-moon-fill"></i></button>
        <?php if ($resident): ?>
          <a href="dashboard.php" class="btn btn-nav-login btn-sm"><i class="bi bi-person-circle me-1"></i>My Dashboard</a>
        <?php else: ?>
          <a href="login.php" class="nav-link">Login</a>
          <a href="register.php" class="btn btn-nav-login btn-sm"><i class="bi bi-person-plus me-1"></i>Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="container hero-content">
    <div class="row align-items-center gy-4">
      <div class="col-lg-7">
        <div class="hero-badge fade-up"><i class="bi bi-patch-check-fill"></i> Official Digital Portal</div>
        <h1 class="fade-up delay-1">Digital Services for <span class="hero-title-accent"><?= h($barangay_name) ?></span></h1>
        <p class="fade-up delay-2">Request barangay certificates, report community issues, and receive important announcements all from the comfort of your home.</p>
        <div class="d-flex flex-wrap gap-3 fade-up delay-3">
          <?php if ($resident): ?>
            <a href="request.php" class="btn btn-light btn-hero-primary px-4 py-2"><i class="bi bi-file-earmark-text me-2"></i>Request Certificate</a>
            <a href="report.php" class="btn btn-hero-secondary px-4 py-2"><i class="bi bi-exclamation-triangle me-2"></i>Report Issue</a>
          <?php else: ?>
            <a href="register.php" class="btn btn-light btn-hero-primary px-4 py-2"><i class="bi bi-person-plus me-2"></i>Get Started Free</a>
            <a href="login.php" class="btn btn-hero-secondary px-4 py-2"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="row g-3">
          <div class="col-6"><div class="hero-stat"><div class="num"><?= number_format($total_residents) ?>+</div><div class="lbl">Registered Residents</div></div></div>
          <div class="col-6"><div class="hero-stat"><div class="num"><?= number_format($total_requests) ?>+</div><div class="lbl">Certificates Issued</div></div></div>
          <div class="col-6"><div class="hero-stat"><div class="num"><?= number_format($resolved_issues) ?>+</div><div class="lbl">Issues Resolved</div></div></div>
          <div class="col-6"><div class="hero-stat"><div class="num">24/7</div><div class="lbl">Online Access</div></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- LOCAL WEATHER -->
<section class="weather-section py-4" aria-label="Local weather">
  <div class="container">
    <div class="weather-card<?= $weather ? '' : ' weather-card-unavailable' ?>">
      <div class="weather-backdrop" aria-hidden="true"></div>
      <div class="weather-topline">
        <div class="weather-heading">
          <div class="weather-mark"><i class="bi bi-cloud-sun-fill"></i></div>
          <div>
            <div class="weather-eyebrow"><i class="bi bi-geo-alt-fill me-1"></i>LOCAL WEATHER</div>
            <h2><?= h($barangay_name) ?></h2>
            <div class="weather-updated"><?php if ($weather && $weather_time !== false): ?>
              <span class="weather-status-dot" aria-hidden="true"></span>
              <?= $weather_age_minutes < 90 ? 'Observed' : 'Last observed' ?> <?= h(date('g:i A', $weather_time)) ?><?php if ($weather_age_minutes >= 90): ?> · <?= h((string) floor($weather_age_minutes / 60)) ?>h ago<?php endif; ?>
            <?php else: ?>Live weather is temporarily unavailable<?php endif; ?></div>
          </div>
        </div>
        <?php if ($weather): ?><div class="weather-location"><i class="bi bi-geo-alt-fill"></i> <?= h($barangay_name) ?></div><?php endif; ?>
      </div>
      <?php if ($weather): ?>
        <?php
          $weather_code = (int) ($weather['current']['weather_code'] ?? -1);
          $weather_icon = match (true) {
            in_array($weather_code, [95, 96, 99], true) => 'bi-cloud-lightning-rain-fill',
            in_array($weather_code, [51, 53, 55, 61, 63, 65, 80, 81, 82], true) => 'bi-cloud-rain-fill',
            in_array($weather_code, [45, 48], true) => 'bi-cloud-fog-fill',
            $weather_code === 0 => 'bi-sun-fill',
            default => 'bi-cloud-sun-fill',
          };
          $hourly_times = $weather['hourly']['time'] ?? [];
          $hourly_index = 0;
          if ($weather_time !== false && is_array($hourly_times)) {
            foreach ($hourly_times as $candidate_index => $candidate_time) {
              $candidate_timestamp = strtotime((string) $candidate_time);
              if ($candidate_timestamp !== false && $candidate_timestamp <= $weather_time) $hourly_index = $candidate_index;
            }
          }
        ?>
        <div class="weather-main">
          <div class="weather-summary">
            <div class="weather-eyebrow">WEATHER FORECAST</div>
            <div class="weather-condition"><?= h($weather['description']) ?></div>
            <div class="weather-temperature"><?= h((string) round((float) $weather['current']['temperature_2m'])) ?><span>°C</span></div>
            <div class="weather-feels">Feels like <?= h((string) round((float) $weather['current']['apparent_temperature'])) ?>°C <span>·</span> <?= h($barangay_name) ?></div>
          </div>
          <div class="weather-current-icon" aria-hidden="true"><i class="bi <?= h($weather_icon) ?>"></i></div>
          <div class="weather-quick-card">
            <div class="weather-quick-place"><i class="bi bi-geo-alt-fill"></i> <?= h($barangay_name) ?></div>
            <div class="weather-quick-temp"><?= h((string) round((float) $weather['current']['temperature_2m'])) ?>°<small>C</small></div>
            <div class="weather-quick-meta"><span><i class="bi bi-droplet-fill"></i> <?= h((string) ($weather['current']['relative_humidity_2m'] ?? '—')) ?>%</span><span><i class="bi bi-wind"></i> <?= h((string) round((float) ($weather['current']['wind_speed_10m'] ?? 0))) ?> km/h</span></div>
          </div>
        </div>
        <div class="weather-hourly" aria-label="Hourly temperature forecast">
          <?php for ($hour_offset = 0; $hour_offset < 6; $hour_offset++): $forecast_index = $hourly_index + $hour_offset; if (!isset($weather['hourly']['time'][$forecast_index], $weather['hourly']['temperature_2m'][$forecast_index])) continue; $forecast_time = strtotime((string) $weather['hourly']['time'][$forecast_index]); ?>
            <div class="weather-hour"><span><?= $hour_offset === 0 ? 'Now' : h(date('g A', $forecast_time ?: time())) ?></span><i class="bi <?= h($weather_icon) ?>" aria-hidden="true"></i><strong><?= h((string) round((float) $weather['hourly']['temperature_2m'][$forecast_index])) ?>°</strong></div>
          <?php endfor; ?>
        </div>
        <div class="weather-footer"><span><i class="bi bi-cloud-rain"></i> Rain chance today <strong><?= isset($weather['daily']['precipitation_probability_max'][0]) ? h((string) $weather['daily']['precipitation_probability_max'][0]) . '%' : '—' ?></strong></span><span><i class="bi bi-thermometer-half"></i> Today <strong><?= isset($weather['daily']['temperature_2m_min'][0], $weather['daily']['temperature_2m_max'][0]) ? h((string) round((float) $weather['daily']['temperature_2m_min'][0])) . '° – ' . h((string) round((float) $weather['daily']['temperature_2m_max'][0])) . '°' : '—' ?></strong></span><span class="weather-source">Forecast by Open-Meteo</span></div>
      <?php else: ?>
        <div class="weather-empty"><i class="bi bi-cloud-slash"></i><span>Current weather data is unavailable right now. Please check again shortly.</span></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- SERVICES -->
<?php require __DIR__ . '/views/partials/about.php'; ?>
<section class="py-5" id="services">
  <div class="container">
    <div class="row mb-4">
      <div class="col-lg-6">
        <div class="section-title">Our Services</div>
        <p class="section-sub">Access barangay services anytime, anywhere.</p>
      </div>
    </div>
    <div class="row g-3">
      <?php
      $services = [
        ['icon'=>'bi-file-earmark-check','color'=>'#eaf8e9','icolor'=>'#1f8a37','title'=>'Barangay Clearance','desc'=>'Get your clearance for employment, travel, and other legal purposes.','link'=>'request.php?type=barangay_clearance'],
        ['icon'=>'bi-house-check','color'=>'#dff4df','icolor'=>'#2fa84a','title'=>'Certificate of Residency','desc'=>'Proof of residence for scholarship, banking, and government transactions.','link'=>'request.php?type=certificate_of_residency'],
        ['icon'=>'bi-heart','color'=>'#f4f8f1','icolor'=>'#111111','title'=>'Indigency Certificate','desc'=>'For PhilHealth, DSWD, and other social welfare applications.','link'=>'request.php?type=indigency_certificate'],
        ['icon'=>'bi-briefcase','color'=>'#f8f3df','icolor'=>'#8a640b','title'=>'Business Clearance','desc'=>'Required for business permit applications within the barangay.','link'=>'request.php?type=business_clearance'],
        ['icon'=>'bi-exclamation-octagon','color'=>'#fee2e2','icolor'=>'#dc2626','title'=>'Report an Issue','desc'=>'Report road damage, flooding, garbage, and other community concerns.','link'=>'report.php'],
      ];
      foreach ($services as $s): ?>
        <div class="col-md-6 col-lg-4">
          <a href="<?= $s['link'] ?>" class="service-card">
            <div class="service-icon" style="--service-bg: <?= h($s['color']) ?>; --service-color: <?= h($s['icolor']) ?>;"><i class="bi <?= $s['icon'] ?>"></i></div>
            <h5><?= $s['title'] ?></h5>
            <p><?= $s['desc'] ?></p>
            <div class="request-link mt-3">Request Now <i class="bi bi-arrow-right ms-1"></i></div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ANNOUNCEMENTS -->
<section class="announcements-section py-5" id="announcements">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <div class="section-title">Latest Announcements</div>
        <p class="section-sub">Stay updated with the latest barangay news.</p>
      </div>
      <a href="announcements.php" class="btn btn-outline-primary btn-view-all">View All <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3">
      <?php
      $cat_colors = ['general'=>'#1f8a37','event'=>'#43bd4b','notice'=>'#c78a14','emergency'=>'#dc2626','health'=>'#111111','safety'=>'#2fa84a'];
      foreach ($announcements as $ann): $cc = $cat_colors[$ann['category']] ?? '#64748b'; ?>
        <div class="col-md-6 col-lg-4">
          <div class="announce-card h-100">
            <?php if ($ann['image']): ?>
              <img src="uploads/announcements/<?= h($ann['image']) ?>" class="announcement-image w-100" alt="">
            <?php endif; ?>
            <div class="body">
              <div class="d-flex align-items-center gap-2 mb-2">
                <?php if ($ann['is_pinned']): ?><i class="bi bi-pin-angle-fill pin-icon"></i><?php endif; ?>
                <span class="announce-badge" style="--badge-bg: <?= h($cc) ?>20; --badge-color: <?= h($cc) ?>;"><?= h(ucfirst($ann['category'])) ?></span>
                <small class="text-muted"><?= format_date($ann['created_at']) ?></small>
              </div>
              <h6><?= h($ann['title']) ?></h6>
              <p><?= h($ann['content']) ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (empty($announcements)): ?>
        <div class="col-12 text-center py-5 text-muted">No announcements yet.</div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- EMERGENCY -->
<?php require __DIR__ . '/views/partials/council-chart.php'; ?>
<section class="emergency-strip" id="contact">
  <div class="container">
    <div class="row g-4 align-items-center">
      <div class="col-lg-4">
        <h4 class="emergency-title mb-1">Emergency Hotlines</h4>
        <p class="emergency-subtitle">For emergencies, call us immediately</p>
      </div>
      <div class="col-lg-8">
        <div class="row g-3">
          <?php
          $hotlines = [
            ['icon'=>'bi-buildings','label'=>'Barangay Hall','num'=>h($contact)],
            ['icon'=>'bi-shield-fill','label'=>'PNP Station','num'=>'911'],
            ['icon'=>'bi-heart-pulse-fill','label'=>'Emergency Medical','num'=>'911'],
            ['icon'=>'bi-fire','label'=>'BFP Fire Station','num'=>'(053) 123-4567'],
          ];
          foreach ($hotlines as $h): ?>
            <div class="col-6 col-md-3">
              <div class="hotline-item">
                <div class="hotline-icon"><i class="bi <?= $h['icon'] ?>"></i></div>
                <div><div class="hotline-label"><?= $h['label'] ?></div><div class="hotline-number"><?= $h['num'] ?></div></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <h6><i class="bi bi-buildings-fill footer-heading-icon me-2"></i><?= h($barangay_name) ?></h6>
        <p class="footer-text footer-text-spaced"><?= h(get_setting('address')) ?></p>
        <p class="footer-text">Office Hours: <?= h(get_setting('office_hours')) ?></p>
      </div>
      <div class="col-lg-2">
        <h6>Quick Links</h6>
        <div class="d-flex flex-column gap-2">
          <a href="register.php">Register</a>
          <a href="login.php">Login</a>
          <a href="track.php">Track Request</a>
          <a href="announcements.php">Announcements</a>
        </div>
      </div>
      <div class="col-lg-3">
        <h6>Services</h6>
        <div class="d-flex flex-column gap-2">
          <a href="request.php">Request Certificate</a>
          <a href="report.php">Report Issue</a>
          <a href="dashboard.php">My Dashboard</a>
        </div>
      </div>
      <div class="col-lg-3">
        <h6>Barangay Captain</h6>
        <p class="footer-text"><?= h($captain_name) ?></p>
        <div class="d-flex gap-2 mt-2">
          <a href="mailto:<?= h(get_setting('email')) ?>" class="btn btn-sm footer-contact-btn"><i class="bi bi-envelope-fill"></i></a>
          <a href="tel:<?= h($contact) ?>" class="btn btn-sm footer-contact-btn"><i class="bi bi-telephone-fill"></i></a>
        </div>
      </div>
    </div>
    <hr class="footer-rule">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
      <small>&copy; <?= date('Y') ?> <?= h($barangay_name) ?> – Barangay Tigbao. All rights reserved.</small>
      <small>Powered by Barangay Tigbao v<?= APP_VERSION ?></small>
    </div>
  </div>
</footer>

<?php
$include_bootstrap = true;
require __DIR__ . '/views/partials/scripts.php';
?>
</body>
</html>
