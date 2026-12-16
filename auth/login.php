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
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!validate_csrf()) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($email == '' || $password == '') {
        $error = 'Please enter email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Allow alias like dipayan.das@admin.com -> dipayan@admin.com
        if (!$user && str_ends_with(strtolower($email), '@admin.com')) {
            $parts = explode('@', strtolower($email));
            $first = explode('.', $parts[0])[0];
            $stmt2 = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt2->execute([$first . '@admin.com']);
            $user = $stmt2->fetch();
        }

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] != 'active') {
                $error = 'Your account is inactive.';
            } else {
                unset($user['password']);
                $_SESSION['user'] = $user;
                set_flash('Welcome back, ' . $user['name'] . '!', 'success');

                if ($user['role'] == 'admin') {
                    header('Location: ../admin/dashboard.php');
                } else {
                    header('Location: ../student/dashboard.php');
                }
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Student Sign in — Campus Resolve</title>
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body class="auth-page">
  <header class="auth-top">
    <a class="brand" href="../index.php">Campus Resolve</a>
    <a class="back-button" href="../index.php">&larr; Back to home</a>
  </header>

  <main class="auth-main">
    <section class="auth-card">
      <div class="auth-copy">
        <p class="eyebrow">Student workspace</p>
        <h1>Sign in</h1>
        <p>Use your student email and password.</p>
      </div>

      <?php if ($flash): ?>
        <div class="form-alert <?php if ($flash['type'] == 'success') echo 'success'; ?>">
          <?php echo e($flash['message']); ?>
        </div>
      <?php endif; ?>

      <?php if ($error != ''): ?>
        <div class="form-alert"><?php echo e($error); ?></div>
      <?php endif; ?>

      <form method="POST" action="login.php" data-validate novalidate>
        <?php echo csrf_field(); ?>

        <label class="field">
          <span>Email address</span>
          <input name="email" type="email" value="<?php echo e($email); ?>" placeholder="name@campus.edu" required />
          <small class="error"></small>
        </label>

        <label class="field">
          <span>Password</span>
          <input name="password" type="password" placeholder="Enter your password" required />
          <small class="error"></small>
        </label>

        <button class="button primary full" type="submit">Sign in</button>
      </form>

      <p class="auth-switch">New here? <a href="register.php">Create an account</a></p>
      <p class="auth-switch">Admin? <a href="admin_login.php">Admin Sign in</a></p>
    </section>
  </main>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
