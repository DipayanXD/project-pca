<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/attachments.php';
require_once __DIR__ . '/../includes/auth_check_student.php';

$user = current_user();
$user_id = $user['id'];

// Delete a pending complaint
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validate_csrf()) {
        set_flash('Invalid security token. Please try again.', 'error');
    } else {
        $id = filter_var($_POST['complaint_id'] ?? null, FILTER_VALIDATE_INT);

        if ($id && $id > 0) {
            $stmt = $pdo->prepare("SELECT attachment FROM complaints WHERE id = ? AND user_id = ? AND status = 'Pending'");
            $stmt->execute([$id, $user_id]);
            $row = $stmt->fetch();

            if ($row) {
                $del = $pdo->prepare("DELETE FROM complaints WHERE id = ? AND user_id = ? AND status = 'Pending'");
                $del->execute([$id, $user_id]);

                if (!empty($row['attachment'])) {
                    $file = complaint_attachment_file($row['attachment']);
                    if ($file !== null && is_file($file)) {
                        unlink($file);
                    }
                }
                set_flash('Complaint deleted.', 'success');
            } else {
                set_flash('Only pending complaints can be deleted.', 'error');
            }
        }
    }

    header('Location: complaints.php');
    exit;
}

// Search, filter, and sort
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

$sql = "SELECT * FROM complaints WHERE user_id = ?";
$params = [$user_id];

if ($search != '') {
    $sql .= " AND (complaint_code LIKE ? OR title LIKE ? OR location LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status != '') {
    $sql .= " AND status = ?";
    $params[] = $status;
}
if ($category != '') {
    $sql .= " AND category = ?";
    $params[] = $category;
}

if ($sort == 'old') {
    $sql .= " ORDER BY created_at ASC";
} elseif ($sort == 'status') {
    $sql .= " ORDER BY status ASC, created_at DESC";
} else {
    $sql .= " ORDER BY created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$active_nav = 'complaints';
$crumb_title = 'My Complaints';
$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>My Complaints — Campus Resolve</title>
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/student-sidebar.php'; ?>
    <div class="app-body">
      <?php require __DIR__ . '/../includes/header.php'; ?>
      <main class="app-main">
        <div class="page-head list-head">
          <h1>My Complaints</h1>
          <a class="button primary" href="submit_complaint.php">+ New Complaint</a>
        </div>

        <?php if ($flash): ?>
          <div class="form-alert <?php if ($flash['type'] == 'success') echo 'success'; ?>">
            <?php echo e($flash['message']); ?>
          </div>
        <?php endif; ?>

        <section class="panel table-panel">
          <form class="table-controls" method="GET" action="complaints.php">
            <input name="q" value="<?php echo e($search); ?>" placeholder="Search..." />
            <select name="status">
              <option value="">All statuses</option>
              <option value="Pending" <?php if ($status == 'Pending') echo 'selected'; ?>>Pending</option>
              <option value="In Progress" <?php if ($status == 'In Progress') echo 'selected'; ?>>In Progress</option>
              <option value="Resolved" <?php if ($status == 'Resolved') echo 'selected'; ?>>Resolved</option>
              <option value="Rejected" <?php if ($status == 'Rejected') echo 'selected'; ?>>Rejected</option>
            </select>
            <select name="category">
              <option value="">All categories</option>
              <option value="Infrastructure" <?php if ($category == 'Infrastructure') echo 'selected'; ?>>Infrastructure</option>
              <option value="IT" <?php if ($category == 'IT') echo 'selected'; ?>>IT</option>
              <option value="Facilities" <?php if ($category == 'Facilities') echo 'selected'; ?>>Facilities</option>
              <option value="Laboratory" <?php if ($category == 'Laboratory') echo 'selected'; ?>>Laboratory</option>
              <option value="Other" <?php if ($category == 'Other') echo 'selected'; ?>>Other</option>
            </select>
            <select name="sort">
              <option value="new" <?php if ($sort == 'new') echo 'selected'; ?>>Newest first</option>
              <option value="old" <?php if ($sort == 'old') echo 'selected'; ?>>Oldest first</option>
              <option value="status" <?php if ($sort == 'status') echo 'selected'; ?>>Status</option>
            </select>
            <button class="button secondary small" type="submit">Filter</button>
            <a class="button secondary small" href="complaints.php">Reset</a>
          </form>

          <?php if (empty($complaints)): ?>
            <p>No complaints found.</p>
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
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($complaints as $row): ?>
                    <tr>
                      <td><?php echo e($row['complaint_code']); ?></td>
                      <td><?php echo e($row['title']); ?></td>
                      <td><?php echo e($row['category']); ?></td>
                      <td><?php echo e(format_date($row['created_at'], true)); ?></td>
                      <td><?php echo status_badge($row['status']); ?></td>
                      <td>
                        <a href="complaint_details.php?id=<?php echo $row['id']; ?>">View</a>
                        <?php if ($row['status'] == 'Pending'): ?>
                          | <a href="submit_complaint.php?id=<?php echo $row['id']; ?>">Edit</a>
                          | <form method="post" style="display:inline;" onsubmit="return confirm('Delete this complaint?');">
                              <?php echo csrf_field(); ?>
                              <input type="hidden" name="complaint_id" value="<?php echo $row['id']; ?>" />
                              <button type="submit" style="background:none;border:0;color:red;cursor:pointer;">Delete</button>
                            </form>
                        <?php endif; ?>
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
