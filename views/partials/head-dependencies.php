<?php
/** Optional $font_weights, for example "300;400;500;600;700;800". */
$font_weights = preg_replace('/[^0-9;]/', '', (string) ($font_weights ?? '400;500;600;700;800')) ?: '400;500;600;700;800';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@<?= h($font_weights) ?>&display=swap" rel="stylesheet">
<?php unset($font_weights); ?>
