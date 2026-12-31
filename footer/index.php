<?php require_once __DIR__ . '/../includes/branch_info.php'; ?>
<footer class="main-footer d-flex flex-wrap align-items-center justify-content-between">
  <div>
    <?= orb_render_copyright($ORB_BRANCH_NAME) ?>
    <span class="d-none d-sm-inline"> &middot; EDP Operations Report</span>
  </div>
  <div class="orb-footer-meta">
    <span class="d-none d-md-inline">Ctrl+K navigasi cepat</span>
    <span class="orb-footer-badge"><?= htmlspecialchars($ORB_BRANCH_NAME) ?></span>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="sidebar/script.js?v=<?= @filemtime(__DIR__ . '/../sidebar/script.js') ?: time() ?>"></script>
<script src="assets/orbital/orbital-cosmic.js?v=<?= @filemtime(__DIR__ . '/../assets/orbital/orbital-cosmic.js') ?: time() ?>"></script>
<script src="assets/orbital/orbital-ui.js?v=<?= @filemtime(__DIR__ . '/../assets/orbital/orbital-ui.js') ?: time() ?>"></script>
