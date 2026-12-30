<?php
require_once __DIR__ . '/../config_shared/menu_prompter.php';
require_once __DIR__ . '/includes/tm_config.php';
require_once __DIR__ . '/includes/tm_storage.php';

$currentAgent = tmCurrentAgent();
$settings     = TelemarketingStorage::getSettings();
$contactStatuses = tmContactStatuses();
$complaintStatuses = tmComplaintStatuses();
$complaintCats = tmComplaintCategories();
$relatedDepts  = tmRelatedDepts();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TELEMARKETING MEMBER SPI — GudangMR Subang 2H</title>
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
    <link href="../assets/fonts/fonts.css" rel="stylesheet">
    <link href="assets/telemarketing.css?v=20261127d" rel="stylesheet">
</head>
<body>

<?php
renderMenuPrompter([
    'title' => 'TELEMARKETING MEMBER MERAH SPI — PUSAT OPERASIONAL',
    'badge' => 'TELEMARKETING SPI',
    'default_desc' => 'Pusat operasional Telemarketing Member Merah SPI Cabang 2H: Agenda prioritas kontak harian, pencatatan telepon/WhatsApp, pembinaan member tidak aktif & belanja menurun, monitoring promo, target minimal belanja, order PB online, keluhan, laporan & AI Analyst.',
]);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
?>

<div class="tm-shell">
    <!-- ================================================================
         TOP HEADER + GLOBAL PERIOD FILTER
    ================================================================= -->
    <header class="tm-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="tm-brand-icon">
                    <i class="fa-solid fa-headset"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h1 class="tm-title">TELEMARKETING MEMBER</h1>
                        <span class="badge bg-danger rounded-pill" style="font-size:0.68rem;">MEMBER MERAH SPI · 2H</span>
                        <span class="badge bg-light text-dark border rounded-pill" id="badgeScopeLabel" style="font-size:0.68rem;">
                            <?= $settings['member_scope'] === 'spi_only' ? 'Filter: Flag SPI (Y)' : 'Cakupan: Semua Member Merah 2H' ?>
                        </span>
                    </div>
                    <div class="tm-subtitle mt-1">
                        Petugas Aktif: <strong id="lblCurrentAgent"><?= htmlspecialchars($currentAgent) ?></strong>
                        &bull; Sinkronisasi Real-time PostgreSQL <code>spibdg2h</code>
                        &bull; <span id="lblLastSync">Memuat...</span>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button class="btn btn-success btn-sm fw-bold px-3" onclick="TM.openWaBlastModal()" title="WA Blast maksimal 10 nomor berbeda dengan jeda 1 menit">
                    <i class="fa-brands fa-whatsapp me-1"></i> WA Blast <span class="badge bg-white text-success ms-1" id="topWaBlastCount">0/10</span>
                </button>
                <button class="btn btn-primary btn-sm fw-bold px-3" onclick="TM.openQuickActivity()">
                    <i class="fa-solid fa-phone-volume me-1"></i> Catat Aktivitas
                </button>
                <button class="btn btn-outline-primary btn-sm fw-bold px-3" onclick="TM.openAiModal()">
                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> AI Analyst
                </button>
                <button class="btn btn-outline-secondary btn-sm fw-bold" onclick="TM.openSettingsModal()" title="Pengaturan Kriteria & Target">
                    <i class="fa-solid fa-sliders me-1"></i> Pengaturan
                </button>
                <a href="../index.php" class="btn btn-dark btn-sm fw-bold">
                    <i class="fa-solid fa-arrow-left me-1"></i> GudangMR
                </a>
            </div>
        </div>

        <!-- Global Period Filter Bar -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="small fw-bold text-muted"><i class="fa-regular fa-calendar me-1"></i> Periode:</span>
                <div class="btn-group btn-group-sm" role="group" id="periodPresetGroup">
                    <button type="button" class="btn btn-outline-primary" data-preset="today">Hari Ini</button>
                    <button type="button" class="btn btn-outline-primary" data-preset="week">Minggu Ini</button>
                    <button type="button" class="btn btn-primary active" data-preset="month">Bulan Ini</button>
                    <button type="button" class="btn btn-outline-primary" data-preset="custom">Custom</button>
                </div>
                <div id="customDateWrap" class="d-none align-items-center gap-1 flex-wrap">
                    <input type="date" id="globalStart" class="form-control form-control-sm" style="width:142px;" value="<?= date('Y-m-01') ?>">
                    <span class="small text-muted">s/d</span>
                    <input type="date" id="globalEnd" class="form-control form-control-sm" style="width:142px;" value="<?= date('Y-m-d') ?>">
                    <button type="button" class="btn btn-sm btn-primary" onclick="TM.applyCustomPeriod()">Terapkan</button>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted fw-semibold" id="lblActivePeriod">Bulan Ini</span>
                <button type="button" class="btn btn-sm btn-light border" onclick="TM.refreshActiveTab(true)" title="Refresh data dari PostgreSQL">
                    <i class="fa-solid fa-arrows-rotate"></i> Refresh
                </button>
            </div>
        </div>
    </header>

    <!-- ================================================================
         NAVIGATION TABS (9 MODUL OPERASIONAL)
    ================================================================= -->
    <nav class="tm-nav-bar">
        <ul class="nav nav-pills" id="tmMainTabs" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-tab="dashboard"><i class="fa-solid fa-gauge-high"></i> Dashboard</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="agenda"><i class="fa-solid fa-list-check"></i> Agenda Kontak</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="activities"><i class="fa-solid fa-phone-flip"></i> Aktivitas</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="inactive"><i class="fa-solid fa-user-clock"></i> Tidak Aktif / Turun</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="promo"><i class="fa-solid fa-tags"></i> Promo &amp; Edukasi</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="voucher_poin"><i class="fa-solid fa-ticket"></i> Voucher &amp; Poin</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="target"><i class="fa-solid fa-bullseye"></i> Target Belanja</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="orders"><i class="fa-solid fa-cart-shopping"></i> Order &amp; Penjualan</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="warehouse"><i class="fa-solid fa-boxes-stacked"></i> Stok Gudang</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="ongkir"><i class="fa-solid fa-truck-fast"></i> AI Ongkir</button></li>
            <li class="nav-item"><button class="nav-link" data-tab="complaints"><i class="fa-solid fa-triangle-exclamation"></i> Keluhan <span class="badge bg-danger ms-1 d-none" id="badgeOpenComplaints">0</span></button></li>
            <li class="nav-item"><button class="nav-link" data-tab="reports"><i class="fa-solid fa-chart-column"></i> Laporan &amp; Analisis</button></li>
        </ul>
    </nav>

    <!-- ================================================================
         TAB 1: DASHBOARD UTAMA (14 KPI + TRANSPARANSI ATRIBUSI)
    ================================================================= -->
    <section class="tm-tab-pane" id="pane-dashboard">
        <div id="dashError" class="tm-error-box d-none mb-3"></div>

        <!-- Attribution Transparency Banner -->
        <div class="alert alert-light border d-flex align-items-start gap-2 mb-3 rounded-4 shadow-sm py-2 px-3" style="font-size:0.78rem;">
            <i class="fa-solid fa-shield-halved text-primary mt-1"></i>
            <div>
                <strong>Pemisahan Sumber Data &amp; Atribusi:</strong>
                <span id="dashAttrNote">Memuat definisi atribusi...</span>
            </div>
        </div>

        <!-- 14 KPI Cards -->
        <div class="tm-kpi-grid mb-3" id="dashKpiGrid">
            <div class="tm-loading w-100" style="grid-column:1/-1;"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat KPI real-time dari PostgreSQL...</div>
        </div>

        <!-- Charts Row -->
        <div class="row g-3 mb-3">
            <div class="col-lg-8">
                <div class="tm-card h-100">
                    <div class="tm-card-header">
                        <h2 class="tm-card-title"><i class="fa-solid fa-chart-line text-primary me-2"></i>Tren Aktivitas Kontak Harian</h2>
                        <span class="small text-muted">Total Kontak vs Berhasil Dihubungi vs Berminat/Order</span>
                    </div>
                    <div class="p-3" style="height:280px;position:relative;">
                        <canvas id="chartDashDaily"></canvas>
                        <div id="chartDashDailyEmpty" class="tm-empty d-none" style="position:absolute;inset:0;display:flex;flex-direction:column;justify-content:center;">
                            <i class="fa-regular fa-calendar-xmark fs-3 mb-2"></i>
                            <div>Belum ada aktivitas kontak tercatat pada periode ini.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="tm-card h-100">
                    <div class="tm-card-header">
                        <h2 class="tm-card-title"><i class="fa-solid fa-chart-pie text-danger me-2"></i>Komposisi Status Member</h2>
                    </div>
                    <div class="p-3" style="height:280px;position:relative;">
                        <canvas id="chartDashStatus"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Actionable Panels -->
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="tm-card h-100">
                    <div class="tm-card-header">
                        <h2 class="tm-card-title"><i class="fa-solid fa-bell text-warning me-2"></i>Follow-up Jatuh Tempo / Tertunda</h2>
                        <button class="btn btn-xs btn-outline-primary btn-sm" onclick="TM.switchTab('agenda'); document.getElementById('agContactState').value='due_today'; TM.loadAgenda(1);">Lihat Agenda</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table tm-table">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Jadwal</th>
                                    <th>Ringkasan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="dashDueFollowupsBody">
                                <tr><td colspan="4" class="tm-loading">Memuat...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tm-card h-100">
                    <div class="tm-card-header">
                        <h2 class="tm-card-title"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Aktivitas Telemarketing Terbaru</h2>
                        <button class="btn btn-xs btn-outline-primary btn-sm" onclick="TM.switchTab('activities')">Semua Aktivitas</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table tm-table">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Member</th>
                                    <th>Status</th>
                                    <th>Petugas</th>
                                </tr>
                            </thead>
                            <tbody id="dashRecentActsBody">
                                <tr><td colspan="4" class="tm-loading">Memuat...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 2: AGENDA KONTAK
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-agenda">
        <div class="tm-card">
            <div class="tm-card-header">
                <div>
                    <h2 class="tm-card-title"><i class="fa-solid fa-list-check text-primary me-2"></i>Agenda Prioritas Kontak Member Merah SPI</h2>
                    <small class="text-muted">Prioritas dihitung otomatis dari jeda belanja, tren turun, follow-up tertunda, keluhan terbuka, target belanja, dan respons promo.</small>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-success fw-bold" onclick="TM.openWaBlastModal()">
                        <i class="fa-brands fa-whatsapp me-1"></i> WA Blast (<span class="wa-blast-cnt">0</span>/10)
                    </button>
                    <button class="btn btn-sm btn-success" onclick="TM.exportCsv('agenda')"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
                </div>
            </div>
            <div class="p-3">
                <div class="tm-filter-bar">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">Cari Member / HP</label>
                            <input type="text" id="agSearch" class="form-control form-control-sm" placeholder="Kode, Nama, HP...">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold mb-1">MR / Salesman</label>
                            <select id="agMr" class="form-select form-select-sm"><option value="">Semua MR</option></select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold mb-1">Kecamatan</label>
                            <select id="agKec" class="form-select form-select-sm"><option value="">Semua Kecamatan</option></select>
                        </div>
                        <div class="col-6 col-md-1">
                            <label class="form-label small fw-bold mb-1">Prioritas</label>
                            <select id="agPriority" class="form-select form-select-sm">
                                <option value="">Semua</option>
                                <option value="tinggi">Tinggi</option>
                                <option value="sedang">Sedang</option>
                                <option value="rendah">Rendah</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold mb-1">Status Member</label>
                            <select id="agStatus" class="form-select form-select-sm">
                                <option value="">Semua Status</option>
                                <option value="belanja_menurun">Belanja Menurun</option>
                                <option value="potensi_reaktivasi">Potensi Reaktivasi</option>
                                <option value="tidak_aktif">Tidak Aktif</option>
                                <option value="perlu_perhatian">Perlu Perhatian</option>
                                <option value="aktif">Aktif</option>
                                <option value="kembali_aktif">Kembali Aktif</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold mb-1">Status Kontak</label>
                            <select id="agContactState" class="form-select form-select-sm">
                                <option value="">Semua</option>
                                <option value="due_today">Harus Dihubungi Hari Ini</option>
                                <option value="uncontacted">Belum Dihubungi (Periode)</option>
                                <option value="contacted">Sudah Dihubungi (Periode)</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-1">
                            <label class="form-label small fw-bold mb-1">Sortir</label>
                            <select id="agSort" class="form-select form-select-sm">
                                <option value="priority_desc">Prioritas</option>
                                <option value="drop_desc">Turun</option>
                                <option value="days_desc">Vakum</option>
                                <option value="val_desc">Omzet</option>
                                <option value="name_asc">A-Z</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table tm-table">
                        <thead>
                            <tr>
                                <th style="width:32px;" class="text-center" title="Pilih untuk WA Blast (maks. 10 nomor berbeda)">
                                    <i class="fa-brands fa-whatsapp text-success"></i>
                                </th>
                                <th>Member &amp; Toko</th>
                                <th>Kontak &amp; Lokasi</th>
                                <th>MR</th>
                                <th>Transaksi Terakhir</th>
                                <th>Tren &amp; Status</th>
                                <th>Prioritas &amp; Alasan</th>
                                <th>Aktivitas</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="agendaTableBody">
                            <tr><td colspan="8" class="tm-loading">Memuat agenda kontak...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                    <div class="small text-muted" id="agendaMeta">Menampilkan 0 data</div>
                    <div class="btn-group btn-group-sm" id="agendaPagination"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 3: AKTIVITAS TELEMARKETING
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-activities">
        <div class="tm-card">
            <div class="tm-card-header">
                <div>
                    <h2 class="tm-card-title"><i class="fa-solid fa-phone-flip text-primary me-2"></i>Riwayat Aktivitas Telemarketing</h2>
                    <small class="text-muted">Seluruh log telepon, WhatsApp, penawaran promo/produk, kendala member, dan follow-up.</small>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-primary fw-bold" onclick="TM.openQuickActivity()"><i class="fa-solid fa-plus me-1"></i> Catat Aktivitas Baru</button>
                    <button class="btn btn-sm btn-success" onclick="TM.exportCsv('activities')"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
                </div>
            </div>
            <div class="p-3">
                <div class="tm-filter-bar">
                    <div class="row g-2">
                        <div class="col-md-5">
                            <input type="text" id="actSearch" class="form-control form-control-sm" placeholder="Cari kode member, ringkasan, promo, produk, atau No PB...">
                        </div>
                        <div class="col-md-3">
                            <select id="actStatusFilter" class="form-select form-select-sm">
                                <option value="">Semua Status Kontak</option>
                                <?php foreach ($contactStatuses as $k => $v): ?>
                                    <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-primary w-100" onclick="TM.loadActivities(1)"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table tm-table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Member</th>
                                <th>Petugas &amp; Media</th>
                                <th>Status</th>
                                <th>Ringkasan, Promo &amp; Kendala</th>
                                <th>Potensi / No PB</th>
                                <th>Follow-up</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="activitiesTableBody">
                            <tr><td colspan="8" class="tm-loading">Memuat aktivitas...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                    <div class="small text-muted" id="activitiesMeta">Menampilkan 0 aktivitas</div>
                    <div class="btn-group btn-group-sm" id="activitiesPagination"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 4: MEMBER TIDAK AKTIF / BELANJA MENURUN
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-inactive">
        <div class="tm-card mb-3">
            <div class="tm-card-header">
                <div>
                    <h2 class="tm-card-title"><i class="fa-solid fa-user-clock text-warning me-2"></i>Analisis Member Tidak Aktif &amp; Belanja Menurun</h2>
                    <small class="text-muted">Klasifikasi berbasis data transaksi aktual &amp; kriteria yang dapat dikonfigurasi (tidak menganggap semua member vakum sebagai hilang).</small>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-success fw-bold" onclick="TM.openWaBlastModal()">
                        <i class="fa-brands fa-whatsapp me-1"></i> WA Blast (<span class="wa-blast-cnt">0</span>/10)
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" onclick="TM.openSettingsModal()"><i class="fa-solid fa-sliders me-1"></i> Atur Kriteria</button>
                    <button class="btn btn-sm btn-success" onclick="TM.exportCsv('inactive')"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
                </div>
            </div>
            <div class="p-3">
                <!-- 6 Classification Cards -->
                <div class="row g-2 mb-3" id="inactiveClassCards"></div>

                <!-- Criteria Transparency Legend -->
                <div class="alert alert-light border small py-2 px-3 mb-3 rounded-3" id="inactiveCriteriaBox"></div>

                <div class="tm-filter-bar">
                    <div class="row g-2">
                        <div class="col-md-5">
                            <input type="text" id="inactSearch" class="form-control form-control-sm" placeholder="Cari kode member, nama toko, MR, kecamatan...">
                        </div>
                        <div class="col-md-3">
                            <select id="inactMr" class="form-select form-select-sm"><option value="">Semua MR</option></select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-primary w-100" onclick="TM.loadInactive(1)">Terapkan</button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table tm-table">
                        <thead>
                            <tr>
                                <th style="width:32px;" class="text-center" title="Pilih untuk WA Blast (maks. 10 nomor berbeda)">
                                    <i class="fa-brands fa-whatsapp text-success"></i>
                                </th>
                                <th>Member</th>
                                <th>MR</th>
                                <th>Terakhir Belanja</th>
                                <th>Interval Normal</th>
                                <th class="text-end">Rata2 / Trx</th>
                                <th class="text-end">Belanja Prev</th>
                                <th class="text-end">Belanja Skrg</th>
                                <th class="text-center">Perubahan</th>
                                <th>Klasifikasi</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="inactiveTableBody">
                            <tr><td colspan="10" class="tm-loading">Memuat analisis...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                    <div class="small text-muted" id="inactiveMeta">Menampilkan 0 data</div>
                    <div class="btn-group btn-group-sm" id="inactivePagination"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 5: PROMO & EDUKASI PRODUK
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-promo">
        <!-- Promo Summary KPIs -->
        <div class="tm-kpi-grid mb-3" id="promoSummaryGrid"></div>

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="tm-card h-100">
                    <div class="tm-card-header">
                        <h2 class="tm-card-title"><i class="fa-solid fa-bullhorn text-primary me-2"></i>Katalog Promo Aktif SPI (Live PostgreSQL)</h2>
                        <div class="d-flex gap-1">
                            <select id="promoMasterType" class="form-select form-select-sm" style="width:130px;" onchange="TM.loadMasterPromos()">
                                <option value="all">Semua Promo</option>
                                <option value="promomd">Promo MD</option>
                                <option value="cashback">Cashback</option>
                                <option value="gift">Hadiah / Gift</option>
                            </select>
                            <input type="text" id="promoMasterSearch" class="form-control form-control-sm" style="width:160px;" placeholder="Cari PLU / Promo...">
                        </div>
                    </div>
                    <div class="table-responsive" style="max-height:460px;overflow-y:auto;">
                        <table class="table tm-table">
                            <thead>
                                <tr>
                                    <th>Jenis &amp; Kode</th>
                                    <th>Nama Promo / Produk</th>
                                    <th>Periode</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="promoMasterBody">
                                <tr><td colspan="4" class="tm-loading">Memuat promo aktif...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="tm-card mb-3">
                    <div class="tm-card-header">
                        <h2 class="tm-card-title"><i class="fa-solid fa-fire text-danger me-2"></i>Top Promo Direspons &amp; Produk Ditanyakan</h2>
                    </div>
                    <div class="p-3">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="small fw-bold text-muted mb-2">Promo Paling Banyak Direspons</div>
                                <div id="topPromosResponded" class="small text-muted">-</div>
                            </div>
                            <div class="col-6">
                                <div class="small fw-bold text-muted mb-2">Produk Paling Banyak Ditanyakan</div>
                                <div id="topProductsAsked" class="small text-muted">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tm-card">
                    <div class="tm-card-header">
                        <h2 class="tm-card-title"><i class="fa-solid fa-paper-plane text-success me-2"></i>Log Penyampaian Promo</h2>
                        <div class="d-flex gap-1 align-items-center">
                            <input type="text" id="promoLogSearch" class="form-control form-control-sm" style="width:130px;" placeholder="Cari log...">
                            <button class="btn btn-sm btn-primary" onclick="TM.openPromoLogModal()"><i class="fa-solid fa-plus me-1"></i> Catat</button>
                            <button class="btn btn-sm btn-success" onclick="TM.exportCsv('promo_logs')" title="Export CSV"><i class="fa-solid fa-file-csv"></i></button>
                        </div>
                    </div>
                    <div class="table-responsive" style="max-height:310px;overflow-y:auto;">
                        <table class="table tm-table">
                            <thead>
                                <tr>
                                    <th>Tgl &amp; Member</th>
                                    <th>Promo / PLU</th>
                                    <th>Respons</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="promoLogsBody">
                                <tr><td colspan="4" class="tm-loading">Memuat log...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 6: TARGET BELANJA MEMBER
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-target">
        <div class="tm-card">
            <div class="tm-card-header">
                <div>
                    <h2 class="tm-card-title"><i class="fa-solid fa-bullseye text-danger me-2"></i>Monitoring Ketentuan Minimal Belanja Member</h2>
                    <small class="text-muted" id="targetPeriodLabel">Evaluasi Bulan Berjalan</small>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-primary fw-bold" onclick="TM.openSettingsModal()"><i class="fa-solid fa-sliders me-1"></i> Konfigurasi Target</button>
                    <button class="btn btn-sm btn-success" onclick="TM.exportCsv('target_belanja')"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
                </div>
            </div>
            <div class="p-3">
                <div id="targetNotConfiguredAlert" class="alert alert-warning d-none rounded-3 small mb-3">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    <strong>Ketentuan Minimal Belanja Belum Ditetapkan:</strong> Sistem tidak mengasumsikan nominal minimal belanja perusahaan secara sepihak. Klik <strong>Konfigurasi Target</strong> untuk menetapkan minimal belanja bulanan resmi SPI (atau atur target khusus per member melalui Detail Member).
                </div>

                <div class="tm-kpi-grid mb-3" id="targetSummaryGrid"></div>

                <div class="tm-filter-bar">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="text" id="tgtSearch" class="form-control form-control-sm" placeholder="Cari member atau MR...">
                        </div>
                        <div class="col-md-3">
                            <select id="tgtMr" class="form-select form-select-sm"><option value="">Semua MR</option></select>
                        </div>
                        <div class="col-md-3">
                            <select id="tgtStatus" class="form-select form-select-sm">
                                <option value="">Semua Status</option>
                                <option value="hampir">Hampir Tercapai (&ge;80%)</option>
                                <option value="kurang">Belum Memenuhi</option>
                                <option value="nol">Belum Belanja</option>
                                <option value="tercapai">Tercapai</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-primary w-100" onclick="TM.loadTargetBelanja(1)">Filter</button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table tm-table">
                        <thead>
                            <tr>
                                <th style="width:32px;" class="text-center" title="Pilih untuk WA Blast (maks. 10 nomor berbeda)">
                                    <i class="fa-brands fa-whatsapp text-success"></i>
                                </th>
                                <th>Member</th>
                                <th>MR</th>
                                <th class="text-end">Target Minimal</th>
                                <th class="text-end">Realisasi MTD</th>
                                <th class="text-end">Kekurangan</th>
                                <th style="width:170px;">Pencapaian</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="targetTableBody">
                            <tr><td colspan="8" class="tm-loading">Memuat data target...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                    <div class="small text-muted" id="targetMeta">Menampilkan 0 member</div>
                    <div class="btn-group btn-group-sm" id="targetPagination"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 7: ORDER & PENJUALAN (INTEGRASI PB OBI READ-ONLY)
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-orders">
        <div class="tm-card">
            <div class="tm-card-header">
                <div>
                    <h2 class="tm-card-title"><i class="fa-solid fa-cart-shopping text-success me-2"></i>Monitoring Order PB &amp; Penjualan Member</h2>
                    <small class="text-muted">Sumber read-only <code>tbtr_obi_h</code> — lengkap dengan estimasi pengiriman, detail item PB (cek barang kosong), dan atribusi Telemarketing.</small>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-success" onclick="TM.exportCsv('orders')"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
                </div>
            </div>
            <div class="p-3">
                <div class="tm-kpi-grid mb-3" id="ordersSummaryGrid"></div>

                <div class="tm-filter-bar">
                    <div class="row g-2">
                        <div class="col-md-3">
                            <input type="text" id="ordSearch" class="form-control form-control-sm" placeholder="Cari No PB, No Trans, Member...">
                        </div>
                        <div class="col-6 col-md-2">
                            <select id="ordStatus" class="form-select form-select-sm">
                                <option value="">Semua Status PB</option>
                                <option value="selesai">Selesai Struk</option>
                                <option value="proses">Sedang Proses</option>
                                <option value="batal">Batal</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <select id="ordAttr" class="form-select form-select-sm">
                                <option value="">Semua Atribusi</option>
                                <option value="linked_only">Terhubung No PB TM</option>
                                <option value="tm_only">Semua Terkait TM</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="number" id="ordMinVal" class="form-control form-control-sm" placeholder="Min Nilai Rp">
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="text" id="ordAgent" class="form-control form-control-sm" placeholder="Petugas TM...">
                        </div>
                        <div class="col-md-1">
                            <button class="btn btn-sm btn-primary w-100" onclick="TM.loadOrders(1)"><i class="fa-solid fa-search"></i></button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table tm-table">
                        <thead>
                            <tr>
                                <th>Tanggal PB</th>
                                <th>No PB / Trans</th>
                                <th>Member</th>
                                <th class="text-end">Nilai Transaksi</th>
                                <th class="text-center">Item</th>
                                <th>Status PB</th>
                                <th>Pengiriman &amp; Estimasi</th>
                                <th>Atribusi Telemarketing</th>
                                <th class="text-end">Detail</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody">
                            <tr><td colspan="9" class="tm-loading">Memuat order...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                    <div class="small text-muted" id="ordersMeta">Menampilkan 0 order</div>
                    <div class="btn-group btn-group-sm" id="ordersPagination"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 7B: STOK BARANG GUDANG PER ALAMAT + GAMBAR PRODUK
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-warehouse">
        <div class="tm-card">
            <div class="tm-card-header">
                <div>
                    <h2 class="tm-card-title"><i class="fa-solid fa-boxes-stacked text-primary me-2"></i>Stok Barang di Gudang per Alamat Rak (Live + Gambar + Promo + Limit)</h2>
                    <small class="text-muted">Cek sisa stok display (Beam), gudang atas (Storage), LPP toko, seluruh promo/potongan aktif, serta pembatasan kuota/limit transaksi (<code>tbtabel_maxtransaksi</code>) dalam satu layar.</small>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-success" onclick="TM.exportCsv('warehouse_stock')"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
                </div>
            </div>
            <div class="p-3">
                <div class="tm-kpi-grid mb-3" id="whSummaryGrid"></div>

                <div class="tm-filter-bar">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold mb-1">Cari PLU / Nama Barang / Alamat Rak</label>
                            <input type="text" id="whSearch" class="form-control form-control-sm" placeholder="Ketik PLU, nama barang, atau GF07...">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold mb-1">Kode Rak</label>
                            <select id="whRak" class="form-select form-select-sm"><option value="">Semua Rak</option></select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold mb-1">Tipe Rak</label>
                            <select id="whTipe" class="form-select form-select-sm">
                                <option value="">Semua Tipe</option>
                                <option value="B">B - Beam (Display Picking)</option>
                                <option value="S">S - Storage (Gudang Atas)</option>
                                <option value="H">H - Hadiah (HDH)</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold mb-1">Filter Stok / Promo / Limit</label>
                            <select id="whStock" class="form-select form-select-sm">
                                <option value="">Semua</option>
                                <option value="positive" selected>Ada Stok (&gt; 0)</option>
                                <option value="low">Stok Menipis (&le; 2 Ctn)</option>
                                <option value="promo">Ada Promo / Potongan Aktif</option>
                                <option value="limited">Ada Pembatasan / Limit</option>
                                <option value="empty">Stok Alamat Kosong (0)</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <button class="btn btn-sm btn-primary w-100 fw-bold" onclick="TM.loadWarehouseStock(1)"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari Stok</button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table tm-table">
                        <thead>
                            <tr>
                                <th style="width:62px;">Foto</th>
                                <th>PLU &amp; Nama Barang</th>
                                <th>Alamat &amp; Tipe Rak</th>
                                <th class="text-end">Sisa Stok Alamat</th>
                                <th class="text-end">Total Gudang &amp; LPP</th>
                                <th>Harga, Potongan &amp; Promo Aktif</th>
                                <th>Pembatasan / Limit</th>
                                <th>Exp Date</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="whTableBody">
                            <tr><td colspan="9" class="tm-loading">Memuat stok gudang per alamat...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                    <div class="small text-muted" id="whMeta">Menampilkan 0 baris</div>
                    <div class="btn-group btn-group-sm" id="whPagination"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 7C: AI ONGKIR — SIMULASI BELANJA & REKOMENDASI GRATIS ONGKIR
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-ongkir">
        <div class="tm-card">
            <div class="tm-card-header">
                <div>
                    <h2 class="tm-card-title"><i class="fa-solid fa-truck-fast text-primary me-2"></i>Simulasi AI Ongkir — Strategi Belanja &amp; Gratis Ongkir SPI</h2>
                    <small class="text-muted">Fokus simulasi keranjang, batas gratis ongkir &amp; rekomendasi armada (terhubung langsung ke <code>sales/ai_ongkir.php</code>, ringan &amp; full width).</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-sm btn-outline-primary fw-bold" onclick="TM.openAiOngkir('', 'sim')"><i class="fa-solid fa-rotate me-1"></i> Reset Simulasi</button>
                    <a href="../sales/ai_ongkir.php" target="_blank" id="btnOngkirNewTab" class="btn btn-sm btn-dark fw-bold"><i class="fa-solid fa-up-right-from-square me-1"></i> Tab Penuh</a>
                </div>
            </div>
            <div class="p-0 position-relative">
                <div id="ongkirLoader" class="tm-loading py-5"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat simulasi AI Ongkir...</div>
                <iframe id="ongkirFrame" class="tm-ongkir-frame d-none" title="Simulasi AI Ongkir SPI Subang"></iframe>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 8: KELUHAN & TINDAK LANJUT
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-complaints">
        <div class="tm-kpi-grid mb-3" id="compSummaryGrid"></div>

        <div class="tm-card">
            <div class="tm-card-header">
                <div>
                    <h2 class="tm-card-title"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Keluhan, Masukan &amp; Monitoring Tindak Lanjut</h2>
                    <small class="text-muted">Koordinasi dengan bagian terkait &amp; pemantauan SLA penyelesaian.</small>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-danger fw-bold" onclick="TM.openComplaintModal()"><i class="fa-solid fa-plus me-1"></i> Catat Keluhan</button>
                    <button class="btn btn-sm btn-success" onclick="TM.exportCsv('complaints')"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
                </div>
            </div>
            <div class="p-3">
                <div class="tm-filter-bar">
                    <div class="row g-2">
                        <div class="col-md-5">
                            <input type="text" id="cmpSearch" class="form-control form-control-sm" placeholder="Cari tiket, member, keluhan, bagian terkait...">
                        </div>
                        <div class="col-md-3">
                            <select id="cmpStatusFilter" class="form-select form-select-sm">
                                <option value="">Semua Status</option>
                                <option value="open">Belum Selesai (Open)</option>
                                <?php foreach ($complaintStatuses as $k => $v): ?>
                                    <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="cmpOnlyOverdue">
                                <label class="form-check-label small fw-bold text-danger" for="cmpOnlyOverdue">Hanya Terlambat</label>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-primary w-100" onclick="TM.loadComplaints()">Filter</button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table tm-table">
                        <thead>
                            <tr>
                                <th>Tiket &amp; Tgl</th>
                                <th>Member</th>
                                <th>Keluhan &amp; Kategori</th>
                                <th>Bagian Terkait</th>
                                <th>Prioritas</th>
                                <th>Status &amp; SLA</th>
                                <th>Tindak Lanjut</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="complaintsTableBody">
                            <tr><td colspan="8" class="tm-loading">Memuat keluhan...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 9: LAPORAN & ANALISIS (18 METRIK + PERFORMA PETUGAS)
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-reports">
        <div class="tm-card mb-3">
            <div class="tm-card-header">
                <div>
                    <h2 class="tm-card-title"><i class="fa-solid fa-chart-column text-primary me-2"></i>Laporan Operasional &amp; Efektivitas Telemarketing</h2>
                    <small class="text-muted">Rekap siap serah terima kepada Member Relation Supv./Jr. Supv. - Stock Point.</small>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <select id="repAgentFilter" class="form-select form-select-sm" style="width:170px;" onchange="TM.loadReports()">
                        <option value="">Semua Petugas</option>
                    </select>
                    <button class="btn btn-sm btn-outline-dark fw-bold" onclick="window.print()"><i class="fa-solid fa-print me-1"></i> Cetak SPV</button>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-success dropdown-toggle fw-bold" data-bs-toggle="dropdown"><i class="fa-solid fa-download me-1"></i> Export CSV</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" onclick="TM.exportCsv('activities');return false;">Log Aktivitas Kontak</a></li>
                            <li><a class="dropdown-item" href="#" onclick="TM.exportCsv('agenda');return false;">Daftar Prioritas Agenda</a></li>
                            <li><a class="dropdown-item" href="#" onclick="TM.exportCsv('inactive');return false;">Member Tidak Aktif / Menurun</a></li>
                            <li><a class="dropdown-item" href="#" onclick="TM.exportCsv('promo_logs');return false;">Log Promo &amp; Respons</a></li>
                            <li><a class="dropdown-item" href="#" onclick="TM.exportCsv('target_belanja');return false;">Pencapaian Target Belanja</a></li>
                            <li><a class="dropdown-item" href="#" onclick="TM.exportCsv('orders');return false;">Order &amp; Penjualan PB</a></li>
                            <li><a class="dropdown-item" href="#" onclick="TM.exportCsv('warehouse_stock');return false;">Stok Gudang per Alamat</a></li>
                            <li><a class="dropdown-item" href="#" onclick="TM.exportCsv('complaints');return false;">Daftar Keluhan Member</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="p-3">
                <div class="tm-kpi-grid mb-3" id="reportsMetricsGrid"></div>

                <div class="border rounded-4 p-3 bg-white mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-calendar-week text-primary me-1"></i>Rekap Aktivitas Kontak (Harian / Mingguan / Bulanan)</h6>
                        <div class="btn-group btn-group-sm" id="repPeriodBucketGroup">
                            <button type="button" class="btn btn-primary active" onclick="TM.setReportBucket('daily', this)">Harian</button>
                            <button type="button" class="btn btn-outline-primary" onclick="TM.setReportBucket('weekly', this)">Mingguan</button>
                            <button type="button" class="btn btn-outline-primary" onclick="TM.setReportBucket('monthly', this)">Bulanan</button>
                        </div>
                    </div>
                    <div style="height:220px;"><canvas id="chartRepBucket"></canvas></div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-lg-6">
                        <div class="border rounded-4 p-3 bg-white h-100">
                            <h6 class="fw-bold mb-2">Distribusi Status Hasil Kontak</h6>
                            <div style="height:240px;"><canvas id="chartRepStatus"></canvas></div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="border rounded-4 p-3 bg-white h-100">
                            <h6 class="fw-bold mb-2">Kendala / Alasan Member Tidak Belanja</h6>
                            <div id="repObstaclesList" class="small text-muted">Memuat...</div>
                        </div>
                    </div>
                </div>

                <div class="border rounded-4 bg-white overflow-hidden">
                    <div class="p-3 border-bottom fw-bold">Performa Per Petugas Telemarketing</div>
                    <div class="table-responsive">
                        <table class="table tm-table">
                            <thead>
                                <tr>
                                    <th>Petugas</th>
                                    <th class="text-center">Total Kontak</th>
                                    <th class="text-center">Member Unik</th>
                                    <th class="text-center">Berhasil (%)</th>
                                    <th class="text-center">Berminat/Order</th>
                                    <th class="text-center">Order Terhubung PB</th>
                                    <th class="text-end">Nilai Terhubung PB</th>
                                    <th class="text-center">Order Pasca-Kontak</th>
                                    <th class="text-center">Follow-up Tertunda</th>
                                </tr>
                            </thead>
                            <tbody id="repAgentBody">
                                <tr><td colspan="9" class="tm-loading">Memuat performa petugas...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         TAB 12: VOUCHER / I-KUPON & POIN MEMBER + CEK SERVER POIN
    ================================================================= -->
    <section class="tm-tab-pane d-none" id="pane-voucher_poin">
        <!-- Status Server MyPoin Banner -->
        <div class="tm-card mb-3 border-start border-4 border-primary" id="vpServerCard">
            <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div id="vpServerIcon" class="rounded-circle d-flex align-items-center justify-content-center bg-light border" style="width:42px;height:42px;">
                        <i class="fa-solid fa-server text-primary"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <strong class="small">Status Server Poin (MyPoin Sync)</strong>
                            <span class="badge bg-secondary" id="vpServerBadge">Memeriksa...</span>
                        </div>
                        <div class="small text-muted mt-1" id="vpServerMeta">Mengecek log sinkronisasi <code>mypoin_log_temp</code> &amp; <code>tbtr_perolehanmypoin</code>...</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-danger d-none" id="btnToggleVpServerErr" onclick="TM.toggleVpServerErrors()">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Lihat Detail Error Server (<span id="vpServerErrCount">0</span>)
                    </button>
                    <button type="button" class="btn btn-sm btn-light border" onclick="TM.loadVpServerHealth()">
                        <i class="fa-solid fa-arrows-rotate me-1"></i> Cek Server Poin
                    </button>
                </div>
            </div>
            <div class="border-top p-3 bg-light d-none" id="vpServerErrBox">
                <div class="row g-3">
                    <div class="col-lg-4">
                        <div class="small fw-bold mb-2"><i class="fa-solid fa-calendar-days me-1 text-primary"></i>Ringkasan Sync 7 Hari Terakhir</div>
                        <div class="table-responsive bg-white rounded border">
                            <table class="table table-sm mb-0" style="font-size:0.78rem;">
                                <thead class="table-light">
                                    <tr><th>Tanggal</th><th class="text-end">Total</th><th class="text-end text-success">Sukses</th><th class="text-end text-danger">Error</th></tr>
                                </thead>
                                <tbody id="vpServerDailyBody"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-8">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="small fw-bold text-danger"><i class="fa-solid fa-bug me-1"></i>Log Error Sinkronisasi Poin Terbaru (Preview 25 Baris)</div>
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <select id="vpErrExportDays" class="form-select form-select-sm" style="width:135px;">
                                    <option value="14">14 Hari Terakhir</option>
                                    <option value="30">30 Hari Terakhir</option>
                                    <option value="all">Semua Error</option>
                                </select>
                                <button type="button" class="btn btn-sm btn-success" onclick="TM.downloadVpServerErrors('excel')">
                                    <i class="fa-solid fa-file-excel me-1"></i> Download Excel
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="TM.downloadVpServerErrors('csv')">
                                    <i class="fa-solid fa-file-csv me-1"></i> CSV
                                </button>
                            </div>
                        </div>
                        <div class="table-responsive bg-white rounded border" style="max-height:240px;">
                            <table class="table table-sm mb-0" style="font-size:0.76rem;">
                                <thead class="table-light">
                                    <tr><th>Waktu</th><th>ID Transaksi</th><th>No HP / MyPoin</th><th>Respon Server</th></tr>
                                </thead>
                                <tbody id="vpServerErrBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sub-Navigasi 5 Bagian -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="btn-group btn-group-sm flex-wrap" role="group" id="vpSubTabs">
                <button type="button" class="btn btn-primary active" data-vp="active_vouchers">
                    <i class="fa-solid fa-ticket me-1"></i> Vocer Aktif <span class="badge bg-light text-dark ms-1" id="vpBadgeActive">0</span>
                </button>
                <button type="button" class="btn btn-outline-primary" data-vp="inactive_vouchers">
                    <i class="fa-solid fa-ban me-1"></i> Vocer Tidak Aktif <span class="badge bg-secondary ms-1" id="vpBadgeInactive">0</span>
                </button>
                <button type="button" class="btn btn-outline-primary" data-vp="member_vouchers">
                    <i class="fa-solid fa-users-viewfinder me-1"></i> Member Dapat Vocer
                </button>
                <button type="button" class="btn btn-outline-primary" data-vp="point_history">
                    <i class="fa-solid fa-clock-rotate-left me-1"></i> Riwayat Poin (Detail)
                </button>
                <button type="button" class="btn btn-outline-primary" data-vp="member_points">
                    <i class="fa-solid fa-coins me-1"></i> Poin Member
                </button>
            </div>
        </div>

        <!-- Filter & Ringkasan Dinamis -->
        <div class="tm-card mb-3">
            <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <input type="text" id="vpSearch" class="form-control form-control-sm" style="width:240px;" placeholder="Cari kode / nama / member / transaksi...">
                    <div id="vpDateFilterWrap" class="d-none align-items-center gap-1 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="TM.setVpDatePreset('today')" title="Tampilkan hari ini">Hari Ini</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="TM.setVpDatePreset('month')" title="Tampilkan bulan ini">Bulan Ini</button>
                        <input type="date" id="vpStart" class="form-control form-control-sm" style="width:136px;" value="<?= date('Y-m-01') ?>">
                        <span class="small text-muted">s/d</span>
                        <input type="date" id="vpEnd" class="form-control form-control-sm" style="width:136px;" value="<?= date('Y-m-d') ?>">
                    </div>
                    <select id="vpPointType" class="form-select form-select-sm d-none" style="width:180px;" onchange="TM.loadVpActiveSub(1)">
                        <option value="all">Semua Mutasi Poin</option>
                        <option value="earn">Perolehan Poin (+)</option>
                        <option value="redeem">Penukaran / Redeem (-)</option>
                        <option value="failed">Gagal Sync Server</option>
                    </select>
                    <select id="vpPointSort" class="form-select form-select-sm d-none" style="width:200px;" onchange="TM.loadVpActiveSub(1)">
                        <option value="saldo_desc">Urut: Estimasi Saldo Tertinggi</option>
                        <option value="dapat_desc">Urut: Total Perolehan Tertinggi</option>
                        <option value="tukar_desc">Urut: Total Penukaran Tertinggi</option>
                        <option value="gagal_desc">Urut: Poin Gagal Sync</option>
                        <option value="nama_asc">Urut: Nama Member A-Z</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-primary" onclick="TM.loadVpActiveSub(1)">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Terapkan / Cari
                    </button>
                </div>
                <div class="small text-muted fw-semibold" id="vpSummaryLine">Memuat data...</div>
            </div>

            <div class="table-responsive">
                <table class="table tm-table mb-0">
                    <thead id="vpTableHead"></thead>
                    <tbody id="vpTableBody">
                        <tr><td colspan="8" class="tm-loading">Memuat data Voucher &amp; Poin...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small text-muted" id="vpPageInfo">-</span>
                <div class="btn-group btn-group-sm" id="vpPagination"></div>
            </div>
        </div>
    </section>
</div>

<!-- ====================================================================
     MODAL 1: CATAT AKTIVITAS TELEMARKETING (ANTI DOUBLE SUBMIT)
===================================================================== -->
<div class="modal fade" id="modalQuickActivity" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-phone-volume me-2"></i>Catat Aktivitas Telemarketing</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formActivity" onsubmit="TM.submitActivity(event)">
                <input type="hidden" id="actIdemKey">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6 tm-autocomplete">
                            <label class="form-label small fw-bold">Member Merah SPI <span class="text-danger">*</span></label>
                            <input type="text" id="actMemberSearch" class="form-control form-control-sm" placeholder="Ketik kode / nama member..." autocomplete="off" required>
                            <input type="hidden" id="actMemberCode">
                            <div id="actMemberAc" class="tm-ac-list"></div>
                            <small class="text-muted" id="actMemberInfo"></small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Tanggal &amp; Jam</label>
                            <input type="datetime-local" id="actContactAt" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Petugas <span class="text-danger">*</span></label>
                            <input type="text" id="actAgentName" class="form-control form-control-sm" value="<?= htmlspecialchars($currentAgent) ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Media Kontak</label>
                            <select id="actChannel" class="form-select form-select-sm">
                                <option value="telepon">Telepon</option>
                                <option value="whatsapp">WhatsApp</option>
                                <option value="kunjungan">Koordinasi MR / Kunjungan</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Status Kontak <span class="text-danger">*</span></label>
                            <select id="actStatus" class="form-select form-select-sm" required onchange="TM.onActStatusChange()">
                                <?php foreach ($contactStatuses as $k => $v): ?>
                                    <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Jadwal Follow-up</label>
                            <input type="date" id="actFollowupDate" class="form-control form-control-sm">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Ringkasan Pembicaraan <span class="text-danger">*</span></label>
                            <textarea id="actSummary" class="form-control form-control-sm" rows="2" placeholder="Contoh: Menawarkan promo minyak goreng & beras, member rencana order besok pagi via PB..." required></textarea>
                        </div>

                        <div class="col-md-6 tm-autocomplete">
                            <label class="form-label small fw-bold">Promo yang Ditawarkan</label>
                            <input type="text" id="actPromoOffered" class="form-control form-control-sm" placeholder="Ketik nama/kode promo aktif SPI..." autocomplete="off">
                            <input type="hidden" id="actPromoCode">
                            <div id="actPromoAc" class="tm-ac-list"></div>
                        </div>
                        <div class="col-md-6 tm-autocomplete">
                            <label class="form-label small fw-bold">Produk / PLU Ditawarkan</label>
                            <input type="text" id="actProductOffered" class="form-control form-control-sm" placeholder="Ketik PLU atau nama barang..." autocomplete="off">
                            <input type="hidden" id="actPlu">
                            <div id="actProdAc" class="tm-ac-list"></div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Respons Member</label>
                            <input type="text" id="actResponse" class="form-control form-control-sm" placeholder="Antusias / Pertimbangkan / Tolak">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Kendala Member</label>
                            <input type="text" id="actObstacle" class="form-control form-control-sm" list="obstacleSuggestions" placeholder="Stok masih ada / Harga / Pengiriman...">
                            <datalist id="obstacleSuggestions">
                                <option value="Stok di toko masih banyak">
                                <option value="Harga kalah bersaing">
                                <option value="Kendala jadwal pengiriman / COD">
                                <option value="Barang yang dicari kosong">
                                <option value="Kendala modal / arus kas">
                                <option value="Toko sedang tutup / renovasi">
                                <option value="Belanja di kompetitor">
                            </datalist>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Potensi Order (Rp)</label>
                            <input type="number" id="actPotential" class="form-control form-control-sm" min="0" step="1000" value="0">
                        </div>

                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Tautkan No PB (Jika Sudah Order)</label>
                            <input type="text" id="actLinkedNoPb" class="form-control form-control-sm" placeholder="Opsional: nomor PB untuk atribusi valid">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-bold">Catatan Tambahan</label>
                            <input type="text" id="actNotes" class="form-control form-control-sm" placeholder="Catatan koordinasi gudang / pengiriman / MR...">
                        </div>

                        <!-- Opsi otomatis buat tiket keluhan jika status = keluhan -->
                        <div class="col-12 d-none" id="actComplaintWrap">
                            <div class="p-3 bg-danger-subtle border border-danger-subtle rounded-3">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="actAutoComplaint" checked>
                                    <label class="form-check-label small fw-bold text-danger" for="actAutoComplaint">Buat Tiket Keluhan Otomatis di Modul Keluhan &amp; Tindak Lanjut</label>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-5">
                                        <select id="actCompCat" class="form-select form-select-sm">
                                            <?php foreach ($complaintCats as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option><?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <select id="actCompDept" class="form-select form-select-sm">
                                            <?php foreach ($relatedDepts as $d): ?><option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($d) ?></option><?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <select id="actCompPrio" class="form-select form-select-sm">
                                            <option value="tinggi">Prioritas Tinggi</option>
                                            <option value="sedang">Prioritas Sedang</option>
                                            <option value="rendah">Prioritas Rendah</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="actClosePrevFu" checked>
                                <label class="form-check-label small text-muted" for="actClosePrevFu">Tandai jadwal follow-up lama untuk member ini sebagai selesai</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-4" id="btnSaveActivity"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Aktivitas</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 2: DETAIL DATABASE MEMBER TERINTEGRASI (MODUL L)
===================================================================== -->
<div class="modal fade" id="modalMemberDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="mdTitle">Detail Member</h5>
                    <small class="text-white-50" id="mdSubtitle">-</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="mdBody">
                <div class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat profil lengkap member...</div>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 3: CATAT PENYAMPAIAN PROMO & EDUKASI PRODUK
===================================================================== -->
<div class="modal fade" id="modalPromoLog" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="plModalTitle"><i class="fa-solid fa-tags me-2"></i>Catat Penyampaian Promo / Edukasi</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formPromoLog" onsubmit="TM.submitPromoLog(event)">
                <input type="hidden" id="plId">
                <input type="hidden" id="plIdemKey">
                <div class="modal-body">
                    <div class="mb-2 tm-autocomplete" id="plMemberWrap">
                        <label class="form-label small fw-bold">Member Sasaran <span class="text-danger">*</span></label>
                        <input type="text" id="plMemberSearch" class="form-control form-control-sm" placeholder="Cari member..." autocomplete="off" required>
                        <input type="hidden" id="plMemberCode">
                        <div id="plMemberAc" class="tm-ac-list"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small fw-bold">Kode Promo</label>
                            <input type="text" id="plPromoCode" class="form-control form-control-sm">
                        </div>
                        <div class="col-8">
                            <label class="form-label small fw-bold">Nama Promo <span class="text-danger">*</span></label>
                            <input type="text" id="plPromoName" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small fw-bold">PLU</label>
                            <input type="text" id="plPlu" class="form-control form-control-sm">
                        </div>
                        <div class="col-8">
                            <label class="form-label small fw-bold">Nama Produk</label>
                            <input type="text" id="plProductName" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Periode Mulai</label>
                            <input type="date" id="plStart" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Periode Akhir</label>
                            <input type="date" id="plEnd" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Informasi Promo / Edukasi</label>
                        <textarea id="plInfo" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Respons Member</label>
                            <select id="plResponse" class="form-select form-select-sm">
                                <option value="disampaikan">Disampaikan (Belum Respon)</option>
                                <option value="merespons">Merespons / Bertanya</option>
                                <option value="tertarik">Tertarik Promo</option>
                                <option value="order">Order Promo</option>
                                <option value="tidak_tertarik">Tidak Tertarik</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Tingkat Minat</label>
                            <select id="plInterest" class="form-select form-select-sm">
                                <option value="tinggi">Tinggi</option>
                                <option value="sedang" selected>Sedang</option>
                                <option value="rendah">Rendah</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Follow-up</label>
                            <input type="date" id="plFollowup" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">No PB Terkait (Opsional)</label>
                            <input type="text" id="plLinkedNoPb" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold" id="btnSavePromoLog">Simpan Log Promo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 4: BUAT / UPDATE KELUHAN MEMBER
===================================================================== -->
<div class="modal fade" id="modalComplaint" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="cmpModalTitle"><i class="fa-solid fa-triangle-exclamation me-2"></i>Catat Keluhan Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formComplaint" onsubmit="TM.submitComplaint(event)">
                <input type="hidden" id="cmpId">
                <input type="hidden" id="cmpIdemKey">
                <div class="modal-body">
                    <div class="mb-2 tm-autocomplete" id="cmpMemberWrap">
                        <label class="form-label small fw-bold">Member <span class="text-danger">*</span></label>
                        <input type="text" id="cmpMemberSearch" class="form-control form-control-sm" placeholder="Cari member..." autocomplete="off">
                        <input type="hidden" id="cmpMemberCode">
                        <div id="cmpMemberAc" class="tm-ac-list"></div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Isi Keluhan / Masukan <span class="text-danger">*</span></label>
                        <textarea id="cmpText" class="form-control form-control-sm" rows="3" required></textarea>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Kategori</label>
                            <select id="cmpCategory" class="form-select form-select-sm">
                                <?php foreach ($complaintCats as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Bagian Terkait</label>
                            <select id="cmpDept" class="form-select form-select-sm">
                                <?php foreach ($relatedDepts as $d): ?><option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($d) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small fw-bold">Prioritas</label>
                            <select id="cmpPriority" class="form-select form-select-sm">
                                <option value="tinggi">Tinggi</option>
                                <option value="sedang" selected>Sedang</option>
                                <option value="rendah">Rendah</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold">Status</label>
                            <select id="cmpStatus" class="form-select form-select-sm">
                                <?php foreach ($complaintStatuses as $k => $v): ?><option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v['label']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold">Target Selesai</label>
                            <input type="date" id="cmpDueDate" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Tindak Lanjut / Koordinasi</label>
                        <input type="text" id="cmpFollowupAction" class="form-control form-control-sm" placeholder="Langkah koordinasi dengan gudang / MR / ekspedisi...">
                    </div>
                    <div>
                        <label class="form-label small fw-bold">Catatan Penyelesaian</label>
                        <textarea id="cmpResolutionNotes" class="form-control form-control-sm" rows="2" placeholder="Diisi saat keluhan selesai / ditutup..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-bold" id="btnSaveComplaint">Simpan Keluhan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 5: PENGATURAN KRITERIA & TARGET OPERASIONAL
===================================================================== -->
<div class="modal fade" id="modalSettings" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-sliders me-2"></i>Pengaturan Kriteria &amp; Target Telemarketing</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formSettings" onsubmit="TM.submitSettings(event)">
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Cakupan Target Database Member</label>
                        <select id="setScope" class="form-select form-select-sm">
                            <option value="all_2h">Semua Member Merah Cabang 2H (cus_flagmemberkhusus = Y)</option>
                            <option value="spi_only">Khusus Member Flag SPI Aktif (cus_flag_spi = Y)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Target Kontak / Hari</label>
                            <input type="number" id="setDailyContact" class="form-control form-control-sm" min="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Target Order / Hari</label>
                            <input type="number" id="setDailyOrder" class="form-control form-control-sm" min="0">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Ketentuan Minimal Belanja Bulanan (Rp)</label>
                        <input type="number" id="setMinSpend" class="form-control form-control-sm" min="0" step="50000">
                        <small class="text-muted">Isi <code>0</code> jika belum ada ketentuan resmi perusahaan.</small>
                    </div>
                    <hr class="my-2">
                    <div class="small fw-bold text-primary mb-2">Kriteria Klasifikasi Keaktifan Member</div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small fw-bold">Aktif &le; (hari)</label>
                            <input type="number" id="setActiveDays" class="form-control form-control-sm" min="1">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold">Perhatian &le; (hari)</label>
                            <input type="number" id="setAttDays" class="form-control form-control-sm" min="2">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold">Tidak Aktif &ge; (hari)</label>
                            <input type="number" id="setInactDays" class="form-control form-control-sm" min="3">
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Ambang Belanja Menurun (%)</label>
                            <input type="number" id="setDropPct" class="form-control form-control-sm" min="5" max="95">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Jendela Atribusi Order (hari)</label>
                            <input type="number" id="setAttrDays" class="form-control form-control-sm" min="1" max="30">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 6: AI ANALYST TERKONTROL (MODUL N)
===================================================================== -->
<div class="modal fade" id="modalAiAnalyst" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#1e3a8a,#4f46e5);">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>AI Telemarketing Analyst (Terkontrol)</h5>
                    <small class="text-white-50">Membaca ringkasan data laporan terverifikasi — tidak menjalankan SQL bebas &amp; tidak mengarang angka.</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-1 mb-2">
                    <button class="btn btn-xs btn-outline-primary btn-sm" onclick="TM.runAi('Siapa 5 member prioritas tertinggi yang harus saya hubungi hari ini dan apa alasannya?')">Prioritas Kontak Hari Ini</button>
                    <button class="btn btn-xs btn-outline-primary btn-sm" onclick="TM.runAi('Evaluasi kondisi member belanja menurun dan tidak aktif pada periode ini serta strategi pembinaannya.')">Analisis Belanja Menurun</button>
                    <button class="btn btn-xs btn-outline-primary btn-sm" onclick="TM.runAi('Evaluasi promo yang paling direspons dan keluhan prioritas yang harus segera diselesaikan.')">Promo &amp; Keluhan Prioritas</button>
                    <button class="btn btn-xs btn-outline-primary btn-sm" onclick="TM.runAi('Buat evaluasi pencapaian target kontak, order teratribusi vs total order, dan rekomendasi tindak lanjut untuk SPV MR.')">Laporan Ringkas SPV MR</button>
                </div>
                <div class="input-group input-group-sm mb-3">
                    <input type="text" id="aiQuestionInput" class="form-control" placeholder="Tanyakan analisis berdasarkan data laporan periode aktif...">
                    <button class="btn btn-primary fw-bold" onclick="TM.runAi()"><i class="fa-solid fa-paper-plane me-1"></i> Analisis</button>
                </div>
                <div id="aiMetaBar" class="small text-muted mb-2 d-none"></div>
                <div id="aiOutputBox" class="tm-ai-output">
                    <div class="text-muted text-center py-4">
                        <i class="fa-solid fa-robot fs-3 mb-2 d-block text-primary"></i>
                        Pilih tombol pertanyaan cepat di atas atau tulis pertanyaan analisis Anda.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 7: DETAIL ITEM PB (CEK KETERSEDIAAN / KURANG PICKING)
===================================================================== -->
<div class="modal fade" id="modalOrderItems" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="oiTitle">Detail Item PB</h5>
                    <small class="text-white-50" id="oiSubtitle">-</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="oiBody">
                <div class="tm-loading">Memuat rincian item PB...</div>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 8: ZOOM FOTO PRODUK
===================================================================== -->
<div class="modal fade" id="modalImgZoom" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold mb-0" id="izTitle">Foto Produk</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center bg-light">
                <img id="izImg" src="" alt="Produk" class="img-fluid rounded-3 bg-white p-2 border" style="max-height:380px;object-fit:contain;">
                <div class="small text-muted mt-2 font-monospace" id="izMeta"></div>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 9: DETAIL STOK SEMUA ALAMAT + SEMUA PROMO & POTONGAN PLU
===================================================================== -->
<div class="modal fade" id="modalStockDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="sdTitle">Detail Stok &amp; Promo Produk</h5>
                    <small class="text-white-50" id="sdSubtitle">-</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="sdBody">
                <div class="tm-loading">Memuat rincian stok &amp; promo...</div>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 10: DETAIL POIN MEMBER (PEROLEHAN + PENUKARAN + AKUMULASI)
===================================================================== -->
<div class="modal fade" id="modalMemberPointDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="mpdTitle">Detail Poin Member</h5>
                    <small class="text-white-50" id="mpdSubtitle">-</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="mpdBody">
                <div class="tm-loading">Memuat rincian poin member...</div>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================================
     MODAL 11: WA BLAST (MAKS 10 NOMOR BERBEDA + JEDA 1 MENIT)
===================================================================== -->
<div class="modal fade" id="modalWaBlast" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="fa-brands fa-whatsapp me-2"></i>WA Blast Member SPI</h5>
                    <small class="text-white-50">Maksimal 10 nomor berbeda per kirim &bull; Jeda wajib 1 menit (60 detik) antar pengiriman</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="TM.stopWaBlast(true)"></button>
            </div>
            <div class="modal-body small">
                <div class="alert alert-warning py-2 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <i class="fa-solid fa-shield-halved me-1"></i>
                        <strong>Aturan Anti-Spam:</strong> Maksimal <b>10 nomor berbeda</b> per sesi &amp; otomatis ada <b>jeda 60 detik (1 menit)</b> antar nomor.
                    </div>
                    <span class="badge bg-dark" id="wbQueueBadge">0 / 10 Nomor</span>
                </div>

                <div class="row g-3">
                    <div class="col-md-5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold mb-0">Daftar Nomor Penerima (Maks. 10)</label>
                            <button type="button" class="btn btn-link btn-sm text-danger p-0 text-decoration-none" id="wbClearBtn" onclick="TM.clearWaBlastList()">Kosongkan</button>
                        </div>
                        <div class="border rounded-3 p-2 bg-light mb-2" style="max-height:240px;overflow-y:auto;" id="wbRecipientList">
                            <div class="text-muted text-center py-3">Belum ada nomor dipilih. Centang member di tabel Agenda / Tidak Aktif, atau tambah manual di bawah.</div>
                        </div>
                        <div class="input-group input-group-sm">
                            <input type="text" id="wbManualPhone" class="form-control" placeholder="Tambah nomor manual (08xxx)...">
                            <button type="button" class="btn btn-outline-success fw-bold" onclick="TM.addManualWaNumber()">+ Tambah</button>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold mb-0">Pesan WA Blast</label>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary py-0 px-2" onclick="TM.applyWaTemplate('promo')">Promo</button>
                                <button type="button" class="btn btn-outline-secondary py-0 px-2" onclick="TM.applyWaTemplate('reaktivasi')">Reaktivasi</button>
                                <button type="button" class="btn btn-outline-secondary py-0 px-2" onclick="TM.applyWaTemplate('order')">Follow-up</button>
                            </div>
                        </div>
                        <textarea id="wbMessage" class="form-control form-control-sm mb-2" rows="6" placeholder="Tulis pesan WhatsApp...">Halo {nama_member}, kami dari tim Telemarketing SPI Indogrosir Subang. Kami ingin menginformasikan promo terbaru &amp; membantu pemesanan kebutuhan toko Bapak/Ibu hari ini. Apakah ada barang yang bisa kami bantu cek stoknya?</textarea>
                        <div class="text-muted mb-2" style="font-size:0.74rem;">
                            Placeholder otomatis: <code>{nama_member}</code>, <code>{kode_member}</code>, <code>{terakhir_belanja}</code>, <code>{hari_vakum}</code>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="wbLogActivity" checked>
                            <label class="form-check-label fw-semibold" for="wbLogActivity">Catat otomatis ke Aktivitas Telemarketing setelah terkirim</label>
                        </div>

                        <!-- Progress & Countdown Box -->
                        <div id="wbProgressBox" class="border rounded-3 p-2 bg-light d-none">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-success" id="wbProgressText">Mengirim 0 / 0...</span>
                                <span class="badge bg-warning text-dark font-monospace" id="wbCountdownBadge">Jeda: 00:60</span>
                            </div>
                            <div class="progress" style="height:8px;">
                                <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" id="wbProgressBar" style="width:0%"></div>
                            </div>
                            <div class="text-muted mt-1" style="font-size:0.75rem;" id="wbCurrentTarget">-</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <div class="text-muted small">
                    <i class="fa-regular fa-clock me-1"></i> Pastikan pop-up browser diizinkan untuk membuka WhatsApp Web.
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-danger btn-sm fw-bold d-none" id="wbStopBtn" onclick="TM.stopWaBlast(false)">
                        <i class="fa-solid fa-stop me-1"></i> Hentikan Blast
                    </button>
                    <button type="button" class="btn btn-success btn-sm fw-bold px-3" id="wbStartBtn" onclick="TM.startWaBlast()">
                        <i class="fa-brands fa-whatsapp me-1"></i> Mulai Kirim (Jeda 1 Menit)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="tm-toast-wrap" id="tmToastWrap"></div>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/vendor/chartjs/chart.umd.min.js"></script>
<script src="../assets/vendor/marked/marked.min.js"></script>
<script>
window.TM_BOOTSTRAP = {
    currentAgent: <?= json_encode($currentAgent) ?>,
    settings: <?= json_encode($settings) ?>
};
</script>
<script src="assets/telemarketing.js?v=20261208a"></script>
</body>
</html>
