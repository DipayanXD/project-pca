<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth_check_admin.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validate_csrf()) {
        set_flash('Invalid security token. Please try again.', 'error');
        header('Location: complaints.php');
        exit;
    }

    $id = filter_var($_POST['complaint_id'] ?? null, FILTER_VALIDATE_INT);
    $status = trim((string) ($_POST['status'] ?? ''));
    $allowed = ['Pending', 'In Progress', 'Resolved', 'Rejected'];

    if ($id && $id > 0 && in_array($status, $allowed, true)) {
        $check = $pdo->prepare("SELECT id FROM complaints WHERE id = ?");
        $check->execute([$id]);

        if ($check->fetch()) {
            // Update complaint status
            $stmt = $pdo->prepare("UPDATE complaints SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $id]);

            // Save history in complaint_updates
            $user = current_user();
            $admin_id = (int) $user['id'];
            $remark = "Status updated to $status by administrator.";

            $log = $pdo->prepare("INSERT INTO complaint_updates (complaint_id, admin_id, status, remark, created_at) VALUES (?, ?, ?, ?, NOW())");
            $log->execute([$id, $admin_id, $status, $remark]);

            set_flash("Status updated to $status.", 'success');
        } else {
            set_flash('Complaint not found.', 'error');
        }
    } else {
        set_flash('Invalid complaint or status.', 'error');
    }
}

header('Location: complaints.php');
exit;
?>
