<?php
$base = '../';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check_student.php';

$user = current_user();
$user_id = $user['id'];

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header('Location: complaints.php');
    exit;
}

// Get complaint owned by logged-in student
$stmt = $pdo->prepare("SELECT * FROM complaints WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$complaint = $stmt->fetch();

if (!$complaint) {
    set_flash('Complaint not found.', 'error');
    header('Location: complaints.php');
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

// Find latest admin remark
$admin_response = null;
foreach ($updates as $u) {
    if (!empty($u['admin_id']) && !empty($u['remark'])) {
        $admin_response = $u;
    }
}

$active_nav = 'complaints';
$crumb_title = $complaint['complaint_code'];
$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?php echo e($complaint['complaint_code']); ?></title>
  <link rel="stylesheet" href="../assets/css/styles.css" />
  <link rel="stylesheet" href="../assets/css/attachment-preview.css" />
  <script src="../assets/js/attachment-preview.js" defer></script>
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/../includes/student-sidebar.php'; ?>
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

        <section class="panel detail-section">
          <h2>Details</h2>
          <p class="detail-description"><?php echo nl2br(e($complaint['description'])); ?></p>
          <p><strong>Submitted:</strong> <?php echo e(format_date($complaint['created_at'], true)); ?></p>

          <?php if (!empty($complaint['attachment'])): ?>
            <div>
              <strong>Attachment:</strong><br />
              <?php require __DIR__ . '/../includes/attachment-preview.php'; ?>
            </div>
          <?php endif; ?>

          <?php if ($complaint['status'] == 'Pending'): ?>
            <div class="detail-actions" style="display:flex;gap:8px;margin-top:14px;">
              <a class="button secondary small" href="submit_complaint.php?id=<?php echo $complaint['id']; ?>">Edit</a>
              <form method="post" action="complaints.php" style="display:inline;" onsubmit="return confirm('Delete this complaint?');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="complaint_id" value="<?php echo $complaint['id']; ?>" />
                <button class="button danger small" type="submit">Delete</button>
              </form>
            </div>
          <?php endif; ?>
        </section>

        <section class="panel detail-section">
          <h2>Timeline</h2>
          <ol class="timeline">
            <?php if (empty($updates)): ?>
              <li class="complete"><span>✓</span><div><strong>Submitted</strong> <small><?php echo e(format_datetime($complaint['created_at'])); ?></small></div></li>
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

        <?php if ($admin_response): ?>
          <section class="panel detail-section response">
            <p class="eyebrow">Admin Response</p>
            <p><?php echo e($admin_response['remark']); ?></p>
          </section>
        <?php endif; ?>
      </main>
    </div>
  </div>
  <?php require __DIR__ . '/../includes/footer.php'; ?>
