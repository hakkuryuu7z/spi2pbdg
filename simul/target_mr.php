<div class="card card-modern mb-4">
    <div class="card-header card-header-modern d-flex flex-column flex-md-row align-items-center justify-content-between">
        <div class="mb-3 mb-md-0">
            <h5 id="judul_mr" class="m-0 font-weight-bold text-white">Target & Realisasi MR</h5>
            <small class="text-muted">Monitoring performa harian sales</small>
        </div>

        <div class="form-inline justify-content-center">
            <div class="input-group input-group-sm mr-3 mb-2 mb-sm-0">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-dark border-0 text-white"><i class="far fa-calendar-alt"></i></span>
                </div>
                <input type="date" id="filter_tanggal" class="form-control bg-dark border-0 text-white">
            </div>

            <input type="file" id="file_target" accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" style="display: none;" onchange="handleFileUpload(event)">

            <button class="btn btn-sm btn-outline-warning mr-2 mb-2 mb-sm-0 btn-modern" onclick="document.getElementById('file_target').click()">
                <i class="fas fa-upload"></i> Upload Target
            </button>
            <button class="btn btn-sm btn-outline-danger mr-2 mb-2 mb-sm-0 btn-modern" onclick="bukaModalTargetPB()">
                <i class="fas fa-bullseye"></i> Set Target PB
            </button>
            <button class="btn btn-sm btn-outline-success mr-2 mb-2 mb-sm-0 btn-modern" onclick="exportToExcel()">
                <i class="fas fa-file-excel"></i> Excel
            </button>
            <button class="btn btn-sm btn-outline-info mb-2 mb-sm-0 btn-modern" onclick="loadMemberData()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>

    <div class="card-body p-4">
        <div class="row align-items-center">

            <div class="col-xl-3 col-lg-4 mb-4 mb-lg-0">
                <div class="chart-wrapper-modern">
                    <div style="position: relative; height: 220px; width: 100%;">
                        <canvas id="donutChartMR"></canvas>
                    </div>

                    <div class="chart-info text-center mt-3 w-100">
                        <h6 class="text-white font-weight-bold mb-2">Distribusi All-Time</h6>
                        <div class="d-flex justify-content-between align-items-center p-2 rounded" style="background-color: rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.05);">
                            <div class="text-center w-50" style="border-right: 1px solid rgba(255,255,255,0.1);">
                                <small class="text-muted d-block" style="font-size: 0.65rem; font-weight: bold; letter-spacing: 0.5px;">TOTAL MEMBER</small>
                                <span class="font-weight-bold text-info" id="info_total_member" style="font-size: 1.2rem;">0</span>
                            </div>
                            <div class="text-center w-50">
                                <small class="text-muted d-block" style="font-size: 0.65rem; font-weight: bold; letter-spacing: 0.5px;">TARGET BULAN INI</small>
                                <span class="font-weight-bold text-warning" id="info_target_bulanan" style="font-size: 1.2rem;">0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-9 col-lg-8">
                <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                    <table class="table table-modern" id="table_target_mr">
                        <thead style="position: sticky; top: 0; z-index: 2; background-color: #1e1e2d; font-size: 0.85rem;">
                            <tr class="text-left">
                                <th width="3%">NO</th>
                                <th width="10%">ADV (SALESMAN)</th>
                                <th width="6%" class="text-center">TARGET GET</th>
                                <th width="6%" class="text-center">GET MM</th>
                                <th width="6%" class="text-center text-warning">TARGET PB</th>
                                <th width="6%" class="text-center text-info">JML PB</th>

                                <!-- KOLOM BARU -->
                                <th width="4%" class="text-center text-light">ADT</th>
                                <th width="4%" class="text-center text-light">COD</th>
                                <th width="9%" class="text-right text-light">RP ADT</th>
                                <th width="9%" class="text-right text-light">RP COD</th>
                                <!-- END KOLOM BARU -->

                                <th width="11%" class="text-right text-success">TOTAL RUPIAH</th>
                                <th width="12%">ACHIEV PB</th>
                                <th width="12%">ACHIEV GET</th>
                                <th width="12%" class="text-center text-success" id="th_harian">GET HARI INI</th>
                            </tr>
                        </thead>
                        <tbody id="body_target_mr">
                        </tbody>
                        <tfoot id="foot_target_mr" style="position: sticky; bottom: 0; z-index: 2; background-color: #1e1e2d;"></tfoot>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- CARD PERBANDINGAN GET PER MR (GRAFIK BATANG)                   -->
<!-- ============================================================== -->
<div class="card card-modern mb-4">
    <div class="card-header card-header-modern d-flex flex-column flex-md-row align-items-center justify-content-between">
        <div class="mb-3 mb-md-0">
            <h5 class="m-0 font-weight-bold text-white">
                <i class="fas fa-chart-bar text-info mr-2"></i>Perbandingan GET Member per MR
            </h5>
            <small class="text-muted" id="get_chart_subtitle">Grafik batang analisis perolehan member baru berdasarkan filter range tanggal</small>
        </div>

        <div class="form-inline justify-content-center">
            <small class="text-muted mr-2">Filter Range:</small>
            <div class="input-group input-group-sm mr-2 mb-2 mb-sm-0">
                <input type="date" id="get_start_date" class="form-control bg-dark border-0 text-white" title="Dari Tanggal">
            </div>
            <span class="text-muted mr-2 mb-2 mb-sm-0">s/d</span>
            <div class="input-group input-group-sm mr-2 mb-2 mb-sm-0">
                <input type="date" id="get_end_date" class="form-control bg-dark border-0 text-white" title="Sampai Tanggal">
            </div>
            <button class="btn btn-sm btn-outline-info mr-2 mb-2 mb-sm-0 btn-modern" onclick="loadGETComparison()">
                <i class="fas fa-search"></i> Cek
            </button>
            <button class="btn btn-sm btn-outline-secondary mb-2 mb-sm-0 btn-modern" onclick="resetGETRangeThisMonth()" title="Reset ke Bulan Ini">
                <i class="fas fa-calendar-check"></i> Bulan Ini
            </button>
        </div>
    </div>

    <div class="card-body p-4">
        <!-- WIDGET STATISTIK SUMMARY -->
        <div class="row mb-4">
            <div class="col-6 col-md-3 mb-3 mb-md-0">
                <div class="p-3 rounded" style="background-color: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);">
                    <small class="text-muted d-block font-weight-bold" style="font-size:0.68rem; letter-spacing:0.5px;">TOTAL GET (RANGE)</small>
                    <div class="d-flex align-items-center justify-content-between mt-1">
                        <span class="font-weight-bold text-info" id="widget_get_total" style="font-size:1.5rem;">0</span>
                        <i class="fas fa-user-plus text-info" style="font-size:1.4rem; opacity:0.6;"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-3 mb-md-0">
                <div class="p-3 rounded" style="background-color: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);">
                    <small class="text-muted d-block font-weight-bold" style="font-size:0.68rem; letter-spacing:0.5px;">TOP MR / SALESMAN</small>
                    <div class="d-flex align-items-center justify-content-between mt-1">
                        <span class="font-weight-bold text-warning" id="widget_get_top_mr" style="font-size:1.3rem;">-</span>
                        <i class="fas fa-trophy text-warning" style="font-size:1.4rem; opacity:0.6;"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-3 mb-md-0">
                <div class="p-3 rounded" style="background-color: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);">
                    <small class="text-muted d-block font-weight-bold" style="font-size:0.68rem; letter-spacing:0.5px;">RATA-RATA / MR</small>
                    <div class="d-flex align-items-center justify-content-between mt-1">
                        <span class="font-weight-bold text-success" id="widget_get_avg" style="font-size:1.5rem;">0</span>
                        <i class="fas fa-chart-line text-success" style="font-size:1.4rem; opacity:0.6;"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-3 mb-md-0">
                <div class="p-3 rounded" style="background-color: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);">
                    <small class="text-muted d-block font-weight-bold" style="font-size:0.68rem; letter-spacing:0.5px;">TOTAL SALESMAN</small>
                    <div class="d-flex align-items-center justify-content-between mt-1">
                        <span class="font-weight-bold text-light" id="widget_get_sales_count" style="font-size:1.5rem;">0</span>
                        <i class="fas fa-users text-light" style="font-size:1.4rem; opacity:0.6;"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- GRAFIK BATANG & PERINGKAT SALESMAN -->
        <div class="row">
            <div class="col-xl-8 col-lg-7 mb-4 mb-lg-0">
                <div class="p-3 rounded" style="background-color: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.05);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-white font-weight-bold" style="font-size: 0.9rem;">
                            <i class="fas fa-signal mr-1 text-info"></i> Grafik Batang Realisasi GET Member
                        </span>
                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Klik batang untuk melihat detail member</small>
                    </div>
                    <div style="position: relative; height: 320px; width: 100%;">
                        <canvas id="barChartGetMR"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-5">
                <div class="p-3 rounded" style="background-color: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.05); height: 100%;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-white font-weight-bold" style="font-size: 0.9rem;">
                            <i class="fas fa-medal mr-1 text-warning"></i> Peringkat GET Salesman
                        </span>
                        <span class="badge badge-dark text-muted" id="badge_periode_range">-</span>
                    </div>
                    <div class="table-responsive" style="max-height: 290px; overflow-y: auto;">
                        <table class="table table-sm table-borderless text-white mb-0" id="table_rank_get_mr">
                            <tbody id="body_rank_get_mr">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card card-modern mb-4">
    <div class="card-header card-header-modern d-flex flex-row align-items-center justify-content-between">
        <div>
            <h5 class="m-0 font-weight-bold text-white">Perbandingan PB per MR</h5>
            <small class="text-muted">Analisis Validasi vs Batal Order</small>
        </div>

        <div class="form-inline">
            <small class="text-muted mr-2">Filter Range:</small>
            <div class="input-group input-group-sm mr-2">
                <input type="date" id="pb_start_date" class="form-control bg-dark border-0 text-white" title="Dari Tanggal">
            </div>
            <span class="text-muted mr-2">s/d</span>
            <div class="input-group input-group-sm mr-2">
                <input type="date" id="pb_end_date" class="form-control bg-dark border-0 text-white" title="Sampai Tanggal">
            </div>
            <button class="btn btn-sm btn-outline-info" onclick="loadPBComparison()">
                <i class="fas fa-search"></i> Cek
            </button>
        </div>
    </div>

    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-modern" id="table_pb_mr">
                <thead>
                    <tr class="text-left">
                        <th width="5%">NO</th>
                        <th width="15%">SALESMAN</th>
                        <th width="15%" class="text-center text-warning" style="border-right: 1px solid #444;">
                            PB HARI INI <br><small style="font-size:0.6rem">(Selected End Date)</small>
                        </th>
                        <th width="12%" class="text-center text-info">TOTAL PB <br><small>(Range)</small></th>
                        <th width="12%" class="text-center text-success">VALID <br><small>(Range)</small></th>
                        <th width="12%" class="text-center text-danger">BATAL <br><small>(Range)</small></th>
                        <th width="29%">SUCCESS RATE</th>
                    </tr>
                </thead>
                <tbody id="body_pb_mr">
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card card-modern mb-4">
    <div class="card-header card-header-modern d-flex flex-column flex-md-row align-items-center justify-content-between">
        <div class="mb-3 mb-md-0">
            <h5 class="m-0 font-weight-bold text-white">Member Sleeper</h5>
            <small class="text-muted" id="sleeper_subtitle">Monitoring member tidak aktif belanja (Sleeper & Sleeper Kembali)</small>
        </div>

        <div class="form-inline flex-wrap justify-content-center justify-content-md-end">
            <small class="text-muted mr-1">Status:</small>
            <div class="input-group input-group-sm mr-2 mb-2 mb-sm-0">
                <select id="sleeper_status_filter" class="form-control bg-dark border-0 text-white" onchange="applySleeperFilter()">
                    <option value="ALL">SEMUA STATUS</option>
                    <option value="Sleeper">Sleeper</option>
                    <option value="Sleeper Kembali">Sleeper Kembali</option>
                </select>
            </div>

            <small class="text-muted mr-1">Bulan Tidur:</small>
            <div class="input-group input-group-sm mr-2 mb-2 mb-sm-0">
                <select id="sleeper_bulan_filter" class="form-control bg-dark border-0 text-white" onchange="applySleeperFilter()">
                    <option value="ALL">SEMUA BULAN</option>
                </select>
            </div>

            <small class="text-muted mr-1">Salesman:</small>
            <div class="input-group input-group-sm mr-2 mb-2 mb-sm-0">
                <select id="sleeper_salesman_filter" class="form-control bg-dark border-0 text-white" onchange="applySleeperFilter()">
                    <option value="ALL">SEMUA</option>
                </select>
            </div>

            <button class="btn btn-sm btn-outline-info mr-2 mb-2 mb-sm-0 btn-modern" onclick="loadMemberSleeper()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>

            <button class="btn btn-sm btn-outline-success mb-2 mb-sm-0 btn-modern" onclick="exportSleeperExcel()">
                <i class="fas fa-file-excel"></i> Excel
            </button>
        </div>
    </div>

    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-modern table-hover" id="table_sleeper">
                <thead>
                    <tr class="text-left">
                        <th width="3%" class="text-center">NO</th>
                        <th width="7%">KODE</th>
                        <th width="16%">NAMA MEMBER</th>
                        <th width="20%">ALAMAT</th>
                        <th width="9%" class="text-center text-info">TGL REG</th>
                        <th width="9%" class="text-center text-danger">BELANJA TERAKHIR</th>
                        <th width="7%" class="text-center text-warning">BULAN TIDUR</th>
                        <th width="6%" class="text-center">SALESMAN</th>
                        <th width="11%" class="text-center">STATUS</th>
                        <th width="12%" class="text-right text-success">TOTAL SALES</th>
                    </tr>
                </thead>
                <tbody id="body_sleeper">
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted small" id="sleeperPageInfo"></div>
            <div id="sleeperPaginationControls"></div>
        </div>
    </div>
</div>
<?php
include "modal_mr.php";

?>

<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- overlayScrollbars -->
<script src="plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.js"></script>

<!-- PAGE PLUGINS -->
<!-- jQuery Mapael -->
<script src="plugins/jquery-mousewheel/jquery.mousewheel.js"></script>
<script src="plugins/raphael/raphael.min.js"></script>
<script src="plugins/jquery-mapael/jquery.mapael.min.js"></script>
<script src="plugins/jquery-mapael/maps/usa_states.min.js"></script>
<!-- ChartJS -->
<script src="plugins/chart.js/Chart.min.js"></script>

<script src="dist/js/pages/dashboard2.js"></script>
<script src="simul/scriptmr.js"></script>
