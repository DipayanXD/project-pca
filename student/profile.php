<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check_student.php';

$user = current_user();
$user_id = $user['id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

// Count student's reports for profile summary card
$stmt1 = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ?");
$stmt1->execute([$user_id]);
$total_reports = $stmt1->fetchColumn();

$stmt2 = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'Resolved'");
$stmt2->execute([$user_id]);
$resolved_reports = $stmt2->fetchColumn();

$error = '';
$name = $student['name'];
$email = $student['email'];
$department = $student['department'];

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
    } elseif ($new_pass != '' && !password_verify($old_pass, $student['password'])) {
        $error = 'Current password is wrong.';
    } elseif ($new_pass != '' && strlen($new_pass) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new_pass != '' && $new_pass != $confirm_pass) {
        $error = 'New passwords do not match.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $user_id]);

        if ($check->fetch()) {
            $error = 'This email is already used by another account.';
        } else {
            if ($new_pass != '') {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $up = $pdo->prepare("UPDATE users SET name = ?, email = ?, department = ?, password = ? WHERE id = ?");
                $up->execute([$name, $email, $department, $hash, $user_id]);
            } else {
                $up = $pdo->prepare("UPDATE users SET name = ?, email = ?, department = ? WHERE id = ?");
                $up->execute([$name, $email, $department, $user_id]);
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

$active_nav = 'profile';
$crumb_title = 'Profile';
$flash = get_flash();
$initials = user_initials($student['name']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Student Profile — Campus Resolve</title>
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/student-sidebar.php'; ?>
    <div class="app-body">
      <?php require __DIR__ . '/../includes/header.php'; ?>
      <main class="app-main">
        <h1>Your Profile</h1>

        <?php if ($flash): ?>
          <div class="form-alert <?php if ($flash['type'] == 'success') echo 'success'; ?>"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>

        <?php if ($error != ''): ?>
          <div class="form-alert"><?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="profile-layout">
          <aside class="panel profile-card">
            <div class="profile-cover student"></div>
            <div class="profile-card-body">
              <div class="profile-avatar-wrap">
                <span class="avatar profile-avatar student"><?php echo e($initials); ?></span>
              </div>
              <h2 class="profile-name"><?php echo e($student['name']); ?></h2>
              <p class="profile-email"><?php echo e($student['email']); ?></p>
              <div class="profile-badges">
                <span class="role-chip student">Student</span>
                <span class="id-badge"><?php echo e($student['user_code']); ?></span>
              </div>
              <div class="profile-stats-grid">
                <div class="profile-stat-box">
                  <span class="stat-number"><?php echo $total_reports; ?></span>
                  <span class="stat-label">My Reports</span>
                </div>
                <div class="profile-stat-box">
                  <span class="stat-number"><?php echo $resolved_reports; ?></span>
                  <span class="stat-label">Resolved</span>
                </div>
              </div>
              <div class="profile-meta-list">
                <div class="profile-meta-item">
                  <span class="meta-label">Department</span>
                  <span class="meta-value"><?php echo e($student['department']); ?></span>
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
                <select name="department">
                  <option value="">Select department</option>
                  <?php foreach (get_departments() as $dept): ?>
                    <option value="<?php echo e($dept); ?>" <?php if ($department == $dept) echo 'selected'; ?>>
                      <?php echo e($dept); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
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
