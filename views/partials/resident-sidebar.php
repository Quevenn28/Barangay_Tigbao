<?php
/**
 * Shared resident navigation.
 *
 * Optional input variables supplied by the page before including this file:
 * - $active_page: Current route basename, for example "my-requests.php". When
 *   it is omitted, the current script name is detected automatically.
 * - $pending: Number shown beside My Requests.
 * - $unread: Number shown beside Notifications.
 *
 * The partial never queries the database; pages that need live counts should
 * calculate them in their controller and pass them in.
 */
$_bcResidentActivePage = basename((string) ($active_page ?? ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '')));
$_bcResidentCounts = [
    'requests' => max(0, (int) ($pending ?? 0)),
    'notifications' => max(0, (int) ($unread ?? 0)),
];
$_bcResidentSections = [
    [
        'id' => 'resident-nav-overview',
        'label' => 'Overview',
        'items' => [
            ['dashboard.php', 'bi-grid-1x2', 'Dashboard', null],
        ],
    ],
    [
        'id' => 'resident-nav-services',
        'label' => 'Services',
        'items' => [
            ['request.php', 'bi-file-earmark-plus', 'Request Certificate', null],
            ['my-requests.php', 'bi-list-check', 'My Requests', 'requests'],
            ['report.php', 'bi-exclamation-triangle', 'Report Issue', null],
            ['my-reports.php', 'bi-clipboard2-data', 'My Reports', null],
        ],
    ],
    [
        'id' => 'resident-nav-community',
        'label' => 'Community',
        'items' => [
            ['announcements.php', 'bi-megaphone', 'Announcements', null],
            ['track.php', 'bi-search', 'Track Request', null],
            ['notifications.php', 'bi-bell', 'Notifications', 'notifications'],
        ],
    ],
    [
        'id' => 'resident-nav-account',
        'label' => 'Account',
        'items' => [
            ['profile.php', 'bi-person-circle', 'My Profile', null],
            ['logout.php', 'bi-box-arrow-right', 'Sign Out', null],
        ],
    ],
];
?>
<aside class="sidebar resident-sidebar" id="residentSidebar" aria-label="Resident sidebar" data-sidebar>
  <div class="resident-sidebar-header">
    <a href="dashboard.php" class="sidebar-brand" aria-label="Barangay Tigbao resident dashboard">
      <img src="<?= barangay_logo_url() ?>" alt="" class="brand-logo brand-logo-sm">
      <span class="resident-brand-copy">
        <span class="resident-brand-name">Barangay Tigbao</span>
        <span class="resident-brand-context">Resident Portal</span>
      </span>
    </a>
    <button
      class="resident-sidebar-close"
      type="button"
      aria-label="Close resident navigation"
      aria-controls="residentSidebar"
      data-sidebar-close
    >
      <i class="bi bi-x-lg" aria-hidden="true"></i>
    </button>
  </div>

  <nav class="resident-nav" aria-label="Resident navigation">
    <?php foreach ($_bcResidentSections as $_bcResidentSection): ?>
      <section class="resident-nav-section" aria-labelledby="<?= $_bcResidentSection['id'] ?>">
        <h2 class="resident-nav-heading" id="<?= $_bcResidentSection['id'] ?>"><?= $_bcResidentSection['label'] ?></h2>
        <ul class="resident-nav-list">
          <?php foreach ($_bcResidentSection['items'] as [$_bcResidentHref, $_bcResidentIcon, $_bcResidentLabel, $_bcResidentCountKey]): ?>
            <?php
            $_bcResidentIsActive = $_bcResidentActivePage === basename($_bcResidentHref);
            $_bcResidentCount = $_bcResidentCountKey === null ? 0 : $_bcResidentCounts[$_bcResidentCountKey];
            ?>
            <li>
              <a
                class="resident-nav-link<?= $_bcResidentIsActive ? ' active' : '' ?>"
                href="<?= $_bcResidentHref ?>"
                <?= $_bcResidentIsActive ? 'aria-current="page"' : '' ?>
              >
                <i class="bi <?= $_bcResidentIcon ?>" aria-hidden="true"></i>
                <span><?= $_bcResidentLabel ?></span>
                <?php if ($_bcResidentCount > 0): ?>
                  <span class="resident-nav-count" aria-label="<?= $_bcResidentCount ?> <?= strtolower($_bcResidentLabel) ?>">
                    <?= $_bcResidentCount ?>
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
    $_bcResidentActivePage,
    $_bcResidentCounts,
    $_bcResidentSections,
    $_bcResidentSection,
    $_bcResidentHref,
    $_bcResidentIcon,
    $_bcResidentLabel,
    $_bcResidentCountKey,
    $_bcResidentIsActive,
    $_bcResidentCount
);
?>
