<?php
/**
 * Orbital Operations Center — Shared Head Assets (Anti-FOUC Theme + Fonts + Theme Engine)
 * Included at the end of <head> across all pages.
 */
require_once __DIR__ . '/branch_info.php';
$orbCssPath = __DIR__ . '/../assets/orbital/orbital-theme.css';
$orbCssVer  = file_exists($orbCssPath) ? filemtime($orbCssPath) : time();
?>
  <!-- Orbital Operations Center Anti-FOUC Theme Init -->
  <script>
    window.ORB_BRANCH_NAME = <?= json_encode($ORB_BRANCH_NAME, JSON_UNESCAPED_UNICODE) ?>;
    window.ORB_BRANCH_FULL_NAME = <?= json_encode($ORB_BRANCH_FULL_NAME, JSON_UNESCAPED_UNICODE) ?>;
    window.ORB_BRANCH_CODE = <?= json_encode($ORB_BRANCH_CODE, JSON_UNESCAPED_UNICODE) ?>;
    (function () {
      try {
        var saved = localStorage.getItem('orb_theme');
        if (saved === 'light' || saved === 'dark') {
          document.documentElement.setAttribute('data-orb-theme', saved);
        }
      } catch (e) {}
    })();
  </script>
  <!-- Orbital Operations Center Typography & Theme System -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="assets/orbital/orbital-theme.css?v=<?= $orbCssVer ?>">
