<?php
if (!isset($base)) {
    $base = './';
}
$user = current_user();
$name = 'Student';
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
    <p class="workspace-label">Student workspace</p>
    <nav>
      <a class="side-link <?php if ($active_nav == 'dashboard') echo 'active'; ?>" href="<?php echo $base; ?>student/dashboard.php">Dashboard</a>
      <a class="side-link <?php if ($active_nav == 'complaints') echo 'active'; ?>" href="<?php echo $base; ?>student/complaints.php">My Complaints</a>
      <a class="side-link <?php if ($active_nav == 'submit-complaint') echo 'active'; ?>" href="<?php echo $base; ?>student/submit_complaint.php">Submit Complaint</a>
      <a class="side-link <?php if ($active_nav == 'profile') echo 'active'; ?>" href="<?php echo $base; ?>student/profile.php">Profile</a>
    </nav>
  </div>
  <div class="sidebar-bottom">
    <a class="side-link" href="<?php echo $base; ?>auth/logout.php">Sign out</a>
    <a class="sidebar-user" href="<?php echo $base; ?>student/profile.php">
      <span class="avatar"><?php echo e($initials); ?></span>
      <div><strong><?php echo e($name); ?></strong><small>Student</small></div>
    </a>
  </div>
</aside>
