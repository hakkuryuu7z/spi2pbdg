<?php
/**
 * Orbital Operations Center — Shared Head Assets (Anti-FOUC Theme + Fonts + Theme Engine)
 * Included at the end of <head> across all SPI BDG 2P pages.
 */
$orbCssPath = __DIR__ . '/../assets/orbital/orbital-theme.css';
$orbCssVer  = file_exists($orbCssPath) ? filemtime($orbCssPath) : time();
?>
  <!-- Orbital Operations Center Anti-FOUC Theme Init -->
  <script>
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
