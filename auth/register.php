<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_logged_in()) {
    if (is_admin()) {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ../student/dashboard.php');
    }
    exit;
}

$error = '';
$name = '';
$email = '';
$department = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $department = trim((string) ($_POST['department'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirmPassword'] ?? '');

    if (!validate_csrf()) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($name == '' || $email == '' || $department == '' || $password == '') {
        $error = 'All fields are required.';
    } elseif (!in_array($department, get_departments())) {
        $error = 'Please select a valid department.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password != $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $role = 'student';
            do {
                $user_code = 'ST-' . random_int(2100, 9999);
                $codeCheck = $pdo->prepare("SELECT id FROM users WHERE user_code = ?");
                $codeCheck->execute([$user_code]);
            } while ($codeCheck->fetch());
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (user_code, name, email, password, role, department, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$user_code, $name, $email, $hash, $role, $department]);
            $new_id = (int) $pdo->lastInsertId();

            $_SESSION['user'] = [
                'id'         => $new_id,
                'user_code'  => $user_code,
                'name'       => $name,
                'email'      => $email,
                'role'       => $role,
                'department' => $department,
                'status'     => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ];

            set_flash('Account created successfully!', 'success');
            header('Location: ../student/dashboard.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Create account — Campus Resolve</title>
  <link rel="stylesheet" href="../assets/css/styles.css" />
  <style>
    .strength { display: flex; align-items: center; justify-content: space-between; font-size: 12px; margin: 4px 0 18px; color: #525c6a; }
    .strength div { display: flex; gap: 4px; }
    .strength i { display: block; width: 24px; height: 4px; border-radius: 3px; background: #e2e8f0; }
    .strength[data-score="1"] i:nth-child(1) { background: #dc2626; }
    .strength[data-score="2"] i:nth-child(-n + 2) { background: #d97706; }
    .strength[data-score="3"] i:nth-child(-n + 3) { background: #2563eb; }
    .strength[data-score="4"] i:nth-child(-n + 4) { background: #16a34a; }
  </style>
</head>
<body class="auth-page">
  <header class="auth-top">
    <a class="brand" href="../index.php">Campus Resolve</a>
    <a class="back-button" href="../index.php">&larr; Back to home</a>
  </header>

  <main class="auth-main">
    <section class="auth-card">
      <div class="auth-copy">
        <p class="eyebrow">Create your account</p>
        <h1>Student Registration</h1>
        <p>Create an account to submit and track complaints.</p>
      </div>

      <?php if ($error != ''): ?>
        <div class="form-alert"><?php echo e($error); ?></div>
      <?php endif; ?>

      <form method="POST" action="register.php" data-validate novalidate>
        <?php echo csrf_field(); ?>

        <label class="field">
          <span>Full name</span>
          <input name="name" type="text" value="<?php echo e($name); ?>" placeholder="Enter your full name" required />
          <small class="error"></small>
        </label>

        <label class="field">
          <span>Email address</span>
          <input name="email" type="email" value="<?php echo e($email); ?>" placeholder="name@campus.edu" required />
          <small class="error"></small>
        </label>

        <label class="field">
          <span>Department</span>
          <select name="department" required>
            <option value="">Select your department</option>
            <?php foreach (get_departments() as $dept): ?>
              <option value="<?php echo e($dept); ?>" <?php if ($department == $dept) echo 'selected'; ?>>
                <?php echo e($dept); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="error"></small>
        </label>

        <label class="field">
          <span>Password</span>
          <input id="register-password" name="password" type="password" placeholder="Minimum 6 characters" required />
          <small class="error"></small>
        </label>

        <label class="field">
          <span>Confirm password</span>
          <input name="confirmPassword" type="password" placeholder="Re-enter password" required />
          <small class="error"></small>
        </label>

        <div class="strength" id="password-strength-container">
          <span>Password strength <strong class="strength-label" id="strength-label"></strong></span>
          <div><i></i><i></i><i></i><i></i></div>
        </div>

        <button class="button primary full" type="submit">Create account</button>
      </form>

      <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
    </section>
  </main>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
