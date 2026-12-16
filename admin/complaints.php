<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth_check_admin.php';
require_once __DIR__ . '/../includes/helpers.php';

// Read search, filters, and sort from URL
$search = '';
if (isset($_GET['q'])) {
    $search = trim($_GET['q']);
}
$status = '';
if (isset($_GET['status'])) {
    $status = trim($_GET['status']);
}
$category = '';
if (isset($_GET['category'])) {
    $category = trim($_GET['category']);
}
$sort = 'new';
if (isset($_GET['sort'])) {
    $sort = trim($_GET['sort']);
}

// Build simple SQL query
$sql = "SELECT complaints.*, users.name AS student_name
        FROM complaints
        LEFT JOIN users ON complaints.user_id = users.id
        WHERE 1=1";
$params = [];

if ($search != '') {
    $sql .= " AND (complaints.title LIKE ? OR complaints.complaint_code LIKE ? OR users.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status != '') {
    $sql .= " AND complaints.status = ?";
    $params[] = $status;
}

if ($category != '') {
    $sql .= " AND complaints.category = ?";
    $params[] = $category;
}

if ($sort == 'old') {
    $sql .= " ORDER BY complaints.created_at ASC";
} elseif ($sort == 'status') {
    $sql .= " ORDER BY complaints.status ASC, complaints.created_at DESC";
} else {
    $sql .= " ORDER BY complaints.created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$flash = get_flash();
$active_nav = 'admin-complaints';
$crumb_title = 'All Complaints';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>All Complaints</title>
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/styles.css" />
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="app-body">
      <?php require __DIR__ . '/../includes/header.php'; ?>
      <main class="app-main">
        <div class="page-head list-head">
          <h1>All Complaints</h1>
          <a class="button secondary" href="export.php">Export CSV</a>
        </div>

        <?php if ($flash): ?>
          <div class="form-alert <?php if ($flash['type'] == 'success') echo 'success'; ?>">
            <?php echo e($flash['message']); ?>
          </div>
        <?php endif; ?>

        <section class="panel table-panel">
          <form class="table-controls" method="GET" action="complaints.php">
            <input class="table-search" type="search" name="q" value="<?php echo e($search); ?>" placeholder="Search complaints..." aria-label="Search complaints" />
            <div class="filter-row">
              <select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="Pending" <?php if ($status == 'Pending') echo 'selected'; ?>>Pending</option>
                <option value="In Progress" <?php if ($status == 'In Progress') echo 'selected'; ?>>In Progress</option>
                <option value="Resolved" <?php if ($status == 'Resolved') echo 'selected'; ?>>Resolved</option>
                <option value="Rejected" <?php if ($status == 'Rejected') echo 'selected'; ?>>Rejected</option>
              </select>
              <select name="category" aria-label="Filter by category">
                <option value="">All categories</option>
                <option value="Infrastructure" <?php if ($category == 'Infrastructure') echo 'selected'; ?>>Infrastructure</option>
                <option value="IT" <?php if ($category == 'IT') echo 'selected'; ?>>IT</option>
                <option value="Facilities" <?php if ($category == 'Facilities') echo 'selected'; ?>>Facilities</option>
                <option value="Laboratory" <?php if ($category == 'Laboratory') echo 'selected'; ?>>Laboratory</option>
                <option value="Other" <?php if ($category == 'Other') echo 'selected'; ?>>Other</option>
              </select>
              <select name="sort" aria-label="Sort complaints">
                <option value="new" <?php if ($sort == 'new') echo 'selected'; ?>>Newest first</option>
                <option value="old" <?php if ($sort == 'old') echo 'selected'; ?>>Oldest first</option>
                <option value="status" <?php if ($sort == 'status') echo 'selected'; ?>>Status</option>
              </select>
              <button class="button secondary small" type="submit">Filter</button>
              <a class="button secondary small" href="complaints.php">Reset</a>
            </div>
          </form>

          <?php if (empty($complaints)): ?>
            <p>No complaints found.</p>
          <?php else: ?>
            <div class="responsive-table">
              <table>
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($complaints as $row): ?>
                    <tr>
                      <td><?php echo e($row['complaint_code']); ?></td>
                      <td><?php echo e($row['student_name']); ?></td>
                      <td><?php echo e($row['title']); ?></td>
                      <td><?php echo e($row['category']); ?></td>
                      <td><?php echo e(format_date($row['created_at'], true)); ?></td>
                      <td><?php echo status_badge($row['status']); ?></td>
                      <td>
                        <a class="button small secondary" href="complaint_details.php?id=<?php echo $row['id']; ?>">View</a>
                        <form method="POST" action="update_status.php" style="display:inline;">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="complaint_id" value="<?php echo $row['id']; ?>" />
                          <select name="status">
                            <option value="Pending" <?php if ($row['status'] == 'Pending') echo 'selected'; ?>>Pending</option>
                            <option value="In Progress" <?php if ($row['status'] == 'In Progress') echo 'selected'; ?>>In Progress</option>
                            <option value="Resolved" <?php if ($row['status'] == 'Resolved') echo 'selected'; ?>>Resolved</option>
                            <option value="Rejected" <?php if ($row['status'] == 'Rejected') echo 'selected'; ?>>Rejected</option>
                          </select>
                          <button type="submit" class="button small primary">Update</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </main>
    </div>
  </div>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
