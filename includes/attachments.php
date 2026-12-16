<?php
// Make sure the attachment file exists inside uploads/complaints without path traversal
function complaint_attachment_file($stored_path) {
    if (empty($stored_path) || !is_string($stored_path) || !preg_match('~^uploads/complaints/[^/\\\\]+$~D', $stored_path)) {
        return null;
    }
    $folder = realpath(__DIR__ . '/../uploads/complaints');
    $file = realpath(__DIR__ . '/../' . $stored_path);
    if ($folder === false || $file === false || dirname($file) !== $folder || !is_file($file) || !is_readable($file)) {
        return null;
    }
    return $file;
}

// Return image MIME type if file extension and contents are jpg, png, or webp
function complaint_attachment_image_mime($file) {
    $types = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp'
    ];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (!isset($types[$ext]) || !is_file($file)) {
        return null;
    }
    $mime = mime_content_type($file);
    if ($mime === $types[$ext]) {
        return $mime;
    }
    return null;
}
?>
