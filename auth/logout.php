<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';

$_SESSION = [];
if (session_status() == PHP_SESSION_ACTIVE) {
    session_destroy();
}

session_start();
set_flash('You have been signed out.', 'info');
header('Location: login.php');
exit;
?>
