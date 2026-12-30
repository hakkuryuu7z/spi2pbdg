<div class="mr-app" id="mrMonitoringApp">

    <!-- 1. TARGET & REALISASI MR -->
    <section class="mr-section mb-3">
        <div class="mr-sec-head">
            <div>
                <h2 id="judul_mr" class="mr-sec-title">Target &amp; Realisasi MR</h2>
                <div class="mr-sec-sub">Capaian GET member dan PB harian per salesman</div>
            </div>

            <div class="mr-toolbar">
                <div class="mr-date-group">
                    <label for="filter_tanggal" class="mr-field-label mb-0">Tanggal</label>
                    <input type="date" id="filter_tanggal" class="mr-input-date">
                </div>

                <input type="file" id="file_target" accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" style="display: none;" onchange="handleFileUpload(event)">

                <button type="button" class="mr-btn mr-btn-secondary" onclick="document.getElementById('file_target').click()">
                    <i class="fas fa-upload mr-1"></i> Upload target
                </button>
                <button type="button" class="mr-btn mr-btn-secondary" onclick="bukaModalTargetPB()">
                    <i class="fas fa-bullseye mr-1"></i> Target PB
                </button>
                <button type="button" class="mr-btn mr-btn-primary" onclick="exportToExcel()">
                    <i class="fas fa-download mr-1"></i> Unduh Excel
                </button>
                <button type="button" class="mr-btn mr-btn-icon" onclick="loadMemberData()" title="Muat ulang data">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>

        <div class="mr-split-body">
            <div class="mr-donut-pane">
                <div class="mr-donut-title">Distribusi Member (All-Time)</div>
                <div class="mr-donut-canvas">
                    <canvas id="donutChartMR"></canvas>
                </div>
                <div class="mr-mini-ledger">
                    <div class="mr-mini-cell">
                        <span class="mr-mini-label">Total member</span>
                        <strong class="mr-mini-val" id="info_total_member">0</strong>
                    </div>
                    <div class="mr-mini-cell">
                        <span class="mr-mini-label">Target bulan ini</span>
                        <strong class="mr-mini-val" id="info_target_bulanan">0</strong>
                    </div>
                </div>
            </div>

            <div class="mr-table-pane">
                <div class="table-responsive mr-table-scroll">
                    <table class="table table-dark mr-table mb-0" id="table_target_mr">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:38px">No</th>
                                <th>MR</th>
                                <th class="text-right">Target GET</th>
                                <th class="text-right">GET</th>
                                <th class="text-right">Target PB</th>
                                <th class="text-right">Jml PB</th>
                                <th class="text-right">ADT</th>
                                <th class="text-right">COD</th>
                                <th class="text-right">Nilai ADT</th>
                                <th class="text-right">Nilai COD</th>
                                <th class="text-right">Total Nilai</th>
                                <th style="min-width:105px">Capai PB</th>
                                <th style="min-width:105px">Capai GET</th>
                                <th class="text-right" id="th_harian">Harian</th>
                            </tr>
                        </thead>
                        <tbody id="body_target_mr"></tbody>
                        <tfoot id="foot_target_mr"></tfoot>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. PERBANDINGAN GET MEMBER PER MR -->
    <section class="mr-section mb-3">
        <div class="mr-sec-head">
            <div>
                <h2 class="mr-sec-title">Perbandingan GET Member per MR</h2>
                <div class="mr-sec-sub" id="get_chart_subtitle">Perolehan member baru berdasarkan rentang tanggal</div>
            </div>

            <div class="mr-toolbar">
                <div class="mr-date-group">
                    <input type="date" id="get_start_date" class="mr-input-date" title="Dari tanggal">
                    <span class="mr-date-sep">s/d</span>
                    <input type="date" id="get_end_date" class="mr-input-date" title="Sampai tanggal">
                </div>
                <button type="button" class="mr-btn mr-btn-primary" onclick="loadGETComparison()">Tampilkan</button>
                <button type="button" class="mr-btn mr-btn-secondary" onclick="resetGETRangeThisMonth()">Bulan ini</button>
            </div>
        </div>

        <!-- Ringkasan GET (ledger strip) -->
        <div class="mr-ledger">
            <div class="mr-ledger-cell">
                <div class="mr-ledger-label">Total GET</div>
                <div class="mr-ledger-val" id="widget_get_total">0</div>
            </div>
            <div class="mr-ledger-cell">
                <div class="mr-ledger-label">MR Tertinggi</div>
                <div class="mr-ledger-val mr-ledger-val-sm" id="widget_get_top_mr">-</div>
            </div>
            <div class="mr-ledger-cell">
                <div class="mr-ledger-label">Rata-rata per MR</div>
                <div class="mr-ledger-val" id="widget_get_avg">0</div>
            </div>
            <div class="mr-ledger-cell">
                <div class="mr-ledger-label">Jumlah MR</div>
                <div class="mr-ledger-val" id="widget_get_sales_count">0</div>
            </div>
        </div>

        <div class="mr-get-grid">
            <div class="mr-chart-pane">
                <div class="mr-pane-head">
                    <span class="mr-pane-title">Realisasi GET per MR</span>
                    <span class="mr-pane-note">Klik batang untuk melihat daftar member</span>
                </div>
                <div class="mr-bar-canvas">
                    <canvas id="barChartGetMR"></canvas>
                </div>
            </div>

            <div class="mr-rank-pane">
                <div class="mr-pane-head">
                    <span class="mr-pane-title">Urutan Perolehan</span>
                    <span class="mr-period-tag" id="badge_periode_range">-</span>
                </div>
                <div class="mr-rank-scroll">
                    <table class="table table-sm table-dark mr-rank-table mb-0" id="table_rank_get_mr">
                        <tbody id="body_rank_get_mr"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. PERBANDINGAN PB PER MR -->
    <section class="mr-section mb-3">
        <div class="mr-sec-head">
            <div>
                <h2 class="mr-sec-title">Perbandingan PB per MR</h2>
                <div class="mr-sec-sub">Rasio pesanan valid dibanding batal pada rentang tanggal</div>
            </div>

            <div class="mr-toolbar">
                <div class="mr-date-group">
                    <input type="date" id="pb_start_date" class="mr-input-date" title="Dari tanggal">
                    <span class="mr-date-sep">s/d</span>
                    <input type="date" id="pb_end_date" class="mr-input-date" title="Sampai tanggal">
                </div>
                <button type="button" class="mr-btn mr-btn-primary" onclick="loadPBComparison()">Tampilkan</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-dark mr-table mb-0" id="table_pb_mr">
                <thead>
                    <tr>
                        <th class="text-center" style="width:42px">No</th>
                        <th>MR</th>
                        <th class="text-right">PB Tanggal Akhir</th>
                        <th class="text-right">Total PB</th>
                        <th class="text-right">Valid</th>
                        <th class="text-right">Batal</th>
                        <th style="min-width:190px">Rasio Valid</th>
                    </tr>
                </thead>
                <tbody id="body_pb_mr"></tbody>
            </table>
        </div>
    </section>

    <!-- 4. MEMBER SLEEPER -->
    <section class="mr-section mb-4">
        <div class="mr-sec-head">
            <div>
                <h2 class="mr-sec-title">Member Sleeper</h2>
                <div class="mr-sec-sub" id="sleeper_subtitle">Daftar member tidak aktif belanja (Sleeper dan Sleeper Kembali)</div>
            </div>

            <div class="mr-toolbar">
                <select id="sleeper_status_filter" class="mr-select" onchange="applySleeperFilter()" title="Filter status">
                    <option value="ALL">Semua status</option>
                    <option value="Sleeper">Sleeper</option>
                    <option value="Sleeper Kembali">Sleeper Kembali</option>
                </select>
                <select id="sleeper_bulan_filter" class="mr-select" onchange="applySleeperFilter()" title="Filter bulan tidak aktif">
                    <option value="ALL">Semua bulan</option>
                </select>
                <select id="sleeper_salesman_filter" class="mr-select" onchange="applySleeperFilter()" title="Filter MR">
                    <option value="ALL">Semua MR</option>
                </select>
                <button type="button" class="mr-btn mr-btn-primary" onclick="exportSleeperExcel()">
                    <i class="fas fa-download mr-1"></i> Unduh Excel
                </button>
                <button type="button" class="mr-btn mr-btn-icon" onclick="loadMemberSleeper()" title="Muat ulang data sleeper">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-dark mr-table mb-0" id="table_sleeper">
                <thead>
                    <tr>
                        <th class="text-center" style="width:42px">No</th>
                        <th>Kode</th>
                        <th>Nama Member</th>
                        <th>Alamat</th>
                        <th>Tgl Reg</th>
                        <th>Belanja Terakhir</th>
                        <th class="text-right">Lama Tidur</th>
                        <th class="text-center">MR</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Total Sales</th>
                    </tr>
                </thead>
                <tbody id="body_sleeper"></tbody>
            </table>
        </div>

        <div class="mr-table-footer">
            <div class="mr-page-info" id="sleeperPageInfo"></div>
            <div id="sleeperPaginationControls"></div>
        </div>
    </section>

</div>

<?php include "modal_mr.php"; ?>

<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
<script src="dist/js/adminlte.js"></script>
<script src="plugins/chart.js/Chart.min.js"></script>
<script src="simul/scriptmr.js?v=<?= @filemtime(__DIR__ . '/simul/scriptmr.js') ?: time() ?>"></script>
