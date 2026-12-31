<?php require_once __DIR__ . '/../includes/branch_info.php'; ?>
<div class="container-fluid px-0">

    <!-- Orbital Live Telemetry Header Bar -->
    <div class="orb-dash-bar">
        <div class="orb-dash-bar-left">
            <span class="orb-live-badge">
                <span class="orb-pulse-dot" aria-hidden="true"></span>
                Live Feed
            </span>
            <span class="orb-dash-meta">Ringkasan operasional <?= htmlspecialchars($ORB_BRANCH_NAME) ?> · sinkronisasi otomatis</span>
        </div>
        <div class="orb-dash-clock">
            <span><?= date('l, d-m-y') ?></span>
            <small id="jam-digital" class="ml-1"></small>
        </div>
    </div>

    <!-- Hero 6-Metric Architectural Telemetry Ledger -->
    <div class="orb-kpi-ledger">
        <div class="orb-kpi-cell orb-kpi-cell--primary">
            <div class="orb-kpi-head">
                <span class="orb-kpi-label">Sales Hari Ini</span>
                <span class="orb-kpi-icon"><i class="fas fa-wallet"></i></span>
            </div>
            <div class="orb-kpi-value" id="sales">Memuat...</div>
        </div>

        <div class="orb-kpi-cell">
            <div class="orb-kpi-head">
                <span class="orb-kpi-label">Margin</span>
                <span class="orb-kpi-icon orb-kpi-icon--amber"><i class="fas fa-money-bill"></i></span>
            </div>
            <div class="orb-kpi-value" id="margin">Memuat...</div>
        </div>

        <div class="orb-kpi-cell orb-kpi-cell--clickable" id="btn-detail-aktivasi" role="button" tabindex="0" title="Klik untuk melihat detail aktivasi member bulan ini">
            <div class="orb-kpi-head">
                <span class="orb-kpi-label">Aktivasi Bln Ini</span>
                <span class="orb-kpi-icon orb-kpi-icon--coral"><i class="fas fa-bolt"></i></span>
            </div>
            <div>
                <div class="orb-kpi-value" id="aktivasi_bulan_berjalan">Memuat...</div>
                <div class="orb-kpi-action mt-1">Lihat daftar member</div>
            </div>
        </div>

        <div class="orb-kpi-cell">
            <div class="orb-kpi-head">
                <span class="orb-kpi-label">Member Belanja</span>
                <span class="orb-kpi-icon orb-kpi-icon--info"><i class="fas fa-shopping-cart"></i></span>
            </div>
            <div class="orb-kpi-value" id="member-belanja-bulan">Memuat...</div>
        </div>

        <div class="orb-kpi-cell">
            <div class="orb-kpi-head">
                <span class="orb-kpi-label">Member Register</span>
                <span class="orb-kpi-icon orb-kpi-icon--sage"><i class="fas fa-address-card"></i></span>
            </div>
            <div class="orb-kpi-value" id="member-count">Memuat...</div>
        </div>

        <div class="orb-kpi-cell">
            <div class="orb-kpi-head">
                <span class="orb-kpi-label">STD</span>
                <span class="orb-kpi-icon orb-kpi-icon--ok"><i class="fas fa-money-check"></i></span>
            </div>
            <div class="orb-kpi-value" id="std">Memuat...</div>
        </div>
    </div>

    <!-- Grafik Sales Bulan Berjalan -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card chart-card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h5 class="card-title mb-0">Grafik Sales <?= htmlspecialchars($ORB_BRANCH_NAME) ?> Bulan Berjalan</h5>
                        <div class="orb-panel-sub">Tren harian netto sales dan margin berjalan</div>
                    </div>
                </div>
                <div class="card-body">
                    <div id="apex-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Komposisi & Jarak Member -->
    <div class="row mb-4">
        <div class="col-12 col-lg-6 mb-3 mb-lg-0">
            <div class="card chart-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Komposisi Member</h5>
                    <div class="orb-panel-sub">Sebaran register, aktif, non-transaksi, dan belanja</div>
                </div>
                <div class="card-body">
                    <div id="member-pie-chart"></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card chart-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Member Berdasarkan Jarak</h5>
                    <div class="orb-panel-sub">Distribusi radius jarak member dari gerai</div>
                </div>
                <div class="card-body">
                    <div id="distance-donut-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Sales & Margin Per Bulan -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card chart-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Grafik Sales &amp; Margin Per Bulan</h5>
                    <div class="orb-panel-sub">Perbandingan akumulasi bulanan</div>
                </div>
                <div class="card-body">
                    <div id="monthly-bar-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Perbandingan Sales, Margin & Ongkir -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card chart-card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-area text-primary mr-2"></i>Sales &amp; Margin
                            </h5>
                            <div class="orb-panel-sub" id="active-date-label"></div>
                        </div>

                        <div class="col-md-8">
                            <div class="d-flex justify-content-md-end align-items-center flex-wrap" style="gap: 8px;">
                                <div class="orb-date-bar">
                                    <input type="date" id="filter-start-date" aria-label="Tanggal mulai">
                                    <span class="date-separator">–</span>
                                    <input type="date" id="filter-end-date" aria-label="Tanggal selesai">
                                    <button id="btn-apply-filter" class="btn-search-circle" type="button" title="Terapkan rentang tanggal">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>

                                <div class="btn-group btn-group-sm" role="group" id="comparison-period-filter">
                                    <button type="button" class="btn btn-outline-light active" data-period="daily">Harian</button>
                                    <button type="button" class="btn btn-outline-light" data-period="weekly">Mingguan</button>
                                    <button type="button" class="btn btn-outline-light" data-period="monthly">Bulanan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body pt-3 pb-4">
                    <div class="row mb-4">
                        <div class="col-md-4 col-12 mb-2">
                            <div class="orb-stat-block orb-stat-block--coral">
                                <div class="orb-stat-block-label">Total Sales (Periode Ini)</div>
                                <div class="d-flex align-items-baseline flex-wrap">
                                    <h2 class="orb-stat-block-val mb-0 mr-2" id="big-sales-val">Rp 0</h2>
                                    <span id="big-sales-growth"></span>
                                </div>
                                <small class="text-muted">Periode lalu: <span id="big-sales-prev" class="text-info orb-mono">Rp 0</span></small>
                            </div>
                        </div>

                        <div class="col-md-4 col-12 mb-2">
                            <div class="orb-stat-block orb-stat-block--sage">
                                <div class="orb-stat-block-label">Total Margin (Periode Ini)</div>
                                <div class="d-flex align-items-baseline flex-wrap">
                                    <h2 class="orb-stat-block-val mb-0 mr-2" id="big-margin-val">Rp 0</h2>
                                    <span id="big-margin-growth"></span>
                                </div>
                                <small class="text-muted">Periode lalu: <span id="big-margin-prev" class="text-warning orb-mono">Rp 0</span></small>
                            </div>
                        </div>

                        <div class="col-md-4 col-12 mb-2">
                            <div class="orb-stat-block orb-stat-block--amber">
                                <div class="orb-stat-block-label">Total Ongkir (Periode Ini)</div>
                                <div class="d-flex align-items-baseline flex-wrap">
                                    <h2 class="orb-stat-block-val mb-0 mr-2" id="big-ongkir-val">Rp 0</h2>
                                    <span id="big-ongkir-growth"></span>
                                </div>
                                <small class="text-muted">Periode lalu: <span id="big-ongkir-prev" class="text-warning orb-mono">Rp 0</span></small>
                            </div>
                        </div>
                    </div>

                    <div id="combined-trend-chart" style="min-height: 550px; width: 100%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Perbandingan PB -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card chart-card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                        <div>
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-line mr-2 text-primary"></i>Perbandingan PB
                            </h5>
                            <div class="orb-panel-sub">Volume dokumen PB masuk, batal, dan performa harian</div>
                        </div>
                        <div class="orb-date-bar">
                            <input type="date" id="filter-pb-start" aria-label="Tanggal mulai PB">
                            <span class="date-separator">–</span>
                            <input type="date" id="filter-pb-end" aria-label="Tanggal selesai PB">
                            <button id="btn-filter-pb" class="btn-search-circle" type="button" title="Filter PB">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>

                    <div class="orb-pb-strip">
                        <div class="orb-pb-metric">
                            <div class="orb-stat-block-label mb-0">Total Dokumen PB</div>
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="orb-pb-num text-success" id="val-pb-curr">0</div>
                                <div class="text-right" style="line-height: 1.35;">
                                    <div class="small text-muted">Lalu: <span id="val-pb-prev" class="text-warning orb-mono font-weight-bold">0</span></div>
                                    <div id="label-growth-month" class="small font-weight-bold">Memuat...</div>
                                </div>
                            </div>
                        </div>

                        <div class="orb-pb-metric">
                            <div class="orb-stat-block-label mb-0">Total PB Batal</div>
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="orb-pb-num text-danger" id="val-pb-batal">0</div>
                                <div class="text-right" style="line-height: 1.35;">
                                    <div class="small text-muted">Lalu: <span id="val-pb-batal-prev" class="text-warning orb-mono font-weight-bold">0</span></div>
                                    <div id="label-growth-batal" class="small font-weight-bold">Memuat...</div>
                                </div>
                            </div>
                        </div>

                        <div class="orb-pb-metric">
                            <div class="orb-stat-block-label mb-0">Harian (vs Kemarin)</div>
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="orb-pb-num text-white" id="val-pb-today">0</div>
                                <div class="text-right" style="line-height: 1.35;">
                                    <div id="label-daily-title" class="small text-muted">Hari Ini</div>
                                    <div id="label-growth-day" class="small font-weight-bold">Memuat...</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div id="pb-comparison-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Perbandingan PB Per MR -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card chart-card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                        <div>
                            <h5 class="card-title mb-0">
                                <i class="fas fa-users mr-2 text-warning"></i>Perbandingan PB Per MR
                            </h5>
                            <div class="orb-panel-sub">Klik batang grafik untuk membuka rincian dokumen PB per MR</div>
                        </div>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-primary" id="btn-mr-valid">
                                    <i class="fas fa-check-circle mr-1"></i>Valid
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="btn-mr-all">
                                    <i class="fas fa-layer-group mr-1"></i>Total
                                </button>
                            </div>
                            <div class="orb-date-bar">
                                <input type="date" id="filter-mr-start" aria-label="Tanggal mulai MR">
                                <span class="date-separator">–</span>
                                <input type="date" id="filter-mr-end" aria-label="Tanggal selesai MR">
                                <button id="btn-filter-mr" class="btn-search-circle" type="button" title="Filter PB MR">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div id="mr-chart-summary" class="d-flex justify-content-between align-items-center mb-3"></div>
                    <div id="mr-comparison-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Perbandingan Sales Per MR -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card chart-card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                        <div>
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-line mr-2 text-success"></i>Perbandingan Sales Per MR
                            </h5>
                            <div class="orb-panel-sub">Klik batang periode berjalan untuk rincian member per MR</div>
                        </div>

                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                <label class="btn btn-sm btn-outline-success active" id="btn-mode-monthly">
                                    <input type="radio" name="options" autocomplete="off" checked> <i class="fas fa-calendar-alt mr-1"></i>Bulan ini
                                </label>
                                <label class="btn btn-sm btn-outline-info" id="btn-mode-daily">
                                    <input type="radio" name="options" autocomplete="off"> <i class="fas fa-history mr-1"></i>Hari ini
                                </label>
                            </div>

                            <div class="orb-date-bar">
                                <input type="date" id="filter-sales-mr-start" aria-label="Tanggal mulai sales MR">
                                <span class="date-separator">–</span>
                                <input type="date" id="filter-sales-mr-end" aria-label="Tanggal selesai sales MR">
                                <button id="btn-filter-sales-mr" class="btn-search-circle" type="button" title="Filter Sales MR">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body pt-2 pb-4" style="min-height: 500px;">
                    <div id="sales-mr-chart-summary"></div>
                    <div id="sales-mr-comparison-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sales Produk Per Kecamatan -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card card-modern position-relative">

                <div id="kecamatan-loader" class="card-loading-overlay">
                    <div class="spinner-premium"></div>
                    <div class="loading-text">Memuat data kecamatan...</div>
                </div>

                <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                    <div>
                        <h5 class="card-title mb-0">
                            <i class="fas fa-map-marked-alt mr-2 text-primary"></i>Sales Produk Per Kecamatan
                        </h5>
                        <div class="orb-panel-sub">Ranking produk terlaris dan sebaran wilayah</div>
                    </div>

                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <div class="btn-group btn-group-sm">
                            <button id="btn-sort-kec-desc" class="btn btn-outline-info active" title="Sales Terbesar">
                                <i class="fas fa-sort-amount-down mr-1"></i>Terbesar
                            </button>
                            <button id="btn-sort-kec-asc" class="btn btn-outline-info" title="Sales Terkecil">
                                <i class="fas fa-sort-amount-up mr-1"></i>Terkecil
                            </button>
                        </div>

                        <div class="btn-group btn-group-sm" id="kec-limit-group" title="Jumlah Produk di Grafik">
                            <button type="button" class="btn btn-outline-light btn-kec-limit active" data-limit="30">Top 30</button>
                            <button type="button" class="btn btn-outline-light btn-kec-limit" data-limit="50">Top 50</button>
                            <button type="button" class="btn btn-outline-light btn-kec-limit" data-limit="100">Top 100</button>
                        </div>

                        <div class="filter-capsule">
                            <i class="far fa-calendar-alt text-muted" style="font-size: 11px;"></i>
                            <input type="date" id="filter-kec-start" class="input-date-clean" aria-label="Tanggal mulai kecamatan">
                            <span class="date-separator">s/d</span>
                            <input type="date" id="filter-kec-end" class="input-date-clean" aria-label="Tanggal selesai kecamatan">
                            <button id="btn-filter-kec" class="btn-search-circle" type="button" title="Muat data kecamatan">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="row mb-4">
                        <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
                            <div class="row">
                                <div class="col-6 mb-3 mb-lg-0">
                                    <div class="card-modern h-100">
                                        <div class="card-header-gradient-pink text-white">
                                            <h6 class="mb-0 font-weight-semibold" style="font-size: 13px;"><i class="fas fa-globe mr-2 text-primary"></i>Global</h6>
                                        </div>
                                        <div class="p-3">
                                            <div class="d-flex justify-content-between align-items-baseline mb-2">
                                                <span class="text-muted small">Sales</span>
                                                <h5 id="pk-global-sales" class="mb-0 font-weight-bold text-white orb-mono" style="font-size: 0.98rem;">Rp 0</h5>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-baseline">
                                                <span class="text-muted small">Margin</span>
                                                <h6 id="pk-global-margin" class="mb-0 font-weight-bold text-warning orb-mono" style="font-size: 0.88rem;">Rp 0</h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6 mb-3 mb-lg-0">
                                    <div id="card-detail-kecamatan" class="card-modern orb-kec-clickable h-100" onclick="triggerMemberKecamatan()" role="button" tabindex="0">
                                        <div class="card-header-gradient-blue text-white d-flex justify-content-between align-items-center">
                                            <h6 id="pk-selected-name" class="mb-0 font-weight-semibold text-truncate" style="max-width: 65%; font-size: 13px;">PILIH KEC</h6>
                                            <span id="pk-trx-count" class="badge badge-light" style="font-size:10px;">0 Trx</span>
                                        </div>
                                        <div class="p-3">
                                            <div class="row">
                                                <div class="col-6" style="border-right: 1px solid var(--orb-border-subtle);">
                                                    <small class="text-muted d-block">Sales</small>
                                                    <h5 id="pk-select-sales" class="mb-0 font-weight-bold text-info orb-mono" style="font-size: 0.92rem;">Rp 0</h5>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted d-block">Margin</small>
                                                    <h5 id="pk-select-margin" class="mb-0 font-weight-bold text-warning orb-mono" style="font-size: 0.92rem;">Rp 0</h5>
                                                </div>
                                            </div>
                                            <hr class="my-2" style="border-color: var(--orb-border-subtle);">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">Avg/Trx</small>
                                                <span id="pk-select-avg" class="font-weight-bold text-white orb-mono" style="font-size: 12px;">Rp 0</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-7 col-md-12">
                            <div class="card-modern h-100">
                                <div class="card-header py-2 px-3">
                                    <small class="text-muted orb-mono font-weight-bold">Ranking Produk Kecamatan Terpilih</small>
                                </div>
                                <div class="row no-gutters h-100">
                                    <div class="col-md-6" style="border-right: 1px solid var(--orb-border-subtle);">
                                        <div class="p-2 text-center" style="background: var(--orb-bg-deep); border-bottom: 1px solid var(--orb-border-subtle);">
                                            <span class="text-success orb-mono font-weight-bold" style="font-size: 10.5px;">Terlaris (Qty)</span>
                                        </div>
                                        <div id="list-top-qty" class="product-scroll-list p-2"></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="p-2 text-center" style="background: var(--orb-bg-deep); border-bottom: 1px solid var(--orb-border-subtle);">
                                            <span class="text-info orb-mono font-weight-bold" style="font-size: 10.5px;">Tertinggi (Rp Sales)</span>
                                        </div>
                                        <div id="list-top-sales" class="product-scroll-list p-2"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-2">
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                                <small class="text-muted orb-mono" style="font-size: 11px;">
                                    <i class="fas fa-arrows-alt-v mr-1 text-primary"></i> Grafik Ranking Produk (gulir ke bawah untuk daftar lengkap)
                                </small>
                            </div>
                            <div class="chart-scroll-wrapper">
                                <div id="chart-kecamatan"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer py-3">
                    <small class="text-muted d-block mb-2 orb-mono" style="font-size: 11px;">Navigasi Kecamatan (geser untuk memilih wilayah)</small>
                    <div id="nav-kecamatan-container" class="kecamatan-scroll-container text-nowrap py-1">
                        <span class="text-muted font-italic ml-1">Silakan filter tanggal untuk memuat data.</span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <?php include "modal.php" ?>
    <div id="floating-tooltip"></div>
</div>

<script src="jquery/jquery-3.7.1.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
<script src="dist/js/adminlte.js"></script>
<script src="dist/chart/apexcharts.js"></script>
<script src="dashboard/script.js?v=<?= @filemtime(__DIR__ . '/script.js') ?: time() ?>"></script>
