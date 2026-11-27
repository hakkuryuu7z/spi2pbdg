<!-- KPI Summary Cards untuk Hasil Simulasi -->
<div class="row mb-3">
    <div class="col-lg col-6">
        <div class="info-box bg-dark border border-secondary">
            <span class="info-box-icon bg-info elevation-1"><i class="fas fa-boxes"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Item Disimulasikan</span>
                <span class="info-box-number" id="kpiTotalItem">0</span>
                <small class="text-muted" id="kpiTotalQty">0 Unit/Ctn</small>
            </div>
        </div>
    </div>
    <div class="col-lg col-6">
        <div class="info-box bg-dark border border-secondary">
            <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-cash-register"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Estimasi Sales</span>
                <span class="info-box-number text-primary" id="kpiTotalSales">Rp 0</span>
                <small class="text-muted" id="kpiBasisHargaLabel">Basis: Harga Net MM</small>
            </div>
        </div>
    </div>
    <div class="col-lg col-6">
        <div class="info-box bg-dark border border-secondary">
            <span class="info-box-icon bg-success elevation-1"><i class="fas fa-chart-line"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Est. Margin (ACost)</span>
                <span class="info-box-number text-success" id="kpiTotalMarginAcost">Rp 0</span>
                <small class="text-muted" id="kpiPctMarginAcost">0.00%</small>
            </div>
        </div>
    </div>
    <div class="col-lg col-6">
        <div class="info-box bg-dark border border-secondary">
            <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-coins text-dark"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Est. Margin (LCost)</span>
                <span class="info-box-number text-warning" id="kpiTotalMarginLcost">Rp 0</span>
                <small class="text-muted" id="kpiPctMarginLcost">0.00%</small>
            </div>
        </div>
    </div>
</div>

<!-- Main Card -->
<div class="row">
    <div class="col-12">
        <div class="card card-outline card-primary bg-dark">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-calculator mr-2 text-warning"></i> Monitoring &amp; Simulasi Estimasi Penjualan Produk
                </h3>
                <div class="card-tools">
                    <button id="btnExportExcel" class="btn btn-success btn-sm">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <!-- Filter & Kontrol Simulasi -->
                <div class="row mb-3 p-3 rounded filter-panel">
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="small text-muted mb-1">Akhiran PLU</label>
                        <select id="filterPLU" class="form-control form-control-sm bg-dark text-white border-secondary">
                            <option value="0" selected>Ujung 0 (Default)</option>
                            <option value="all">Semua PLU</option>
                            <option value="1">Ujung 1</option>
                            <option value="2">Ujung 2</option>
                            <option value="3">Ujung 3</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="small text-muted mb-1">Unit</label>
                        <select id="filterUnit" class="form-control form-control-sm bg-dark text-white border-secondary">
                            <option value="">Semua Unit</option>
                            <option value="CTN" selected>CTN</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="small text-muted mb-1">Divisi</label>
                        <select id="filterDiv" class="form-control form-control-sm bg-dark text-white border-secondary">
                            <option value="">Semua Divisi</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="small text-muted mb-1">Departemen</label>
                        <select id="filterDept" class="form-control form-control-sm bg-dark text-white border-secondary">
                            <option value="">Semua Dept</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="small text-muted mb-1">Status Tag</label>
                        <select id="filterTag" class="form-control form-control-sm bg-dark text-white border-secondary">
                            <option value="">Semua Status</option>
                            <option value="Active">Active</option>
                            <option value="Discontinue">Discontinue</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="small text-warning mb-1 font-weight-bold">Basis Est. Sales</label>
                        <select id="simBasisHarga" class="form-control form-control-sm bg-dark text-warning border-warning">
                            <option value="net_mm" selected>Harga Net MM</option>
                            <option value="mm">Hrg Normal / Promo MD</option>
                            <option value="normal">Hrg Normal (Non-Promo)</option>
                        </select>
                    </div>
                </div>

                <!-- Baris Aksi Cepat Simulasi -->
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                    <div class="d-flex flex-wrap align-items-center">
                        <button id="btnAutoFillTop" class="btn btn-outline-info btn-sm mr-2 mb-1" title="Isi qty simulasi otomatis berdasarkan Avg Qty/Bln untuk 20 produk teratas yang terfilter">
                            <i class="fas fa-magic mr-1"></i> Auto-Isi Top 20 (Avg Qty)
                        </button>
                        <button id="btnResetSimulasi" class="btn btn-outline-danger btn-sm mr-2 mb-1">
                            <i class="fas fa-undo mr-1"></i> Reset Simulasi
                        </button>
                        <div class="custom-control custom-checkbox ml-2 mb-1">
                            <input type="checkbox" class="custom-control-input" id="filterOnlySimulasi">
                            <label class="custom-control-label small text-info" for="filterOnlySimulasi">Hanya tampilkan item yang disimulasikan</label>
                        </div>
                    </div>
                    <div class="small text-muted mb-1">
                        <i class="fas fa-info-circle mr-1"></i> Urut default dari <b>Avg Sales (Rp)</b> terbanyak. <b>Margin ACost/LCost</b> dihitung dari <b>Hrg Normal / Promo MD</b> (sesuai IAS).
                    </div>
                </div>

                <!-- DataTable -->
                <div class="table-responsive">
                    <table id="tabelEstimasiPenjualan" class="table table-dark table-bordered table-striped table-hover w-100 text-sm">
                        <thead>
                            <tr>
                                <th class="text-center align-middle">No</th>
                                <th class="align-middle">PLU IGR</th>
                                <th class="align-middle">Nama Produk</th>
                                <th class="text-center align-middle">Unit</th>
                                <th class="text-right align-middle">Avg Sales/Bln</th>
                                <th class="text-right align-middle">Hrg Normal / MD</th>
                                <th class="text-right align-middle">Hrg Net MM</th>
                                <th class="text-right align-middle">DPP</th>
                                <th class="text-right align-middle">ACost</th>
                                <th class="text-right align-middle">LCost</th>
                                <th class="text-right align-middle">Margin ACost</th>
                                <th class="text-right align-middle">Margin LCost</th>
                                <th class="text-right align-middle">LPP (Pcs)</th>
                                <th class="text-right align-middle col-stock-ctn-head">Stock (Ctn)</th>
                                <th class="text-right align-middle">Rp Stock</th>
                                <th class="text-center align-middle col-sim-head">Simulasi (Ctn)</th>
                                <th class="text-right align-middle">Est. Margin ACost</th>
                                <th class="text-right align-middle">Est. Margin LCost</th>
                                <th class="text-right align-middle">Est. Sales (Rp)</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
