<?php
require_once __DIR__ . '/attachments.php';
$attachment_url = $base . 'attachment.php?id=' . $complaint['id'];
$attachment_name = basename($complaint['attachment']);
$attachment_file = complaint_attachment_file($complaint['attachment']);
$is_image = ($attachment_file != null && complaint_attachment_image_mime($attachment_file) != null);
?>
<?php if ($is_image): ?>
  <a class="attachment-thumbnail" href="<?php echo e($attachment_url); ?>" data-image-preview>
    <img src="<?php echo e($attachment_url); ?>" alt="Attachment" width="160" height="112" />
    <span>View image</span>
  </a>
  <dialog class="attachment-preview" id="attachment-preview">
    <div class="attachment-preview-toolbar">
      <h2>Image preview</h2>
      <div class="attachment-preview-actions">
        <button type="button" class="button secondary small" data-preview-zoom-out>-</button>
        <output data-preview-zoom>100%</output>
        <button type="button" class="button secondary small" data-preview-zoom-in>+</button>
        <a class="button secondary small" href="<?php echo e($attachment_url . '&download=1'); ?>" download>Download</a>
        <button type="button" class="button secondary small" data-preview-close>Close</button>
      </div>
    </div>
    <div class="attachment-preview-stage" data-preview-stage>
      <p data-preview-status>Loading image...</p>
      <img data-preview-image alt="Attachment" hidden />
    </div>
  </dialog>
<?php else: ?>
  <a class="view-link" href="<?php echo e($attachment_url . '&download=1'); ?>" download>
    Download attachment (<?php echo e($attachment_name); ?>)
  </a>
<?php endif; ?>
