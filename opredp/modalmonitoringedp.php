<div class="modal fade hacker-modal" id="modalMarginMinus" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document" style="max-width: 95%;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title glitch-text" data-text=">> SYSTEM_ALERT: MARGIN_ANOMALY_DETECTED">
                    <i class="fas fa-terminal mr-2"></i> &gt;&gt; SYSTEM_ALERT: MARGIN_ANOMALY_DETECTED
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" style="background-color: var(--orb-surface);">
                <div class="table-responsive table-responsive-hacker">
                    <table class="table table-bordered table-sm table-hacker" id="tableMarginMinus">
                        <thead>
                            <tr class="text-center">
                                <th colspan="6" class="th-group-cyan">PRODUK_DATA</th>
                                <th colspan="6" class="th-group-lime">CURRENT_CONDITION</th>
                                <th colspan="2" class="th-group-white">MARGIN_NORMAL</th>
                                <th colspan="2" class="th-group-orange">MARGIN_MD</th>
                            </tr>
                            <tr class="text-center">
                                <th class="text-info">DIV</th>
                                <th class="text-info">PLU</th>
                                <th class="text-info">DESKRIPSI</th>
                                <th class="text-info">FRAC</th>
                                <th class="text-info">UNIT</th>
                                <th class="text-info">TAG</th>

                                <th class="text-success">STOCK</th>
                                <th class="text-success">L.COST</th>
                                <th class="text-success">A.COST</th>
                                <th class="text-success">AC.INC</th>
                                <th class="text-success">HRG.N</th>
                                <th class="text-success">HRG.MD</th>

                                <th class="text-light">MGN-A</th>
                                <th class="text-light">MGN-L</th>

                                <th class="text-warning">MGN-A-MD</th>
                                <th class="text-warning">MGN-L-MD</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer" style="border-top: 1px solid var(--orb-border); background-color: var(--orb-bg-deep);">
                <button type="button" class="btn btn-primary btn-sm" data-dismiss="modal">[ CLOSE_TERMINAL ]</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Dinamis untuk Cek Monthend & Cashback -->
<div class="modal fade hacker-modal" id="modalMonthendDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document" style="max-width: 92%;">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-1" id="monthendModalTitle">
                        <i class="fas fa-terminal mr-2"></i> &gt;&gt; LOADING_DETAIL...
                    </h5>
                    <small class="text-info d-block" id="monthendModalSubtitle">-</small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" style="background-color: var(--orb-surface);">
                <!-- Summary Strip (tampil untuk Intransit Rekap Per PB) -->
                <div id="monthendSummaryStrip" class="edp-summary-strip d-none"></div>

                <!-- Toolbar: Tabs + Count + PB Filter Chip + Search -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                        <div id="monthendViewTabs" class="edp-view-tabs d-none" role="tablist">
                            <button type="button" class="edp-tab-btn active" id="tabBtnRekapPb" data-view="summary">
                                <i class="fas fa-layer-group"></i> Rekap Per PB <span class="edp-tab-count" id="tabCountRekapPb">0</span>
                            </button>
                            <button type="button" class="edp-tab-btn" id="tabBtnDetailItem" data-view="detail">
                                <i class="fas fa-list"></i> Detail Per Item <span class="edp-tab-count" id="tabCountDetailItem">0</span>
                            </button>
                        </div>
                        <span class="badge badge-secondary px-2 py-1" id="monthendRowCount">0 ROWS</span>
                        <span id="monthendPbFilterPill" class="edp-pb-filter-pill d-none">
                            <span>PB: <strong id="monthendPbFilterText">-</strong></span>
                            <button type="button" id="btnClearPbFilter" title="Tampilkan semua item">&times;</button>
                        </span>
                    </div>
                    <input type="text" class="form-control form-control-sm hacker-search-input" id="monthendDetailSearch" placeholder="Cari No PB, Member, PLU, atau data...">
                </div>

                <div class="table-responsive table-responsive-hacker">
                    <table class="table table-bordered table-sm table-hacker mb-0" id="tableMonthendDetail">
                        <thead></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer" style="border-top: 1px solid var(--orb-border); background-color: var(--orb-bg-deep);">
                <button type="button" class="btn btn-primary btn-sm" data-dismiss="modal">[ CLOSE_TERMINAL ]</button>
            </div>
        </div>
    </div>
</div>
