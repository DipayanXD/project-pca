<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/auth_check_admin.php';
require_once __DIR__ . '/../includes/helpers.php';

$user = current_user();
$admin_id = $user['id'];

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header('Location: complaints.php');
    exit;
}

// Get complaint and student info
$stmt = $pdo->prepare("
    SELECT complaints.*, users.name AS student_name, users.email AS student_email, users.department AS student_dept
    FROM complaints
    LEFT JOIN users ON complaints.user_id = users.id
    WHERE complaints.id = ?
");
$stmt->execute([$id]);
$complaint = $stmt->fetch();

if (!$complaint) {
    set_flash('Complaint not found.', 'error');
    header('Location: complaints.php');
    exit;
}

// Save status and remark when form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validate_csrf()) {
        set_flash('Invalid security token. Please try again.', 'error');
    } else {
        $status = trim((string) ($_POST['status'] ?? ''));
        $remark = trim((string) ($_POST['remark'] ?? ''));
        $allowed = ['Pending', 'In Progress', 'Resolved', 'Rejected'];

        if (in_array($status, $allowed, true)) {
            $stmt = $pdo->prepare("UPDATE complaints SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $id]);

            if ($remark == '') {
                $remark = "Status updated to $status by administrator.";
            }

            $log = $pdo->prepare("INSERT INTO complaint_updates (complaint_id, admin_id, status, remark, created_at) VALUES (?, ?, ?, ?, NOW())");
            $log->execute([$id, (int) $admin_id, $status, $remark]);

            set_flash("Complaint updated to $status.", 'success');
        } else {
            set_flash('Please select a valid status.', 'error');
        }
    }

    header("Location: complaint_details.php?id=$id");
    exit;
}

// Get timeline updates
$stmt2 = $pdo->prepare("
    SELECT complaint_updates.*, users.name AS admin_name
    FROM complaint_updates
    LEFT JOIN users ON complaint_updates.admin_id = users.id
    WHERE complaint_updates.complaint_id = ?
    ORDER BY complaint_updates.created_at ASC
");
$stmt2->execute([$id]);
$updates = $stmt2->fetchAll();

$active_nav = 'admin-complaints';
$crumb_title = $complaint['complaint_code'];
$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?php echo e($complaint['complaint_code']); ?></title>
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/styles.css" />
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/attachment-preview.css" />
  <script src="<?php echo $base; ?>assets/js/attachment-preview.js" defer></script>
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="app-body">
      <?php require __DIR__ . '/../includes/header.php'; ?>
      <main class="app-main">
        <a class="back-button" href="complaints.php">&larr; Back</a>

        <?php if ($flash): ?>
          <div class="form-alert <?php if ($flash['type'] == 'success') echo 'success'; ?>">
            <?php echo e($flash['message']); ?>
          </div>
        <?php endif; ?>

        <div class="detail-hero">
          <div>
            <p class="eyebrow"><?php echo e($complaint['complaint_code']); ?></p>
            <h1><?php echo e($complaint['title']); ?></h1>
            <p><?php echo e($complaint['category']); ?> · <?php echo e($complaint['location']); ?></p>
          </div>
          <div><?php echo status_badge($complaint['status']); ?></div>
        </div>

        <div class="detail-grid">
          <div class="detail-main">
            <section class="panel detail-section">
              <h2>Details</h2>
              <p class="detail-description"><?php echo nl2br(e($complaint['description'])); ?></p>
              <p><strong>Date:</strong> <?php echo e(format_date($complaint['created_at'], true)); ?></p>

              <?php if (!empty($complaint['attachment'])): ?>
                <div>
                  <strong>Attachment:</strong><br />
                  <?php require __DIR__ . '/../includes/attachment-preview.php'; ?>
                </div>
              <?php endif; ?>
            </section>

            <section class="panel detail-section">
              <h2>Timeline</h2>
              <ol class="timeline">
                <?php if (empty($updates)): ?>
                  <li class="complete">
                    <span>✓</span>
                    <div><strong>Submitted</strong> <small><?php echo e(format_datetime($complaint['created_at'])); ?></small></div>
                  </li>
                <?php else: ?>
                  <?php foreach ($updates as $u): ?>
                    <li class="complete">
                      <span>✓</span>
                      <div>
                        <strong><?php echo e($u['status']); ?></strong>
                        <small><?php echo e(format_datetime($u['created_at'])); ?> — <?php echo e($u['remark']); ?></small>
                      </div>
                    </li>
                  <?php endforeach; ?>
                <?php endif; ?>
              </ol>
            </section>
          </div>

          <aside class="detail-side">
            <section class="panel admin-actions">
              <h3>Update Status</h3>
              <form method="POST" action="complaint_details.php?id=<?php echo $id; ?>">
                <?php echo csrf_field(); ?>

                <label class="field">
                  <span>Status</span>
                  <select name="status">
                    <option value="Pending" <?php if ($complaint['status'] == 'Pending') echo 'selected'; ?>>Pending</option>
                    <option value="In Progress" <?php if ($complaint['status'] == 'In Progress') echo 'selected'; ?>>In Progress</option>
                    <option value="Resolved" <?php if ($complaint['status'] == 'Resolved') echo 'selected'; ?>>Resolved</option>
                    <option value="Rejected" <?php if ($complaint['status'] == 'Rejected') echo 'selected'; ?>>Rejected</option>
                  </select>
                </label>

                <label class="field">
                  <span>Remark</span>
                  <textarea name="remark" rows="4" placeholder="Write a reply..."></textarea>
                </label>

                <button class="button primary full" type="submit">Save update</button>
              </form>
            </section>

            <section class="panel student-card">
              <p class="eyebrow">Submitted by</p>
              <h3><?php echo e($complaint['student_name']); ?></h3>
              <p><?php echo e($complaint['student_email']); ?></p>
              <small><?php echo e($complaint['student_dept']); ?></small>
            </section>
          </aside>
        </div>
      </main>
    </div>
  </div>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
