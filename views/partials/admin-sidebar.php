<?php
/**
 * Shared administration navigation.
 *
 * Optional input variables supplied by the page before including this file:
 * - $active_page: Current route basename, for example "requests.php". When it
 *   is omitted, the current script name is detected automatically.
 * - $pending_requests: Number shown beside Certificate Requests.
 * - $pending_reports: Number shown beside Issue Reports.
 *
 * The partial never queries the database; pages that need live counts should
 * calculate them in their controller and pass them in.
 */
$_bcAdminActivePage = basename((string) ($active_page ?? ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '')));
$_bcAdminCounts = [
    'requests' => max(0, (int) ($pending_requests ?? 0)),
    'reports' => max(0, (int) ($pending_reports ?? 0)),
];
$_bcAdminSections = [
    [
        'id' => 'admin-nav-overview',
        'label' => 'Overview',
        'items' => [
            ['dashboard.php', 'bi-grid-1x2', 'Dashboard', null],
        ],
    ],
    [
        'id' => 'admin-nav-management',
        'label' => 'Management',
        'items' => [
            ['requests.php', 'bi-file-earmark-check', 'Certificate Requests', 'requests'],
            ['payments.php', 'bi-cash-coin', 'Payments', null],
            ['processing.php', 'bi-printer', 'Certificate Processing', null],
            ['masterlist.php', 'bi-person-lines-fill', 'Official Masterlist', null],
            ['resident-import.php', 'bi-upload', 'Import Residents', null],
            ['staff.php', 'bi-person-lock', 'Staff Accounts', null],
            ['reports.php', 'bi-flag', 'Issue Reports', 'reports'],
            ['residents.php', 'bi-people', 'Residents', null],
            ['resident-applications.php', 'bi-person-check', 'Registration Reviews', null],
            ['announcements.php', 'bi-megaphone', 'Announcements', null],
            ['council.php', 'bi-diagram-3', 'Barangay Council', null],
        ],
    ],
    [
        'id' => 'admin-nav-insights',
        'label' => 'Insights',
        'items' => [
            ['analytics.php', 'bi-bar-chart-line', 'Reports & Analytics', null],
            ['logs.php', 'bi-journal-text', 'Activity Logs', null],
        ],
    ],
    [
        'id' => 'admin-nav-system',
        'label' => 'System',
        'items' => [
            ['settings.php', 'bi-gear', 'Settings', null],
            ['payment-settings.php','bi-cash','Cash payment instructions',null],
            ['logout.php', 'bi-box-arrow-right', 'Sign Out', null],
        ],
    ],
];
if (staff_role($admin) !== 'captain') {
    $_bcAdminSections = [
        ['id'=>'admin-nav-overview','label'=>ucfirst(staff_role($admin)), 'items'=>[
            [staff_home($admin), 'bi-grid-1x2', ucfirst(staff_role($admin)).' Dashboard', null],
            staff_role($admin)==='treasurer' ? ['payment-settings.php','bi-cash','Cash payment instructions',null] : ['requests.php','bi-file-earmark-check','Review requests',null],
        ]],
        ['id'=>'admin-nav-system','label'=>'Account','items'=>[
            ['logout.php','bi-box-arrow-right','Sign Out',null],
        ]],
    ];
}
?>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Administration sidebar" data-sidebar>
  <div class="admin-sidebar-header">
    <a href="dashboard.php" class="sidebar-brand" aria-label="Barangay Tigbao admin dashboard">
      <img src="<?= barangay_logo_url() ?>" alt="" class="brand-logo brand-logo-sm">
      <span class="admin-brand-copy">
        <span class="brand-name">Barangay Tigbao</span>
        <span class="brand-context">Admin Portal</span>
      </span>
    </a>
    <button
      class="admin-sidebar-close"
      type="button"
      aria-label="Close administration navigation"
      aria-controls="adminSidebar"
      data-sidebar-close
    >
      <i class="bi bi-x-lg" aria-hidden="true"></i>
    </button>
  </div>

  <nav class="admin-nav" aria-label="Administration navigation">
    <?php foreach ($_bcAdminSections as $_bcAdminSection): ?>
      <section class="admin-nav-section" aria-labelledby="<?= $_bcAdminSection['id'] ?>">
        <h2 class="nav-sec" id="<?= $_bcAdminSection['id'] ?>"><?= $_bcAdminSection['label'] ?></h2>
        <ul class="admin-nav-list">
          <?php foreach ($_bcAdminSection['items'] as [$_bcAdminHref, $_bcAdminIcon, $_bcAdminLabel, $_bcAdminCountKey]): ?>
            <?php
            if ($_bcAdminHref === 'dashboard.php') $_bcAdminHref = staff_home($admin);
            if (!staff_route_allowed($admin, $_bcAdminHref)) continue;
            $_bcAdminIsActive = $_bcAdminActivePage === basename($_bcAdminHref);
            $_bcAdminCount = $_bcAdminCountKey === null ? 0 : $_bcAdminCounts[$_bcAdminCountKey];
            ?>
            <li>
              <a
                class="nav-link-item<?= $_bcAdminIsActive ? ' active' : '' ?>"
                href="<?= $_bcAdminHref ?>"
                <?= $_bcAdminIsActive ? 'aria-current="page"' : '' ?>
              >
                <i class="bi <?= $_bcAdminIcon ?>" aria-hidden="true"></i>
                <span><?= $_bcAdminLabel ?></span>
                <?php if ($_bcAdminCount > 0): ?>
                  <span class="badge-count" aria-label="<?= $_bcAdminCount ?> pending <?= strtolower($_bcAdminLabel) ?>">
                    <?= $_bcAdminCount ?>
                  </span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
  </nav>
</aside>
<?php
unset(
    $_bcAdminActivePage,
    $_bcAdminCounts,
    $_bcAdminSections,
    $_bcAdminSection,
    $_bcAdminHref,
    $_bcAdminIcon,
    $_bcAdminLabel,
    $_bcAdminCountKey,
    $_bcAdminIsActive,
    $_bcAdminCount
);
?>
