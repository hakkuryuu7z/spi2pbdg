<!-- Performa Gudang Dashboard Template -->
<div class="warehouse-dashboard">

    <!-- PERINGATAN RESMI: MODE SIMULASI / PREVIEW -->
    <div class="alert alert-warning alert-dismissible fade show bg-dark border-warning text-warning shadow-sm mb-3" role="alert" style="border-left: 5px solid #ffc107 !important;">
        <div class="d-flex align-items-center">
            <div class="mr-3" style="font-size: 1.6rem;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
                <h6 class="font-weight-bold mb-1 text-warning">
                    <i class="fas fa-flask mr-1"></i> MODE SIMULASI / TAMPILAN PREVIEW (DUMMY DATA)
                </h6>
                <div class="small text-light" style="opacity: 0.92;">
                    <strong>Perhatian:</strong> Halaman ini saat ini <strong>hanya berupa rancangan antarmuka (frontend mockup)</strong> dengan data simulasi. Seluruh angka, grafik, dan tabel yang tampil <strong>belum mencerminkan data aktual operasional gudang / database PostgreSQL</strong>.
                </div>
            </div>
        </div>
        <button type="button" class="close text-warning" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>

    <!-- 1. FILTER & LIVE STATUS TOOLBAR -->
    <div class="warehouse-filter-bar d-flex flex-wrap justify-content-between align-items-center">
        <div class="d-flex align-items-center mb-2 mb-md-0">
            <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 mr-2" style="font-size: 0.8rem;">
                <i class="fas fa-vial mr-1"></i> DATA SIMULASI
            </span>
            <span class="live-badge mr-3">
                <span class="live-dot"></span>
                <strong>DEMO GUDANG</strong>
            </span>
            <div class="text-white small">
                <i class="far fa-calendar-alt text-info mr-1"></i> <span id="currentDateDisplay"><?= date('l, d F Y') ?></span>
                <span class="mx-2 text-muted">|</span>
                <i class="far fa-clock text-warning mr-1"></i> <span id="digitalClock" class="font-weight-bold">--:--:--</span> WIB
            </div>
        </div>

        <form id="formFilterGudang" class="form-inline d-flex flex-wrap align-items-center gap-2" onsubmit="return false;">
            <div class="input-group input-group-sm mr-2 mb-1 mb-sm-0">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-dark text-muted border-secondary"><i class="fas fa-calendar"></i></span>
                </div>
                <input type="date" id="filterTgl" class="form-control bg-dark text-white border-secondary" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="input-group input-group-sm mr-2 mb-1 mb-sm-0">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-dark text-muted border-secondary">Shift</span>
                </div>
                <select id="filterShift" class="form-control bg-dark text-white border-secondary">
                    <option value="ALL">Semua Shift</option>
                    <option value="1">Shift 1 (Pagi)</option>
                    <option value="2">Shift 2 (Siang)</option>
                    <option value="3">Shift 3 (Malam)</option>
                </select>
            </div>

            <button type="button" id="btnRefreshData" class="btn btn-sm btn-outline-info">
                <i class="fas fa-sync-alt mr-1" id="refreshIcon"></i> Refresh Data
            </button>
        </form>
    </div>

    <!-- 2. TOP METRIC CARDS (5 KPI UTAMA) -->
    <div class="row">
        <!-- 1. Penerimaan Barang -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="kpi-card cyan">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-title">Penerimaan Barang</div>
                        <div class="kpi-value" id="kpi-penerimaan-val">18 <small class="text-muted" style="font-size: 1rem;">PO</small></div>
                    </div>
                    <div class="kpi-icon-box cyan">
                        <i class="fas fa-truck-loading"></i>
                    </div>
                </div>
                <div class="kpi-subtitle">
                    <span><i class="fas fa-boxes text-info mr-1"></i> <strong id="kpi-penerimaan-qty">3,450</strong> Ctn</span>
                    <span class="badge badge-info" id="kpi-penerimaan-status">88% Selesai</span>
                </div>
                <div class="progress mt-2" style="height: 4px; background: #1a1e24;">
                    <div class="progress-bar bg-info" style="width: 88%"></div>
                </div>
            </div>
        </div>

        <!-- 2. Picking -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="kpi-card warning">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-title">Picking Order</div>
                        <div class="kpi-value" id="kpi-picking-val">4,820 <small class="text-muted" style="font-size: 1rem;">Pcs</small></div>
                    </div>
                    <div class="kpi-icon-box warning">
                        <i class="fas fa-dolly"></i>
                    </div>
                </div>
                <div class="kpi-subtitle">
                    <span><i class="fas fa-clipboard-list text-warning mr-1"></i> <strong id="kpi-picking-target">5,150</strong> Target</span>
                    <span class="badge badge-warning" id="kpi-picking-status">93.6% Picked</span>
                </div>
                <div class="progress mt-2" style="height: 4px; background: #1a1e24;">
                    <div class="progress-bar bg-warning" style="width: 93.6%"></div>
                </div>
            </div>
        </div>

        <!-- 3. Packing & Scanning -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="kpi-card primary">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-title">Packing / Scanning</div>
                        <div class="kpi-value" id="kpi-packing-val">1,260 <small class="text-muted" style="font-size: 1rem;">Koli</small></div>
                    </div>
                    <div class="kpi-icon-box primary">
                        <i class="fas fa-box-open"></i>
                    </div>
                </div>
                <div class="kpi-subtitle">
                    <span><i class="fas fa-barcode text-primary mr-1"></i> Akurasi <strong id="kpi-packing-accuracy">99.8%</strong></span>
                    <span class="badge badge-primary" id="kpi-packing-status">95% Packed</span>
                </div>
                <div class="progress mt-2" style="height: 4px; background: #1a1e24;">
                    <div class="progress-bar bg-primary" style="width: 95%"></div>
                </div>
            </div>
        </div>

        <!-- 4. Realisasi Barang -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="kpi-card success">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-title">Realisasi Barang</div>
                        <div class="kpi-value text-success" id="kpi-realisasi-val">96.4%</div>
                    </div>
                    <div class="kpi-icon-box success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="kpi-subtitle">
                    <span><i class="fas fa-clock text-success mr-1"></i> Pending: <strong id="kpi-realisasi-pending">12 SLP</strong></span>
                    <span class="badge badge-success" id="kpi-realisasi-status">OTIF Sangat Baik</span>
                </div>
                <div class="progress mt-2" style="height: 4px; background: #1a1e24;">
                    <div class="progress-bar bg-success" style="width: 96.4%"></div>
                </div>
            </div>
        </div>

        <!-- 5. LPP vs Plano -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="kpi-card indigo">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-title">Performa LPP vs Plano</div>
                        <div class="kpi-value text-white" id="kpi-plano-val">98.1%</div>
                    </div>
                    <div class="kpi-icon-box indigo">
                        <i class="fas fa-layer-group"></i>
                    </div>
                </div>
                <div class="kpi-subtitle">
                    <span><i class="fas fa-exclamation-triangle text-warning mr-1"></i> Selisih: <strong id="kpi-plano-selisih">-14 Pcs</strong></span>
                    <span class="badge badge-purple" style="background: #6610f2; color: #fff;">Sesuai Plano</span>
                </div>
                <div class="progress mt-2" style="height: 4px; background: #1a1e24;">
                    <div class="progress-bar" style="width: 98.1%; background-color: #6610f2;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. WAREHOUSE OPERATIONAL PIPELINE (ALUR BOTTLENECK TRACKER) -->
    <div class="pipeline-container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="font-weight-bold text-light mb-0">
                <i class="fas fa-stream text-info mr-2"></i> PIPELINE OPERASIONAL GUDANG (REAL-TIME BOTTLENECK TRACKER)
                <span class="badge badge-warning text-dark font-weight-bold ml-2" style="font-size: 0.75rem;">CONTOH SIMULASI</span>
            </h6>
            <span class="badge badge-dark border border-secondary text-warning"><i class="fas fa-flask mr-1"></i> Data Dummy</span>
        </div>
        <div class="pipeline-stepper">
            <!-- Step 1 -->
            <div class="pipeline-step">
                <div class="pipeline-step-header">
                    <span>1. INBOUND PO</span>
                    <span class="badge badge-info">16 / 18 PO</span>
                </div>
                <div class="pipeline-step-rate">88.8%</div>
                <div class="progress">
                    <div class="progress-bar bg-info" style="width: 88.8%"></div>
                </div>
                <small class="text-muted mt-1 d-block">2 PO proses bongkar</small>
            </div>

            <div class="pipeline-connector d-none d-md-flex"><i class="fas fa-angle-right"></i></div>

            <!-- Step 2 -->
            <div class="pipeline-step">
                <div class="pipeline-step-header">
                    <span>2. PUTAWAY & PLANO</span>
                    <span class="badge badge-secondary">98.1% Match</span>
                </div>
                <div class="pipeline-step-rate">98.1%</div>
                <div class="progress">
                    <div class="progress-bar" style="width: 98.1%; background-color: #6610f2;"></div>
                </div>
                <small class="text-muted mt-1 d-block">14 SKU deviasi lokasi</small>
            </div>

            <div class="pipeline-connector d-none d-md-flex"><i class="fas fa-angle-right"></i></div>

            <!-- Step 3 -->
            <div class="pipeline-step">
                <div class="pipeline-step-header">
                    <span>3. ORDER PICKING</span>
                    <span class="badge badge-warning">4,820 / 5,150</span>
                </div>
                <div class="pipeline-step-rate">93.6%</div>
                <div class="progress">
                    <div class="progress-bar bg-warning" style="width: 93.6%"></div>
                </div>
                <small class="text-muted mt-1 d-block">330 Item dalam antrean</small>
            </div>

            <div class="pipeline-connector d-none d-md-flex"><i class="fas fa-angle-right"></i></div>

            <!-- Step 4 -->
            <div class="pipeline-step">
                <div class="pipeline-step-header">
                    <span>4. PACKING & SCAN</span>
                    <span class="badge badge-primary">1,260 Koli</span>
                </div>
                <div class="pipeline-step-rate">95.0%</div>
                <div class="progress">
                    <div class="progress-bar bg-primary" style="width: 95.0%"></div>
                </div>
                <small class="text-muted mt-1 d-block">Akurasi scan 99.8%</small>
            </div>

            <div class="pipeline-connector d-none d-md-flex"><i class="fas fa-angle-right"></i></div>

            <!-- Step 5 -->
            <div class="pipeline-step">
                <div class="pipeline-step-header">
                    <span>5. REALISASI & DISPATCH</span>
                    <span class="badge badge-success">310 / 322 SLP</span>
                </div>
                <div class="pipeline-step-rate text-success">96.3%</div>
                <div class="progress">
                    <div class="progress-bar bg-success" style="width: 96.3%"></div>
                </div>
                <small class="text-muted mt-1 d-block">12 SLP siap serah terima</small>
            </div>
        </div>
    </div>

    <!-- 4. ANALYTICS & CHARTS SECTION (2 KOLOM) -->
    <div class="row">
        <!-- Chart 1: Tren Kecepatan Picking vs Packing -->
        <div class="col-lg-7 mb-4">
            <div class="card bg-dark border-secondary h-100">
                <div class="card-header border-secondary d-flex justify-content-between align-items-center">
                    <h6 class="card-title text-light font-weight-bold mb-0">
                        <i class="fas fa-chart-line text-warning mr-2"></i> PRODUKTIVITAS JAMAN: PICKING VS PACKING
                    </h6>
                    <span class="badge badge-warning text-dark font-weight-bold"><i class="fas fa-flask mr-1"></i> Grafik Simulasi</span>
                </div>
                <div class="card-body">
                    <div style="height: 280px; position: relative;">
                        <canvas id="chartProductivity"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart 2: Komparasi Realisasi & Kepatuhan Plano per Divisi -->
        <div class="col-lg-5 mb-4">
            <div class="card bg-dark border-secondary h-100">
                <div class="card-header border-secondary d-flex justify-content-between align-items-center">
                    <h6 class="card-title text-light font-weight-bold mb-0">
                        <i class="fas fa-chart-bar text-success mr-2"></i> REALISASI & PLANO PER DIVISI
                    </h6>
                    <span class="badge badge-warning text-dark font-weight-bold"><i class="fas fa-flask mr-1"></i> Grafik Simulasi</span>
                </div>
                <div class="card-body">
                    <div style="height: 280px; position: relative;">
                        <canvas id="chartDivision"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. OPERATIONAL DATA CENTER (SISTEM TAB INTERAKTIF) -->
    <div class="card bg-dark border-secondary mb-4">
        <div class="card-header p-0 border-secondary">
            <ul class="nav nav-tabs warehouse-tabs" id="warehouseTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="tab-penerimaan-link" data-toggle="tab" href="#tab-penerimaan" role="tab">
                        <i class="fas fa-truck-loading mr-1"></i> Penerimaan Barang
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="tab-picking-link" data-toggle="tab" href="#tab-picking" role="tab">
                        <i class="fas fa-dolly mr-1"></i> Picking & Packing
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="tab-realisasi-link" data-toggle="tab" href="#tab-realisasi" role="tab">
                        <i class="fas fa-check-circle mr-1"></i> Performa Realisasi SLP
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="tab-plano-link" data-toggle="tab" href="#tab-plano" role="tab">
                        <i class="fas fa-layer-group mr-1"></i> Performa LPP vs Plano
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body p-3">
            <div class="tab-content" id="warehouseTabsContent">

                <!-- TAB 1: PENERIMAAN BARANG -->
                <div class="tab-pane fade show active" id="tab-penerimaan" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-light mb-0 font-weight-bold">
                            <i class="fas fa-list text-info mr-2"></i> Log Monitoring Penerimaan Barang (PO Inbound)
                            <span class="badge badge-warning text-dark font-weight-bold ml-2">Simulasi</span>
                        </h6>
                        <span class="badge badge-info">18 Total PO (Dummy)</span>
                    </div>
                    <div class="table-responsive">
                        <table id="tablePenerimaan" class="table table-dark table-hover table-warehouse w-100">
                            <thead>
                                <tr>
                                    <th>No PO</th>
                                    <th>Nama Supplier / Vendor</th>
                                    <th>Waktu Tiba</th>
                                    <th class="text-center">SKU</th>
                                    <th class="text-right">Qty PO (Ctn)</th>
                                    <th class="text-right">Qty Terima</th>
                                    <th class="text-right">Selisih</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>PO-20261003-001</strong></td>
                                    <td>PT INDOFOOD CBP SUKSES MAKMUR</td>
                                    <td>07:30 WIB</td>
                                    <td class="text-center">45</td>
                                    <td class="text-right">500</td>
                                    <td class="text-right text-success font-weight-bold">500</td>
                                    <td class="text-right text-muted">0</td>
                                    <td class="text-center"><span class="badge badge-success">Selesai Bongkar</span></td>
                                    <td class="text-center"><button class="btn btn-xs btn-outline-info" onclick="viewDetail('PO-001')"><i class="fas fa-eye"></i></button></td>
                                </tr>
                                <tr>
                                    <td><strong>PO-20261003-002</strong></td>
                                    <td>PT WINGS SURYA</td>
                                    <td>08:15 WIB</td>
                                    <td class="text-center">60</td>
                                    <td class="text-right">750</td>
                                    <td class="text-right text-success font-weight-bold">750</td>
                                    <td class="text-right text-muted">0</td>
                                    <td class="text-center"><span class="badge badge-success">Selesai Bongkar</span></td>
                                    <td class="text-center"><button class="btn btn-xs btn-outline-info" onclick="viewDetail('PO-002')"><i class="fas fa-eye"></i></button></td>
                                </tr>
                                <tr>
                                    <td><strong>PO-20261003-003</strong></td>
                                    <td>PT MAYORA INDAH TBK</td>
                                    <td>09:00 WIB</td>
                                    <td class="text-center">32</td>
                                    <td class="text-right">400</td>
                                    <td class="text-right text-warning font-weight-bold">280</td>
                                    <td class="text-right text-warning font-weight-bold">-120</td>
                                    <td class="text-center"><span class="badge badge-warning">Sedang Bongkar</span></td>
                                    <td class="text-center"><button class="btn btn-xs btn-outline-info" onclick="viewDetail('PO-003')"><i class="fas fa-eye"></i></button></td>
                                </tr>
                                <tr>
                                    <td><strong>PO-20261003-004</strong></td>
                                    <td>PT UNILEVER INDONESIA TBK</td>
                                    <td>09:45 WIB</td>
                                    <td class="text-center">80</td>
                                    <td class="text-right">900</td>
                                    <td class="text-right text-danger font-weight-bold">0</td>
                                    <td class="text-right text-danger font-weight-bold">-900</td>
                                    <td class="text-center"><span class="badge badge-secondary">Menunggu Antrean</span></td>
                                    <td class="text-center"><button class="btn btn-xs btn-outline-info" onclick="viewDetail('PO-004')"><i class="fas fa-eye"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: PICKING & PACKING -->
                <div class="tab-pane fade" id="tab-picking" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-light mb-0 font-weight-bold">
                            <i class="fas fa-dolly text-warning mr-2"></i> Monitoring Order Picking & Scanning Packing
                            <span class="badge badge-warning text-dark font-weight-bold ml-2">Simulasi</span>
                        </h6>
                        <span class="badge badge-warning">Akurasi Barcode: 99.8% (Dummy)</span>
                    </div>
                    <div class="table-responsive">
                        <table id="tablePicking" class="table table-dark table-hover table-warehouse w-100">
                            <thead>
                                <tr>
                                    <th>No SLP</th>
                                    <th>Toko / Penerima</th>
                                    <th>Petugas Picker</th>
                                    <th>Petugas Packing</th>
                                    <th class="text-center">Total Item</th>
                                    <th class="text-center">Total Koli</th>
                                    <th class="text-center">Status Picking</th>
                                    <th class="text-center">Status Scan/Packing</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>SLP-BDG-08912</strong></td>
                                    <td>TOKO BERKAH JAYA</td>
                                    <td>Ahmad Fauzi</td>
                                    <td>Rian Hidayat</td>
                                    <td class="text-center">45 Pcs</td>
                                    <td class="text-center">4 Koli</td>
                                    <td class="text-center"><span class="badge badge-success"><i class="fas fa-check"></i> Selesai</span></td>
                                    <td class="text-center"><span class="badge badge-success"><i class="fas fa-check"></i> Terverifikasi</span></td>
                                    <td class="text-center"><button class="btn btn-xs btn-outline-warning" onclick="viewDetail('SLP-08912')"><i class="fas fa-eye"></i></button></td>
                                </tr>
                                <tr>
                                    <td><strong>SLP-BDG-08913</strong></td>
                                    <td>MINIMARKET MANDIRI</td>
                                    <td>Budi Santoso</td>
                                    <td>Doni Pratama</td>
                                    <td class="text-center">88 Pcs</td>
                                    <td class="text-center">8 Koli</td>
                                    <td class="text-center"><span class="badge badge-success"><i class="fas fa-check"></i> Selesai</span></td>
                                    <td class="text-center"><span class="badge badge-primary"><i class="fas fa-sync fa-spin"></i> Proses Scan</span></td>
                                    <td class="text-center"><button class="btn btn-xs btn-outline-warning" onclick="viewDetail('SLP-08913')"><i class="fas fa-eye"></i></button></td>
                                </tr>
                                <tr>
                                    <td><strong>SLP-BDG-08914</strong></td>
                                    <td>WARUNG MAKMUR 2</td>
                                    <td>Indra Kurnia</td>
                                    <td>-</td>
                                    <td class="text-center">60 Pcs</td>
                                    <td class="text-center">-</td>
                                    <td class="text-center"><span class="badge badge-warning"><i class="fas fa-spinner fa-spin"></i> On Picking</span></td>
                                    <td class="text-center"><span class="badge badge-secondary">Menunggu</span></td>
                                    <td class="text-center"><button class="btn btn-xs btn-outline-warning" onclick="viewDetail('SLP-08914')"><i class="fas fa-eye"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 3: REALISASI BARANG -->
                <div class="tab-pane fade" id="tab-realisasi" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-light mb-0 font-weight-bold">
                            <i class="fas fa-check-circle text-success mr-2"></i> Performa Pemenuhan Realisasi Barang vs Order SLP
                            <span class="badge badge-warning text-dark font-weight-bold ml-2">Simulasi</span>
                        </h6>
                        <span class="badge badge-success">OTIF Rate: 96.4% (Dummy)</span>
                    </div>
                    <div class="table-responsive">
                        <table id="tableRealisasi" class="table table-dark table-hover table-warehouse w-100">
                            <thead>
                                <tr>
                                    <th>No SLP</th>
                                    <th>PLU</th>
                                    <th>Deskripsi Barang</th>
                                    <th class="text-right">Qty Order</th>
                                    <th class="text-right">Qty Realisasi</th>
                                    <th class="text-right">Selisih</th>
                                    <th>Expired Date (ED)</th>
                                    <th class="text-center">Status Pemenuhan</th>
                                    <th class="text-center">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>SLP-BDG-08905</strong></td>
                                    <td>2004512</td>
                                    <td>INDOMIE GORENG SPESIAL 85G</td>
                                    <td class="text-right">120</td>
                                    <td class="text-right text-success font-weight-bold">120</td>
                                    <td class="text-right text-muted">0</td>
                                    <td>2027-04-15</td>
                                    <td class="text-center"><span class="badge badge-success">Terealisasi Penuh</span></td>
                                    <td class="text-muted">Lengkap</td>
                                </tr>
                                <tr>
                                    <td><strong>SLP-BDG-08906</strong></td>
                                    <td>1009841</td>
                                    <td>MINYAK GORENG TROPICAL PCH 2L</td>
                                    <td class="text-right">60</td>
                                    <td class="text-right text-warning font-weight-bold">48</td>
                                    <td class="text-right text-danger font-weight-bold">-12</td>
                                    <td>2027-02-10</td>
                                    <td class="text-center"><span class="badge badge-warning">Parsial</span></td>
                                    <td class="text-danger font-weight-bold">Stok Rak Kurang</td>
                                </tr>
                                <tr>
                                    <td><strong>SLP-BDG-08907</strong></td>
                                    <td>3008123</td>
                                    <td>SUSU ULTRA MILK COKLAT 1000ML</td>
                                    <td class="text-right">50</td>
                                    <td class="text-right text-success font-weight-bold">50</td>
                                    <td class="text-right text-muted">0</td>
                                    <td>2026-11-20</td>
                                    <td class="text-center"><span class="badge badge-success">Terealisasi Penuh</span></td>
                                    <td class="text-muted">Lengkap</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 4: LPP VS PLANO -->
                <div class="tab-pane fade" id="tab-plano" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-light mb-0 font-weight-bold">
                            <i class="fas fa-layer-group text-purple mr-2" style="color: #a270ff;"></i> Rekapitulasi Performa LPP vs Planogram
                            <span class="badge badge-warning text-dark font-weight-bold ml-2">Simulasi</span>
                        </h6>
                        <span class="badge badge-purple" style="background: #6610f2; color: #fff;">Akurasi: 98.1% (Dummy)</span>
                    </div>
                    <div class="table-responsive">
                        <table id="tablePlano" class="table table-dark table-hover table-warehouse w-100">
                            <thead>
                                <tr>
                                    <th>Divisi</th>
                                    <th>Nama Divisi</th>
                                    <th class="text-center">Jml Item</th>
                                    <th class="text-right">Qty LPP</th>
                                    <th class="text-right">Qty Plano</th>
                                    <th class="text-right">Minus</th>
                                    <th class="text-right">Plus</th>
                                    <th class="text-right">Selisih Qty</th>
                                    <th class="text-right">Selisih Nilai (Rp)</th>
                                    <th class="text-center">Kepatuhan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>DIV-01</strong></td>
                                    <td>FOOD & BEVERAGES</td>
                                    <td class="text-center">450</td>
                                    <td class="text-right">12,400</td>
                                    <td class="text-right">12,410</td>
                                    <td class="text-right text-danger">0</td>
                                    <td class="text-right text-warning">+10</td>
                                    <td class="text-right text-warning">+10</td>
                                    <td class="text-right text-warning">+Rp 150.000</td>
                                    <td class="text-center"><span class="badge badge-success">99.2% Kepatuhan</span></td>
                                </tr>
                                <tr>
                                    <td><strong>DIV-02</strong></td>
                                    <td>NON FOOD & HOUSEHOLD</td>
                                    <td class="text-center">310</td>
                                    <td class="text-right">8,150</td>
                                    <td class="text-right">8,126</td>
                                    <td class="text-right text-danger">-24</td>
                                    <td class="text-right text-warning">0</td>
                                    <td class="text-right text-danger">-24</td>
                                    <td class="text-right text-danger">-Rp 600.000</td>
                                    <td class="text-center"><span class="badge badge-warning">97.1% Kepatuhan</span></td>
                                </tr>
                                <tr>
                                    <td><strong>DIV-03</strong></td>
                                    <td>PERSONAL CARE</td>
                                    <td class="text-center">220</td>
                                    <td class="text-right">5,200</td>
                                    <td class="text-right">5,200</td>
                                    <td class="text-right text-muted">0</td>
                                    <td class="text-right text-muted">0</td>
                                    <td class="text-right text-muted">0</td>
                                    <td class="text-right text-muted">Rp 0</td>
                                    <td class="text-center"><span class="badge badge-success">100% Perfect</span></td>
                                </tr>
                            </tbody>
                            <tfoot class="font-weight-bold bg-secondary text-light">
                                <tr>
                                    <td colspan="2" class="text-center">TOTAL KESELURUHAN</td>
                                    <td class="text-center">980</td>
                                    <td class="text-right">25,750</td>
                                    <td class="text-right">25,736</td>
                                    <td class="text-right text-danger">-24</td>
                                    <td class="text-right text-warning">+10</td>
                                    <td class="text-right text-danger">-14</td>
                                    <td class="text-right text-danger">-Rp 450.000</td>
                                    <td class="text-center text-success">98.1% Rata-rata</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>

<!-- MODAL QUICK DETAIL VIEW -->
<div class="modal fade" id="modalQuickDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title font-weight-bold" id="modalQuickDetailTitle">
                    <i class="fas fa-info-circle text-info mr-2"></i> Rincian Informasi Dokumen
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modalQuickDetailBody">
                <p class="text-muted">Memuat rincian...</p>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
