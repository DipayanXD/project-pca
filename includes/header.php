<?php
if (!isset($base)) {
    $base = './';
}
$user = current_user();
$name = 'User';
if (isset($user['name'])) {
    $name = $user['name'];
}
$email = '';
if (isset($user['email'])) {
    $email = $user['email'];
}
$parts = explode(' ', trim($name));
$first_name = $parts[0];
$initials = user_initials($name);

if (is_admin()) {
    $profile_link = $base . 'admin/profile.php';
    $dashboard_link = $base . 'admin/dashboard.php';
    $role_label = 'Administrator';
    $role_class = 'admin';
} else {
    $profile_link = $base . 'student/profile.php';
    $dashboard_link = $base . 'student/dashboard.php';
    $role_label = 'Student';
    $role_class = 'student';
}

if (!isset($crumb_title)) {
    $crumb_title = 'Dashboard';
}
?>
<header class="app-header">
  <button class="mobile-menu" data-mobile-nav>&#9776;</button>
  <div class="crumb">Campus Resolve <span>/</span> <?php echo e($crumb_title); ?></div>
  <div class="header-actions">
    <?php if (is_admin()): ?>
      <span class="icon-button notification-indicator" role="img" aria-label="Notifications" title="Notifications">
        <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
      </span>
    <?php endif; ?>
    <div class="user-dropdown-wrapper">
      <button class="user-menu" type="button" id="user-menu-button" aria-expanded="false">
        <span class="avatar"><?php echo e($initials); ?></span>
        <span class="user-name"><?php echo e($first_name); ?></span>
        <span>&#9662;</span>
      </button>
      <div class="user-dropdown-menu" id="user-dropdown-menu">
        <div class="user-dropdown-header">
          <div class="user-dropdown-avatar"><?php echo e($initials); ?></div>
          <div class="user-dropdown-info">
            <strong><?php echo e($name); ?></strong>
            <span><?php echo e($email); ?></span>
            <span class="role-badge <?php echo $role_class; ?>"><?php echo $role_label; ?></span>
          </div>
        </div>
        <div class="user-dropdown-divider"></div>
        <a class="user-dropdown-item" href="<?php echo e($profile_link); ?>">Your Profile</a>
        <a class="user-dropdown-item" href="<?php echo e($dashboard_link); ?>">Dashboard</a>
        <div class="user-dropdown-divider"></div>
        <a class="user-dropdown-item danger" href="<?php echo $base; ?>auth/logout.php">Sign out</a>
      </div>
    </div>
  </div>
</header>
