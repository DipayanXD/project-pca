<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth_check_admin.php';
require_once __DIR__ . '/../includes/helpers.php';

$user = current_user();
$admin_name = $user['name'];

// Time-aware greeting
$hour = (int) date('G');
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 17) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}

// Count complaints and students
$total = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$pending = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Pending'")->fetchColumn();
$in_progress = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'In Progress'")->fetchColumn();
$resolved = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Resolved'")->fetchColumn();
$students = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();

$rate = 0;
if ($total > 0) {
    $rate = round(($resolved / $total) * 100);
}

// Get last 7 days counts for the chart
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime("-$i days"));

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE DATE(created_at) = ?");
    $stmt->execute([$date]);
    $count = $stmt->fetchColumn();

    $days[] = ['day' => $day_name, 'count' => $count];
}

// Get recent pending or in-progress complaints
$recent = $pdo->query("
    SELECT complaints.*, users.name AS student_name
    FROM complaints
    JOIN users ON complaints.user_id = users.id
    WHERE complaints.status = 'Pending' OR complaints.status = 'In Progress'
    ORDER BY complaints.created_at DESC
    LIMIT 10
")->fetchAll();

$active_nav = 'admin-dashboard';
$crumb_title = 'Dashboard';
$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Admin Dashboard — Campus Resolve</title>
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/styles.css" />
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="app-body">
      <?php require __DIR__ . '/../includes/header.php'; ?>
      <main class="app-main">
        <h1><?php echo $greeting; ?>, <?php echo e($admin_name); ?>.</h1>

        <?php if ($flash): ?>
          <div class="form-alert <?php if ($flash['type'] == 'success') echo 'success'; ?>">
            <?php echo e($flash['message']); ?>
          </div>
        <?php endif; ?>

        <section class="stats-grid admin-stats">
          <div class="stat-card"><div><p>Total</p><strong><?php echo $total; ?></strong></div></div>
          <div class="stat-card"><div><p>Pending</p><strong><?php echo $pending; ?></strong></div></div>
          <div class="stat-card"><div><p>In Progress</p><strong><?php echo $in_progress; ?></strong></div></div>
          <div class="stat-card"><div><p>Resolved</p><strong><?php echo $resolved; ?></strong><span><?php echo $rate; ?>% rate</span></div></div>
          <div class="stat-card"><div><p>Students</p><strong><?php echo $students; ?></strong></div></div>
        </section>

        <section class="admin-dashboard">
          <div class="panel activity-panel">
            <h2>Last 7 Days</h2>
            <div class="chart">
              <?php foreach ($days as $d): ?>
                <?php
                  $h = $d['count'] * 20;
                  if ($h < 5) { $h = 5; }
                  if ($h > 100) { $h = 100; }
                ?>
                <div class="bar" title="<?php echo $d['count']; ?> complaints">
                  <i style="height: <?php echo $h; ?>%;"></i>
                  <span><?php echo e($d['day']); ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="panel recent-panel">
            <div class="panel-head">
              <h2>Needs Attention</h2>
              <a class="text-button" href="complaints.php">View all &rarr;</a>
            </div>

            <?php if (empty($recent)): ?>
              <p>No pending complaints.</p>
            <?php else: ?>
              <div class="responsive-table">
                <table>
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Student</th>
                      <th>Title</th>
                      <th>Date</th>
                      <th>Status</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recent as $row): ?>
                      <tr>
                        <td><?php echo e($row['complaint_code']); ?></td>
                        <td><?php echo e($row['student_name']); ?></td>
                        <td><?php echo e($row['title']); ?></td>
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
        </section>
      </main>
    </div>
  </div>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
