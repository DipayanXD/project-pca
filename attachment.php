<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/attachments.php';
require_once __DIR__ . '/config/db_connect.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit('Please sign in to view this attachment.');
}

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}
if ($id < 1) {
    http_response_code(404);
    exit('Attachment not found.');
}

$user = current_user();

// Check permission: admin can view any complaint file, student can view only their own
$stmt = $pdo->prepare("
    SELECT complaints.attachment
    FROM complaints
    JOIN users ON users.id = ?
    WHERE complaints.id = ?
      AND users.status = 'active'
      AND (users.role = 'admin' OR (users.role = 'student' AND complaints.user_id = users.id))
");
$stmt->execute([$user['id'], $id]);
$attachment = $stmt->fetchColumn();

$file = null;
if ($attachment) {
    $file = complaint_attachment_file($attachment);
}
if ($file == null) {
    http_response_code(404);
    exit('Attachment not available.');
}

$image_mime = complaint_attachment_image_mime($file);
$download = false;
if ((isset($_GET['download']) && $_GET['download'] == '1') || $image_mime == null) {
    $download = true;
}

$content_type = 'application/octet-stream';
if ($image_mime != null) {
    $content_type = $image_mime;
}

$disposition = 'inline';
if ($download) {
    $disposition = 'attachment';
}

$filename = basename($file);
header('Content-Type: ' . $content_type);
header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
header('Content-Length: ' . filesize($file));
readfile($file);
exit;
?>
