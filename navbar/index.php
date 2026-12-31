<?php
require_once __DIR__ . '/../includes/branch_info.php';
$orbPageKey = strtolower(basename($_SERVER['PHP_SELF'] ?? 'index.php'));
$orbRouteMap = [
  'index.php'                 => ['Operasional', 'Dashboard Utama'],
  'salesdetail.php'           => ['Operasional', 'Rekap KLIK & Sales'],
  'memberdetail.php'          => ['MR', 'Detail Member'],
  'targetmr.php'              => ['MR', 'Monitoring MR'],
  'harga_item.php'            => ['MR', 'Cek Harga Item'],
  'generator_rkm.php'         => ['MR', 'Generator Template RKM'],
  'cek_data_struk.php'        => ['Kasir', 'Monitoring Struk'],
  'cekhjk.php'                => ['Kasir', 'Cek Item HJK'],
  'monitoring_gift_struk.php' => ['Kasir', 'Monitoring Gift Struk'],
  'monitoring_struk_hjk.php'  => ['Kasir', 'Monitoring Struk HJK'],
  'reprint_struk_pos.php'     => ['Kasir', 'Reprint Struk POS'],
  'misi_spi.php'              => ['Kasir', 'Monitoring Misi SPI'],
  'realisasislp.php'          => ['Gudang', 'Monitoring SLP'],
  'monitoring_pareto.php'     => ['Gudang', 'Monitoring Pareto'],
  'lppvsplano.php'            => ['Gudang', 'LPP vs Plano'],
  'monitoring_po.php'         => ['Gudang', 'Monitoring PO'],
  'sertim_barcode.php'        => ['Gudang', 'Sertim Barcode Koli'],
  'ongkir_vs_margin.php'      => ['Evaluasi', 'Ongkir vs Margin'],
  'report.php'                => ['Evaluasi', 'Report SPI'],
  'performa_gudang.php'       => ['Evaluasi', 'Performa Gudang'],
  'performance_member.php'    => ['Evaluasi', 'Performa Member'],
  'estimasi_penjualan.php'    => ['Evaluasi', 'Estimasi Penjualan'],
  'cekpagi.php'               => ['OPR EDP', 'Cek Seting Pagi'],
  'monitoringoperasi.php'     => ['OPR EDP', 'Monitoring DB'],
  'data_export_center.php'    => ['OPR EDP', 'Export Laporan'],
  'pengaturan_whitelist.php'  => ['OPR EDP', 'Pengaturan Whitelist'],
  'setup.php'                 => ['OPR EDP', 'Pengaturan Sistem'],
];
$orbRoute = $orbRouteMap[$orbPageKey] ?? [$ORB_BRANCH_NAME, 'Operations'];
$orbRoleLabel = isset($_SESSION['role']) && $_SESSION['role'] !== ''
  ? strtoupper((string)$_SESSION['role'])
  : 'ADMIN ' . $ORB_BRANCH_CODE;
?>
<nav class="main-header navbar navbar-expand navbar-dark">
  <!-- Left: Sidebar Toggle & Active Route Telemetry -->
  <ul class="navbar-nav align-items-center">
    <li class="nav-item">
      <a class="nav-link orb-nav-toggle" data-widget="pushmenu" href="#" role="button" aria-label="Toggle navigasi sidebar">
        <i class="fas fa-bars"></i>
      </a>
    </li>
    <li class="nav-item d-none d-md-flex align-items-center">
      <div class="orb-nav-route">
        <span class="orb-nav-route-group"><?= htmlspecialchars($orbRoute[0]) ?></span>
        <span class="orb-nav-route-sep">/</span>
        <span class="orb-nav-route-title"><?= htmlspecialchars($orbRoute[1]) ?></span>
      </div>
    </li>
  </ul>

  <!-- Right: Quick Command Jump, Live WIB Telemetry & Role Chip -->
  <ul class="navbar-nav ml-auto align-items-center" style="gap: 8px;">
    <li class="nav-item">
      <button type="button" class="orb-cmd-trigger" id="orb-cmd-open" title="Lompat cepat ke modul (Ctrl+K)">
        <i class="fas fa-search" style="font-size: 11px;"></i>
        <span>Cari modul...</span>
        <kbd>Ctrl K</kbd>
      </button>
    </li>
    <li class="nav-item">
      <button type="button" class="orb-theme-toggle" id="orb-theme-toggle" aria-label="Ganti tema Light atau Dark" title="Ganti tema Light / Dark">
        <i class="fas fa-sun orb-icon-sun" aria-hidden="true"></i>
        <i class="fas fa-moon orb-icon-moon" aria-hidden="true"></i>
        <span class="orb-theme-label d-none d-xl-inline" id="orb-theme-label">Light</span>
      </button>
    </li>
    <li class="nav-item d-none d-sm-inline-flex">
      <div class="orb-telemetry-pill" aria-label="Waktu operasional langsung">
        <span class="orb-pulse-dot" aria-hidden="true"></span>
        <span class="orb-telemetry-date d-none d-xl-inline" id="orb-live-date"><?= date('d M Y') ?></span>
        <span class="orb-telemetry-clock" id="orb-live-clock"><?= date('H:i:s') ?> WIB</span>
      </div>
    </li>
    <li class="nav-item d-none d-xl-inline-flex">
      <span class="orb-role-chip"><?= htmlspecialchars($orbRoleLabel) ?></span>
    </li>
  </ul>
</nav>
