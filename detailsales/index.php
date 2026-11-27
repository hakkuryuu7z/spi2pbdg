<div class="row">
    <!-- ROW 1: Sales Kasir & 3 Tipe PB Fulfillment -->
    <div class="col-6 col-md-3 mb-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-info mr-3">
                    <i class="fas fa-wallet fa-lg"></i>
                </div>
                <div>
                    <div class="text-muted">Sales kasir</div>
                    <div class="h4 font-weight-bold" id="sales">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Card PB ADT -->
    <div class="col-6 col-md-3 mb-3">
        <div class="card stat-card h-100" style="cursor: pointer; transition: transform 0.2s;" onclick="bukaModalPbAdt()" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle mr-3 text-white" style="background-color: #20c997; box-shadow: 0 0 20px 2px rgba(32, 201, 151, 0.5);">
                    <i class="fas fa-store fa-lg"></i>
                </div>
                <div>
                    <div class="text-muted">PB ADT</div>
                    <div class="h4 font-weight-bold" id="total_pb_adt_card">Memuat...</div>
                    <small class="text-info"><i class="fas fa-hand-pointer"></i> Klik Rincian</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Card PB Kirim (Non-ADT) -->
    <div class="col-6 col-md-3 mb-3">
        <div class="card stat-card h-100" style="cursor: pointer; transition: transform 0.2s;" onclick="bukaModalPbKirim()" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-primary mr-3 text-white" style="box-shadow: 0 0 20px 2px rgba(0, 123, 255, 0.5);">
                    <i class="fas fa-truck fa-lg"></i>
                </div>
                <div>
                    <div class="text-muted">PB Kirim</div>
                    <div class="h4 font-weight-bold" id="total_pb_kirim_card">Memuat...</div>
                    <small class="text-primary"><i class="fas fa-hand-pointer"></i> Klik Rincian</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Card PB Ongkir > 0 -->
    <div class="col-6 col-md-3 mb-3">
        <div class="card stat-card h-100" style="cursor: pointer; transition: transform 0.2s;" onclick="bukaModalPbOngkir()" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-warning mr-3 text-white" style="box-shadow: 0 0 20px 2px rgba(255, 193, 7, 0.5);">
                    <i class="fas fa-shipping-fast fa-lg"></i>
                </div>
                <div>
                    <div class="text-muted">PB Ongkir > 0</div>
                    <div class="h4 font-weight-bold" id="total_pb_ongkir_card">Memuat...</div>
                    <small class="text-warning"><i class="fas fa-hand-pointer"></i> Klik Rincian</small>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 2: Statistik PO & Member, Sales per PB & Pot. Ongkir PB -->
    <div id="reset-filter-card" class="col-6 col-md-2 mb-3 status-filter-card">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-success mr-3">
                    <i class="fas fa-file-invoice fa-lg"></i>
                </div>
                <div>
                    <div class="text-muted" id="po-card-title">PO Hari ini</div>
                    <div class="h4 font-weight-bold" id="countpo">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-2 mb-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-danger mr-3">
                    <i class="fas fa-users fa-lg"></i>
                </div>
                <div>
                    <div class="text-muted">Member Belanja</div>
                    <div class="h4 font-weight-bold" id="totalmember">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-2 mb-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-warning mr-3">
                    <i class="fas fa-redo-alt fa-lg"></i>
                </div>
                <div>
                    <div class="text-muted">>1x Transaksi</div>
                    <div class="h4 font-weight-bold" id="totalmemberdouble">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-2 mb-3 status-filter-card">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-info mr-3">
                    <i class="fas fa-paper-plane"></i>
                </div>
                <div>
                    <div class="text-muted">Siap Send HH</div>
                    <div class="h4 font-weight-bold" id="totalsendhh">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sales per PB -->
    <div class="col-6 col-md-2 mb-3">
        <div class="card stat-card h-100" style="cursor: pointer; transition: transform 0.2s;" onclick="lihatSalesPerPb()" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
            <div class="card-body d-flex align-items-center p-2 p-md-3">
                <div class="icon-circle bg-primary mr-2 flex-shrink-0">
                    <i class="fas fa-chart-line fa-lg"></i>
                </div>
                <div style="min-width: 0; overflow: hidden;">
                    <div class="text-muted text-truncate" style="font-size: 0.82rem;">Sales per PB</div>
                    <div class="font-weight-bold text-truncate" id="sales_perpb" style="font-size: 1.15rem; color: var(--text-primary-color);">Memuat...</div>
                    <small class="text-info text-truncate d-block"><i class="fas fa-hand-pointer"></i> Detail MR</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Pot. Ongkir PB (di samping Sales per PB) -->
    <div class="col-6 col-md-2 mb-3">
        <div class="card stat-card h-100" style="cursor: pointer; transition: transform 0.2s;" onclick="bukaModalPbPotOngkir()" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
            <div class="card-body d-flex align-items-center p-2 p-md-3">
                <div class="icon-circle bg-success mr-2 text-white flex-shrink-0" style="box-shadow: 0 0 20px 2px rgba(40, 167, 69, 0.5);">
                    <i class="fas fa-tags fa-lg"></i>
                </div>
                <div style="min-width: 0; overflow: hidden;">
                    <div class="text-muted text-truncate" style="font-size: 0.82rem;">Pot. Ongkir PB</div>
                    <div class="font-weight-bold text-truncate" id="total_nominal_pot_ongkir_card" style="font-size: 1.15rem; color: var(--text-primary-color);">Memuat...</div>
                    <small class="text-success text-truncate d-block"><i class="fas fa-hand-pointer"></i> <span id="total_pb_pot_ongkir_card">0</span> PB (Rincian)</small>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 3: Pipeline Status Operasional -->
    <div class="col-6 col-md-2 mb-3 status-filter-card">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-success mr-3">
                    <i class="fas fa-hands"></i>
                </div>
                <div>
                    <div class="text-muted">Siap Picking</div>
                    <div class="h4 font-weight-bold" id="totalpicking">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-2 mb-3 status-filter-card">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-warning mr-3">
                    <i class="fas fa-dice-d6"></i>
                </div>
                <div>
                    <div class="text-muted">Siap Packing</div>
                    <div class="h4 font-weight-bold" id="totalpacking">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-2 mb-3 status-filter-card">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-info mr-3">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <div>
                    <div class="text-muted">Siap Draft Struk</div>
                    <div class="h4 font-weight-bold" id="totaldsp">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-2 mb-3 status-filter-card">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-danger mr-3">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div>
                    <div class="text-muted">Konfirmasi Bayar</div>
                    <div class="h4 font-weight-bold" id="totalkonfirmasipembayaran">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-2 mb-3 status-filter-card">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-success mr-3">
                    <i class="fas fa-print"></i>
                </div>
                <div>
                    <div class="text-muted">Siap Struk</div>
                    <div class="h4 font-weight-bold" id="totalstruk">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-2 mb-3 status-filter-card">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-primary mr-3">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <div>
                    <div class="text-muted">Selesai</div>
                    <div class="h4 font-weight-bold" id="totalselesai">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 4: Batal & Alert Pending Cards -->
    <div class="col-12 col-md-2 mb-3 status-filter-card">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-secondary mr-3">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div>
                    <div class="text-muted">Transaksi Batal</div>
                    <div class="h4 font-weight-bold" id="totalbatal">Memuat...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Card PB ADT Pending -->
    <div class="col-6 col-md-5 mb-3">
        <div class="card stat-card h-100 bg-orange text-white" style="cursor: pointer; transition: transform 0.2s;" onclick="bukaModalPbPending()" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-danger mr-3 text-white">
                    <i class="fas fa-exclamation-triangle fa-lg"></i>
                </div>
                <div>
                    <div class="text-white-50">PB ADT Pending</div>
                    <div class="h4 font-weight-bold mb-0" id="total_pb_pending_card">0</div>
                    <small class="text-warning"><i class="fas fa-hand-pointer"></i> Klik Rincian Per Bulan</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Card PB Dikirim Pending -->
    <div class="col-6 col-md-5 mb-3">
        <div class="card stat-card h-100 bg-purple text-white" style="cursor: pointer; transition: transform 0.2s;" onclick="bukaModalPbPendingDikirim()" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
            <div class="card-body d-flex align-items-center">
                <div class="icon-circle bg-primary mr-3 text-white">
                    <i class="fas fa-truck fa-lg"></i>
                </div>
                <div>
                    <div class="text-white-50">PB Dikirim Pending</div>
                    <div class="h4 font-weight-bold mb-0" id="total_pb_pending_dikirim_card">0</div>
                    <small class="text-light"><i class="fas fa-hand-pointer"></i> Klik Rincian Per Bulan</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 mt-2">
        <div class="card" id="filterCard">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-filter mr-2"></i>Filter Data</h5>
            </div>
            <div class="card-body">
                <form id="filterForm">
                    <div class="row align-items-end">
                        <div class="col-md-3 col-lg-3 mb-2 mb-md-0">
                            <label for="filterTanggalMulai" class="form-label font-weight-bold">Tanggal Mulai</label>
                            <input type="date" id="filterTanggalMulai" class="form-control">
                        </div>
                        <div class="col-md-3 col-lg-3 mb-2 mb-md-0">
                            <label for="filterTanggalSelesai" class="form-label font-weight-bold">Tanggal Selesai</label>
                            <input type="date" id="filterTanggalSelesai" class="form-control">
                        </div>
                        <div class="col-md-3 col-lg-2 mb-2 mb-md-0">
                            <button type="button" id="applyFilterBtn" class="btn btn-primary btn-block">
                                <i class="fas fa-paper-plane mr-1"></i>
                                <span>Terapkan</span>
                            </button>
                        </div>
                        <div class="col-md-3 col-lg-2 mb-2 mb-md-0">
                            <button type="button" id="btnExportXlsx" class="btn btn-success btn-block shadow-sm">
                                <i class="fas fa-file-excel mr-1"></i>
                                <span>Export XLSX</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">


    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">PB List</h4>
                <button type="button" class="btn btn-success btn-sm btn-export-pb shadow-sm">
                    <i class="fas fa-file-excel mr-1"></i> Export to XLSX
                </button>
            </div>

            <div class="card-body">

                <div class="input-group mb-3">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-primary text-white">
                            <i class="fas fa-search"></i>
                        </span>
                    </div>
                    <input type="text" id="searchInputPb" class="form-control" placeholder="Ketik untuk mencari data...">
                </div>

                <div class="table-responsive">
                    <table id="tabel-pb" class="table table-striped table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th>No</th>
                                <th>Status</th>
                                <th>Kode Member</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Nama Member</th>
                                <th>Lihat detail</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <nav>
                    <ul class="pagination justify-content-center" id="paginationWrapperPb">
                    </ul>
                </nav>

            </div>
        </div>
    </div>

    <div class="col-12 mt-4">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <h4 class="card-title mb-0"><i class="fas fa-building mr-2"></i>PB LIST ADT (Ambil di Stock Point)</h4>
            </div>

            <div class="card-body">

                <div class="input-group mb-3">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-info text-white">
                            <i class="fas fa-search"></i>
                        </span>
                    </div>
                    <input type="text" id="searchInputPbAdt" class="form-control" placeholder="Cari data ADT...">
                </div>

                <div class="table-responsive">
                    <table id="tabel-pb-adt" class="table table-striped table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th>No</th>
                                <th>Status</th>
                                <th>Kode Member</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Nama Member</th>
                                <th>Lihat detail</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>

                <nav>
                    <ul class="pagination justify-content-center" id="paginationWrapperPbAdt">
                    </ul>
                </nav>

            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">PB List PLU</h4>
            </div>

            <div class="card-body">

                <div class="input-group mb-3">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-primary text-white">
                            <i class="fas fa-search"></i>
                        </span>
                    </div>
                    <input type="text" id="searchPluInput" class="form-control" placeholder="Ketik untuk mencari data...">
                </div>

                <div class="table-responsive">
                    <table id="tabel-pb_plu" class="table table-striped table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th>Nama_produk</th>
                                <th>PLU</th>
                                <th>Qty Real</th>
                                <th>Qty Order</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <nav>
                    <ul class="pagination justify-content-center" id="paginationPluWrapper">
                    </ul>
                </nav>

            </div>
        </div>
    </div>
    <!-- <div class="col-12 mt-4">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Member Belanja ADT (Ambil di Toko)</h4>
            </div>
            <div class="card-body">
                <div class="row">

                    <div class="col-md-5">
                        <div class="table-responsive">
                            <table id="tabel-adt" class="table table-striped table-hover">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Bulan Transaksi</th>
                                        <th class="text-right">Jumlah Member</th>
                                        <th class="text-right">STD</th>
                                        <th class="text-right">Total Sales</th>
                                        <th class="text-right">Total Margin</th>
                                        <th class="text-center">Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>


                    <div class="col-md-7">
                        <div id="adtChartContainer"></div>
                    </div>

                </div>
            </div>
        </div>
    </div> -->





    <div class="col-lg-6 col-12 mb-4">
        <div class="card shadow-sm bg-dark text-white h-100" style="border: 1px solid #444;">
            <div class="card-header bg-transparent border-bottom border-secondary pt-3 pl-3">
                <h5 class="card-title mb-0 text-white" style="font-size: 16px;">
                    <i class="fas fa-file-invoice mr-2 text-info"></i>Productivity: Transaction Count
                </h5>
                <p class="text-muted small mb-0">Jumlah nomor PB yang diselesaikan</p>
            </div>
            <div class="card-body" style="background-color: #2a2e35;">
                <div id="pickerChartContainer"></div>
            </div>
        </div>
    </div>

    <div class="col-lg-6 col-12 mb-4">
        <div class="card shadow-sm bg-dark text-white h-100" style="border: 1px solid #444;">
            <div class="card-header bg-transparent border-bottom border-secondary pt-3 pl-3">
                <h5 class="card-title mb-0 text-white" style="font-size: 16px;">
                    <i class="fas fa-cubes mr-2 text-warning"></i>Productivity: Total Lines
                </h5>
                <p class="text-muted small mb-0">Jumlah varian/baris produk yang diambil</p>
            </div>
            <div class="card-body" style="background-color: #2a2e35;">
                <div id="pickerItemChartContainer"></div>
            </div>
        </div>
    </div>



</div>

<div class="modal fade" id="pickerDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content modal-dark-premium">

            <div class="modal-header border-bottom border-secondary" style="background-color: #1b1b29;">
                <div class="d-flex align-items-center">
                    <div class="icon-shape bg-info text-white rounded-circle p-2 mr-3 shadow-sm">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-white font-weight-bold mb-0">Rincian Pekerjaan</h5>
                        <p class="mb-0 text-muted small">Picker: <span id="modalPickerName" class="text-info font-weight-bold">...</span></p>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" style="background-color: #1e1e2d;">

                <div id="loadingPickerDetail" class="text-center py-5" style="display:none;">
                    <div class="spinner-border text-info" role="status"></div>
                </div>

                <div id="listPickerContent" class="pb-2"></div>

            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailAdtModal" tabindex="-1" role="dialog" aria-labelledby="detailAdtModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailAdtModalLabel">Detail Transaksi ADT</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modalBodyContentAdt">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailPbModal" tabindex="-1" role="dialog" aria-labelledby="detailPbModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailPbModalLabel">Detail Pesanan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modalBodyContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailPluModal" tabindex="-1" role="dialog" aria-labelledby="detailPluModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailPluModalLabel">Detail Transaksi untuk PLU</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modalBodyContentPlu">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modalSalesPerPb" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content shadow-lg" style="background-color: #1e1e2d; color: #fff; border: 1px solid #444;">

            <div class="modal-header border-bottom border-secondary" style="background-color: #1b1b29;">
                <h5 class="modal-title font-weight-bold text-white"><i class="fas fa-chart-bar mr-2 text-info"></i>Rekap Sales per PB (Berdasarkan MR)</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" style="background-color: #1e1e2d;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 font-weight-bold text-light" id="periodeSalesPerPb">Periode: -</h6>
                    <button class="btn btn-success btn-sm shadow-sm" onclick="exportTableToExcel('tabelDetailSalesMR', 'Rekap_Sales_MR')">
                        <i class="fas fa-file-excel mr-1"></i> Export ke Excel
                    </button>
                </div>

                <div id="loadingSalesPerPb" class="text-center py-4" style="display:none;">
                    <div class="spinner-border text-info" role="status"></div>
                    <p class="mt-2 text-muted">Memuat data...</p>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-dark" id="tabelDetailSalesMR" style="background-color: #2a2e35;">
                        <thead class="text-center" style="background-color: #1b1b29;">
                            <tr>
                                <th rowspan="2" class="align-middle border-secondary">No. MR (Salesman)</th>
                                <th colspan="3" class="border-secondary">Jumlah PB</th>
                                <th colspan="3" class="border-secondary">Total Nominal (Rp)</th>
                            </tr>
                            <tr>
                                <th class="border-secondary">ADT</th>
                                <th class="border-secondary">COD</th>
                                <th class="border-secondary text-warning">TOTAL</th>
                                <th class="border-secondary">ADT</th>
                                <th class="border-secondary">COD</th>
                                <th class="border-secondary text-warning">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody id="bodySalesPerPb">
                        </tbody>
                        <tfoot class="font-weight-bold" id="footerSalesPerPb" style="background-color: #1b1b29;">
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="modal-footer border-top border-secondary">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Alert & Detail PB Pending ADT -->
<div class="modal fade" id="modalPbPendingAdt" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content shadow-lg" style="background-color: #1e1e2d; color: #fff; border: 1px solid #ff4757;">

            <div class="modal-header border-bottom border-secondary bg-danger">
                <h5 class="modal-title font-weight-bold text-white"><i class="fas fa-exclamation-circle mr-2"></i>Peringatan: Transaksi ADT Belum Selesai Struk</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" style="background-color: #1e1e2d;">
                <!-- Ringkasan Per Bulan -->
                <div class="alert alert-warning text-dark font-weight-bold">
                    <i class="fas fa-info-circle mr-1"></i> Ringkasan Total PB Pending Per Bulan:
                    <div id="ringkasanBulanWrapper" class="d-flex flex-wrap gap-2 mt-2"></div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 font-weight-bold text-light">Detail Transaksi ADT Pending</h6>
                    <button class="btn btn-success btn-sm shadow-sm" onclick="exportTableToExcel('tabelDetailPbPending', 'Detail_PB_ADT_Pending')">
                        <i class="fas fa-file-excel mr-1"></i> Export ke Excel
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-dark" id="tabelDetailPbPending" style="background-color: #2a2e35;">
                        <thead class="text-center" style="background-color: #1b1b29;">
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>Kode Member</th>
                                <th>Status</th>
                                <th>Ekspedisi</th>
                                <th>Total Bayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbPending">
                        </tbody>
                        <!-- <tfoot id="footerPbPending" class="font-weight-bold" style="background-color: #1b1b29;">
                        </tfoot> -->
                    </table>
                </div>
            </div>

            <div class="modal-footer border-top border-secondary align-items-center">
                <div class="mr-auto">
                    <h5 class="mb-0 text-white">Grand Total: <span id="grandTotalAdt" class="text-warning font-weight-bold">Rp 0</span></h5>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail PB Pending DIKIRIM -->
<div class="modal fade" id="modalPbPendingDikirim" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content shadow-lg" style="background-color: #1e1e2d; color: #fff; border: 1px solid #6f42c1;">

            <div class="modal-header border-bottom border-secondary" style="background-color: #6f42c1;">
                <h5 class="modal-title font-weight-bold text-white"><i class="fas fa-truck-loading mr-2"></i>Peringatan: Transaksi DIKIRIM Belum Selesai Struk</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" style="background-color: #1e1e2d;">
                <!-- Ringkasan Per Bulan -->
                <div class="alert alert-info text-dark font-weight-bold">
                    <i class="fas fa-info-circle mr-1"></i> Ringkasan Total PB Pending (Dikirim) Per Bulan:
                    <div id="ringkasanBulanDikirimWrapper" class="d-flex flex-wrap gap-2 mt-2"></div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 font-weight-bold text-light">Detail Transaksi Dikirim Pending</h6>
                    <button class="btn btn-success btn-sm shadow-sm" onclick="exportTableToExcel('tabelDetailPbPendingDikirim', 'Detail_PB_Dikirim_Pending')">
                        <i class="fas fa-file-excel mr-1"></i> Export ke Excel
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-dark" id="tabelDetailPbPendingDikirim" style="background-color: #2a2e35;">
                        <thead class="text-center" style="background-color: #1b1b29;">
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>Kode Member</th>
                                <th>RECID</th>
                                <th>Ekspedisi</th>
                                <th>Total Bayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbPendingDikirim">
                        </tbody>
                        <!-- <tfoot id="footerPbPendingDikirim" class="font-weight-bold" style="background-color: #1b1b29;">
                        </tfoot> -->
                    </table>
                </div>
            </div>

            <div class="modal-footer border-top border-secondary align-items-center">
                <div class="mr-auto">
                    <h5 class="mb-0 text-white">Grand Total: <span id="grandTotalDikirim" class="text-warning font-weight-bold">Rp 0</span></h5>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail PB ADT List -->
<div class="modal fade" id="modalPbAdtList" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content shadow-lg" style="background-color: #1e1e2d; color: #fff; border: 1px solid #20c997;">
            <div class="modal-header border-bottom border-secondary" style="background-color: #178a6a;">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="fas fa-store mr-2"></i>Daftar PB ADT (Ambil di Stock Point Indogrosir)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="background-color: #1e1e2d;">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <h6 class="mb-2 mb-md-0 font-weight-bold text-light" id="periodePbAdtModal">Periode: -</h6>
                    <div class="d-flex align-items-center">
                        <input type="text" id="searchPbAdtModal" class="form-control form-control-sm mr-2" placeholder="Cari PB / Member..." style="max-width: 220px; background-color: #2b3a50; color: #fff; border: 1px solid #475569;">
                        <button class="btn btn-success btn-sm shadow-sm text-nowrap" onclick="exportTableToExcel('tabelPbAdtModal', 'Detail_PB_ADT')">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </button>
                    </div>
                </div>

                <div id="loadingPbAdtModal" class="text-center py-4" style="display:none;">
                    <div class="spinner-border text-teal" style="color: #20c997;" role="status"></div>
                    <p class="mt-2 text-muted">Memuat data PB ADT...</p>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-dark mb-0" id="tabelPbAdtModal" style="background-color: #2a2e35;">
                        <thead class="text-center" style="background-color: #1b1b29;">
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Kode Member</th>
                                <th>Nama Member</th>
                                <th>Status</th>
                                <th>Total Bayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbAdtModal">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary align-items-center">
                <div class="mr-auto d-flex flex-wrap align-items-center">
                    <span class="mr-3 text-white">Total PB: <strong id="summaryCountPbAdt" class="text-info font-weight-bold">0 PB</strong></span>
                    <span class="text-white">Grand Total: <strong id="grandTotalPbAdt" class="text-warning font-weight-bold">Rp 0</strong></span>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail PB Ongkir > 0 List -->
<div class="modal fade" id="modalPbOngkirList" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content shadow-lg" style="background-color: #1e1e2d; color: #fff; border: 1px solid #ffc107;">
            <div class="modal-header border-bottom border-secondary" style="background-color: #856404;">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="fas fa-shipping-fast mr-2"></i>Daftar PB dengan Ongkir (Ongkir > 0)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="background-color: #1e1e2d;">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <h6 class="mb-2 mb-md-0 font-weight-bold text-light" id="periodePbOngkirModal">Periode: -</h6>
                    <div class="d-flex align-items-center">
                        <input type="text" id="searchPbOngkirModal" class="form-control form-control-sm mr-2" placeholder="Cari PB / Member..." style="max-width: 220px; background-color: #2b3a50; color: #fff; border: 1px solid #475569;">
                        <button class="btn btn-success btn-sm shadow-sm text-nowrap" onclick="exportTableToExcel('tabelPbOngkirModal', 'Detail_PB_Ongkir')">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </button>
                    </div>
                </div>

                <div id="loadingPbOngkirModal" class="text-center py-4" style="display:none;">
                    <div class="spinner-border text-warning" role="status"></div>
                    <p class="mt-2 text-muted">Memuat data PB Ongkir...</p>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-dark mb-0" id="tabelPbOngkirModal" style="background-color: #2a2e35;">
                        <thead class="text-center" style="background-color: #1b1b29;">
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Kode Member</th>
                                <th>Nama Member</th>
                                <th>Ekspedisi</th>
                                <th>Status</th>
                                <th>Biaya Ongkir</th>
                                <th>Total Bayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbOngkirModal">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary align-items-center">
                <div class="mr-auto d-flex flex-wrap align-items-center">
                    <span class="mr-3 text-white">Total PB: <strong id="summaryCountPbOngkir" class="text-info font-weight-bold">0 PB</strong></span>
                    <span class="mr-3 text-white">Total Ongkir: <strong id="summaryNominalOngkir" class="text-danger font-weight-bold">Rp 0</strong></span>
                    <span class="text-white">Grand Total: <strong id="grandTotalPbOngkir" class="text-warning font-weight-bold">Rp 0</strong></span>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail PB Kirim (Non-ADT) List -->
<div class="modal fade" id="modalPbKirimList" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content shadow-lg" style="background-color: #1e1e2d; color: #fff; border: 1px solid #007bff;">
            <div class="modal-header border-bottom border-secondary" style="background-color: #0056b3;">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="fas fa-truck mr-2"></i>Daftar PB Kirim (Pengiriman Non-ADT)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="background-color: #1e1e2d;">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <h6 class="mb-2 mb-md-0 font-weight-bold text-light" id="periodePbKirimModal">Periode: -</h6>
                    <div class="d-flex align-items-center">
                        <input type="text" id="searchPbKirimModal" class="form-control form-control-sm mr-2" placeholder="Cari PB / Member..." style="max-width: 220px; background-color: #2b3a50; color: #fff; border: 1px solid #475569;">
                        <button class="btn btn-success btn-sm shadow-sm text-nowrap" onclick="exportTableToExcel('tabelPbKirimModal', 'Detail_PB_Kirim')">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </button>
                    </div>
                </div>

                <div id="loadingPbKirimModal" class="text-center py-4" style="display:none;">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted">Memuat data PB Kirim...</p>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-dark mb-0" id="tabelPbKirimModal" style="background-color: #2a2e35;">
                        <thead class="text-center" style="background-color: #1b1b29;">
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Kode Member</th>
                                <th>Nama Member</th>
                                <th>Ekspedisi</th>
                                <th>Status</th>
                                <th>Ongkir</th>
                                <th>Total Bayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbKirimModal">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary align-items-center">
                <div class="mr-auto d-flex flex-wrap align-items-center">
                    <span class="mr-3 text-white">Total PB: <strong id="summaryCountPbKirim" class="text-info font-weight-bold">0 PB</strong></span>
                    <span class="text-white">Grand Total: <strong id="grandTotalPbKirim" class="text-warning font-weight-bold">Rp 0</strong></span>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail PB Potongan Ongkir List -->
<div class="modal fade" id="modalPbPotOngkirList" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content shadow-lg" style="background-color: #1e1e2d; color: #fff; border: 1px solid #28a745;">
            <div class="modal-header border-bottom border-secondary" style="background-color: #1e7e34;">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="fas fa-tags mr-2"></i>Daftar PB dengan Potongan Ongkir
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="background-color: #1e1e2d;">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <h6 class="mb-2 mb-md-0 font-weight-bold text-light" id="periodePbPotOngkirModal">Periode: -</h6>
                    <div class="d-flex align-items-center">
                        <input type="text" id="searchPbPotOngkirModal" class="form-control form-control-sm mr-2" placeholder="Cari PB / Member..." style="max-width: 220px; background-color: #2b3a50; color: #fff; border: 1px solid #475569;">
                        <button class="btn btn-success btn-sm shadow-sm text-nowrap" onclick="exportTableToExcel('tabelPbPotOngkirModal', 'Detail_PB_Potongan_Ongkir')">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </button>
                    </div>
                </div>

                <div id="loadingPbPotOngkirModal" class="text-center py-4" style="display:none;">
                    <div class="spinner-border text-success" role="status"></div>
                    <p class="mt-2 text-muted">Memuat data PB Potongan Ongkir...</p>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-dark mb-0" id="tabelPbPotOngkirModal" style="background-color: #2a2e35;">
                        <thead class="text-center" style="background-color: #1b1b29;">
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Kode Member</th>
                                <th>Nama Member</th>
                                <th>Ekspedisi</th>
                                <th>Status</th>
                                <th>Pot. Ongkir</th>
                                <th>Ongkir</th>
                                <th>Total Bayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbPotOngkirModal">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary align-items-center">
                <div class="mr-auto d-flex flex-wrap align-items-center">
                    <span class="mr-3 text-white">Total PB: <strong id="summaryCountPbPotOngkir" class="text-info font-weight-bold">0 PB</strong></span>
                    <span class="mr-3 text-white">Total Pot. Ongkir: <strong id="summaryNominalPotOngkir" class="text-success font-weight-bold">Rp 0</strong></span>
                    <span class="text-white">Grand Total: <strong id="grandTotalPbPotOngkir" class="text-warning font-weight-bold">Rp 0</strong></span>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="jquery/jquery-3.7.1.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>

<script src="dist/chart/apexcharts.js"></script>
<script src="dist/js/xlsx.full.min.js"></script>
<script src="detailsales/script.js?v=<?= time() ?>"></script>