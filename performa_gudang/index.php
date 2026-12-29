<?php
date_default_timezone_set('Asia/Jakarta');
$todayIso     = date('Y-m-d');
$yesterdayIso = date('Y-m-d', strtotime('-1 day'));
$weekStartIso = date('Y-m-d', strtotime('monday this week'));
$last7Iso     = date('Y-m-d', strtotime('-6 days'));
$monthIso     = date('Y-m-01');

$t1Init = isset($_GET['tanggal1']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tanggal1']) ? $_GET['tanggal1'] : $todayIso;
$t2Init = isset($_GET['tanggal2']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tanggal2']) ? $_GET['tanggal2'] : $todayIso;
?>
<div class="pg-warehouse" id="pgWarehouseApp"
     data-today="<?= htmlspecialchars($todayIso) ?>"
     data-t1="<?= htmlspecialchars($t1Init) ?>"
     data-t2="<?= htmlspecialchars($t2Init) ?>">

    <!-- 1. FILTER & KONTROL -->
    <div class="pg-toolbar">
        <div class="pg-toolbar-left">
            <form id="pgDateForm" class="pg-date-form">
                <label for="pgTgl1" class="pg-field-label mb-0">Tanggal</label>
                <input type="date" id="pgTgl1" class="pg-input-date" value="<?= htmlspecialchars($t1Init) ?>" required>
                <span class="pg-date-sep">s/d</span>
                <input type="date" id="pgTgl2" class="pg-input-date" value="<?= htmlspecialchars($t2Init) ?>" required>
                <button type="submit" class="pg-btn pg-btn-primary">Tampilkan</button>
            </form>
            <div class="pg-presets" id="pgPresetGroup">
                <button type="button" class="pg-preset-btn" data-t1="<?= $todayIso ?>" data-t2="<?= $todayIso ?>">Hari ini</button>
                <button type="button" class="pg-preset-btn" data-t1="<?= $yesterdayIso ?>" data-t2="<?= $yesterdayIso ?>">Kemarin</button>
                <button type="button" class="pg-preset-btn" data-t1="<?= $weekStartIso ?>" data-t2="<?= $todayIso ?>">Minggu ini</button>
                <button type="button" class="pg-preset-btn" data-t1="<?= $last7Iso ?>" data-t2="<?= $todayIso ?>">7 hari</button>
                <button type="button" class="pg-preset-btn" data-t1="<?= $monthIso ?>" data-t2="<?= $todayIso ?>">Bulan ini</button>
            </div>
        </div>

        <div class="pg-toolbar-right">
            <div class="pg-switch" id="pgGlobalJenis" title="Filter jalur pengiriman">
                <button type="button" class="pg-switch-btn active" data-jenis="all">Semua</button>
                <button type="button" class="pg-switch-btn" data-jenis="amb">Ambil SPI</button>
                <button type="button" class="pg-switch-btn" data-jenis="cod">COD</button>
            </div>

            <div class="pg-refresh-group">
                <select id="pgAutoRefresh" class="pg-select" title="Muat ulang otomatis">
                    <option value="30">30 dtk</option>
                    <option value="60" selected>1 mnt</option>
                    <option value="120">2 mnt</option>
                    <option value="0">Mati</option>
                </select>
                <button type="button" id="pgBtnRefresh" class="pg-btn pg-btn-icon" title="Muat ulang sekarang">
                    <i class="fas fa-sync-alt" id="pgIcoRefresh"></i>
                </button>
                <span class="pg-sync-meta" id="pgUpdatedLabel">Memuat...</span>
            </div>
        </div>
    </div>

    <!-- NAVIGASI FOKUS MODUL -->
    <div class="pg-scope-bar" id="pgScopeTabs">
        <button type="button" class="pg-scope-tab active" data-scope="all">Semua Modul</button>
        <button type="button" class="pg-scope-tab" data-scope="pb">Picking &amp; Packing PB</button>
        <button type="button" class="pg-scope-tab" data-scope="kontrol">
            Kontrol Rak, SPB &amp; Planogram
            <span class="pg-scope-alert d-none" id="cntKontrolAlert">0</span>
        </button>
    </div>

    <!-- =====================================================================
         BAGIAN A: PICKING & PACKING DOKUMEN PB
         ===================================================================== -->
    <div id="pgScopePb">

    <!-- 2. RINGKASAN OPERASIONAL (LEDGER STRIP) -->
    <div class="pg-ledger">
        <div class="pg-ledger-cell" onclick="PG.openKpiModal('scan_hh', 'Daftar PB Masuk HH')" title="Lihat daftar PB masuk HH">
            <div class="pg-ledger-label">PB Masuk HH</div>
            <div class="pg-ledger-val" id="kpiSendHh">-</div>
            <div class="pg-ledger-sub" id="kpiSendHhSub">SPI 0 / COD 0</div>
        </div>

        <div class="pg-ledger-cell" onclick="PG.openKpiModal('antrean', 'Daftar PB Antrean &amp; Proses Pick')" title="Lihat daftar PB antrean dan sedang di-pick">
            <div class="pg-ledger-label">Antrean &amp; Proses Pick</div>
            <div class="pg-ledger-val" id="kpiAntrean">-</div>
            <div class="pg-ledger-sub">
                <button type="button" class="pg-inline-link" id="kpiSiapSub" onclick="event.stopPropagation(); PG.openKpiModal('siap_hh', 'PB Belum Ada Picker')">Belum pick: 0</button>
                <span class="pg-sub-sep">/</span>
                <button type="button" class="pg-inline-link" id="kpiSedangSub" onclick="event.stopPropagation(); PG.openKpiModal('sedang', 'PB Sedang Di-pick')">Jalan: 0</button>
            </div>
        </div>

        <div class="pg-ledger-cell" onclick="PG.openKpiModal('selesai_pick', 'Daftar PB Selesai Pick')" title="Lihat daftar PB selesai picking">
            <div class="pg-ledger-label">Selesai Pick</div>
            <div class="pg-ledger-val" id="kpiSelesaiPick">-</div>
            <div class="pg-ledger-sub">
                <span id="kpiItemPickedSub">0 baris</span>
                <span class="pg-sub-sep">&bull;</span>
                <span id="kpiPickRateSub">0%</span>
            </div>
        </div>

        <div class="pg-ledger-cell" onclick="PG.openKpiModal('selesai_pack', 'Daftar PB Selesai Pack')" title="Lihat daftar PB selesai packing">
            <div class="pg-ledger-label">Selesai Pack</div>
            <div class="pg-ledger-val" id="kpiSelesaiPack">-</div>
            <div class="pg-ledger-sub">
                <span id="kpiItemPackedSub">0 baris</span>
                <span class="pg-sub-sep">&bull;</span>
                <span id="kpiPackRateSub">0%</span>
            </div>
        </div>

        <div class="pg-ledger-cell" id="kpiCardSl" onclick="PG.openShortageModal('__ALL__')" title="Lihat daftar barang kurang / selisih pick">
            <div class="pg-ledger-label">Pemenuhan Qty</div>
            <div class="pg-ledger-val" id="kpiSlPct">-</div>
            <div class="pg-ledger-sub" id="kpiPluKurangSub">0 PLU kurang</div>
        </div>

        <div class="pg-ledger-cell" onclick="PG.scrollToSection('pgLeaderboardCard')" title="Lompat ke tabel rekap petugas">
            <div class="pg-ledger-label">Petugas Aktif</div>
            <div class="pg-ledger-val" id="kpiPersonilTotal">-</div>
            <div class="pg-ledger-sub" id="kpiPersonilSplitSub">0 picker, 0 packer</div>
        </div>
    </div>

    <!-- 3. POSISI DOKUMEN PB (ALUR BERURUTAN) -->
    <section class="pg-section mb-3">
        <div class="pg-sec-head">
            <div class="pg-sec-head-left">
                <h2 class="pg-sec-title">Posisi Dokumen PB</h2>
                <span class="pg-period-tag" id="pgPeriodeActive">-</span>
                <span class="pg-period-filter" id="pgJenisActiveLabel">Semua pengiriman</span>
            </div>
            <div class="pg-sec-note">Klik tahap atau angka SPI / COD untuk melihat nomor PB</div>
        </div>
        <div class="pg-flow-track" id="pgPipelineGrid"></div>
    </section>

    <!-- 4. GRAFIK OUTPUT & PANTAUAN LAPANGAN -->
    <div class="row">
        <div class="col-xl-8 mb-3">
            <section class="pg-section h-100 mb-0">
                <div class="pg-sec-head">
                    <div>
                        <h2 class="pg-sec-title">Output Picking &amp; Packing</h2>
                        <div class="pg-sec-sub" id="pgTrendSubtitle">Perbandingan penyelesaian per jam</div>
                    </div>
                    <div class="pg-head-controls">
                        <div class="pg-switch pg-switch-sm" id="pgChartDimGrp">
                            <button type="button" class="pg-switch-btn active" data-dim="hourly">Per jam</button>
                            <button type="button" class="pg-switch-btn" data-dim="daily">Harian</button>
                        </div>
                        <div class="pg-switch pg-switch-sm" id="pgChartMetricGrp">
                            <button type="button" class="pg-switch-btn active" data-metric="pb">Dokumen PB</button>
                            <button type="button" class="pg-switch-btn" data-metric="item">Baris item</button>
                        </div>
                    </div>
                </div>
                <div class="pg-chart-summary" id="pgChartHighlights">
                    <span>Jam sibuk pick: <strong id="hlPeakPick">-</strong></span>
                    <span>Jam sibuk pack: <strong id="hlPeakPack">-</strong></span>
                    <span>Rata-rata: <strong id="hlAvgRate">-</strong></span>
                </div>
                <div class="pg-chart-wrap">
                    <canvas id="pgTrendChart"></canvas>
                </div>
            </section>
        </div>

        <div class="col-xl-4 mb-3">
            <section class="pg-section h-100 mb-0 d-flex flex-column">
                <div class="pg-sec-head">
                    <div class="pg-switch pg-switch-sm pg-switch-full" id="pgSideTabGrp">
                        <button type="button" class="pg-switch-btn active" data-pane="sideProgress">
                            Progress Pick <span class="pg-tab-count" id="cntSideProgress">0</span>
                        </button>
                        <button type="button" class="pg-switch-btn" data-pane="sideTopItems">
                            PLU Teratas
                        </button>
                    </div>
                </div>
                <div class="pg-side-list flex-fill" id="sideProgress">
                    <div class="pg-empty">Memuat data...</div>
                </div>
                <div class="pg-side-list flex-fill d-none" id="sideTopItems">
                    <div class="pg-empty">Memuat data...</div>
                </div>
            </section>
        </div>
    </div>

    <!-- 5. MATRIKS OUTPUT PER WAKTU -->
    <section class="pg-section mb-3">
        <div class="pg-sec-head">
            <div>
                <h2 class="pg-sec-title">Sebaran Output per Waktu</h2>
                <div class="pg-sec-sub">Jumlah PB selesai per petugas pada tiap jam atau tanggal</div>
            </div>
            <div class="pg-head-controls">
                <div class="pg-switch pg-switch-sm" id="pgMatrixViewGrp">
                    <button type="button" class="pg-switch-btn active" data-view="hourly">Per jam</button>
                    <button type="button" class="pg-switch-btn" data-view="daily">Per tanggal</button>
                </div>
                <div class="pg-switch pg-switch-sm" id="pgMatrixModeGrp">
                    <button type="button" class="pg-switch-btn active" data-mode="all">Pick + Pack</button>
                    <button type="button" class="pg-switch-btn" data-mode="pick">Pick</button>
                    <button type="button" class="pg-switch-btn" data-mode="pack">Pack</button>
                </div>
            </div>
        </div>
        <div class="table-responsive pg-matrix-wrap" id="pgMatrixContainer">
            <div class="pg-empty">Memuat data...</div>
        </div>
    </section>

    <!-- 6. REKAP KERJA PETUGAS -->
    <section class="pg-section mb-4" id="pgLeaderboardCard">
        <div class="pg-sec-head">
            <div>
                <h2 class="pg-sec-title">Rekap Kerja Picker &amp; Packer</h2>
                <div class="pg-sec-sub">Klik nama petugas untuk rincian dokumen PB, atau angka selisih untuk daftar PLU kurang</div>
            </div>
            <div class="pg-head-controls">
                <div class="pg-switch pg-switch-sm" id="pgRoleFilterGrp">
                    <button type="button" class="pg-switch-btn active" data-role="all">Semua (<span id="cntRoleAll">0</span>)</button>
                    <button type="button" class="pg-switch-btn" data-role="picker">Picker (<span id="cntRolePicker">0</span>)</button>
                    <button type="button" class="pg-switch-btn" data-role="packer">Packer (<span id="cntRolePacker">0</span>)</button>
                </div>
                <button type="button" id="pgBtnExportCsv" class="pg-btn pg-btn-secondary">
                    <i class="fas fa-download mr-1"></i> Unduh CSV
                </button>
            </div>
        </div>
        <div class="pg-table-container">
            <div class="table-responsive">
                <table id="pgUsersTable" class="table table-dark pg-table w-100">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:44px">No</th>
                            <th>Petugas &amp; Jam Aktif</th>
                            <th class="text-right">Pick (PB)</th>
                            <th class="text-right">Pack (PB)</th>
                            <th class="text-right">Baris Item</th>
                            <th class="text-right">Rata-rata Pick</th>
                            <th class="text-right">Nilai PB</th>
                            <th class="text-right">Pemenuhan</th>
                            <th class="text-right">Selisih PLU</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot>
                        <tr id="pgUsersTfoot">
                            <th colspan="2">Total</th>
                            <th class="text-right">0</th>
                            <th class="text-right">0</th>
                            <th class="text-right">0</th>
                            <th class="text-right">-</th>
                            <th class="text-right">Rp 0</th>
                            <th class="text-right">-</th>
                            <th class="text-right">0</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </section>

    </div><!-- /#pgScopePb -->

    <!-- =====================================================================
         BAGIAN B: KONTROL RAK, SPB, TURUN PAJANG & AUDIT PLANOGRAM
         ===================================================================== -->
    <div id="pgScopeKontrol">

        <div class="pg-subdiv-head">
            <h2 class="pg-subdiv-title">Kontrol Rak, SPB &amp; Audit Planogram</h2>
            <span class="pg-subdiv-note">Klik kotak ringkasan atau baris tanggal pada tabel rekap untuk memeriksa daftar PLU &amp; lokasi rak</span>
        </div>

        <!-- RINGKASAN 8 INDIKATOR KONTROL GUDANG -->
        <div class="pg-ledger pg-ledger-4 mb-3">
            <!-- 1. SLP -->
            <div class="pg-ledger-cell" id="ctrlCardSlp" onclick="PG.openKontrolDetail('slp', '')" title="Lihat daftar SLP periode terpilih">
                <div class="pg-ledger-label">Realisasi SLP (Putaway)</div>
                <div class="pg-ledger-val" id="ctrlValSlp">-</div>
                <div class="pg-ledger-sub" id="ctrlSubSlp">Memuat...</div>
            </div>

            <!-- 2. SPB Gudang (D & G) -->
            <div class="pg-ledger-cell" id="ctrlCardSpbGudang" onclick="PG.openKontrolDetail('spb_gudang', '')" title="Lihat daftar SPB Gudang (Rak D &amp; G)">
                <div class="pg-ledger-label">SPB Gudang (Rak D &amp; G)</div>
                <div class="pg-ledger-val" id="ctrlValSpbGudang">-</div>
                <div class="pg-ledger-sub" id="ctrlSubSpbGudang">Memuat...</div>
            </div>

            <!-- 3. SPB Area Toko & SK -->
            <div class="pg-ledger-cell" id="ctrlCardSpbToko" onclick="PG.openKontrolDetail('spb_all_toko', '')" title="Lihat daftar SPB Toko &amp; SK">
                <div class="pg-ledger-label">SPB Area Toko &amp; SK</div>
                <div class="pg-ledger-val" id="ctrlValSpbToko">-</div>
                <div class="pg-ledger-sub" id="ctrlSubSpbToko">
                    <button type="button" class="pg-inline-link" onclick="event.stopPropagation(); PG.openKontrolDetail('spb_toko', '')">Toko: 0</button>
                    <span class="pg-sub-sep">/</span>
                    <button type="button" class="pg-inline-link" onclick="event.stopPropagation(); PG.openKontrolDetail('spb_sk_cks', '')">CKS: 0</button>
                    <span class="pg-sub-sep">/</span>
                    <button type="button" class="pg-inline-link" onclick="event.stopPropagation(); PG.openKontrolDetail('spb_sk_noncks', '')">Non-CKS: 0</button>
                </div>
            </div>

            <!-- 4. Turun Pajang -->
            <div class="pg-ledger-cell" id="ctrlCardStp" onclick="PG.openKontrolDetail('turun_pajang', '')" title="Lihat daftar antrean turun pajang">
                <div class="pg-ledger-label">Antrean Turun Pajang</div>
                <div class="pg-ledger-val" id="ctrlValStp">-</div>
                <div class="pg-ledger-sub" id="ctrlSubStp">Memuat...</div>
            </div>

            <!-- 5. LPP vs Plano Minus -->
            <div class="pg-ledger-cell" id="ctrlCardLppMin" onclick="PG.openKontrolDetail('lpp_minus', '')" title="Lihat PLU dengan Qty Plano < Qty LPP">
                <div class="pg-ledger-label">Selisih Plano &lt; LPP (Minus)</div>
                <div class="pg-ledger-val" id="ctrlValLppMin">-</div>
                <div class="pg-ledger-sub" id="ctrlSubLppMin">Memuat...</div>
            </div>

            <!-- 6. LPP vs Plano Plus -->
            <div class="pg-ledger-cell" id="ctrlCardLppPlus" onclick="PG.openKontrolDetail('lpp_plus', '')" title="Lihat PLU dengan Qty Plano > Qty LPP">
                <div class="pg-ledger-label">Selisih Plano &gt; LPP (Plus)</div>
                <div class="pg-ledger-val" id="ctrlValLppPlus">-</div>
                <div class="pg-ledger-sub" id="ctrlSubLppPlus">Memuat...</div>
            </div>

            <!-- 7. Rak Plano Minus Gudang -->
            <div class="pg-ledger-cell" id="ctrlCardPlmGudang" onclick="PG.openKontrolDetail('plano_minus_gudang', '')" title="Lihat lokasi rak gudang dengan qty plano minus">
                <div class="pg-ledger-label">Rak Plano Minus Gudang</div>
                <div class="pg-ledger-val" id="ctrlValPlmGudang">-</div>
                <div class="pg-ledger-sub" id="ctrlSubPlmGudang">Memuat...</div>
            </div>

            <!-- 8. Rak Plano Minus Toko -->
            <div class="pg-ledger-cell" id="ctrlCardPlmToko" onclick="PG.openKontrolDetail('plano_minus_toko', '')" title="Lihat lokasi rak toko dengan qty plano minus">
                <div class="pg-ledger-label">Rak Plano Minus Toko</div>
                <div class="pg-ledger-val" id="ctrlValPlmToko">-</div>
                <div class="pg-ledger-sub" id="ctrlSubPlmToko">Memuat...</div>
            </div>
        </div>

        <!-- REKAP HARIAN 10 MODUL KONTROL GUDANG -->
        <section class="pg-section mb-4" id="pgKontrolRekapSection">
            <div class="pg-sec-head">
                <div>
                    <h2 class="pg-sec-title" id="ctrlRekapTitle">Rekap Harian: Realisasi SLP</h2>
                    <div class="pg-sec-sub" id="ctrlRekapSub">Ringkasan penyelesaian per tanggal dalam rentang periode terpilih</div>
                </div>
                <div class="pg-head-controls">
                    <button type="button" id="btnCtrlOpenDetail" class="pg-btn pg-btn-primary">
                        Lihat Rincian Barang
                    </button>
                    <button type="button" id="btnCtrlExportRekap" class="pg-btn pg-btn-secondary">
                        <i class="fas fa-download mr-1"></i> Unduh CSV Rekap
                    </button>
                </div>
            </div>

            <div class="pg-mod-tabbar" id="pgKontrolTabs">
                <button type="button" class="pg-mod-tab active" data-mod="slp">SLP <span class="pg-mod-cnt d-none" id="tabCnt_slp"></span></button>
                <button type="button" class="pg-mod-tab" data-mod="spb_gudang">SPB Gudang <span class="pg-mod-cnt d-none" id="tabCnt_spb_gudang"></span></button>
                <button type="button" class="pg-mod-tab" data-mod="spb_toko">SPB Toko <span class="pg-mod-cnt d-none" id="tabCnt_spb_toko"></span></button>
                <button type="button" class="pg-mod-tab" data-mod="spb_sk_cks">SPB SK CKS <span class="pg-mod-cnt d-none" id="tabCnt_spb_sk_cks"></span></button>
                <button type="button" class="pg-mod-tab" data-mod="spb_sk_noncks">SPB SK Non-CKS <span class="pg-mod-cnt d-none" id="tabCnt_spb_sk_noncks"></span></button>
                <button type="button" class="pg-mod-tab" data-mod="turun_pajang">Turun Pajang <span class="pg-mod-cnt d-none" id="tabCnt_turun_pajang"></span></button>
                <button type="button" class="pg-mod-tab" data-mod="lpp_minus">Plano &lt; LPP <span class="pg-mod-cnt d-none" id="tabCnt_lpp_minus"></span></button>
                <button type="button" class="pg-mod-tab" data-mod="lpp_plus">Plano &gt; LPP <span class="pg-mod-cnt d-none" id="tabCnt_lpp_plus"></span></button>
                <button type="button" class="pg-mod-tab" data-mod="plano_minus_gudang">Plano Minus Gudang <span class="pg-mod-cnt d-none" id="tabCnt_plano_minus_gudang"></span></button>
                <button type="button" class="pg-mod-tab" data-mod="plano_minus_toko">Plano Minus Toko <span class="pg-mod-cnt d-none" id="tabCnt_plano_minus_toko"></span></button>
            </div>

            <div class="table-responsive" id="pgKontrolRekapBody">
                <div class="pg-empty">Memuat rekap harian...</div>
            </div>
        </section>

    </div><!-- /#pgScopeKontrol -->

</div>

<!-- MODAL RINCIAN -->
<div class="modal fade" id="pgDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable pg-modal-dialog" role="document">
        <div class="modal-content pg-modal-content">
            <div class="modal-header pg-modal-hdr">
                <div>
                    <h5 class="modal-title pg-modal-title mb-0" id="pgModalTitle">Rincian</h5>
                    <div class="pg-modal-sub" id="pgModalSubtitle">-</div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="pgModalBody">
                <div class="pg-empty">Memuat data...</div>
            </div>
        </div>
    </div>
</div>
