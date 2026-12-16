<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth_check_admin.php';
require_once __DIR__ . '/../includes/helpers.php';

$search = '';
if (isset($_GET['q'])) {
    $search = trim($_GET['q']);
}
$role = '';
if (isset($_GET['role'])) {
    $role = trim($_GET['role']);
}

$sql = "SELECT id, user_code, name, email, role, department, status, created_at FROM users WHERE 1=1";
$params = [];

if ($search != '') {
    $sql .= " AND (name LIKE ? OR email LIKE ? OR user_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($role == 'student' || $role == 'admin') {
    $sql .= " AND role = ?";
    $params[] = $role;
}

$sql .= " ORDER BY role ASC, created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$active_nav = 'users';
$crumb_title = 'Users';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Users</title>
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/styles.css" />
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="app-body">
      <?php require __DIR__ . '/../includes/header.php'; ?>
      <main class="app-main">
        <h1>Users</h1>

        <section class="panel table-panel">
          <form class="table-controls" method="GET" action="users.php">
            <input class="table-search" type="search" name="q" value="<?php echo e($search); ?>" placeholder="Search name or email" aria-label="Search users" />
            <div class="filter-row">
              <select name="role" aria-label="Filter by role">
                <option value="">All roles</option>
                <option value="student" <?php if ($role == 'student') echo 'selected'; ?>>Student</option>
                <option value="admin" <?php if ($role == 'admin') echo 'selected'; ?>>Administrator</option>
              </select>
              <button class="button secondary small" type="submit">Search</button>
              <a class="button secondary small" href="users.php">Reset</a>
            </div>
          </form>

          <?php if (empty($users)): ?>
            <p>No users found.</p>
          <?php else: ?>
            <div class="responsive-table">
              <table>
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($users as $row): ?>
                    <tr>
                      <td><?php echo e($row['user_code']); ?></td>
                      <td><?php echo e($row['name']); ?></td>
                      <td><?php echo e($row['email']); ?></td>
                      <td><?php echo e($row['role']); ?></td>
                      <td><?php echo e(format_date($row['created_at'], true)); ?></td>
                      <td><?php echo e($row['status']); ?></td>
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
