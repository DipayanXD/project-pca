<?php
// Escape text so HTML displays safely
function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Return colored badge for complaint status
function status_badge($status) {
    $text = strtolower(trim($status));
    $class = 'pending';
    $label = 'Pending';

    if ($text == 'in progress') {
        $class = 'in-progress';
        $label = 'In Progress';
    } elseif ($text == 'resolved') {
        $class = 'resolved';
        $label = 'Resolved';
    } elseif ($text == 'rejected') {
        $class = 'rejected';
        $label = 'Rejected';
    }

    return '<span class="status ' . $class . '"><i></i>' . $label . '</span>';
}

// Format date like "Sep 10" or "Sep 10, 2026"
function format_date($datetime, $show_year = false) {
    if (empty($datetime)) {
        return '';
    }
    $time = strtotime($datetime);
    if ($show_year) {
        return date('M j, Y', $time);
    }
    return date('M j', $time);
}

// Format date and time like "Sep 10, 2:15 PM"
function format_datetime($datetime) {
    if (empty($datetime)) {
        return '';
    }
    return date('M j, g:i A', strtotime($datetime));
}

// List of 12 campus departments
function get_departments() {
    return [
        'Computer Science & Engineering (CSE)',
        'Information Technology (IT)',
        'Computer Applications (BCA)',
        'Electronics & Communication Engineering (ECE)',
        'Electrical Engineering (EE)',
        'Mechanical Engineering (ME)',
        'Civil Engineering',
        'Electronics & Instrumentation Engineering (EIE)',
        'Food Technology',
        'Business Management',
        'Media Science',
        'Hospitality Management',
    ];
}
?>
