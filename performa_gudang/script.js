/**
 * Performa Gudang — SPI BDG 2P
 */
(function () {
    'use strict';

    const state = {
        t1: '',
        t2: '',
        jenis: 'all',        // 'all' | 'amb' | 'cod'
        role: 'all',         // 'all' | 'picker' | 'packer'
        chartDim: 'hourly',  // 'hourly' | 'daily'
        chartMetric: 'pb',   // 'pb' | 'item'
        matrixView: 'hourly',// 'hourly' | 'daily'
        matrixMode: 'all',   // 'all' | 'pick' | 'pack'
        data: null,
        kontrol: null,
        scope: 'all',        // 'all' | 'pb' | 'kontrol'
        kontrolMod: 'slp',
        kontrolModalRows: [],
        kontrolModalMod: '',
        kontrolModalFilter: 'ALL',
        kontrolModalSearch: '',
        chart: null,
        dtUsers: null,
        refreshTimer: null,
        modalUser: '__ALL__'
    };

    const KONTROL_META = {
        slp:                { title: 'Realisasi SLP (Putaway Rak)',         sub: 'Penyelesaian penempatan barang ke lokasi rak penyimpanan per tanggal', kind: 'slp',   snapshot: false },
        spb_gudang:         { title: 'SPB Gudang (Rak D & G)',              sub: 'Penurunan barang cadangan untuk area rak gudang D dan G per tanggal',  kind: 'spb',   snapshot: false },
        spb_toko:           { title: 'SPB Area Toko (Reguler)',             sub: 'Penurunan barang untuk rak display area toko per tanggal',              kind: 'spb',   snapshot: false },
        spb_sk_cks:         { title: 'SPB SK Toko CKS',                     sub: 'Penurunan barang asal lokasi S.C / S.K per tanggal',                    kind: 'spb',   snapshot: false },
        spb_sk_noncks:      { title: 'SPB SK Toko Non-CKS',                 sub: 'Penurunan barang asal lokasi C non-CKS per tanggal',                    kind: 'spb',   snapshot: false },
        turun_pajang:       { title: 'Antrean Turun Pajang (STP)',          sub: 'Penyelesaian daftar barang turun pajang per tanggal',                   kind: 'stp',   snapshot: false },
        lpp_minus:          { title: 'Selisih Plano < LPP (Minus)',         sub: 'Jumlah PLU dengan total qty planogram lebih kecil dari stok LPP',       kind: 'lvp',   snapshot: true  },
        lpp_plus:           { title: 'Selisih Plano > LPP (Plus)',          sub: 'Jumlah PLU dengan total qty planogram lebih besar dari stok LPP',       kind: 'lvp',   snapshot: true  },
        plano_minus_gudang: { title: 'Rak Plano Minus Gudang',              sub: 'Jumlah titik lokasi rak gudang dengan saldo qty plano negatif (non-divisi 4)', kind: 'plm', snapshot: true },
        plano_minus_toko:   { title: 'Rak Plano Minus Toko',                sub: 'Jumlah titik lokasi rak toko dengan saldo qty plano negatif (non-divisi 4)',   kind: 'plm', snapshot: true },
        spb_all_toko:       { title: 'SPB Area Toko & SK (Gabungan)',       sub: 'Seluruh SPB area toko reguler, SK CKS, dan SK Non-CKS',                 kind: 'spb',   snapshot: false }
    };

    /* ── HELPERS ── */
    function esc(v) {
        return String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fmtNum(v) {
        return Number(v || 0).toLocaleString('id-ID');
    }

    function fmtPct(v, digits) {
        const d = (typeof digits === 'number') ? digits : 1;
        return Number(v || 0).toLocaleString('id-ID', {
            minimumFractionDigits: d,
            maximumFractionDigits: d
        }) + '%';
    }

    function fmtRp(v) {
        return 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID');
    }

    function fmtDur(sec) {
        const s = Math.round(Number(sec || 0));
        if (s <= 0) return '-';
        if (s < 60) return s + ' dtk';
        const m = Math.floor(s / 60);
        const rem = s % 60;
        if (m >= 60) {
            const h = Math.floor(m / 60);
            return `${h}j ${m % 60}m`;
        }
        return rem > 0 ? `${m}m ${rem}d` : `${m} mnt`;
    }

    function slText(pct) {
        const v = Number(pct ?? 100);
        const cls = v >= 98 ? 'pg-sl-ok' : (v >= 90 ? 'pg-sl-mid' : 'pg-sl-low');
        return `<span class="${cls}">${fmtPct(v, 1)}</span>`;
    }

    function jenisLabel(j) {
        if (j === 'amb') return 'Ambil SPI';
        if (j === 'cod') return 'COD';
        return 'Semua pengiriman';
    }

    function modeLabel(m) {
        if (m === 'pick') return 'Picking';
        if (m === 'pack') return 'Packing';
        return 'Pick & Pack';
    }

    /* ── INITIALIZATION ── */
    $(document).ready(function () {
        const app = document.getElementById('pgWarehouseApp');
        if (!app) return;

        state.t1 = app.dataset.t1 || app.dataset.today;
        state.t2 = app.dataset.t2 || app.dataset.today;

        bindEvents();
        syncPresetButtons();
        loadDashboard(false);
        setAutoRefresh($('#pgAutoRefresh').val());
    });

    function bindEvents() {
        $('#pgDateForm').on('submit', function (e) {
            e.preventDefault();
            state.t1 = $('#pgTgl1').val() || state.t1;
            state.t2 = $('#pgTgl2').val() || state.t2;
            if (state.t1 > state.t2) {
                const tmp = state.t1;
                state.t1 = state.t2;
                state.t2 = tmp;
                $('#pgTgl1').val(state.t1);
                $('#pgTgl2').val(state.t2);
            }
            applyDateChange();
        });

        $('#pgPresetGroup').on('click', '.pg-preset-btn', function () {
            state.t1 = this.dataset.t1;
            state.t2 = this.dataset.t2;
            $('#pgTgl1').val(state.t1);
            $('#pgTgl2').val(state.t2);
            applyDateChange();
        });

        $('#pgGlobalJenis').on('click', '.pg-switch-btn', function () {
            $('#pgGlobalJenis .pg-switch-btn').removeClass('active');
            $(this).addClass('active');
            state.jenis = this.dataset.jenis;
            $('#pgJenisActiveLabel').text(jenisLabel(state.jenis));
            renderAll();
        });

        $('#pgBtnRefresh').on('click', function () {
            loadDashboard(true);
        });

        $('#pgAutoRefresh').on('change', function () {
            setAutoRefresh(this.value);
        });

        $('#pgChartDimGrp').on('click', '.pg-switch-btn', function () {
            $('#pgChartDimGrp .pg-switch-btn').removeClass('active');
            $(this).addClass('active');
            state.chartDim = this.dataset.dim;
            renderTrendChart();
        });

        $('#pgChartMetricGrp').on('click', '.pg-switch-btn', function () {
            $('#pgChartMetricGrp .pg-switch-btn').removeClass('active');
            $(this).addClass('active');
            state.chartMetric = this.dataset.metric;
            renderTrendChart();
        });

        $('#pgSideTabGrp').on('click', '.pg-switch-btn', function () {
            $('#pgSideTabGrp .pg-switch-btn').removeClass('active');
            $(this).addClass('active');
            const pane = this.dataset.pane;
            $('#sideProgress, #sideTopItems').addClass('d-none');
            $('#' + pane).removeClass('d-none');
        });

        $('#pgMatrixViewGrp').on('click', '.pg-switch-btn', function () {
            $('#pgMatrixViewGrp .pg-switch-btn').removeClass('active');
            $(this).addClass('active');
            state.matrixView = this.dataset.view;
            renderHeatmapMatrix();
        });

        $('#pgMatrixModeGrp').on('click', '.pg-switch-btn', function () {
            $('#pgMatrixModeGrp .pg-switch-btn').removeClass('active');
            $(this).addClass('active');
            state.matrixMode = this.dataset.mode;
            renderHeatmapMatrix();
        });

        $('#pgRoleFilterGrp').on('click', '.pg-switch-btn', function () {
            $('#pgRoleFilterGrp .pg-switch-btn').removeClass('active');
            $(this).addClass('active');
            state.role = this.dataset.role;
            renderUsersTable();
        });

        $('#pgBtnExportCsv').on('click', exportUsersCsv);

        $('#pgScopeTabs').on('click', '.pg-scope-tab', function () {
            $('#pgScopeTabs .pg-scope-tab').removeClass('active');
            $(this).addClass('active');
            state.scope = this.dataset.scope;
            if (state.scope === 'pb') {
                $('#pgScopePb').removeClass('d-none');
                $('#pgScopeKontrol').addClass('d-none');
                $('#pgGlobalJenis').removeClass('d-none');
            } else if (state.scope === 'kontrol') {
                $('#pgScopePb').addClass('d-none');
                $('#pgScopeKontrol').removeClass('d-none');
                $('#pgGlobalJenis').addClass('d-none');
            } else {
                $('#pgScopePb, #pgScopeKontrol, #pgGlobalJenis').removeClass('d-none');
            }
            if (state.scope !== 'kontrol' && state.data) {
                renderTrendChart();
            }
        });

        $('#pgKontrolTabs').on('click', '.pg-mod-tab', function () {
            $('#pgKontrolTabs .pg-mod-tab').removeClass('active');
            $(this).addClass('active');
            state.kontrolMod = this.dataset.mod;
            renderKontrolRekap();
        });

        $('#btnCtrlOpenDetail').on('click', function () {
            openKontrolDetail(state.kontrolMod, '');
        });

        $('#btnCtrlExportRekap').on('click', exportKontrolRekapCsv);
    }

    function applyDateChange() {
        const u = new URL(window.location.href);
        u.searchParams.set('tanggal1', state.t1);
        u.searchParams.set('tanggal2', state.t2);
        window.history.replaceState({}, '', u.toString());
        syncPresetButtons();
        loadDashboard(false);
    }

    function syncPresetButtons() {
        $('#pgPresetGroup .pg-preset-btn').each(function () {
            const match = (this.dataset.t1 === state.t1 && this.dataset.t2 === state.t2);
            $(this).toggleClass('active', match);
        });
    }

    function setAutoRefresh(secVal) {
        if (state.refreshTimer) clearInterval(state.refreshTimer);
        const sec = parseInt(secVal || '0', 10);
        if (sec > 0) {
            state.refreshTimer = setInterval(function () {
                loadDashboard(false);
            }, sec * 1000);
        }
    }

    /* ── FETCH DASHBOARD DATA ── */
    async function loadDashboard(nocache) {
        const ico = $('#pgIcoRefresh');
        ico.addClass('fa-spin');
        try {
            const nc = nocache ? '1' : '0';
            const urlPb = `performa_gudang/api_dashboard.php?tanggal1=${encodeURIComponent(state.t1)}&tanggal2=${encodeURIComponent(state.t2)}&nocache=${nc}`;
            const urlCtrl = `performa_gudang/api_kontrol.php?action=summary&tanggal1=${encodeURIComponent(state.t1)}&tanggal2=${encodeURIComponent(state.t2)}&nocache=${nc}`;

            const [resPb, resCtrl] = await Promise.all([
                fetch(urlPb).then(r => r.json()).catch(e => ({ ok: false, error: e.message })),
                fetch(urlCtrl).then(r => r.json()).catch(e => ({ ok: false, error: e.message }))
            ]);

            if (resPb && resPb.ok) {
                state.data = resPb;
                $('#pgPeriodeActive').text(resPb.periode_label);
                $('#pgUpdatedLabel').text('Data ' + resPb.updated_at);
                renderAll();
            } else {
                console.error('Gagal memuat data PB:', resPb && resPb.error);
                $('#pgUpdatedLabel').text('Gagal memuat');
            }

            if (resCtrl && resCtrl.ok) {
                state.kontrol = resCtrl;
                renderKontrolAll();
            } else {
                console.error('Gagal memuat kontrol gudang:', resCtrl && resCtrl.error);
            }
        } catch (err) {
            console.error('Koneksi gagal saat memuat performa gudang:', err);
            $('#pgUpdatedLabel').text('Koneksi terputus');
        } finally {
            ico.removeClass('fa-spin');
        }
    }

    function renderAll() {
        if (!state.data) return;
        renderKpis();
        renderPipeline();
        renderTrendChart();
        renderSidePanels();
        renderHeatmapMatrix();
        renderUsersTable();
    }

    /* ── 1. RENDER LEDGER SUMMARY ── */
    function renderKpis() {
        const k = state.data.kpi;
        const j = state.jenis;

        const sendHh  = k.scan_hh[j] || 0;
        const siap    = k.siap_hh[j] || 0;
        const sedang  = k.sedang[j] || 0;
        const antrean = siap + sedang;
        const selPick = k.selesai_pick[j] || 0;
        const selPack = k.pb_packed[j] || 0;
        const itmPick = k.item_picked[j] || 0;
        const itmPack = k.item_packed[j] || 0;
        const qtyOrd  = k.qty_ord[j] || 0;
        const qtyReal = k.qty_real[j] || 0;
        const kurang  = k.plu_kurang[j] || 0;
        const slPct   = qtyOrd > 0 ? (qtyReal / qtyOrd * 100) : 100;

        $('#kpiSendHh').text(fmtNum(sendHh) + ' PB');
        if (j === 'all') {
            $('#kpiSendHhSub').text(`SPI ${fmtNum(k.scan_hh.amb)} / COD ${fmtNum(k.scan_hh.cod)}`);
        } else {
            const share = (k.scan_hh.all > 0) ? (sendHh / k.scan_hh.all * 100) : 0;
            $('#kpiSendHhSub').text(`${fmtPct(share, 1)} dari ${fmtNum(k.scan_hh.all)} PB`);
        }

        $('#kpiAntrean').text(fmtNum(antrean) + ' PB');
        $('#kpiSiapSub').text('Belum pick: ' + fmtNum(siap));
        $('#kpiSedangSub').text('Jalan: ' + fmtNum(sedang));

        const pickRate = sendHh > 0 ? Math.min(100, (selPick / sendHh * 100)) : (selPick > 0 ? 100 : 0);
        $('#kpiSelesaiPick').text(fmtNum(selPick) + ' PB');
        $('#kpiItemPickedSub').text(fmtNum(itmPick) + ' baris');
        $('#kpiPickRateSub').text(fmtPct(pickRate, 1));

        const basePack = (k.pb_picked[j] || selPick);
        const packRate = basePack > 0 ? Math.min(100, (selPack / basePack * 100)) : 0;
        $('#kpiSelesaiPack').text(fmtNum(selPack) + ' PB');
        $('#kpiItemPackedSub').text(fmtNum(itmPack) + ' baris');
        $('#kpiPackRateSub').text(fmtPct(packRate, 1));

        $('#kpiSlPct').text(fmtPct(slPct, 2));
        const slCard = $('#kpiCardSl');
        slCard.toggleClass('has-shortage', kurang > 0);

        const krgEl = $('#kpiPluKurangSub');
        if (kurang > 0) {
            krgEl.html(`<span class="pg-sl-low">${fmtNum(kurang)} PLU kurang</span>`);
        } else {
            krgEl.text('Lengkap, tanpa selisih');
        }

        const users = getFilteredUsers('all');
        const pickerCnt = k.picker_cnt[j] || 0;
        const packerCnt = k.packer_cnt[j] || 0;
        $('#kpiPersonilTotal').text(fmtNum(users.length) + ' orang');
        $('#kpiPersonilSplitSub').text(`${pickerCnt} picker, ${packerCnt} packer`);
    }

    /* ── 2. RENDER POSISI DOKUMEN PB ── */
    function renderPipeline() {
        const pipe = state.data.pipeline || {};
        const stages = [
            { key: 'NULL', step: 'Siap Send HH',   queue: true },
            { key: '1',    step: 'Proses Pick',    queue: true },
            { key: '2',    step: 'Proses Pack',    queue: true },
            { key: '3_4',  step: 'Draft & Bayar',  queue: true },
            { key: '5',    step: 'Siap Struk',     queue: true },
            { key: '6',    step: 'Selesai Struk',  queue: false }
        ];

        let maxQueueVal = 0;
        stages.forEach(s => {
            if (!s.queue) return;
            const st = pipe[s.key] || { amb: 0, cod: 0 };
            const v = state.jenis === 'amb' ? st.amb : (state.jenis === 'cod' ? st.cod : (st.amb + st.cod));
            if (v > maxQueueVal) maxQueueVal = v;
        });

        let html = '';
        stages.forEach(s => {
            const st = pipe[s.key] || { amb: 0, cod: 0 };
            const amb = st.amb || 0;
            const cod = st.cod || 0;
            const total = amb + cod;
            const displayVal = state.jenis === 'amb' ? amb : (state.jenis === 'cod' ? cod : total);
            const ambPct = total > 0 ? (amb / total * 100).toFixed(1) : 0;
            const codPct = total > 0 ? (cod / total * 100).toFixed(1) : 0;
            const isBacklog = s.queue && maxQueueVal >= 5 && displayVal === maxQueueVal;

            html += `
                <div class="pg-flow-step ${isBacklog ? 'is-backlog' : ''}"
                     onclick="PG.openStatusModal('${s.key}', '${state.jenis}', '${esc(s.step)}')">
                    <div class="pg-flow-top">
                        <span class="pg-flow-name">${esc(s.step)}</span>
                        ${isBacklog ? '<span class="pg-backlog-flag">Menumpuk</span>' : ''}
                    </div>
                    <div class="pg-flow-num-row">
                        <span class="pg-flow-num">${fmtNum(displayVal)}</span>
                        <span class="pg-flow-unit">PB</span>
                    </div>
                    <div class="pg-flow-bar">
                        <div class="pg-flow-bar-amb" style="width:${ambPct}%"></div>
                        <div class="pg-flow-bar-cod" style="width:${codPct}%"></div>
                    </div>
                    <div class="pg-flow-splits">
                        <button type="button" class="pg-split-link"
                                onclick="event.stopPropagation(); PG.openStatusModal('${s.key}', 'amb', '${esc(s.step)}')">
                            SPI <strong>${fmtNum(amb)}</strong>
                        </button>
                        <button type="button" class="pg-split-link"
                                onclick="event.stopPropagation(); PG.openStatusModal('${s.key}', 'cod', '${esc(s.step)}')">
                            COD <strong>${fmtNum(cod)}</strong>
                        </button>
                    </div>
                </div>
            `;
        });
        $('#pgPipelineGrid').html(html);
    }

    /* ── 3. RENDER OUTPUT CHART ── */
    function renderTrendChart() {
        const isHourly = (state.chartDim === 'hourly');
        const series = isHourly ? (state.data.hourly.series || []) : (state.data.daily.series || []);
        const j = state.jenis;
        const isPb = (state.chartMetric === 'pb');
        const unitLbl = isPb ? 'PB' : 'baris';

        $('#pgTrendSubtitle').text(
            isHourly
                ? `Penyelesaian ${unitLbl} per jam (${jenisLabel(j)})`
                : `Penyelesaian ${unitLbl} per hari (${jenisLabel(j)})`
        );

        const labels = series.map(r => r.label);
        const pickVals = series.map(r => {
            if (isPb) return Number(r[`pick_pb_${j}`] || 0);
            return Number(r[`pick_item_${j}`] ?? r.pick_item_all ?? 0);
        });
        const packVals = series.map(r => {
            if (isPb) return Number(r[`pack_pb_${j}`] || 0);
            return Number(r[`pack_item_${j}`] ?? r.pack_item_all ?? 0);
        });

        let maxPick = 0, maxPickLbl = '-', sumPick = 0;
        let maxPack = 0, maxPackLbl = '-';
        labels.forEach((lbl, idx) => {
            sumPick += pickVals[idx];
            if (pickVals[idx] > maxPick) { maxPick = pickVals[idx]; maxPickLbl = lbl; }
            if (packVals[idx] > maxPack) { maxPack = packVals[idx]; maxPackLbl = lbl; }
        });

        const peakPrefix = isHourly ? 'Tertinggi' : 'Hari tertinggi';
        const avgNum = labels.length > 0 ? (sumPick / labels.length) : 0;
        $('#pgChartHighlights').html(`
            <span>${peakPrefix} pick: <strong>${maxPick > 0 ? `${fmtNum(maxPick)} ${unitLbl} (${esc(maxPickLbl)})` : '-'}</strong></span>
            <span>${peakPrefix} pack: <strong>${maxPack > 0 ? `${fmtNum(maxPack)} ${unitLbl} (${esc(maxPackLbl)})` : '-'}</strong></span>
            <span>Rata-rata pick: <strong>${avgNum.toLocaleString('id-ID', { maximumFractionDigits: 1 })} ${unitLbl}/${isHourly ? 'jam' : 'hari'}</strong></span>
        `);

        const canvas = document.getElementById('pgTrendChart');
        if (!canvas) return;
        if (state.chart) state.chart.destroy();

        state.chart = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: `Picking (${unitLbl})`,
                        data: pickVals,
                        backgroundColor: 'rgba(56, 152, 236, 0.85)',
                        borderColor: '#3898ec',
                        borderWidth: 1,
                        hoverBackgroundColor: '#58a6ff'
                    },
                    {
                        label: `Packing (${unitLbl})`,
                        data: packVals,
                        backgroundColor: 'rgba(217, 155, 56, 0.85)',
                        borderColor: '#d99b38',
                        borderWidth: 1,
                        hoverBackgroundColor: '#e6b45c'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        fontColor: '#9aa2ad',
                        fontFamily: "'Plus Jakarta Sans', sans-serif",
                        boxWidth: 12,
                        fontSize: 12
                    }
                },
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: '#1f2429',
                    borderColor: '#383f47',
                    borderWidth: 1,
                    titleFontColor: '#eceff4',
                    bodyFontColor: '#eceff4',
                    cornerRadius: 4,
                    callbacks: {
                        label: function (item, data) {
                            const dsLbl = data.datasets[item.datasetIndex].label || '';
                            return ` ${dsLbl}: ${fmtNum(item.yLabel)}`;
                        }
                    }
                },
                scales: {
                    xAxes: [{
                        gridLines: { color: 'rgba(255, 255, 255, 0.04)', zeroLineColor: 'rgba(255, 255, 255, 0.08)' },
                        ticks: { fontColor: '#9aa2ad', fontSize: 11 }
                    }],
                    yAxes: [{
                        gridLines: { color: 'rgba(255, 255, 255, 0.06)', zeroLineColor: 'rgba(255, 255, 255, 0.1)' },
                        ticks: {
                            fontColor: '#9aa2ad',
                            fontSize: 11,
                            beginAtZero: true,
                            precision: 0,
                            callback: function (v) { return fmtNum(v); }
                        }
                    }]
                }
            }
        });
    }

    /* ── 4. RENDER SIDE LISTS ── */
    function renderSidePanels() {
        const j = state.jenis;
        const rawProg = state.data.progress || [];
        const progRows = rawProg.map(p => {
            const total = j === 'amb' ? Number(p.amb_total_item || 0) : (j === 'cod' ? Number(p.cod_total_item || 0) : Number(p.total_item || 0));
            const done  = j === 'amb' ? Number(p.amb_item_done || 0)  : (j === 'cod' ? Number(p.cod_item_done || 0)  : Number(p.item_done || 0));
            const pb    = j === 'amb' ? Number(p.amb_pb || 0)         : (j === 'cod' ? Number(p.cod_pb || 0)         : Number(p.total_pb || 0));
            const pct   = total > 0 ? (done / total * 100) : 0;
            return { picker: p.picker, total, done, sisa: Math.max(0, total - done), pb, pct };
        }).filter(p => p.total > 0).sort((a, b) => b.done - a.done);

        $('#cntSideProgress').text(progRows.length);

        if (!progRows.length) {
            $('#sideProgress').html('<div class="pg-empty">Belum ada proses picking pada filter ini.</div>');
        } else {
            let pHtml = '';
            progRows.forEach(p => {
                const barClr = p.sisa === 0 ? '#3fb950' : '#3898ec';
                pHtml += `
                    <div class="pg-list-row">
                        <div class="pg-list-head">
                            <button type="button" class="pg-staff-link" onclick="PG.openUserModal('${esc(p.picker)}')">
                                ${esc(p.picker)}
                            </button>
                            <span>
                                <strong>${fmtNum(p.done)}</strong><span class="text-muted">/${fmtNum(p.total)} baris</span>
                                <span class="text-muted ml-1">(${fmtNum(p.pb)} PB)</span>
                            </span>
                        </div>
                        <div class="pg-bar-track">
                            <div class="pg-bar-fill" style="width:${Math.min(100, p.pct).toFixed(1)}%;background:${barClr}"></div>
                        </div>
                        <div class="pg-list-meta">
                            <span>${fmtPct(p.pct, 0)} selesai</span>
                            <span>${p.sisa > 0 ? 'Sisa ' + fmtNum(p.sisa) + ' baris' : 'Tuntas'}</span>
                        </div>
                    </div>
                `;
            });
            $('#sideProgress').html(pHtml);
        }

        const topItems = (state.data.top_items || []).map(it => {
            const cnt = j === 'amb' ? Number(it.picking_amb || 0) : (j === 'cod' ? Number(it.picking_cod || 0) : Number(it.picking || 0));
            return { ...it, cnt };
        }).filter(it => it.cnt > 0).sort((a, b) => b.cnt - a.cnt);

        if (!topItems.length) {
            $('#sideTopItems').html('<div class="pg-empty">Belum ada barang di-pick pada periode ini.</div>');
        } else {
            const maxCnt = topItems[0].cnt || 1;
            let tHtml = '';
            topItems.forEach((it, idx) => {
                const w = Math.max(6, (it.cnt / maxCnt * 100)).toFixed(0);
                tHtml += `
                    <div class="pg-list-row">
                        <div class="pg-list-head">
                            <div class="text-truncate pr-2" title="${esc(it.desk)}">
                                <span class="text-muted mr-1">${idx + 1}.</span>
                                <span class="font-weight-bold">${esc(it.desk)}</span>
                            </div>
                            <span style="white-space:nowrap"><strong>${fmtNum(it.cnt)}x</strong> <span class="text-muted">pick</span></span>
                        </div>
                        <div class="pg-bar-track">
                            <div class="pg-bar-fill" style="width:${w}%;background:#4f6d8e"></div>
                        </div>
                        <div class="pg-list-meta">
                            <span class="pg-code text-muted">PLU ${esc(it.plu6 || '-')}</span>
                            <span>${fmtNum(it.member_order)} member</span>
                        </div>
                    </div>
                `;
            });
            $('#sideTopItems').html(tHtml);
        }
    }

    /* ── 5. RENDER TIME MATRIX ── */
    function getCellVal(row, key) {
        let amb = 0, cod = 0;
        if (state.matrixMode === 'pick' || state.matrixMode === 'all') {
            amb += (row.pick_amb && row.pick_amb[key]) ? row.pick_amb[key] : 0;
            cod += (row.pick_cod && row.pick_cod[key]) ? row.pick_cod[key] : 0;
        }
        if (state.matrixMode === 'pack' || state.matrixMode === 'all') {
            amb += (row.pack_amb && row.pack_amb[key]) ? row.pack_amb[key] : 0;
            cod += (row.pack_cod && row.pack_cod[key]) ? row.pack_cod[key] : 0;
        }
        const val = state.jenis === 'amb' ? amb : (state.jenis === 'cod' ? cod : (amb + cod));
        return { val, amb, cod };
    }

    function heatClass(val, maxVal) {
        if (val <= 0) return '';
        const ratio = maxVal > 0 ? (val / maxVal) : 0;
        if (ratio >= 0.75) return 'hm-lvl-4';
        if (ratio >= 0.45) return 'hm-lvl-3';
        if (ratio >= 0.20) return 'hm-lvl-2';
        return 'hm-lvl-1';
    }

    function renderHeatmapMatrix() {
        const isHourly = (state.matrixView === 'hourly');
        const cols = isHourly ? (state.data.hourly.hours || []) : (state.data.daily.dates || []);
        const rawRows = isHourly ? (state.data.hourly.rows || []) : (state.data.daily.rows || []);

        if (!cols.length || !rawRows.length) {
            $('#pgMatrixContainer').html('<div class="pg-empty">Belum ada data pada periode ini.</div>');
            return;
        }

        let maxCell = 1;
        const computedRows = [];
        rawRows.forEach(r => {
            let rowTotal = 0, rowAmb = 0, rowCod = 0;
            const cells = {};
            cols.forEach(c => {
                const cv = getCellVal(r, c);
                cells[c] = cv;
                rowTotal += cv.val;
                rowAmb += cv.amb;
                rowCod += cv.cod;
                if (cv.val > maxCell) maxCell = cv.val;
            });
            if (rowTotal > 0) {
                computedRows.push({ username: r.username, cells, rowTotal, rowAmb, rowCod });
            }
        });

        computedRows.sort((a, b) => b.rowTotal - a.rowTotal);

        if (!computedRows.length) {
            $('#pgMatrixContainer').html('<div class="pg-empty">Tidak ada data untuk pilihan filter ini.</div>');
            return;
        }

        let html = '<table class="pg-matrix-tbl"><thead><tr><th class="sticky-col">Nama Petugas</th>';
        cols.forEach(c => {
            if (isHourly) {
                const h1 = String(c).padStart(2, '0');
                const h2 = String(Number(c) + 1).padStart(2, '0');
                html += `<th>${h1}-${h2}</th>`;
            } else {
                const p = String(c).split('-');
                html += `<th>${p[2]}/${p[1]}</th>`;
            }
        });
        html += '<th class="text-right pr-3">SPI</th><th class="text-right pr-3">COD</th><th class="text-right pr-3">Total</th></tr></thead><tbody>';

        const colTotals = {};
        cols.forEach(c => { colTotals[c] = 0; });
        let gtAmb = 0, gtCod = 0, gtAll = 0;

        computedRows.forEach(r => {
            html += `<tr><td class="sticky-col">
                <button type="button" class="pg-staff-link" onclick="PG.openUserModal('${esc(r.username)}')">
                    ${esc(r.username)}
                </button>
            </td>`;

            cols.forEach(c => {
                const cv = r.cells[c];
                colTotals[c] += cv.val;
                if (cv.val <= 0) {
                    html += `<td><span class="hm-zero">-</span></td>`;
                } else {
                    const hCls = heatClass(cv.val, maxCell);
                    const tip = `SPI: ${cv.amb}, COD: ${cv.cod}`;
                    const jamArg = isHourly ? c : -1;
                    const tglArg = isHourly ? '' : c;
                    html += `<td>
                        <button type="button" class="hm-cell ${hCls}" title="${tip}"
                                onclick="PG.openCellModal('${esc(r.username)}', ${jamArg}, '${esc(tglArg)}', '${state.matrixMode}', '${state.jenis}')">
                            ${cv.val}
                        </button>
                    </td>`;
                }
            });

            gtAmb += r.rowAmb;
            gtCod += r.rowCod;
            gtAll += r.rowTotal;

            html += `
                <td class="text-right pr-3 text-muted">${fmtNum(r.rowAmb)}</td>
                <td class="text-right pr-3 text-muted">${fmtNum(r.rowCod)}</td>
                <td class="text-right pr-3">
                    <button type="button" class="pg-num-link"
                            onclick="PG.openCellModal('${esc(r.username)}', -1, '', '${state.matrixMode}', '${state.jenis}')">
                        ${fmtNum(r.rowTotal)}
                    </button>
                </td>
            </tr>`;
        });

        html += '</tbody><tfoot><tr><td class="sticky-col">Total</td>';
        cols.forEach(c => {
            const tot = colTotals[c];
            const jamArg = isHourly ? c : -1;
            const tglArg = isHourly ? '' : c;
            html += `<td>${tot > 0
                ? `<button type="button" class="pg-num-link" onclick="PG.openCellModal('__ALL__', ${jamArg}, '${esc(tglArg)}', '${state.matrixMode}', '${state.jenis}')">${fmtNum(tot)}</button>`
                : '<span class="hm-zero">-</span>'}</td>`;
        });
        html += `
            <td class="text-right pr-3">${fmtNum(gtAmb)}</td>
            <td class="text-right pr-3">${fmtNum(gtCod)}</td>
            <td class="text-right pr-3">${fmtNum(gtAll)}</td>
        </tr></tfoot></table>`;

        $('#pgMatrixContainer').html(html);
    }

    /* ── 6. RENDER STAFF RECAP TABLE ── */
    function getFilteredUsers(roleOverride) {
        const j = state.jenis;
        const role = roleOverride || state.role;
        const raw = state.data.users || [];

        const mapped = raw.map(u => {
            const pickPb   = Number(u[`pick_pb_${j}`] || 0);
            const packPb   = Number(u[`pack_pb_${j}`] || 0);
            const pickItem = Number(u[`pick_item_${j}`] || 0);
            const packItem = Number(u[`pack_item_${j}`] || 0);
            const pickRp   = Number(u[`pick_rp_${j}`] || 0);
            const packRp   = Number(u[`pack_rp_${j}`] || 0);
            const ordQty   = Number(u[`pick_ord_${j}`] || 0) || Number(u[`pack_ord_${j}`] || 0);
            const realQty  = Number(u[`pick_real_${j}`] || 0) || Number(u[`pack_real_${j}`] || 0);
            const slPct    = ordQty > 0 ? (realQty / ordQty * 100) : 100;
            const kurang   = Number(u[`kurang_${j}`] || 0);

            let totalActPb = pickPb + packPb;
            let totalItem  = pickItem + packItem;
            if (role === 'picker') { totalActPb = pickPb; totalItem = pickItem; }
            if (role === 'packer') { totalActPb = packPb; totalItem = packItem; }

            const totalRp = pickPb > 0 ? pickRp : packRp;
            const startTime = u.pick_start || u.pack_start || '-';
            const endTime   = u.pack_end || u.pick_end || '-';

            return {
                username: u.username,
                pickPb,
                pickAmb: Number(u.pick_pb_amb || 0),
                pickCod: Number(u.pick_pb_cod || 0),
                packPb,
                packAmb: Number(u.pack_pb_amb || 0),
                packCod: Number(u.pack_pb_cod || 0),
                pickItem,
                packItem,
                totalActPb,
                totalItem,
                avgPickSec: Number(u.avg_pick_sec || 0),
                totalRp,
                ordQty,
                realQty,
                slPct,
                kurang,
                timeWindow: (startTime !== '-' || endTime !== '-') ? `${startTime} - ${endTime}` : '-'
            };
        });

        return mapped.filter(u => {
            if (role === 'picker') return u.pickPb > 0;
            if (role === 'packer') return u.packPb > 0;
            return (u.pickPb + u.packPb) > 0;
        }).sort((a, b) => (b.totalActPb - a.totalActPb) || (b.totalItem - a.totalItem));
    }

    function renderUsersTable() {
        $('#cntRoleAll').text(getFilteredUsers('all').length);
        $('#cntRolePicker').text(getFilteredUsers('picker').length);
        $('#cntRolePacker').text(getFilteredUsers('packer').length);

        const rows = getFilteredUsers(state.role);

        let sumPickPb = 0, sumPackPb = 0, sumItem = 0, sumActPb = 0, sumRp = 0, sumKurang = 0;
        let sumOrd = 0, sumReal = 0, durSum = 0, durCnt = 0;

        rows.forEach(r => {
            sumPickPb += r.pickPb;
            sumPackPb += r.packPb;
            sumItem   += r.totalItem;
            sumActPb  += r.totalActPb;
            sumRp     += r.totalRp;
            sumKurang += r.kurang;
            sumOrd    += r.ordQty;
            sumReal   += r.realQty;
            if (r.avgPickSec > 0) { durSum += r.avgPickSec; durCnt++; }
        });

        if (state.dtUsers) {
            state.dtUsers.destroy();
            state.dtUsers = null;
        }

        let tbodyHtml = '';
        rows.forEach((r, idx) => {
            const rank = idx + 1;
            const roleText = (r.pickPb > 0 && r.packPb > 0)
                ? 'Pick & Pack'
                : (r.pickPb > 0 ? 'Picker' : 'Packer');

            const sharePct = sumActPb > 0 ? (r.totalActPb / sumActPb * 100) : 0;

            tbodyHtml += `
                <tr>
                    <td class="text-center text-muted pg-nowrap" data-order="${rank}">${rank}</td>
                    <td class="pg-nowrap" data-order="${esc(r.username)}">
                        <div>
                            <button type="button" class="pg-staff-link" onclick="PG.openUserModal('${esc(r.username)}')">${esc(r.username)}</button>
                            <span class="pg-role-note">${roleText}</span>
                        </div>
                        <div class="pg-sub-num">${esc(r.timeWindow)}</div>
                    </td>
                    <td class="text-right pg-nowrap" data-order="${r.pickPb}">
                        ${r.pickPb > 0
                            ? `<button type="button" class="pg-num-link" onclick="PG.openCellModal('${esc(r.username)}', -1, '', 'pick', '${state.jenis}')">${fmtNum(r.pickPb)}</button>`
                            : '<span class="text-muted">-</span>'}
                        ${state.jenis === 'all' && r.pickPb > 0
                            ? `<div class="pg-sub-num">${r.pickAmb} SPI / ${r.pickCod} COD</div>`
                            : ''}
                    </td>
                    <td class="text-right pg-nowrap" data-order="${r.packPb}">
                        ${r.packPb > 0
                            ? `<button type="button" class="pg-num-link" onclick="PG.openCellModal('${esc(r.username)}', -1, '', 'pack', '${state.jenis}')">${fmtNum(r.packPb)}</button>`
                            : '<span class="text-muted">-</span>'}
                        ${state.jenis === 'all' && r.packPb > 0
                            ? `<div class="pg-sub-num">${r.packAmb} SPI / ${r.packCod} COD</div>`
                            : ''}
                    </td>
                    <td class="text-right pg-nowrap" data-order="${r.totalItem}">
                        <strong>${fmtNum(r.totalItem)}</strong>
                        ${(r.pickItem > 0 && r.packItem > 0)
                            ? `<div class="pg-sub-num">${fmtNum(r.pickItem)} pick / ${fmtNum(r.packItem)} pack</div>`
                            : ''}
                    </td>
                    <td class="text-right text-muted pg-nowrap" data-order="${r.avgPickSec || 999999}">
                        ${fmtDur(r.avgPickSec)}
                    </td>
                    <td class="text-right pg-nowrap" data-order="${r.totalRp}">
                        ${fmtRp(r.totalRp)}
                    </td>
                    <td class="text-right pg-nowrap" data-order="${r.slPct}">
                        ${slText(r.slPct)}
                    </td>
                    <td class="text-right pg-nowrap" data-order="${r.kurang}">
                        ${r.kurang > 0
                            ? `<button type="button" class="pg-short-btn" onclick="PG.openShortageModal('${esc(r.username)}')" title="Lihat barang kurang">${fmtNum(r.kurang)} PLU</button>`
                            : '<span class="text-muted">-</span>'}
                    </td>
                </tr>
            `;
        });

        $('#pgUsersTable tbody').html(tbodyHtml);

        const teamSl = sumOrd > 0 ? (sumReal / sumOrd * 100) : 100;
        const teamAvgDur = durCnt > 0 ? Math.round(durSum / durCnt) : 0;
        $('#pgUsersTfoot').html(`
            <th colspan="2" class="pg-nowrap">Total (${rows.length} petugas)</th>
            <th class="text-right pg-nowrap">${fmtNum(sumPickPb)}</th>
            <th class="text-right pg-nowrap">${fmtNum(sumPackPb)}</th>
            <th class="text-right pg-nowrap">${fmtNum(sumItem)}</th>
            <th class="text-right pg-nowrap">${fmtDur(teamAvgDur)}</th>
            <th class="text-right pg-nowrap">${fmtRp(sumRp)}</th>
            <th class="text-right pg-nowrap">${slText(teamSl)}</th>
            <th class="text-right pg-nowrap">
                ${sumKurang > 0
                    ? `<button type="button" class="pg-short-btn" onclick="PG.openShortageModal('__ALL__')">${fmtNum(sumKurang)} PLU</button>`
                    : '<span class="text-muted">0</span>'}
            </th>
        `);

        state.dtUsers = $('#pgUsersTable').DataTable({
            pageLength: 15,
            lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, 'Semua']],
            order: [[0, 'asc']],
            autoWidth: false,
            language: {
                search: '_INPUT_',
                searchPlaceholder: 'Cari nama petugas...',
                lengthMenu: 'Baris: _MENU_',
                info: '_START_–_END_ dari _TOTAL_ petugas',
                infoEmpty: 'Belum ada data petugas',
                zeroRecords: 'Nama petugas tidak ditemukan',
                paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' }
            }
        });
    }

    function exportUsersCsv() {
        if (!state.data) return;
        const rows = getFilteredUsers(state.role);
        const headers = ['No', 'Nama Petugas', 'Jam Aktif', 'Pick PB', 'Pack PB', 'Pick Baris', 'Pack Baris', 'Total Baris', 'Rata-rata Pick (detik)', 'Nilai PB (Rp)', 'Pemenuhan Qty (%)', 'Selisih PLU'];
        const lines = [headers.join(',')];
        rows.forEach((r, i) => {
            lines.push([
                i + 1,
                `"${String(r.username).replace(/"/g, '""')}"`,
                `"${r.timeWindow}"`,
                r.pickPb,
                r.packPb,
                r.pickItem,
                r.packItem,
                r.totalItem,
                r.avgPickSec,
                Math.round(r.totalRp),
                r.slPct.toFixed(2),
                r.kurang
            ].join(','));
        });
        const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `rekap_gudang_${state.t1}_${state.t2}_${state.jenis}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    /* ══════════════════════════════════════════════════════════════════
       7. MODAL DRILLDOWN
       ══════════════════════════════════════════════════════════════════ */
    function showModalShell(title, subtitle) {
        $('#pgModalTitle').html(title);
        $('#pgModalSubtitle').text(subtitle);
        $('#pgModalBody').html('<div class="pg-empty"><i class="fas fa-spinner fa-spin mr-2"></i>Memuat data...</div>');
        $('#pgDetailModal').modal('show');
    }

    async function openKpiModal(type, title) {
        state.modalUser = '__ALL__';
        showModalShell(
            esc(title),
            `Periode ${state.data ? state.data.periode_label : state.t1} | ${jenisLabel(state.jenis)}`
        );
        try {
            const url = `performa_gudang/api_detail.php?action=kpi_detail&type=${encodeURIComponent(type)}&jenis=${encodeURIComponent(state.jenis)}&tanggal1=${encodeURIComponent(state.t1)}&tanggal2=${encodeURIComponent(state.t2)}`;
            const res = await fetch(url);
            const json = await res.json();
            if (!json.ok) {
                $('#pgModalBody').html(`<div class="pg-empty text-danger">${esc(json.error || 'Gagal memuat data')}</div>`);
                return;
            }
            $('#pgModalBody').html(buildPbListHtml(json.data || [], true));
        } catch (e) {
            $('#pgModalBody').html('<div class="pg-empty text-danger">Tidak dapat memuat daftar PB. Periksa koneksi jaringan.</div>');
        }
    }

    async function openStatusModal(stage, jenisOverride, label) {
        state.modalUser = '__ALL__';
        const jUse = jenisOverride || state.jenis;
        showModalShell(
            `Daftar PB: ${esc(label)}`,
            `Periode ${state.data ? state.data.periode_label : state.t1} | ${jenisLabel(jUse)}`
        );
        try {
            const url = `performa_gudang/api_detail.php?action=status_detail&stage=${encodeURIComponent(stage)}&jenis=${encodeURIComponent(jUse)}&tanggal1=${encodeURIComponent(state.t1)}&tanggal2=${encodeURIComponent(state.t2)}`;
            const res = await fetch(url);
            const json = await res.json();
            if (!json.ok) {
                $('#pgModalBody').html(`<div class="pg-empty text-danger">${esc(json.error || 'Gagal memuat data')}</div>`);
                return;
            }
            $('#pgModalBody').html(buildPbListHtml(json.data || [], true));
        } catch (e) {
            $('#pgModalBody').html('<div class="pg-empty text-danger">Tidak dapat memuat rincian status PB.</div>');
        }
    }

    async function openCellModal(username, jam, tglOverride, modeOverride, jenisOverride) {
        state.modalUser = username;
        const t1Use = tglOverride || state.t1;
        const t2Use = tglOverride || state.t2;
        const jUse  = jenisOverride || state.jenis;
        const mUse  = modeOverride || 'all';
        const userLbl = username === '__ALL__' ? 'Semua Petugas' : username;
        const jamLbl  = jam >= 0 ? `Jam ${String(jam).padStart(2, '0')}:00–${String(jam + 1).padStart(2, '0')}:00` : 'Semua Jam';

        showModalShell(
            `Daftar PB: ${esc(userLbl)} (${jamLbl})`,
            `Tanggal ${t1Use === t2Use ? t1Use : t1Use + ' s/d ' + t2Use} | ${modeLabel(mUse)} | ${jenisLabel(jUse)}`
        );
        try {
            const url = `performa_gudang/api_detail.php?action=hour_detail&username=${encodeURIComponent(username)}&jam=${jam}&mode=${encodeURIComponent(mUse)}&jenis=${encodeURIComponent(jUse)}&tanggal1=${encodeURIComponent(t1Use)}&tanggal2=${encodeURIComponent(t2Use)}`;
            const res = await fetch(url);
            const json = await res.json();
            if (!json.ok) {
                $('#pgModalBody').html(`<div class="pg-empty text-danger">${esc(json.error || 'Gagal memuat data')}</div>`);
                return;
            }
            $('#pgModalBody').html(buildPbListHtml(json.data || [], true));
        } catch (e) {
            $('#pgModalBody').html('<div class="pg-empty text-danger">Tidak dapat memuat daftar PB.</div>');
        }
    }

    async function openShortageModal(username) {
        state.modalUser = username || '__ALL__';
        const who = state.modalUser === '__ALL__' ? 'Semua Petugas' : state.modalUser;
        showModalShell(
            `Daftar PLU Kurang Pick: ${esc(who)}`,
            `Periode ${state.data ? state.data.periode_label : state.t1} | ${jenisLabel(state.jenis)}`
        );
        try {
            const url = `performa_gudang/api_detail.php?action=shortage_detail&username=${encodeURIComponent(state.modalUser)}&jenis=${encodeURIComponent(state.jenis)}&tanggal1=${encodeURIComponent(state.t1)}&tanggal2=${encodeURIComponent(state.t2)}`;
            const res = await fetch(url);
            const json = await res.json();
            if (!json.ok) {
                $('#pgModalBody').html(`<div class="pg-empty text-danger">${esc(json.error || 'Gagal memuat data')}</div>`);
                return;
            }
            const rows = json.data || [];
            const topPlu = json.top_plu || [];

            if (!rows.length) {
                $('#pgModalBody').html('<div class="pg-empty">Semua qty order terpenuhi, tidak ada PLU selisih pada periode ini.</div>');
                return;
            }

            let html = '';
            if (topPlu.length > 0) {
                html += `
                    <h6 class="font-weight-bold mb-2" style="font-size:0.86rem">PLU Paling Sering Kurang / Kosong Rak</h6>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-dark pg-table">
                            <thead>
                                <tr>
                                    <th style="width:36px">No</th>
                                    <th>PLU</th>
                                    <th>Nama Barang</th>
                                    <th>Lokasi Rak</th>
                                    <th class="text-right">Frekuensi</th>
                                    <th class="text-right">Total Qty Kurang</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${topPlu.map((p, i) => `
                                    <tr>
                                        <td class="text-muted">${i + 1}</td>
                                        <td class="pg-code font-weight-bold">${esc(p.plu)}</td>
                                        <td>${esc(p.nama_produk)}</td>
                                        <td><span class="pg-code text-muted">${esc(p.lokasi_rak || '-')}</span></td>
                                        <td class="text-right">${fmtNum(p.frekuensi_pb)} PB</td>
                                        <td class="text-right pg-sl-low">-${fmtNum(p.total_selisih)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                `;
            }

            html += `
                <h6 class="font-weight-bold mb-2" style="font-size:0.86rem">Rincian Selisih per Nomor PB (${fmtNum(rows.length)} baris)</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-dark pg-table">
                        <thead>
                            <tr>
                                <th>No PB</th>
                                <th>Tgl PB</th>
                                <th>Jalur</th>
                                <th>Picker</th>
                                <th>PLU</th>
                                <th>Nama Barang</th>
                                <th>Rak</th>
                                <th class="text-right">Order</th>
                                <th class="text-right">Realisasi</th>
                                <th class="text-right">Kurang</th>
                                <th class="text-right">Pemenuhan</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${rows.map(r => `
                                <tr class="pg-shortage-tr">
                                    <td class="pg-code font-weight-bold pg-nowrap">${esc(r.trx)}</td>
                                    <td class="pg-nowrap">${esc(r.tglpb_fmt)}</td>
                                    <td class="pg-nowrap"><span class="pg-tag ${r.jenis_kirim === 'AMBIL DI SPI' ? 'pg-tag-amb' : 'pg-tag-cod'}">${r.jenis_kirim === 'AMBIL DI SPI' ? 'Ambil SPI' : 'COD'}</span></td>
                                    <td class="pg-nowrap">${esc(r.picker)}</td>
                                    <td class="pg-code pg-nowrap">${esc(r.plu)}</td>
                                    <td>${esc(r.nama_produk)}</td>
                                    <td class="pg-code text-muted pg-nowrap">${esc(r.lokasi_rak || '-')}</td>
                                    <td class="text-right pg-nowrap">${fmtNum(r.qty_order)}</td>
                                    <td class="text-right font-weight-bold pg-nowrap">${fmtNum(r.qty_realisasi)}</td>
                                    <td class="text-right pg-sl-low pg-nowrap">-${fmtNum(r.selisih)}</td>
                                    <td class="text-right pg-nowrap">${slText(r.sl_item_pct)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            $('#pgModalBody').html(html);
        } catch (e) {
            $('#pgModalBody').html('<div class="pg-empty text-danger">Tidak dapat memuat daftar PLU kurang.</div>');
        }
    }

    async function openUserModal(username) {
        state.modalUser = username;
        showModalShell(
            `Rincian Kerja: ${esc(username)}`,
            `Periode ${state.data ? state.data.periode_label : state.t1} | ${jenisLabel(state.jenis)}`
        );
        try {
            const url = `performa_gudang/api_detail.php?action=user_full&username=${encodeURIComponent(username)}&jenis=${encodeURIComponent(state.jenis)}&tanggal1=${encodeURIComponent(state.t1)}&tanggal2=${encodeURIComponent(state.t2)}`;
            const res = await fetch(url);
            const json = await res.json();
            if (!json.ok) {
                $('#pgModalBody').html(`<div class="pg-empty text-danger">${esc(json.error || 'Gagal memuat rincian')}</div>`);
                return;
            }
            const s = json.summary || {};
            const hourly = json.hourly || [];
            const daily  = json.daily || [];
            const pbs    = json.data || [];

            const html = `
                <div class="pg-modal-summary">
                    <div><span>Pick:</span><strong>${fmtNum(s.pick_pb)} PB</strong> <span class="ml-1">(${fmtNum(s.pick_item)} baris)</span></div>
                    <div><span>Pack:</span><strong>${fmtNum(s.pack_pb)} PB</strong> <span class="ml-1">(${fmtNum(s.pack_item)} baris)</span></div>
                    <div><span>Rata-rata pick:</span><strong>${fmtDur(s.avg_pick_sec)}/PB</strong></div>
                    <div><span>Nilai PB:</span><strong>${fmtRp(s.total_rp)}</strong></div>
                    <div><span>Pemenuhan:</span><strong>${slText(s.sl_pct)}</strong></div>
                    <div><span>Selisih:</span><strong class="${s.plu_kurang > 0 ? 'pg-sl-low' : ''}">${fmtNum(s.plu_kurang)} PLU</strong></div>
                </div>

                <ul class="nav pg-modal-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#mdlTabPbs">
                            Dokumen PB (${pbs.length})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#mdlTabHourly">
                            Rekap per Jam (${hourly.length})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#mdlTabDaily">
                            Rekap per Tanggal (${daily.length})
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="mdlTabPbs">
                        ${buildPbListHtml(pbs, false)}
                    </div>
                    <div class="tab-pane fade" id="mdlTabHourly">
                        ${buildTimeBreakdownTable(hourly, 'jam_label', 'Jam Kerja')}
                    </div>
                    <div class="tab-pane fade" id="mdlTabDaily">
                        ${buildTimeBreakdownTable(daily, 'tgl_fmt', 'Tanggal')}
                    </div>
                </div>
            `;
            $('#pgModalBody').html(html);
        } catch (e) {
            $('#pgModalBody').html('<div class="pg-empty text-danger">Tidak dapat memuat rincian petugas.</div>');
        }
    }

    function buildTimeBreakdownTable(rows, labelKey, colTitle) {
        if (!rows.length) return '<div class="pg-empty">Tidak ada data aktivitas.</div>';
        return `
            <div class="table-responsive">
                <table class="table table-sm table-dark pg-table">
                    <thead>
                        <tr>
                            <th>${esc(colTitle)}</th>
                            <th class="text-right">Pick PB (SPI / COD)</th>
                            <th class="text-right">Baris Pick</th>
                            <th class="text-right">Pack PB</th>
                            <th class="text-right">Baris Pack</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map(r => `
                            <tr>
                                <td class="font-weight-bold">${esc(r[labelKey])}</td>
                                <td class="text-right">
                                    <strong>${fmtNum(r.pick_pb)}</strong>
                                    <span class="text-muted ml-1">(${fmtNum(r.pick_amb || 0)} SPI / ${fmtNum(r.pick_cod || 0)} COD)</span>
                                </td>
                                <td class="text-right">${fmtNum(r.pick_item)}</td>
                                <td class="text-right font-weight-bold">${fmtNum(r.pack_pb)}</td>
                                <td class="text-right">${fmtNum(r.pack_item)}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    }

    function buildPbListHtml(rows, showSummaryStrip) {
        if (!rows.length) {
            return '<div class="pg-empty">Tidak ada dokumen PB pada kriteria ini.</div>';
        }
        let totItem = 0, totRp = 0, totKurang = 0;
        rows.forEach(r => {
            totItem += Number(r.jumlh_item || 0);
            totRp += Number(r.rp || 0);
            totKurang += Number(r.item_kurang || 0);
        });

        let html = '';
        if (showSummaryStrip) {
            html += `
                <div class="pg-modal-summary">
                    <div><span>Dokumen:</span><strong>${fmtNum(rows.length)} PB</strong></div>
                    <div><span>Total baris:</span><strong>${fmtNum(totItem)}</strong></div>
                    <div><span>Nilai PB:</span><strong>${fmtRp(totRp)}</strong></div>
                    <div><span>Selisih:</span><strong class="${totKurang > 0 ? 'pg-sl-low' : ''}">${fmtNum(totKurang)} PLU</strong></div>
                </div>
            `;
        }

        html += `
            <div class="small text-muted mb-2">Klik baris PB untuk melihat daftar barang, lokasi rak, dan selisih qty.</div>
            <div class="table-responsive">
                <table class="table table-sm table-dark pg-table">
                    <thead>
                        <tr>
                            <th style="width:36px">No</th>
                            <th>No PB</th>
                            <th>Tgl PB</th>
                            <th>Jalur</th>
                            <th>Status</th>
                            <th>Picker</th>
                            <th>Packer</th>
                            <th class="text-right">Baris</th>
                            <th class="text-right">Nilai (Rp)</th>
                            <th class="text-center">Jam Pick</th>
                            <th class="text-right">Pemenuhan</th>
                            <th class="text-right">Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map((r, idx) => {
                            const isAmb = (r.jenis_kirim === 'AMBIL DI SPI');
                            const krg = Number(r.item_kurang || 0);
                            return `
                                <tr class="pg-pb-expand-row" id="pgPbRow_${idx}" onclick="PG.togglePbItems(${idx}, '${esc(r.trx)}')">
                                    <td class="text-muted pg-nowrap">${idx + 1}</td>
                                    <td class="pg-code font-weight-bold pg-nowrap" style="color:#79b8ff">
                                        <i class="fas fa-caret-right mr-1" id="pgPbCaret_${idx}"></i>${esc(r.trx)}
                                    </td>
                                    <td class="pg-nowrap">${esc(r.tglpb_fmt || '-')}</td>
                                    <td class="pg-nowrap"><span class="pg-tag ${isAmb ? 'pg-tag-amb' : 'pg-tag-cod'}">${isAmb ? 'Ambil SPI' : 'COD'}</span></td>
                                    <td class="pg-nowrap"><span class="pg-tag">${esc(r.status)}</span></td>
                                    <td class="pg-nowrap">${esc(r.picker || '-')}</td>
                                    <td class="pg-nowrap">${esc(r.packer || '-')}</td>
                                    <td class="text-right font-weight-bold pg-nowrap">${fmtNum(r.jumlh_item)}</td>
                                    <td class="text-right pg-nowrap">${fmtRp(r.rp)}</td>
                                    <td class="text-center small text-muted pg-nowrap">${esc((r.mulai_pick || '-') + ' - ' + (r.selesai_pick || '-'))}</td>
                                    <td class="text-right pg-nowrap">${slText(r.sl_pct)}</td>
                                    <td class="text-right pg-nowrap">${krg > 0 ? `<span class="pg-sl-low">${krg} PLU</span>` : '<span class="text-muted">-</span>'}</td>
                                </tr>
                                <tr id="pgPbSub_${idx}" class="d-none">
                                    <td colspan="12" class="p-2">
                                        <div class="pg-subtable-box" id="pgPbBox_${idx}">
                                            <div class="small text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat daftar barang...</div>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>
        `;
        return html;
    }

    async function togglePbItems(idx, nopb) {
        const subRow = $(`#pgPbSub_${idx}`);
        const mainRow = $(`#pgPbRow_${idx}`);
        const caret = $(`#pgPbCaret_${idx}`);
        const box = $(`#pgPbBox_${idx}`);

        if (!subRow.hasClass('d-none')) {
            subRow.addClass('d-none');
            mainRow.removeClass('expanded');
            caret.removeClass('fa-caret-down').addClass('fa-caret-right');
            return;
        }

        subRow.removeClass('d-none');
        mainRow.addClass('expanded');
        caret.removeClass('fa-caret-right').addClass('fa-caret-down');

        if (box.attr('data-loaded') === '1') return;

        try {
            const url = `performa_gudang/api_detail.php?action=pb_items&nopb=${encodeURIComponent(nopb)}&picker=${encodeURIComponent(state.modalUser)}`;
            const res = await fetch(url);
            const json = await res.json();
            if (!json.ok) {
                box.html(`<div class="text-danger small">${esc(json.error || 'Gagal memuat barang')}</div>`);
                return;
            }
            box.attr('data-loaded', '1');
            const items = json.data || [];
            const shortCnt = items.filter(it => Number(it.selisih || 0) > 0).length;

            box.html(`
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                    <div class="small font-weight-bold">
                        Barang pada PB <span class="pg-code">${esc(nopb)}</span>
                        <span class="text-muted font-weight-normal ml-1">(${items.length} PLU${shortCnt > 0 ? ', ' + shortCnt + ' selisih' : ''})</span>
                    </div>
                    ${shortCnt > 0
                        ? `<button type="button" class="pg-short-btn" onclick="PG.filterShortOnly(${idx}, this)">
                               Tampilkan selisih saja (${shortCnt})
                           </button>`
                        : ''}
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-dark pg-table mb-0" id="pgItemTbl_${idx}">
                        <thead>
                            <tr>
                                <th>PLU</th>
                                <th>Nama Barang</th>
                                <th>Lokasi Rak</th>
                                <th>Satuan</th>
                                <th>Picker</th>
                                <th class="text-right">Order</th>
                                <th class="text-right">Realisasi</th>
                                <th class="text-right">Selisih</th>
                                <th class="text-right">Pemenuhan</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${items.map(it => {
                                const sel = Number(it.selisih || 0);
                                const isShort = sel > 0;
                                return `
                                    <tr class="${isShort ? 'pg-shortage-tr' : ''}" data-short="${isShort ? '1' : '0'}">
                                        <td class="pg-code font-weight-bold">${esc(it.plu)}</td>
                                        <td>${esc(it.nama_produk)}</td>
                                        <td class="pg-code text-muted">${esc(it.lokasi_rak || '-')}</td>
                                        <td class="text-muted">${esc(it.unit)} / ${esc(it.frac)}</td>
                                        <td>${esc(it.picker_item || '-')}</td>
                                        <td class="text-right">${fmtNum(it.qty_order)}</td>
                                        <td class="text-right font-weight-bold">${fmtNum(it.qty_realisasi)}</td>
                                        <td class="text-right">${isShort ? `<span class="pg-sl-low">-${fmtNum(sel)}</span>` : '<span class="text-muted">-</span>'}</td>
                                        <td class="text-right">${slText(it.sl_item_pct)}</td>
                                    </tr>
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
            `);
        } catch (e) {
            box.html('<div class="text-danger small">Tidak dapat memuat daftar barang PB.</div>');
        }
    }

    function filterShortOnly(idx, btn) {
        const $b = $(btn);
        if (!$b.data('origText')) {
            $b.data('origText', $b.text().trim());
        }
        const active = $b.toggleClass('active').hasClass('active');
        $b.text(active ? 'Tampilkan semua PLU' : $b.data('origText'));
        $(`#pgItemTbl_${idx} tbody tr`).each(function () {
            if (active && this.dataset.short !== '1') $(this).hide();
            else $(this).show();
        });
    }

    function scrollToSection(id) {
        const el = document.getElementById(id);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    /* ══════════════════════════════════════════════════════════════════
       8. KONTROL RAK, SPB, TURUN PAJANG & AUDIT PLANOGRAM
       ══════════════════════════════════════════════════════════════════ */
    function renderKontrolAll() {
        if (!state.kontrol) return;
        renderKontrolSummary();
        renderKontrolRekap();
    }

    function setTabBadge(mod, val, isAlert) {
        const el = $(`#tabCnt_${mod}`);
        if (!el.length) return;
        if (val > 0) {
            el.text(fmtNum(val)).removeClass('d-none').toggleClass('is-alert', !!isAlert);
        } else {
            el.addClass('d-none').removeClass('is-alert');
        }
    }

    function renderKontrolSummary() {
        const t = state.kontrol.totals || {};
        const slp   = t.slp || { total: 0, sudah: 0, belum: 0, batal: 0, pct: 0 };
        const spbG  = t.spb_gudang || { total: 0, sdh_realisasi: 0, belum_turun: 0, blm_realisasi: 0, batal: 0, pct: 0 };
        const spbT  = t.spb_toko || { total: 0, sdh_realisasi: 0, belum_turun: 0, blm_realisasi: 0 };
        const spbC  = t.spb_sk_cks || { total: 0, sdh_realisasi: 0, belum_turun: 0, blm_realisasi: 0 };
        const spbN  = t.spb_sk_noncks || { total: 0, sdh_realisasi: 0, belum_turun: 0, blm_realisasi: 0 };
        const stp   = t.turun_pajang || { total: 0, sudah: 0, belum: 0, pct: 0 };
        const lMin  = t.lpp_minus || { total: 0, gudang: 0, toko: 0, toko_gudang: 0, snap_label: '-' };
        const lPlus = t.lpp_plus || { total: 0, gudang: 0, toko: 0, toko_gudang: 0, snap_label: '-' };
        const plm   = t.plano_minus || { gudang: 0, toko: 0, snap_label: '-' };

        // 1. SLP
        $('#ctrlValSlp').text(`${fmtNum(slp.sudah)} / ${fmtNum(slp.total)}`);
        $('#ctrlCardSlp').toggleClass('has-shortage', slp.belum > 0);
        if (slp.total === 0) {
            $('#ctrlSubSlp').text('Tidak ada antrean SLP');
        } else if (slp.belum > 0) {
            $('#ctrlSubSlp').html(`${fmtPct(slp.pct, 1)} selesai <span class="pg-sub-sep">&bull;</span> <span class="pg-sl-low">${fmtNum(slp.belum)} belum</span>`);
        } else {
            $('#ctrlSubSlp').text(`100% selesai${slp.batal > 0 ? ' (' + fmtNum(slp.batal) + ' batal)' : ''}`);
        }

        // 2. SPB Gudang
        const spbGPend = (spbG.belum_turun || 0) + (spbG.blm_realisasi || 0);
        $('#ctrlValSpbGudang').text(`${fmtNum(spbG.sdh_realisasi)} / ${fmtNum(spbG.total)}`);
        $('#ctrlCardSpbGudang').toggleClass('has-shortage', spbGPend > 0);
        if (spbG.total === 0) {
            $('#ctrlSubSpbGudang').text('Tidak ada SPB gudang');
        } else if (spbGPend > 0) {
            $('#ctrlSubSpbGudang').html(`${fmtPct(spbG.pct, 1)} <span class="pg-sub-sep">&bull;</span> <span class="pg-sl-low">${fmtNum(spbG.belum_turun)} blm turun, ${fmtNum(spbG.blm_realisasi)} blm real</span>`);
        } else {
            $('#ctrlSubSpbGudang').text('100% sudah realisasi');
        }

        // 3. SPB Area Toko & SK
        const tokoTot = (spbT.total || 0) + (spbC.total || 0) + (spbN.total || 0);
        const tokoSdh = (spbT.sdh_realisasi || 0) + (spbC.sdh_realisasi || 0) + (spbN.sdh_realisasi || 0);
        const tokoPend = (spbT.belum_turun || 0) + (spbT.blm_realisasi || 0) + (spbC.belum_turun || 0) + (spbC.blm_realisasi || 0) + (spbN.belum_turun || 0) + (spbN.blm_realisasi || 0);
        $('#ctrlValSpbToko').text(`${fmtNum(tokoSdh)} / ${fmtNum(tokoTot)}`);
        $('#ctrlCardSpbToko').toggleClass('has-shortage', tokoPend > 0);
        $('#ctrlSubSpbToko').html(`
            <button type="button" class="pg-inline-link" onclick="event.stopPropagation(); PG.openKontrolDetail('spb_toko', '')">Toko: ${fmtNum(spbT.total)}</button>
            <span class="pg-sub-sep">/</span>
            <button type="button" class="pg-inline-link" onclick="event.stopPropagation(); PG.openKontrolDetail('spb_sk_cks', '')">CKS: ${fmtNum(spbC.total)}</button>
            <span class="pg-sub-sep">/</span>
            <button type="button" class="pg-inline-link" onclick="event.stopPropagation(); PG.openKontrolDetail('spb_sk_noncks', '')">Non-CKS: ${fmtNum(spbN.total)}</button>
        `);

        // 4. Turun Pajang
        $('#ctrlValStp').text(`${fmtNum(stp.sudah)} / ${fmtNum(stp.total)}`);
        $('#ctrlCardStp').toggleClass('has-shortage', stp.belum > 0);
        if (stp.total === 0) {
            $('#ctrlSubStp').text('Tidak ada antrean turun pajang');
        } else if (stp.belum > 0) {
            $('#ctrlSubStp').html(`${fmtPct(stp.pct, 1)} <span class="pg-sub-sep">&bull;</span> <span class="pg-sl-low">${fmtNum(stp.belum)} belum turun</span>`);
        } else {
            $('#ctrlSubStp').text('100% sudah diturunkan');
        }

        // 5. LPP vs Plano Minus (Plano < LPP)
        $('#ctrlValLppMin').text(`${fmtNum(lMin.total)} PLU`);
        $('#ctrlCardLppMin').toggleClass('has-shortage', lMin.total > 0);
        $('#ctrlSubLppMin').text(`Gudang ${fmtNum(lMin.gudang)} / Toko ${fmtNum(lMin.toko)} / G+T ${fmtNum(lMin.toko_gudang)}`);

        // 6. LPP vs Plano Plus (Plano > LPP)
        $('#ctrlValLppPlus').text(`${fmtNum(lPlus.total)} PLU`);
        $('#ctrlCardLppPlus').toggleClass('has-warn', lPlus.total > 0);
        $('#ctrlSubLppPlus').text(`Gudang ${fmtNum(lPlus.gudang)} / Toko ${fmtNum(lPlus.toko)} / G+T ${fmtNum(lPlus.toko_gudang)}`);

        // 7. Rak Plano Minus Gudang
        $('#ctrlValPlmGudang').text(`${fmtNum(plm.gudang)} rak`);
        $('#ctrlCardPlmGudang').toggleClass('has-shortage', plm.gudang > 0);
        $('#ctrlSubPlmGudang').text(`Snapshot ${plm.snap_label || '-'}`);

        // 8. Rak Plano Minus Toko
        $('#ctrlValPlmToko').text(`${fmtNum(plm.toko)} rak`);
        $('#ctrlCardPlmToko').toggleClass('has-shortage', plm.toko > 0);
        $('#ctrlSubPlmToko').text(`Snapshot ${plm.snap_label || '-'}`);

        // Update tab badges
        setTabBadge('slp', slp.belum > 0 ? slp.belum : slp.total, slp.belum > 0);
        setTabBadge('spb_gudang', spbGPend > 0 ? spbGPend : spbG.total, spbGPend > 0);
        setTabBadge('spb_toko', spbT.total, (spbT.belum_turun + spbT.blm_realisasi) > 0);
        setTabBadge('spb_sk_cks', spbC.total, (spbC.belum_turun + spbC.blm_realisasi) > 0);
        setTabBadge('spb_sk_noncks', spbN.total, (spbN.belum_turun + spbN.blm_realisasi) > 0);
        setTabBadge('turun_pajang', stp.belum > 0 ? stp.belum : stp.total, stp.belum > 0);
        setTabBadge('lpp_minus', lMin.total, lMin.total > 0);
        setTabBadge('lpp_plus', lPlus.total, false);
        setTabBadge('plano_minus_gudang', plm.gudang, plm.gudang > 0);
        setTabBadge('plano_minus_toko', plm.toko, plm.toko > 0);

        // Top scope alert counter (active pending work + planogram discrepancies)
        const openAlerts = (slp.belum || 0) + spbGPend + tokoPend + (stp.belum || 0) + (lMin.total || 0) + (plm.gudang || 0) + (plm.toko || 0);
        const alertEl = $('#cntKontrolAlert');
        if (openAlerts > 0) {
            alertEl.text(fmtNum(openAlerts) + ' temuan').removeClass('d-none');
        } else {
            alertEl.addClass('d-none');
        }
    }

    function renderKontrolRekap() {
        if (!state.kontrol || !state.kontrol.rekap) return;
        const mod = state.kontrolMod;
        const meta = KONTROL_META[mod] || KONTROL_META.slp;
        const rows = state.kontrol.rekap[mod] || [];

        $('#ctrlRekapTitle').text('Rekap Harian: ' + meta.title);
        $('#ctrlRekapSub').text(meta.sub);

        if (!rows.length) {
            $('#pgKontrolRekapBody').html('<div class="pg-empty">Tidak ada data rekap pada rentang tanggal ini.</div>');
            return;
        }

        let html = '<table class="table table-dark pg-table mb-0"><thead><tr>';
        if (meta.kind === 'slp') {
            html += `
                <th>Tanggal</th>
                <th class="text-right">Jumlah SLP</th>
                <th class="text-right">Sudah Realisasi</th>
                <th class="text-right">Belum Realisasi</th>
                <th class="text-right">Batal</th>
                <th class="text-right">Penyelesaian</th>
                <th class="text-right" style="width:110px">Rincian</th>
            </tr></thead><tbody>`;
            let sTot = 0, sSdh = 0, sBlm = 0, sBat = 0;
            rows.forEach(r => {
                sTot += r.total; sSdh += r.sudah; sBlm += r.belum; sBat += r.batal;
                html += `
                    <tr>
                        <td class="pg-nowrap font-weight-bold">${esc(r.tgl_label)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.total)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.sudah)}</td>
                        <td class="text-right pg-nowrap ${r.belum > 0 ? 'pg-sl-low' : 'text-muted'}">${fmtNum(r.belum)}</td>
                        <td class="text-right pg-nowrap text-muted">${fmtNum(r.batal)}</td>
                        <td class="text-right pg-nowrap">${r.total > 0 ? slText(r.pct) : '<span class="text-muted">-</span>'}</td>
                        <td class="text-right pg-nowrap">
                            ${r.total > 0
                                ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '${r.tgl}')">Lihat (${fmtNum(r.total)})</button>`
                                : '<span class="text-muted">-</span>'}
                        </td>
                    </tr>`;
            });
            const totPct = sTot > 0 ? (sSdh / sTot * 100) : 0;
            html += `</tbody><tfoot><tr>
                <th>Total Periode</th>
                <th class="text-right">${fmtNum(sTot)}</th>
                <th class="text-right">${fmtNum(sSdh)}</th>
                <th class="text-right ${sBlm > 0 ? 'pg-sl-low' : ''}">${fmtNum(sBlm)}</th>
                <th class="text-right">${fmtNum(sBat)}</th>
                <th class="text-right">${sTot > 0 ? slText(totPct) : '-'}</th>
                <th class="text-right">${sTot > 0 ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '')">Semua</button>` : '-'}</th>
            </tr></tfoot></table>`;
        } else if (meta.kind === 'spb') {
            html += `
                <th>Tanggal</th>
                <th class="text-right">Total SPB</th>
                <th class="text-right">Sudah Realisasi</th>
                <th class="text-right">Turun (Blm Realisasi)</th>
                <th class="text-right">Belum Turun</th>
                <th class="text-right">Batal</th>
                <th class="text-right">Penyelesaian</th>
                <th class="text-right" style="width:110px">Rincian</th>
            </tr></thead><tbody>`;
            let pTot = 0, pSdh = 0, pBlr = 0, pBlt = 0, pBat = 0;
            rows.forEach(r => {
                pTot += r.total; pSdh += r.sdh_realisasi; pBlr += r.blm_realisasi; pBlt += r.belum_turun; pBat += r.batal;
                html += `
                    <tr>
                        <td class="pg-nowrap font-weight-bold">${esc(r.tgl_label)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.total)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.sdh_realisasi)}</td>
                        <td class="text-right pg-nowrap ${r.blm_realisasi > 0 ? 'pg-sl-mid' : 'text-muted'}">${fmtNum(r.blm_realisasi)}</td>
                        <td class="text-right pg-nowrap ${r.belum_turun > 0 ? 'pg-sl-low' : 'text-muted'}">${fmtNum(r.belum_turun)}</td>
                        <td class="text-right pg-nowrap text-muted">${fmtNum(r.batal)}</td>
                        <td class="text-right pg-nowrap">${r.total > 0 ? slText(r.pct) : '<span class="text-muted">-</span>'}</td>
                        <td class="text-right pg-nowrap">
                            ${r.total > 0
                                ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '${r.tgl}')">Lihat (${fmtNum(r.total)})</button>`
                                : '<span class="text-muted">-</span>'}
                        </td>
                    </tr>`;
            });
            const totPct = pTot > 0 ? (pSdh / pTot * 100) : 0;
            html += `</tbody><tfoot><tr>
                <th>Total Periode</th>
                <th class="text-right">${fmtNum(pTot)}</th>
                <th class="text-right">${fmtNum(pSdh)}</th>
                <th class="text-right ${pBlr > 0 ? 'pg-sl-mid' : ''}">${fmtNum(pBlr)}</th>
                <th class="text-right ${pBlt > 0 ? 'pg-sl-low' : ''}">${fmtNum(pBlt)}</th>
                <th class="text-right">${fmtNum(pBat)}</th>
                <th class="text-right">${pTot > 0 ? slText(totPct) : '-'}</th>
                <th class="text-right">${pTot > 0 ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '')">Semua</button>` : '-'}</th>
            </tr></tfoot></table>`;
        } else if (meta.kind === 'stp') {
            html += `
                <th>Tanggal</th>
                <th class="text-right">Jumlah STP</th>
                <th class="text-right">Sudah Diturunkan</th>
                <th class="text-right">Belum Diturunkan</th>
                <th class="text-right">Penyelesaian</th>
                <th class="text-right" style="width:110px">Rincian</th>
            </tr></thead><tbody>`;
            let tTot = 0, tSdh = 0, tBlm = 0;
            rows.forEach(r => {
                tTot += r.total; tSdh += r.sudah; tBlm += r.belum;
                html += `
                    <tr>
                        <td class="pg-nowrap font-weight-bold">${esc(r.tgl_label)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.total)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.sudah)}</td>
                        <td class="text-right pg-nowrap ${r.belum > 0 ? 'pg-sl-low' : 'text-muted'}">${fmtNum(r.belum)}</td>
                        <td class="text-right pg-nowrap">${r.total > 0 ? slText(r.pct) : '<span class="text-muted">-</span>'}</td>
                        <td class="text-right pg-nowrap">
                            ${r.total > 0
                                ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '${r.tgl}')">Lihat (${fmtNum(r.total)})</button>`
                                : '<span class="text-muted">-</span>'}
                        </td>
                    </tr>`;
            });
            const totPct = tTot > 0 ? (tSdh / tTot * 100) : 0;
            html += `</tbody><tfoot><tr>
                <th>Total Periode</th>
                <th class="text-right">${fmtNum(tTot)}</th>
                <th class="text-right">${fmtNum(tSdh)}</th>
                <th class="text-right ${tBlm > 0 ? 'pg-sl-low' : ''}">${fmtNum(tBlm)}</th>
                <th class="text-right">${tTot > 0 ? slText(totPct) : '-'}</th>
                <th class="text-right">${tTot > 0 ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '')">Semua</button>` : '-'}</th>
            </tr></tfoot></table>`;
        } else if (meta.kind === 'lvp') {
            const clsAlert = (mod === 'lpp_minus') ? 'pg-sl-low' : 'pg-sl-mid';
            html += `
                <th>Tanggal Snapshot</th>
                <th class="text-right">Area Gudang</th>
                <th class="text-right">Area Toko</th>
                <th class="text-right">Toko + Gudang</th>
                <th class="text-right">Total Selisih PLU</th>
                <th class="text-right" style="width:110px">Rincian</th>
            </tr></thead><tbody>`;
            rows.forEach(r => {
                html += `
                    <tr>
                        <td class="pg-nowrap font-weight-bold">${esc(r.tgl_label)}</td>
                        <td class="text-right pg-nowrap ${r.gudang > 0 ? clsAlert : 'text-muted'}">${fmtNum(r.gudang)}</td>
                        <td class="text-right pg-nowrap ${r.toko > 0 ? clsAlert : 'text-muted'}">${fmtNum(r.toko)}</td>
                        <td class="text-right pg-nowrap ${r.toko_gudang > 0 ? clsAlert : 'text-muted'}">${fmtNum(r.toko_gudang)}</td>
                        <td class="text-right pg-nowrap font-weight-bold ${r.total > 0 ? clsAlert : 'text-muted'}">${fmtNum(r.total)} PLU</td>
                        <td class="text-right pg-nowrap">
                            ${r.total > 0
                                ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '${r.tgl}')">Lihat PLU</button>`
                                : '<span class="text-muted">-</span>'}
                        </td>
                    </tr>`;
            });
            const last = rows[rows.length - 1];
            html += `</tbody><tfoot><tr>
                <th>Posisi Terakhir (${esc(last.tgl_label)})</th>
                <th class="text-right">${fmtNum(last.gudang)}</th>
                <th class="text-right">${fmtNum(last.toko)}</th>
                <th class="text-right">${fmtNum(last.toko_gudang)}</th>
                <th class="text-right">${fmtNum(last.total)} PLU</th>
                <th class="text-right">${last.total > 0 ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '${last.tgl}')">Buka</button>` : '-'}</th>
            </tr></tfoot></table>`;
        } else if (meta.kind === 'plm') {
            html += `
                <th>Tanggal Snapshot</th>
                <th class="text-right">Titik Rak Plano Minus</th>
                <th class="text-right" style="width:120px">Rincian</th>
            </tr></thead><tbody>`;
            rows.forEach(r => {
                html += `
                    <tr>
                        <td class="pg-nowrap font-weight-bold">${esc(r.tgl_label)}</td>
                        <td class="text-right pg-nowrap font-weight-bold ${r.total > 0 ? 'pg-sl-low' : 'text-muted'}">${fmtNum(r.total)} rak</td>
                        <td class="text-right pg-nowrap">
                            ${r.total > 0
                                ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '${r.tgl}')">Lihat Rak</button>`
                                : '<span class="text-muted">-</span>'}
                        </td>
                    </tr>`;
            });
            const last = rows[rows.length - 1];
            html += `</tbody><tfoot><tr>
                <th>Posisi Terakhir (${esc(last.tgl_label)})</th>
                <th class="text-right">${fmtNum(last.total)} rak</th>
                <th class="text-right">${last.total > 0 ? `<button type="button" class="pg-num-link" onclick="PG.openKontrolDetail('${mod}', '${last.tgl}')">Buka</button>` : '-'}</th>
            </tr></tfoot></table>`;
        }

        $('#pgKontrolRekapBody').html(html);
    }

    function exportKontrolRekapCsv() {
        if (!state.kontrol || !state.kontrol.rekap) return;
        const mod = state.kontrolMod;
        const meta = KONTROL_META[mod] || KONTROL_META.slp;
        const rows = state.kontrol.rekap[mod] || [];
        if (!rows.length) return;

        let lines = [];
        if (meta.kind === 'slp') {
            lines.push(['Tanggal', 'Jumlah SLP', 'Sudah Realisasi', 'Belum Realisasi', 'Batal', 'Penyelesaian (%)'].join(','));
            rows.forEach(r => lines.push([r.tgl, r.total, r.sudah, r.belum, r.batal, r.pct].join(',')));
        } else if (meta.kind === 'spb') {
            lines.push(['Tanggal', 'Total SPB', 'Sudah Realisasi', 'Turun Blm Realisasi', 'Belum Turun', 'Batal', 'Penyelesaian (%)'].join(','));
            rows.forEach(r => lines.push([r.tgl, r.total, r.sdh_realisasi, r.blm_realisasi, r.belum_turun, r.batal, r.pct].join(',')));
        } else if (meta.kind === 'stp') {
            lines.push(['Tanggal', 'Jumlah STP', 'Sudah Diturunkan', 'Belum Diturunkan', 'Penyelesaian (%)'].join(','));
            rows.forEach(r => lines.push([r.tgl, r.total, r.sudah, r.belum, r.pct].join(',')));
        } else if (meta.kind === 'lvp') {
            lines.push(['Tanggal', 'Gudang', 'Toko', 'Toko+Gudang', 'Total PLU'].join(','));
            rows.forEach(r => lines.push([r.tgl, r.gudang, r.toko, r.toko_gudang, r.total].join(',')));
        } else if (meta.kind === 'plm') {
            lines.push(['Tanggal', 'Jumlah Rak Minus'].join(','));
            rows.forEach(r => lines.push([r.tgl, r.total].join(',')));
        }

        const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `rekap_${mod}_${state.t1}_${state.t2}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    async function openKontrolDetail(mod, singleDate) {
        const meta = KONTROL_META[mod] || KONTROL_META.slp;
        let t1Use = singleDate || state.t1;
        let t2Use = singleDate || state.t2;

        if (!singleDate && meta.snapshot && state.kontrol && state.kontrol.totals) {
            const snapDate = (meta.kind === 'lvp')
                ? (state.kontrol.totals.lpp_minus && state.kontrol.totals.lpp_minus.snap_date)
                : (state.kontrol.totals.plano_minus && state.kontrol.totals.plano_minus.snap_date);
            if (snapDate) {
                t1Use = snapDate;
                t2Use = snapDate;
            }
        }

        const dateLabel = (t1Use === t2Use) ? `Tanggal ${t1Use}` : `Periode ${t1Use} s/d ${t2Use}`;
        showModalShell(meta.title, dateLabel);

        try {
            const url = `performa_gudang/api_kontrol.php?action=detail&module=${encodeURIComponent(mod)}&tanggal1=${encodeURIComponent(t1Use)}&tanggal2=${encodeURIComponent(t2Use)}`;
            const res = await fetch(url);
            const json = await res.json();
            if (!json.ok) {
                $('#pgModalBody').html(`<div class="pg-empty text-danger">${esc(json.error || 'Gagal memuat rincian')}</div>`);
                return;
            }
            state.kontrolModalRows = json.data || [];
            state.kontrolModalMod = mod;
            state.kontrolModalFilter = 'ALL';
            state.kontrolModalSearch = '';
            renderKontrolModalContent();
        } catch (e) {
            $('#pgModalBody').html('<div class="pg-empty text-danger">Tidak dapat memuat rincian kontrol gudang.</div>');
        }
    }

    function getKontrolFilterOptions(kind, rows) {
        const countBy = (field, val) => rows.filter(r => r[field] === val).length;
        if (kind === 'slp') {
            return [
                { key: 'ALL',   label: `Semua (${rows.length})` },
                { key: 'BELUM', label: `Belum (${countBy('status', 'BELUM')})` },
                { key: 'SUDAH', label: `Sudah (${countBy('status', 'SUDAH')})` },
                { key: 'BATAL', label: `Batal (${countBy('status', 'BATAL')})` }
            ];
        }
        if (kind === 'spb') {
            return [
                { key: 'ALL',           label: `Semua (${rows.length})` },
                { key: 'BELUM TURUN',   label: `Belum Turun (${countBy('status', 'BELUM TURUN')})` },
                { key: 'BLM REALISASI', label: `Blm Realisasi (${countBy('status', 'BLM REALISASI')})` },
                { key: 'REALISASI',     label: `Realisasi (${countBy('status', 'REALISASI')})` },
                { key: 'BATAL',         label: `Batal (${countBy('status', 'BATAL')})` }
            ];
        }
        if (kind === 'stp') {
            return [
                { key: 'ALL',   label: `Semua (${rows.length})` },
                { key: 'BELUM', label: `Belum (${countBy('status', 'BELUM')})` },
                { key: 'SUDAH', label: `Sudah (${countBy('status', 'SUDAH')})` }
            ];
        }
        if (kind === 'lvp') {
            return [
                { key: 'ALL',         label: `Semua (${rows.length})` },
                { key: 'GUDANG',      label: `Gudang (${countBy('area', 'GUDANG')})` },
                { key: 'TOKO',        label: `Toko (${countBy('area', 'TOKO')})` },
                { key: 'TOKO+GUDANG', label: `Toko+Gudang (${countBy('area', 'TOKO+GUDANG')})` }
            ];
        }
        return [];
    }

    function filterKontrolModalRows() {
        const mod = state.kontrolModalMod;
        const meta = KONTROL_META[mod] || KONTROL_META.slp;
        const f = state.kontrolModalFilter;
        const q = (state.kontrolModalSearch || '').trim().toLowerCase();

        return (state.kontrolModalRows || []).filter(r => {
            if (f !== 'ALL') {
                const field = (meta.kind === 'lvp') ? 'area' : 'status';
                if (r[field] !== f) return false;
            }
            if (q) {
                const hay = Object.values(r).join(' ').toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function renderKontrolModalContent() {
        const mod = state.kontrolModalMod;
        const meta = KONTROL_META[mod] || KONTROL_META.slp;
        const allRows = state.kontrolModalRows || [];

        if (!allRows.length) {
            $('#pgModalBody').html('<div class="pg-empty">Tidak ada data pada kriteria dan tanggal ini.</div>');
            return;
        }

        const opts = getKontrolFilterOptions(meta.kind, allRows);
        const filterHtml = opts.length ? `
            <div class="pg-switch pg-switch-sm" id="pgMdlCtrlFilter">
                ${opts.map(o => `<button type="button" class="pg-switch-btn ${state.kontrolModalFilter === o.key ? 'active' : ''}" data-f="${esc(o.key)}">${esc(o.label)}</button>`).join('')}
            </div>
        ` : `<div><span class="small text-muted">Total ${fmtNum(allRows.length)} baris</span></div>`;

        const shell = `
            <div class="pg-modal-toolbar">
                ${filterHtml}
                <div class="d-flex align-items-center" style="gap:8px">
                    <input type="text" id="pgMdlCtrlSearch" class="pg-modal-search" placeholder="Cari PLU, barang, rak, petugas..." value="${esc(state.kontrolModalSearch)}">
                    <button type="button" class="pg-btn pg-btn-secondary" onclick="PG.exportKontrolDetailCsv()">
                        <i class="fas fa-download mr-1"></i> Unduh CSV
                    </button>
                </div>
            </div>
            <div class="table-responsive" id="pgMdlCtrlTableWrap"></div>
        `;
        $('#pgModalBody').html(shell);

        $('#pgMdlCtrlFilter').on('click', '.pg-switch-btn', function () {
            $('#pgMdlCtrlFilter .pg-switch-btn').removeClass('active');
            $(this).addClass('active');
            state.kontrolModalFilter = this.dataset.f;
            renderKontrolModalTableOnly();
        });

        $('#pgMdlCtrlSearch').on('input', function () {
            state.kontrolModalSearch = this.value;
            renderKontrolModalTableOnly();
        });

        renderKontrolModalTableOnly();
    }

    function statusTagHtml(st) {
        if (st === 'BELUM' || st === 'BELUM TURUN') return `<span class="pg-short-btn" style="cursor:default">${esc(st)}</span>`;
        if (st === 'BLM REALISASI') return `<span class="pg-tag pg-tag-amb">${esc(st)}</span>`;
        if (st === 'SUDAH' || st === 'REALISASI') return `<span class="pg-tag pg-tag-cod">${esc(st)}</span>`;
        return `<span class="pg-tag">${esc(st)}</span>`;
    }

    function renderKontrolModalTableOnly() {
        const mod = state.kontrolModalMod;
        const meta = KONTROL_META[mod] || KONTROL_META.slp;
        const rows = filterKontrolModalRows();

        if (!rows.length) {
            $('#pgMdlCtrlTableWrap').html('<div class="pg-empty">Tidak ada baris yang cocok dengan pencarian.</div>');
            return;
        }

        let html = '<table class="table table-sm table-dark pg-table mb-0"><thead><tr>';
        if (meta.kind === 'slp') {
            html += `
                <th>No</th>
                <th>ID SLP</th>
                <th>Waktu Buat</th>
                <th>Lokasi Rak</th>
                <th>PLU</th>
                <th>Nama Barang</th>
                <th class="text-right">Ctn</th>
                <th class="text-right">Pcs</th>
                <th>Kedaluwarsa</th>
                <th>Status</th>
                <th>Waktu Realisasi</th>
                <th>Petugas HH</th>
            </tr></thead><tbody>`;
            rows.forEach((r, i) => {
                html += `
                    <tr class="${r.status === 'BELUM' ? 'pg-shortage-tr' : ''}">
                        <td class="text-muted pg-nowrap">${i + 1}</td>
                        <td class="pg-code pg-nowrap">${esc(r.slp_id)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.create_dt)}</td>
                        <td class="pg-code font-weight-bold pg-nowrap">${esc(r.lokasi)}</td>
                        <td class="pg-code pg-nowrap">${esc(r.plu)}</td>
                        <td>${esc(r.deskripsi)}</td>
                        <td class="text-right pg-nowrap font-weight-bold">${fmtNum(r.ctn)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.pcs)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.exp_date)}</td>
                        <td class="pg-nowrap">${statusTagHtml(r.status)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.jam_realisasi)}</td>
                        <td class="pg-nowrap">${esc(r.user_hh)}</td>
                    </tr>`;
            });
            html += '</tbody></table>';
        } else if (meta.kind === 'spb') {
            html += `
                <th>No</th>
                <th>ID SPB</th>
                <th>Waktu Buat</th>
                <th>Area</th>
                <th>Rak Asal</th>
                <th>Rak Tujuan</th>
                <th>PLU</th>
                <th>Nama Barang</th>
                <th class="text-right">Qty SPB</th>
                <th>Jenis</th>
                <th>Status</th>
                <th>Jam Turun</th>
                <th>Jam Realisasi</th>
                <th>Petugas HH</th>
            </tr></thead><tbody>`;
            rows.forEach((r, i) => {
                const isPend = (r.status === 'BELUM TURUN' || r.status === 'BLM REALISASI');
                html += `
                    <tr class="${isPend ? 'pg-shortage-tr' : ''}">
                        <td class="text-muted pg-nowrap">${i + 1}</td>
                        <td class="pg-code pg-nowrap">${esc(r.spb_id)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.create_dt)}</td>
                        <td class="pg-nowrap"><span class="pg-tag">${esc(r.lok)}</span></td>
                        <td class="pg-code pg-nowrap">${esc(r.lokasi_asal)}</td>
                        <td class="pg-code font-weight-bold pg-nowrap">${esc(r.lokasi_tujuan)}</td>
                        <td class="pg-code pg-nowrap">${esc(r.plu)}</td>
                        <td>${esc(r.deskripsi)}</td>
                        <td class="text-right pg-nowrap font-weight-bold">${fmtNum(r.qty_spb)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.jenis)}</td>
                        <td class="pg-nowrap">${statusTagHtml(r.status)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.jam_turun)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.jam_realisasi)}</td>
                        <td class="pg-nowrap">${esc(r.user_hh)}</td>
                    </tr>`;
            });
            html += '</tbody></table>';
        } else if (meta.kind === 'stp') {
            html += `
                <th>No</th>
                <th>ID STP</th>
                <th>No Dokumen</th>
                <th>Lokasi Rak</th>
                <th>PLU</th>
                <th>Nama Barang</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Frac</th>
                <th>Batas Turun</th>
                <th>Status</th>
                <th>Waktu Buat</th>
                <th>Petugas / Realisasi</th>
            </tr></thead><tbody>`;
            rows.forEach((r, i) => {
                html += `
                    <tr class="${r.status === 'BELUM' ? 'pg-shortage-tr' : ''}">
                        <td class="text-muted pg-nowrap">${i + 1}</td>
                        <td class="pg-code pg-nowrap">${esc(r.stp_id)}</td>
                        <td class="pg-code pg-nowrap">${esc(r.nodoc)}</td>
                        <td class="pg-code font-weight-bold pg-nowrap">${esc(r.lokasi)}</td>
                        <td class="pg-code pg-nowrap">${esc(r.plu)}</td>
                        <td>${esc(r.deskripsi)}</td>
                        <td class="text-right pg-nowrap font-weight-bold">${fmtNum(r.qty)}</td>
                        <td class="text-right pg-nowrap text-muted">${fmtNum(r.frac)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.batas_turun)}</td>
                        <td class="pg-nowrap">${statusTagHtml(r.status)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.create_dt)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.modify_by)} (${esc(r.modify_dt)})</td>
                    </tr>`;
            });
            html += '</tbody></table>';
        } else if (meta.kind === 'lvp') {
            const isMin = (mod === 'lpp_minus');
            html += `
                <th>No</th>
                <th>Div/Dept</th>
                <th>Area</th>
                <th>PLU</th>
                <th>Nama Barang</th>
                <th>Satuan</th>
                <th>Tag</th>
                <th>Disp Toko</th>
                <th>Disp OMI</th>
                <th class="text-right">Qty LPP</th>
                <th class="text-right">Qty Plano</th>
                <th class="text-right">Plano - LPP</th>
                <th class="text-right">Pick (Klik/OMI/TMI)</th>
                <th class="text-right">Selisih Murni</th>
                <th class="text-right">ACost/Pcs</th>
            </tr></thead><tbody>`;
            rows.forEach((r, i) => {
                html += `
                    <tr>
                        <td class="text-muted pg-nowrap">${i + 1}</td>
                        <td class="pg-code pg-nowrap text-muted">${esc(r.div)}.${esc(r.dept)}.${esc(r.katb)}</td>
                        <td class="pg-nowrap"><span class="pg-tag ${r.area === 'GUDANG' ? 'pg-tag-cod' : 'pg-tag-amb'}">${esc(r.area)}</span></td>
                        <td class="pg-code font-weight-bold pg-nowrap">${esc(r.plu)}</td>
                        <td>${esc(r.deskripsi)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.unit)}/${fmtNum(r.frac)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.tag)}</td>
                        <td class="pg-code pg-nowrap text-muted">${esc(r.display_toko)}</td>
                        <td class="pg-code pg-nowrap text-muted">${esc(r.display_omi)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.lpp_qty)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.plano_qty)}</td>
                        <td class="text-right pg-nowrap">${fmtNum(r.selisih)}</td>
                        <td class="text-right pg-nowrap text-muted">${fmtNum(r.picking_klik)} / ${fmtNum(r.picking_omi)} / ${fmtNum(r.picking_tmi)}</td>
                        <td class="text-right pg-nowrap font-weight-bold ${isMin ? 'pg-sl-low' : 'pg-sl-mid'}">${fmtNum(r.selisih_murni)}</td>
                        <td class="text-right pg-nowrap text-muted">${fmtRp(r.acost_pcs)}</td>
                    </tr>`;
            });
            html += '</tbody></table>';
        } else if (meta.kind === 'plm') {
            html += `
                <th>No</th>
                <th>Lokasi Rak</th>
                <th>Area</th>
                <th>Divisi</th>
                <th>PLU</th>
                <th>Nama Barang</th>
                <th class="text-right">Qty Plano</th>
                <th>Waktu Snapshot</th>
            </tr></thead><tbody>`;
            rows.forEach((r, i) => {
                html += `
                    <tr class="pg-shortage-tr">
                        <td class="text-muted pg-nowrap">${i + 1}</td>
                        <td class="pg-code font-weight-bold pg-nowrap">${esc(r.lokasi_rak)}</td>
                        <td class="pg-nowrap"><span class="pg-tag">${esc(r.jenis)}</span></td>
                        <td class="pg-code pg-nowrap text-muted">${esc(r.divisi)}</td>
                        <td class="pg-code font-weight-bold pg-nowrap">${esc(r.plu)}</td>
                        <td>${esc(r.deskripsi)}</td>
                        <td class="text-right pg-nowrap font-weight-bold pg-sl-low">${fmtNum(r.qty_plano)}</td>
                        <td class="pg-nowrap text-muted">${esc(r.create_dt)}</td>
                    </tr>`;
            });
            html += '</tbody></table>';
        }

        $('#pgMdlCtrlTableWrap').html(html);
    }

    function exportKontrolDetailCsv() {
        const rows = filterKontrolModalRows();
        if (!rows.length) return;
        const keys = Object.keys(rows[0]);
        const lines = [keys.join(',')];
        rows.forEach(r => {
            lines.push(keys.map(k => `"${String(r[k] ?? '').replace(/"/g, '""')}"`).join(','));
        });
        const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `rincian_${state.kontrolModalMod}_${state.t1}_${state.t2}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    window.PG = {
        openKpiModal,
        openStatusModal,
        openCellModal,
        openShortageModal,
        openUserModal,
        togglePbItems,
        filterShortOnly,
        scrollToSection,
        openKontrolDetail,
        exportKontrolDetailCsv
    };
})();
