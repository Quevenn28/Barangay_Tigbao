<section class="about-section py-5" id="about" aria-labelledby="about-heading">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6">
        <p class="about-eyebrow">About Barangay Tigbao</p>
        <h2 id="about-heading" class="about-mission">Empowering our community with fast, reliable barangay services through digital innovation.</h2>
        <div class="about-community-panel">
          <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao seal" width="112" height="112">
          <strong>Closer to your barangay.<br>Wherever you are.</strong>
          <div class="about-service-icons" aria-hidden="true"><i class="bi bi-people"></i><i class="bi bi-house-heart"></i><i class="bi bi-file-earmark-check"></i></div>
          <span><?= h($barangay_name) ?></span>
        </div>
        <p class="about-description">Barangay Tigbao brings essential services closer to every resident. Request certificates, report community concerns, and stay informed about barangay announcements through one accessible portal.</p>
        <p class="about-description mb-0">Our mission is to make everyday transactions simpler and help residents stay connected with their barangay. Together, we can build a more informed and responsive community.</p>
      </div>
      <div class="col-lg-6">
        <h3 class="about-guide-title">Barangay Tigbao Account<br>Registration Guide</h3>
        <ol class="about-steps">
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><div><strong>Step 1: Create your account.</strong> Select <a href="register.php">Register</a> and open the resident registration form.</div></li>
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><div><strong>Step 2: Submit your application.</strong> Complete your resident details, attach a valid ID, choose a password, and review the terms and privacy policy.</div></li>
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><div><strong>Step 3: Wait for admin approval.</strong> The barangay office will review your information to verify your residency. Once approved, sign in to access your dashboard.</div></li>
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><div><strong>Start using online services.</strong> Request a certificate or report an issue, then follow its progress from your dashboard.</div></li>
        </ol>
        <div class="about-portal-card">
          <div class="about-portal-brand"><img src="<?= barangay_logo_url() ?>" alt="" width="48" height="48"><span>BARANGAY TIGBAO<small>YOUR RESIDENT PORTAL</small></span></div>
          <i class="bi bi-laptop about-portal-icon" aria-hidden="true"></i>
          <h4>Your barangay services,<br>just a few clicks away.</h4>
          <p>One account. Essential services. Anytime.</p>
          <?php if ($resident): ?>
            <a class="btn btn-light fw-bold px-4" href="dashboard.php">Go to My Dashboard <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
          <?php else: ?>
            <a class="btn btn-light fw-bold px-4" href="register.php">Create an Account <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
          <?php endif; ?>
        </div>
        <?php if (!$resident): ?><p class="text-center small mt-3 mb-0">Already registered? <a href="login.php">Sign in to your account</a></p><?php endif; ?>
      </div>
    </div>
  </div>
</section>
