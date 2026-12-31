<div class="monitoring-group">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
        <div>
            <h2 class="group-title mb-2">&gt; CEK MONTHEND - <span id="BULANTAHUN_SEKARANG">LOADING...</span></h2>
            <div class="perusahaan-strip" id="perusahaanInfoBar">
                <span class="prs-item">IGR: <strong id="PRS_KODEIGR">-</strong></span>
                <span class="prs-sep">|</span>
                <span class="prs-item">PERIODE: <strong id="PRS_PERIODE_BERJALAN">-</strong></span>
                <span class="prs-sep">|</span>
                <span class="prs-item">TGL TERAKHIR: <strong id="PRS_PERIODETERAKHIR">-</strong></span>
                <span class="prs-sep">|</span>
                <span class="prs-item">FMFLCS: <strong id="PRS_FMFLCS_BADGE">-</strong></span>
                <span class="prs-sep">|</span>
                <span class="prs-item">PPN: <strong id="PRS_NILAIPPN">-</strong></span>
            </div>
        </div>
        <div class="db-switcher-wrap mt-1">
            <div class="btn-group" role="group" aria-label="Database Switcher">
                <button type="button" class="btn btn-sm db-switch-btn active" data-db="prod" id="btnDbProd">
                    <i class="fas fa-server mr-1"></i> PROD (216)
                </button>
                <button type="button" class="btn btn-sm db-switch-btn" data-db="simulasi" id="btnDbSimulasi">
                    <i class="fas fa-flask mr-1"></i> SIMULASI (181)
                </button>
            </div>
            <button type="button" class="btn btn-sm btn-refresh-edp ml-2" id="btnRefreshAll" title="Refresh Semua Data">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>
    </div>

    <div class="row">
        <!-- Existing Cards -->
        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="cashback" title="Klik untuk lihat detail Cashback">
                <div class="card-body">
                    <i class="fas fa-search-dollar card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">CEK CASHBACK</div>
                        <div class="h4 data-value" id="CEK_CASHBACK">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="baseprice" title="Klik untuk lihat detail Baseprice 0">
                <div class="card-body">
                    <i class="fas fa-tag card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">BASEPRICE 0 / NULL</div>
                        <div class="h4 data-value" id="BASEPRICE">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="status_z" title="Klik untuk lihat detail Status Z Kosong">
                <div class="card-body">
                    <i class="fas fa-toggle-off card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">STATUS Z KOSONG</div>
                        <div class="h4 data-value" id="STATUS_Z">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="recordid2" title="Klik untuk lihat detail RecordID = 2">
                <div class="card-body">
                    <i class="fas fa-hashtag card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">RECORDID ID = 2</div>
                        <div class="h4 data-value" id="RECORDID_ID">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="intransit" title="Klik untuk lihat detail Intransit ≠ 0">
                <div class="card-body">
                    <i class="fas fa-dolly card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">INTRANSIT ≠ 0</div>
                        <div class="h4 data-value" id="INTRANSIT">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="intransit_beres" title="Klik untuk lihat detail Intransit ≠ 0 + Recid Beres">
                <div class="card-body">
                    <i class="fas fa-check-circle card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">INTRANSIT ≠ 0 + RECID BERES</div>
                        <div class="h4 data-value" id="INTRANSIT_BERES">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" id="CARD_MARGIN_MINUS" title="Klik untuk lihat detail Margin Minus">
                <div class="card-body">
                    <i class="fas fa-chart-line card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">MARGIN MINUS</div>
                        <div class="h4 data-value" id="MARGIN_MINUS">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- New Monthend Cards -->
        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="bpb_double_po" title="Klik untuk lihat detail BPB Double PO">
                <div class="card-body">
                    <i class="fas fa-copy card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">BPB DOUBLE PO</div>
                        <div class="h4 data-value" id="BPB_DOUBLE_PO">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="po_double_bpb" title="Klik untuk lihat detail PO Double BPB">
                <div class="card-body">
                    <i class="fas fa-clone card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">PO DOUBLE BPB</div>
                        <div class="h4 data-value" id="PO_DOUBLE_BPB">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="msth_no_mstd" title="Klik untuk lihat detail MSTH ada MSTD tidak ada">
                <div class="card-body">
                    <i class="fas fa-file-excel card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">MSTH ADA MSTD TDK ADA</div>
                        <div class="h4 data-value" id="MSTH_NO_MSTD">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="mstd_no_msth" title="Klik untuk lihat detail MSTD ada MSTH tidak ada">
                <div class="card-body">
                    <i class="fas fa-file-medical-alt card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">MSTD ADA MSTH TDK ADA</div>
                        <div class="h4 data-value" id="MSTD_NO_MSTH">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="msth_tgl_diff" title="Klik untuk lihat detail MSTH TglDoc vs CreateDt">
                <div class="card-body">
                    <i class="fas fa-calendar-times card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">MSTH TGLDOC ≠ CREATEDT</div>
                        <div class="h4 data-value" id="MSTH_TGL_DIFF">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="mstd_tgl_diff" title="Klik untuk lihat detail MSTD TglDoc vs CreateDt">
                <div class="card-body">
                    <i class="fas fa-clock card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">MSTD TGLDOC ≠ CREATEDT</div>
                        <div class="h4 data-value" id="MSTD_TGL_DIFF">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="member_double" title="Klik untuk lihat detail Member Double">
                <div class="card-body">
                    <i class="fas fa-users card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">MEMBER DOUBLE</div>
                        <div class="h4 data-value" id="MEMBER_DOUBLE">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="member_double_sales" title="Klik untuk lihat detail Member Double Ada Sales">
                <div class="card-body">
                    <i class="fas fa-user-injured card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">MEMBER DOUBLE ADA SALES</div>
                        <div class="h4 data-value" id="MEMBER_DOUBLE_SALES">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="struk_beda_member" title="Klik untuk lihat detail 1 No Struk Beda Member">
                <div class="card-body">
                    <i class="fas fa-receipt card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">1 STRUK BEDA MEMBER</div>
                        <div class="h4 data-value" id="STRUK_BEDA_MEMBER">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100 card-clickable" data-detail-type="fmflcs" title="Klik untuk lihat detail TBMASTER_PERUSAHAAN">
                <div class="card-body">
                    <i class="fas fa-flag card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">PRS FMFLCS</div>
                        <div class="h4 data-value" id="STATUS_FMFLCS">LOADING...</div>
                        <div class="click-hint"><i class="fas fa-search-plus mr-1"></i>LIHAT DETAIL</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="monitoring-group">
    <h2 class="group-title">&gt; DAILY SECURITY CHECK</h2>
    <div class="row">
        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100">
                <div class="card-body">
                    <i class="fas fa-shield-alt card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">LOCKING</div>
                        <div class="h4 data-value" id="locking">Loading...</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100">
                <div class="card-body">
                    <i class="fas fa-file-contract card-icon"></i>
                    <div class="info-text">
                        <div class="text-label">INTRUSION LOGS</div>
                        <div class="h4 data-value" id="intrusionLogs">0 Alerts</div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        require_once __DIR__ . '/db_connect.php';
        $__oprProdCfg = getOprEdpDbConfig('prod');
        $__oprSimCfg  = getOprEdpDbConfig('simulasi');
        $__oprProdHost = $__oprProdCfg['host'] !== '' ? $__oprProdCfg['host'] : 'PROD';
        $__oprSimHost  = $__oprSimCfg['host'] !== '' ? $__oprSimCfg['host'] : 'SIMULASI';
        ?>
        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="stat-card h-100">
                <div class="card-body">
                    <i class="fas fa-database card-icon"></i>
                    <div class="info-text">
                        <div class="text-label" id="DB_PGSQL_LABEL">DB PGSQL (<?= htmlspecialchars($__oprProdHost) ?>)</div>
                        <div class="h4 data-value" id="DB_PGSQL_STATUS">CHECKING...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include('modalmonitoringedp.php') ?>

<script>
window.OPREDP_DB_HOSTS = {
    prod: <?= json_encode($__oprProdHost, JSON_UNESCAPED_UNICODE) ?>,
    simulasi: <?= json_encode($__oprSimHost, JSON_UNESCAPED_UNICODE) ?>
};
</script>
<script src="opredp/scriptmonitoringedp.js?v=<?= @filemtime(__DIR__ . '/scriptmonitoringedp.js') ?: time() ?>"></script>
