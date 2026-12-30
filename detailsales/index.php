<div class="ds-app" id="detailsalesApp">

    <!-- 1. FILTER TANGGAL -->
    <div class="ds-toolbar mb-3" id="filterCard">
        <form id="filterForm" class="ds-filter-form">
            <div class="ds-date-group">
                <label for="filterTanggalMulai" class="ds-field-label mb-0">Tanggal</label>
                <input type="date" id="filterTanggalMulai" class="ds-input-date">
                <span class="ds-date-sep">s/d</span>
                <input type="date" id="filterTanggalSelesai" class="ds-input-date">
            </div>
            <button type="button" id="applyFilterBtn" class="ds-btn ds-btn-primary">Tampilkan</button>
            <button type="button" id="btnExportXlsx" class="ds-btn ds-btn-secondary">
                <i class="fas fa-download mr-1"></i> Unduh XLSX
            </button>
        </form>
    </div>

    <!-- 2. RINGKASAN SALES & PENGIRIMAN -->
    <div class="ds-ledger ds-ledger-6 mb-3">
        <div class="ds-ledger-cell">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-blue"><i class="fas fa-wallet"></i></span>
                <div class="ds-ledger-label mb-0">Sales Kasir</div>
            </div>
            <div class="ds-ledger-val" id="sales">-</div>
        </div>

        <div class="ds-ledger-cell ds-clickable" onclick="bukaModalPbAdt()" title="Lihat daftar PB ADT">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-teal"><i class="fas fa-store"></i></span>
                <div class="ds-ledger-label mb-0">PB ADT</div>
            </div>
            <div class="ds-ledger-val" id="total_pb_adt_card">-</div>
            <div class="ds-ledger-sub">Lihat daftar</div>
        </div>

        <div class="ds-ledger-cell ds-clickable" onclick="bukaModalPbKirim()" title="Lihat daftar PB Kirim">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-blue"><i class="fas fa-truck"></i></span>
                <div class="ds-ledger-label mb-0">PB Kirim</div>
            </div>
            <div class="ds-ledger-val" id="total_pb_kirim_card">-</div>
            <div class="ds-ledger-sub">Lihat daftar</div>
        </div>

        <div class="ds-ledger-cell ds-clickable" onclick="bukaModalPbOngkir()" title="Lihat daftar PB dengan ongkir > 0">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-amber"><i class="fas fa-shipping-fast"></i></span>
                <div class="ds-ledger-label mb-0">PB Ongkir &gt; 0</div>
            </div>
            <div class="ds-ledger-val" id="total_pb_ongkir_card">-</div>
            <div class="ds-ledger-sub">Lihat daftar</div>
        </div>

        <div class="ds-ledger-cell ds-clickable" onclick="lihatSalesPerPb()" title="Lihat rekap sales per PB berdasarkan MR">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-blue"><i class="fas fa-chart-line"></i></span>
                <div class="ds-ledger-label mb-0">Sales per PB</div>
            </div>
            <div class="ds-ledger-val" id="sales_perpb">-</div>
            <div class="ds-ledger-sub">Rekap per MR</div>
        </div>

        <div class="ds-ledger-cell ds-clickable" onclick="bukaModalPbPotOngkir()" title="Lihat daftar PB potongan ongkir">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-green"><i class="fas fa-tags"></i></span>
                <div class="ds-ledger-label mb-0">Potongan Ongkir</div>
            </div>
            <div class="ds-ledger-val" id="total_nominal_pot_ongkir_card">-</div>
            <div class="ds-ledger-sub"><span id="total_pb_pot_ongkir_card">0</span> PB</div>
        </div>
    </div>

    <!-- 3. AKTIVITAS MEMBER & PERINGATAN PENDING -->
    <div class="ds-ledger ds-ledger-5 mb-3">
        <div class="ds-ledger-cell status-filter-card ds-clickable" id="reset-filter-card" title="Reset filter status">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-green"><i class="fas fa-file-invoice"></i></span>
                <div class="ds-ledger-label mb-0" id="po-card-title">PO Hari ini</div>
            </div>
            <div class="ds-ledger-val" id="countpo">-</div>
        </div>

        <div class="ds-ledger-cell">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-blue"><i class="fas fa-users"></i></span>
                <div class="ds-ledger-label mb-0">Member Belanja</div>
            </div>
            <div class="ds-ledger-val" id="totalmember">-</div>
        </div>

        <div class="ds-ledger-cell">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-amber"><i class="fas fa-redo-alt"></i></span>
                <div class="ds-ledger-label mb-0">&gt;1x Transaksi</div>
            </div>
            <div class="ds-ledger-val" id="totalmemberdouble">-</div>
        </div>

        <div class="ds-ledger-cell ds-clickable ds-flag-danger" onclick="bukaModalPbPending()" title="Lihat rincian PB ADT pending per bulan">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-red"><i class="fas fa-exclamation-triangle"></i></span>
                <div class="ds-ledger-label mb-0">PB ADT Pending</div>
            </div>
            <div class="ds-ledger-val ds-val-danger" id="total_pb_pending_card">0</div>
            <div class="ds-ledger-sub">Rincian per bulan</div>
        </div>

        <div class="ds-ledger-cell ds-clickable ds-flag-warn" onclick="bukaModalPbPendingDikirim()" title="Lihat rincian PB dikirim pending per bulan">
            <div class="ds-cell-head">
                <span class="ds-ico ds-ico-amber"><i class="fas fa-clock"></i></span>
                <div class="ds-ledger-label mb-0">PB Dikirim Pending</div>
            </div>
            <div class="ds-ledger-val ds-val-warn" id="total_pb_pending_dikirim_card">0</div>
            <div class="ds-ledger-sub">Rincian per bulan</div>
        </div>
    </div>

    <!-- 4. ALUR STATUS PESANAN (KLIK UNTUK FILTER) -->
    <section class="ds-section mb-3">
        <div class="ds-sec-head">
            <h2 class="ds-sec-title">Status Pesanan</h2>
            <span class="ds-sec-note">Klik tahap untuk memfilter daftar PB</span>
        </div>
        <div class="ds-status-strip">
            <div class="ds-status-cell status-filter-card">
                <div class="card stat-card h-100">
                    <div class="ds-cell-head">
                        <span class="ds-ico ds-ico-sm ds-ico-blue"><i class="fas fa-paper-plane"></i></span>
                        <div class="ds-status-label mb-0">Siap Send HH</div>
                    </div>
                    <div class="ds-status-val" id="totalsendhh">-</div>
                </div>
            </div>
            <div class="ds-status-cell status-filter-card">
                <div class="card stat-card h-100">
                    <div class="ds-cell-head">
                        <span class="ds-ico ds-ico-sm ds-ico-teal"><i class="fas fa-dolly"></i></span>
                        <div class="ds-status-label mb-0">Siap Picking</div>
                    </div>
                    <div class="ds-status-val" id="totalpicking">-</div>
                </div>
            </div>
            <div class="ds-status-cell status-filter-card">
                <div class="card stat-card h-100">
                    <div class="ds-cell-head">
                        <span class="ds-ico ds-ico-sm ds-ico-amber"><i class="fas fa-box-open"></i></span>
                        <div class="ds-status-label mb-0">Siap Packing</div>
                    </div>
                    <div class="ds-status-val" id="totalpacking">-</div>
                </div>
            </div>
            <div class="ds-status-cell status-filter-card">
                <div class="card stat-card h-100">
                    <div class="ds-cell-head">
                        <span class="ds-ico ds-ico-sm ds-ico-blue"><i class="fas fa-file-alt"></i></span>
                        <div class="ds-status-label mb-0">Siap Draft Struk</div>
                    </div>
                    <div class="ds-status-val" id="totaldsp">-</div>
                </div>
            </div>
            <div class="ds-status-cell status-filter-card">
                <div class="card stat-card h-100">
                    <div class="ds-cell-head">
                        <span class="ds-ico ds-ico-sm ds-ico-amber"><i class="fas fa-credit-card"></i></span>
                        <div class="ds-status-label mb-0">Konfirmasi Bayar</div>
                    </div>
                    <div class="ds-status-val" id="totalkonfirmasipembayaran">-</div>
                </div>
            </div>
            <div class="ds-status-cell status-filter-card">
                <div class="card stat-card h-100">
                    <div class="ds-cell-head">
                        <span class="ds-ico ds-ico-sm ds-ico-teal"><i class="fas fa-print"></i></span>
                        <div class="ds-status-label mb-0">Siap Struk</div>
                    </div>
                    <div class="ds-status-val" id="totalstruk">-</div>
                </div>
            </div>
            <div class="ds-status-cell status-filter-card">
                <div class="card stat-card h-100">
                    <div class="ds-cell-head">
                        <span class="ds-ico ds-ico-sm ds-ico-green"><i class="fas fa-check-circle"></i></span>
                        <div class="ds-status-label mb-0">Selesai</div>
                    </div>
                    <div class="ds-status-val ds-val-ok" id="totalselesai">-</div>
                </div>
            </div>
            <div class="ds-status-cell status-filter-card">
                <div class="card stat-card h-100">
                    <div class="ds-cell-head">
                        <span class="ds-ico ds-ico-sm ds-ico-red"><i class="fas fa-times-circle"></i></span>
                        <div class="ds-status-label mb-0">Transaksi Batal</div>
                    </div>
                    <div class="ds-status-val ds-val-danger" id="totalbatal">-</div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. DAFTAR PB -->
    <section class="ds-section mb-3">
        <div class="ds-sec-head">
            <h2 class="ds-sec-title">Daftar PB</h2>
            <div class="ds-head-controls">
                <input type="text" id="searchInputPb" class="ds-search-input" placeholder="Cari PB, member...">
                <button type="button" class="ds-btn ds-btn-secondary btn-export-pb">
                    <i class="fas fa-download mr-1"></i> Unduh XLSX
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table id="tabel-pb" class="table table-dark ds-table mb-0">
                <thead>
                    <tr>
                        <th style="width:48px">No</th>
                        <th>Status</th>
                        <th>Kode Member</th>
                        <th>No. PB</th>
                        <th>No. Trans</th>
                        <th>Nama Member</th>
                        <th class="text-center" style="width:110px">Rincian</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div class="ds-table-footer">
            <nav>
                <ul class="pagination justify-content-center mb-0" id="paginationWrapperPb"></ul>
            </nav>
        </div>
    </section>

    <!-- 6. DAFTAR PB ADT -->
    <section class="ds-section mb-3">
        <div class="ds-sec-head">
            <h2 class="ds-sec-title">Daftar PB ADT (Ambil di Stock Point)</h2>
            <div class="ds-head-controls">
                <input type="text" id="searchInputPbAdt" class="ds-search-input" placeholder="Cari data ADT...">
            </div>
        </div>
        <div class="table-responsive">
            <table id="tabel-pb-adt" class="table table-dark ds-table mb-0">
                <thead>
                    <tr>
                        <th style="width:48px">No</th>
                        <th>Status</th>
                        <th>Kode Member</th>
                        <th>No. PB</th>
                        <th>No. Trans</th>
                        <th>Nama Member</th>
                        <th class="text-center" style="width:110px">Rincian</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div class="ds-table-footer">
            <nav>
                <ul class="pagination justify-content-center mb-0" id="paginationWrapperPbAdt"></ul>
            </nav>
        </div>
    </section>

    <!-- 7. DAFTAR PRODUK (PLU) -->
    <section class="ds-section mb-3">
        <div class="ds-sec-head">
            <h2 class="ds-sec-title">Daftar Produk (PLU)</h2>
            <div class="ds-head-controls">
                <input type="text" id="searchPluInput" class="ds-search-input" placeholder="Cari PLU atau produk...">
            </div>
        </div>
        <div class="table-responsive">
            <table id="tabel-pb_plu" class="table table-dark ds-table mb-0">
                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>PLU</th>
                        <th class="text-right">Qty Real</th>
                        <th class="text-right">Qty Order</th>
                        <th class="text-center" style="width:110px">Rincian</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div class="ds-table-footer">
            <nav>
                <ul class="pagination justify-content-center mb-0" id="paginationPluWrapper"></ul>
            </nav>
        </div>
    </section>

    <!-- 8. GRAFIK PICKER -->
    <div class="row">
        <div class="col-lg-6 col-12 mb-3">
            <section class="ds-section h-100 mb-0">
                <div class="ds-sec-head">
                    <div>
                        <h2 class="ds-sec-title">Jumlah PB per Picker</h2>
                        <div class="ds-sec-sub">Nomor PB yang diselesaikan</div>
                    </div>
                </div>
                <div class="ds-chart-body">
                    <div id="pickerChartContainer"></div>
                </div>
            </section>
        </div>

        <div class="col-lg-6 col-12 mb-3">
            <section class="ds-section h-100 mb-0">
                <div class="ds-sec-head">
                    <div>
                        <h2 class="ds-sec-title">Baris Item per Picker</h2>
                        <div class="ds-sec-sub">Varian atau baris produk yang diambil</div>
                    </div>
                </div>
                <div class="ds-chart-body">
                    <div id="pickerItemChartContainer"></div>
                </div>
            </section>
        </div>
    </div>

</div>

<!-- MODAL: Rincian Pekerjaan Picker -->
<div class="modal fade" id="pickerDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content">
            <div class="modal-header ds-modal-hdr">
                <div>
                    <h5 class="modal-title ds-modal-title mb-0">Rincian Pekerjaan Picker</h5>
                    <div class="ds-modal-sub">Picker: <strong id="modalPickerName">...</strong></div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="loadingPickerDetail" class="text-center py-4" style="display:none;">
                    <div class="spinner-border spinner-border-sm text-light" role="status"></div>
                </div>
                <div id="listPickerContent" class="pb-1"></div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Detail Transaksi ADT -->
<div class="modal fade" id="detailAdtModal" tabindex="-1" role="dialog" aria-labelledby="detailAdtModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content">
            <div class="modal-header ds-modal-hdr">
                <h5 class="modal-title ds-modal-title mb-0" id="detailAdtModalLabel">Detail Transaksi ADT</h5>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modalBodyContentAdt"></div>
            <div class="modal-footer ds-modal-footer">
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Detail Pesanan PB -->
<div class="modal fade" id="detailPbModal" tabindex="-1" role="dialog" aria-labelledby="detailPbModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content">
            <div class="modal-header ds-modal-hdr">
                <h5 class="modal-title ds-modal-title mb-0" id="detailPbModalLabel">Detail Pesanan</h5>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modalBodyContent">
                <div class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-light" role="status"></div>
                </div>
            </div>
            <div class="modal-footer ds-modal-footer">
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Detail Transaksi PLU -->
<div class="modal fade" id="detailPluModal" tabindex="-1" role="dialog" aria-labelledby="detailPluModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content">
            <div class="modal-header ds-modal-hdr">
                <h5 class="modal-title ds-modal-title mb-0" id="detailPluModalLabel">Detail Transaksi PLU</h5>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modalBodyContentPlu"></div>
            <div class="modal-footer ds-modal-footer">
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Rekap Sales per PB (Berdasarkan MR) -->
<div class="modal fade" id="modalSalesPerPb" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content">
            <div class="modal-header ds-modal-hdr">
                <div>
                    <h5 class="modal-title ds-modal-title mb-0">Rekap Sales per PB (MR)</h5>
                    <div class="ds-modal-sub" id="periodeSalesPerPb">Periode: -</div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-end mb-2">
                    <button type="button" class="ds-btn ds-btn-secondary" onclick="exportTableToExcel('tabelDetailSalesMR', 'Rekap_Sales_MR')">
                        <i class="fas fa-download mr-1"></i> Unduh Excel
                    </button>
                </div>
                <div id="loadingSalesPerPb" class="text-center py-4" style="display:none;">
                    <div class="spinner-border spinner-border-sm text-light" role="status"></div>
                    <p class="mt-2 small text-muted mb-0">Memuat data...</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-dark ds-table mb-0" id="tabelDetailSalesMR">
                        <thead class="text-center">
                            <tr>
                                <th rowspan="2" class="align-middle">No. MR</th>
                                <th colspan="3">Jumlah PB</th>
                                <th colspan="3">Total Nominal (Rp)</th>
                            </tr>
                            <tr>
                                <th>ADT</th>
                                <th>COD</th>
                                <th>Total</th>
                                <th>ADT</th>
                                <th>COD</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody id="bodySalesPerPb"></tbody>
                        <tfoot id="footerSalesPerPb"></tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer ds-modal-footer">
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: PB ADT Pending -->
<div class="modal fade" id="modalPbPendingAdt" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content ds-modal-flag-danger">
            <div class="modal-header ds-modal-hdr">
                <div>
                    <h5 class="modal-title ds-modal-title mb-0">PB ADT Belum Selesai Struk</h5>
                    <div class="ds-modal-sub">Daftar transaksi ambil di tempat yang masih pending</div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="ds-summary-note mb-3">
                    <span class="ds-note-label">Ringkasan per bulan:</span>
                    <div id="ringkasanBulanWrapper" class="d-flex flex-wrap mt-2" style="gap:6px"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small font-weight-bold text-muted">Detail Transaksi</span>
                    <button type="button" class="ds-btn ds-btn-secondary" onclick="exportTableToExcel('tabelDetailPbPending', 'Detail_PB_ADT_Pending')">
                        <i class="fas fa-download mr-1"></i> Unduh Excel
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark ds-table mb-0" id="tabelDetailPbPending">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>Kode Member</th>
                                <th>Status</th>
                                <th>Ekspedisi</th>
                                <th class="text-right">Total Bayar</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbPending"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer ds-modal-footer">
                <div class="mr-auto small text-muted">Grand Total: <strong id="grandTotalAdt" class="text-light ml-1">Rp 0</strong></div>
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: PB Dikirim Pending -->
<div class="modal fade" id="modalPbPendingDikirim" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content ds-modal-flag-warn">
            <div class="modal-header ds-modal-hdr">
                <div>
                    <h5 class="modal-title ds-modal-title mb-0">PB Dikirim Belum Selesai Struk</h5>
                    <div class="ds-modal-sub">Daftar transaksi pengiriman yang masih pending</div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="ds-summary-note mb-3">
                    <span class="ds-note-label">Ringkasan per bulan:</span>
                    <div id="ringkasanBulanDikirimWrapper" class="d-flex flex-wrap mt-2" style="gap:6px"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small font-weight-bold text-muted">Detail Transaksi</span>
                    <button type="button" class="ds-btn ds-btn-secondary" onclick="exportTableToExcel('tabelDetailPbPendingDikirim', 'Detail_PB_Dikirim_Pending')">
                        <i class="fas fa-download mr-1"></i> Unduh Excel
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark ds-table mb-0" id="tabelDetailPbPendingDikirim">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>Kode Member</th>
                                <th>Status</th>
                                <th>Ekspedisi</th>
                                <th class="text-right">Total Bayar</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbPendingDikirim"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer ds-modal-footer">
                <div class="mr-auto small text-muted">Grand Total: <strong id="grandTotalDikirim" class="text-light ml-1">Rp 0</strong></div>
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Daftar PB ADT -->
<div class="modal fade" id="modalPbAdtList" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content">
            <div class="modal-header ds-modal-hdr">
                <div>
                    <h5 class="modal-title ds-modal-title mb-0">Daftar PB ADT</h5>
                    <div class="ds-modal-sub" id="periodePbAdtModal">Periode: -</div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-end align-items-center mb-2" style="gap:6px">
                    <input type="text" id="searchPbAdtModal" class="ds-search-input" placeholder="Cari PB / member...">
                    <button type="button" class="ds-btn ds-btn-secondary" onclick="exportTableToExcel('tabelPbAdtModal', 'Detail_PB_ADT')">
                        <i class="fas fa-download mr-1"></i> Unduh Excel
                    </button>
                </div>
                <div id="loadingPbAdtModal" class="text-center py-4" style="display:none;">
                    <div class="spinner-border spinner-border-sm text-light" role="status"></div>
                    <p class="mt-2 small text-muted mb-0">Memuat data PB ADT...</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark ds-table mb-0" id="tabelPbAdtModal">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Kode Member</th>
                                <th>Nama Member</th>
                                <th>Status</th>
                                <th class="text-right">Total Bayar</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbAdtModal"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer ds-modal-footer">
                <div class="mr-auto d-flex flex-wrap align-items-center small text-muted" style="gap:16px">
                    <span>Total PB: <strong id="summaryCountPbAdt" class="text-light ml-1">0 PB</strong></span>
                    <span>Grand Total: <strong id="grandTotalPbAdt" class="text-light ml-1">Rp 0</strong></span>
                </div>
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Daftar PB Ongkir > 0 -->
<div class="modal fade" id="modalPbOngkirList" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content">
            <div class="modal-header ds-modal-hdr">
                <div>
                    <h5 class="modal-title ds-modal-title mb-0">Daftar PB dengan Ongkir</h5>
                    <div class="ds-modal-sub" id="periodePbOngkirModal">Periode: -</div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-end align-items-center mb-2" style="gap:6px">
                    <input type="text" id="searchPbOngkirModal" class="ds-search-input" placeholder="Cari PB / member...">
                    <button type="button" class="ds-btn ds-btn-secondary" onclick="exportTableToExcel('tabelPbOngkirModal', 'Detail_PB_Ongkir')">
                        <i class="fas fa-download mr-1"></i> Unduh Excel
                    </button>
                </div>
                <div id="loadingPbOngkirModal" class="text-center py-4" style="display:none;">
                    <div class="spinner-border spinner-border-sm text-light" role="status"></div>
                    <p class="mt-2 small text-muted mb-0">Memuat data PB ongkir...</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark ds-table mb-0" id="tabelPbOngkirModal">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Kode Member</th>
                                <th>Nama Member</th>
                                <th>Ekspedisi</th>
                                <th>Status</th>
                                <th class="text-right">Ongkir</th>
                                <th class="text-right">Total Bayar</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbOngkirModal"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer ds-modal-footer">
                <div class="mr-auto d-flex flex-wrap align-items-center small text-muted" style="gap:16px">
                    <span>Total PB: <strong id="summaryCountPbOngkir" class="text-light ml-1">0 PB</strong></span>
                    <span>Total Ongkir: <strong id="summaryNominalOngkir" class="ds-val-danger ml-1">Rp 0</strong></span>
                    <span>Grand Total: <strong id="grandTotalPbOngkir" class="text-light ml-1">Rp 0</strong></span>
                </div>
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Daftar PB Kirim (Non-ADT) -->
<div class="modal fade" id="modalPbKirimList" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content">
            <div class="modal-header ds-modal-hdr">
                <div>
                    <h5 class="modal-title ds-modal-title mb-0">Daftar PB Kirim (Non-ADT)</h5>
                    <div class="ds-modal-sub" id="periodePbKirimModal">Periode: -</div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-end align-items-center mb-2" style="gap:6px">
                    <input type="text" id="searchPbKirimModal" class="ds-search-input" placeholder="Cari PB / member...">
                    <button type="button" class="ds-btn ds-btn-secondary" onclick="exportTableToExcel('tabelPbKirimModal', 'Detail_PB_Kirim')">
                        <i class="fas fa-download mr-1"></i> Unduh Excel
                    </button>
                </div>
                <div id="loadingPbKirimModal" class="text-center py-4" style="display:none;">
                    <div class="spinner-border spinner-border-sm text-light" role="status"></div>
                    <p class="mt-2 small text-muted mb-0">Memuat data PB kirim...</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark ds-table mb-0" id="tabelPbKirimModal">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Kode Member</th>
                                <th>Nama Member</th>
                                <th>Ekspedisi</th>
                                <th>Status</th>
                                <th class="text-right">Ongkir</th>
                                <th class="text-right">Total Bayar</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbKirimModal"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer ds-modal-footer">
                <div class="mr-auto d-flex flex-wrap align-items-center small text-muted" style="gap:16px">
                    <span>Total PB: <strong id="summaryCountPbKirim" class="text-light ml-1">0 PB</strong></span>
                    <span>Grand Total: <strong id="grandTotalPbKirim" class="text-light ml-1">Rp 0</strong></span>
                </div>
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Daftar PB Potongan Ongkir -->
<div class="modal fade" id="modalPbPotOngkirList" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content ds-modal-content">
            <div class="modal-header ds-modal-hdr">
                <div>
                    <h5 class="modal-title ds-modal-title mb-0">Daftar PB Potongan Ongkir</h5>
                    <div class="ds-modal-sub" id="periodePbPotOngkirModal">Periode: -</div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-end align-items-center mb-2" style="gap:6px">
                    <input type="text" id="searchPbPotOngkirModal" class="ds-search-input" placeholder="Cari PB / member...">
                    <button type="button" class="ds-btn ds-btn-secondary" onclick="exportTableToExcel('tabelPbPotOngkirModal', 'Detail_PB_Potongan_Ongkir')">
                        <i class="fas fa-download mr-1"></i> Unduh Excel
                    </button>
                </div>
                <div id="loadingPbPotOngkirModal" class="text-center py-4" style="display:none;">
                    <div class="spinner-border spinner-border-sm text-light" role="status"></div>
                    <p class="mt-2 small text-muted mb-0">Memuat data potongan ongkir...</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark ds-table mb-0" id="tabelPbPotOngkirModal">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tgl PB</th>
                                <th>No. PB</th>
                                <th>No. Trans</th>
                                <th>Kode Member</th>
                                <th>Nama Member</th>
                                <th>Ekspedisi</th>
                                <th>Status</th>
                                <th class="text-right">Pot. Ongkir</th>
                                <th class="text-right">Ongkir</th>
                                <th class="text-right">Total Bayar</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bodyPbPotOngkirModal"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer ds-modal-footer">
                <div class="mr-auto d-flex flex-wrap align-items-center small text-muted" style="gap:16px">
                    <span>Total PB: <strong id="summaryCountPbPotOngkir" class="text-light ml-1">0 PB</strong></span>
                    <span>Total Pot. Ongkir: <strong id="summaryNominalPotOngkir" class="ds-val-ok ml-1">Rp 0</strong></span>
                    <span>Grand Total: <strong id="grandTotalPbPotOngkir" class="text-light ml-1">Rp 0</strong></span>
                </div>
                <button type="button" class="ds-btn ds-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="jquery/jquery-3.7.1.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/chart/apexcharts.js"></script>
<script src="dist/js/xlsx.full.min.js"></script>
<script src="dist/js/qrcode.min.js"></script>
<script src="detailsales/script.js?v=<?= time() ?>"></script>
