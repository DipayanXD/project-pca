<?php
if (!isset($base)) {
    $base = './';
}
$user = current_user();
$name = 'Administrator';
if (isset($user['name'])) {
    $name = $user['name'];
}
$initials = user_initials($name);
if (!isset($active_nav)) {
    $active_nav = '';
}
?>
<aside class="sidebar">
  <div>
    <a class="brand" href="<?php echo $base; ?>index.php">Campus Resolve</a>
    <p class="workspace-label">Admin workspace</p>
    <nav>
      <a class="side-link <?php if ($active_nav == 'admin-dashboard') echo 'active'; ?>" href="<?php echo $base; ?>admin/dashboard.php">Dashboard</a>
      <a class="side-link <?php if ($active_nav == 'admin-complaints') echo 'active'; ?>" href="<?php echo $base; ?>admin/complaints.php">All Complaints</a>
      <a class="side-link <?php if ($active_nav == 'users') echo 'active'; ?>" href="<?php echo $base; ?>admin/users.php">Users</a>
      <a class="side-link <?php if ($active_nav == 'admin-profile') echo 'active'; ?>" href="<?php echo $base; ?>admin/profile.php">Profile</a>
    </nav>
  </div>
  <div class="sidebar-bottom">
    <a class="side-link" href="<?php echo $base; ?>auth/logout.php">Sign out</a>
    <a class="sidebar-user" href="<?php echo $base; ?>admin/profile.php">
      <span class="avatar"><?php echo e($initials); ?></span>
      <div><strong><?php echo e($name); ?></strong><small>Administrator</small></div>
    </a>
  </div>
</aside>
