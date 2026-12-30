<!-- Modal Detail PB Salesman -->
<div class="modal fade" id="modalDetailPB" tabindex="-1" role="dialog" aria-labelledby="modalDetailPBLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetailPBLabel">
                    <i class="fas fa-list-alt text-primary mr-2"></i>Detail PB Salesman: <span id="modal-salesman-name" class="text-warning font-weight-bold">...</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-4 mb-2 mb-md-0">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                            </div>
                            <input type="text" id="search-pb-input" class="form-control" placeholder="Cari No PB, Member, atau Status...">
                        </div>
                    </div>
                    <div class="col-md-8 text-md-right">
                        <button class="btn btn-sm btn-danger mr-2" id="btn-filter-batal">
                            <i class="fas fa-ban mr-1"></i> Hanya Batal
                        </button>
                        <button class="btn btn-sm btn-outline-secondary mr-2" id="btn-reset-filter" style="display:none;">
                            <i class="fas fa-sync-alt mr-1"></i> Reset
                        </button>
                        <button class="btn btn-sm btn-success" onclick="exportToExcel()">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-striped table-bordered mb-0" id="table-detail-pb">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 5%">No</th>
                                <th style="width: 20%">No PB</th>
                                <th style="width: 15%">Tgl PB</th>
                                <th style="width: 10%">Kode</th>
                                <th style="width: 25%">Nama Member</th>
                                <th style="width: 10%">No Trans</th>
                                <th class="text-center" style="width: 15%">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer d-flex justify-content-between align-items-center py-2">
                <div class="d-flex align-items-center">
                    <label class="mr-2 mb-0 text-muted small">Baris:</label>
                    <select id="rowsPerPageSelect" class="form-control form-control-sm mr-3" style="width: 72px;">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <span class="text-muted small orb-mono" id="info-total-row">Total: 0</span>
                </div>

                <nav>
                    <ul class="pagination pagination-sm mb-0" id="pagination-container"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Sales Member -->
<div class="modal fade" id="modalDetailSalesMember" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-users text-primary mr-2"></i>
                    Detail Member: <span id="modal-sales-mr-name" class="text-warning font-weight-bold"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <div class="d-flex justify-content-between align-items-center flex-wrap p-3" style="background: var(--orb-bg-deep); border-bottom: 1px solid var(--orb-border); gap: 8px;">
                    <input type="text" id="search-sales-member" class="form-control form-control-sm" style="max-width: 260px;" placeholder="Cari Member...">
                    <div id="info-total-sales-member" class="font-weight-bold orb-mono small"></div>
                    <button class="btn btn-sm btn-success" onclick="exportSalesMemberToExcel()">
                        <i class="fas fa-file-excel mr-1"></i> Excel
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0" id="table-detail-sales-member" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th class="text-center" width="5%">No</th>
                                <th width="10%">Kode</th>
                                <th width="25%">Nama Member</th>
                                <th class="text-center" width="5%">Item</th>
                                <th class="text-right text-muted" width="15%" id="th-sales-prev">Sales Lalu</th>
                                <th class="text-right" width="15%">Sales Sekarang</th>
                                <th class="text-center" width="10%">Growth</th>
                                <th class="text-right" width="15%">Margin</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <nav aria-label="Page navigation">
                    <ul class="pagination pagination-sm mb-0" id="pagination-sales-container"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Aktivasi -->
<div class="modal fade" id="modalDetailAktivasi" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content modal-premium-content">
            <div class="modal-header align-items-center">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="fas fa-bolt text-primary mr-2"></i>Detail Aktivasi
                    </h5>
                    <small class="text-muted">Daftar member baru bulan berjalan</small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 10px;">
                    <span class="badge badge-success px-3 py-2" style="font-size: 12.5px;">
                        <i class="fas fa-users mr-1"></i> Total: <span id="info-total-aktivasi-badge">0</span>
                    </span>
                    <div class="input-group input-group-sm" style="width: 280px;">
                        <input type="text" id="search-aktivasi" class="form-control" placeholder="Cari Nama / Kode...">
                        <div class="input-group-append">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive rounded" style="border: 1px solid var(--orb-border);">
                    <table class="table table-hover mb-0" id="table-detail-aktivasi">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 5%;">No</th>
                                <th style="width: 15%;">Tgl Aktivasi</th>
                                <th style="width: 15%;">Kode</th>
                                <th style="width: 25%;">Nama Member</th>
                                <th>Alamat</th>
                                <th>Advisor</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end align-items-center mt-3">
                    <nav>
                        <ul class="pagination pagination-sm mb-0" id="pagination-aktivasi-container"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Ongkir & Margin -->
<div class="modal fade" id="modalDetailOngkirMargin" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document" style="min-width: 95%;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-shipping-fast text-primary mr-2"></i>
                    Detail OBI Sales &amp; Ongkir: <span id="modal-ongkir-mr-name" class="text-warning font-weight-bold">...</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body p-0">
                <div class="d-flex justify-content-between align-items-center flex-wrap p-3" style="background: var(--orb-bg-deep); border-bottom: 1px solid var(--orb-border); gap: 10px;">
                    <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                        <input type="text" id="search-ongkir-margin" class="form-control form-control-sm" style="width: 240px;" placeholder="Cari Kode / Nama / No PB...">
                        <span id="info-periode-ongkir" class="text-muted small orb-mono"></span>
                    </div>

                    <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                        <div class="btn-group btn-group-sm btn-group-toggle" data-toggle="buttons">
                            <label class="btn btn-outline-info active" onclick="switchOngkirMode('member')">
                                <input type="radio" name="options" id="opt-member" autocomplete="off" checked>
                                <i class="fas fa-users mr-1"></i>Per Member
                            </label>
                            <label class="btn btn-outline-light" onclick="switchOngkirMode('struk')">
                                <input type="radio" name="options" id="opt-struk" autocomplete="off">
                                <i class="fas fa-file-invoice mr-1"></i>Per No PB
                            </label>
                        </div>

                        <div id="info-total-ongkir-margin" class="font-weight-bold small orb-mono"></div>

                        <button class="btn btn-sm btn-success" onclick="exportOngkirMarginToExcel()">
                            <i class="fas fa-file-excel mr-1"></i> Excel
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0" id="table-detail-ongkir-margin" style="font-size: 13px;">
                        <thead id="thead-ongkir-margin"></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer py-2">
                <div class="mr-auto text-muted small">
                    <i class="fas fa-info-circle mr-1"></i>
                    <span class="text-warning">Ratio O/M</span>: (Ongkir / Margin) x 100. Semakin <b>kecil</b> semakin efisien.
                </div>
                <nav aria-label="Page navigation">
                    <ul class="pagination pagination-sm mb-0" id="pagination-ongkir-container"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Modal Member Pembeli Produk -->
<div class="modal fade" id="modalMemberProduk" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-users text-primary mr-2"></i>Detail Member Pembeli Produk
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-3 align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center mb-1">
                            <span class="text-muted mr-2 orb-mono small" style="width: 90px;">Produk</span>
                            <span class="text-white font-weight-bold" id="detail-mp-produk">: -</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="text-muted mr-2 orb-mono small" style="width: 90px;">Kecamatan</span>
                            <span class="text-info font-weight-bold" id="detail-mp-kecamatan">: -</span>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-right mt-2 mt-md-0">
                        <span class="badge badge-success px-3 py-2" id="detail-mp-total-member" style="font-size: 12.5px;">Total: 0 Member</span>
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 400px; overflow-y: auto; border: 1px solid var(--orb-border); border-radius: var(--orb-radius-sm);">
                    <table class="table table-striped table-hover mb-0" id="table-member-produk" style="font-size: 12.5px;">
                        <thead style="position: sticky; top: 0; z-index: 1;">
                            <tr>
                                <th class="text-center" width="5%">No</th>
                                <th width="15%">Kode Member</th>
                                <th width="30%">Nama Member</th>
                                <th class="text-center" width="10%">Qty (Pcs)</th>
                                <th class="text-right" width="15%">Sales (Netto)</th>
                                <th class="text-right" width="15%">Margin</th>
                                <th class="text-center" width="10%">Kunjungan</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between align-items-center">
                <nav aria-label="Page navigation">
                    <ul class="pagination pagination-sm mb-0" id="pagination-mp-container"></ul>
                </nav>
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Member Di Kecamatan -->
<div class="modal fade" id="modalMemberKecamatan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-map-marked-alt text-primary mr-2"></i>Detail Pembeli di Kecamatan
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-3 align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center">
                            <span class="text-muted mr-2 orb-mono small" style="width: 90px;">Kecamatan</span>
                            <span class="text-info font-weight-bold" id="detail-mk-kecamatan" style="font-size: 1.15rem;">: -</span>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-right mt-2 mt-md-0">
                        <span class="badge badge-info px-3 py-2" id="detail-mk-total-member" style="font-size: 12.5px;">Total: 0 Member</span>
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 400px; overflow-y: auto; border: 1px solid var(--orb-border); border-radius: var(--orb-radius-sm);">
                    <table class="table table-striped table-hover mb-0" id="table-member-kecamatan" style="font-size: 12.5px;">
                        <thead style="position: sticky; top: 0; z-index: 1;">
                            <tr>
                                <th class="text-center" width="5%">No</th>
                                <th width="15%">Kode Member</th>
                                <th width="30%">Nama Member</th>
                                <th class="text-center" width="10%">Total Qty</th>
                                <th class="text-right" width="15%">Total Sales</th>
                                <th class="text-right" width="15%">Total Margin</th>
                                <th class="text-center" width="10%">Kunjungan</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between align-items-center">
                <nav aria-label="Page navigation">
                    <ul class="pagination pagination-sm mb-0" id="pagination-mk-container"></ul>
                </nav>
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
