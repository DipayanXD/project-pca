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
    <a class="brand" href="<?php echo $base; ?>index.php"><span class="brand-mark" aria-hidden="true">C</span>Campus Resolve</a>
    <p class="workspace-label">Admin workspace</p>
    <nav>
      <a class="side-link <?php if ($active_nav == 'admin-dashboard') echo 'active'; ?>" href="<?php echo $base; ?>admin/dashboard.php"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="11" width="7" height="10" rx="2"/><rect x="3" y="14" width="8" height="7" rx="2"/></svg>Dashboard</a>
      <a class="side-link <?php if ($active_nav == 'admin-complaints') echo 'active'; ?>" href="<?php echo $base; ?>admin/complaints.php"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M8 4h8l3 3v13H5V4h3Z"/><path d="M9 4v4h6V4M9 13h6M9 17h6"/></svg>All Complaints</a>
      <a class="side-link <?php if ($active_nav == 'users') echo 'active'; ?>" href="<?php echo $base; ?>admin/users.php"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M16 20v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V20M9.5 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM16 4.2a3.5 3.5 0 0 1 0 6.8m2 3.5a4 4 0 0 1 3 4V20"/></svg>Users</a>
      <a class="side-link <?php if ($active_nav == 'admin-profile') echo 'active'; ?>" href="<?php echo $base; ?>admin/profile.php"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1.5a7 7 0 0 1 14 0V21Z"/></svg>Profile</a>
    </nav>
  </div>
  <div class="sidebar-bottom">
    <a class="side-link" href="<?php echo $base; ?>auth/logout.php"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg>Sign out</a>
    <a class="sidebar-user" href="<?php echo $base; ?>admin/profile.php">
      <span class="avatar"><?php echo e($initials); ?></span>
      <div><strong><?php echo e($name); ?></strong><small>Administrator</small></div>
    </a>
  </div>
</aside>
