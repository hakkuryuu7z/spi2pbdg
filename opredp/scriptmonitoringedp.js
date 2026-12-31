// State DB aktif ('prod' atau 'simulasi')
let currentDbMode = localStorage.getItem('opredp_db_mode') || 'prod';
let liveUpdateTimer = null;
let currentDetailType = '';
let currentDetailColumns = [];
let currentDetailRows = [];
let currentAllDetailRows = [];
let currentSummaryColumns = [];
let currentSummaryRows = [];
let currentModalView = 'detail'; // 'summary' (Rekap Per PB) atau 'detail' (Detail Per Item)
let activePbFilter = '';

document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const paramDb = urlParams.get('db');
    if (paramDb === 'prod' || paramDb === 'simulasi') {
        currentDbMode = paramDb;
        localStorage.setItem('opredp_db_mode', currentDbMode);
    }

    syncDbSwitcherUI();
    setupDbSwitcherEvents();
    setupClickEvents();
    setupDetailSearchEvent();

    loadAllStaticChecks();
    runLiveUpdate();
});

function withDb(url) {
    const sep = url.includes('?') ? '&' : '?';
    return `${url}${sep}db=${encodeURIComponent(currentDbMode)}`;
}

function escapeHtml(val) {
    if (val === null || val === undefined) return '';
    return String(val)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function syncDbSwitcherUI() {
    document.querySelectorAll('.db-switch-btn').forEach(btn => {
        if (btn.dataset.db === currentDbMode) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });

    const dbLabel = document.getElementById('DB_PGSQL_LABEL');
    if (dbLabel) {
        const hosts = window.OPREDP_DB_HOSTS || {};
        const hostLabel = currentDbMode === 'simulasi'
            ? (hosts.simulasi || 'SIMULASI')
            : (hosts.prod || 'PROD');
        dbLabel.textContent = 'DB PGSQL (' + hostLabel + ')';
    }
}

function setupDbSwitcherEvents() {
    document.querySelectorAll('.db-switch-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetDb = this.dataset.db;
            if (!targetDb || targetDb === currentDbMode) return;
            currentDbMode = targetDb;
            localStorage.setItem('opredp_db_mode', currentDbMode);
            syncDbSwitcherUI();
            resetCardsToLoading();
            loadAllStaticChecks();
            if (liveUpdateTimer) clearTimeout(liveUpdateTimer);
            runLiveUpdate();
        });
    });

    const refreshBtn = document.getElementById('btnRefreshAll');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            resetCardsToLoading();
            loadAllStaticChecks();
            if (liveUpdateTimer) clearTimeout(liveUpdateTimer);
            runLiveUpdate();
        });
    }
}

function resetCardsToLoading() {
    const ids = [
        'CEK_CASHBACK', 'BASEPRICE', 'STATUS_Z', 'RECORDID_ID',
        'INTRANSIT', 'INTRANSIT_BERES', 'MARGIN_MINUS',
        'BPB_DOUBLE_PO', 'PO_DOUBLE_BPB', 'MSTH_NO_MSTD', 'MSTD_NO_MSTH',
        'MSTH_TGL_DIFF', 'MSTD_TGL_DIFF', 'MEMBER_DOUBLE',
        'MEMBER_DOUBLE_SALES', 'STRUK_BEDA_MEMBER', 'STATUS_FMFLCS'
    ];
    ids.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = 'LOADING...';
            const card = el.closest('.stat-card');
            if (card) {
                card.classList.remove('card-danger', 'card-success', 'card-warning');
            }
        }
    });
    const periodEl = document.getElementById('BULANTAHUN_SEKARANG');
    if (periodEl) periodEl.textContent = 'LOADING...';
}

function loadAllStaticChecks() {
    fetchPerusahaanInfo();

    // Existing cards
    fetchCekCashback();
    fetchBaseprice();
    fetchStatusZKosong();
    fetchRecordId();
    fetchIntransitCount();
    fetchIntransitBeres();
    fetchMarginMinus();

    // New monthend cards
    fetchMonthendCount('BPB_DOUBLE_PO', 'bpb_double_po');
    fetchMonthendCount('PO_DOUBLE_BPB', 'po_double_bpb');
    fetchMonthendCount('MSTH_NO_MSTD', 'msth_no_mstd');
    fetchMonthendCount('MSTD_NO_MSTH', 'mstd_no_msth');
    fetchMonthendCount('MSTH_TGL_DIFF', 'msth_tgl_diff');
    fetchMonthendCount('MSTD_TGL_DIFF', 'mstd_tgl_diff');
    fetchMonthendCount('MEMBER_DOUBLE', 'member_double');
    fetchMonthendCount('MEMBER_DOUBLE_SALES', 'member_double_sales');
    fetchMonthendCount('STRUK_BEDA_MEMBER', 'struk_beda_member');
}

function setupClickEvents() {
    const marginCard = document.getElementById('CARD_MARGIN_MINUS');
    if (marginCard) {
        marginCard.addEventListener('click', function() {
            openModalMarginMinus();
        });
    }

    document.querySelectorAll('.stat-card[data-detail-type]').forEach(card => {
        card.addEventListener('click', function() {
            const type = this.getAttribute('data-detail-type');
            if (type) {
                openModalMonthendDetail(type);
            }
        });
    });
}

function setupDetailSearchEvent() {
    const searchInput = document.getElementById('monthendDetailSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const keyword = this.value.trim().toLowerCase();
            renderActiveModalTable(keyword);
        });
    }

    const tabRekap = document.getElementById('tabBtnRekapPb');
    const tabDetail = document.getElementById('tabBtnDetailItem');
    if (tabRekap) {
        tabRekap.addEventListener('click', function() {
            switchMonthendModalView('summary');
        });
    }
    if (tabDetail) {
        tabDetail.addEventListener('click', function() {
            switchMonthendModalView('detail');
        });
    }

    const clearPbBtn = document.getElementById('btnClearPbFilter');
    if (clearPbBtn) {
        clearPbBtn.addEventListener('click', function() {
            clearPbDrillFilter();
        });
    }
}

async function fetchPerusahaanInfo() {
    const periodEl = document.getElementById('BULANTAHUN_SEKARANG');
    const fmflcsCardVal = document.getElementById('STATUS_FMFLCS');
    const fmflcsCard = fmflcsCardVal ? fmflcsCardVal.closest('.stat-card') : null;

    try {
        const response = await fetch(withDb('opredp/api_get_perusahaan.php'));
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const result = await response.json();

        if (result.status === 'success') {
            const d = result.data;
            if (periodEl) {
                periodEl.textContent = `${d.period_label} [${d.db_label}]`;
            }

            const setText = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val;
            };

            setText('PRS_KODEIGR', d.prs_kodeigr || '-');
            setText('PRS_PERIODE_BERJALAN', `${d.prs_bulanberjalan}/${d.prs_tahunberjalan}`);
            setText('PRS_PERIODETERAKHIR', d.prs_periodeterakhir || '-');
            setText('PRS_NILAIPPN', d.prs_nilaippn ? `${d.prs_nilaippn}%` : '-');

            const fmflcsVal = (d.prs_fmflcs !== null && d.prs_fmflcs !== undefined && String(d.prs_fmflcs).trim() !== '')
                ? String(d.prs_fmflcs).trim()
                : '';

            setText('PRS_FMFLCS_BADGE', fmflcsVal !== '' ? fmflcsVal : 'NULL');

            if (fmflcsCardVal && fmflcsCard) {
                fmflcsCardVal.textContent = fmflcsVal !== '' ? fmflcsVal : 'NULL';
                fmflcsCard.classList.remove('card-danger', 'card-success', 'card-warning');
                if (fmflcsVal !== '') {
                    fmflcsCard.classList.add('card-warning');
                } else {
                    fmflcsCard.classList.add('card-success');
                }
            }
        } else {
            throw new Error(result.message || 'Gagal ambil data perusahaan');
        }
    } catch (error) {
        console.error('Error fetchPerusahaanInfo:', error);
        if (periodEl) periodEl.textContent = `ERR [${currentDbMode.toUpperCase()}]`;
        if (fmflcsCardVal && fmflcsCard) {
            fmflcsCardVal.textContent = 'Err';
            fmflcsCard.classList.add('card-danger');
        }
    }
}

async function openModalMonthendDetail(type) {
    $('#modalMonthendDetail').modal('show');
    currentDetailType = type;
    activePbFilter = '';
    currentSummaryColumns = [];
    currentSummaryRows = [];
    currentDetailColumns = [];
    currentDetailRows = [];
    currentAllDetailRows = [];
    currentModalView = 'detail';

    const titleEl = document.getElementById('monthendModalTitle');
    const subEl = document.getElementById('monthendModalSubtitle');
    const countEl = document.getElementById('monthendRowCount');
    const searchEl = document.getElementById('monthendDetailSearch');
    const tabsEl = document.getElementById('monthendViewTabs');
    const stripEl = document.getElementById('monthendSummaryStrip');
    const pbPillEl = document.getElementById('monthendPbFilterPill');
    const thead = document.querySelector('#tableMonthendDetail thead');
    const tbody = document.querySelector('#tableMonthendDetail tbody');

    if (searchEl) searchEl.value = '';
    if (tabsEl) tabsEl.classList.add('d-none');
    if (stripEl) { stripEl.classList.add('d-none'); stripEl.innerHTML = ''; }
    if (pbPillEl) pbPillEl.classList.add('d-none');
    if (titleEl) titleEl.innerHTML = '<i class="fas fa-terminal mr-2"></i> &gt;&gt; LOADING_DETAIL...';
    if (subEl) subEl.textContent = `DB: ${currentDbMode.toUpperCase()}`;
    if (countEl) countEl.textContent = 'LOADING...';
    thead.innerHTML = '';
    tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4" style="color: var(--orb-primary);">Memuat data dari PostgreSQL...</td></tr>';

    try {
        const response = await fetch(withDb(`opredp/api_monthend_check.php?type=${encodeURIComponent(type)}&mode=detail`));
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const result = await response.json();

        if (result.status !== 'success') {
            throw new Error(result.message || 'Query gagal');
        }

        const data = result.data;
        currentDetailColumns = data.columns || [];
        currentDetailRows = data.rows || [];
        currentAllDetailRows = currentDetailRows.slice();
        currentSummaryColumns = data.summary_columns || [];
        currentSummaryRows = data.summary_rows || [];

        if (titleEl) {
            titleEl.innerHTML = `<i class="fas fa-terminal mr-2"></i> &gt;&gt; ${escapeHtml(data.title)}`;
        }
        if (subEl) {
            subEl.textContent = data.subtitle || '';
        }

        const hasSummary = currentSummaryColumns.length > 0;
        if (hasSummary) {
            if (tabsEl) tabsEl.classList.remove('d-none');
            const cPb = document.getElementById('tabCountRekapPb');
            const cItem = document.getElementById('tabCountDetailItem');
            if (cPb) cPb.textContent = currentSummaryRows.length.toLocaleString('id-ID');
            if (cItem) cItem.textContent = currentAllDetailRows.length.toLocaleString('id-ID');
            renderIntransitSummaryStrip(currentSummaryRows);
            switchMonthendModalView('summary');
        } else {
            switchMonthendModalView('detail');
        }
    } catch (error) {
        console.error(error);
        if (countEl) countEl.textContent = 'ERROR';
        tbody.innerHTML = `<tr><td colspan="10" class="text-center text-danger py-4">&gt;&gt; ERROR: ${escapeHtml(error.message)}</td></tr>`;
    }
}

function renderIntransitSummaryStrip(summaryRows) {
    const stripEl = document.getElementById('monthendSummaryStrip');
    if (!stripEl) return;
    const totalPb = summaryRows.length;
    let totalPlu = 0;
    let totalIntransit = 0;
    let totalPack = 0;
    summaryRows.forEach(r => {
        totalPlu += Number(r.jml_plu || 0);
        totalIntransit += Number(r.total_qty_intransit || 0);
        totalPack += Number(r.total_qty_pack || 0);
    });
    stripEl.innerHTML = `
        <div class="edp-summary-tile">
            <div class="edp-summary-label">Total Dokumen PB</div>
            <div class="edp-summary-val" style="color: var(--orb-primary);">${totalPb.toLocaleString('id-ID')} PB</div>
        </div>
        <div class="edp-summary-tile">
            <div class="edp-summary-label">Total Baris PLU</div>
            <div class="edp-summary-val">${totalPlu.toLocaleString('id-ID')} PLU</div>
        </div>
        <div class="edp-summary-tile">
            <div class="edp-summary-label">Total Qty Intransit</div>
            <div class="edp-summary-val" style="color: var(--orb-danger);">${totalIntransit.toLocaleString('id-ID')}</div>
        </div>
        <div class="edp-summary-tile">
            <div class="edp-summary-label">Total Qty Pack</div>
            <div class="edp-summary-val" style="color: var(--orb-ok);">${totalPack.toLocaleString('id-ID')}</div>
        </div>
    `;
    stripEl.classList.remove('d-none');
}

function switchMonthendModalView(view) {
    currentModalView = (view === 'summary' && currentSummaryColumns.length > 0) ? 'summary' : 'detail';
    const tabRekap = document.getElementById('tabBtnRekapPb');
    const tabDetail = document.getElementById('tabBtnDetailItem');
    if (tabRekap) tabRekap.classList.toggle('active', currentModalView === 'summary');
    if (tabDetail) tabDetail.classList.toggle('active', currentModalView === 'detail');

    const pbPillEl = document.getElementById('monthendPbFilterPill');
    if (pbPillEl) {
        pbPillEl.classList.toggle('d-none', !(currentModalView === 'detail' && activePbFilter));
    }

    const cols = currentModalView === 'summary' ? currentSummaryColumns : currentDetailColumns;
    const thead = document.querySelector('#tableMonthendDetail thead');
    let headHtml = '<tr class="text-center">';
    cols.forEach(col => {
        headHtml += `<th class="th-group-cyan">${escapeHtml(col.label)}</th>`;
    });
    headHtml += '</tr>';
    thead.innerHTML = headHtml;

    const searchEl = document.getElementById('monthendDetailSearch');
    const keyword = searchEl ? searchEl.value.trim().toLowerCase() : '';
    renderActiveModalTable(keyword);
}

async function drillDownIntransitPb(nopb) {
    if (!nopb) return;
    activePbFilter = nopb;
    const pbTextEl = document.getElementById('monthendPbFilterText');
    const searchEl = document.getElementById('monthendDetailSearch');
    const tbody = document.querySelector('#tableMonthendDetail tbody');
    if (pbTextEl) pbTextEl.textContent = nopb;
    if (searchEl) searchEl.value = '';

    currentModalView = 'detail';
    const tabRekap = document.getElementById('tabBtnRekapPb');
    const tabDetail = document.getElementById('tabBtnDetailItem');
    const pbPillEl = document.getElementById('monthendPbFilterPill');
    if (tabRekap) tabRekap.classList.remove('active');
    if (tabDetail) tabDetail.classList.add('active');
    if (pbPillEl) pbPillEl.classList.remove('d-none');

    // Render detail table header immediately & show loader
    const thead = document.querySelector('#tableMonthendDetail thead');
    let headHtml = '<tr class="text-center">';
    currentDetailColumns.forEach(col => {
        headHtml += `<th class="th-group-cyan">${escapeHtml(col.label)}</th>`;
    });
    headHtml += '</tr>';
    thead.innerHTML = headHtml;
    tbody.innerHTML = `<tr><td colspan="${currentDetailColumns.length || 10}" class="text-center py-4" style="color: var(--orb-primary);">Memuat detail item PB ${escapeHtml(nopb)}...</td></tr>`;

    try {
        const res = await fetch(withDb(`opredp/api_monthend_check.php?type=${encodeURIComponent(currentDetailType)}&mode=detail&nopb=${encodeURIComponent(nopb)}`));
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const json = await res.json();
        if (json.status !== 'success') throw new Error(json.message || 'Gagal memuat detail PB');
        currentDetailRows = json.data.rows || [];
        renderActiveModalTable('');
    } catch (err) {
        console.error(err);
        // Fallback filter lokal bila API gagal
        currentDetailRows = currentAllDetailRows.filter(r => String(r.obi_nopb || '') === nopb);
        renderActiveModalTable('');
    }
}

function clearPbDrillFilter() {
    activePbFilter = '';
    currentDetailRows = currentAllDetailRows.slice();
    const pbPillEl = document.getElementById('monthendPbFilterPill');
    if (pbPillEl) pbPillEl.classList.add('d-none');
    const searchEl = document.getElementById('monthendDetailSearch');
    renderActiveModalTable(searchEl ? searchEl.value.trim().toLowerCase() : '');
}

function renderActiveModalTable(keyword) {
    const tbody = document.querySelector('#tableMonthendDetail tbody');
    const countEl = document.getElementById('monthendRowCount');
    const isSummary = currentModalView === 'summary';
    const cols = isSummary ? currentSummaryColumns : currentDetailColumns;
    const rows = isSummary ? currentSummaryRows : currentDetailRows;
    const colCount = cols.length || 1;
    const unitLabel = isSummary ? 'PB' : 'ROWS';

    const filtered = keyword
        ? rows.filter(row =>
            cols.some(col => {
                if (col.key === '_aksi') return false;
                const v = row[col.key];
                return v !== null && v !== undefined && String(v).toLowerCase().includes(keyword);
            })
        )
        : rows;

    if (countEl) {
        countEl.textContent = keyword
            ? `${filtered.length} / ${rows.length} ${unitLabel}`
            : `${rows.length} ${unitLabel}`;
    }

    if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${colCount}" class="text-center py-4 text-muted">Tidak ada data yang cocok (0 ${unitLabel})</td></tr>`;
        return;
    }

    let html = '';
    filtered.forEach(row => {
        const isSelisihRow = row.status_cb && row.status_cb === 'SELISIH';
        const rowCls = [
            isSelisihRow ? 'row-alert-danger' : '',
            isSummary ? 'row-pb-clickable' : ''
        ].filter(Boolean).join(' ');
        const pbAttr = isSummary ? ` data-pb="${escapeHtml(row.obi_nopb || '')}"` : '';

        html += `<tr class="${rowCls}"${pbAttr}>`;
        cols.forEach(col => {
            const rawVal = row[col.key];
            const alignClass = col.align === 'right' ? 'text-right' : (col.align === 'center' ? 'text-center' : 'text-left');
            let display = '';

            if (col.format === 'pb_drill') {
                display = `<button type="button" class="btn btn-xs btn-outline-primary btn-pb-drill" data-pb="${escapeHtml(row.obi_nopb || '')}"><i class="fas fa-eye mr-1"></i>Item</button>`;
            } else if (col.format === 'number_highlight') {
                const num = Number(rawVal || 0);
                display = `<span class="val-coral">${num.toLocaleString('id-ID')}</span>`;
            } else if (col.format === 'currency' || col.format === 'number') {
                const num = Number(rawVal || 0);
                const extraClass = (col.key === 'jml_selisih' && num !== 0) ? 'text-danger font-weight-bold' : 'val-white';
                display = `<span class="${extraClass}">${num.toLocaleString('id-ID')}</span>`;
            } else if (col.format === 'cb_badge') {
                const statusStr = String(rawVal || '');
                const badgeCls = statusStr === 'COCOK' ? 'badge-cocok' : 'badge-selisih';
                display = `<span class="badge ${badgeCls}">${escapeHtml(statusStr)}</span>`;
            } else {
                const txt = (rawVal === null || rawVal === undefined || rawVal === '') ? '-' : String(rawVal);
                display = escapeHtml(txt);
            }

            html += `<td class="${alignClass}">${display}</td>`;
        });
        html += '</tr>';
    });

    tbody.innerHTML = html;

    if (isSummary) {
        tbody.querySelectorAll('tr.row-pb-clickable').forEach(tr => {
            tr.addEventListener('click', function() {
                const pb = this.getAttribute('data-pb');
                if (pb) drillDownIntransitPb(pb);
            });
        });
    }
}

async function openModalMarginMinus() {
    $('#modalMarginMinus').modal('show');

    const tbody = document.querySelector('#tableMarginMinus tbody');
    tbody.innerHTML = '<tr><td colspan="16" class="text-center py-4" style="color: var(--orb-primary);">Memuat data Margin Minus...</td></tr>';

    try {
        const response = await fetch(withDb('opredp/api_marmin_detail.php'));
        const result = await response.json();

        if (result.status === 'success') {
            const data = result.data;
            tbody.innerHTML = '';

            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="16" class="text-center py-4 text-muted">&gt; NO ANOMALIES DETECTED (DATA EMPTY)</td></tr>';
                return;
            }

            let html = '';
            data.forEach(row => {
                const fmtNum = (val) => Number(val).toLocaleString('id-ID');
                const fmtDec = (val) => val ? parseFloat(val).toFixed(2) : '0.00';

                let div = escapeHtml(row.div);
                let plu = escapeHtml(row.plu);
                let desk = escapeHtml(row.deskripsi);
                let frac = escapeHtml(row.frac);
                let unit = escapeHtml(row.unit);
                let tag = escapeHtml(row.tag);
                let stock = fmtNum(row.lpp);
                let lcost = fmtNum(row.lcost_pcs);
                let acost = fmtNum(row.acost_pcs);
                let acost_inc = fmtNum(row.a_cost_inc);
                let hrg = fmtNum(row.hrg);
                let hrg_md = row.hrg_p ? fmtNum(row.hrg_p) : '-';

                let mgn_a = fmtDec(row.margin);
                let mgn_l = fmtDec(row.margin_lcost);
                let mgn_a_md = fmtDec(row.margin_a_md);
                let mgn_l_md = fmtDec(row.margin_l_md);

                const colorMgn = (val) => parseFloat(val) < 0 ? 'text-danger font-weight-bold' : 'text-muted';

                html += `
                    <tr>
                        <td class="text-center text-info">${div}</td>
                        <td class="text-center text-info font-weight-bold">${plu}</td>
                        <td class="text-light">${desk}</td>
                        <td class="text-center text-muted">${frac}</td>
                        <td class="text-center text-muted">${unit}</td>
                        <td class="text-center text-warning">${tag}</td>
                        <td class="text-right val-white">${stock}</td>
                        <td class="text-right text-muted">${lcost}</td>
                        <td class="text-right text-muted">${acost}</td>
                        <td class="text-right text-muted">${acost_inc}</td>
                        <td class="text-right val-white">${hrg}</td>
                        <td class="text-right val-orange">${hrg_md}</td>
                        <td class="text-right ${colorMgn(mgn_a)}">${mgn_a}%</td>
                        <td class="text-right ${colorMgn(mgn_l)}">${mgn_l}%</td>
                        <td class="text-right ${colorMgn(mgn_a_md)}">${mgn_a_md}%</td>
                        <td class="text-right ${colorMgn(mgn_l_md)}">${mgn_l_md}%</td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        } else {
            tbody.innerHTML = `<tr><td colspan="16" class="text-center text-danger">&gt;&gt; ERROR: ${escapeHtml(result.message)}</td></tr>`;
        }
    } catch (error) {
        console.error(error);
        tbody.innerHTML = '<tr><td colspan="16" class="text-center text-danger">&gt;&gt; CONNECTION FAILED</td></tr>';
    }
}

async function runLiveUpdate() {
    try {
        await Promise.all([
            fetchLockingCount(),
            fetchDbConnection()
        ]);
    } catch (error) {
        console.error("Update error:", error);
    } finally {
        liveUpdateTimer = setTimeout(runLiveUpdate, 2000);
    }
}

async function fetchMonthendCount(elementId, type) {
    const el = document.getElementById(elementId);
    if (!el) return;
    updateCard(el, `opredp/api_monthend_check.php?type=${encodeURIComponent(type)}&mode=count`);
}

async function fetchIntransitBeres() {
    const el = document.getElementById('INTRANSIT_BERES'); if (!el) return;
    updateCard(el, 'opredp/api_count_intransit_selesai.php');
}
async function fetchIntransitCount() {
    const el = document.getElementById('INTRANSIT'); if (!el) return;
    updateCard(el, 'opredp/api_count_intransit.php');
}
async function fetchRecordId() {
    const el = document.getElementById('RECORDID_ID'); if (!el) return;
    updateCard(el, 'opredp/api_count_recordid2.php');
}
async function fetchStatusZKosong() {
    const el = document.getElementById('STATUS_Z'); if (!el) return;
    updateCard(el, 'opredp/api_count_statuszkosong.php');
}
async function fetchBaseprice() {
    const el = document.getElementById('BASEPRICE'); if (!el) return;
    updateCard(el, 'opredp/api_count_baseprice.php');
}
async function fetchCekCashback() {
    const el = document.getElementById('CEK_CASHBACK'); if (!el) return;
    updateCard(el, 'opredp/api_count_cbselisih.php');
}
async function fetchLockingCount() {
    const el = document.getElementById('locking'); if (!el) return;
    updateCard(el, 'opredp/api_get_monitor.php');
}
async function fetchMarginMinus() {
    const el = document.getElementById('MARGIN_MINUS'); if (!el) return;
    updateCard(el, 'opredp/api_count_marmin.php');
}

async function updateCard(targetElement, apiUrl) {
    const cardElement = targetElement.closest('.stat-card');
    try {
        const response = await fetch(withDb(apiUrl));
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const result = await response.json();

        if (result.status === 'success') {
            const total = result.data.total;
            targetElement.textContent = total;
            cardElement.classList.remove('card-warning');
            if (total > 0) {
                cardElement.classList.remove('card-success');
                cardElement.classList.add('card-danger');
            } else {
                cardElement.classList.remove('card-danger');
                cardElement.classList.add('card-success');
            }
        } else {
            throw new Error(result.message || 'API error');
        }
    } catch (error) {
        targetElement.textContent = 'Err';
        cardElement.classList.remove('card-success', 'card-warning');
        cardElement.classList.add('card-danger');
        console.error(`Error fetching ${apiUrl}:`, error);
    }
}

async function fetchDbConnection() {
    const targetElement = document.getElementById('DB_PGSQL_STATUS');
    if (!targetElement) return;
    const cardElement = targetElement.closest('.stat-card');

    try {
        const response = await fetch(withDb('opredp/api_check_db_connection.php'));
        const result = await response.json();
        if (result.status === 'success') {
            const isConnected = result.data.connected;
            targetElement.textContent = result.data.message;
            if (isConnected) {
                cardElement.classList.remove('card-danger');
                cardElement.classList.add('card-success');
            } else {
                cardElement.classList.remove('card-success');
                cardElement.classList.add('card-danger');
            }
        }
    } catch (error) {
        targetElement.textContent = 'ERROR';
        cardElement.classList.remove('card-success');
        cardElement.classList.add('card-danger');
    }
}
