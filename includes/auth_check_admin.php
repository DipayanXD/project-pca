<?php
// Check if the user is logged in as an admin
require_once __DIR__ . '/auth.php';

if (!isset($base)) {
    $base = '../';
}

if (!is_logged_in()) {
    set_flash('Please sign in as administrator to access this area.', 'info');
    header('Location: ' . $base . 'auth/admin_login.php');
    exit;
}

if (!is_admin()) {
    set_flash('Access restricted to administrators.', 'error');
    header('Location: ' . $base . 'student/dashboard.php');
    exit;
}
?>
