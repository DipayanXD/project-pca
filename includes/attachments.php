<?php
// Make sure the attachment file exists inside uploads/complaints
function complaint_attachment_file($stored_path) {
    if (empty($stored_path)) {
        return null;
    }
    $filename = basename($stored_path);
    $file = __DIR__ . '/../uploads/complaints/' . $filename;
    if (is_file($file)) {
        return $file;
    }
    return null;
}

// Return image MIME type if file is jpg, png, or webp
function complaint_attachment_image_mime($file) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $mime = mime_content_type($file);

    if (($ext == 'jpg' || $ext == 'jpeg') && $mime == 'image/jpeg') {
        return 'image/jpeg';
    }
    if ($ext == 'png' && $mime == 'image/png') {
        return 'image/png';
    }
    if ($ext == 'webp' && $mime == 'image/webp') {
        return 'image/webp';
    }
    return null;
}
?>
