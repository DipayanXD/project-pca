<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check_student.php';

$user = current_user();
$user_id = $user['id'];

// Time-aware greeting
$hour = (int) date('G');
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 17) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}

// Count student's complaints
$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ?");
$stmt->execute([$user_id]);
$total = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'Pending'");
$stmt->execute([$user_id]);
$pending = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'In Progress'");
$stmt->execute([$user_id]);
$in_progress = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'Resolved'");
$stmt->execute([$user_id]);
$resolved = $stmt->fetchColumn();

$rate = 0;
if ($total > 0) {
    $rate = round(($resolved / $total) * 100);
}

// Get recent 5 complaints
$stmt = $pdo->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent = $stmt->fetchAll();

$active_nav = 'dashboard';
$crumb_title = 'Dashboard';
$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Student Dashboard — Campus Resolve</title>
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/student-sidebar.php'; ?>
    <div class="app-body">
      <?php require __DIR__ . '/../includes/header.php'; ?>
      <main class="app-main">
        <div class="page-head dashboard-head">
          <h1><?php echo $greeting; ?>, <?php echo e($user['name']); ?>.</h1>
          <a class="button primary" href="submit_complaint.php">+ New Complaint</a>
        </div>

        <?php if ($flash): ?>
          <div class="form-alert <?php if ($flash['type'] == 'success') echo 'success'; ?>">
            <?php echo e($flash['message']); ?>
          </div>
        <?php endif; ?>

        <section class="stats-grid">
          <div class="stat-card"><div><p>Total</p><strong><?php echo $total; ?></strong></div></div>
          <div class="stat-card"><div><p>Pending</p><strong><?php echo $pending; ?></strong></div></div>
          <div class="stat-card"><div><p>In Progress</p><strong><?php echo $in_progress; ?></strong></div></div>
          <div class="stat-card"><div><p>Resolved</p><strong><?php echo $resolved; ?></strong><span><?php echo $rate; ?>% rate</span></div></div>
        </section>

        <div class="panel recent-panel">
          <div class="panel-head">
            <h2>Recent Complaints</h2>
            <a class="text-button" href="complaints.php">View all &rarr;</a>
          </div>

          <?php if (empty($recent)): ?>
            <p>No complaints submitted yet. <a href="submit_complaint.php">Submit your first complaint</a>.</p>
          <?php else: ?>
            <div class="responsive-table">
              <table>
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recent as $row): ?>
                    <tr>
                      <td><?php echo e($row['complaint_code']); ?></td>
                      <td><?php echo e($row['title']); ?></td>
                      <td><?php echo e($row['category']); ?></td>
                      <td><?php echo format_date($row['created_at']); ?></td>
                      <td><?php echo status_badge($row['status']); ?></td>
                      <td><a href="complaint_details.php?id=<?php echo $row['id']; ?>">View &rarr;</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </main>
    </div>
  </div>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
