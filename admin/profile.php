<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth_check_admin.php';
require_once __DIR__ . '/../includes/helpers.php';

$user = current_user();
$admin_id = $user['id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Count system stats for profile summary card
$total_complaints = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$total_students = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();

$error = '';
$name = $admin['name'];
$email = $admin['email'];
$department = $admin['department'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $department = trim((string) ($_POST['department'] ?? ''));
    $old_pass = (string) ($_POST['current_password'] ?? '');
    $new_pass = (string) ($_POST['new_password'] ?? '');
    $confirm_pass = (string) ($_POST['confirm_password'] ?? '');

    if (!validate_csrf()) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($name == '' || $email == '') {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($new_pass != '' && !password_verify($old_pass, $admin['password'])) {
        $error = 'Current password is wrong.';
    } elseif ($new_pass != '' && strlen($new_pass) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new_pass != '' && $new_pass != $confirm_pass) {
        $error = 'New passwords do not match.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $admin_id]);

        if ($check->fetch()) {
            $error = 'This email is already used by another account.';
        } else {
            if ($new_pass != '') {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $up = $pdo->prepare("UPDATE users SET name = ?, email = ?, department = ?, password = ? WHERE id = ?");
                $up->execute([$name, $email, $department, $hash, $admin_id]);
            } else {
                $up = $pdo->prepare("UPDATE users SET name = ?, email = ?, department = ? WHERE id = ?");
                $up->execute([$name, $email, $department, $admin_id]);
            }

            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['department'] = $department;

            set_flash('Profile updated.', 'success');
            header('Location: profile.php');
            exit;
        }
    }
}

$active_nav = 'admin-profile';
$crumb_title = 'Profile';
$flash = get_flash();
$initials = user_initials($admin['name']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Admin Profile</title>
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/styles.css" />
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="app-body">
      <?php require __DIR__ . '/../includes/header.php'; ?>
      <main class="app-main">
        <h1>Admin Profile</h1>

        <?php if ($flash): ?>
          <div class="form-alert <?php if ($flash['type'] == 'success') echo 'success'; ?>"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>

        <?php if ($error != ''): ?>
          <div class="form-alert"><?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="profile-layout">
          <aside class="panel profile-card">
            <div class="profile-cover"></div>
            <div class="profile-card-body">
              <div class="profile-avatar-wrap">
                <span class="avatar profile-avatar"><?php echo e($initials); ?></span>
              </div>
              <h2 class="profile-name"><?php echo e($admin['name']); ?></h2>
              <p class="profile-email"><?php echo e($admin['email']); ?></p>
              <div class="profile-badges">
                <span class="role-chip admin">Administrator</span>
                <span class="id-badge"><?php echo e($admin['user_code']); ?></span>
              </div>
              <div class="profile-stats-grid">
                <div class="profile-stat-box">
                  <span class="stat-number"><?php echo $total_complaints; ?></span>
                  <span class="stat-label">Complaints</span>
                </div>
                <div class="profile-stat-box">
                  <span class="stat-number"><?php echo $total_students; ?></span>
                  <span class="stat-label">Students</span>
                </div>
              </div>
              <div class="profile-meta-list">
                <div class="profile-meta-item">
                  <span class="meta-label">Department</span>
                  <span class="meta-value"><?php echo e($admin['department']); ?></span>
                </div>
                <div class="profile-meta-item">
                  <span class="meta-label">Account Status</span>
                  <span class="meta-value status-active"><span class="status-dot"></span>Active</span>
                </div>
              </div>
            </div>
          </aside>

          <div class="panel profile-form-panel">
            <form class="profile-form" method="post" data-validate novalidate>
              <?php echo csrf_field(); ?>

              <label class="field">
                <span>Full Name</span>
                <input name="name" value="<?php echo e($name); ?>" required />
                <small class="error"></small>
              </label>

              <label class="field">
                <span>Email</span>
                <input name="email" type="email" value="<?php echo e($email); ?>" required />
                <small class="error"></small>
              </label>

              <label class="field">
                <span>Department</span>
                <input name="department" value="<?php echo e($department); ?>" />
              </label>

              <h3>Change Password (Optional)</h3>

              <label class="field">
                <span>Current Password</span>
                <input name="current_password" type="password" />
              </label>

              <label class="field">
                <span>New Password</span>
                <input name="new_password" type="password" />
              </label>

              <label class="field">
                <span>Confirm New Password</span>
                <input name="confirm_password" type="password" />
              </label>

              <button class="button primary" type="submit">Save</button>
            </form>
          </div>
        </section>
      </main>
    </div>
  </div>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
