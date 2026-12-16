<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/attachments.php';
require_once __DIR__ . '/../includes/auth_check_student.php';

$user = current_user();
$user_id = $user['id'];
$categories = ['Infrastructure', 'IT', 'Facilities', 'Laboratory', 'Other'];

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    $id = 0;
}
$is_editing = false;
$existing = null;

$title = '';
$category = '';
$location = '';
$description = '';
$error = '';

// Load existing complaint if editing
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $existing = $stmt->fetch();

    if (!$existing) {
        header('Location: complaints.php');
        exit;
    }
    if ($existing['status'] != 'Pending') {
        set_flash('Only pending complaints can be edited.', 'error');
        header("Location: complaint_details.php?id=$id");
        exit;
    }

    $is_editing = true;
    $title = $existing['title'];
    $category = $existing['category'];
    $location = $existing['location'];
    $description = $existing['description'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    $location = trim((string) ($_POST['location'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $remove_attachment = isset($_POST['remove_attachment']);

    if (!validate_csrf()) {
        $error = 'Invalid security token. Please try again.';
    } elseif (strlen($title) < 5) {
        $error = 'Title must be at least 5 characters.';
    } elseif (!in_array($category, $categories)) {
        $error = 'Please select a valid category.';
    } elseif ($location == '') {
        $error = 'Location is required.';
    } elseif (strlen($description) < 10) {
        $error = 'Description must be at least 10 characters.';
    }

    // Validate optional file upload (extension + MIME type + max 10 MB)
    $uploaded_path = null;
    if ($error == '' && isset($_FILES['attachment']) && $_FILES['attachment']['error'] != UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['attachment'];
        $allowed_mimes = [
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp'
        ];

        if ($file['error'] != UPLOAD_ERR_OK) {
            $error = 'File upload failed.';
        } elseif ($file['size'] > 10 * 1024 * 1024) {
            $error = 'File must be under 10 MB.';
        } else {
            $mime = mime_content_type($file['tmp_name']);
            if (!isset($allowed_mimes[$mime])) {
                $error = 'Only PDF, JPG, PNG, or WebP files are allowed.';
            } else {
                $folder = dirname(__DIR__) . '/uploads/complaints';
                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }
                $new_name = bin2hex(random_bytes(16)) . '.' . $allowed_mimes[$mime];
                if (move_uploaded_file($file['tmp_name'], $folder . '/' . $new_name)) {
                    $uploaded_path = 'uploads/complaints/' . $new_name;
                } else {
                    $error = 'Could not save uploaded file.';
                }
            }
        }
    }

    if ($error == '') {
        if ($is_editing) {
            $attachment = $existing['attachment'];
            $old_file = null;
            if ($uploaded_path != null) {
                $attachment = $uploaded_path;
                $old_file = complaint_attachment_file($existing['attachment']);
            } elseif ($remove_attachment) {
                $attachment = null;
                $old_file = complaint_attachment_file($existing['attachment']);
            }

            $up = $pdo->prepare("UPDATE complaints SET title = ?, category = ?, location = ?, description = ?, attachment = ? WHERE id = ? AND user_id = ? AND status = 'Pending'");
            $up->execute([$title, $category, $location, $description, $attachment, $id, $user_id]);

            if ($old_file !== null && is_file($old_file)) {
                unlink($old_file);
            }

            $log = $pdo->prepare("INSERT INTO complaint_updates (complaint_id, admin_id, status, remark) VALUES (?, NULL, 'Submitted', 'Complaint updated by student.')");
            $log->execute([$id]);

            set_flash('Complaint updated.', 'success');
            header("Location: complaint_details.php?id=$id");
            exit;
        } else {
            do {
                $code = 'CR-' . random_int(1050, 9999);
                $codeCheck = $pdo->prepare("SELECT id FROM complaints WHERE complaint_code = ?");
                $codeCheck->execute([$code]);
            } while ($codeCheck->fetch());

            $ins = $pdo->prepare("INSERT INTO complaints (complaint_code, user_id, title, category, location, description, attachment, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
            $ins->execute([$code, $user_id, $title, $category, $location, $description, $uploaded_path]);
            $new_id = (int) $pdo->lastInsertId();

            $log = $pdo->prepare("INSERT INTO complaint_updates (complaint_id, admin_id, status, remark) VALUES (?, NULL, 'Submitted', 'Complaint registered in system.')");
            $log->execute([$new_id]);

            set_flash("Complaint submitted! Code: $code", 'success');
            header("Location: complaint_details.php?id=$new_id");
            exit;
        }
    }
}

$active_nav = 'submit-complaint';
$crumb_title = 'Submit Complaint';
$page_heading = 'Submit a Complaint';
$button_text = 'Submit Complaint';
if ($is_editing) {
    $crumb_title = 'Edit Complaint';
    $page_heading = 'Edit Complaint';
    $button_text = 'Save Changes';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?php echo $crumb_title; ?> — Campus Resolve</title>
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/student-sidebar.php'; ?>
    <div class="app-body">
      <?php require __DIR__ . '/../includes/header.php'; ?>
      <main class="app-main">
        <h1><?php echo $page_heading; ?></h1>

        <?php if ($error != ''): ?>
          <div class="form-alert"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form class="complaint-form panel" method="post" action="submit_complaint.php<?php if ($is_editing) echo '?id=' . $id; ?>" enctype="multipart/form-data" data-validate novalidate>
          <?php echo csrf_field(); ?>

          <label class="field">
            <span>Title</span>
            <input name="title" value="<?php echo e($title); ?>" placeholder="e.g. Fan not working" required />
            <small class="error"></small>
          </label>

          <label class="field">
            <span>Category</span>
            <select name="category" required>
              <option value="">Select category</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?php echo e($cat); ?>" <?php if ($category == $cat) echo 'selected'; ?>><?php echo e($cat); ?></option>
              <?php endforeach; ?>
            </select>
            <small class="error"></small>
          </label>

          <label class="field">
            <span>Location</span>
            <input name="location" value="<?php echo e($location); ?>" placeholder="e.g. Room 204" required />
            <small class="error"></small>
          </label>

          <label class="field">
            <span>Description</span>
            <textarea name="description" rows="4" placeholder="Describe the problem..." required><?php echo e($description); ?></textarea>
            <small class="error"></small>
          </label>

          <label class="field">
            <span>Attachment (Optional, PDF/Image up to 10 MB)</span>
            <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" />
          </label>

          <?php if ($is_editing && !empty($existing['attachment'])): ?>
            <p>
              Current file: <a href="../attachment.php?id=<?php echo $id; ?>" target="_blank">View</a>
              <label><input type="checkbox" name="remove_attachment" value="1" /> Remove attachment</label>
            </p>
          <?php endif; ?>

          <button class="button primary" type="submit"><?php echo $button_text; ?></button>
        </form>
      </main>
    </div>
  </div>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
