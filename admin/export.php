<?php
if (!isset($base)) {
    $base = '../';
}
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth_check_admin.php';

$complaints = $pdo->query("
    SELECT complaints.complaint_code, complaints.title, complaints.category,
           complaints.location, complaints.status, users.name AS student_name,
           users.email AS student_email, complaints.description, complaints.created_at
    FROM complaints
    LEFT JOIN users ON complaints.user_id = users.id
    ORDER BY complaints.created_at DESC
")->fetchAll();

if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="complaints.csv"');

$file = fopen('php://output', 'w');
fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
fputcsv($file, ['Code', 'Title', 'Category', 'Location', 'Status', 'Student', 'Email', 'Description', 'Date']);

foreach ($complaints as $row) {
    fputcsv($file, [
        $row['complaint_code'],
        $row['title'],
        $row['category'],
        $row['location'],
        $row['status'],
        $row['student_name'],
        $row['student_email'],
        $row['description'],
        $row['created_at']
    ]);
}

fclose($file);
exit;
?>
