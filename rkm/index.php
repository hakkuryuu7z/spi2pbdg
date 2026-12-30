<div class="rkm-app" id="rkmGeneratorApp">

    <div class="rkm-workbench">
        <!-- PANEL KIRI: KONFIGURASI PENJADWALAN -->
        <aside class="rkm-config-panel" aria-label="Pengaturan jadwal RKM">
            <div class="rkm-panel-head">
                <div>
                    <h2 class="rkm-panel-title">Pengaturan Jadwal</h2>
                    <div class="rkm-panel-sub" id="rkmDbStatusText">Memuat daftar member cabang 2P...</div>
                </div>
                <button type="button" class="rkm-btn rkm-btn-icon" id="btnReloadMembers" onclick="RKM.loadMembers(true)" title="Muat ulang data member dari database">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>

            <div class="rkm-config-body">
                <!-- 1. Rentang Tanggal -->
                <div class="rkm-field-group">
                    <div class="rkm-label-row">
                        <label class="rkm-label" for="rkmStartDate"><span class="rkm-step-num">1</span> Rentang Tanggal RKM</label>
                        <span class="rkm-chip-count" id="rkmActiveDaysBadge">0 hari kerja</span>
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
                        <span>Lewati hari Minggu (tidak dijadwalkan)</span>
                    </label>
                </div>

                <!-- 2. Target Kunjungan Harian -->
                <div class="rkm-field-group" id="rkmGroupQuota" style="display:none">
                    <div class="rkm-label-row">
                        <label class="rkm-label" for="rkmQuotaPerDay">Target Member / PIC / Hari</label>
                        <div class="rkm-quota-presets">
                            <button type="button" class="rkm-q-chip" onclick="RKM.setQuota(10)">10</button>
                            <button type="button" class="rkm-q-chip" onclick="RKM.setQuota(12)">12</button>
                            <button type="button" class="rkm-q-chip is-active" onclick="RKM.setQuota(15)">15</button>
                            <button type="button" class="rkm-q-chip" onclick="RKM.setQuota(20)">20</button>
                        </div>
                    </div>
                    <div class="rkm-quota-input-wrap">
                        <input type="number" id="rkmQuotaPerDay" class="rkm-input rkm-input-mono" min="1" max="100" value="15">
                        <span class="rkm-quota-unit">toko / hari untuk tiap PIC</span>
                    </div>
                    <label class="rkm-check-line mt-2">
                        <input type="checkbox" id="rkmAutoRefill" checked>
                        <span>Isi penuh otomatis tanggal akhir dengan member yang jeda RKM-nya paling lama</span>
                    </label>
                </div>

                <!-- 3. Strategi Rute Wilayah -->
                <div class="rkm-field-group" id="rkmGroupRouteMode" style="display:none">
                    <label class="rkm-label" for="rkmRouteMode">Pengelompokan Wilayah &amp; Rute</label>
                    <select id="rkmRouteMode" class="rkm-select">
                        <option value="cluster_gps" selected>Cluster Kecamatan &amp; Kelurahan + Rute GPS Terdekat (Rekomendasi)</option>
                        <option value="pure_gps">Radius Koordinat GPS Terdekat (Lintas Batas Desa)</option>
                        <option value="alpha_wilayah">Urut Abjad Kecamatan &amp; Kelurahan + Rute GPS</option>
                    </select>
                    <div class="rkm-help-note">
                        Mengurutkan toko berdekatan per kelurahan &amp; kecamatan lalu menyambung titik A ke B dengan jarak koordinat terpendek.
                    </div>
                </div>

                <!-- 4. Filter & Prioritas Tipe Member -->
                <div class="rkm-field-group" id="rkmGroupTypes" style="display:none">
                    <label class="rkm-label">Cakupan Tipe Member</label>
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
                        <span>Dahulukan wilayah yang banyak member Sleeper &amp; Belum Aktivasi</span>
                    </label>
                </div>

                <!-- 5. Pemilihan PIC / Advisor -->
                <div class="rkm-field-group rkm-field-group-last">
                    <div class="rkm-label-row">
                        <label class="rkm-label mb-0"><span class="rkm-step-num">2</span> PIC / Advisor Ditugaskan</label>
                        <div class="rkm-inline-links">
                            <button type="button" class="rkm-link-btn" onclick="RKM.toggleAllPics(true)">Pilih semua</button>
                            <span class="rkm-sep-dot">&middot;</span>
                            <button type="button" class="rkm-link-btn" onclick="RKM.toggleAllPics(false)">Kosongkan</button>
                        </div>
                    </div>
                    <div class="rkm-mini-hint mb-2">Sesuaikan kolom <em>Username Advisor</em> di kanan jika username akun RKM berbeda dengan kode PIC.</div>

                    <div class="rkm-pic-list" id="rkmPicList">
                        <div class="rkm-skeleton-box">Memuat daftar PIC...</div>
                    </div>
                </div>

                <!-- 5b. Rute per PIC: titik awal / urutan kecamatan -->
                <div class="rkm-field-group" id="rkmWilayahSection" style="display:none">
                    <div class="rkm-label-row">
                        <label class="rkm-label"><i class="fas fa-map-marked-alt mr-1" style="color:var(--orb-primary)"></i> 3. Rute per PIC <span class="rkm-optional-tag">opsional</span></label>
                        <button type="button" class="rkm-link-btn" onclick="RKM.resetWilayahPerTanggal()">Reset</button>
                    </div>
                    <div class="rkm-help-note mb-2">Pilih titik awal (kecamatan/kelurahan) atau urutan kecamatan manual. Kosong = otomatis dari rute terdekat.</div>
                    <div id="rkmWilayahCalendar" class="rkm-route-list"></div>
                </div>

                <div class="rkm-setup-hint" id="rkmSetupHint">
                    <i class="fas fa-arrow-down mr-1"></i>
                    Pilih rentang tanggal dan minimal satu PIC untuk membuka pengaturan rute &amp; pratinjau.
                </div>

                <div class="rkm-generate-bar" id="rkmGenerateBar" style="display:none">
                    <button type="button" class="rkm-btn rkm-btn-primary rkm-btn-block" id="btnGenerateSchedule" onclick="RKM.generateSchedule()">
                        <i class="fas fa-magic mr-2"></i> Tampilkan Pratinjau Jadwal RKM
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
                        <h2 class="rkm-panel-title">Pratinjau Template Jadwal</h2>
                        <div class="rkm-panel-sub" id="rkmPreviewSubtitle">Pilih PIC dan rentang tanggal di kiri, lalu klik Tampilkan Pratinjau Jadwal RKM.</div>
                    </div>
                </div>
                <div class="rkm-export-actions">
                    <button type="button" class="rkm-btn rkm-btn-secondary" id="btnToggleExportOpts" onclick="RKM.toggleExportOptions()" title="Pengaturan kolom opsional template">
                        <i class="fas fa-sliders-h mr-1"></i> Kolom Template
                    </button>
                    <button type="button" class="rkm-btn rkm-btn-secondary" id="btnExportCsv" onclick="RKM.exportFile('csv')" disabled>
                        <i class="fas fa-file-csv mr-1"></i> Unduh CSV
                    </button>
                    <button type="button" class="rkm-btn rkm-btn-primary" id="btnExportXlsx" onclick="RKM.exportFile('xlsx')" disabled>
                        <i class="fas fa-file-excel mr-1"></i> Export Excel (.xlsx)
                    </button>
                </div>
            </div>

            <!-- Collapsible Export Column Settings (Default matches user's instruction: optional fields blank except Tipe Member) -->
            <div class="rkm-export-opts-drawer" id="rkmExportOptsDrawer" hidden>
                <div class="rkm-export-opts-inner">
                    <div class="rkm-export-opts-title">
                        <i class="fas fa-info-circle mr-1"></i>
                        Format Sheet <code>Template Jadwal</code> (8 kolom baku). Kolom opsional dikosongkan secara bawaan agar sistem RKM mengambil Nama Toko &amp; Koordinat otomatis dari database lokal.
                    </div>
                    <div class="rkm-export-opts-checks">
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expFillTipe" checked>
                            <span>Isi <strong>Tipe Member</strong> (Aktif / Sleeper / Belum Aktivasi)</span>
                        </label>
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expFillNamaToko">
                            <span>Isi <strong>Nama Toko</strong> (opsional)</span>
                        </label>
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expFillCabang" checked>
                            <span>Isi <strong>Cabang (2P)</strong> — selalu 2P sesuai cus_kodeigr</span>
                        </label>
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expFillKoordinat">
                            <span>Isi <strong>Latitude &amp; Longitude</strong> (opsional)</span>
                        </label>
                        <label class="rkm-check-line">
                            <input type="checkbox" id="expOnlyFilteredPic">
                            <span>Export hanya tab PIC yang sedang dibuka</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Angka Jadwal -->
            <div class="rkm-ledger-strip" id="rkmSummaryStrip">
                <div class="rkm-ledger-cell">
                    <span class="rkm-ledger-label">Total Kunjungan</span>
                    <strong class="rkm-ledger-val" id="sumTotalRows">0</strong>
                    <span class="rkm-ledger-meta" id="sumPicDaysMeta">Belum digenerate</span>
                </div>
                <div class="rkm-ledger-cell">
                    <span class="rkm-ledger-label">Member Unik</span>
                    <strong class="rkm-ledger-val" id="sumUniqueMembers">0</strong>
                    <span class="rkm-ledger-meta" id="sumRefillMeta">0 pengisian ulang</span>
                </div>
                <div class="rkm-ledger-cell">
                    <span class="rkm-ledger-label">Komposisi Member</span>
                    <div class="rkm-comp-badges" id="sumTypeBreakdown">
                        <span class="rkm-badge rkm-badge-sleeper">0 Sleeper</span>
                        <span class="rkm-badge rkm-badge-unact">0 Belum Aktif</span>
                        <span class="rkm-badge rkm-badge-aktif">0 Aktif</span>
                    </div>
                </div>
                <div class="rkm-ledger-cell">
                    <span class="rkm-ledger-label">Rata-rata Jarak Antar Toko</span>
                    <strong class="rkm-ledger-val" id="sumAvgDist">-</strong>
                    <span class="rkm-ledger-meta" id="sumClusterMeta">Estimasi garis lurus GPS</span>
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
                        <option value="ALL">Semua siklus</option>
                        <option value="PRIMARY">Siklus utama (kunjungan ke-1)</option>
                        <option value="REFILL">Pengisian ulang (jeda lama)</option>
                    </select>
                    <div class="rkm-search-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" id="fltSearch" class="rkm-input rkm-input-sm" placeholder="Cari kode, toko, kelurahan, kecamatan..." oninput="RKM.applyTableFilter()">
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
                <h3 class="rkm-empty-title">Siap menyusun jadwal RKM otomatis</h3>
                <p class="rkm-empty-desc">
                    Pilih siapa saja PIC yang bertugas, tentukan kuota member per hari (misalnya 15 atau 12 toko), dan pilih rentang tanggal. Sistem akan mengelompokkan rute per kelurahan &amp; kecamatan terdekat serta mengisi penuh kekurangan di tanggal akhir dari member yang jeda kunjungannya paling lama.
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
                                <th class="text-right" style="width:96px">Est. Jarak</th>
                                <th class="text-center" style="width:126px">Tipe Member</th>
                                <th class="text-center" style="width:132px">Siklus</th>
                                <th class="text-center" style="width:46px" title="Hapus baris dari jadwal">Aksi</th>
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
