<?php
/**
 * Shared JavaScript bundle loader.
 *
 * Optional variables:
 * - $include_bootstrap (bool): load Bootstrap's JS bundle.
 * - $include_alerts (bool): load SweetAlert and the alert component.
 * - $page_scripts (string[]): asset-relative page/feature scripts.
 */
$include_bootstrap = (bool) ($include_bootstrap ?? false);
$include_alerts = (bool) ($include_alerts ?? false);
$page_scripts = is_array($page_scripts ?? null) ? $page_scripts : [];
?>
<?php if ($include_bootstrap): ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php endif; ?>
<script src="<?= asset_url('assets/js/core/logger.js') ?>"></script>
<script src="<?= asset_url('assets/js/core/http.js') ?>"></script>
<script src="<?= asset_url('assets/js/components/theme.js') ?>"></script>
<script src="<?= asset_url('assets/js/components/sidebar.js') ?>"></script>
<script src="<?= asset_url('assets/js/components/actions.js') ?>"></script>
<?php if ($include_alerts): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= asset_url('assets/js/components/alerts.js') ?>"></script>
<?php endif; ?>
<?php foreach ($page_scripts as $page_script): ?>
<script src="<?= asset_url((string) $page_script) ?>?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/' . (string) $page_script) ?>"></script>
<?php endforeach; ?>
<?php
unset($include_bootstrap, $include_alerts, $page_scripts, $page_script);
?>
