<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$logged_in = is_logged_in();
$dashboard_url = 'student/dashboard.php';
if (is_admin()) {
    $dashboard_url = 'admin/dashboard.php';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Campus Resolve — Student Complaint Management</title>
  <link rel="stylesheet" href="assets/css/styles.css" />
</head>
<body>
  <header class="public-nav">
    <div class="nav-inner">
      <a class="brand" href="index.php">Campus Resolve</a>
      <nav>
        <a href="#how">How it works</a>
        <a href="#tracking">Tracking</a>
        <a href="#experience">Roles</a>
      </nav>
      <div class="nav-actions">
        <?php if ($logged_in): ?>
          <a class="button secondary small" href="<?php echo $dashboard_url; ?>">Go to Workspace</a>
          <a class="button primary small" href="auth/logout.php">Sign out</a>
        <?php else: ?>
          <a class="button secondary small" href="auth/login.php">Sign in</a>
          <a class="button primary small" href="auth/register.php">Get started</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main>
    <section class="hero">
      <div class="hero-copy">
        <p class="eyebrow">Student Complaint Management System</p>
        <h1>Campus concerns,<br /><em>clearly resolved.</em></h1>
        <p class="hero-text">
          A simple place for students to report campus issues and track updates until they are resolved.
        </p>
        <div class="hero-actions">
          <?php if ($logged_in): ?>
            <a class="button primary" href="<?php echo $dashboard_url; ?>">Open Workspace</a>
          <?php else: ?>
            <a class="button primary" href="auth/register.php">Submit a complaint</a>
            <a class="button secondary" href="auth/login.php">Sign in</a>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section id="how" class="section how">
      <div class="section-intro">
        <p class="eyebrow">How it works</p>
        <h2>Three simple steps</h2>
      </div>
      <div class="steps">
        <article>
          <span>01</span>
          <h3>Submit</h3>
          <p>Describe the issue, location, and upload a photo or PDF if needed.</p>
        </article>
        <article>
          <span>02</span>
          <h3>Track</h3>
          <p>Follow the status from Pending to In Progress.</p>
        </article>
        <article>
          <span>03</span>
          <h3>Resolve</h3>
          <p>See administrator remarks when the issue is fixed.</p>
        </article>
      </div>
    </section>

    <section id="tracking" class="section tracking">
      <div class="tracking-card">
        <div>
          <p class="eyebrow">Complaint tracking</p>
          <h2>Every update, in plain sight.</h2>
          <p>Follow your complaint from submission to resolution.</p>
        </div>
        <ol class="public-timeline">
          <li class="done"><b>✓</b><div><strong>Submitted</strong><small>Complaint received</small></div></li>
          <li class="done"><b>✓</b><div><strong>In Progress</strong><small>Team assigned</small></div></li>
          <li class="current"><b></b><div><strong>Resolved</strong><small>Completed with remarks</small></div></li>
        </ol>
      </div>
    </section>

    <section id="experience" class="section experiences">
      <div class="experience">
        <p class="eyebrow">For students</p>
        <h2>Report issues easily.</h2>
        <p>Submit complaints, edit pending ones, and track updates.</p>
        <a class="text-button" href="auth/register.php">Create student account &rarr;</a>
      </div>
      <div class="experience admin-exp">
        <p class="eyebrow">For administrators</p>
        <h2>Manage campus reports.</h2>
        <p>Review complaints, update statuses, and export CSV reports.</p>
        <a class="text-button light" href="auth/admin_login.php">Admin sign in &rarr;</a>
      </div>
    </section>
  </main>

  <footer>
    <div>
      <a class="brand brand-dark" href="index.php">Campus Resolve</a>
      <p>Student Complaint Management System</p>
    </div>
    <p>&copy; <?php echo date('Y'); ?> Campus Resolve</p>
  </footer>
</body>
</html>
