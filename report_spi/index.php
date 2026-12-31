<!-- Tab Navigasi Utama -->
<div class="row mb-3">
    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
        <ul class="nav nav-pills" id="reportMainTabs" role="tablist" style="background: var(--orb-surface); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); padding: 5px; border-radius: 8px; border: 1px solid var(--orb-border);">
            <li class="nav-item">
                <a class="nav-link active font-weight-bold" id="tab-data-link" data-toggle="pill" href="#tab-data-laporan" role="tab" aria-controls="tab-data-laporan" aria-selected="true">
                    <i class="fas fa-chart-line mr-2"></i> Data &amp; Grafik Laporan
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold" id="tab-editor-link" data-toggle="pill" href="#tab-editor-slide" role="tab" aria-controls="tab-editor-slide" aria-selected="false">
                    <i class="fas fa-paint-brush mr-2"></i> Editor Desain Presentasi
                </a>
            </li>
        </ul>

        <div>
            <button type="button" onclick="bukaPresentasi()" class="btn btn-success font-weight-bold shadow-sm" style="box-shadow: 0 4px 10px rgba(40, 167, 69, 0.3);">
                <i class="fas fa-play mr-1"></i> Mulai Presentasi (PPT)
            </button>
        </div>
    </div>
</div>

<div class="tab-content" id="reportMainTabContent">
    <!-- TAB 1: DATA & GRAFIK LAPORAN -->
    <div class="tab-pane fade show active" id="tab-data-laporan" role="tabpanel" aria-labelledby="tab-data-link">
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter mr-2"></i> Filter Laporan</h3>
    </div>
    <div class="card-body">
        <form action="" method="GET" class="row align-items-end">
            <div class="col-md-3">
                <label>Dari Bulan:</label>
                <input type="month" name="bulan_mulai" class="form-control"
                    value="<?php echo isset($_GET['bulan_mulai']) ? htmlspecialchars($_GET['bulan_mulai']) : date('Y-m', strtotime('-1 month')); ?>"
                    required>
            </div>
            <div class="col-md-3">
                <label>Sampai Bulan:</label>
                <input type="month" name="bulan_selesai" class="form-control"
                    value="<?php echo isset($_GET['bulan_selesai']) ? htmlspecialchars($_GET['bulan_selesai']) : date('Y-m'); ?>"
                    required>
            </div>
            <div class="col-md-6">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search mr-1"></i> Tampilkan</button>

                <button type="button" onclick="bukaPresentasi()" class="btn btn-success">
                    <i class="fas fa-play"></i> Mulai Presentasi (PPT)
                </button>
            </div>
        </form>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12 mx-auto">
        <div class="card">
            <div class="card-body">
                <div id="pieChartMember"></div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary">
                <h3 class="card-title"><i class="fas fa-map-marked-alt mr-2"></i> Peta Penyebaran Member (Per Salesman)</h3>
            </div>
            <div class="card-body p-0">
                <div id="mapMember" style="height: 800px; width: 100%; border-radius: 0 0 5px 5px;"></div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-8 mb-3">
        <div class="card h-100">
            <div class="card-header bg-success">
                <h3 class="card-title"><i class="fas fa-table mr-2"></i> Sales Member Kecamatan (Komparasi)</h3>
            </div>
            <div class="card-body">
                <div>
                    <table id="tabelSalesKecamatan" class="table table-sm table-bordered table-striped table-hover text-sm" style="width: 100%;">
                        <thead>
                            <tr>
                                <th rowspan="2" class="text-center align-middle orb-th-neutral">KECAMATAN</th>
                                <th id="thBulanDari" colspan="2" class="text-center border-bottom-0 text-uppercase orb-th-info">BULAN DARI</th>
                                <th id="thBulanSampai" colspan="2" class="text-center border-bottom-0 text-uppercase orb-th-ok">BULAN SAMPAI</th>
                                <th rowspan="2" class="text-center align-middle orb-th-warn">GROWTH<br><small>(Sales)</small></th>
                                <th id="thKontribusi" rowspan="2" class="text-center align-middle orb-th-accent">KONTRIBUSI<br><small>(Bl. Sampai)</small></th>
                            </tr>
                            <tr>
                                <th class="text-center orb-th-info-sub">Sales</th>
                                <th class="text-center orb-th-info-sub">Margin</th>
                                <th class="text-center border-left orb-th-ok-sub">Sales</th>
                                <th class="text-center orb-th-ok-sub">Margin</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot class="orb-tfoot">
                            <tr>
                                <td class="text-right">GRAND TOTAL</td>
                                <td class="text-right"></td>
                                <td class="text-right"></td>
                                <td class="text-right"></td>
                                <td class="text-right"></td>
                                <td class="text-right"></td>
                                <td class="text-center">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-header bg-info">
                <h3 class="card-title"><i class="fas fa-users mr-2"></i> Member per Kecamatan</h3>
            </div>
            <div class="card-body">
                <div>
                    <table id="tabelMemberKecamatan" class="table table-sm table-bordered table-striped table-hover text-sm" style="width: 100%;">
                        <thead>
                            <tr>
                                <th class="text-center orb-th-info" style="width: 10%;">#</th>
                                <th class="text-center orb-th-info">KECAMATAN</th>
                                <th class="text-center orb-th-info">MEMBER</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot class="orb-tfoot">
                            <tr>
                                <td colspan="2" class="text-right">Grand Total</td>
                                <td class="text-center">0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary">
                <h3 class="card-title"><i class="fas fa-list-ol mr-2"></i> Komparasi Variabel Transaksi</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tabelVariabel" class="table table-bordered table-striped table-hover text-sm">
                        <thead>
                            <tr>
                                <th rowspan="2" class="text-center align-middle orb-th-neutral" style="width: 5%;">No.</th>
                                <th rowspan="2" class="text-center align-middle orb-th-neutral" style="width: 35%;">Variabel</th>
                                <th id="thVarP1" rowspan="2" class="text-center align-middle orb-th-info">BULAN DARI</th>
                                <th id="thVarP2" rowspan="2" class="text-center align-middle orb-th-ok">BULAN SAMPAI</th>
                                <th colspan="2" class="text-center border-bottom-0 orb-th-warn">Growth</th>
                            </tr>
                            <tr>
                                <th class="text-center orb-th-warn-sub">Qty/Rph</th>
                                <th class="text-center orb-th-warn-sub">%</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12 mx-auto">
        <div class="card">
            <div class="card-header bg-warning d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-chart-area mr-2"></i> Grafik Pertumbuhan Member Kumulatif</h3>

                <form id="formTarget" class="form-inline m-0">
                    <label class="mr-2 mb-0 font-weight-bold">Set Target:</label>
                    <input type="month" id="inputTargetBulan" class="form-control form-control-sm mr-2" required>
                    <input type="number" id="inputTargetValue" class="form-control form-control-sm mr-2" placeholder="Target Kumulatif" required>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Simpan Target</button>
                </form>
            </div>
            <div class="card-body">
                <div class="row align-items-start">
                    <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                            <table id="tableChartKumulatif" class="table table-sm table-bordered table-striped table-hover text-sm mb-0 chart-detail-table">
                                <thead class="thead-dark text-center" style="position: sticky; top: 0; z-index: 1;"></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-7 col-md-12">
                        <div id="chartKumulatif"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12 mx-auto">
        <div class="card">
            <div class="card-header bg-success d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-chart-bar mr-2"></i> Grafik Member Aktif vs Member Belanja</h3>
            </div>
            <div class="card-body">
                <div class="row align-items-start">
                    <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                            <table id="tableChartAktifBelanja" class="table table-sm table-bordered table-striped table-hover text-sm mb-0 chart-detail-table">
                                <thead class="thead-dark text-center" style="position: sticky; top: 0; z-index: 1;"></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-7 col-md-12">
                        <div id="chartAktifBelanja"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12 mx-auto">
        <div class="card">
            <div class="card-header bg-danger d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-chart-line mr-2"></i> Grafik Sales Netto & Growth (%)</h3>
            </div>
            <div class="card-body">
                <div class="row align-items-start">
                    <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                            <table id="tableChartSalesGrowth" class="table table-sm table-bordered table-striped table-hover text-sm mb-0 chart-detail-table">
                                <thead class="thead-dark text-center" style="position: sticky; top: 0; z-index: 1;"></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-7 col-md-12">
                        <div id="chartSalesGrowth"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12 mx-auto">
        <div class="card">
            <div class="card-header bg-warning d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-chart-line mr-2"></i> Grafik Margin & Growth (%)</h3>
            </div>
            <div class="card-body">
                <div class="row align-items-start">
                    <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                            <table id="tableChartMarginGrowth" class="table table-sm table-bordered table-striped table-hover text-sm mb-0 chart-detail-table">
                                <thead class="thead-dark text-center" style="position: sticky; top: 0; z-index: 1;"></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-7 col-md-12">
                        <div id="chartMarginGrowth"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12 mx-auto">
        <div class="card">
            <div class="card-header bg-info d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-shopping-cart mr-2"></i> Grafik APM & Growth (%)</h3>
            </div>
            <div class="card-body">
                <div class="row align-items-start">
                    <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                            <table id="tableChartApmGrowth" class="table table-sm table-bordered table-striped table-hover text-sm mb-0 chart-detail-table">
                                <thead class="thead-dark text-center" style="position: sticky; top: 0; z-index: 1;"></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-7 col-md-12">
                        <div id="chartApmGrowth"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12 mx-auto">
        <div class="card">
            <div class="card-header bg-secondary d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0 text-white"><i class="fas fa-calendar-day mr-2"></i> Grafik SPD (Sales Per Day) & Growth (%)</h3>
            </div>
            <div class="card-body">
                <div class="row align-items-start">
                    <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                            <table id="tableChartSpdGrowth" class="table table-sm table-bordered table-striped table-hover text-sm mb-0 chart-detail-table">
                                <thead class="thead-dark text-center" style="position: sticky; top: 0; z-index: 1;"></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-7 col-md-12">
                        <div id="chartSpdGrowth"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary">
                <h3 class="card-title"><i class="fas fa-truck mr-2"></i> Rekap PB Masuk</h3>
                <select id="limitDataPb" class="form-control form-control-sm w-auto font-weight-bold" onchange="renderTabelDanGrafikPb()">
                    <option value="all">Semua Data</option>
                    <option value="3">3 Bulan Terakhir</option>
                    <option value="5" selected>5 Bulan Terakhir</option>
                    <option value="12">12 Bulan Terakhir</option>
                </select>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tabelRekapPb" class="table table-bordered table-striped table-hover text-sm text-center">
                        <thead>
                            <tr>
                                <th class="align-middle orb-th-info">BULAN</th>
                                <th class="align-middle orb-th-info">PB MASUK</th>
                                <th class="align-middle orb-th-info">COD</th>
                                <th class="align-middle orb-th-info">ADT</th>
                                <th class="align-middle orb-th-info">RASIO COD (%)</th>
                                <th class="align-middle orb-th-info">RASIO ADT (%)</th>
                                <th class="align-middle orb-th-info">JML HARI</th>
                                <th class="align-middle orb-th-info">RATA-RATA<br>PB / HARI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data akan dimuat dari script.js -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12 mx-auto">
        <div class="card">
            <div class="card-header bg-info d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-chart-line mr-2"></i> Grafik Total PB Masuk</h3>
            </div>
            <div class="card-body">
                <!-- Div ini yang akan diisi grafik oleh ApexCharts -->
                <div id="chartTotalPb"></div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-secondary">
                <h3 class="card-title"><i class="fas fa-balance-scale mr-2"></i> Komparasi COD (Indopaket) vs ADT (Ambil di SPI)</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="tabelCodAdt" class="table table-bordered table-striped table-hover text-sm text-right m-0">
                        <thead>
                            <tr>
                                <th rowspan="2" class="align-middle text-center orb-th-neutral">BULAN</th>
                                <th rowspan="2" class="align-middle text-center orb-th-neutral">TOTAL MASUK PB</th>
                                <th colspan="5" class="text-center orb-th-info">INDOPAKET</th>
                                <th colspan="4" class="text-center orb-th-ok">AMBIL DI SPI</th>
                                <th rowspan="2" class="align-middle text-center orb-th-accent">TOTAL SALES</th>
                                <th rowspan="2" class="align-middle text-center orb-th-accent">TOTAL MARGIN</th>
                            </tr>
                            <tr>
                                <th class="text-center orb-th-info-sub">JML MM</th>
                                <th class="text-center orb-th-info-sub">JML TRX</th>
                                <th class="text-center orb-th-info-sub">SALES</th>
                                <th class="text-center orb-th-info-sub">MARGIN</th>
                                <th class="text-center orb-th-info-sub">BIAYA ONGKIR</th>
                                <th class="text-center orb-th-ok-sub">JML MM</th>
                                <th class="text-center orb-th-ok-sub">JML TRX</th>
                                <th class="text-center orb-th-ok-sub">SALES</th>
                                <th class="text-center orb-th-ok-sub">MARGIN</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-dark d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-building mr-2"></i> Komparasi Sales per Departemen</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="tabelSalesDept" class="table table-bordered table-striped table-hover text-sm m-0">
                        <thead class="text-center">
                            <tr>
                                <th rowspan="2" class="align-middle orb-th-neutral">NO</th>
                                <th rowspan="2" class="align-middle orb-th-neutral">DIV</th>
                                <th rowspan="2" class="align-middle orb-th-neutral">DEPARTEMEN</th>
                                <th colspan="3" id="thBulanP1" class="orb-th-info">BULAN 1</th>
                                <th colspan="3" id="thBulanP2" class="orb-th-ok">BULAN 2</th>
                                <th colspan="3" class="orb-th-warn">GROWTH</th>
                            </tr>
                            <tr>
                                <th class="orb-th-info-sub">MEMBER</th>
                                <th class="orb-th-info-sub">SALES</th>
                                <th class="orb-th-info-sub">MARGIN</th>
                                <th class="orb-th-ok-sub">MEMBER</th>
                                <th class="orb-th-ok-sub">SALES</th>
                                <th class="orb-th-ok-sub">MARGIN</th>
                                <th class="orb-th-warn-sub">MEMBER</th>
                                <th class="orb-th-warn-sub">SALES</th>
                                <th class="orb-th-warn-sub">MARGIN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data dimuat dari JS -->
                        </tbody>
                        <tfoot class="orb-tfoot">
                            <!-- Total Grand dimuat dari JS -->
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-dark d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0 text-white"><i class="fas fa-boxes mr-2"></i> Komparasi Item Turun & Naik Per Kategori</h3>

                <!-- 🔹 Cuma sisa Filter Limit Item -->
                <div class="form-inline">
                    <select id="filterLimitProduk" class="form-control form-control-sm font-weight-bold" onchange="renderTabelProduk()">
                        <option value="10">Top 10 Item</option>
                        <option value="25">Top 25 Item</option>
                        <option value="50">Top 50 Item</option>
                        <option value="100">Top 100 Item</option>
                        <option value="all">Tampilkan Semua</option>
                    </select>
                </div>
            </div>

            <!-- 🔹 Container Kosong, tabel akan di-generate oleh JS -->
            <div class="card-body p-3" id="containerProdukNaikTurun">
                <div class="text-center text-muted py-4">
                    <i class="fas fa-spinner fa-spin fa-2x"></i><br>Memuat Data Produk...
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-handshake mr-2"></i> Service Level (SL) Supplier</h3>
                <div class="form-inline">
                    <label class="mr-2 mb-0 font-weight-bold">Dari:</label>
                    <input type="month" id="sl_start_date" class="form-control form-control-sm mr-2" value="<?php echo date('Y-m', strtotime('-2 months')); ?>">
                    <label class="mr-2 mb-0 font-weight-bold">Sampai:</label>
                    <input type="month" id="sl_end_date" class="form-control form-control-sm mr-2" value="<?php echo date('Y-m'); ?>">
                    <button type="button" class="btn btn-warning btn-sm font-weight-bold" onclick="fetchServiceLevelSupplier()"><i class="fas fa-search"></i> Tampilkan</button>

                    <button type="button" class="btn btn-success btn-sm font-weight-bold ml-2" onclick="exportExcelSL()">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="tabelServiceLevel" class="table table-bordered table-striped table-hover text-sm m-0" style="width: 100%;">
                        <thead class="text-center" id="theadServiceLevel">
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
    </div>
    <!-- END TAB 1 -->

    <!-- TAB 2: EDITOR DESAIN SLIDE -->
    <div class="tab-pane fade" id="tab-editor-slide" role="tabpanel" aria-labelledby="tab-editor-link">
        <?php include "desain_report.php"; ?>
    </div>
    <!-- END TAB 2 -->
</div>

<script>
    // Tab event listener: trigger resize and invalidate Leaflet map size when switching back to Tab 1
    document.addEventListener("DOMContentLoaded", function() {
        if (window.jQuery) {
            $('a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
                if (e.target.id === 'tab-data-link') {
                    window.dispatchEvent(new Event('resize'));
                    if (typeof mapMember !== 'undefined' && mapMember) {
                        setTimeout(function() {
                            mapMember.invalidateSize();
                        }, 200);
                    }
                }
            });

            // Check if URL contains #editor or #tab-editor-slide
            if (window.location.hash === '#editor' || window.location.hash === '#tab-editor-slide') {
                $('#tab-editor-link').tab('show');
            }
        }
    });
</script>