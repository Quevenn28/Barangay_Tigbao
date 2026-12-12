<?php $council = council_members(); ?>
<section class="py-5" id="council" aria-labelledby="council-heading">
  <div class="container">
    <div class="council-chart">
      <header class="council-heading">
        <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao seal" width="90" height="90">
        <div><p>Serving our community</p><h2 id="council-heading">Tigbao Barangay Council</h2><h3>Organizational Chart</h3></div>
      </header>
      <?php foreach (['lead' => ['captain'], 'support' => ['secretary', 'treasurer'], 'members' => ['kagawad_1', 'kagawad_2', 'kagawad_3', 'kagawad_4', 'kagawad_5', 'kagawad_6', 'kagawad_7', 'sk_chair']] as $group => $slots): ?>
        <div class="council-row council-<?= $group ?>">
          <?php foreach ($slots as $slot): $official = $council[$slot]; ?>
            <article class="council-person">
              <?php if ($official['photo'] !== ''): ?>
                <img class="council-avatar" src="<?= asset_url('uploads/council/' . rawurlencode($official['photo'])) ?>" alt="Portrait of <?= h($official['name']) ?>" loading="lazy">
              <?php else: ?>
                <span class="council-avatar council-placeholder" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
              <?php endif; ?>
              <div class="council-copy">
                <h4><?= h($official['name']) ?></h4><p><?= h($official['role']) ?></p>
                <?php if ($official['committee']): ?><small><?= h($official['committee']) ?></small><?php endif; ?>
                <?php if ($official['term_start'] || $official['term_end']): ?><small class="council-term">Term: <?= $official['term_start'] ? h(format_date($official['term_start'])) : 'Not set' ?> &ndash; <?= $official['term_end'] ? h(format_date($official['term_end'])) : 'Not set' ?></small><?php endif; ?>
                <?php if ($status = council_term_status($official)): ?><span class="council-status"><?= h($status) ?></span><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
