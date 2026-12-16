<?php
// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Return logged-in user array or null
function current_user() {
    if (isset($_SESSION['user'])) {
        return $_SESSION['user'];
    }
    return null;
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

// Check if user is an admin
function is_admin() {
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

// Check if user is a student
function is_student() {
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'student';
}

// Save a flash message in session
function set_flash($message, $type = 'info') {
    $_SESSION['flash'] = [
        'message' => $message,
        'type'    => $type
    ];
}

// Read flash message (cached for the current page so both alert and toast receive it)
function get_flash() {
    static $saved = null;
    if (isset($_SESSION['flash'])) {
        $saved = $_SESSION['flash'];
        unset($_SESSION['flash']);
    }
    return $saved;
}

// Create or return CSRF token for forms
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

// Hidden input field for CSRF token
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

// Check submitted CSRF token
function validate_csrf() {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (is_string($token) && $token !== '' && isset($_SESSION['csrf_token'])) {
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    return false;
}

// Get first two letters of a person's name
function user_initials($name) {
    if (empty($name)) {
        return 'CR';
    }
    $words = explode(' ', trim($name));
    $letters = '';
    foreach ($words as $word) {
        if ($word != '') {
            $letters .= strtoupper(substr($word, 0, 1));
        }
        if (strlen($letters) >= 2) {
            break;
        }
    }
    if ($letters == '') {
        return 'CR';
    }
    return $letters;
}
?>
