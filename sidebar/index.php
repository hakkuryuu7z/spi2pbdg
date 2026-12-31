<?php
// SELALU MULAI SESSION DI BARIS PALING ATAS (AMAN DARI DOUBLE START)
if (session_status() === PHP_SESSION_NONE) {
  @session_start();
}
require_once __DIR__ . '/../includes/branch_info.php';
require_once __DIR__ . '/../includes/whitelist_helper.php';
$orbIsEdpIp = whitelist_is_ip_allowed(whitelist_get_client_ip(), 'edp');

// Ambil nama file halaman saat ini (case-insensitive check untuk Monitoring_pareto.php)
$current_page = basename($_SERVER['PHP_SELF']);
$current_page_lower = strtolower($current_page);
?>

<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <a href="index.php" class="brand-link">
    <img src="dist/img/logo.jpeg" alt="<?= htmlspecialchars($ORB_BRANCH_NAME) ?> Logo" class="brand-image">
    <span class="orb-brand-stack">
      <span class="orb-brand-name"><?= htmlspecialchars($ORB_BRANCH_NAME) ?></span>
      <span class="orb-brand-sub">Operations Center</span>
    </span>
  </a>

  <div class="sidebar">
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">

        <?php
        // --- LOGIKA MENU BERDASARKAN ROLE ---

        // 1. ROLE: CHECKER
        if (isset($_SESSION['role']) && $_SESSION['role'] == 'checker') :
          $realisasi_active = ($current_page_lower == 'realisasislp.php') ? 'active' : '';
          $sales_active     = ($current_page_lower == 'salesdetail.php') ? 'active' : '';
        ?>

          <li class="nav-header">Menu Ceker</li>
          <li class="nav-item">
            <a href="realisasislp.php" class="nav-link <?php echo $realisasi_active; ?>">
              <i class="fas fa-barcode nav-icon"></i>
              <p>Monitoring SLP</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="salesdetail.php" class="nav-link <?php echo $sales_active; ?>">
              <i class="fas fa-receipt nav-icon"></i>
              <p>Sales Detail</p>
            </a>
          </li>

        <?php
        // 2. ROLE: MR
        elseif (isset($_SESSION['role']) && $_SESSION['role'] == 'mr') :
          $target_mr_active = ($current_page_lower == 'targetmr.php') ? 'active' : '';
          $member_active    = ($current_page_lower == 'memberdetail.php') ? 'active' : '';
          $rkm_active       = ($current_page_lower == 'generator_rkm.php') ? 'active' : '';
        ?>
          <li class="nav-header">Menu MR</li>
          <li class="nav-item">
            <a href="targetmr.php" class="nav-link <?php echo $target_mr_active; ?>">
              <i class="fas fa-headset nav-icon"></i>
              <p>Monitoring MR</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="memberdetail.php" class="nav-link <?php echo $member_active; ?>">
              <i class="far fa-address-card nav-icon"></i>
              <p>Detail Member</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="generator_rkm.php" class="nav-link <?php echo $rkm_active; ?>">
              <i class="fas fa-route nav-icon"></i>
              <p>Generator RKM</p>
            </a>
          </li>

        <?php
        // 3. ROLE: ADMIN
        else :
          $dashboard_active = ($current_page_lower == 'index.php') ? 'active' : '';
          $sales_active = ($current_page_lower == 'salesdetail.php') ? 'active' : '';

          // Grup MR
          $mr_pages = ['memberdetail.php', 'targetmr.php', 'harga_item.php', 'generator_rkm.php'];
          $mr_active = in_array($current_page_lower, $mr_pages) ? 'active' : '';
          $mr_open = in_array($current_page_lower, $mr_pages) ? 'menu-open' : '';

          // Grup Kasir
          $kasir_pages = ['cek_data_struk.php', 'cekhjk.php', 'monitoring_gift_struk.php', 'monitoring_struk_hjk.php', 'reprint_struk_pos.php', 'misi_spi.php'];
          $kasir_active = in_array($current_page_lower, $kasir_pages) ? 'active' : '';
          $kasir_open = in_array($current_page_lower, $kasir_pages) ? 'menu-open' : '';

          // Grup Gudang
          $gudang_pages = ['realisasislp.php', 'monitoring_pareto.php', 'lppvsplano.php', 'sertim_barcode.php', 'monitoring_po.php'];
          $gudang_active = in_array($current_page_lower, $gudang_pages) ? 'active' : '';
          $gudang_open = in_array($current_page_lower, $gudang_pages) ? 'menu-open' : '';

          // Grup Evaluasi
          $evaluasi_pages = ['ongkir_vs_margin.php', 'report.php', 'performance_member.php', 'performa_gudang.php', 'estimasi_penjualan.php'];
          $evaluasi_active = in_array($current_page_lower, $evaluasi_pages) ? 'active' : '';
          $evaluasi_open = in_array($current_page_lower, $evaluasi_pages) ? 'menu-open' : '';

          // Grup OPR EDP
          $edp_pages = ['cekpagi.php', 'monitoringoperasi.php', 'data_export_center.php', 'pengaturan_whitelist.php', 'setup.php'];
          $edp_active = in_array($current_page_lower, $edp_pages) ? 'active' : '';
          $edp_open = in_array($current_page_lower, $edp_pages) ? 'menu-open' : '';

          // Grup Product EDP
          $is_product_edp = (strpos($_SERVER['REQUEST_URI'], 'spotifypremiumindogrosir') !== false ||
            strpos($_SERVER['REQUEST_URI'], 'tarik_laporan') !== false ||
            strpos($_SERVER['REQUEST_URI'], 'test_ping') !== false ||
            strpos($_SERVER['REQUEST_URI'], 'FTP_HO') !== false ||
            strpos($_SERVER['REQUEST_URI'], 'bot_wa') !== false ||
            strpos($_SERVER['REQUEST_URI'], 'gabung_pdf') !== false);
          $product_edp_open = $is_product_edp ? 'menu-open' : '';
          $product_edp_active = $is_product_edp ? 'active' : '';

          // Definisi Halaman Individual
          $member_active = ($current_page_lower == 'memberdetail.php') ? 'active' : '';
          $target_mr_active = ($current_page_lower == 'targetmr.php') ? 'active' : '';
          $harga_item_active = ($current_page_lower == 'harga_item.php') ? 'active' : '';
          $rkm_active = ($current_page_lower == 'generator_rkm.php') ? 'active' : '';
          $struk_active = ($current_page_lower == 'cek_data_struk.php') ? 'active' : '';
          $hjk_active = ($current_page_lower == 'cekhjk.php') ? 'active' : '';
          $realisasi_active = ($current_page_lower == 'realisasislp.php') ? 'active' : '';
          $pareto_active = ($current_page_lower == 'monitoring_pareto.php') ? 'active' : '';
          $cek_pagi_active = ($current_page_lower == 'cekpagi.php') ? 'active' : '';
          $monitoring_db_active = ($current_page_lower == 'monitoringoperasi.php') ? 'active' : '';
          $whitelist_active = ($current_page_lower == 'pengaturan_whitelist.php') ? 'active' : '';
          $setup_active = ($current_page_lower == 'setup.php') ? 'active' : '';
          $ongkir_vs_margin = ($current_page_lower == 'ongkir_vs_margin.php') ? 'active' : '';
          $report_spi = ($current_page_lower == 'report.php') ? 'active' : '';
          $export_active = ($current_page_lower == 'data_export_center.php') ? 'active' : '';
          $lppvsplano_active = ($current_page_lower == 'lppvsplano.php') ? 'active' : '';
          $sertim_barcode_active = ($current_page_lower == 'sertim_barcode.php') ? 'active' : '';
          $performance_member = ($current_page_lower == 'performance_member.php') ? 'active' : '';
          $performa_gudang = ($current_page_lower == 'performa_gudang.php') ? 'active' : '';
          $estimasi_penjualan_active = ($current_page_lower == 'estimasi_penjualan.php') ? 'active' : '';
          $monitoring_po_active = ($current_page_lower == 'monitoring_po.php') ? 'active' : '';
          $monitoring_gift_active = ($current_page_lower == 'monitoring_gift_struk.php') ? 'active' : '';
          $monitoring_hjk_active = ($current_page_lower == 'monitoring_struk_hjk.php') ? 'active' : '';
          $reprint_struk_active = ($current_page_lower == 'reprint_struk_pos.php') ? 'active' : '';
          $misi_spi_active = ($current_page_lower == 'misi_spi.php') ? 'active' : '';
        ?>

          <li class="nav-header">Operasional</li>
          <li class="nav-item">
            <a href="index.php" class="nav-link <?php echo $dashboard_active; ?>">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p>Dashboard</p>
            </a>
          </li>

          <li class="nav-item">
            <a href="salesdetail.php" class="nav-link <?php echo $sales_active; ?>">
              <i class="fas fa-wallet nav-icon"></i>
              <p>Rekap KLIK</p>
            </a>
          </li>

          <li class="nav-header">Divisi &amp; Monitoring</li>
          <li class="nav-item has-treeview <?php echo $mr_open; ?>">
            <a href="#" class="nav-link <?php echo $mr_active; ?>">
              <i class="nav-icon fas fa-users"></i>
              <p>MR <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="memberdetail.php" class="nav-link <?php echo $member_active; ?>">
                  <i class="far fa-address-card nav-icon"></i>
                  <p>Detail Member</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="targetmr.php" class="nav-link <?php echo $target_mr_active; ?>">
                  <i class="fas fa-headset nav-icon"></i>
                  <p>Monitoring MR</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="harga_item.php" class="nav-link <?php echo $harga_item_active; ?>">
                  <i class="fas fa-tag nav-icon"></i>
                  <p>Cek Harga Item</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="generator_rkm.php" class="nav-link <?php echo $rkm_active; ?>">
                  <i class="fas fa-route nav-icon"></i>
                  <p>Generator RKM</p>
                </a>
              </li>
            </ul>
          </li>

          <li class="nav-item has-treeview <?php echo $kasir_open; ?>">
            <a href="#" class="nav-link <?php echo $kasir_active; ?>">
              <i class="nav-icon fas fa-cash-register"></i>
              <p>Kasir <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="cek_data_struk.php" class="nav-link <?php echo $struk_active; ?>">
                  <i class="fas fa-receipt nav-icon"></i>
                  <p>Monitoring Struk</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="cekhjk.php" class="nav-link <?php echo $hjk_active; ?>">
                  <i class="fas fa-star nav-icon"></i>
                  <p>Cek Item HJK</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="monitoring_gift_struk.php" class="nav-link <?php echo $monitoring_gift_active; ?>">
                  <i class="nav-icon fas fa-gift"></i>
                  <p>Monitoring Gift Struk</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="monitoring_struk_hjk.php" class="nav-link <?php echo $monitoring_hjk_active; ?>">
                  <i class="fas fa-star nav-icon"></i>
                  <p>Monitoring Struk HJK</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="reprint_struk_pos.php" class="nav-link <?php echo $reprint_struk_active; ?>">
                  <i class="fas fa-print nav-icon"></i>
                  <p>Reprint Struk POS</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="misi_spi.php" class="nav-link <?php echo $misi_spi_active; ?>">
                  <i class="fas fa-trophy nav-icon"></i>
                  <p>Monitoring Misi SPI</p>
                </a>
              </li>
            </ul>
          </li>

          <li class="nav-item has-treeview <?php echo $gudang_open; ?>">
            <a href="#" class="nav-link <?php echo $gudang_active; ?>">
              <i class="nav-icon fas fa-warehouse"></i>
              <p>Gudang <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="realisasislp.php" class="nav-link <?php echo $realisasi_active; ?>">
                  <i class="fas fa-barcode nav-icon"></i>
                  <p>Monitoring SLP</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="Monitoring_pareto.php" class="nav-link <?php echo $pareto_active; ?>">
                  <i class="fas fa-flask nav-icon"></i>
                  <p>Monitoring Pareto</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="lppvsplano.php" class="nav-link <?php echo $lppvsplano_active; ?>">
                  <i class="fas fa-clipboard-list nav-icon"></i>
                  <p>LPP vs Plano</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="monitoring_po.php" class="nav-link <?php echo $monitoring_po_active; ?>">
                  <i class="fas fa-clipboard-check nav-icon"></i>
                  <p>Monitoring PO</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="sertim_barcode.php" class="nav-link <?php echo $sertim_barcode_active; ?>">
                  <i class="fas fa-dolly nav-icon"></i>
                  <p>Sertim Barcode Koli</p>
                </a>
              </li>
            </ul>
          </li>

          <li class="nav-item has-treeview <?php echo $evaluasi_open; ?>">
            <a href="#" class="nav-link <?php echo $evaluasi_active; ?>">
              <i class="nav-icon fas fa-search-dollar"></i>
              <p>Evaluasi <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="ongkir_vs_margin.php" class="nav-link <?php echo $ongkir_vs_margin; ?>">
                  <i class="fas fa-hand-holding-usd nav-icon"></i>
                  <p>Ongkir vs Margin</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="report.php" class="nav-link <?php echo $report_spi; ?>">
                  <i class="fas fa-chart-bar nav-icon"></i>
                  <p>Report SPI</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="performa_gudang.php" class="nav-link <?php echo $performa_gudang; ?>">
                  <i class="fas fa-chart-bar nav-icon"></i>
                  <p>Performa Gudang</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="performance_member.php" class="nav-link <?php echo $performance_member; ?>">
                  <i class="fas fa-chart-bar nav-icon"></i>
                  <p>Performa Member</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="estimasi_penjualan.php" class="nav-link <?php echo $estimasi_penjualan_active; ?>">
                  <i class="fas fa-calculator nav-icon"></i>
                  <p>Estimasi Penjualan</p>
                </a>
              </li>
            </ul>
          </li>

          <li class="nav-header">Sistem EDP</li>
          <li class="nav-item has-treeview <?php echo $edp_open; ?>">
            <a href="#" class="nav-link <?php echo $edp_active; ?>">
              <i class="nav-icon fas fa-shield-alt"></i>
              <p>OPR EDP <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="cekpagi.php" class="nav-link <?php echo $cek_pagi_active; ?>">
                  <i class="fas fa-wrench nav-icon"></i>
                  <p>Cek Seting</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="monitoringoperasi.php" class="nav-link <?php echo $monitoring_db_active; ?>">
                  <i class="fas fa-cogs nav-icon"></i>
                  <p>Monitoring DB</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="data_export_center.php" class="nav-link <?php echo $export_active; ?>">
                  <i class="fas fa-file-excel nav-icon"></i>
                  <p>Export Laporan</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="pengaturan_whitelist.php" class="nav-link <?php echo $whitelist_active; ?>">
                  <i class="fas fa-user-shield nav-icon"></i>
                  <p>Pengaturan Whitelist</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="setup.php" class="nav-link <?php echo $setup_active; ?>">
                  <i class="fas fa-sliders-h nav-icon"></i>
                  <p>Pengaturan Sistem</p>
                </a>
              </li>
            </ul>
          </li>

          <li class="nav-item has-treeview <?php echo $product_edp_open; ?>">
            <a href="#" class="nav-link <?php echo $product_edp_active; ?>">
              <i class="nav-icon fas fa-boxes"></i>
              <p>ProductEDP <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="../spotifypremiumindogrosir/index.php" target="_blank" class="nav-link"><i class="nav-icon fas fa-music"></i>
                  <p>Music SPI</p>
                </a></li>
              <li class="nav-item"><a href="../tarik_laporan/index.php" target="_blank" class="nav-link"><i class="nav-icon fas fa-download"></i>
                  <p>Tarik Data Laporan</p>
                </a></li>
              <li class="nav-item"><a href="../test_ping/index.php" target="_blank" class="nav-link"><i class="nav-icon fas fa-satellite-dish"></i>
                  <p>Test Ping</p>
                </a></li>
              <li class="nav-item"><a href="../FTP_HO_BY白竜7z/index.php" target="_blank" class="nav-link"><i class="nav-icon fas fa-hdd"></i>
                  <p>FTP HO</p>
                </a></li>
              <li class="nav-item"><a href="../bot_wa/admin.html" target="_blank" class="nav-link"><i class="nav-icon fas fa-bullhorn"></i>
                  <p>WA Blast</p>
                </a></li>
              <li class="nav-item"><a href="../gabung_pdf/index.php" target="_blank" class="nav-link"><i class="nav-icon fas fa-file-pdf"></i>
                  <p>Gabung PDF</p>
                </a></li>
            </ul>
          </li>

        <?php
        endif;
        ?>

        <?php if (isset($_SESSION['role'])) : ?>
          <li class="nav-header">Akun</li>
          <li class="nav-item">
            <a href="logout.php" class="nav-link">
              <i class="nav-icon fas fa-sign-out-alt"></i>
              <p>Keluar</p>
            </a>
          </li>
        <?php endif; ?>

      </ul>
    </nav>
  </div>
</aside>
