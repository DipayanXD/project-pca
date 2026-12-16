<?php
if (!isset($base)) {
    $base = './';
}
$flash = get_flash();
?>
  <div class="toast-region"></div>
  <script src="<?php echo $base; ?>assets/js/app.js"></script>
  <?php if ($flash): ?>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        if (typeof window.showToast === "function") {
          window.showToast(<?php echo json_encode($flash['message']); ?>, <?php echo json_encode($flash['type']); ?>);
        }
      });
    </script>
  <?php endif; ?>
</body>
</html>
