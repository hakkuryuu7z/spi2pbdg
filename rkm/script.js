/**
 * Generator Template Jadwal RKM — SPI BDG 2P
 * Spatial Kelurahan/Kecamatan + GPS Nearest-Neighbor Routing,
 * Automatic Oldest-Gap Cycle Refill, Interactive Preview, and SheetJS/CSV Export.
 */
var RKM = (function () {
    'use strict';

    var ALIAS_STORAGE_KEY = 'spi2p_rkm_advisor_aliases_v1';
    var WILAYAH_STORAGE_KEY = 'spi2p_rkm_wilayah_per_tgl_v1';
    var WILAYAH_ROUTE_STORAGE_KEY = 'spi2p_rkm_pic_routes_v1';
    var HARI_ID = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    var state = {
        allMembers: [],
        picsMeta: [],
        selectedPics: {},
        advisorAliases: {},
        generatedRows: [],
        activePicTab: 'ALL',
        currentPage: 1,
        pageSize: 45,
        nextRowUid: 1,
        wilayahPerTanggal: {}, // legacy
        wilayahExpanded: {}, // legacy
        picRoutes: {}, // { PIC: { mode:'auto'|'manual', startKec:'', startKel:'', sequence:['KEC|KEL'] } }
        seqDraft: {}, // { PIC: { kec:'', kel:'' } }
        wilayahIndex: null, // { kecList, tree }
        activeView: 'table',
        map: null,
        mapLayers: null
    };

    /* ======================================================================
       1. INITIALIZATION & SETTINGS PERSISTENCE
       ====================================================================== */
    function loadSavedAliases() {
        try {
            var raw = localStorage.getItem(ALIAS_STORAGE_KEY);
            if (raw) {
                var parsed = JSON.parse(raw);
                if (parsed && typeof parsed === 'object') {
                    state.advisorAliases = parsed;
                }
            }
        } catch (e) {}
    }

    function saveAliases() {
        try {
            localStorage.setItem(ALIAS_STORAGE_KEY, JSON.stringify(state.advisorAliases));
        } catch (e) {}
    }
    function loadWilayahPerTanggal() {
        try {
            var raw = localStorage.getItem(WILAYAH_STORAGE_KEY);
            if (raw) {
                var obj = JSON.parse(raw);
                if (obj && typeof obj === 'object') {
                    Object.keys(obj).forEach(function (k) {
                        state.wilayahPerTanggal[k] = new Set(obj[k] || []);
                    });
                }
            }
        } catch (e) {}
    }
    function saveWilayahPerTanggal() {
        try {
            var plain = {};
            Object.keys(state.wilayahPerTanggal).forEach(function (k) {
                plain[k] = Array.from(state.wilayahPerTanggal[k] || []);
            });
            localStorage.setItem(WILAYAH_STORAGE_KEY, JSON.stringify(plain));
        } catch (e) {}
    }
    function wilayahKey(dateYmd, pic) { return dateYmd + '|' + pic; }

    function formatYmd(dateObj) {
        var y = dateObj.getFullYear();
        var m = String(dateObj.getMonth() + 1).padStart(2, '0');
        var d = String(dateObj.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function parseYmd(ymd) {
        var parts = String(ymd || '').split('-');
        if (parts.length !== 3) return null;
        return new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    }

    function diffCalendarDays(ymdA, ymdB) {
        var a = parseYmd(ymdA);
        var b = parseYmd(ymdB);
        if (!a || !b) return 0;
        var ms = b.getTime() - a.getTime();
        return Math.round(ms / 86400000);
    }

    function getDayName(ymd) {
        var dt = parseYmd(ymd);
        return dt ? HARI_ID[dt.getDay()] : '';
    }

    function getWorkingDates(startYmd, endYmd, skipSunday) {
        var start = parseYmd(startYmd);
        var end = parseYmd(endYmd);
        if (!start || !end || start > end) return [];

        var list = [];
        var cur = new Date(start.getTime());
        var safety = 0;
        while (cur <= end && safety < 370) {
            if (!skipSunday || cur.getDay() !== 0) {
                list.push(formatYmd(cur));
            }
            cur.setDate(cur.getDate() + 1);
            safety++;
        }
        return list;
    }

    function setDatePreset(mode) {
        var now = new Date();
        var start = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
        var end;

        if (mode === '7d') {
            end = new Date(start.getTime());
            end.setDate(end.getDate() + 6);
        } else if (mode === '14d') {
            end = new Date(start.getTime());
            end.setDate(end.getDate() + 13);
        } else if (mode === 'rest_month') {
            start = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            if (end <= start) {
                start = new Date(now.getFullYear(), now.getMonth() + 1, 1);
                end = new Date(now.getFullYear(), now.getMonth() + 2, 0);
            }
        } else if (mode === 'next_month') {
            if (now.getDate() >= 25) {
                start = new Date(now.getFullYear(), now.getMonth() + 1, 1);
                end = new Date(now.getFullYear(), now.getMonth() + 2, 0);
            } else {
                start = new Date(now.getFullYear(), now.getMonth(), 1);
                end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            }
        }

        $('#rkmStartDate').val(formatYmd(start));
        $('#rkmEndDate').val(formatYmd(end));
        updateDayCountBadge();
    }

    function updateDayCountBadge() {
        var s = $('#rkmStartDate').val();
        var e = $('#rkmEndDate').val();
        var skipSun = $('#rkmSkipSunday').is(':checked');
        var dates = getWorkingDates(s, e, skipSun);
        $('#rkmActiveDaysBadge').text(dates.length + ' hari aktif');
        renderWilayahCalendar();
        updateStepVisibility();
    }

    function updateStepVisibility() {
        var dates = getWorkingDates($('#rkmStartDate').val(), $('#rkmEndDate').val(), $('#rkmSkipSunday').is(':checked'));
        var hasDate = dates.length > 0;
        var hasPic = (state.picsMeta || []).some(function (p) {
            return !!state.selectedPics[p.pic] && p.pic !== 'TANPA_PIC';
        });
        var ready = hasDate && hasPic;

        $('#rkmSetupHint').toggle(!ready);
        $('#rkmGroupQuota, #rkmGroupRouteMode, #rkmGroupTypes, #rkmGenerateBar').toggle(ready);
        $('.rkm-workbench').toggleClass('is-setup', ready);
        if (!state.generatedRows.length) {
            $('#rkmPreviewPanel').hide();
            $('.rkm-workbench').removeClass('is-preview');
        }
        if (ready) {
            renderWilayahCalendar();
        } else {
            $('#rkmWilayahSection').attr('hidden', true).hide();
        }
    }

    function setQuota(val) {
        var n = parseInt(val, 10) || 15;
        $('#rkmQuotaPerDay').val(n);
        syncQuotaChips(n);
    }

    function syncQuotaChips(val) {
        $('.rkm-q-chip').each(function () {
            var btnVal = parseInt($(this).text(), 10);
            $(this).toggleClass('is-active', btnVal === val);
        });
    }

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showToast(icon, title, text) {
        if (typeof window.Swal !== 'undefined') {
            window.Swal.fire({
                icon: icon,
                title: title,
                text: text || '',
                confirmButtonColor: '#FF7A59'
            });
        } else {
            alert(title + (text ? '\n' + text : ''));
        }
    }

    /* ======================================================================
       2. LOAD DATA MEMBER & PIC FROM POSTGRESQL API
       ====================================================================== */
    function loadMembers(isManualRefresh) {
        var $btn = $('#btnReloadMembers');
        $btn.find('i').addClass('fa-spin');
        $('#rkmDbStatusText').text('Mengambil data member & status sleeper...');

        $.ajax({
            url: 'rkm/api_get_members_rkm.php',
            type: 'GET',
            dataType: 'json',
            cache: false,
            success: function (res) {
                $btn.find('i').removeClass('fa-spin');
                if (!res || res.status !== 'success') {
                    $('#rkmDbStatusText').text('Gagal memuat data member.');
                    showToast('error', 'Gagal Memuat Member', (res && res.message) || 'Terjadi kesalahan pada API.');
                    return;
                }

                state.allMembers = res.members || [];
                state.picsMeta = res.pics || [];

                // Jangan auto-pilih PIC: user memilih sendiri setelah menentukan tanggal
                if (Object.keys(state.selectedPics).length === 0) {
                    state.picsMeta.forEach(function (p) {
                        state.selectedPics[p.pic] = false;
                    });
                }

                state.picsMeta.forEach(function (p) {
                    if (!state.advisorAliases[p.pic]) {
                        state.advisorAliases[p.pic] = p.pic;
                    }
                });

                $('#rkmDbStatusText').text(
                    new Intl.NumberFormat('id-ID').format(state.allMembers.length) +
                    ' member ditemukan (' + state.picsMeta.length + ' PIC)'
                );

                renderPicList();
                updateStepVisibility();

                if (isManualRefresh && state.generatedRows.length > 0) {
                    generateSchedule();
                }
            },
            error: function (xhr) {
                $btn.find('i').removeClass('fa-spin');
                $('#rkmDbStatusText').text('Koneksi ke database gagal.');
                showToast('error', 'Koneksi Gagal', 'Tidak dapat mengambil daftar member RKM (' + xhr.status + ').');
            }
        });
    }

    function getCheckedMemberTypes() {
        var map = {};
        $('.rkm-type-cb:checked').each(function () {
            map[$(this).val()] = true;
        });
        return map;
    }

    function renderPicList() {
        var $wrap = $('#rkmPicList');
        if (!state.picsMeta.length) {
            $wrap.html('<div class="rkm-skeleton-box">Tidak ada data PIC member di cabang 2P.</div>');
            return;
        }

        var allowedTypes = getCheckedMemberTypes();

        // Hitung member aktif sesuai filter tipe yang sedang dicentang
        var filteredCountsByPic = {};
        state.allMembers.forEach(function (m) {
            if (!allowedTypes[m.tipe_member]) return;
            filteredCountsByPic[m.pic] = (filteredCountsByPic[m.pic] || 0) + 1;
        });

        var html = state.picsMeta.map(function (p) {
            var pic = p.pic;
            var isChecked = !!state.selectedPics[pic];
            var activeCount = filteredCountsByPic[pic] || 0;
            var aliasVal = state.advisorAliases[pic] || pic;

            return (
                '<div class="rkm-pic-card' + (isChecked ? ' is-selected' : '') + '" data-pic-card="' + escapeHtml(pic) + '">' +
                    '<label class="rkm-pic-main">' +
                        '<input type="checkbox" class="rkm-pic-cb" data-pic="' + escapeHtml(pic) + '"' + (isChecked ? ' checked' : '') + '>' +
                        '<div class="rkm-pic-info">' +
                            '<div class="rkm-pic-title-line">' +
                                '<span class="rkm-pic-code">' + escapeHtml(pic) + '</span>' +
                                '<span class="rkm-pic-total">' + activeCount + ' member</span>' +
                            '</div>' +
                            '<div class="rkm-pic-subcounts" title="Sleeper: ' + p.sleeper + ' | Belum Aktivasi: ' + p.belum_aktivasi + ' | Aktif: ' + p.aktif + '">' +
                                'S:' + p.sleeper + ' &middot; BA:' + p.belum_aktivasi + ' &middot; A:' + p.aktif + ' &middot; ' + p.jml_kecamatan + ' kec' +
                            '</div>' +
                        '</div>' +
                    '</label>' +
                    '<div class="rkm-pic-alias-wrap">' +
                        '<input type="text" class="rkm-pic-alias-input" data-alias-pic="' + escapeHtml(pic) + '" ' +
                               'value="' + escapeHtml(aliasVal) + '" placeholder="Username" title="Advisor (Username) di file template untuk PIC ' + escapeHtml(pic) + '">' +
                    '</div>' +
                '</div>'
            );
        }).join('');

        $wrap.html(html);

        $wrap.find('.rkm-pic-cb').on('change', function () {
            var pic = $(this).attr('data-pic');
            var checked = $(this).is(':checked');
            state.selectedPics[pic] = checked;
            $(this).closest('.rkm-pic-card').toggleClass('is-selected', checked);
            renderWilayahCalendar();
            updateStepVisibility();
        });

        $wrap.find('.rkm-pic-alias-input').on('input change', function () {
            var pic = $(this).attr('data-alias-pic');
            var val = $(this).val().trim();
            state.advisorAliases[pic] = val || pic;
            saveAliases();
        });
    }

    function toggleAllPics(selectAll) {
        state.picsMeta.forEach(function (p) {
            state.selectedPics[p.pic] = selectAll ? (p.pic !== 'TANPA_PIC') : false;
        });
        renderPicList();
        renderWilayahCalendar();
        updateStepVisibility();
    }

    /* ======================================================================
       2b. WILAYAH INDEX & PER-TANGGAL ASSIGNMENT
       ====================================================================== */
    function buildWilayahIndex() {
        if (!state.allMembers.length) return { tree: {}, kecList: [] };
        var tree = {}; // kec -> { kelSet: {}, count }
        state.allMembers.forEach(function (m) {
            var kec = m.kecamatan || 'TANPA KECAMATAN';
            var kel = m.kelurahan || 'TANPA KELURAHAN';
            if (!tree[kec]) tree[kec] = { kelSet: {}, count: 0 };
            tree[kec].kelSet[kel] = (tree[kec].kelSet[kel] || 0) + 1;
            tree[kec].count++;
        });
        var kecList = Object.keys(tree).sort();
        state.wilayahIndex = { tree: tree, kecList: kecList };
        return state.wilayahIndex;
    }
    function getRouteCfg(pic) {
        if (!state.picRoutes[pic]) {
            state.picRoutes[pic] = { mode: 'auto', startKec: '', startKel: '', sequence: [] };
        }
        return state.picRoutes[pic];
    }
    function loadRoutes() {
        try {
            var raw = localStorage.getItem(WILAYAH_ROUTE_STORAGE_KEY);
            if (raw) {
                var obj = JSON.parse(raw);
                if (obj && typeof obj === 'object') state.picRoutes = obj;
            }
        } catch (e) {}
    }
    function saveRoutes() {
        try { localStorage.setItem(WILAYAH_ROUTE_STORAGE_KEY, JSON.stringify(state.picRoutes)); } catch (e) {}
    }
    function renderWilayahCalendar() {
        var $sec = $('#rkmWilayahSection');
        var $list = $('#rkmWilayahCalendar');
        if (!$sec.length) return;
        var chosenPics = (state.picsMeta || []).map(function (p) { return p.pic; }).filter(function (pic) { return !!state.selectedPics[pic]; });
        var dates = getWorkingDates($('#rkmStartDate').val(), $('#rkmEndDate').val(), $('#rkmSkipSunday').is(':checked'));
        if (!chosenPics.length || !state.allMembers.length || !dates.length || !$('.rkm-workbench').hasClass('is-setup')) {
            $sec.attr('hidden', true).hide();
            $list.empty();
            return;
        }
        $sec.removeAttr('hidden').show();
        buildWilayahIndex();
        var tree = state.wilayahIndex.tree;
        var kecList = state.wilayahIndex.kecList;
        var html = '';
        chosenPics.forEach(function (pic) {
            var cfg = getRouteCfg(pic);
            var totalMember = state.allMembers.filter(function (m) { return m.pic === pic; }).length;
            html += '<div class="rkm-route-card">';
            html += '<div class="rkm-route-card-head"><div><span class="rkm-route-pic">' + escapeHtml(pic) + '</span><span class="rkm-route-count">' + totalMember + ' member</span></div><div class="rkm-route-mode">';
            html += '<label class="rkm-route-radio"><input type="radio" name="rkmMode_' + escapeHtml(pic) + '" value="auto" ' + (cfg.mode !== 'manual' ? 'checked' : '') + ' onchange="RKM.setRouteMode(\'' + escapeHtml(pic) + '\',\'auto\')"><span>Otomatis</span></label>';
            html += '<label class="rkm-route-radio"><input type="radio" name="rkmMode_' + escapeHtml(pic) + '" value="manual" ' + (cfg.mode === 'manual' ? 'checked' : '') + ' onchange="RKM.setRouteMode(\'' + escapeHtml(pic) + '\',\'manual\')"><span>Manual</span></label>';
            html += '</div></div>';
            if (cfg.mode !== 'manual') {
                html += '<div class="rkm-route-sub">Titik awal (opsional) — rute lanjut ke toko terdekat</div>';
                html += '<select class="rkm-select rkm-select-sm rkm-route-select" onchange="RKM.setStartKec(\'' + escapeHtml(pic) + '\', this.value)"><option value="">Mulai dari semua wilayah (auto)</option>';
                kecList.forEach(function (kec) { html += '<option value="' + escapeHtml(kec) + '"' + (cfg.startKec === kec ? ' selected' : '') + '>' + escapeHtml(kec) + ' (' + tree[kec].count + ')</option>'; });
                html += '</select>';
                if (cfg.startKec) {
                    var kelList = Object.keys(tree[cfg.startKec].kelSet).sort();
                    html += '<select class="rkm-select rkm-select-sm rkm-route-select" onchange="RKM.setStartKel(\'' + escapeHtml(pic) + '\', this.value)"><option value="">Semua kelurahan di ' + escapeHtml(cfg.startKec) + '</option>';
                    kelList.forEach(function (kel) { html += '<option value="' + escapeHtml(kel) + '"' + (cfg.startKel === kel ? ' selected' : '') + '>' + escapeHtml(kel) + ' (' + tree[cfg.startKec].kelSet[kel] + ')</option>'; });
                    html += '</select>';
                }
            } else {
                var draft = state.seqDraft[pic] || { kec: kecList[0] || '', kel: '' };
                if (!state.seqDraft[pic]) state.seqDraft[pic] = draft;
                html += '<div class="rkm-route-sub">Urutan kecamatan/kelurahan yang ingin dikunjungi</div>';
                html += '<div class="rkm-seq-add">';
                html += '<select class="rkm-select rkm-select-sm rkm-route-select" onchange="RKM.setSeqDraftKec(\'' + escapeHtml(pic) + '\', this.value)">';
                kecList.forEach(function (kec) { html += '<option value="' + escapeHtml(kec) + '"' + (draft.kec === kec ? ' selected' : '') + '>' + escapeHtml(kec) + '</option>'; });
                html += '</select>';
                var kelDraftList = draft.kec && tree[draft.kec] ? Object.keys(tree[draft.kec].kelSet).sort() : [];
                html += '<select class="rkm-select rkm-select-sm rkm-route-select" onchange="RKM.setSeqDraftKel(\'' + escapeHtml(pic) + '\', this.value)"><option value="">Semua kelurahan</option>';
                kelDraftList.forEach(function (kel) { html += '<option value="' + escapeHtml(kel) + '"' + (draft.kel === kel ? ' selected' : '') + '>' + escapeHtml(kel) + '</option>'; });
                html += '</select>';
                html += '<button type="button" class="rkm-btn rkm-btn-secondary" style="height:30px;padding:0 9px" onclick="RKM.addSequence(\'' + escapeHtml(pic) + '\')" title="Tambah ke urutan"><i class="fas fa-plus"></i></button>';
                html += '</div>';
                html += '<div class="rkm-seq-list">';
                if (!cfg.sequence.length) html += '<span class="rkm-seq-empty">Belum ada urutan — kosong = otomatis.</span>';
                cfg.sequence.forEach(function (key, idx) {
                    var parts = key.split('|');
                    var label = parts[0] + (parts[1] ? ' › ' + parts[1] : '');
                    html += '<span class="rkm-seq-chip">' + (idx + 1) + '. ' + escapeHtml(label) + ' <button type="button" class="rkm-seq-rm" onclick="RKM.removeSequence(\'' + escapeHtml(pic) + '\',' + idx + ')">&times;</button></span>';
                });
                html += '</div>';
            }
            html += '</div>';
        });
        $list.html(html);
    }
    function setRouteMode(pic, mode) { getRouteCfg(pic).mode = mode; saveRoutes(); renderWilayahCalendar(); }
    function setStartKec(pic, kec) { var cfg = getRouteCfg(pic); cfg.startKec = kec || ''; cfg.startKel = ''; saveRoutes(); renderWilayahCalendar(); }
    function setStartKel(pic, kel) { getRouteCfg(pic).startKel = kel || ''; saveRoutes(); renderWilayahCalendar(); }
    function setSeqDraftKec(pic, kec) { state.seqDraft[pic] = { kec: kec, kel: '' }; renderWilayahCalendar(); }
    function setSeqDraftKel(pic, kel) { var d = state.seqDraft[pic] || { kec: '', kel: '' }; d.kel = kel; state.seqDraft[pic] = d; }
    function addSequence(pic) {
        var draft = state.seqDraft[pic] || {};
        if (!draft.kec) return;
        var cfg = getRouteCfg(pic);
        var key = draft.kec + '|' + (draft.kel || '');
        if (cfg.sequence.indexOf(key) === -1) cfg.sequence.push(key);
        saveRoutes();
        renderWilayahCalendar();
    }
    function removeSequence(pic, idx) {
        var cfg = getRouteCfg(pic);
        cfg.sequence.splice(idx, 1);
        saveRoutes();
        renderWilayahCalendar();
    }
    function resetWilayahPerTanggal() {
        state.picRoutes = {};
        state.seqDraft = {};
        try { localStorage.removeItem(WILAYAH_ROUTE_STORAGE_KEY); } catch (e) {}
        renderWilayahCalendar();
    }
    function reorderRouteByPicSetting(route, pic, prioritizeSleeper) {
        var cfg = state.picRoutes[pic];
        if (!cfg || !route.length) return route;
        if (cfg.mode === 'manual' && cfg.sequence && cfg.sequence.length) {
            var used = {};
            var out = [];
            cfg.sequence.forEach(function (key) {
                var parts = key.split('|');
                var kec = parts[0], kel = parts[1] || '';
                route.forEach(function (m) {
                    if (used[m.kode_member]) return;
                    if (m.kecamatan === kec && (!kel || m.kelurahan === kel)) {
                        used[m.kode_member] = true;
                        out.push(m);
                    }
                });
            });
            if (!out.length) return route;
            var rest = route.filter(function (m) { return !used[m.kode_member]; });
            var last = out[out.length - 1];
            return out.concat(chainStoresNearestNeighbor(rest, last.lat, last.lng, prioritizeSleeper));
        }
        if (cfg.startKec) {
            var start = route.filter(function (m) { return m.kecamatan === cfg.startKec && (!cfg.startKel || m.kelurahan === cfg.startKel); });
            if (!start.length) return route;
            var startSet = {};
            start.forEach(function (m) { startSet[m.kode_member] = true; });
            var rest2 = route.filter(function (m) { return !startSet[m.kode_member]; });
            start = chainStoresNearestNeighbor(start, null, null, prioritizeSleeper);
            var last2 = start[start.length - 1];
            return start.concat(chainStoresNearestNeighbor(rest2, last2.lat, last2.lng, prioritizeSleeper));
        }
        return route;
    }

    /* ======================================================================
       2c. MAP / LEAFLET
       ====================================================================== */
    var PIC_COLORS = ['#FF7A59','#7FB3D5','#6EE7B7','#F5B971','#C084FC','#F472B6','#60A5FA','#FBBF24'];
    function getPicColor(pic) {
        var idx = 0;
        for (var i = 0; i < pic.length; i++) idx += pic.charCodeAt(i);
        return PIC_COLORS[idx % PIC_COLORS.length];
    }
    function switchView(view) {
        state.activeView = view;
        $('.rkm-view-tab').removeClass('is-active');
        $('.rkm-view-tab[data-view="' + view + '"]').addClass('is-active');
        if (view === 'map') {
            $('#rkmTableContainer').attr('hidden', true).hide();
            $('#rkmFilterBar').attr('hidden', true).hide();
            $('#rkmMapContainer').removeAttr('hidden').show();
            setTimeout(function () { initMapIfNeeded(); renderMap(); }, 80);
        } else {
            $('#rkmMapContainer').attr('hidden', true).hide();
            $('#rkmFilterBar').removeAttr('hidden').show();
            $('#rkmTableContainer').removeAttr('hidden').show();
        }
    }

    function backToSettings() {
        $('#rkmPreviewPanel').hide();
        $('.rkm-workbench').removeClass('is-preview');
        $('.rkm-config-panel').show();
        updateStepVisibility();
        try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (e) {}
    }
    function initMapIfNeeded() {
        if (typeof L === 'undefined') return null;
        var el = document.getElementById('rkmLeafletMap');
        if (!el) return null;
        if (!state.map) {
            state.map = L.map('rkmLeafletMap', { zoomControl: true }).setView([-6.92, 107.60], 11);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OSM', maxZoom: 19 }).addTo(state.map);
            state.mapLayers = L.layerGroup().addTo(state.map);
        } else {
            setTimeout(function () { state.map.invalidateSize(); }, 100);
        }
        return state.map;
    }
    function renderMap() {
        var map = initMapIfNeeded();
        if (!map) {
            $('#rkmMapHint').text('Leaflet belum termuat');
            return;
        }
        state.mapLayers.clearLayers();
        var rows = getFilteredRows();
        if (!getFilteredRows) rows = state.generatedRows;
        // fallback: use filtered if table filters applied, else all
        try { var fr = getFilteredRows(); if (fr && fr.length) rows = fr; } catch(e) {}
        var withCoord = rows.filter(function (r) { return r.lat !== null && r.lng !== null; });
        if (!withCoord.length) {
            $('#rkmMapHint').text('Tidak ada koordinat untuk filter saat ini');
            $('#rkmMapLegend').html('<span class="rkm-badge">0 titik dengan GPS</span>');
            return;
        }
        $('#rkmMapHint').text(withCoord.length + ' titik • garis = urutan kunjungan per hari per PIC');
        // Group by pic+date for polylines
        var groups = {};
        withCoord.forEach(function (r) { var k = r.pic + '|' + r.tanggal; if (!groups[k]) groups[k] = []; groups[k].push(r); });
        Object.keys(groups).forEach(function (k) { groups[k].sort(function (a, b) { return a.urutan - b.urutan; }); });
        var bounds = [];
        Object.keys(groups).forEach(function (k) {
            var grp = groups[k];
            var color = getPicColor(grp[0].pic);
            var latlngs = grp.map(function (r) { return [r.lat, r.lng]; });
            latlngs.forEach(function (ll) { bounds.push(ll); });
            L.polyline(latlngs, { color: color, weight: 3, opacity: 0.85, dashArray: null }).addTo(state.mapLayers);
            grp.forEach(function (r) {
                var marker = L.circleMarker([r.lat, r.lng], { radius: 7, color: '#fff', weight: 2, fillColor: color, fillOpacity: 0.95 }).addTo(state.mapLayers);
                var popup = '<strong>' + escapeHtml(r.kode_member) + ' #' + r.urutan + '</strong><br>' + escapeHtml(r.nama_toko) + '<br><span style="font-size:0.78em;color:#666">' + escapeHtml(r.kelurahan) + ' — Kec. ' + escapeHtml(r.kecamatan) + '</span><br><span style="font-size:0.75em">' + escapeHtml(r.tanggal) + ' (' + escapeHtml(r.hari) + ') • ' + escapeHtml(r.pic) + '→' + escapeHtml(r.advisor) + '</span><br><span style="font-size:0.72em">' + escapeHtml(r.tipe_member) + (r.leg_km !== null && r.urutan > 1 ? ' • ' + r.leg_km.toFixed(2) + ' km dari titik sebelumnya' : '') + '</span><br><a href="https://www.google.com/maps?q=' + r.lat + ',' + r.lng + '" target="_blank" rel="noopener" style="font-size:0.75em;color:#E05330">Buka di Google Maps</a>';
                marker.bindPopup(popup);
                marker.bindTooltip(r.urutan + '. ' + r.kode_member, { permanent: false });
            });
        });
        if (bounds.length) map.fitBounds(bounds, { padding: [24, 24] });
        // Legend
        var pics = {}; withCoord.forEach(function (r) { pics[r.pic] = true; });
        var legendHtml = Object.keys(pics).map(function (pic) { var c = getPicColor(pic); return '<span class="rkm-badge" style="background:' + c + '20;border-color:' + c + '66;color:' + c + '"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:' + c + '"></span> ' + escapeHtml(pic) + '</span>'; }).join(' ');
        $('#rkmMapLegend').html(legendHtml + ' <span class="rkm-badge">' + withCoord.length + ' titik GPS</span>');
    }

    /* ======================================================================
       3. SPATIAL CLUSTERING & HAVERSINE NEAREST-NEIGHBOR ROUTING ENGINE
       ====================================================================== */
    function haversineKm(lat1, lng1, lat2, lng2) {
        if (lat1 === null || lng1 === null || lat2 === null || lng2 === null) return null;
        var R = 6371.0;
        var toRad = Math.PI / 180;
        var dLat = (lat2 - lat1) * toRad;
        var dLng = (lng2 - lng1) * toRad;
        var a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1 * toRad) * Math.cos(lat2 * toRad) *
            Math.sin(dLng / 2) * Math.sin(dLng / 2);
        var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    function computeCentroid(items) {
        var sumLat = 0;
        var sumLng = 0;
        var cnt = 0;
        for (var i = 0; i < items.length; i++) {
            if (items[i].lat !== null && items[i].lng !== null) {
                sumLat += items[i].lat;
                sumLng += items[i].lng;
                cnt++;
            }
        }
        if (cnt === 0) return { lat: null, lng: null };
        return { lat: sumLat / cnt, lng: sumLng / cnt };
    }

    function memberPriorityWeight(m) {
        if (m.tipe_member === 'Sleeper') return 2;
        if (m.tipe_member === 'Belum Aktivasi') return 1.5;
        return 0;
    }

    /**
     * Urutkan daftar toko dengan Nearest-Neighbor dari titik anchor (anchorLat, anchorLng).
     */
    function chainStoresNearestNeighbor(stores, anchorLat, anchorLng, prioritizeSleeper) {
        if (stores.length <= 1) return stores.slice();

        var pool = stores.slice();
        var ordered = [];
        var curLat = anchorLat;
        var curLng = anchorLng;

        // Jika belum ada anchor awal, mulai dari titik paling utara-barat (atau toko Sleeper pertama jika diprioritaskan)
        if (curLat === null || curLng === null) {
            var startIdx = 0;
            var bestScore = -Infinity;
            for (var i = 0; i < pool.length; i++) {
                var s = pool[i];
                var score = 0;
                if (prioritizeSleeper) score += memberPriorityWeight(s) * 1000;
                if (s.lat !== null && s.lng !== null) {
                    score += (-s.lat * 10) - s.lng;
                }
                if (score > bestScore) {
                    bestScore = score;
                    startIdx = i;
                }
            }
            var first = pool.splice(startIdx, 1)[0];
            ordered.push(first);
            curLat = first.lat;
            curLng = first.lng;
        }

        while (pool.length > 0) {
            var bestIdx = 0;
            var bestCost = Infinity;

            for (var j = 0; j < pool.length; j++) {
                var cand = pool[j];
                var dist = haversineKm(curLat, curLng, cand.lat, cand.lng);
                var cost = dist !== null ? dist : 50 + j * 0.01;
                if (prioritizeSleeper) {
                    // Sedikit bobot agar Sleeper/Belum Aktivasi yang jaraknya berdekatan (< 0.5 km) diambil lebih dulu
                    cost -= memberPriorityWeight(cand) * 0.15;
                }
                if (cost < bestCost) {
                    bestCost = cost;
                    bestIdx = j;
                }
            }

            var chosen = pool.splice(bestIdx, 1)[0];
            ordered.push(chosen);
            if (chosen.lat !== null && chosen.lng !== null) {
                curLat = chosen.lat;
                curLng = chosen.lng;
            }
        }

        return ordered;
    }

    /**
     * Mode 1 (Default): Cluster Kecamatan -> Kelurahan yang saling berdekatan secara geografis,
     * lalu rantai titik A -> B -> C dengan Nearest-Neighbor GPS.
     */
    function buildClusterGpsRoute(members, prioritizeSleeper) {
        var kecMap = {};
        members.forEach(function (m) {
            var kec = m.kecamatan || 'TANPA KECAMATAN';
            if (!kecMap[kec]) kecMap[kec] = [];
            kecMap[kec].push(m);
        });

        var kecGroups = Object.keys(kecMap).map(function (kecName) {
            var list = kecMap[kecName];
            var c = computeCentroid(list);
            var prioCount = 0;
            list.forEach(function (m) {
                if (m.tipe_member === 'Sleeper' || m.tipe_member === 'Belum Aktivasi') prioCount++;
            });
            return {
                name: kecName,
                items: list,
                lat: c.lat,
                lng: c.lng,
                prioCount: prioCount
            };
        });

        // Pilih kecamatan awal: populasi terbanyak (atau sleeper terbanyak jika diprioritaskan)
        kecGroups.sort(function (a, b) {
            if (prioritizeSleeper && b.prioCount !== a.prioCount) {
                return b.prioCount - a.prioCount;
            }
            if (b.items.length !== a.items.length) {
                return b.items.length - a.items.length;
            }
            return a.name.localeCompare(b.name);
        });

        // Rantai antar kecamatan berdasarkan centroid terdekat
        var orderedKec = [];
        var remKec = kecGroups.slice();
        var curAnchorLat = null;
        var curAnchorLng = null;

        if (remKec.length > 0) {
            var firstKec = remKec.shift();
            orderedKec.push(firstKec);
            curAnchorLat = firstKec.lat;
            curAnchorLng = firstKec.lng;
        }

        while (remKec.length > 0) {
            var bestK = 0;
            var bestKCost = Infinity;
            for (var k = 0; k < remKec.length; k++) {
                var kg = remKec[k];
                var d = haversineKm(curAnchorLat, curAnchorLng, kg.lat, kg.lng);
                var cost = d !== null ? d : 100 + k;
                if (prioritizeSleeper && kg.items.length > 0) {
                    cost -= (kg.prioCount / kg.items.length) * 1.8;
                }
                if (cost < bestKCost) {
                    bestKCost = cost;
                    bestK = k;
                }
            }
            var nextKec = remKec.splice(bestK, 1)[0];
            orderedKec.push(nextKec);
            if (nextKec.lat !== null && nextKec.lng !== null) {
                curAnchorLat = nextKec.lat;
                curAnchorLng = nextKec.lng;
            }
        }

        // Di dalam tiap kecamatan, rantai kelurahan terdekat dari toko terakhir, lalu rantai toko A->B->C
        var finalRoute = [];
        var lastLat = null;
        var lastLng = null;

        orderedKec.forEach(function (kecGroup) {
            var kelMap = {};
            kecGroup.items.forEach(function (m) {
                var kel = m.kelurahan || 'TANPA KELURAHAN';
                if (!kelMap[kel]) kelMap[kel] = [];
                kelMap[kel].push(m);
            });

            var remKel = Object.keys(kelMap).map(function (kelName) {
                var list = kelMap[kelName];
                var c = computeCentroid(list);
                var prio = 0;
                list.forEach(function (m) {
                    if (m.tipe_member === 'Sleeper' || m.tipe_member === 'Belum Aktivasi') prio++;
                });
                return {
                    name: kelName,
                    items: list,
                    lat: c.lat,
                    lng: c.lng,
                    prio: prio
                };
            });

            // Jika belum ada titik sebelumnya, mulai dari kelurahan dengan toko/sleeper terbanyak
            if (lastLat === null || lastLng === null) {
                remKel.sort(function (a, b) {
                    if (prioritizeSleeper && b.prio !== a.prio) return b.prio - a.prio;
                    if (b.items.length !== a.items.length) return b.items.length - a.items.length;
                    return a.name.localeCompare(b.name);
                });
                var seedKel = remKel.shift();
                var chainedSeed = chainStoresNearestNeighbor(seedKel.items, null, null, prioritizeSleeper);
                chainedSeed.forEach(function (st) {
                    finalRoute.push(st);
                    if (st.lat !== null && st.lng !== null) {
                        lastLat = st.lat;
                        lastLng = st.lng;
                    }
                });
            }

            while (remKel.length > 0) {
                var bestKelIdx = 0;
                var bestKelDist = Infinity;
                for (var i = 0; i < remKel.length; i++) {
                    var kl = remKel[i];
                    var d = haversineKm(lastLat, lastLng, kl.lat, kl.lng);
                    var cost = d !== null ? d : 80 + i;
                    if (prioritizeSleeper && kl.items.length > 0) {
                        cost -= (kl.prio / kl.items.length) * 0.8;
                    }
                    if (cost < bestKelDist) {
                        bestKelDist = cost;
                        bestKelIdx = i;
                    }
                }
                var chosenKel = remKel.splice(bestKelIdx, 1)[0];
                var chainedStores = chainStoresNearestNeighbor(chosenKel.items, lastLat, lastLng, prioritizeSleeper);
                chainedStores.forEach(function (st) {
                    finalRoute.push(st);
                    if (st.lat !== null && st.lng !== null) {
                        lastLat = st.lat;
                        lastLng = st.lng;
                    }
                });
            }
        });

        return finalRoute;
    }

    /**
     * Mode 2: Pocket Harian Radius GPS Terdekat (lintas batas desa/kelurahan).
     * Membentuk kantong sebesar `quota` toko terdekat dari titik terjauh agar tidak ada titik tercecer.
     */
    function buildPureGpsPocketRoute(members, quota, prioritizeSleeper) {
        var pool = members.slice();
        var result = [];
        var pocketSize = Math.max(1, quota);

        while (pool.length > 0) {
            var globalC = computeCentroid(pool);
            var seedIdx = 0;
            var bestSeedScore = -Infinity;

            for (var i = 0; i < pool.length; i++) {
                var m = pool[i];
                var dFromCenter = haversineKm(globalC.lat, globalC.lng, m.lat, m.lng);
                var score = dFromCenter !== null ? dFromCenter : -10;
                if (prioritizeSleeper) {
                    score += memberPriorityWeight(m) * 25;
                }
                if (score > bestSeedScore) {
                    bestSeedScore = score;
                    seedIdx = i;
                }
            }

            var seed = pool.splice(seedIdx, 1)[0];
            var pocket = [seed];

            if (pool.length > 0 && pocketSize > 1) {
                var scored = pool.map(function (cand, idx) {
                    var dist = haversineKm(seed.lat, seed.lng, cand.lat, cand.lng);
                    return {
                        idx: idx,
                        dist: dist !== null ? dist : 9999
                    };
                });
                scored.sort(function (a, b) { return a.dist - b.dist; });

                var takeCount = Math.min(pocketSize - 1, scored.length);
                var indicesToRemove = [];
                for (var t = 0; t < takeCount; t++) {
                    indicesToRemove.push(scored[t].idx);
                    pocket.push(pool[scored[t].idx]);
                }
                indicesToRemove.sort(function (a, b) { return b - a; });
                for (var r = 0; r < indicesToRemove.length; r++) {
                    pool.splice(indicesToRemove[r], 1);
                }
            }

            var prevLast = result.length > 0 ? result[result.length - 1] : null;
            var orderedPocket = chainStoresNearestNeighbor(
                pocket,
                prevLast ? prevLast.lat : null,
                prevLast ? prevLast.lng : null,
                prioritizeSleeper
            );
            for (var p = 0; p < orderedPocket.length; p++) {
                result.push(orderedPocket[p]);
            }
        }

        return result;
    }

    /**
     * Mode 3: Urut Abjad Kecamatan A-Z -> Kelurahan A-Z, lalu rantai GPS di dalam kelurahan.
     */
    function buildAlphaWilayahRoute(members, prioritizeSleeper) {
        var grouped = {};
        members.forEach(function (m) {
            var key = (m.kecamatan || '') + '|||' + (m.kelurahan || '');
            if (!grouped[key]) grouped[key] = [];
            grouped[key].push(m);
        });

        var sortedKeys = Object.keys(grouped).sort(function (a, b) {
            return a.localeCompare(b);
        });

        var route = [];
        var lastLat = null;
        var lastLng = null;

        sortedKeys.forEach(function (key) {
            var chained = chainStoresNearestNeighbor(grouped[key], lastLat, lastLng, prioritizeSleeper);
            chained.forEach(function (st) {
                route.push(st);
                if (st.lat !== null && st.lng !== null) {
                    lastLat = st.lat;
                    lastLng = st.lng;
                }
            });
        });

        return route;
    }

    function buildRouteByMode(members, mode, quota, prioritizeSleeper) {
        if (!members || members.length === 0) return [];
        if (mode === 'pure_gps') {
            return buildPureGpsPocketRoute(members, quota, prioritizeSleeper);
        }
        if (mode === 'alpha_wilayah') {
            return buildAlphaWilayahRoute(members, prioritizeSleeper);
        }
        return buildClusterGpsRoute(members, prioritizeSleeper);
    }

    /* ======================================================================
       4. DAILY SCHEDULE ALLOCATOR + OLDEST-GAP REFILL FOR REMAINING DATES
       ====================================================================== */
    function schedulePicForDates(orderedMembers, dates, quota, autoRefill, picCode, advisorUsername) {
        var N = orderedMembers.length;
        if (N === 0 || dates.length === 0) return [];

        // Satu kode member tidak dijadwalkan ganda di hari yang sama
        var dailyTarget = Math.min(quota, N);

        var visitCount = new Array(N).fill(0);
        var lastVisitDayIdx = new Array(N).fill(-1);
        var lastVisitDateStr = new Array(N).fill(null);

        var primaryCursor = 0;
        var rows = [];

        for (var dayIdx = 0; dayIdx < dates.length; dayIdx++) {
            var dateStr = dates[dayIdx];
            var dayPicks = [];
            var pickedToday = {};

            // A. Ambil member yang belum pernah dijadwalkan (Siklus Utama)
            while (dayPicks.length < dailyTarget && primaryCursor < N) {
                var pIdx = primaryCursor++;
                pickedToday[pIdx] = true;
                dayPicks.push({
                    idx: pIdx,
                    isRefill: false
                });
            }

            // B. Jika member unik sudah habis namun kuota hari ini / tanggal akhir belum penuh -> isi dari yang jeda RKM-nya paling lama
            if (autoRefill && dayPicks.length < dailyTarget) {
                var needed = dailyTarget - dayPicks.length;

                // Cari nilai visitCount terkecil di antara member yang belum dijadwalkan hari ini
                var minVC = Infinity;
                for (var c = 0; c < N; c++) {
                    if (!pickedToday[c] && visitCount[c] < minVC) {
                        minVC = visitCount[c];
                    }
                }

                // Kumpulkan kandidat di siklus terendah, urutkan dari yang tanggal RKM sebelumnya PALING LAMA
                var candidates = [];
                for (var m = 0; m < N; m++) {
                    if (!pickedToday[m] && visitCount[m] === minVC) {
                        candidates.push(m);
                    }
                }

                // Jika kandidat di siklus minVC kurang dari needed, tambahkan juga dari siklus berikutnya (minVC + 1)
                if (candidates.length < needed) {
                    for (var m2 = 0; m2 < N; m2++) {
                        if (!pickedToday[m2] && visitCount[m2] === minVC + 1) {
                            candidates.push(m2);
                        }
                    }
                }

                candidates.sort(function (ia, ib) {
                    if (visitCount[ia] !== visitCount[ib]) {
                        return visitCount[ia] - visitCount[ib];
                    }
                    if (lastVisitDayIdx[ia] !== lastVisitDayIdx[ib]) {
                        return lastVisitDayIdx[ia] - lastVisitDayIdx[ib];
                    }
                    return ia - ib;
                });

                if (dayPicks.length === 0) {
                    // Hari penuh di tanggal lanjutan (mis. tgl 30 mengambil ulang grup tgl 15 yang berdekatan)
                    var batchIndices = candidates.slice(0, needed);
                    var batchMembers = batchIndices.map(function (idx) {
                        return { idx: idx, member: orderedMembers[idx] };
                    });
                    // Urutkan urutan kunjungan hari itu agar rutenya tetap mulus
                    var orderedBatch = orderIndexedMembersByGps(batchMembers, null, null);
                    for (var b = 0; b < orderedBatch.length; b++) {
                        pickedToday[orderedBatch[b].idx] = true;
                        dayPicks.push({
                            idx: orderedBatch[b].idx,
                            isRefill: true
                        });
                    }
                } else {
                    // Hari perbatasan (mis. sisa 5 member utama, kurang 10 member untuk genap 15):
                    // Ambil kolam member yang sudah lama dijadwalkan, lalu pilih yang paling dekat dengan titik terakhir hari ini
                    var poolCap = Math.min(candidates.length, Math.max(needed * 3, Math.ceil(N * 0.35)));
                    var oldestPool = candidates.slice(0, poolCap);
                    var anchorMember = orderedMembers[dayPicks[dayPicks.length - 1].idx];

                    var scoredPool = oldestPool.map(function (idx) {
                        var candM = orderedMembers[idx];
                        var dist = haversineKm(anchorMember.lat, anchorMember.lng, candM.lat, candM.lng);
                        return {
                            idx: idx,
                            member: candM,
                            dist: dist !== null ? dist : 9999,
                            ageRank: lastVisitDayIdx[idx]
                        };
                    });

                    // Pilih titik awal terdekat di kolam member lama, lalu ambil tetangga terdekatnya agar tidak menyebar jauh
                    scoredPool.sort(function (a, b) {
                        if (Math.abs(a.dist - b.dist) > 0.05) return a.dist - b.dist;
                        return a.ageRank - b.ageRank;
                    });

                    var seedEntry = scoredPool.shift();
                    var chosenEntries = [seedEntry];

                    if (scoredPool.length > 0 && needed > 1) {
                        scoredPool.forEach(function (entry) {
                            var dToSeed = haversineKm(seedEntry.member.lat, seedEntry.member.lng, entry.member.lat, entry.member.lng);
                            entry.distToSeed = dToSeed !== null ? dToSeed : 9999;
                        });
                        scoredPool.sort(function (a, b) { return a.distToSeed - b.distToSeed; });
                        for (var s = 0; s < Math.min(needed - 1, scoredPool.length); s++) {
                            chosenEntries.push(scoredPool[s]);
                        }
                    }

                    var orderedRefill = orderIndexedMembersByGps(chosenEntries, anchorMember.lat, anchorMember.lng);
                    for (var rf = 0; rf < orderedRefill.length; rf++) {
                        pickedToday[orderedRefill[rf].idx] = true;
                        dayPicks.push({
                            idx: orderedRefill[rf].idx,
                            isRefill: true
                        });
                    }
                }
            }

            // Catat baris jadwal hari ini & perbarui riwayat terakhir tiap member
            var prevLat = null;
            var prevLng = null;

            for (var seq = 0; seq < dayPicks.length; seq++) {
                var pick = dayPicks[seq];
                var mObj = orderedMembers[pick.idx];
                var prevDateStr = lastVisitDateStr[pick.idx];
                var gapDays = prevDateStr ? diffCalendarDays(prevDateStr, dateStr) : null;
                var newVisitNum = visitCount[pick.idx] + 1;

                var legDistKm = seq === 0 ? null : haversineKm(prevLat, prevLng, mObj.lat, mObj.lng);
                if (mObj.lat !== null && mObj.lng !== null) {
                    prevLat = mObj.lat;
                    prevLng = mObj.lng;
                }

                visitCount[pick.idx] = newVisitNum;
                lastVisitDayIdx[pick.idx] = dayIdx;
                lastVisitDateStr[pick.idx] = dateStr;

                rows.push({
                    uid: state.nextRowUid++,
                    tanggal: dateStr,
                    hari: getDayName(dateStr),
                    pic: picCode,
                    advisor: advisorUsername,
                    urutan: seq + 1,
                    kode_member: mObj.kode_member,
                    nama_toko: mObj.nama_toko,
                    cabang: mObj.cabang || '2P',
                    kelurahan: mObj.kelurahan,
                    kecamatan: mObj.kecamatan,
                    alamat_toko: mObj.alamat_toko,
                    lat: mObj.lat,
                    lng: mObj.lng,
                    tipe_member: mObj.tipe_member,
                    sub_status: mObj.sub_status,
                    bulan_tidur: mObj.bulan_tidur,
                    is_refill: pick.isRefill || newVisitNum > 1,
                    visit_num: newVisitNum,
                    prev_rkm_date: prevDateStr,
                    gap_days: gapDays,
                    leg_km: legDistKm
                });
            }
        }

        return rows;
    }

    function schedulePicPerDayWithWilayah(picMembersAll, dates, quota, autoRefill, picCode, advisorUsername, routeMode, prioritizeSleeper) {
        var rows = [];
        // Build lookup index for visit tracking
        var memberIndexByKode = {};
        picMembersAll.forEach(function (m, idx) { memberIndexByKode[m.kode_member] = idx; });
        var N = picMembersAll.length;
        var visitCount = new Array(N).fill(0);
        var lastVisitDayIdx = new Array(N).fill(-1);
        var lastVisitDateStr = new Array(N).fill(null);
        for (var dayIdx = 0; dayIdx < dates.length; dayIdx++) {
            var dateStr = dates[dayIdx];
            var key = wilayahKey(dateStr, picCode);
            var wilayahSet = state.wilayahPerTanggal[key];
            var eligible = picMembersAll.filter(function (m) {
                if (!wilayahSet || wilayahSet.size === 0) return true;
                return wilayahSet.has((m.kecamatan || '') + '|' + (m.kelurahan || ''));
            });
            if (!eligible.length) continue;
            // Sort eligible by longest gap (prioritize not yet visited or oldest)
            eligible.sort(function (a, b) {
                var ia = memberIndexByKode[a.kode_member], ib = memberIndexByKode[b.kode_member];
                if (visitCount[ia] !== visitCount[ib]) return visitCount[ia] - visitCount[ib];
                return lastVisitDayIdx[ia] - lastVisitDayIdx[ib];
            });
            var take = Math.min(quota, eligible.length);
            // For remaining slots if autoRefill and eligible pool is small but we want fill to quota even if repeat? we allow repeat only if autoRefill
            // Simple: take first `take` unique, then if autoRefill and take < quota, fill with oldest from eligible (allow repeats within same pool if N < quota? we already allow)
            var dayPicks = eligible.slice(0, take);
            // If autoRefill still need more and eligible length < quota but N bigger, expand to broader eligible sorted by gap already done -> already max
            // Route them by GPS nearest neighbor
            var routed = buildRouteByMode(dayPicks, routeMode, quota, prioritizeSleeper);
            // Actually buildRoute already clusters, but for single day we want nearest neighbor chain
            // Use chainStoresNearestNeighbor for ordered visit
            routed = chainStoresNearestNeighbor(routed, null, null, prioritizeSleeper);
            routed = reorderRouteByPicSetting(routed, picCode, prioritizeSleeper);
            var prevLat = null, prevLng = null;
            for (var seq = 0; seq < routed.length; seq++) {
                var mObj = routed[seq];
                var midx = memberIndexByKode[mObj.kode_member];
                var prevDateStr = lastVisitDateStr[midx];
                var gapDays = prevDateStr ? diffCalendarDays(prevDateStr, dateStr) : null;
                var legDistKm = seq === 0 ? null : haversineKm(prevLat, prevLng, mObj.lat, mObj.lng);
                if (mObj.lat !== null && mObj.lng !== null) { prevLat = mObj.lat; prevLng = mObj.lng; }
                visitCount[midx]++; lastVisitDayIdx[midx] = dayIdx; lastVisitDateStr[midx] = dateStr;
                rows.push({ uid: state.nextRowUid++, tanggal: dateStr, hari: getDayName(dateStr), pic: picCode, advisor: advisorUsername, urutan: seq + 1, kode_member: mObj.kode_member, nama_toko: mObj.nama_toko, cabang: mObj.cabang || '2P', kelurahan: mObj.kelurahan, kecamatan: mObj.kecamatan, alamat_toko: mObj.alamat_toko, lat: mObj.lat, lng: mObj.lng, tipe_member: mObj.tipe_member, sub_status: mObj.sub_status, bulan_tidur: mObj.bulan_tidur, is_refill: visitCount[midx] > 1, visit_num: visitCount[midx], prev_rkm_date: prevDateStr, gap_days: gapDays, leg_km: legDistKm });
            }
        }
        return rows;
    }
    function orderIndexedMembersByGps(entries, anchorLat, anchorLng) {
        if (entries.length <= 1) return entries.slice();
        var pool = entries.slice();
        var out = [];
        var curLat = anchorLat;
        var curLng = anchorLng;

        if (curLat === null || curLng === null) {
            var first = pool.shift();
            out.push(first);
            curLat = first.member.lat;
            curLng = first.member.lng;
        }

        while (pool.length > 0) {
            var best = 0;
            var bestDist = Infinity;
            for (var i = 0; i < pool.length; i++) {
                var d = haversineKm(curLat, curLng, pool[i].member.lat, pool[i].member.lng);
                var val = d !== null ? d : 999 + i;
                if (val < bestDist) {
                    bestDist = val;
                    best = i;
                }
            }
            var next = pool.splice(best, 1)[0];
            out.push(next);
            if (next.member.lat !== null && next.member.lng !== null) {
                curLat = next.member.lat;
                curLng = next.member.lng;
            }
        }
        return out;
    }

    /* ======================================================================
       5. GENERATE SCHEDULE & RENDER INTERACTIVE PREVIEW
       ====================================================================== */
    function generateSchedule() {
        if (!state.allMembers.length) {
            showToast('warning', 'Data Member Belum Siap', 'Tunggu data member selesai dimuat atau klik tombol muat ulang.');
            return;
        }

        var startYmd = $('#rkmStartDate').val();
        var endYmd = $('#rkmEndDate').val();
        var skipSun = $('#rkmSkipSunday').is(':checked');
        var dates = getWorkingDates(startYmd, endYmd, skipSun);

        if (!dates.length) {
            showToast('warning', 'Rentang Tanggal Tidak Valid', 'Pastikan tanggal mulai tidak melebihi tanggal selesai dan terdapat minimal 1 hari aktif.');
            return;
        }

        var quota = parseInt($('#rkmQuotaPerDay').val(), 10);
        if (!quota || quota < 1) {
            quota = 15;
            $('#rkmQuotaPerDay').val(15);
        }

        var chosenPics = state.picsMeta
            .map(function (p) { return p.pic; })
            .filter(function (pic) { return !!state.selectedPics[pic]; });

        if (!chosenPics.length) {
            showToast('warning', 'Belum Ada PIC Dipilih', 'Centang minimal satu PIC / Advisor yang akan ditugaskan untuk RKM.');
            return;
        }

        var allowedTypes = getCheckedMemberTypes();
        if (Object.keys(allowedTypes).length === 0) {
            showToast('warning', 'Tipe Member Kosong', 'Centang minimal satu tipe member (Sleeper, Belum Aktivasi, atau Aktif).');
            return;
        }

        var routeMode = $('#rkmRouteMode').val() || 'cluster_gps';
        var prioritizeSleeper = $('#rkmPrioritizeSleeper').is(':checked');
        var autoRefill = $('#rkmAutoRefill').is(':checked');

        var allGenerated = [];

        chosenPics.forEach(function (picCode) {
            var picMembers = state.allMembers.filter(function (m) {
                return m.pic === picCode && !!allowedTypes[m.tipe_member];
            });
            if (!picMembers.length) return;
            var advisorName = (state.advisorAliases[picCode] || picCode).trim() || picCode;
            var hasPerDateWilayah = dates.some(function (d) { var s = state.wilayahPerTanggal[wilayahKey(d, picCode)]; return s && s.size > 0; });
            var picSchedule;
            if (hasPerDateWilayah) {
                picSchedule = schedulePicPerDayWithWilayah(picMembers, dates, quota, autoRefill, picCode, advisorName, routeMode, prioritizeSleeper);
            } else {
                var orderedRoute = buildRouteByMode(picMembers, routeMode, quota, prioritizeSleeper);
                orderedRoute = reorderRouteByPicSetting(orderedRoute, picCode, prioritizeSleeper);
                picSchedule = schedulePicForDates(orderedRoute, dates, quota, autoRefill, picCode, advisorName);
            }
            for (var i = 0; i < picSchedule.length; i++) allGenerated.push(picSchedule[i]);
        });

        // Urutkan jadwal gabungan: Tanggal ASC -> Advisor ASC -> Urutan Rute ASC
        allGenerated.sort(function (a, b) {
            if (a.tanggal !== b.tanggal) return a.tanggal.localeCompare(b.tanggal);
            if (a.pic !== b.pic) return a.pic.localeCompare(b.pic);
            return a.urutan - b.urutan;
        });

        state.generatedRows = allGenerated;
        state.activePicTab = 'ALL';
        state.currentPage = 1;

        populateDateFilterDropdown(dates);
        $('#fltDate').val('ALL');
        $('#fltTipe').val('ALL');
        $('#fltCycle').val('ALL');
        $('#fltSearch').val('');

        refreshPreviewUI(dates, chosenPics, quota);
    }

    function populateDateFilterDropdown(dates) {
        var opts = '<option value="ALL">Semua tanggal (' + dates.length + ' hari)</option>';
        dates.forEach(function (d) {
            opts += '<option value="' + d + '">' + d + ' (' + getDayName(d) + ')</option>';
        });
        $('#fltDate').html(opts);
    }

    function refreshPreviewUI(datesOpt, picsOpt, quotaOpt) {
        var rows = state.generatedRows;
        var hasData = rows.length > 0;
        $('#btnExportXlsx').prop('disabled', !hasData);
        $('#btnExportCsv').prop('disabled', !hasData);
        if (hasData) {
            $('#rkmPreviewPanel').show();
            $('.rkm-workbench').addClass('is-preview');
            $('.rkm-config-panel').hide();
            var panel = document.getElementById('rkmPreviewPanel');
            if (panel && panel.scrollIntoView) {
                try { panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (e) {}
            }
        } else {
            $('#rkmPreviewPanel').hide();
            $('.rkm-workbench').removeClass('is-preview');
        }
        if (!hasData) {
            $('#rkmEmptyState').prop('hidden', false);
            $('#rkmTableContainer').prop('hidden', true);
            $('#rkmFilterBar').prop('hidden', true);
            $('#rkmViewTabs').hide();
            $('#rkmMapContainer').attr('hidden', true).hide();
            updateSummaryMetrics([]);
            return;
        }
        $('#rkmEmptyState').prop('hidden', true);
        $('#rkmFilterBar').prop('hidden', false);
        $('#rkmViewTabs').show();
        $('#rkmMapContainer').hide();

        // show current view
        if (state.activeView === 'map') { $('#rkmTableContainer').attr('hidden', true).hide(); $('#rkmMapContainer').removeAttr('hidden').show(); setTimeout(function(){ renderMap(); }, 100); }
        else { $('#rkmTableContainer').prop('hidden', false).show(); $('#rkmMapContainer').attr('hidden', true).hide(); }
        updateSummaryMetrics(rows, datesOpt, picsOpt, quotaOpt);
        renderPicTabs(rows);
        renderScheduleTable();
        if (state.activeView === 'map') renderMap();
    }

    function updateSummaryMetrics(rows, datesOpt, picsOpt, quotaOpt) {
        var fmt = new Intl.NumberFormat('id-ID');
        var total = rows.length;
        var uniqueSet = {};
        var picSet = {};
        var dateSet = {};
        var refillCount = 0;
        var cntSleeper = 0;
        var cntUnact = 0;
        var cntAktif = 0;
        var distSum = 0;
        var distCnt = 0;

        rows.forEach(function (r) {
            uniqueSet[r.kode_member] = true;
            picSet[r.pic] = true;
            dateSet[r.tanggal] = true;
            if (r.is_refill) refillCount++;
            if (r.tipe_member === 'Sleeper') cntSleeper++;
            else if (r.tipe_member === 'Belum Aktivasi') cntUnact++;
            else cntAktif++;

            if (r.leg_km !== null && !isNaN(r.leg_km)) {
                distSum += r.leg_km;
                distCnt++;
            }
        });

        var uniqueCnt = Object.keys(uniqueSet).length;
        var activePicsCnt = Object.keys(picSet).length;
        var activeDatesCnt = Object.keys(dateSet).length;

        $('#sumTotalRows').text(fmt.format(total));
        $('#sumPicDaysMeta').text(
            total > 0
                ? activePicsCnt + ' PIC × ' + activeDatesCnt + ' hari aktif'
                : 'Belum digenerate'
        );

        $('#sumUniqueMembers').text(fmt.format(uniqueCnt));
        $('#sumRefillMeta').text(
            refillCount > 0
                ? fmt.format(refillCount) + ' slot pengisian ulang tanggal akhir'
                : 'Semua kunjungan siklus ke-1'
        );

        $('#sumTypeBreakdown').html(
            '<span class="rkm-badge rkm-badge-sleeper">' + fmt.format(cntSleeper) + ' Sleeper</span>' +
            '<span class="rkm-badge rkm-badge-unact">' + fmt.format(cntUnact) + ' Belum Aktivasi</span>' +
            '<span class="rkm-badge rkm-badge-aktif">' + fmt.format(cntAktif) + ' Aktif</span>'
        );

        if (distCnt > 0) {
            var avgKm = distSum / distCnt;
            $('#sumAvgDist').text(avgKm.toFixed(2) + ' km');
            $('#sumClusterMeta').text('Dari ' + fmt.format(distCnt) + ' perpindahan antar toko');
        } else {
            $('#sumAvgDist').text('-');
            $('#sumClusterMeta').text('Estimasi garis lurus GPS');
        }

        if (total > 0) {
            var qInfo = quotaOpt || parseInt($('#rkmQuotaPerDay').val(), 10) || 15;
            var sortedDates = Object.keys(dateSet).sort();
            $('#rkmPreviewSubtitle').text(
                'Periode ' + sortedDates[0] + ' s/d ' + sortedDates[sortedDates.length - 1] +
                ' · Target ' + qInfo + ' member/PIC/hari · Sheet export: Template Jadwal'
            );
        }
    }

    function renderPicTabs(rows) {
        var counts = {};
        var refillByPic = {};
        rows.forEach(function (r) {
            counts[r.pic] = (counts[r.pic] || 0) + 1;
            if (r.is_refill) {
                refillByPic[r.pic] = (refillByPic[r.pic] || 0) + 1;
            }
        });

        var pics = Object.keys(counts);
        var html =
            '<button type="button" class="rkm-pic-tab' + (state.activePicTab === 'ALL' ? ' is-active' : '') + '" data-tab-pic="ALL">' +
                '<span>Semua PIC</span>' +
                '<span class="rkm-tab-count">' + rows.length + '</span>' +
            '</button>';

        pics.forEach(function (pic) {
            var rf = refillByPic[pic] || 0;
            var rfNote = rf > 0 ? ' (' + rf + ' ulang)' : '';
            var alias = state.advisorAliases[pic] || pic;
            var label = alias !== pic ? pic + ' → ' + alias : pic;
            html +=
                '<button type="button" class="rkm-pic-tab' + (state.activePicTab === pic ? ' is-active' : '') + '" data-tab-pic="' + escapeHtml(pic) + '">' +
                    '<span>' + escapeHtml(label) + '</span>' +
                    '<span class="rkm-tab-count">' + counts[pic] + rfNote + '</span>' +
                '</button>';
        });

        var $tabs = $('#rkmPicTabs');
        $tabs.html(html);
        $tabs.find('.rkm-pic-tab').on('click', function () {
            state.activePicTab = $(this).attr('data-tab-pic') || 'ALL';
            state.currentPage = 1;
            renderPicTabs(state.generatedRows);
            renderScheduleTable();
            if (state.activeView === 'map') renderMap();
        });
    }

    function getFilteredRows() {
        var tabPic = state.activePicTab;
        var fDate = $('#fltDate').val() || 'ALL';
        var fTipe = $('#fltTipe').val() || 'ALL';
        var fCycle = $('#fltCycle').val() || 'ALL';
        var q = ($('#fltSearch').val() || '').trim().toLowerCase();

        return state.generatedRows.filter(function (r) {
            if (tabPic !== 'ALL' && r.pic !== tabPic) return false;
            if (fDate !== 'ALL' && r.tanggal !== fDate) return false;
            if (fTipe !== 'ALL' && r.tipe_member !== fTipe) return false;
            if (fCycle === 'PRIMARY' && r.is_refill) return false;
            if (fCycle === 'REFILL' && !r.is_refill) return false;
            if (q !== '') {
                var hay = (
                    r.kode_member + ' ' +
                    r.nama_toko + ' ' +
                    r.kelurahan + ' ' +
                    r.kecamatan + ' ' +
                    r.advisor + ' ' +
                    r.pic
                ).toLowerCase();
                if (hay.indexOf(q) === -1) return false;
            }
            return true;
        });
    }

    function applyTableFilter() {
        state.currentPage = 1;
        renderScheduleTable();
        if (state.activeView === 'map') renderMap();
    }

    function renderScheduleTable() {
        var filtered = getFilteredRows();
        var total = filtered.length;
        var totalPages = Math.max(1, Math.ceil(total / state.pageSize));
        if (state.currentPage > totalPages) state.currentPage = totalPages;

        var startIdx = (state.currentPage - 1) * state.pageSize;
        var endIdx = Math.min(startIdx + state.pageSize, total);
        var slice = filtered.slice(startIdx, endIdx);

        var $tbody = $('#rkmPreviewBody');
        if (!slice.length) {
            $tbody.html(
                '<tr><td colspan="11" class="text-center py-4 text-muted">Tidak ada baris jadwal yang cocok dengan filter pencarian saat ini.</td></tr>'
            );
            $('#rkmPageInfo').text('Menampilkan 0 jadwal');
            $('#rkmPagination').empty();
            return;
        }

        var prevGroupKey = '';
        var rowsHtml = slice.map(function (r, idx) {
            var absNo = startIdx + idx + 1;
            var groupKey = r.tanggal + '|' + r.pic;
            var isDayStart = idx > 0 && groupKey !== prevGroupKey;
            prevGroupKey = groupKey;

            var tipeBadgeClass = 'rkm-badge-aktif';
            var tipeTitle = 'Member aktif berbelanja';
            if (r.tipe_member === 'Sleeper') {
                tipeBadgeClass = 'rkm-badge-sleeper';
                tipeTitle = r.sub_status + ' (tidak belanja ' + r.bulan_tidur + ' bln)';
            } else if (r.tipe_member === 'Belum Aktivasi') {
                tipeBadgeClass = 'rkm-badge-unact';
                tipeTitle = 'Terdaftar, belum ada transaksi aktivasi';
            }

            var cycleBadge = r.is_refill
                ? '<span class="rkm-badge rkm-badge-refill-cycle" title="Dijadwalkan sebelumnya pada ' + escapeHtml(r.prev_rkm_date || '-') + '">Ulang' + (r.gap_days !== null ? ' &middot; ' + r.gap_days + ' hr' : '') + '</span>'
                : '<span class="rkm-badge rkm-badge-primary-cycle">Utama</span>';

            var distHtml;
            if (r.urutan === 1 || r.leg_km === null) {
                distHtml = '<span class="rkm-dist-start">' + (r.urutan === 1 ? 'Titik #1' : '-') + '</span>';
            } else {
                distHtml = '<span class="rkm-dist-val">' + r.leg_km.toFixed(2) + ' km</span>';
            }

            var mapLink = '';
            if (r.lat !== null && r.lng !== null) {
                mapLink = '<a class="rkm-map-link" href="https://www.google.com/maps?q=' + r.lat + ',' + r.lng + '" target="_blank" rel="noopener" title="Lihat koordinat ' + r.lat + ', ' + r.lng + ' di Google Maps"><i class="fas fa-map-marker-alt"></i></a>';
            }

            return (
                '<tr class="' + (isDayStart ? 'rkm-day-start' : '') + '">' +
                    '<td class="text-center rkm-mono text-muted">' + absNo + '</td>' +
                    '<td class="rkm-date-cell">' + escapeHtml(r.tanggal) + '<span class="rkm-day-tag">' + escapeHtml(r.hari) + '</span></td>' +
                    '<td><span class="rkm-advisor-pill" title="PIC DB: ' + escapeHtml(r.pic) + '">' + escapeHtml(r.advisor) + '</span></td>' +
                    '<td class="text-center"><span class="rkm-seq-pill">#' + r.urutan + '</span></td>' +
                    '<td class="rkm-mono font-weight-bold">' + escapeHtml(r.kode_member) + '</td>' +
                    '<td>' +
                        '<div class="rkm-toko-name">' + escapeHtml(r.nama_toko) + mapLink + '</div>' +
                        '<div class="rkm-toko-addr">' + escapeHtml(r.alamat_toko) + '</div>' +
                    '</td>' +
                    '<td>' +
                        '<div class="rkm-wilayah-kel">' + escapeHtml(r.kelurahan) + '</div>' +
                        '<div class="rkm-wilayah-kec">Kec. ' + escapeHtml(r.kecamatan) + '</div>' +
                    '</td>' +
                    '<td class="text-right">' + distHtml + '</td>' +
                    '<td class="text-center"><span class="rkm-badge ' + tipeBadgeClass + '" title="' + escapeHtml(tipeTitle) + '">' + escapeHtml(r.tipe_member) + '</span></td>' +
                    '<td class="text-center">' + cycleBadge + '</td>' +
                    '<td class="text-center">' +
                        '<button type="button" class="rkm-row-del" onclick="RKM.removeRow(' + r.uid + ')" title="Hapus baris ini dari jadwal">' +
                            '<i class="fas fa-times"></i>' +
                        '</button>' +
                    '</td>' +
                '</tr>'
            );
        }).join('');

        $tbody.html(rowsHtml);

        var fmt = new Intl.NumberFormat('id-ID');
        $('#rkmPageInfo').text(
            'Menampilkan ' + fmt.format(startIdx + 1) + '–' + fmt.format(endIdx) + ' dari ' + fmt.format(total) + ' baris jadwal'
        );

        renderPagination(totalPages);
    }

    function renderPagination(totalPages) {
        var $pag = $('#rkmPagination');
        if (totalPages <= 1) {
            $pag.empty();
            return;
        }

        var cur = state.currentPage;
        var pages = [];
        pages.push(1);
        var wStart = Math.max(2, cur - 2);
        var wEnd = Math.min(totalPages - 1, cur + 2);
        if (wStart > 2) pages.push('...');
        for (var p = wStart; p <= wEnd; p++) pages.push(p);
        if (wEnd < totalPages - 1) pages.push('...');
        if (totalPages > 1) pages.push(totalPages);

        var html =
            '<button type="button" class="rkm-page-btn" ' + (cur === 1 ? 'disabled' : 'onclick="RKM.goToPage(' + (cur - 1) + ')"') + '>&lsaquo;</button>';

        pages.forEach(function (item) {
            if (item === '...') {
                html += '<button type="button" class="rkm-page-btn" disabled>&hellip;</button>';
            } else {
                html +=
                    '<button type="button" class="rkm-page-btn' + (item === cur ? ' is-active' : '') + '" onclick="RKM.goToPage(' + item + ')">' + item + '</button>';
            }
        });

        html +=
            '<button type="button" class="rkm-page-btn" ' + (cur === totalPages ? 'disabled' : 'onclick="RKM.goToPage(' + (cur + 1) + ')"') + '>&rsaquo;</button>';

        $pag.html(html);
    }

    function goToPage(pageNum) {
        state.currentPage = pageNum;
        renderScheduleTable();
    }

    function removeRow(uid) {
        state.generatedRows = state.generatedRows.filter(function (r) {
            return r.uid !== uid;
        });
        refreshPreviewUI();
    }

    function toggleExportOptions() {
        var el = document.getElementById('rkmExportOptsDrawer');
        if (el) {
            el.hidden = !el.hidden;
        }
    }

    /* ======================================================================
       6. EXPORT TEMPLATE JADWAL (.XLSX & .CSV) SESUAI ATURAN BAKU IMPORT
       ====================================================================== */
    function buildTemplateExportMatrix() {
        var onlyActiveTab = $('#expOnlyFilteredPic').is(':checked');
        var sourceRows = state.generatedRows.filter(function (r) {
            if (onlyActiveTab && state.activePicTab !== 'ALL') {
                return r.pic === state.activePicTab;
            }
            return true;
        });

        var fillTipe = $('#expFillTipe').is(':checked');
        var fillNamaToko = $('#expFillNamaToko').is(':checked');
        var fillCabang = $('#expFillCabang').is(':checked');
        var fillKoordinat = $('#expFillKoordinat').is(':checked');

        // Header baku 8 kolom — urutan & penamaan TIDAK BOLEH diubah sesuai Petunjuk No. 1
        var headers = [
            'Tanggal (YYYY-MM-DD)',
            'Advisor (Username)',
            'Kode Member',
            'Nama Toko',
            'Cabang',
            'Latitude',
            'Longitude',
            'Tipe Member'
        ];

        var aoa = [headers];

        sourceRows.forEach(function (r) {
            // Segarkan username advisor jika user baru saja mengedit input alias sebelum klik Export
            var liveAlias = (state.advisorAliases[r.pic] || r.advisor || r.pic).trim() || r.pic;

            var namaVal = fillNamaToko ? (r.nama_toko || '') : '';
            var cabangVal = fillCabang ? (r.cabang || '2P') : '';
            var latVal = (fillKoordinat && r.lat !== null) ? Number(r.lat) : '';
            var lngVal = (fillKoordinat && r.lng !== null) ? Number(r.lng) : '';
            var tipeVal = fillTipe ? (r.tipe_member || '') : '';

            aoa.push([
                r.tanggal,
                liveAlias,
                r.kode_member,
                namaVal,
                cabangVal,
                latVal,
                lngVal,
                tipeVal
            ]);
        });

        return {
            aoa: aoa,
            rowCount: sourceRows.length,
            picSuffix: (onlyActiveTab && state.activePicTab !== 'ALL') ? state.activePicTab : 'ALL_PIC'
        };
    }

    function exportFile(format) {
        if (!state.generatedRows.length) {
            showToast('warning', 'Jadwal Belum Tersedia', 'Klik Tampilkan Pratinjau Jadwal RKM terlebih dahulu.');
            return;
        }

        var payload = buildTemplateExportMatrix();
        if (payload.rowCount === 0) {
            showToast('warning', 'Data Export Kosong', 'Tidak ada baris jadwal untuk PIC yang dipilih.');
            return;
        }

        var startYmd = $('#rkmStartDate').val() || formatYmd(new Date());
        var endYmd = $('#rkmEndDate').val() || startYmd;
        var baseFilename = 'Template_Jadwal_RKM_' + payload.picSuffix + '_' + startYmd + '_sd_' + endYmd;

        if (format === 'csv') {
            downloadCsv(payload.aoa, baseFilename + '.csv');
            return;
        }

        if (typeof window.XLSX === 'undefined') {
            showToast('error', 'Library Excel Belum Termuat', 'Gunakan tombol Unduh CSV atau muat ulang halaman.');
            return;
        }

        var ws = XLSX.utils.aoa_to_sheet(payload.aoa);
        ws['!cols'] = [
            { wch: 21 }, // Tanggal (YYYY-MM-DD)
            { wch: 20 }, // Advisor (Username)
            { wch: 15 }, // Kode Member
            { wch: 30 }, // Nama Toko
            { wch: 10 }, // Cabang
            { wch: 15 }, // Latitude
            { wch: 15 }, // Longitude
            { wch: 18 }  // Tipe Member
        ];

        // Pastikan kolom Tanggal & Kode Member bertipe string ('s'), serta Latitude/Longitude desimal ('n') jika diisi
        var range = XLSX.utils.decode_range(ws['!ref']);
        for (var R = 1; R <= range.e.r; ++R) {
            var cTanggal = ws[XLSX.utils.encode_cell({ r: R, c: 0 })];
            if (cTanggal) cTanggal.t = 's';

            var cAdvisor = ws[XLSX.utils.encode_cell({ r: R, c: 1 })];
            if (cAdvisor) cAdvisor.t = 's';

            var cKode = ws[XLSX.utils.encode_cell({ r: R, c: 2 })];
            if (cKode) cKode.t = 's';

            var cLat = ws[XLSX.utils.encode_cell({ r: R, c: 5 })];
            if (cLat && cLat.v !== '' && !isNaN(cLat.v)) {
                cLat.t = 'n';
                cLat.v = Number(cLat.v);
            }

            var cLng = ws[XLSX.utils.encode_cell({ r: R, c: 6 })];
            if (cLng && cLng.v !== '' && !isNaN(cLng.v)) {
                cLng.t = 'n';
                cLng.v = Number(cLng.v);
            }
        }

        var wb = XLSX.utils.book_new();
        // Petunjuk No. 1: Nama sheet wajib "Template Jadwal"
        XLSX.utils.book_append_sheet(wb, ws, 'Template Jadwal');
        XLSX.writeFile(wb, baseFilename + '.xlsx');
    }

    function downloadCsv(aoa, filename) {
        var lines = aoa.map(function (row) {
            return row.map(function (cell) {
                var str = cell == null ? '' : String(cell);
                if (str.indexOf(',') !== -1 || str.indexOf('"') !== -1 || str.indexOf('\n') !== -1) {
                    return '"' + str.replace(/"/g, '""') + '"';
                }
                return str;
            }).join(',');
        });
        var csvContent = lines.join('\r\n');
        var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
    }

    /* ======================================================================
       7. BOOTSTRAP ON DOM READY
       ====================================================================== */
    $(document).ready(function () {
        loadSavedAliases();
        loadWilayahPerTanggal();
        loadRoutes();
        setDatePreset('14d');

        $('#rkmStartDate, #rkmEndDate').on('change', updateDayCountBadge);
        $('#rkmQuotaPerDay').on('input change', function () {
            syncQuotaChips(parseInt($(this).val(), 10));
        });

        loadMembers(false);
    });

    return {
        loadMembers: loadMembers,
        setDatePreset: setDatePreset,
        updateDayCountBadge: updateDayCountBadge,
        setQuota: setQuota,
        renderPicList: renderPicList,
        toggleAllPics: toggleAllPics,
        generateSchedule: generateSchedule,
        applyTableFilter: applyTableFilter,
        goToPage: goToPage,
        removeRow: removeRow,
        toggleWilayahPicker: function () {},
        toggleAllWilayahForDay: function () {},
        toggleKecForDay: function () {},
        toggleKelForDay: function () {},
        resetWilayahPerTanggal: resetWilayahPerTanggal,
        backToSettings: backToSettings,
        setRouteMode: setRouteMode,
        setStartKec: setStartKec,
        setStartKel: setStartKel,
        setSeqDraftKec: setSeqDraftKec,
        setSeqDraftKel: setSeqDraftKel,
        addSequence: addSequence,
        removeSequence: removeSequence,
        switchView: switchView,
        renderMap: renderMap,
        toggleExportOptions: toggleExportOptions,
        exportFile: exportFile
    };
})();
