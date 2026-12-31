<div class="rkm-app" id="rkmGeneratorApp">

    <div class="rkm-workbench">
        <!-- PANEL KIRI: KONFIGURASI PENJADWALAN -->
        <aside class="rkm-config-panel" aria-label="Pengaturan jadwal RKM">
            <div class="rkm-panel-head">
                <div>
                    <h2 class="rkm-panel-title">Pengaturan Jadwal</h2>
                    <div class="rkm-panel-sub" id="rkmDbStatusText">Memuat data member...</div>
                </div>
                <button type="button" class="rkm-btn rkm-btn-icon" id="btnReloadMembers" onclick="RKM.loadMembers(true)" title="Muat ulang data">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>

            <div class="rkm-config-body">
                <!-- 1. Rentang Tanggal -->
                <div class="rkm-field-group">
                    <div class="rkm-label-row">
                        <label class="rkm-label" for="rkmStartDate"><span class="rkm-step-num">1</span> Tanggal RKM</label>
                        <span class="rkm-chip-count" id="rkmActiveDaysBadge">0 hari</span>
                    </div>
                    <div class="rkm-date-grid">
                        <div>
                            <span class="rkm-mini-hint">Mulai</span>
                            <input type="date" id="rkmStartDate" class="rkm-input">
                        </div>
                        <div>
                            <span class="rkm-mini-hint">Selesai</span>
                            <input type="date" id="rkmEndDate" class="rkm-input">
                        </div>
                    </div>
                    <div class="rkm-preset-row mt-2">
                        <button type="button" class="rkm-preset-btn" onclick="RKM.setDatePreset('7d')">7 Hari</button>
                        <button type="button" class="rkm-preset-btn" onclick="RKM.setDatePreset('14d')">14 Hari</button>
                        <button type="button" class="rkm-preset-btn" onclick="RKM.setDatePreset('rest_month')">Sisa Bulan Ini</button>
                        <button type="button" class="rkm-preset-btn" onclick="RKM.setDatePreset('next_month')">1 Bulan Penuh</button>
                    </div>
                    <label class="rkm-check-line mt-2">
                        <input type="checkbox" id="rkmSkipSunday" checked onchange="RKM.updateDayCountBadge()">
                        <span>Lewati hari Minggu</span>
                    </label>
                </div>

                <!-- 2. Target Kunjungan Harian -->
                <div class="rkm-field-group" id="rkmGroupQuota" style="display:none">
                    <div class="rkm-label-row">
                        <label class="rkm-label" for="rkmQuotaPerDay">Member per Hari</label>
                        <div class="rkm-quota-presets">
                            <button type="button" class="rkm-q-chip" onclick="RKM.setQuota(10)">10</button>
                            <button type="button" class="rkm-q-chip" onclick="RKM.setQuota(12)">12</button>
                            <button type="button" class="rkm-q-chip is-active" onclick="RKM.setQuota(15)">15</button>
                            <button type="button" class="rkm-q-chip" onclick="RKM.setQuota(20)">20</button>
                        </div>
                    </div>
                    <div class="rkm-quota-input-wrap">
                        <input type="number" id="rkmQuotaPerDay" class="rkm-input rkm-input-mono" min="1" max="100" value="15">
                        <span class="rkm-quota-unit">member / PIC / hari</span>
                    </div>
                    <label class="rkm-check-line mt-2">
                        <input type="checkbox" id="rkmAutoRefill" checked>
                        <span>Isi otomatis sisa hari dari member yang paling lama belum dikunjungi</span>
                    </label>
                </div>

                <!-- 3. Strategi Rute Wilayah -->
                <div class="rkm-field-group" id="rkmGroupRouteMode" style="display:none">
                    <label class="rkm-label" for="rkmRouteMode">Urutan Rute</label>
                    <select id="rkmRouteMode" class="rkm-select">
                        <option value="cluster_gps" selected>Per Kecamatan &amp; Kelurahan (Terdekat)</option>
                        <option value="pure_gps">Koordinat Terdekat (Bebas Wilayah)</option>
                        <option value="alpha_wilayah">Abjad Kecamatan &amp; Kelurahan (A–Z)</option>
                    </select>
                </div>

                <!-- 4. Filter & Prioritas Tipe Member -->
                <div class="rkm-field-group" id="rkmGroupTypes" style="display:none">
                    <label class="rkm-label">Tipe Member</label>
                    <div class="rkm-type-checks">
                        <label class="rkm-type-pill">
                            <input type="checkbox" class="rkm-type-cb" value="Sleeper" checked onchange="RKM.renderPicList()">
                            <span class="rkm-dot rkm-dot-sleeper"></span>
                            <span>Sleeper</span>
                        </label>
                        <label class="rkm-type-pill">
                            <input type="checkbox" class="rkm-type-cb" value="Belum Aktivasi" checked onchange="RKM.renderPicList()">
                            <span class="rkm-dot rkm-dot-unact"></span>
                            <span>Belum Aktivasi</span>
                        </label>
                        <label class="rkm-type-pill">
                            <input type="checkbox" class="rkm-type-cb" value="Aktif" checked onchange="RKM.renderPicList()">
                            <span class="rkm-dot rkm-dot-aktif"></span>
                            <span>Aktif</span>
                        </label>
                    </div>
                    <label class="rkm-check-line mt-2">
                        <input type="checkbox" id="rkmPrioritizeSleeper">
                        <span>Prioritaskan area Sleeper &amp; Belum Aktivasi</span>
                    </label>
                </div>

                <!-- 5. Pemilihan PIC / Advisor -->
                <div class="rkm-field-group rkm-field-group-last">
                    <div class="rkm-label-row">
                        <label class="rkm-label mb-0"><span class="rkm-step-num">2</span> Pilih PIC</label>
                        <div class="rkm-inline-links">
                            <button type="button" class="rkm-link-btn" onclick="RKM.toggleAllPics(true)">Pilih semua</button>
                            <span class="rkm-sep-dot">&middot;</span>
                            <button type="button" class="rkm-link-btn" onclick="RKM.toggleAllPics(false)">Kosongkan</button>
                        </div>
                    </div>
                    <div class="rkm-mini-hint mb-2">Edit username di sebelah kanan jika berbeda dengan kode PIC.</div>

                    <div class="rkm-pic-list" id="rkmPicList">
                        <div class="rkm-skeleton-box">Memuat daftar PIC...</div>
                    </div>
                </div>

                <!-- 5b. Rute per PIC: titik awal / urutan kecamatan -->
                <div class="rkm-field-group" id="rkmWilayahSection" style="display:none">
                    <div class="rkm-label-row">
                        <label class="rkm-label"><span class="rkm-step-num">3</span> Area Awal per PIC <span class="rkm-optional-tag">opsional</span></label>
                        <button type="button" class="rkm-link-btn" onclick="RKM.resetWilayahPerTanggal()">Reset</button>
                    </div>
                    <div class="rkm-help-note mb-2">Atur kecamatan/kelurahan awal atau urutan manual. Kosongkan untuk otomatis.</div>
                    <div id="rkmWilayahCalendar" class="rkm-route-list"></div>
                </div>

                <div class="rkm-setup-hint" id="rkmSetupHint">
                    Pilih tanggal dan minimal satu PIC untuk lanjut.
                </div>

                <div class="rkm-generate-bar" id="rkmGenerateBar" style="display:none">
                    <button type="button" class="rkm-btn rkm-btn-primary rkm-btn-block" id="btnGenerateSchedule" onclick="RKM.generateSchedule()">
                        <i class="fas fa-calendar-check mr-2"></i> Buat Jadwal
                    </button>
                </div>
            </div>
        </aside>

        <!-- PANEL KANAN: PRATINJAU & EXPORT TEMPLATE -->
        <section class="rkm-preview-panel" id="rkmPreviewPanel" style="display:none" aria-label="Pratinjau dan export jadwal RKM">
            <!-- Header & Export Actions -->
            <div class="rkm-panel-head rkm-preview-head">
                <div class="rkm-preview-title-wrap">
                    <button type="button" class="rkm-btn rkm-btn-secondary rkm-back-btn" id="btnBackToSettings" onclick="RKM.backToSettings()" title="Kembali ke pengaturan jadwal">
                        <i class="fas fa-arrow-left mr-1"></i> Pengaturan
                    </button>
                    <div>
                        <h2 class="rkm-panel-title">Hasil Jadwal RKM</h2>
                        <div class="rkm-panel-sub" id="rkmPreviewSubtitle">Atur tanggal dan PIC terlebih dahulu.</div>
                    </div>
                </div>
                <div class="rkm-export-actions">
                    <button type="button" class="rkm-btn rkm-btn-secondary" id="btnToggleExportOpts" onclick="RKM.toggleExportOptions()" title="Atur kolom opsional">
                        <i class="fas fa-sliders-h mr-1"></i> Opsi Kolom
                    </button>
                    <button type="button" class="rkm-btn rkm-btn-secondary" id="btnExportCsv" onclick="RKM.exportFile('csv')" disabled>
                        <i class="fas fa-file-csv mr-1"></i> Export CSV
                    </button>
                    <button type="button" class="rkm-btn rkm-btn-primary" id="btnExportXlsx" onclick="RKM.exportFile('xlsx')" disabled>
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </button>
                </div>
            </div>

            <!-- Collapsible Export Column Settings -->
            <div class="rkm-export-opts-drawer" id="rkmExportOptsDrawer" hidden>
                <div class="rkm-export-opts-inner">
                    <div class="rkm-export-opts-title">
                        Sheet <code>Template Jadwal</code> (8 kolom). Kolom opsional default kosong.
                    </div>
                    <div class="rkm-export-opts-checks">
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expFillTipe" checked>
                            <span>Tipe Member</span>
                        </label>
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expFillNamaToko">
                            <span>Nama Toko</span>
                        </label>
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expFillCabang" checked>
                            <span>Cabang (2P)</span>
                        </label>
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expFillKoordinat">
                            <span>Latitude &amp; Longitude</span>
                        </label>
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expOnlyFilteredPic">
                            <span>Hanya PIC yang sedang dibuka</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Angka Jadwal -->
            <div class="rkm-ledger-strip" id="rkmSummaryStrip">
                <div class="rkm-ledger-cell">
                    <span class="rkm-ledger-label">Total Jadwal</span>
                    <strong class="rkm-ledger-val" id="sumTotalRows">0</strong>
                    <span class="rkm-ledger-meta" id="sumPicDaysMeta">-</span>
                </div>
                <div class="rkm-ledger-cell">
                    <span class="rkm-ledger-label">Member Unik</span>
                    <strong class="rkm-ledger-val" id="sumUniqueMembers">0</strong>
                    <span class="rkm-ledger-meta" id="sumRefillMeta">0 ulang</span>
                </div>
                <div class="rkm-ledger-cell">
                    <span class="rkm-ledger-label">Status Member</span>
                    <div class="rkm-comp-badges" id="sumTypeBreakdown">
                        <span class="rkm-badge rkm-badge-sleeper">0 Sleeper</span>
                        <span class="rkm-badge rkm-badge-unact">0 Belum Aktif</span>
                        <span class="rkm-badge rkm-badge-aktif">0 Aktif</span>
                    </div>
                </div>
                <div class="rkm-ledger-cell">
                    <span class="rkm-ledger-label">Rata-rata Jarak</span>
                    <strong class="rkm-ledger-val" id="sumAvgDist">-</strong>
                    <span class="rkm-ledger-meta" id="sumClusterMeta">Antar titik toko</span>
                </div>
            </div>

            <!-- Tab Filter Per PIC + Filter Bar -->
            <div class="rkm-filter-bar" id="rkmFilterBar" hidden>
                <div class="rkm-pic-tabs" id="rkmPicTabs" role="tablist"></div>

                <div class="rkm-table-filters">
                    <select id="fltDate" class="rkm-select rkm-select-sm" onchange="RKM.applyTableFilter()">
                        <option value="ALL">Semua tanggal</option>
                    </select>
                    <select id="fltTipe" class="rkm-select rkm-select-sm" onchange="RKM.applyTableFilter()">
                        <option value="ALL">Semua tipe</option>
                        <option value="Sleeper">Sleeper</option>
                        <option value="Belum Aktivasi">Belum Aktivasi</option>
                        <option value="Aktif">Aktif</option>
                    </select>
                    <select id="fltCycle" class="rkm-select rkm-select-sm" onchange="RKM.applyTableFilter()">
                        <option value="ALL">Semua kunjungan</option>
                        <option value="PRIMARY">Kunjungan ke-1</option>
                        <option value="REFILL">Kunjungan ulang</option>
                    </select>
                    <div class="rkm-search-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" id="fltSearch" class="rkm-input rkm-input-sm" placeholder="Cari kode, nama toko, kelurahan..." oninput="RKM.applyTableFilter()">
                    </div>
                </div>
            </div>

            <!-- View Tabs: Tabel vs Peta -->
            <div class="rkm-view-tabs" id="rkmViewTabs" style="display:none">
                <button type="button" class="rkm-view-tab is-active" data-view="table" onclick="RKM.switchView('table')"><i class="fas fa-table mr-1"></i> Tabel Jadwal</button>
                <button type="button" class="rkm-view-tab" data-view="map" onclick="RKM.switchView('map')"><i class="fas fa-map mr-1"></i> Peta Rute</button>
                <span class="rkm-view-hint" id="rkmMapHint"></span>
            </div>
            <div id="rkmMapContainer" hidden>
                <div id="rkmLeafletMap" class="rkm-leaflet-map"></div>
                <div class="rkm-map-legend" id="rkmMapLegend"></div>
            </div>

            <!-- Empty State / Table Container -->
            <div id="rkmEmptyState" class="rkm-empty-state">
                <div class="rkm-empty-icon">
                    <i class="fas fa-route"></i>
                </div>
                <h3 class="rkm-empty-title">Belum ada jadwal</h3>
                <p class="rkm-empty-desc">
                    Pilih tanggal dan PIC, lalu klik Buat Jadwal.
                </p>
            </div>

            <div id="rkmTableContainer" hidden>
                <div class="table-responsive rkm-table-scroll">
                    <table class="table rkm-table mb-0" id="rkmPreviewTable">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:46px">No</th>
                                <th style="width:128px">Tanggal</th>
                                <th style="width:115px">Advisor</th>
                                <th class="text-center" style="width:66px">Urut</th>
                                <th style="width:98px">Kode</th>
                                <th>Nama Toko</th>
                                <th>Kelurahan &amp; Kecamatan</th>
                                <th class="text-right" style="width:96px">Jarak</th>
                                <th class="text-center" style="width:126px">Tipe Member</th>
                                <th class="text-center" style="width:132px">Kunjungan</th>
                                <th class="text-center" style="width:46px" title="Hapus baris">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="rkmPreviewBody"></tbody>
                    </table>
                </div>

                <div class="rkm-table-footer">
                    <div class="rkm-page-info" id="rkmPageInfo">Menampilkan 0 jadwal</div>
                    <div class="rkm-pagination" id="rkmPagination"></div>
                </div>
            </div>
        </section>
    </div>

</div>
