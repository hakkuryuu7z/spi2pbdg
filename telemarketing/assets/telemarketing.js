/* ============================================================================
   TELEMARKETING MEMBER SPI — CLIENT APPLICATION (VANILLA ES6)
   Ringan, responsif, anti-double-submit, pagination, lazy-load detail member.
   ============================================================================ */

const TM = (() => {
    const state = {
        activeTab: 'dashboard',
        preset: 'month',
        start: document.getElementById('globalStart')?.value || '',
        end: document.getElementById('globalEnd')?.value || '',
        inactiveClass: 'all',
        charts: {},
        mrPopulated: false,
        kecPopulated: false,
        whRaksPopulated: false,
        ongkirLoadedUrl: '',
        reportData: null,
        reportBucket: 'daily',
        settings: window.TM_BOOTSTRAP?.settings || {},
        loadedTabs: {},
        vpSubTab: 'active_vouchers',
        vpHealthLoaded: false,
        waBlastQueue: [],
        waBlastRunning: false,
        waBlastTimer: null,
        waBlastCountdownTimer: null,
    };

    const fmtRp = (v) => 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID');
    const fmtNum = (v) => Math.round(Number(v || 0)).toLocaleString('id-ID');
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
    const uuid = () => 'idem_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);

    function formatImgPlu(plu) {
        const clean = String(plu || '').replace(/[^0-9]/g, '');
        if (clean.length < 6) return '';
        return clean.slice(0, 6) + '0';
    }

    function productImgHtml(plu, title = '', small = false) {
        const imgPlu = formatImgPlu(plu);
        if (!imgPlu) {
            return `<div class="tm-prod-thumb ${small ? 'sm' : ''}"><i class="fa-solid fa-box tm-img-fallback"></i></div>`;
        }
        const pngUrl = `https://img.stokpoin.com/images/products/${imgPlu}.png`;
        const jpgUrl = `https://img.stokpoin.com/images/products/${imgPlu}.jpg`;
        const safeTitle = esc(title || imgPlu);
        return `
            <div class="tm-prod-thumb ${small ? 'sm' : ''}" onclick="TM.zoomImg('${imgPlu}','${safeTitle}')" title="Klik untuk perbesar foto">
                <img src="${pngUrl}" alt="${safeTitle}" loading="lazy"
                     onerror="if(!this.dataset.triedJpg){this.dataset.triedJpg='1';this.src='${jpgUrl}';}else{this.style.display='none';this.nextElementSibling.style.display='inline-flex';}">
                <i class="fa-solid fa-box tm-img-fallback" style="display:none;"></i>
            </div>
        `;
    }

    function zoomImg(imgPlu, title = '') {
        const pngUrl = `https://img.stokpoin.com/images/products/${imgPlu}.png`;
        const jpgUrl = `https://img.stokpoin.com/images/products/${imgPlu}.jpg`;
        const img = document.getElementById('izImg');
        delete img.dataset.triedJpg;
        img.onerror = function () {
            if (!this.dataset.triedJpg) {
                this.dataset.triedJpg = '1';
                this.src = jpgUrl;
            }
        };
        img.src = pngUrl;
        document.getElementById('izTitle').textContent = title || ('Produk PLU ' + imgPlu);
        document.getElementById('izMeta').textContent = 'PLU Gambar: ' + imgPlu;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalImgZoom')).show();
    }

    function waLink(waNumber, memberName = '', context = '') {
        if (!waNumber) return '';
        const cleanName = String(memberName || 'Bapak/Ibu').replace(/^SPI-\s*/i, '').trim();
        let text = `Halo ${cleanName}, kami dari tim Telemarketing SPI Indogrosir Subang. `;
        if (context === 'target') {
            text += 'Kami ingin menginformasikan pencapaian belanja bulan ini dan menawarkan promo menarik agar kebutuhan toko semakin hemat. Apakah ada barang yang perlu kami bantu pesankan hari ini?';
        } else if (context === 'inactive') {
            text += 'Sudah beberapa waktu belum ada pesanan ke SPI Subang. Kami ada info promo terbaru & siap bantu cek stok serta simulasi ongkir hemat. Ada kebutuhan barang untuk toko saat ini?';
        } else {
            text += 'Kami ingin menginformasikan promo terbaru SPI serta membantu pemesanan kebutuhan toko Bapak/Ibu hari ini. Apakah ada daftar barang yang bisa kami bantu cek stoknya?';
        }
        return `https://wa.me/${encodeURIComponent(waNumber)}?text=${encodeURIComponent(text)}`;
    }

    function toast(msg, type = 'success') {
        const wrap = document.getElementById('tmToastWrap');
        const el = document.createElement('div');
        const bg = type === 'danger' ? 'bg-danger' : (type === 'warning' ? 'bg-warning text-dark' : 'bg-success');
        el.className = `toast show align-items-center text-white ${bg} border-0 shadow`;
        el.innerHTML = `<div class="d-flex"><div class="toast-body small fw-semibold">${esc(msg)}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" onclick="this.closest('.toast').remove()"></button></div>`;
        wrap.appendChild(el);
        setTimeout(() => el.remove(), 4200);
    }

    function periodQuery() {
        const p = new URLSearchParams({ preset: state.preset });
        if (state.preset === 'custom' && state.start && state.end) {
            p.set('start', state.start);
            p.set('end', state.end);
        }
        return p;
    }

    async function apiGet(action, extra = {}) {
        const p = periodQuery();
        p.set('action', action);
        Object.entries(extra).forEach(([k, v]) => {
            if (v !== undefined && v !== null && v !== '') p.set(k, v);
        });
        const res = await fetch('api.php?' + p.toString(), { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error || 'Terjadi kesalahan server');
        return json.data;
    }

    async function apiPost(action, payload = {}) {
        const res = await fetch('api.php?action=' + encodeURIComponent(action), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error || 'Gagal menyimpan data');
        return json.data;
    }

    function renderPagination(containerId, page, totalPages, onPage) {
        const el = document.getElementById(containerId);
        if (!el) return;
        el.innerHTML = '';
        if (totalPages <= 1) return;
        const addBtn = (label, target, disabled = false, active = false) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = `btn btn-sm ${active ? 'btn-primary' : 'btn-outline-secondary'}`;
            b.textContent = label;
            b.disabled = disabled;
            b.onclick = () => onPage(target);
            el.appendChild(b);
        };
        addBtn('«', Math.max(1, page - 1), page <= 1);
        const startP = Math.max(1, page - 2);
        const endP = Math.min(totalPages, page + 2);
        for (let i = startP; i <= endP; i++) addBtn(String(i), i, false, i === page);
        addBtn('»', Math.min(totalPages, page + 1), page >= totalPages);
    }

    function populateMrDropdowns(mrList, kecList = []) {
        if (!state.mrPopulated && Array.isArray(mrList)) {
            ['agMr', 'inactMr', 'tgtMr'].forEach(id => {
                const sel = document.getElementById(id);
                if (!sel) return;
                mrList.forEach(mr => {
                    const o = document.createElement('option');
                    o.value = mr;
                    o.textContent = 'MR ' + mr;
                    sel.appendChild(o);
                });
            });
            state.mrPopulated = true;
        }
        if (!state.kecPopulated && Array.isArray(kecList) && kecList.length) {
            const kecSel = document.getElementById('agKec');
            if (kecSel) {
                kecList.forEach(k => {
                    const o = document.createElement('option');
                    o.value = k;
                    o.textContent = k;
                    kecSel.appendChild(o);
                });
                state.kecPopulated = true;
            }
        }
    }

    function pill(text, tone = 'secondary') {
        return `<span class="tm-pill tm-pill-${esc(tone)}">${esc(text)}</span>`;
    }

    // =========================================================================
    // TAB SWITCHING & PERIOD CONTROL
    // =========================================================================
    function switchTab(tab) {
        state.activeTab = tab;
        document.querySelectorAll('#tmMainTabs .nav-link').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tab === tab);
        });
        document.querySelectorAll('.tm-tab-pane').forEach(p => {
            p.classList.toggle('d-none', p.id !== 'pane-' + tab);
        });
        refreshActiveTab(false);
    }

    function refreshActiveTab(forcePg = false) {
        switch (state.activeTab) {
            case 'dashboard': loadDashboard(forcePg); break;
            case 'agenda': loadAgenda(1); break;
            case 'activities': loadActivities(1); break;
            case 'inactive': loadInactive(1); break;
            case 'promo': loadMasterPromos(); loadPromoLogs(); break;
            case 'voucher_poin': loadVoucherPoinTab(forcePg); break;
            case 'target': loadTargetBelanja(1); break;
            case 'orders': loadOrders(1); break;
            case 'warehouse': loadWarehouseStock(1); break;
            case 'ongkir': ensureAiOngkirLoaded(forcePg); break;
            case 'complaints': loadComplaints(); break;
            case 'reports': loadReports(); break;
        }
    }

    function applyCustomPeriod() {
        state.preset = 'custom';
        state.start = document.getElementById('globalStart').value;
        state.end = document.getElementById('globalEnd').value;
        refreshActiveTab(false);
    }

    // =========================================================================
    // D. DASHBOARD UTAMA (14 KPI)
    // =========================================================================
    async function loadDashboard(force = false) {
        const grid = document.getElementById('dashKpiGrid');
        const errBox = document.getElementById('dashError');
        errBox.classList.add('d-none');
        grid.innerHTML = `<div class="tm-loading w-100" style="grid-column:1/-1;"><i class="fa-solid fa-spinner fa-spin me-2"></i>Mengagregasi data PostgreSQL &amp; aktivitas telemarketing...</div>`;

        try {
            const d = await apiGet('dashboard', force ? { refresh: 1 } : {});
            state.settings = d.settings;
            populateMrDropdowns(d.mr_list, d.kec_list);
            document.getElementById('lblActivePeriod').textContent = d.period.label;
            document.getElementById('lblLastSync').textContent = 'Sync: ' + d.generated_at;
            document.getElementById('dashAttrNote').textContent = d.attribution_note;
            document.getElementById('badgeScopeLabel').textContent = d.settings.member_scope === 'spi_only'
                ? 'Filter: Flag SPI (Y)'
                : 'Cakupan: Semua Member Merah 2H';

            const badgeComp = document.getElementById('badgeOpenComplaints');
            if (d.kpis.open_complaints > 0) {
                badgeComp.textContent = d.kpis.open_complaints;
                badgeComp.classList.remove('d-none');
            } else {
                badgeComp.classList.add('d-none');
            }

            const k = d.kpis;
            const cards = [
                { lbl:'1. Total Member Target', val:fmtNum(k.total_member_target), sub:'Master Member Merah 2H aktif', icon:'fa-users', bg:'#dbeafe', col:'#1d4ed8' },
                { lbl:'2. Harus Dihubungi Hari Ini', val:fmtNum(k.due_today_count), sub:'Prioritas tinggi / follow-up jatuh tempo', icon:'fa-bell', bg:'#fee2e2', col:'#dc2626' },
                { lbl:'3. Member Sudah Dihubungi', val:fmtNum(k.contacted_members), sub:`Total ${fmtNum(k.total_contact_activities)} aktivitas kontak`, icon:'fa-phone-volume', bg:'#dcfce7', col:'#15803d' },
                { lbl:'4. Member Belum Dihubungi', val:fmtNum(k.uncontacted_members), sub:'Belum ada log kontak pada periode ini', icon:'fa-user-minus', bg:'#f1f5f9', col:'#475569' },
                { lbl:'5. Berhasil Dihubungi', val:fmtNum(k.reached_members), sub:'Tersambung / merespons kontak', icon:'fa-circle-check', bg:'#d1fae5', col:'#047857' },
                { lbl:'6. Tidak Bisa Dihubungi', val:fmtNum(k.unreached_members), sub:'Tidak diangkat / nomor tidak aktif', icon:'fa-phone-slash', bg:'#fef3c7', col:'#b45309' },
                { lbl:'7. Potensi Aktif Kembali', val:fmtNum(k.potential_reactivation), sub:'Vakum dgn histori/minat reaktivasi', icon:'fa-seedling', bg:'#f3e8ff', col:'#7c3aed' },
                { lbl:'8. Sudah Kembali Belanja', val:fmtNum(k.reactivated_members), sub:`Terkait kontak TM: ${fmtNum(k.reactivated_after_contact)} member`, icon:'fa-rotate-left', bg:'#ccfbf1', col:'#0f766e' },
                { lbl:'9. Order Teratribusi TM', val:fmtNum(k.tm_linked_orders) + ' PB', sub:`Linked PB: ${k.tm_linked_orders} | Pasca-kontak: ${k.tm_window_orders} | Semua PB: ${fmtNum(k.all_member_orders)}`, icon:'fa-cart-plus', bg:'#e0e7ff', col:'#4338ca' },
                { lbl:'10. Nilai Penjualan Terkait TM', val:fmtRp(k.tm_attributed_sales), sub:`Linked: ${fmtRp(k.tm_linked_sales)} | Total Toko: ${fmtRp(k.all_member_sales)}`, icon:'fa-rupiah-sign', bg:'#dcfce7', col:'#15803d' },
                { lbl:'11. Jumlah Keluhan (Periode)', val:fmtNum(k.total_complaints_period), sub:'Total tiket tercatat periode ini', icon:'fa-comment-dots', bg:'#ffedd5', col:'#c2410c' },
                { lbl:'12. Keluhan Belum Selesai', val:fmtNum(k.open_complaints), sub:`Terlambat SLA: ${fmtNum(k.overdue_complaints)} tiket`, icon:'fa-triangle-exclamation', bg:'#fee2e2', col:'#b91c1c' },
                { lbl:'13. Pencapaian Target Kontak', val:k.contact_target_pct !== null ? k.contact_target_pct + '%' : 'N/A', sub:`${fmtNum(k.total_contact_activities)} / ${fmtNum(k.contact_target)} target periode`, icon:'fa-bullseye', bg:'#e0f2fe', col:'#0369a1' },
                { lbl:'14. Pencapaian Target Order', val:k.order_target_pct !== null ? k.order_target_pct + '%' : 'N/A', sub:`Terverifikasi: ${fmtNum(Math.max(k.tm_linked_orders, k.tm_confirmed_order_acts))} / ${fmtNum(k.order_target)}`, icon:'fa-trophy', bg:'#fef9c3', col:'#a16207' },
            ];

            grid.innerHTML = cards.map(c => `
                <div class="tm-kpi">
                    <div class="tm-kpi-top">
                        <div class="tm-kpi-label">${esc(c.lbl)}</div>
                        <div class="tm-kpi-icon" style="background:${c.bg};color:${c.col};"><i class="fa-solid ${c.icon}"></i></div>
                    </div>
                    <div class="tm-kpi-val">${esc(c.val)}</div>
                    <div class="tm-kpi-sub">${esc(c.sub)}</div>
                </div>
            `).join('');

            // Chart 1: Daily Activities
            const dailyEmpty = document.getElementById('chartDashDailyEmpty');
            if (state.charts.dashDaily) state.charts.dashDaily.destroy();
            if (!d.daily_activities || d.daily_activities.length === 0) {
                dailyEmpty.classList.remove('d-none');
            } else {
                dailyEmpty.classList.add('d-none');
                state.charts.dashDaily = new Chart(document.getElementById('chartDashDaily'), {
                    type: 'bar',
                    data: {
                        labels: d.daily_activities.map(x => x.dt),
                        datasets: [
                            { label: 'Total Kontak', data: d.daily_activities.map(x => Number(x.total)), backgroundColor: 'rgba(37,99,235,0.75)', borderRadius: 6 },
                            { label: 'Berhasil Dihubungi', data: d.daily_activities.map(x => Number(x.reached)), backgroundColor: 'rgba(5,150,105,0.8)', borderRadius: 6 },
                            { label: 'Berminat / Order', data: d.daily_activities.map(x => Number(x.positive)), backgroundColor: 'rgba(217,119,6,0.85)', borderRadius: 6 },
                        ]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
                });
            }

            // Chart 2: Classification Doughnut
            if (state.charts.dashStatus) state.charts.dashStatus.destroy();
            const cc = d.classification_counts;
            state.charts.dashStatus = new Chart(document.getElementById('chartDashStatus'), {
                type: 'doughnut',
                data: {
                    labels: ['Aktif', 'Perlu Perhatian', 'Belanja Menurun', 'Tidak Aktif', 'Potensi Reaktivasi', 'Kembali Aktif'],
                    datasets: [{
                        data: [cc.aktif, cc.perlu_perhatian, cc.belanja_menurun, cc.tidak_aktif, cc.potensi_reaktivasi, cc.kembali_aktif],
                        backgroundColor: ['#16a34a', '#0284c7', '#f59e0b', '#dc2626', '#7c3aed', '#0d9488'],
                        borderWidth: 2
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
            });

            // Due followups table
            const fuBody = document.getElementById('dashDueFollowupsBody');
            if (!d.due_followups.length) {
                fuBody.innerHTML = `<tr><td colspan="4" class="tm-empty py-3">Tidak ada follow-up jatuh tempo hari ini.</td></tr>`;
            } else {
                fuBody.innerHTML = d.due_followups.map(f => `
                    <tr>
                        <td>
                            <a href="#" class="fw-bold text-decoration-none" onclick="TM.openMemberDetail('${esc(f.cus_kodemember)}');return false;">${esc(f.nama_member)}</a>
                            <div class="small text-muted">${esc(f.cus_kodemember)}</div>
                        </td>
                        <td><span class="tm-pill tm-pill-danger">${esc(f.followup_date)}</span></td>
                        <td class="small">${esc(f.summary).slice(0, 80)}</td>
                        <td class="text-end text-nowrap">
                            ${f.wa_number ? `<a href="${waLink(f.wa_number, f.nama_member, 'agenda')}" target="_blank" class="btn btn-xs btn-success btn-sm py-0 px-2" title="WhatsApp (Template SPI)"><i class="fa-brands fa-whatsapp"></i></a>` : ''}
                            <button class="btn btn-xs btn-primary btn-sm py-0 px-2" onclick="TM.openQuickActivity('${esc(f.cus_kodemember)}','${esc(f.nama_member)}')" title="Follow-up"><i class="fa-solid fa-phone"></i></button>
                            <button class="btn btn-xs btn-outline-success btn-sm py-0 px-2" onclick="TM.markFollowupDone(${f.id})" title="Tandai Selesai"><i class="fa-solid fa-check"></i></button>
                        </td>
                    </tr>
                `).join('');
            }

            // Recent activities table
            const raBody = document.getElementById('dashRecentActsBody');
            if (!d.recent_activities.length) {
                raBody.innerHTML = `<tr><td colspan="4" class="tm-empty py-3">Belum ada aktivitas tercatat. Klik <b>Catat Aktivitas</b> untuk memulai.</td></tr>`;
            } else {
                raBody.innerHTML = d.recent_activities.map(a => `
                    <tr>
                        <td class="small text-nowrap">${esc(a.contact_at.slice(0, 16))}</td>
                        <td>
                            <a href="#" class="fw-bold text-decoration-none" onclick="TM.openMemberDetail('${esc(a.cus_kodemember)}');return false;">${esc(a.nama_member)}</a>
                            <div class="small text-muted">${esc(a.summary).slice(0, 60)}</div>
                        </td>
                        <td>${pill(a.status_label, 'primary')}</td>
                        <td class="small">${esc(a.agent_name)}</td>
                    </tr>
                `).join('');
            }
        } catch (e) {
            errBox.textContent = 'Gagal memuat dashboard: ' + e.message;
            errBox.classList.remove('d-none');
            grid.innerHTML = '';
        }
    }

    // =========================================================================
    // E. AGENDA KONTAK
    // =========================================================================
    async function loadAgenda(page = 1) {
        const tbody = document.getElementById('agendaTableBody');
        tbody.innerHTML = `<tr><td colspan="9" class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Menyusun prioritas agenda kontak...</td></tr>`;
        try {
            const d = await apiGet('agenda', {
                q: document.getElementById('agSearch').value,
                mr: document.getElementById('agMr').value,
                kec: document.getElementById('agKec')?.value || '',
                priority: document.getElementById('agPriority').value,
                status: document.getElementById('agStatus').value,
                contact_state: document.getElementById('agContactState').value,
                sort: document.getElementById('agSort').value,
                page,
                limit: 20,
            });
            document.getElementById('agendaMeta').textContent = `Menampilkan ${d.items.length} dari ${fmtNum(d.total)} member (Halaman ${d.page}/${d.total_pages})`;
            renderPagination('agendaPagination', d.page, d.total_pages, (p) => loadAgenda(p));

            if (!d.items.length) {
                tbody.innerHTML = `<tr><td colspan="9" class="tm-empty">Tidak ada member yang sesuai filter.</td></tr>`;
                return;
            }
            tbody.innerHTML = d.items.map(m => {
                const pTone = m.priority === 'tinggi' ? 'danger' : (m.priority === 'sedang' ? 'warning' : 'secondary');
                const normWa = normalizeWaNumber(m.wa_number || m.no_hp);
                const isChecked = normWa && state.waBlastQueue.some(x => x.wa === normWa);
                const itemPayload = JSON.stringify({
                    kode_member: m.kode_member,
                    nama_member: m.nama_member,
                    wa: normWa,
                    no_hp: m.no_hp || '',
                    last_trx_date: m.last_trx_date || '-',
                    days_since_trx: m.days_since_trx
                }).replace(/'/g, '&#39;');
                return `
                    <tr>
                        <td class="text-center">
                            ${normWa ? `<input type="checkbox" class="form-check-input wa-blast-chk" data-wa="${esc(normWa)}" ${isChecked ? 'checked' : ''} onchange='TM.toggleWaBlast(this, ${itemPayload})' title="Pilih untuk WA Blast (maks. 10 nomor)">` : '<span class="text-muted">-</span>'}
                        </td>
                        <td style="cursor:pointer;" onclick="TM.openMemberDetail('${esc(m.kode_member)}')">
                            <a href="#" class="fw-bold text-dark text-decoration-none" onclick="TM.openMemberDetail('${esc(m.kode_member)}');return false;">${esc(m.nama_member)}</a>
                            <div class="small text-muted font-monospace">${esc(m.kode_member)} ${m.flag_spi === 'Y' ? '<span class="badge bg-danger-subtle text-danger">SPI</span>' : ''}</div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold">${esc(m.no_hp || '-')}</div>
                            <div class="text-muted text-truncate" style="max-width:190px;" title="${esc(m.alamat)}">${esc(m.kecamatan || '-')} · ${esc(m.alamat || '-')}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">${esc(m.mr || '-')}</span></td>
                        <td class="small text-nowrap">
                            <div>${esc(m.last_trx_date || 'Belum ada (180h)')}</div>
                            <div class="text-muted">${m.days_since_trx !== null ? m.days_since_trx + ' hari lalu' : '-'} · ${fmtRp(m.last_trx_value)}</div>
                        </td>
                        <td>
                            ${pill(m.status_label, m.status_badge)}
                            <div class="small text-muted mt-1">${esc(m.trend_text)}</div>
                        </td>
                        <td>
                            ${pill(m.priority_label + ' (' + m.priority_score + ')', pTone)}
                            <div class="mt-1">${m.reasons.slice(0, 3).map(r => `<span class="tm-reason">${esc(r)}</span>`).join('')}</div>
                        </td>
                        <td class="small">
                            <div>Log: <strong>${m.total_activities}x</strong></div>
                            <div class="text-muted">${m.last_contact_at ? m.last_contact_at.slice(0, 10) : 'Belum kontak'}</div>
                            ${m.next_followup_date ? `<div class="text-primary fw-semibold">FU: ${esc(m.next_followup_date)}</div>` : ''}
                        </td>
                        <td class="text-end text-nowrap">
                            ${m.wa_number ? `<a href="${waLink(m.wa_number, m.nama_member, m.status_code === 'tidak_aktif' || m.status_code === 'belanja_menurun' ? 'inactive' : 'agenda')}" target="_blank" class="btn btn-sm btn-success py-1 px-2" title="Chat WhatsApp (Template SPI)"><i class="fa-brands fa-whatsapp"></i></a>` : ''}
                            ${m.no_hp ? `<a href="tel:${esc(m.no_hp)}" class="btn btn-sm btn-outline-dark py-1 px-2" title="Telepon"><i class="fa-solid fa-phone"></i></a>` : ''}
                            <button class="btn btn-sm btn-outline-info py-1 px-2" onclick="TM.openAiOngkir('${esc(m.kode_member)}','sim')" title="Simulasi AI Ongkir Member Ini"><i class="fa-solid fa-truck-fast"></i></button>
                            <button class="btn btn-sm btn-primary py-1 px-2" onclick="TM.openQuickActivity('${esc(m.kode_member)}','${esc(m.nama_member)}')" title="Catat Aktivitas"><i class="fa-solid fa-pen-to-square"></i></button>
                            <button class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="TM.openMemberDetail('${esc(m.kode_member)}')" title="Detail Member"><i class="fa-solid fa-eye"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-danger p-3">Error: ${esc(e.message)}</td></tr>`;
        }
    }

    // =========================================================================
    // F. AKTIVITAS TELEMARKETING
    // =========================================================================
    async function loadActivities(page = 1) {
        const tbody = document.getElementById('activitiesTableBody');
        tbody.innerHTML = `<tr><td colspan="8" class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat riwayat aktivitas...</td></tr>`;
        try {
            const d = await apiGet('activities', {
                q: document.getElementById('actSearch').value,
                status: document.getElementById('actStatusFilter').value,
                page,
                limit: 25,
            });
            document.getElementById('activitiesMeta').textContent = `Menampilkan ${d.items.length} dari ${fmtNum(d.total)} aktivitas`;
            renderPagination('activitiesPagination', d.page, d.total_pages, (p) => loadActivities(p));

            if (!d.items.length) {
                tbody.innerHTML = `<tr><td colspan="8" class="tm-empty">Belum ada aktivitas pada periode &amp; filter ini.</td></tr>`;
                return;
            }
            tbody.innerHTML = d.items.map(a => `
                <tr>
                    <td class="small text-nowrap">${esc(a.contact_at.slice(0, 16))}</td>
                    <td>
                        <a href="#" class="fw-bold text-decoration-none" onclick="TM.openMemberDetail('${esc(a.cus_kodemember)}');return false;">${esc(a.nama_member)}</a>
                        <div class="small text-muted font-monospace">${esc(a.cus_kodemember)}</div>
                    </td>
                    <td class="small">
                        <div class="fw-semibold">${esc(a.agent_name)}</div>
                        <span class="badge bg-light text-secondary border text-uppercase">${esc(a.channel)}</span>
                    </td>
                    <td>${pill(a.status_label, a.status_badge)}</td>
                    <td class="small" style="max-width:300px;">
                        <div>${esc(a.summary)}</div>
                        ${a.promo_offered ? `<div class="text-success"><i class="fa-solid fa-tag me-1"></i>Promo: ${esc(a.promo_offered)}</div>` : ''}
                        ${a.product_offered ? `<div class="text-primary"><i class="fa-solid fa-box me-1"></i>Produk: ${esc(a.product_offered)}</div>` : ''}
                        ${a.obstacle ? `<div class="text-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Kendala: ${esc(a.obstacle)}</div>` : ''}
                    </td>
                    <td class="small text-nowrap">
                        ${Number(a.order_potential) > 0 ? `<div>Potensi: <b>${fmtRp(a.order_potential)}</b></div>` : ''}
                        ${a.linked_nopb ? `<span class="badge bg-success-subtle text-success border">PB: ${esc(a.linked_nopb)}</span>` : '<span class="text-muted">-</span>'}
                    </td>
                    <td class="small text-nowrap">
                        ${a.followup_date ? (Number(a.followup_done) ? `<span class="text-muted text-decoration-line-through">${esc(a.followup_date)}</span>` : `<span class="tm-pill tm-pill-info">${esc(a.followup_date)}</span>`) : '-'}
                    </td>
                    <td class="text-end text-nowrap">
                        ${a.followup_date && !Number(a.followup_done) ? `<button class="btn btn-sm btn-outline-success py-0 px-2" onclick="TM.markFollowupDone(${a.id})" title="Tandai Follow-up Selesai"><i class="fa-solid fa-check"></i></button>` : ''}
                        <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="TM.openQuickActivity('${esc(a.cus_kodemember)}','${esc(a.nama_member)}')" title="Catat Lanjutan"><i class="fa-solid fa-plus"></i></button>
                    </td>
                </tr>
            `).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-danger p-3">Error: ${esc(e.message)}</td></tr>`;
        }
    }

    async function markFollowupDone(id) {
        try {
            await apiPost('mark_followup_done', { id });
            toast('Follow-up ditandai selesai.');
            refreshActiveTab(false);
        } catch (e) {
            toast(e.message, 'danger');
        }
    }

    // =========================================================================
    // G. MEMBER TIDAK AKTIF / BELANJA MENURUN
    // =========================================================================
    async function loadInactive(page = 1) {
        const tbody = document.getElementById('inactiveTableBody');
        tbody.innerHTML = `<tr><td colspan="11" class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Menganalisis tren belanja member...</td></tr>`;
        try {
            const d = await apiGet('inactive_analysis', {
                classification: state.inactiveClass,
                mr: document.getElementById('inactMr').value,
                q: document.getElementById('inactSearch').value,
                page,
                limit: 20,
            });

            const defs = [
                { k:'all', lbl:'Semua Member', cnt: Object.values(d.summary).reduce((a,b)=>a+b,0), col:'text-dark' },
                { k:'belanja_menurun', lbl:'Belanja Menurun', cnt: d.summary.belanja_menurun, col:'text-warning' },
                { k:'tidak_aktif', lbl:'Tidak Aktif', cnt: d.summary.tidak_aktif, col:'text-danger' },
                { k:'potensi_reaktivasi', lbl:'Potensi Reaktivasi', cnt: d.summary.potensi_reaktivasi, col:'text-primary' },
                { k:'perlu_perhatian', lbl:'Perlu Perhatian', cnt: d.summary.perlu_perhatian, col:'text-info' },
                { k:'kembali_aktif', lbl:'Kembali Aktif', cnt: d.summary.kembali_aktif, col:'text-success' },
            ];
            document.getElementById('inactiveClassCards').innerHTML = defs.map(x => `
                <div class="col-6 col-md-4 col-lg-2">
                    <button type="button" class="tm-cls-btn ${state.inactiveClass === x.k ? 'active' : ''}" onclick="TM.setInactiveClass('${x.k}')">
                        <div class="small text-muted fw-bold">${esc(x.lbl)}</div>
                        <div class="fs-5 fw-800 ${x.col}">${fmtNum(x.cnt)}</div>
                    </button>
                </div>
            `).join('');

            document.getElementById('inactiveCriteriaBox').innerHTML = `
                <strong>Kriteria Klasifikasi Aktif (Configurable):</strong>
                ${Object.entries(d.criteria).map(([k, v]) => `<span class="me-3 d-inline-block"><b>${esc(k.replace('_',' '))}:</b> ${esc(v)}</span>`).join('')}
            `;

            document.getElementById('inactiveMeta').textContent = `Menampilkan ${d.items.length} dari ${fmtNum(d.total)} member (${d.period.label} vs ${d.period.prev_start} s/d ${d.period.prev_end})`;
            renderPagination('inactivePagination', d.page, d.total_pages, (p) => loadInactive(p));

            if (!d.items.length) {
                tbody.innerHTML = `<tr><td colspan="11" class="tm-empty">Tidak ada member pada klasifikasi ini.</td></tr>`;
                return;
            }
            tbody.innerHTML = d.items.map(m => {
                const pctHtml = m.val_change_pct === null
                    ? '<span class="text-muted">-</span>'
                    : `<span class="fw-bold ${m.val_change_pct < 0 ? 'text-danger' : 'text-success'}">${m.val_change_pct > 0 ? '+' : ''}${m.val_change_pct}%</span>`;
                const normWa = normalizeWaNumber(m.wa_number || m.no_hp);
                const isChecked = normWa && state.waBlastQueue.some(x => x.wa === normWa);
                const itemPayload = JSON.stringify({
                    kode_member: m.kode_member,
                    nama_member: m.nama_member,
                    wa: normWa,
                    no_hp: m.no_hp || '',
                    last_trx_date: m.last_trx_date || '-',
                    days_since_trx: m.days_since_trx
                }).replace(/'/g, '&#39;');
                return `
                    <tr>
                        <td class="text-center">
                            ${normWa ? `<input type="checkbox" class="form-check-input wa-blast-chk" data-wa="${esc(normWa)}" ${isChecked ? 'checked' : ''} onchange='TM.toggleWaBlast(this, ${itemPayload})' title="Pilih untuk WA Blast (maks. 10 nomor)">` : '<span class="text-muted">-</span>'}
                        </td>
                        <td style="cursor:pointer;" onclick="TM.openMemberDetail('${esc(m.kode_member)}')">
                            <a href="#" class="fw-bold text-decoration-none" onclick="TM.openMemberDetail('${esc(m.kode_member)}');return false;">${esc(m.nama_member)}</a>
                            <div class="small text-muted">${esc(m.kode_member)} · ${esc(m.no_hp || '-')}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">${esc(m.mr || '-')}</span></td>
                        <td class="small text-nowrap">${esc(m.last_trx_date || 'Belum ada')}<div class="text-muted">${m.days_since_trx !== null ? m.days_since_trx + ' hari lalu' : '-'}</div></td>
                        <td class="small">${m.normal_interval ? '~' + m.normal_interval + ' hari' : '-'}</td>
                        <td class="text-end small">${fmtRp(m.avg_trx_value)}</td>
                        <td class="text-end small">${fmtRp(m.val_prev)}<div class="text-muted">${m.freq_prev}x</div></td>
                        <td class="text-end small fw-bold">${fmtRp(m.val_curr)}<div class="text-muted fw-normal">${m.freq_curr}x</div></td>
                        <td class="text-center small">${pctHtml}<div class="text-muted">Frek: ${m.freq_diff > 0 ? '+' : ''}${m.freq_diff}</div></td>
                        <td>${pill(m.status_label, m.status_badge)}</td>
                        <td class="text-end text-nowrap">
                            ${m.wa_number ? `<a href="${waLink(m.wa_number, m.nama_member, 'inactive')}" target="_blank" class="btn btn-sm btn-success py-0 px-2" title="Chat WA Reaktivasi"><i class="fa-brands fa-whatsapp"></i></a>` : ''}
                            <button class="btn btn-sm btn-primary py-0 px-2" onclick="TM.openQuickActivity('${esc(m.kode_member)}','${esc(m.nama_member)}')"><i class="fa-solid fa-phone"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="11" class="text-danger p-3">Error: ${esc(e.message)}</td></tr>`;
        }
    }

    function setInactiveClass(cls) {
        state.inactiveClass = cls;
        loadInactive(1);
    }

    // =========================================================================
    // H. PROMO & EDUKASI PRODUK
    // =========================================================================
    async function loadMasterPromos() {
        const tbody = document.getElementById('promoMasterBody');
        tbody.innerHTML = `<tr><td colspan="4" class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat promo aktif SPI...</td></tr>`;
        try {
            const items = await apiGet('promos_master', {
                type: document.getElementById('promoMasterType').value,
                q: document.getElementById('promoMasterSearch').value,
                limit: 60,
            });
            if (!items.length) {
                tbody.innerHTML = `<tr><td colspan="4" class="tm-empty">Tidak ditemukan promo aktif sesuai filter.</td></tr>`;
                return;
            }
            tbody.innerHTML = items.map((p) => `
                <tr>
                    <td class="small">
                        <div class="d-flex align-items-center gap-2">
                            ${productImgHtml(p.plu, p.nama_promo, true)}
                            <div>
                                ${pill(p.jenis_promo, p.jenis_promo === 'PROMO_MD' ? 'primary' : (p.jenis_promo === 'CASHBACK' ? 'success' : 'warning'))}
                                <div class="font-monospace text-muted mt-1">${esc(p.kode_promo)}</div>
                            </div>
                        </div>
                    </td>
                    <td class="small">
                        <div class="fw-bold">${esc(p.nama_promo)}</div>
                        <div class="text-muted">PLU: ${esc(p.plu)} · ${esc(p.info_promo)}</div>
                    </td>
                    <td class="small text-nowrap">${esc(p.tgl_awal)}<br>s/d ${esc(p.tgl_akhir)}</td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-success py-0 px-2" onclick='TM.openPromoLogFromMaster(${JSON.stringify(p).replace(/'/g,"&#39;")})'>
                            <i class="fa-solid fa-paper-plane me-1"></i> Sampaikan
                        </button>
                    </td>
                </tr>
            `).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="4" class="text-danger p-3">Error: ${esc(e.message)}</td></tr>`;
        }
    }

    async function loadPromoLogs() {
        const tbody = document.getElementById('promoLogsBody');
        try {
            const d = await apiGet('promo_logs', { q: document.getElementById('promoLogSearch')?.value || '' });
            const s = d.summary;
            document.getElementById('promoSummaryGrid').innerHTML = [
                { l:'Member Terima Info Promo', v:fmtNum(s.members_informed), sub:`${fmtNum(s.total_delivered_logs)} total penyampaian` },
                { l:'Member Merespons', v:fmtNum(s.members_responded), sub:'Aktif bertanya / menanggapi' },
                { l:'Member Tertarik', v:fmtNum(s.members_interested), sub:'Minat tinggi / siap order' },
                { l:'Transaksi Terkait Promo', v:fmtNum(s.linked_pb_transactions) + ' PB', sub:`Klaim m_gift_h sistem: ${fmtNum(s.gift_system_transactions)}` },
            ].map(x => `<div class="tm-kpi"><div class="tm-kpi-label">${esc(x.l)}</div><div class="tm-kpi-val mt-1">${esc(x.v)}</div><div class="tm-kpi-sub">${esc(x.sub)}</div></div>`).join('');

            document.getElementById('topPromosResponded').innerHTML = d.top_promos_responded.length
                ? d.top_promos_responded.map(x => `<div class="d-flex justify-content-between border-bottom py-1"><span class="text-truncate me-2">${esc(x.promo)}</span><b>${x.respons}x</b></div>`).join('')
                : '<span class="text-muted">Belum ada data respons promo.</span>';

            document.getElementById('topProductsAsked').innerHTML = d.top_products_asked.length
                ? d.top_products_asked.map(x => `<div class="d-flex justify-content-between border-bottom py-1"><span class="text-truncate me-2">${esc(x.produk)}</span><b>${x.jumlah}x</b></div>`).join('')
                : '<span class="text-muted">Belum ada produk tercatat.</span>';

            if (!d.logs.length) {
                tbody.innerHTML = `<tr><td colspan="4" class="tm-empty py-3">Belum ada log penyampaian promo pada periode ini.</td></tr>`;
                return;
            }
            tbody.innerHTML = d.logs.map(l => `
                <tr>
                    <td class="small">
                        <div class="fw-bold">${esc(l.nama_member)}</div>
                        <div class="text-muted">${esc(l.delivered_at.slice(0, 10))} · ${esc(l.agent_name)}</div>
                    </td>
                    <td class="small">
                        <div class="fw-semibold">${esc(l.promo_name)}</div>
                        <div class="text-muted">${esc(l.plu || '-')} ${esc(l.product_name || '')}</div>
                    </td>
                    <td>
                        ${pill(l.member_response, l.member_response === 'tertarik' || l.member_response === 'order' ? 'success' : 'info')}
                        ${l.linked_nopb ? `<div class="small font-monospace text-success mt-1">${esc(l.linked_nopb)}</div>` : ''}
                    </td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick='TM.editPromoLog(${JSON.stringify(l).replace(/'/g,"&#39;")})' title="Update Respons / No PB"><i class="fa-solid fa-pen"></i></button>
                    </td>
                </tr>
            `).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="4" class="text-danger p-3">Error: ${esc(e.message)}</td></tr>`;
        }
    }

    // =========================================================================
    // I. TARGET BELANJA MEMBER
    // =========================================================================
    async function loadTargetBelanja(page = 1) {
        const tbody = document.getElementById('targetTableBody');
        tbody.innerHTML = `<tr><td colspan="8" class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Menghitung realisasi belanja MTD...</td></tr>`;
        try {
            const d = await apiGet('target_belanja', {
                q: document.getElementById('tgtSearch').value,
                mr: document.getElementById('tgtMr').value,
                status: document.getElementById('tgtStatus').value,
                page,
                limit: 20,
            });
            document.getElementById('targetPeriodLabel').textContent = d.period_label + (d.global_target > 0 ? ' · Ketentuan Global: ' + fmtRp(d.global_target) : ' · Target Global Belum Ditetapkan');
            document.getElementById('targetNotConfiguredAlert').classList.toggle('d-none', d.is_configured);

            const s = d.summary;
            document.getElementById('targetSummaryGrid').innerHTML = [
                { l:'Member Bertarget', v:fmtNum(s.configured), sub:'Global atau custom target' },
                { l:'Target Tercapai', v:fmtNum(s.tercapai), sub:'Realisasi >= 100% target' },
                { l:'Hampir Tercapai', v:fmtNum(s.hampir), sub:'80% - 99% (Prioritas dorong order!)' },
                { l:'Belum Memenuhi', v:fmtNum(s.kurang), sub:'Sudah belanja < 80% target' },
                { l:'Belum Belanja (MTD)', v:fmtNum(s.nol), sub:'Realisasi Rp 0 bulan ini' },
            ].map(x => `<div class="tm-kpi"><div class="tm-kpi-label">${esc(x.l)}</div><div class="tm-kpi-val mt-1">${esc(x.v)}</div><div class="tm-kpi-sub">${esc(x.sub)}</div></div>`).join('');

            document.getElementById('targetMeta').textContent = `Menampilkan ${d.items.length} dari ${fmtNum(d.total)} member`;
            renderPagination('targetPagination', d.page, d.total_pages, (p) => loadTargetBelanja(p));

            if (!d.items.length) {
                tbody.innerHTML = `<tr><td colspan="8" class="tm-empty">Tidak ada data sesuai filter.</td></tr>`;
                return;
            }
            tbody.innerHTML = d.items.map(r => {
                const pct = r.pencapaian !== null ? Math.min(100, r.pencapaian) : 0;
                const tone = r.status_code === 'tercapai' ? 'success' : (r.status_code === 'hampir' ? 'primary' : (r.status_code === 'kurang' ? 'warning' : (r.status_code === 'nol' ? 'danger' : 'secondary')));
                return `
                    <tr>
                        <td>
                            <a href="#" class="fw-bold text-decoration-none" onclick="TM.openMemberDetail('${esc(r.kode_member)}');return false;">${esc(r.nama_member)}</a>
                            <div class="small text-muted">${esc(r.kode_member)}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">${esc(r.mr || '-')}</span></td>
                        <td class="text-end small">${r.target > 0 ? fmtRp(r.target) + (r.is_custom ? ' <span class="badge bg-info-subtle text-info">Custom</span>' : '') : '<span class="text-muted">Belum diatur</span>'}</td>
                        <td class="text-end fw-bold small">${fmtRp(r.realisasi)}</td>
                        <td class="text-end small text-danger">${r.kekurangan !== null ? fmtRp(r.kekurangan) : '-'}</td>
                        <td>
                            ${r.pencapaian !== null ? `
                                <div class="d-flex justify-content-between small"><span>${r.pencapaian}%</span></div>
                                <div class="progress" style="height:6px;"><div class="progress-bar bg-${tone === 'danger' ? 'danger' : (tone === 'success' ? 'success' : (tone === 'warning' ? 'warning' : 'primary'))}" style="width:${pct}%"></div></div>
                            ` : '<span class="small text-muted">-</span>'}
                        </td>
                        <td>${pill(r.status_label, tone)}</td>
                        <td class="text-end text-nowrap">
                            ${r.wa_number ? `<a href="${waLink(r.wa_number, r.nama_member, 'target')}" target="_blank" class="btn btn-sm btn-success py-0 px-2" title="Chat WA Target Belanja"><i class="fa-brands fa-whatsapp"></i></a>` : ''}
                            <button class="btn btn-sm btn-primary py-0 px-2" onclick="TM.openQuickActivity('${esc(r.kode_member)}','${esc(r.nama_member)}')"><i class="fa-solid fa-phone"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-danger p-3">Error: ${esc(e.message)}</td></tr>`;
        }
    }

    // =========================================================================
    // J. ORDER & PENJUALAN
    // =========================================================================
    async function loadOrders(page = 1) {
        const tbody = document.getElementById('ordersTableBody');
        tbody.innerHTML = `<tr><td colspan="8" class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat order PB OBI...</td></tr>`;
        try {
            const d = await apiGet('orders', {
                q: document.getElementById('ordSearch').value,
                status: document.getElementById('ordStatus').value,
                attribution: document.getElementById('ordAttr').value,
                min_val: document.getElementById('ordMinVal').value,
                agent: document.getElementById('ordAgent').value,
                page,
                limit: 25,
            });
            const a = d.attribution_summary;
            document.getElementById('ordersSummaryGrid').innerHTML = [
                { l:'Total PB Valid (Sistem)', v:fmtNum(d.summary.valid_orders), sub:`Nilai: ${fmtRp(d.summary.total_value)}` },
                { l:'Order Terhubung No PB (TM)', v:fmtNum(a.linked_orders), sub:`Nilai Terverifikasi: ${fmtRp(a.linked_value)}` },
                { l:`Indikasi Pasca-Kontak (${a.window_days}h)`, v:fmtNum(a.window_orders), sub:`Nilai Indikasi: ${fmtRp(a.window_value)}` },
            ].map(x => `<div class="tm-kpi"><div class="tm-kpi-label">${esc(x.l)}</div><div class="tm-kpi-val mt-1">${esc(x.v)}</div><div class="tm-kpi-sub">${esc(x.sub)}</div></div>`).join('');

            document.getElementById('ordersMeta').textContent = `Menampilkan ${d.items.length} baris (Total filter PG: ${fmtNum(d.summary.total_rows)} PB)`;
            renderPagination('ordersPagination', d.page, d.total_pages, (p) => loadOrders(p));

            if (!d.items.length) {
                tbody.innerHTML = `<tr><td colspan="9" class="tm-empty">Tidak ada transaksi PB pada filter ini.</td></tr>`;
                return;
            }
            tbody.innerHTML = d.items.map(o => {
                const stTone = o.obi_recid === '6' ? 'success' : (String(o.obi_recid).toUpperCase().includes('B') ? 'danger' : 'warning');
                const attrTone = o.attribution_type === 'linked' ? 'emerald' : (o.attribution_type === 'window' ? 'info' : 'secondary');
                const estStr = (o.est_kirim_mulai || o.est_kirim_maks)
                    ? `<div class="text-primary" style="font-size:0.7rem;"><i class="fa-regular fa-clock me-1"></i>Est: ${esc(o.est_kirim_mulai || '-')} s/d ${esc(o.est_kirim_maks || '-')}</div>`
                    : '';
                return `
                    <tr>
                        <td class="small text-nowrap">${esc(o.tgl_pb)}</td>
                        <td class="small font-monospace">
                            <div class="fw-bold">${esc(o.no_pb)}</div>
                            <div class="text-muted">${esc(o.no_trans)}</div>
                        </td>
                        <td class="small">
                            <a href="#" class="fw-bold text-decoration-none" onclick="TM.openMemberDetail('${esc(o.kode_member)}');return false;">${esc(o.nama_member)}</a>
                            <div class="text-muted">${esc(o.kode_member)} · MR ${esc(o.mr)}</div>
                        </td>
                        <td class="text-end fw-bold small">${fmtRp(o.nilai_transaksi)}</td>
                        <td class="text-center small">${fmtNum(o.jumlah_item)}</td>
                        <td>
                            ${pill(o.status_pb, stTone)}
                            ${o.jam_selesaipick ? `<div class="text-muted" style="font-size:0.68rem;">Pick: ${esc(o.jam_selesaipick)}</div>` : ''}
                        </td>
                        <td class="small">${esc(o.status_pengiriman)}${estStr}</td>
                        <td class="small">${pill(o.attribution_label, attrTone)}${o.attribution_agent !== '-' ? `<div class="text-muted mt-1">Petugas: ${esc(o.attribution_agent)}</div>` : ''}</td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="TM.openOrderItems('${esc(o.no_pb)}')" title="Cek Item & Realisasi Picking"><i class="fa-solid fa-boxes-packing"></i> Item</button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-danger p-3">Error: ${esc(e.message)}</td></tr>`;
        }
    }

    async function openOrderItems(noPb) {
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalOrderItems'));
        const body = document.getElementById('oiBody');
        document.getElementById('oiTitle').textContent = 'Detail Item PB: ' + noPb;
        document.getElementById('oiSubtitle').textContent = 'Memeriksa ketersediaan barang & realisasi picking...';
        body.innerHTML = `<div class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat rincian item...</div>`;
        modal.show();
        try {
            const d = await apiGet('order_items', { no_pb: noPb });
            const h = d.header;
            document.getElementById('oiSubtitle').textContent = `${h.nama_member} (${h.kode_member}) · ${h.ekspedisi} · Est: ${h.est_kirim_mulai || '-'} s/d ${h.est_kirim_maks || '-'}`;
            const shortItems = d.items.filter(i => Number(i.qty_realisasi) < Number(i.qty_order));
            body.innerHTML = `
                <div class="alert ${shortItems.length ? 'alert-warning' : 'alert-success'} py-2 px-3 small mb-3 rounded-3">
                    <b>${shortItems.length ? `${shortItems.length} item kurang / belum terealisasi penuh` : 'Seluruh item terealisasi sesuai order'}</b>
                    &bull; Send Pick: ${esc(h.jam_sendpick || '-')} &bull; Selesai Pick: ${esc(h.jam_selesaipick || '-')}
                    ${h.alasan_batal ? `<div class="text-danger mt-1">Alasan Batal: ${esc(h.alasan_batal)}</div>` : ''}
                </div>
                <div class="table-responsive">
                    <table class="table tm-table">
                        <thead><tr><th style="width:48px;">Foto</th><th>PLU &amp; Barang</th><th>Rak</th><th class="text-end">Order</th><th class="text-end">Realisasi</th><th class="text-end">Stok LPP</th></tr></thead>
                        <tbody>
                            ${d.items.map(i => {
                                const isShort = Number(i.qty_realisasi) < Number(i.qty_order);
                                return `
                                    <tr class="${isShort ? 'table-warning' : ''}">
                                        <td>${productImgHtml(i.plu, i.nama_produk, true)}</td>
                                        <td class="small"><div class="fw-bold">${esc(i.nama_produk)}</div><div class="font-monospace text-muted">${esc(i.plu)} · ${esc(i.unit)} (Frac ${i.frac})</div></td>
                                        <td><span class="badge bg-light text-dark border font-monospace">${esc(i.kode_rak)}</span></td>
                                        <td class="text-end small fw-bold">${fmtNum(i.qty_order)}</td>
                                        <td class="text-end small fw-bold ${isShort ? 'text-danger' : 'text-success'}">${fmtNum(i.qty_realisasi)}</td>
                                        <td class="text-end small text-muted">${fmtNum(i.stok_lpp)}</td>
                                    </tr>
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
            `;
        } catch (e) {
            body.innerHTML = `<div class="tm-error-box">${esc(e.message)}</div>`;
        }
    }

    // =========================================================================
    // STOK GUDANG PER ALAMAT + DETAIL SISA STOK + PROMO & POTONGAN + GAMBAR
    // =========================================================================
    async function loadWarehouseStock(page = 1) {
        const tbody = document.getElementById('whTableBody');
        tbody.innerHTML = `<tr><td colspan="9" class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat stok gudang, sisa LPP, promo &amp; batas limit...</td></tr>`;
        try {
            const d = await apiGet('warehouse_stock', {
                q: document.getElementById('whSearch')?.value || '',
                rak: document.getElementById('whRak')?.value || '',
                tipe: document.getElementById('whTipe')?.value || '',
                stock: document.getElementById('whStock')?.value || '',
                page,
                limit: 24,
            });

            if (!state.whRaksPopulated && Array.isArray(d.raks)) {
                const sel = document.getElementById('whRak');
                if (sel) {
                    d.raks.forEach(r => {
                        const o = document.createElement('option');
                        o.value = r;
                        o.textContent = 'Rak ' + r;
                        sel.appendChild(o);
                    });
                    state.whRaksPopulated = true;
                }
            }

            const s = d.summary;
            document.getElementById('whSummaryGrid').innerHTML = [
                { l:'Total Alamat Rak', v:fmtNum(s.total_rows), sub:`${fmtNum(s.filled_slots)} alamat berisi stok` },
                { l:'Jumlah PLU Unik', v:fmtNum(s.unique_plu), sub:'Produk terdaftar pada filter ini' },
                { l:'Alamat Sedang Promo', v:fmtNum(s.promo_slots), sub:'MD / Cashback / Gift / HJK aktif' },
                { l:'Ada Pembatasan / Limit', v:fmtNum(s.limited_slots), sub:'Dibatasi di tbtabel_maxtransaksi' },
                { l:'Total Qty di Alamat', v:fmtNum(s.total_qty_pcs) + ' pcs', sub:'Akumulasi lks_qty tbmaster_lokasi' },
            ].map(x => `<div class="tm-kpi"><div class="tm-kpi-label">${esc(x.l)}</div><div class="tm-kpi-val mt-1">${esc(x.v)}</div><div class="tm-kpi-sub">${esc(x.sub)}</div></div>`).join('');

            document.getElementById('whMeta').textContent = `Menampilkan ${d.items.length} dari ${fmtNum(s.total_rows)} alamat rak (Halaman ${d.page}/${d.total_pages})`;
            renderPagination('whPagination', d.page, d.total_pages, (p) => loadWarehouseStock(p));

            if (!d.items.length) {
                tbody.innerHTML = `<tr><td colspan="9" class="tm-empty">Tidak ada stok gudang yang sesuai filter.</td></tr>`;
                return;
            }
            tbody.innerHTML = d.items.map(r => {
                const tipeTone = r.tipe_rak === 'B' ? 'primary' : (r.tipe_rak === 'S' ? 'warning' : 'danger');
                const stTone = r.stock_status === 'aman' ? 'success' : (r.stock_status === 'menipis' ? 'warning' : 'danger');
                const hasMd = Number(r.harga_promo) > 0 && Number(r.harga_promo) < Number(r.harga_normal);
                const ctnText = r.frac > 1
                    ? `${fmtNum(r.qty_ctn)} ${esc(r.unit)}${r.qty_pcs > 0 ? ' + ' + fmtNum(r.qty_pcs) + ' pcs' : ''}`
                    : `${fmtNum(r.qty_alamat)} ${esc(r.unit)}`;
                const lppText = r.frac > 1
                    ? `${fmtNum(r.lpp_ctn)} ${esc(r.unit)}${r.lpp_pcs > 0 ? ' + ' + fmtNum(r.lpp_pcs) + ' pcs' : ''}`
                    : `${fmtNum(r.stok_lpp)} ${esc(r.unit)}`;

                // Rangkuman promo & potongan aktif di baris
                const promoBadges = [];
                if (hasMd) {
                    promoBadges.push(`<div class="mt-1"><span class="tm-pill tm-pill-danger">PROMO MD ${fmtRp(r.harga_promo)}</span> <span class="small fw-bold text-success">Hemat ${fmtRp(r.hemat_rp)} (${r.hemat_pct}%)</span>${r.promo_akhir ? ` <span class="text-muted" style="font-size:0.7rem;">s/d ${esc(r.promo_akhir)}</span>` : ''}</div>`);
                }
                if (Number(r.cb_cnt) > 0) {
                    promoBadges.push(`<div class="mt-1"><span class="tm-pill tm-pill-emerald"><i class="fa-solid fa-coins"></i> Cashback ${Number(r.cb_max_rp) > 0 ? fmtRp(r.cb_max_rp) : r.cb_cnt + ' Program'}</span> <span class="text-muted" style="font-size:0.7rem;">${esc(r.cb_nama).slice(0, 32)}</span></div>`);
                }
                if (Number(r.gf_cnt) > 0) {
                    promoBadges.push(`<div class="mt-1"><span class="tm-pill tm-pill-warning"><i class="fa-solid fa-gift"></i> Hadiah (${r.gf_cnt})</span> <span class="text-muted" style="font-size:0.7rem;">${esc(r.gf_nama).slice(0, 32)}</span></div>`);
                }
                if (Number(r.hjk_harga) > 0) {
                    promoBadges.push(`<div class="mt-1"><span class="tm-pill tm-pill-purple">HJK ${fmtRp(r.hjk_harga)}</span></div>`);
                }

                // Rangkuman Pembatasan / Limit (tbtabel_maxtransaksi)
                let limitHtml = `<span class="tm-pill tm-pill-success"><i class="fa-solid fa-check"></i> Bebas Limit</span>`;
                let limitNote = '';
                if (r.has_limit) {
                    const uLim = esc(r.limit_unit_label || 'Pcs');
                    const lm = Number(r.limit_merah || 0);
                    const lb = Number(r.limit_biru || 0);
                    const lp = Number(r.limit_platinum || 0);
                    const allSame = (lm === lb && lb === lp && lm > 0);
                    if (allSame) {
                        limitHtml = `
                            <span class="tm-pill tm-pill-danger"><i class="fa-solid fa-shield-halved"></i> Max ${fmtNum(lm)} ${uLim}</span>
                            <div class="text-muted mt-1" style="font-size:0.7rem;">Merah / Biru / Plat sama</div>
                        `;
                        limitNote = `Limit Max ${fmtNum(lm)} ${r.limit_unit_label}`;
                    } else {
                        limitHtml = `
                            <div class="d-flex flex-column gap-1">
                                <span class="tm-pill tm-pill-danger"><i class="fa-solid fa-shield-halved"></i> Merah: ${lm > 0 ? fmtNum(lm) + ' ' + uLim : '-'}</span>
                                <div class="text-muted" style="font-size:0.7rem;">Biru: <b>${lb > 0 ? fmtNum(lb) + ' ' + uLim : '-'}</b> · Plat: <b>${lp > 0 ? fmtNum(lp) + ' ' + uLim : '-'}</b></div>
                            </div>
                        `;
                        limitNote = `Limit Merah ${lm > 0 ? fmtNum(lm) + ' ' + r.limit_unit_label : '-'} | Biru ${lb > 0 ? fmtNum(lb) : '-'} | Plat ${lp > 0 ? fmtNum(lp) : '-'}`;
                    }
                    if (r.limit_is_sibling) {
                        limitHtml += `<div class="text-warning-emphasis" style="font-size:0.68rem;">PLU ${esc(r.limit_plu)} (${uLim})</div>`;
                    }
                }

                const offerNote = hasMd
                    ? `Promo MD ${fmtRp(r.harga_promo)} (Hemat ${fmtRp(r.hemat_rp)} / ${r.hemat_pct}%)`
                    : (Number(r.cb_cnt) > 0 ? `Cashback ${fmtRp(r.cb_max_rp)} (${r.cb_nama})` : (Number(r.gf_cnt) > 0 ? `Promo Hadiah (${r.gf_nama})` : ''));

                return `
                    <tr>
                        <td>${productImgHtml(r.plu, r.nama_produk, false)}</td>
                        <td class="small">
                            <a href="#" class="fw-bold text-dark text-decoration-none" onclick="TM.openStockPromoDetail('${esc(r.plu)}');return false;">${esc(r.nama_produk)}</a>
                            <div class="font-monospace text-muted">PLU: <b>${esc(r.plu)}</b> · ${esc(r.unit)} (Frac ${r.frac}) · Min Jual: ${r.min_jual} · Tag: ${esc(r.kode_tag)}</div>
                        </td>
                        <td class="small text-nowrap">
                            <span class="tm-rak-badge">${esc(r.alamat_rak)}</span>
                            <div class="mt-1">${pill(r.tipe_label, tipeTone)} ${Number(r.jml_lokasi) > 1 ? `<span class="badge bg-light text-dark border">+${Number(r.jml_lokasi) - 1} rak lain</span>` : ''}</div>
                        </td>
                        <td class="text-end small text-nowrap">
                            <div class="fw-bold ${Number(r.qty_alamat) > 0 ? 'text-dark' : 'text-danger'}">${ctnText}</div>
                            <div class="text-muted">${fmtNum(r.qty_alamat)} pcs ${Number(r.max_plano) > 0 ? '/ Max ' + fmtNum(r.max_plano) : ''}</div>
                            <div class="mt-1">${pill(r.stock_status_label, stTone)}</div>
                        </td>
                        <td class="text-end small text-nowrap">
                            <div class="fw-bold text-primary">LPP: ${lppText}</div>
                            <div class="text-muted">${fmtNum(r.stok_lpp)} pcs</div>
                            <div class="text-muted" style="font-size:0.7rem;">Display B: <b>${fmtNum(r.beam_ctn)}</b> · Gudang S: <b>${fmtNum(r.storage_ctn)}</b></div>
                        </td>
                        <td class="small" style="min-width:220px;">
                            <div class="${hasMd ? 'text-muted text-decoration-line-through' : 'fw-bold text-dark'}">Normal: ${fmtRp(r.harga_normal)}</div>
                            ${promoBadges.length ? promoBadges.join('') : '<span class="text-muted" style="font-size:0.72rem;">Tidak ada promo potongan aktif</span>'}
                        </td>
                        <td class="small text-nowrap">${limitHtml}</td>
                        <td class="small text-nowrap">${esc(r.exp_date || '-')}</td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="TM.openStockPromoDetail('${esc(r.plu)}')" title="Detail Semua Rak, Limit & Promo"><i class="fa-solid fa-circle-info"></i></button>
                            <button class="btn btn-sm btn-primary py-0 px-2" onclick="TM.offerProductFromStock('${esc(r.plu)}','${esc(r.nama_produk)}','${esc(offerNote)}','${esc(limitNote)}')" title="Tawarkan barang ini saat hubungi member">
                                <i class="fa-solid fa-phone-volume"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-danger p-3">Error: ${esc(e.message)}</td></tr>`;
        }
    }

    async function openStockPromoDetail(plu) {
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalStockDetail'));
        const body = document.getElementById('sdBody');
        document.getElementById('sdTitle').textContent = 'Detail Stok & Promo — PLU ' + plu;
        document.getElementById('sdSubtitle').textContent = 'Memuat seluruh alamat rak & daftar potongan aktif...';
        body.innerHTML = `<div class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat rincian...</div>`;
        modal.show();
        try {
            const d = await apiGet('product_stock_promo_detail', { plu });
            const p = d.product;
            document.getElementById('sdTitle').textContent = `${p.nama_produk}`;
            document.getElementById('sdSubtitle').textContent = `PLU: ${p.plu} · ${p.unit} (Frac ${p.frac}) · Min Jual: ${p.min_jual} · Tag: ${p.kode_tag}`;

            const lppStr = p.frac > 1 ? `${fmtNum(p.lpp_ctn)} ${esc(p.unit)}${p.lpp_pcs > 0 ? ' + ' + fmtNum(p.lpp_pcs) + ' pcs' : ''}` : `${fmtNum(p.stok_lpp)} ${esc(p.unit)}`;

            body.innerHTML = `
                <div class="d-flex flex-wrap gap-3 align-items-center bg-light border rounded-4 p-3 mb-3">
                    ${productImgHtml(p.plu, p.nama_produk, false)}
                    <div class="flex-grow-1 small">
                        <div class="fw-bold fs-6 text-dark">${esc(p.nama_produk)}</div>
                        <div class="mt-1">
                            <span class="me-3">Harga Normal: <b>${fmtRp(p.harga_normal)}</b></span>
                            <span class="me-3">Total Stok LPP Toko (01): <b class="text-primary">${lppStr} (${fmtNum(p.stok_lpp)} pcs)</b></span>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-primary fw-bold" onclick="bootstrap.Modal.getInstance(document.getElementById('modalStockDetail')).hide(); TM.offerProductFromStock('${esc(p.plu)}','${esc(p.nama_produk)}','')">
                        <i class="fa-solid fa-phone-volume me-1"></i> Tawarkan ke Member
                    </button>
                </div>

                <h6 class="fw-bold small text-uppercase text-muted mb-2"><i class="fa-solid fa-warehouse me-1 text-primary"></i> Sebaran Stok per Alamat Rak (${d.locations.length} lokasi)</h6>
                <div class="table-responsive border rounded-3 mb-3">
                    <table class="table tm-table mb-0">
                        <thead><tr><th>Alamat Rak</th><th>Tipe</th><th class="text-end">Sisa Stok (Ctn/Pcs)</th><th class="text-end">Qty (Pcs)</th><th class="text-end">Max Plano</th><th>Exp Date</th></tr></thead>
                        <tbody>
                            ${d.locations.length ? d.locations.map(l => `
                                <tr>
                                    <td><span class="tm-rak-badge">${esc(l.alamat_rak)}</span></td>
                                    <td>${pill(l.tipe_label, l.tipe_rak === 'B' ? 'primary' : (l.tipe_rak === 'S' ? 'warning' : 'danger'))}</td>
                                    <td class="text-end fw-bold">${fmtNum(l.qty_ctn)} ${esc(p.unit)}${l.qty_pcs > 0 ? ' + ' + fmtNum(l.qty_pcs) + ' pcs' : ''}</td>
                                    <td class="text-end">${fmtNum(l.qty)}</td>
                                    <td class="text-end text-muted">${fmtNum(l.max_plano)}</td>
                                    <td>${esc(l.exp_date || '-')}</td>
                                </tr>
                            `).join('') : '<tr><td colspan="6" class="tm-empty py-2">Belum ada alamat rak aktif.</td></tr>'}
                        </tbody>
                    </table>
                </div>

                <h6 class="fw-bold small text-uppercase text-muted mb-2"><i class="fa-solid fa-shield-halved me-1 text-danger"></i> Pembatasan / Limit Pembelian (tbtabel_maxtransaksi)</h6>
                <div class="table-responsive border rounded-3 mb-3">
                    <table class="table tm-table mb-0 small">
                        <thead>
                            <tr>
                                <th>PLU</th>
                                <th>Satuan</th>
                                <th class="text-center text-danger">Limit Member Merah</th>
                                <th class="text-center text-primary">Limit Reguler Biru</th>
                                <th class="text-center">Silver / Gold</th>
                                <th class="text-center" style="color:#6d28d9;">Limit Platinum</th>
                                <th>Update</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${Array.isArray(d.limits) && d.limits.length ? d.limits.map(lm => `
                                <tr>
                                    <td class="font-monospace fw-bold">${esc(lm.plu)}</td>
                                    <td>${esc(lm.unit_label)} (Frac ${lm.frac})</td>
                                    <td class="text-center fw-bold text-danger">${Number(lm.limit_merah) > 0 ? fmtNum(lm.limit_merah) + ' ' + esc(lm.unit_label) : '-'}</td>
                                    <td class="text-center fw-bold text-primary">${Number(lm.limit_biru) > 0 ? fmtNum(lm.limit_biru) + ' ' + esc(lm.unit_label) : '-'}</td>
                                    <td class="text-center text-muted">${Number(lm.limit_silver) > 0 ? fmtNum(lm.limit_silver) : '-'} / ${Number(lm.limit_gold1) > 0 ? fmtNum(lm.limit_gold1) : '-'}</td>
                                    <td class="text-center fw-bold" style="color:#6d28d9;">${Number(lm.limit_platinum) > 0 ? fmtNum(lm.limit_platinum) + ' ' + esc(lm.unit_label) : '-'}</td>
                                    <td class="text-muted">${esc(lm.updated_at || '-')}</td>
                                </tr>
                            `).join('') : '<tr><td colspan="7" class="text-center text-success py-2 fw-semibold"><i class="fa-solid fa-check-circle me-1"></i> Tidak ada pembatasan kuota (Bebas Limit) untuk produk ini.</td></tr>'}
                        </tbody>
                    </table>
                </div>

                <h6 class="fw-bold small text-uppercase text-muted mb-2"><i class="fa-solid fa-tags me-1 text-danger"></i> Promo &amp; Potongan Harga Aktif untuk Produk Ini</h6>
                <div class="row g-2 small">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-2 h-100">
                            <div class="fw-bold text-danger mb-1">1. Promo MD (Turun Harga) (${d.promo_md.length})</div>
                            ${d.promo_md.length ? d.promo_md.map(m => {
                                const hNorm = Number(p.harga_normal);
                                const hPrm = Number(m.harga_promo);
                                const hmt = hNorm > hPrm && hPrm > 0 ? hNorm - hPrm : Number(m.potongan_rp);
                                const pct = hNorm > 0 && hmt > 0 ? ((hmt / hNorm) * 100).toFixed(1) : m.potongan_pct;
                                return `<div class="border-top pt-1 mt-1"><b>PLU ${esc(m.plu)}:</b> <span class="text-danger fw-bold">${fmtRp(hPrm)}</span> (Hemat ${fmtRp(hmt)} / ${pct}%)<div class="text-muted">Periode: ${esc(m.tgl_awal)} s/d ${esc(m.tgl_akhir)} · Alokasi: ${fmtNum(m.alokasi)}</div></div>`;
                            }).join('') : '<div class="text-muted">Tidak ada Promo MD aktif.</div>'}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-2 h-100">
                            <div class="fw-bold text-success mb-1">2. Promo Cashback Member Merah (${d.promo_cb.length})</div>
                            ${d.promo_cb.length ? d.promo_cb.map(c => `
                                <div class="border-top pt-1 mt-1">
                                    <b>${esc(c.nama_promo)}</b> (${esc(c.kode_promo)}) — <span class="text-success fw-bold">Cashback ${fmtRp(c.nilai_cashback)}</span>
                                    <div class="text-muted">${esc(c.mekanisme)} · Min Belanja: ${fmtRp(c.min_belanja)} · s/d ${esc(c.tgl_akhir)}</div>
                                </div>
                            `).join('') : '<div class="text-muted">Tidak ada Cashback aktif.</div>'}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-2 h-100">
                            <div class="fw-bold text-warning mb-1">3. Promo Hadiah / Gift (${d.promo_gf.length})</div>
                            ${d.promo_gf.length ? d.promo_gf.map(g => `
                                <div class="border-top pt-1 mt-1">
                                    <b>${esc(g.nama_promo)}</b> — Hadiah: <b>${esc(g.nama_hadiah)}</b>
                                    <div class="text-muted">Syarat: Min ${fmtNum(g.min_pcs)} pcs / ${fmtRp(g.min_rph)} · s/d ${esc(g.tgl_akhir)}</div>
                                </div>
                            `).join('') : '<div class="text-muted">Tidak ada Promo Gift aktif.</div>'}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-2 h-100">
                            <div class="fw-bold text-primary mb-1">4. Harga Jual Khusus / HJK (${d.promo_hjk.length})</div>
                            ${d.promo_hjk.length ? d.promo_hjk.map(h => `
                                <div class="border-top pt-1 mt-1">
                                    <b>PLU ${esc(h.plu)}:</b> <span class="fw-bold text-primary">${fmtRp(h.harga_khusus)}</span>
                                    <div class="text-muted">Periode: ${esc(h.tgl_awal)} s/d ${esc(h.tgl_akhir)}</div>
                                </div>
                            `).join('') : '<div class="text-muted">Tidak ada HJK aktif.</div>'}
                        </div>
                    </div>
                </div>
            `;
        } catch (e) {
            body.innerHTML = `<div class="tm-error-box">${esc(e.message)}</div>`;
        }
    }

    function offerProductFromStock(plu, name, promoText = '', limitText = '') {
        openQuickActivity('', '');
        document.getElementById('actPlu').value = plu;
        document.getElementById('actProductOffered').value = `${plu} - ${name}`;
        if (promoText) document.getElementById('actPromoOffered').value = `${name} — ${promoText}`;
        if (limitText) {
            const notesEl = document.getElementById('actNotes');
            if (notesEl) notesEl.value = `Info pembatasan transaksi: ${limitText}`;
        }
    }

    // =========================================================================
    // AI ONGKIR EMBED (LAZY LOADED, FULL WIDTH, KHUSUS MODE 1 SIMULASI SAJA)
    // =========================================================================
    function applyOngkirEmbedCleanView(frame) {
        try {
            const doc = frame.contentDocument || frame.contentWindow?.document;
            if (!doc || !doc.head) return;
            if (!doc.getElementById('tmEmbedOngkirStyle')) {
                const st = doc.createElement('style');
                st.id = 'tmEmbedOngkirStyle';
                st.textContent = `
                    .header { display: none !important; }
                    #btn_mode_story, #panel_mode_story { display: none !important; }
                    .container { max-width: 100% !important; width: 100% !important; padding: 14px 20px !important; margin: 0 !important; }
                    #panel_mode_simulasi { display: block !important; }
                    body { padding-top: 0 !important; }
                `;
                doc.head.appendChild(st);
            }
            // Sembunyikan seluruh baris mode switcher 1 vs 2 agar langsung fokus Simulasi
            const btnStory = doc.getElementById('btn_mode_story');
            const modeRow = btnStory?.closest('.row');
            if (modeRow) modeRow.style.display = 'none';
        } catch {}
    }

    function ensureAiOngkirLoaded(force = false, targetUrl = null) {
        const frame = document.getElementById('ongkirFrame');
        const loader = document.getElementById('ongkirLoader');
        const newTabBtn = document.getElementById('btnOngkirNewTab');
        const url = targetUrl || state.ongkirLoadedUrl || '../sales/ai_ongkir.php';

        if (!force && state.ongkirLoadedUrl === url && frame.src) {
            frame.classList.remove('d-none');
            loader.classList.add('d-none');
            applyOngkirEmbedCleanView(frame);
            return;
        }
        state.ongkirLoadedUrl = url;
        if (newTabBtn) newTabBtn.href = url;
        loader.classList.remove('d-none');
        frame.classList.add('d-none');
        frame.onload = () => {
            applyOngkirEmbedCleanView(frame);
            loader.classList.add('d-none');
            frame.classList.remove('d-none');
        };
        frame.src = url;
    }

    function openAiOngkir(memberCode = '', mode = 'sim') {
        const p = new URLSearchParams();
        if (memberCode) p.set('search', memberCode);
        const url = '../sales/ai_ongkir.php' + (p.toString() ? '?' + p.toString() : '');
        state.ongkirLoadedUrl = '';
        switchTab('ongkir');
        ensureAiOngkirLoaded(true, url);
    }

    // =========================================================================
    // K. KELUHAN & TINDAK LANJUT
    // =========================================================================
    async function loadComplaints() {
        const tbody = document.getElementById('complaintsTableBody');
        tbody.innerHTML = `<tr><td colspan="8" class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat daftar keluhan...</td></tr>`;
        try {
            const d = await apiGet('complaints', {
                q: document.getElementById('cmpSearch').value,
                status: document.getElementById('cmpStatusFilter').value,
                overdue: document.getElementById('cmpOnlyOverdue').checked ? 1 : '',
            });
            const s = d.summary;
            document.getElementById('compSummaryGrid').innerHTML = [
                { l:'Total Keluhan', v:fmtNum(s.total), sub:'Seluruh tiket tercatat' },
                { l:'Keluhan Belum Selesai', v:fmtNum(s.open), sub:'Perlu pemantauan aktif' },
                { l:'Keluhan Terlambat SLA', v:fmtNum(s.overdue), sub:'Melewati target penyelesaian' },
                { l:'Keluhan Selesai / Ditutup', v:fmtNum(s.closed), sub:'Tuntas ditindaklanjuti' },
            ].map(x => `<div class="tm-kpi"><div class="tm-kpi-label">${esc(x.l)}</div><div class="tm-kpi-val mt-1">${esc(x.v)}</div><div class="tm-kpi-sub">${esc(x.sub)}</div></div>`).join('');

            if (!d.items.length) {
                tbody.innerHTML = `<tr><td colspan="8" class="tm-empty">Belum ada keluhan tercatat pada filter ini.</td></tr>`;
                return;
            }
            tbody.innerHTML = d.items.map(c => {
                const pTone = c.priority === 'tinggi' ? 'danger' : (c.priority === 'sedang' ? 'warning' : 'secondary');
                const sTone = c.is_closed ? 'success' : (c.is_overdue ? 'danger' : 'primary');
                return `
                    <tr class="${c.is_overdue ? 'table-danger' : ''}">
                        <td class="small text-nowrap">
                            <div class="fw-bold font-monospace">${esc(c.ticket_no)}</div>
                            <div class="text-muted">${esc(c.reported_at.slice(0, 16))}</div>
                        </td>
                        <td class="small">
                            <a href="#" class="fw-bold text-decoration-none" onclick="TM.openMemberDetail('${esc(c.cus_kodemember)}');return false;">${esc(c.nama_member)}</a>
                            <div class="text-muted">${esc(c.cus_kodemember)}</div>
                        </td>
                        <td class="small" style="max-width:260px;">
                            <div class="fw-semibold">${esc(c.category)}</div>
                            <div>${esc(c.complaint_text)}</div>
                        </td>
                        <td class="small">${esc(c.related_dept)}<div class="text-muted">PIC: ${esc(c.agent_name)}</div></td>
                        <td>${pill(c.priority, pTone)}</td>
                        <td class="small">
                            ${pill(c.status_label, sTone)}
                            ${c.is_overdue ? '<div class="text-danger fw-bold mt-1"><i class="fa-solid fa-clock me-1"></i>TERLAMBAT</div>' : ''}
                            <div class="text-muted mt-1">Target: ${esc(c.target_due_date || '-')}</div>
                        </td>
                        <td class="small" style="max-width:200px;">
                            <div>${esc(c.followup_action || '-')}</div>
                            ${c.resolution_notes ? `<div class="text-success mt-1">Selesai: ${esc(c.resolution_notes)}</div>` : ''}
                        </td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick='TM.editComplaint(${JSON.stringify(c).replace(/'/g,"&#39;")})'><i class="fa-solid fa-pen"></i> Update</button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-danger p-3">Error: ${esc(e.message)}</td></tr>`;
        }
    }

    // =========================================================================
    // L. DETAIL MEMBER MODAL
    // =========================================================================
    async function openMemberDetail(code) {
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalMemberDetail'));
        const body = document.getElementById('mdBody');
        document.getElementById('mdTitle').textContent = 'Detail Member ' + code;
        document.getElementById('mdSubtitle').textContent = 'Memuat data master PostgreSQL & histori telemarketing...';
        body.innerHTML = `<div class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat profil lengkap...</div>`;
        modal.show();

        try {
            const d = await apiGet('member_detail', { code });
            const m = d.member;
            const p = d.profile || {};
            const loh = d.last_order_header || null;
            const loi = d.last_order_items || [];
            document.getElementById('mdTitle').textContent = `${m.nama_member} (${m.kode_member})`;
            document.getElementById('mdSubtitle').textContent = `Pemilik: ${m.nama_pemilik || '-'} | MR: ${m.mr || '-'} | Outlet: ${m.jenis_outlet} | Status: ${d.classification.status_label}`;

            const daysOff = m.days_since_trx;
            const normInt = m.normal_interval;
            let vakumTone = 'secondary';
            let vakumNote = 'Belum ada transaksi (180 hari terakhir)';
            if (daysOff !== null && daysOff !== undefined) {
                if (daysOff > 30 || (normInt && daysOff > normInt * 1.5)) {
                    vakumTone = 'danger';
                } else if (normInt && daysOff > normInt) {
                    vakumTone = 'warning';
                } else {
                    vakumTone = 'success';
                }
                vakumNote = `Terakhir belanja ${m.last_trx_date || '-'} (${daysOff} hari tidak belanja)`;
            }

            body.innerHTML = `
                <!-- Banner Sejak Kapan Tidak Belanja -->
                <div class="alert alert-${vakumTone} py-2 px-3 mb-3 rounded-4 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                    <div>
                        <i class="fa-solid fa-clock-rotate-left me-1"></i>
                        <strong>Sejak Kapan Tidak Belanja:</strong> ${esc(vakumNote)}
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-white text-dark border">Interval Normal: ${normInt ? normInt + ' hari' : '-'}</span>
                        <span class="badge bg-white text-dark border">Belanja 180h: ${fmtRp(m.total_180d)} (${m.freq_180d}x)</span>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-lg-5">
                        <div class="border rounded-4 p-3 bg-light h-100 small">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-primary">Profil Master (PostgreSQL)</span>
                                ${pill(d.classification.status_label, d.classification.status_badge)}
                            </div>
                            <div><b>No HP Master:</b> ${esc(m.no_hp || '-')} ${m.wa_number ? `<a href="https://wa.me/${esc(m.wa_number)}" target="_blank" class="badge bg-success text-decoration-none ms-1"><i class="fa-brands fa-whatsapp"></i> WA</a>` : ''}</div>
                            <div><b>Alamat Usaha:</b> ${esc(m.alamat || '-')} (${esc(m.kecamatan || '-')})</div>
                            <div><b>Jarak / Registrasi:</b> ${m.jarak_km} km · Tgl Reg: ${esc(m.tgl_registrasi || '-')}</div>
                            <div><b>Terakhir Belanja:</b> ${esc(m.last_trx_date || 'Belum ada')} (${m.days_since_trx !== null ? m.days_since_trx + ' hari lalu' : '-'})</div>
                            <div><b>Belanja MTD / 180h:</b> <b>${fmtRp(m.val_mtd)}</b> / ${fmtRp(m.total_180d)} (${m.freq_180d} PB)</div>
                            <div class="mt-3 d-flex flex-wrap gap-2">
                                <button class="btn btn-sm btn-primary" onclick="bootstrap.Modal.getInstance(document.getElementById('modalMemberDetail')).hide(); TM.openQuickActivity('${esc(m.kode_member)}','${esc(m.nama_member)}')"><i class="fa-solid fa-phone me-1"></i> Catat Aktivitas</button>
                                <button class="btn btn-sm btn-outline-info" onclick="bootstrap.Modal.getInstance(document.getElementById('modalMemberDetail')).hide(); TM.openAiOngkir('${esc(m.kode_member)}','sim')"><i class="fa-solid fa-truck-fast me-1"></i> AI Ongkir</button>
                                <button class="btn btn-sm btn-outline-danger" onclick="bootstrap.Modal.getInstance(document.getElementById('modalMemberDetail')).hide(); TM.openComplaintModal('${esc(m.kode_member)}','${esc(m.nama_member)}')"><i class="fa-solid fa-triangle-exclamation me-1"></i> Keluhan</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <form class="border rounded-4 p-3 bg-white h-100 small" onsubmit="TM.submitMemberProfile(event, '${esc(m.kode_member)}')">
                            <div class="fw-bold text-dark mb-2"><i class="fa-solid fa-address-card me-1 text-primary"></i> Data Tambahan Telemarketing (Tabel Terpisah)</div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label mb-0 fw-semibold">Kontak Alternatif / PIC Toko</label>
                                    <input type="text" id="profAltName" class="form-control form-control-sm" value="${esc(p.alt_contact_name || '')}" placeholder="Nama PIC / istri / admin">
                                </div>
                                <div class="col-6">
                                    <label class="form-label mb-0 fw-semibold">No HP Alternatif</label>
                                    <input type="text" id="profAltPhone" class="form-control form-control-sm" value="${esc(p.alt_phone || '')}" placeholder="08xxxx">
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-4">
                                    <label class="form-label mb-0 fw-semibold">Hari Ideal Dihubungi</label>
                                    <input type="text" id="profCallDay" class="form-control form-control-sm" value="${esc(p.preferred_call_day || '')}" placeholder="Senin / Kamis">
                                </div>
                                <div class="col-4">
                                    <label class="form-label mb-0 fw-semibold">Jam Ideal</label>
                                    <input type="text" id="profCallTime" class="form-control form-control-sm" value="${esc(p.preferred_call_time || '')}" placeholder="09:00 - 11:00">
                                </div>
                                <div class="col-4">
                                    <label class="form-label mb-0 fw-semibold">Target Custom (Rp)</label>
                                    <input type="number" id="profCustomTarget" class="form-control form-control-sm" value="${p.custom_min_target || ''}" placeholder="Opsional">
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label mb-0 fw-semibold">Kebutuhan Toko &amp; Catatan Khusus</label>
                                <textarea id="profStoreNeeds" class="form-control form-control-sm" rows="2" placeholder="Barang rutin yang dicari (mis. sembako, rokok, minyak), jadwal buka toko...">${esc(p.store_needs || '')}</textarea>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="profPriority" ${Number(p.is_target_priority) ? 'checked' : ''}>
                                    <label class="form-check-label fw-semibold" for="profPriority">Tandai Prioritas Telemarketing</label>
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary fw-bold">Simpan Catatan Member</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Sub Tabs inside Detail Modal -->
                <ul class="nav nav-tabs small fw-bold mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#mdTabTrx">Transaksi &amp; Tren (${d.recent_orders.length})</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#mdTabAct">Histori Kontak (${d.activities.length})</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#mdTabPromo">Histori Promo (${d.promo_logs.length})</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#mdTabComp">Histori Keluhan (${d.complaints.length})</button></li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="mdTabTrx">
                        <div class="row g-3 mb-3">
                            <div class="col-lg-6">
                                <div class="border rounded-3 p-2 h-100 small">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold text-primary"><i class="fa-solid fa-bag-shopping me-1"></i> Belanja Terakhir Apa Aja</div>
                                        ${loh ? `<span class="badge bg-primary-subtle text-primary">${esc(loh.sumber)} · ${esc(loh.tgl_trx)}</span>` : ''}
                                    </div>
                                    ${loh ? `<div class="text-muted mb-2">Ref: <span class="font-monospace fw-semibold">${esc(loh.no_ref)}</span> · Total: <b class="text-dark">${fmtRp(loh.total_nilai)}</b></div>` : ''}
                                    <div style="max-height:240px;overflow-y:auto;">
                                        <table class="table table-sm table-hover mb-0" style="font-size:0.78rem;">
                                            <thead class="table-light">
                                                <tr><th>Produk</th><th class="text-end">Qty</th><th class="text-end">Subtotal</th></tr>
                                            </thead>
                                            <tbody>
                                                ${loi.length ? loi.map(it => `
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center gap-2">
                                                                ${productImgHtml(it.plu, it.nama_produk, true)}
                                                                <div>
                                                                    <div class="fw-semibold">${esc(it.nama_produk)}</div>
                                                                    <div class="text-muted font-monospace" style="font-size:0.7rem;">${esc(it.plu)}</div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="text-end text-nowrap">${fmtNum(it.qty)} ${esc(it.unit)}</td>
                                                        <td class="text-end fw-semibold text-nowrap">${fmtRp(it.subtotal)}</td>
                                                    </tr>
                                                `).join('') : '<tr><td colspan="3" class="text-muted text-center py-3">Belum ada detail item belanja terakhir.</td></tr>'}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="border rounded-3 p-2 h-100 small">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold text-success"><i class="fa-solid fa-ranking-star me-1"></i> Pareto Produk Sering Dibeli (180 Hari)</div>
                                    </div>
                                    <div style="max-height:265px;overflow-y:auto;">
                                        <table class="table table-sm table-hover mb-0" style="font-size:0.78rem;">
                                            <thead class="table-light">
                                                <tr><th>Produk</th><th class="text-center">Frek</th><th class="text-end">Nilai</th><th class="text-center">Pareto</th></tr>
                                            </thead>
                                            <tbody>
                                                ${d.top_products.length ? d.top_products.map(tp => {
                                                    const pCls = tp.pareto_class === 'A' ? 'bg-success' : (tp.pareto_class === 'B' ? 'bg-warning text-dark' : 'bg-secondary');
                                                    return `
                                                        <tr>
                                                            <td>
                                                                <div class="d-flex align-items-center gap-2">
                                                                    ${productImgHtml(tp.plu, tp.nama_produk, true)}
                                                                    <div>
                                                                        <div class="fw-semibold">${esc(tp.nama_produk)}</div>
                                                                        <div class="text-muted font-monospace" style="font-size:0.7rem;">${esc(tp.plu)} · ${fmtNum(tp.total_qty)} ${esc(tp.unit || '')}</div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="text-center fw-bold">${tp.freq_beli}x</td>
                                                            <td class="text-end text-nowrap">${fmtRp(tp.total_nilai)}<div class="text-muted" style="font-size:0.68rem;">${tp.pct_share || 0}%</div></td>
                                                            <td class="text-center"><span class="badge ${pCls}">${esc(tp.pareto_class || '-')}</span></td>
                                                        </tr>
                                                    `;
                                                }).join('') : '<tr><td colspan="4" class="text-muted text-center py-3">Belum ada histori pareto produk.</td></tr>'}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="border rounded-3 p-2 mb-3" style="height:190px;"><canvas id="chartMemberTrend"></canvas></div>
                        <div class="table-responsive">
                            <table class="table tm-table">
                                <thead><tr><th>Tgl PB</th><th>No PB</th><th class="text-end">Nilai</th><th class="text-center">Item</th><th>Status</th><th>Ekspedisi</th></tr></thead>
                                <tbody>
                                    ${d.recent_orders.length ? d.recent_orders.map(o => `<tr><td>${esc(o.tgl_pb)}</td><td class="font-monospace">${esc(o.no_pb)}</td><td class="text-end fw-bold">${fmtRp(o.nilai)}</td><td class="text-center">${o.jml_item}</td><td>${esc(o.status_pb)}</td><td>${esc(o.ekspedisi)}</td></tr>`).join('') : '<tr><td colspan="6" class="tm-empty py-3">Belum ada transaksi 180 hari terakhir.</td></tr>'}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="mdTabAct">
                        ${d.activities.length ? d.activities.map(a => `
                            <div class="tm-timeline-item small">
                                <div class="d-flex justify-content-between">
                                    <strong>${esc(a.status_label)} <span class="text-muted fw-normal">via ${esc(a.channel)} oleh ${esc(a.agent_name)}</span></strong>
                                    <span class="text-muted">${esc(a.contact_at)}</span>
                                </div>
                                <div class="mt-1">${esc(a.summary)}</div>
                                ${a.promo_offered ? `<div class="text-success">Promo: ${esc(a.promo_offered)}</div>` : ''}
                                ${a.obstacle ? `<div class="text-danger">Kendala: ${esc(a.obstacle)}</div>` : ''}
                                ${a.followup_date ? `<div class="text-primary">Follow-up: ${esc(a.followup_date)}</div>` : ''}
                            </div>
                        `).join('') : '<div class="tm-empty">Belum ada histori kontak untuk member ini.</div>'}
                    </div>

                    <div class="tab-pane fade" id="mdTabPromo">
                        ${d.promo_logs.length ? d.promo_logs.map(pl => `<div class="border-bottom py-2 small"><b>${esc(pl.promo_name)}</b> (${esc(pl.delivered_at.slice(0,10))}) — Respons: ${pill(pl.member_response, 'info')} ${pl.linked_nopb ? '· PB: ' + esc(pl.linked_nopb) : ''}</div>`).join('') : '<div class="tm-empty">Belum ada histori promo disampaikan.</div>'}
                    </div>

                    <div class="tab-pane fade" id="mdTabComp">
                        ${d.complaints.length ? d.complaints.map(c => `<div class="border-bottom py-2 small"><b>${esc(c.ticket_no)}</b> (${esc(c.reported_at.slice(0,10))}) ${pill(c.status_label, 'danger')}<div class="mt-1">${esc(c.complaint_text)}</div><div class="text-muted">Bagian: ${esc(c.related_dept)} · Tindak lanjut: ${esc(c.followup_action || '-')}</div></div>`).join('') : '<div class="tm-empty">Belum ada keluhan tercatat.</div>'}
                    </div>
                </div>
            `;

            if (state.charts.memberTrend) state.charts.memberTrend.destroy();
            if (d.monthly_trend.length) {
                state.charts.memberTrend = new Chart(document.getElementById('chartMemberTrend'), {
                    type: 'line',
                    data: {
                        labels: d.monthly_trend.map(x => x.ym),
                        datasets: [{ label: 'Total Belanja PB (Rp)', data: d.monthly_trend.map(x => Number(x.total_val)), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.12)', fill: true, tension: 0.3 }]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                });
            }
        } catch (e) {
            body.innerHTML = `<div class="tm-error-box">Gagal memuat detail: ${esc(e.message)}</div>`;
        }
    }

    async function submitMemberProfile(ev, code) {
        ev.preventDefault();
        try {
            await apiPost('save_profile', {
                cus_kodemember: code,
                alt_contact_name: document.getElementById('profAltName').value,
                alt_phone: document.getElementById('profAltPhone').value,
                preferred_call_day: document.getElementById('profCallDay').value,
                preferred_call_time: document.getElementById('profCallTime').value,
                custom_min_target: document.getElementById('profCustomTarget').value,
                store_needs: document.getElementById('profStoreNeeds').value,
                is_target_priority: document.getElementById('profPriority').checked ? 1 : 0,
            });
            toast('Catatan profil tambahan member disimpan.');
        } catch (e) {
            toast(e.message, 'danger');
        }
    }

    // =========================================================================
    // M. LAPORAN & ANALISIS
    // =========================================================================
    async function loadReports() {
        const grid = document.getElementById('reportsMetricsGrid');
        grid.innerHTML = `<div class="tm-loading w-100" style="grid-column:1/-1;"><i class="fa-solid fa-spinner fa-spin me-2"></i>Menyusun laporan lengkap...</div>`;
        try {
            const agSel = document.getElementById('repAgentFilter');
            const selectedAg = agSel.value;
            const d = await apiGet('reports', { agent: selectedAg });

            if (agSel.options.length <= 1 && d.agents_list.length) {
                d.agents_list.forEach(a => {
                    const o = document.createElement('option');
                    o.value = a;
                    o.textContent = a;
                    agSel.appendChild(o);
                });
                agSel.value = selectedAg;
            }

            const k = d.kpis;
            const c = d.classifications;
            const p = d.promo_summary;
            grid.innerHTML = [
                { l:'Total Aktivitas Kontak', v:fmtNum(k.total_contact_activities), sub:`Target: ${fmtNum(k.contact_target)} (${k.contact_target_pct ?? '-'}%)` },
                { l:'Berhasil / Gagal Dihubungi', v:`${fmtNum(k.reached_members)} / ${fmtNum(k.unreached_members)}`, sub:`Belum dihubungi: ${fmtNum(k.uncontacted_members)}` },
                { l:'Member Kembali Aktif', v:fmtNum(k.reactivated_members), sub:`Pasca kontak TM: ${fmtNum(k.reactivated_after_contact)}` },
                { l:'Tidak Aktif / Menurun', v:`${fmtNum(c.tidak_aktif)} / ${fmtNum(c.belanja_menurun)}`, sub:`Potensi Reaktivasi: ${fmtNum(c.potensi_reaktivasi)}` },
                { l:'Order Terhubung PB (TM)', v:fmtNum(k.tm_linked_orders) + ' PB', sub:`Nilai: ${fmtRp(k.tm_linked_sales)}` },
                { l:'Total Transaksi Sistem', v:fmtNum(k.all_member_orders) + ' PB', sub:`Nilai: ${fmtRp(k.all_member_sales)}` },
                { l:'Promo Disampaikan / Respon', v:`${fmtNum(p.members_informed)} / ${fmtNum(p.members_responded)}`, sub:`Tertarik: ${fmtNum(p.members_interested)} member` },
                { l:'Keluhan & Follow-up Tertunda', v:`${fmtNum(k.open_complaints)} / ${fmtNum(d.pending_followups)}`, sub:`Keluhan terlambat: ${fmtNum(k.overdue_complaints)}` },
            ].map(x => `<div class="tm-kpi"><div class="tm-kpi-label">${esc(x.l)}</div><div class="tm-kpi-val mt-1">${esc(x.v)}</div><div class="tm-kpi-sub">${esc(x.sub)}</div></div>`).join('');

            state.reportData = d;
            renderReportBucketChart(state.reportBucket);

            if (state.charts.repStatus) state.charts.repStatus.destroy();
            if (d.status_breakdown.length) {
                state.charts.repStatus = new Chart(document.getElementById('chartRepStatus'), {
                    type: 'bar',
                    data: {
                        labels: d.status_breakdown.map(x => x.label),
                        datasets: [{ label: 'Jumlah Aktivitas', data: d.status_breakdown.map(x => x.count), backgroundColor: '#2563eb', borderRadius: 6 }]
                    },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                });
            }

            document.getElementById('repObstaclesList').innerHTML = d.obstacles.length
                ? d.obstacles.map(o => `<div class="d-flex justify-content-between border-bottom py-2"><span>${esc(o.kendala)}</span><span class="badge bg-danger-subtle text-danger">${o.cnt}x</span></div>`).join('')
                : '<div class="tm-empty py-3">Belum ada kendala/alasan tidak belanja yang tercatat pada periode ini.</div>';

            const agBody = document.getElementById('repAgentBody');
            agBody.innerHTML = d.agent_performance.length
                ? d.agent_performance.map(a => `
                    <tr>
                        <td class="fw-bold">${esc(a.agent_name)}</td>
                        <td class="text-center">${fmtNum(a.total_kontak)}</td>
                        <td class="text-center">${fmtNum(a.member_unik)}</td>
                        <td class="text-center">${fmtNum(a.berhasil_dihubungi)} (${a.reach_rate}%)</td>
                        <td class="text-center">${fmtNum(a.berminat_atau_order)}</td>
                        <td class="text-center fw-bold text-success">${fmtNum(a.linked_orders)}</td>
                        <td class="text-end fw-bold">${fmtRp(a.linked_value)}</td>
                        <td class="text-center">${fmtNum(a.window_orders)} (${fmtRp(a.window_value)})</td>
                        <td class="text-center ${a.followup_tertunda > 0 ? 'text-danger fw-bold' : ''}">${fmtNum(a.followup_tertunda)}</td>
                    </tr>
                `).join('')
                : `<tr><td colspan="9" class="tm-empty py-3">Belum ada aktivitas petugas tercatat pada periode ini.</td></tr>`;
        } catch (e) {
            grid.innerHTML = `<div class="tm-error-box">Error: ${esc(e.message)}</div>`;
        }
    }

    function setReportBucket(mode, btnEl) {
        state.reportBucket = mode;
        document.querySelectorAll('#repPeriodBucketGroup button').forEach(b => {
            b.classList.remove('btn-primary', 'active');
            b.classList.add('btn-outline-primary');
        });
        if (btnEl) {
            btnEl.classList.remove('btn-outline-primary');
            btnEl.classList.add('btn-primary', 'active');
        }
        renderReportBucketChart(mode);
    }

    function renderReportBucketChart(mode) {
        const d = state.reportData;
        if (!d) return;
        const rows = mode === 'weekly' ? (d.weekly_activities || []) : (mode === 'monthly' ? (d.monthly_activities || []) : (d.daily_activities || []));
        if (state.charts.repBucket) state.charts.repBucket.destroy();
        state.charts.repBucket = new Chart(document.getElementById('chartRepBucket'), {
            type: 'bar',
            data: {
                labels: rows.map(r => r.bucket || r.dt),
                datasets: [
                    { label: 'Total Kontak', data: rows.map(r => Number(r.total)), backgroundColor: 'rgba(37,99,235,0.75)', borderRadius: 6 },
                    { label: 'Berhasil Dihubungi', data: rows.map(r => Number(r.reached)), backgroundColor: 'rgba(5,150,105,0.8)', borderRadius: 6 },
                    { label: 'Berminat / Order', data: rows.map(r => Number(r.positive)), backgroundColor: 'rgba(217,119,6,0.85)', borderRadius: 6 },
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    function exportCsv(type) {
        const p = periodQuery();
        p.set('action', 'export_csv');
        p.set('type', type);
        window.location.href = 'api.php?' + p.toString();
    }

    // =========================================================================
    // FORM HANDLERS & AUTOCOMPLETE
    // =========================================================================
    function openQuickActivity(code = '', name = '') {
        const form = document.getElementById('formActivity');
        form.reset();
        document.getElementById('actIdemKey').value = uuid();
        document.getElementById('actMemberCode').value = code;
        document.getElementById('actMemberSearch').value = code ? `${code} - ${name}` : '';
        document.getElementById('actMemberInfo').textContent = code ? `Member terpilih: ${code}` : '';
        document.getElementById('actAgentName').value = document.getElementById('lblCurrentAgent').textContent;
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        document.getElementById('actContactAt').value = now.toISOString().slice(0, 16);
        onActStatusChange();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalQuickActivity')).show();
    }

    function onActStatusChange() {
        const st = document.getElementById('actStatus').value;
        document.getElementById('actComplaintWrap').classList.toggle('d-none', st !== 'keluhan');
    }

    async function submitActivity(ev) {
        ev.preventDefault();
        const btn = document.getElementById('btnSaveActivity');
        const code = document.getElementById('actMemberCode').value || document.getElementById('actMemberSearch').value.split(' ')[0].trim();
        if (!code) { toast('Pilih member terlebih dahulu.', 'warning'); return; }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...';
        try {
            const agent = document.getElementById('actAgentName').value.trim();
            const res = await apiPost('save_activity', {
                idempotency_key: document.getElementById('actIdemKey').value,
                cus_kodemember: code,
                contact_at: document.getElementById('actContactAt').value,
                agent_name: agent,
                channel: document.getElementById('actChannel').value,
                contact_status: document.getElementById('actStatus').value,
                summary: document.getElementById('actSummary').value,
                promo_offered: document.getElementById('actPromoOffered').value,
                promo_code: document.getElementById('actPromoCode').value,
                product_offered: document.getElementById('actProductOffered').value,
                plu: document.getElementById('actPlu').value,
                member_response: document.getElementById('actResponse').value,
                obstacle: document.getElementById('actObstacle').value,
                order_potential: document.getElementById('actPotential').value,
                linked_nopb: document.getElementById('actLinkedNoPb').value,
                followup_date: document.getElementById('actFollowupDate').value,
                notes: document.getElementById('actNotes').value,
                close_prev_followups: document.getElementById('actClosePrevFu').checked,
                auto_create_complaint: document.getElementById('actAutoComplaint').checked,
                complaint_category: document.getElementById('actCompCat').value,
                complaint_dept: document.getElementById('actCompDept').value,
                complaint_priority: document.getElementById('actCompPrio').value,
            });
            document.getElementById('lblCurrentAgent').textContent = agent;
            bootstrap.Modal.getInstance(document.getElementById('modalQuickActivity')).hide();
            toast(res.duplicate ? 'Aktivitas identik sudah tercatat (duplikat dicegah).' : 'Aktivitas telemarketing berhasil disimpan.');
            refreshActiveTab(false);
        } catch (e) {
            toast(e.message, 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-floppy-disk me-1"></i> Simpan Aktivitas';
        }
    }

    function openPromoLogModal() {
        document.getElementById('formPromoLog').reset();
        document.getElementById('plId').value = '';
        document.getElementById('plIdemKey').value = uuid();
        document.getElementById('plMemberCode').value = '';
        document.getElementById('plModalTitle').innerHTML = '<i class="fa-solid fa-tags me-2"></i>Catat Penyampaian Promo / Edukasi';
        document.getElementById('plMemberWrap').classList.remove('d-none');
        document.getElementById('plMemberSearch').required = true;
        document.getElementById('plPromoName').readOnly = false;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPromoLog')).show();
    }

    function editPromoLog(l) {
        openPromoLogModal();
        document.getElementById('plId').value = l.id;
        document.getElementById('plModalTitle').innerHTML = '<i class="fa-solid fa-pen me-2"></i>Update Respons Promo';
        document.getElementById('plMemberWrap').classList.add('d-none');
        document.getElementById('plMemberSearch').required = false;
        document.getElementById('plMemberCode').value = l.cus_kodemember;
        document.getElementById('plPromoCode').value = l.promo_code || '';
        document.getElementById('plPromoName').value = l.promo_name || '';
        document.getElementById('plPromoName').readOnly = true;
        document.getElementById('plPlu').value = l.plu || '';
        document.getElementById('plProductName').value = l.product_name || '';
        document.getElementById('plStart').value = l.promo_period_start || '';
        document.getElementById('plEnd').value = l.promo_period_end || '';
        document.getElementById('plInfo').value = l.promo_info || '';
        document.getElementById('plResponse').value = l.member_response || 'disampaikan';
        document.getElementById('plInterest').value = l.interest_level || 'sedang';
        document.getElementById('plFollowup').value = l.followup_date || '';
        document.getElementById('plLinkedNoPb').value = l.linked_nopb || '';
    }

    function openPromoLogFromMaster(p) {
        openPromoLogModal();
        document.getElementById('plPromoCode').value = p.kode_promo || '';
        document.getElementById('plPromoName').value = p.nama_promo || '';
        document.getElementById('plPlu').value = p.plu || '';
        document.getElementById('plProductName').value = p.nama_produk || '';
        document.getElementById('plStart').value = p.tgl_awal || '';
        document.getElementById('plEnd').value = p.tgl_akhir || '';
        document.getElementById('plInfo').value = p.info_promo || '';
    }

    async function submitPromoLog(ev) {
        ev.preventDefault();
        const btn = document.getElementById('btnSavePromoLog');
        const id = document.getElementById('plId').value;
        btn.disabled = true;
        try {
            if (id) {
                await apiPost('update_promo_log', {
                    id: Number(id),
                    member_response: document.getElementById('plResponse').value,
                    interest_level: document.getElementById('plInterest').value,
                    followup_date: document.getElementById('plFollowup').value,
                    linked_nopb: document.getElementById('plLinkedNoPb').value,
                    notes: document.getElementById('plInfo').value,
                });
                toast('Respons & No PB log promo berhasil diperbarui.');
            } else {
                const code = document.getElementById('plMemberCode').value || document.getElementById('plMemberSearch').value.split(' ')[0].trim();
                if (!code) { toast('Pilih member sasaran.', 'warning'); btn.disabled = false; return; }
                await apiPost('save_promo_log', {
                    idempotency_key: document.getElementById('plIdemKey').value,
                    cus_kodemember: code,
                    promo_code: document.getElementById('plPromoCode').value,
                    promo_name: document.getElementById('plPromoName').value,
                    plu: document.getElementById('plPlu').value,
                    product_name: document.getElementById('plProductName').value,
                    promo_period_start: document.getElementById('plStart').value,
                    promo_period_end: document.getElementById('plEnd').value,
                    promo_info: document.getElementById('plInfo').value,
                    member_response: document.getElementById('plResponse').value,
                    interest_level: document.getElementById('plInterest').value,
                    followup_date: document.getElementById('plFollowup').value,
                    linked_nopb: document.getElementById('plLinkedNoPb').value,
                });
                toast('Penyampaian promo berhasil dicatat.');
            }
            bootstrap.Modal.getInstance(document.getElementById('modalPromoLog')).hide();
            loadPromoLogs();
        } catch (e) {
            toast(e.message, 'danger');
        } finally {
            btn.disabled = false;
        }
    }

    function openComplaintModal(code = '', name = '') {
        document.getElementById('formComplaint').reset();
        document.getElementById('cmpId').value = '';
        document.getElementById('cmpIdemKey').value = uuid();
        document.getElementById('cmpModalTitle').innerHTML = '<i class="fa-solid fa-triangle-exclamation me-2"></i>Catat Keluhan Member';
        document.getElementById('cmpMemberWrap').classList.remove('d-none');
        document.getElementById('cmpMemberCode').value = code;
        document.getElementById('cmpMemberSearch').value = code ? `${code} - ${name}` : '';
        document.getElementById('cmpText').readOnly = false;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalComplaint')).show();
    }

    function editComplaint(c) {
        document.getElementById('cmpId').value = c.id;
        document.getElementById('cmpModalTitle').innerHTML = `<i class="fa-solid fa-pen me-2"></i>Update Tiket ${esc(c.ticket_no)}`;
        document.getElementById('cmpMemberWrap').classList.add('d-none');
        document.getElementById('cmpMemberCode').value = c.cus_kodemember;
        document.getElementById('cmpText').value = c.complaint_text;
        document.getElementById('cmpText').readOnly = true;
        document.getElementById('cmpCategory').value = c.category;
        document.getElementById('cmpDept').value = c.related_dept;
        document.getElementById('cmpPriority').value = c.priority;
        document.getElementById('cmpStatus').value = c.status;
        document.getElementById('cmpDueDate').value = c.target_due_date || '';
        document.getElementById('cmpFollowupAction').value = c.followup_action || '';
        document.getElementById('cmpResolutionNotes').value = c.resolution_notes || '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalComplaint')).show();
    }

    async function submitComplaint(ev) {
        ev.preventDefault();
        const btn = document.getElementById('btnSaveComplaint');
        const id = document.getElementById('cmpId').value;
        btn.disabled = true;
        try {
            if (id) {
                await apiPost('update_complaint', {
                    id: Number(id),
                    related_dept: document.getElementById('cmpDept').value,
                    priority: document.getElementById('cmpPriority').value,
                    status: document.getElementById('cmpStatus').value,
                    target_due_date: document.getElementById('cmpDueDate').value,
                    followup_action: document.getElementById('cmpFollowupAction').value,
                    resolution_notes: document.getElementById('cmpResolutionNotes').value,
                });
                toast('Status & tindak lanjut keluhan diperbarui.');
            } else {
                const code = document.getElementById('cmpMemberCode').value || document.getElementById('cmpMemberSearch').value.split(' ')[0].trim();
                if (!code) { toast('Pilih member terlebih dahulu.', 'warning'); btn.disabled = false; return; }
                await apiPost('save_complaint', {
                    idempotency_key: document.getElementById('cmpIdemKey').value,
                    cus_kodemember: code,
                    complaint_text: document.getElementById('cmpText').value,
                    category: document.getElementById('cmpCategory').value,
                    related_dept: document.getElementById('cmpDept').value,
                    priority: document.getElementById('cmpPriority').value,
                    status: document.getElementById('cmpStatus').value,
                    target_due_date: document.getElementById('cmpDueDate').value,
                    followup_action: document.getElementById('cmpFollowupAction').value,
                    resolution_notes: document.getElementById('cmpResolutionNotes').value,
                });
                toast('Tiket keluhan baru berhasil dicatat.');
            }
            bootstrap.Modal.getInstance(document.getElementById('modalComplaint')).hide();
            loadComplaints();
        } catch (e) {
            toast(e.message, 'danger');
        } finally {
            btn.disabled = false;
        }
    }

    async function openSettingsModal() {
        try {
            const s = await apiGet('settings');
            state.settings = s;
            document.getElementById('setScope').value = s.member_scope;
            document.getElementById('setDailyContact').value = s.daily_contact_target;
            document.getElementById('setDailyOrder').value = s.daily_order_target;
            document.getElementById('setMinSpend').value = s.min_monthly_spend;
            document.getElementById('setActiveDays').value = s.active_max_days;
            document.getElementById('setAttDays').value = s.attention_max_days;
            document.getElementById('setInactDays').value = s.inactive_min_days;
            document.getElementById('setDropPct').value = s.drop_threshold_pct;
            document.getElementById('setAttrDays').value = s.attribution_window_days;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSettings')).show();
        } catch (e) {
            toast(e.message, 'danger');
        }
    }

    async function submitSettings(ev) {
        ev.preventDefault();
        try {
            state.settings = await apiPost('save_settings', {
                member_scope: document.getElementById('setScope').value,
                daily_contact_target: document.getElementById('setDailyContact').value,
                daily_order_target: document.getElementById('setDailyOrder').value,
                min_monthly_spend: document.getElementById('setMinSpend').value,
                active_max_days: document.getElementById('setActiveDays').value,
                attention_max_days: document.getElementById('setAttDays').value,
                inactive_min_days: document.getElementById('setInactDays').value,
                drop_threshold_pct: document.getElementById('setDropPct').value,
                attribution_window_days: document.getElementById('setAttrDays').value,
            });
            bootstrap.Modal.getInstance(document.getElementById('modalSettings')).hide();
            toast('Pengaturan kriteria & target disimpan.');
            refreshActiveTab(true);
        } catch (e) {
            toast(e.message, 'danger');
        }
    }

    // =========================================================================
    // N. AI ANALYST
    // =========================================================================
    function openAiModal() {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAiAnalyst')).show();
    }

    async function runAi(presetQ = null) {
        const input = document.getElementById('aiQuestionInput');
        if (presetQ !== null) input.value = presetQ;
        const q = input.value.trim();
        const out = document.getElementById('aiOutputBox');
        const meta = document.getElementById('aiMetaBar');
        meta.classList.add('d-none');
        out.innerHTML = `<div class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>AI Analyst sedang membaca laporan periode aktif...</div>`;
        try {
            const d = await apiPost('ai_analyze', {
                question: q,
                preset: state.preset,
                start: state.start,
                end: state.end,
            });
            meta.classList.remove('d-none');
            meta.innerHTML = `<i class="fa-solid fa-microchip me-1"></i> Mode: <b>${esc(d.mode)}</b> (${esc(d.model)}) &bull; Periode: <b>${esc(d.period)}</b>`;
            out.innerHTML = (typeof marked !== 'undefined' && marked.parse) ? marked.parse(d.answer) : `<pre>${esc(d.answer)}</pre>`;
        } catch (e) {
            out.innerHTML = `<div class="tm-error-box">Gagal menjalankan AI Analyst: ${esc(e.message)}</div>`;
        }
    }

    // =========================================================================
    // AUTOCOMPLETE BINDINGS
    // =========================================================================
    function bindMemberAutocomplete(inputId, hiddenId, listId, infoId = null) {
        const inp = document.getElementById(inputId);
        const hid = document.getElementById(hiddenId);
        const lst = document.getElementById(listId);
        if (!inp || !lst) return;
        let timer;
        inp.addEventListener('input', () => {
            hid.value = '';
            clearTimeout(timer);
            const q = inp.value.trim();
            if (q.length < 2) { lst.style.display = 'none'; return; }
            timer = setTimeout(async () => {
                try {
                    const rows = await apiGet('search_members', { q });
                    if (!rows.length) { lst.style.display = 'none'; return; }
                    lst.innerHTML = rows.map(r => `
                        <div class="tm-ac-item" data-code="${esc(r.kode_member)}" data-name="${esc(r.nama_member)}" data-hp="${esc(r.no_hp)}">
                            <b>${esc(r.kode_member)}</b> — ${esc(r.nama_member)}
                            <div class="text-muted" style="font-size:0.72rem;">HP: ${esc(r.no_hp || '-')} · MR: ${esc(r.mr || '-')} · ${esc(r.kecamatan || '-')}</div>
                        </div>
                    `).join('');
                    lst.style.display = 'block';
                    lst.querySelectorAll('.tm-ac-item').forEach(el => {
                        el.onclick = () => {
                            hid.value = el.dataset.code;
                            inp.value = `${el.dataset.code} - ${el.dataset.name}`;
                            if (infoId) document.getElementById(infoId).textContent = `HP: ${el.dataset.hp || '-'}`;
                            lst.style.display = 'none';
                        };
                    });
                } catch {}
            }, 260);
        });
        document.addEventListener('click', (e) => {
            if (!inp.contains(e.target) && !lst.contains(e.target)) lst.style.display = 'none';
        });
    }

    function bindProductAutocomplete() {
        const inp = document.getElementById('actProductOffered');
        const plu = document.getElementById('actPlu');
        const lst = document.getElementById('actProdAc');
        if (!inp || !lst) return;
        let timer;
        inp.addEventListener('input', () => {
            plu.value = '';
            clearTimeout(timer);
            const q = inp.value.trim();
            if (q.length < 3) { lst.style.display = 'none'; return; }
            timer = setTimeout(async () => {
                try {
                    const rows = await apiGet('search_products', { q });
                    if (!rows.length) { lst.style.display = 'none'; return; }
                    lst.innerHTML = rows.map(r => `
                        <div class="tm-ac-item" data-plu="${esc(r.plu)}" data-name="${esc(r.nama_produk)}">
                            <b>${esc(r.plu)}</b> — ${esc(r.nama_produk)}
                            <div class="text-muted" style="font-size:0.72rem;">Harga: ${fmtRp(r.harga_jual)} · Stok Toko: ${fmtNum(r.stok_toko)}</div>
                        </div>
                    `).join('');
                    lst.style.display = 'block';
                    lst.querySelectorAll('.tm-ac-item').forEach(el => {
                        el.onclick = () => {
                            plu.value = el.dataset.plu;
                            inp.value = `${el.dataset.plu} - ${el.dataset.name}`;
                            lst.style.display = 'none';
                        };
                    });
                } catch {}
            }, 300);
        });
        document.addEventListener('click', (e) => {
            if (!inp.contains(e.target) && !lst.contains(e.target)) lst.style.display = 'none';
        });
    }

    function bindPromoAutocomplete() {
        const inp = document.getElementById('actPromoOffered');
        const codeEl = document.getElementById('actPromoCode');
        const lst = document.getElementById('actPromoAc');
        if (!inp || !lst) return;
        let timer;
        inp.addEventListener('input', () => {
            codeEl.value = '';
            clearTimeout(timer);
            const q = inp.value.trim();
            if (q.length < 2) { lst.style.display = 'none'; return; }
            timer = setTimeout(async () => {
                try {
                    const rows = await apiGet('promos_master', { type: 'all', q, limit: 12 });
                    if (!rows.length) { lst.style.display = 'none'; return; }
                    lst.innerHTML = rows.map(r => `
                        <div class="tm-ac-item" data-code="${esc(r.kode_promo)}" data-name="${esc(r.nama_promo)}" data-plu="${esc(r.plu)}">
                            <b>[${esc(r.jenis_promo)}]</b> ${esc(r.nama_promo)}
                            <div class="text-muted" style="font-size:0.72rem;">Kode: ${esc(r.kode_promo)} · ${esc(r.info_promo)}</div>
                        </div>
                    `).join('');
                    lst.style.display = 'block';
                    lst.querySelectorAll('.tm-ac-item').forEach(el => {
                        el.onclick = () => {
                            codeEl.value = el.dataset.code;
                            inp.value = el.dataset.name;
                            if (el.dataset.plu && el.dataset.plu !== '-' && !document.getElementById('actPlu').value) {
                                document.getElementById('actPlu').value = el.dataset.plu;
                            }
                            lst.style.display = 'none';
                        };
                    });
                } catch {}
            }, 300);
        });
        document.addEventListener('click', (e) => {
            if (!inp.contains(e.target) && !lst.contains(e.target)) lst.style.display = 'none';
        });
    }

    // =========================================================================
    // VOUCHER / I-KUPON & POIN MEMBER + STATUS SERVER MYPOIN
    // =========================================================================
    function loadVoucherPoinTab(force = false) {
        if (!state.vpHealthLoaded || force) {
            loadVpServerHealth();
        }
        loadVpActiveSub(1);
    }

    function switchVpSubTab(sub) {
        state.vpSubTab = sub;
        document.querySelectorAll('#vpSubTabs button').forEach(b => {
            const act = b.dataset.vp === sub;
            b.classList.toggle('btn-primary', act);
            b.classList.toggle('active', act);
            b.classList.toggle('btn-outline-primary', !act);
        });
        document.getElementById('vpPointType')?.classList.toggle('d-none', sub !== 'point_history');
        document.getElementById('vpPointSort')?.classList.toggle('d-none', sub !== 'member_points');
        const dateWrap = document.getElementById('vpDateFilterWrap');
        if (dateWrap) {
            const showDate = (sub === 'point_history' || sub === 'member_vouchers');
            dateWrap.classList.toggle('d-none', !showDate);
            dateWrap.classList.toggle('d-flex', showDate);
        }
        const srch = document.getElementById('vpSearch');
        if (srch) {
            if (sub === 'active_vouchers' || sub === 'inactive_vouchers') {
                srch.placeholder = 'Cari kode / nama / mekanisme vocer...';
            } else if (sub === 'member_vouchers') {
                srch.placeholder = 'Cari member / kode kupon / kode vocer / no PB...';
            } else if (sub === 'point_history') {
                srch.placeholder = 'Cari member / no HP / kode transaksi / kode promo...';
            } else {
                srch.placeholder = 'Cari kode member / nama / no HP MyPoin...';
            }
        }
        loadVpActiveSub(1);
    }

    function setVpDatePreset(preset) {
        const sEl = document.getElementById('vpStart');
        const eEl = document.getElementById('vpEnd');
        if (!sEl || !eEl) return;
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        const todayStr = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
        if (preset === 'today') {
            sEl.value = todayStr;
            eEl.value = todayStr;
        } else {
            sEl.value = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-01`;
            eEl.value = todayStr;
        }
        loadVpActiveSub(1);
    }

    function vpDateParams() {
        const s = document.getElementById('vpStart')?.value || '';
        const e = document.getElementById('vpEnd')?.value || '';
        if (s && e) {
            return { preset: 'custom', start: s, end: e };
        }
        return {};
    }

    function toggleVpServerErrors() {
        document.getElementById('vpServerErrBox')?.classList.toggle('d-none');
    }

    function downloadVpServerErrors(format = 'excel') {
        const days = document.getElementById('vpErrExportDays')?.value || '14';
        const p = new URLSearchParams({
            action: 'vp_export_server_errors',
            format,
            days,
        });
        window.open('api.php?' + p.toString(), '_blank');
    }

    async function loadVpServerHealth() {
        const badge = document.getElementById('vpServerBadge');
        const meta = document.getElementById('vpServerMeta');
        const card = document.getElementById('vpServerCard');
        const btnErr = document.getElementById('btnToggleVpServerErr');
        if (!badge || !meta) return;
        badge.className = 'badge bg-secondary';
        badge.textContent = 'Memeriksa...';
        try {
            const h = await apiGet('vp_server_health');
            state.vpHealthLoaded = true;
            const errCnt = Number(h.today_err || 0);
            const okCnt = Number(h.today_ok || 0);
            const totCnt = Number(h.today_total || 0);
            const fail14 = Number(h.failed_perolehan_14d || 0);

            if (h.status === 'error') {
                badge.className = 'badge bg-danger';
                card.className = 'tm-card mb-3 border-start border-4 border-danger';
            } else if (h.status === 'warning') {
                badge.className = 'badge bg-warning text-dark';
                card.className = 'tm-card mb-3 border-start border-4 border-warning';
            } else {
                badge.className = 'badge bg-success';
                card.className = 'tm-card mb-3 border-start border-4 border-success';
            }
            badge.textContent = h.status_label || 'Normal';
            meta.innerHTML = `Hari ini: <strong>${fmtNum(okCnt)}/${fmtNum(totCnt)}</strong> sync sukses`
                + (errCnt > 0 ? ` &bull; <span class="text-danger fw-bold">${fmtNum(errCnt)} error</span>` : '')
                + ` &bull; Gagal sync 14 hari (<code>por_flagupdate &lt;&gt; 'Y'</code>): <strong class="${fail14 > 0 ? 'text-danger' : 'text-success'}">${fmtNum(fail14)} trx</strong>`
                + (h.last_sync_at ? ` &bull; Sync terakhir: <code>${esc(h.last_sync_at)}</code>` : '');

            const recentErrs = h.recent_errors || [];
            document.getElementById('vpServerErrCount').textContent = String(recentErrs.length);
            if (recentErrs.length > 0 || fail14 > 0) {
                btnErr?.classList.remove('d-none');
            } else {
                btnErr?.classList.add('d-none');
            }

            const dailyBody = document.getElementById('vpServerDailyBody');
            if (dailyBody) {
                dailyBody.innerHTML = (h.daily_7d || []).map(d => `
                    <tr>
                        <td>${esc(d.tgl)}</td>
                        <td class="text-end">${fmtNum(d.total)}</td>
                        <td class="text-end text-success fw-semibold">${fmtNum(d.ok_cnt)}</td>
                        <td class="text-end ${Number(d.err_cnt) > 0 ? 'text-danger fw-bold' : 'text-muted'}">${fmtNum(d.err_cnt)}</td>
                    </tr>
                `).join('') || '<tr><td colspan="4" class="text-center text-muted">Belum ada data log 7 hari.</td></tr>';
            }

            const errBody = document.getElementById('vpServerErrBody');
            if (errBody) {
                errBody.innerHTML = recentErrs.map(e => `
                    <tr>
                        <td class="text-nowrap font-monospace">${esc(e.log_create_dt)}</td>
                        <td class="font-monospace">${esc(e.log_trx_id)}</td>
                        <td class="font-monospace">${esc(e.log_nohp)}</td>
                        <td class="text-danger"><code style="white-space:pre-wrap;word-break:break-word;">${esc(e.log_response || 'Belum ada respon (pending)')}</code></td>
                    </tr>
                `).join('') || '<tr><td colspan="4" class="text-center text-success py-3">Tidak ada error sinkronisasi server poin dalam 14 hari terakhir.</td></tr>';
            }
        } catch (err) {
            badge.className = 'badge bg-danger';
            badge.textContent = 'Gagal Cek';
            meta.textContent = err.message;
        }
    }

    async function loadVpActiveSub(page = 1) {
        const thead = document.getElementById('vpTableHead');
        const tbody = document.getElementById('vpTableBody');
        const sumEl = document.getElementById('vpSummaryLine');
        const pageEl = document.getElementById('vpPageInfo');
        if (!thead || !tbody) return;

        const q = (document.getElementById('vpSearch')?.value || '').trim();
        const sub = state.vpSubTab;
        tbody.innerHTML = '<tr><td colspan="9" class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat data...</td></tr>';

        try {
            if (sub === 'active_vouchers' || sub === 'inactive_vouchers') {
                const st = sub === 'active_vouchers' ? 'active' : 'inactive';
                const res = await apiGet('vp_vouchers', { status: st, q, page, limit: 30 });
                document.getElementById('vpBadgeActive').textContent = fmtNum(res.cnt_active);
                document.getElementById('vpBadgeInactive').textContent = fmtNum(res.cnt_inactive);

                thead.innerHTML = `
                    <tr>
                        <th>Kode Vocer</th>
                        <th>Sumber</th>
                        <th>Nama Vocer / Program</th>
                        <th>Mekanisme / Syarat</th>
                        <th class="text-end">Nilai / Min. Belanja</th>
                        <th>Masa Berlaku</th>
                        <th class="text-center">Dipakai</th>
                        <th>Status</th>
                    </tr>`;
                sumEl.innerHTML = `${sub === 'active_vouchers' ? 'Vocer Aktif' : 'Vocer Tidak Aktif'}: <strong>${fmtNum(res.total)}</strong> program`;
                const items = res.items || [];
                tbody.innerHTML = items.length ? items.map(r => {
                    const stBadge = r.status_label === 'Aktif' ? 'success' : (r.status_label === 'Belum Mulai' ? 'info' : 'secondary');
                    const srcBadge = r.sumber === 'CASHBACK' ? 'primary' : 'warning';
                    return `
                        <tr>
                            <td class="font-monospace fw-bold">${esc(r.kode_voucher)}</td>
                            <td>${pill(r.sumber, srcBadge)}</td>
                            <td>
                                <div class="fw-semibold">${esc(r.nama_voucher)}</div>
                                <small class="text-muted">SPI: ${esc(r.flag_spi)} &bull; KlikIGR: ${esc(r.flag_klik)}</small>
                            </td>
                            <td class="small" style="max-width:320px;">${esc(r.mekanisme)}</td>
                            <td class="text-end text-nowrap">
                                <div class="fw-bold text-primary">${Number(r.nilai_voucher) > 0 ? fmtRp(r.nilai_voucher) : '-'}</div>
                                <small class="text-muted">Min: ${fmtRp(r.min_belanja)}</small>
                            </td>
                            <td class="small text-nowrap font-monospace">${esc(r.tgl_awal)} s/d ${esc(r.tgl_akhir)}</td>
                            <td class="text-center text-nowrap">
                                <strong>${fmtNum(r.jml_member)}</strong> <small class="text-muted">member</small><br>
                                <small class="text-muted">${fmtNum(r.jml_pakai)}x pakai</small>
                            </td>
                            <td>${pill(r.status_label, stBadge)}</td>
                        </tr>`;
                }).join('') : '<tr><td colspan="8" class="tm-empty">Tidak ada data vocer pada filter ini.</td></tr>';
                pageEl.textContent = `Halaman ${res.page} dari ${res.total_pages} (${fmtNum(res.total)} data)`;
                renderPagination('vpPagination', res.page, res.total_pages, loadVpActiveSub);
            } else if (sub === 'member_vouchers') {
                const res = await apiGet('vp_member_vouchers', { ...vpDateParams(), q, page, limit: 30 });
                thead.innerHTML = `
                    <tr>
                        <th>Tanggal</th>
                        <th>Member</th>
                        <th>Sumber</th>
                        <th>Kode &amp; Nama Vocer</th>
                        <th>Kode Kupon / Qty</th>
                        <th>No PB / Transaksi</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>`;
                sumEl.innerHTML = `Periode ${esc(res.period?.label || '')}: <strong>${fmtNum(res.total)}</strong> kupon oleh <strong>${fmtNum(res.uniq_member)}</strong> member`;
                const items = res.items || [];
                tbody.innerHTML = items.length ? items.map(r => `
                    <tr>
                        <td class="small text-nowrap font-monospace">${esc(r.tgl_str)}</td>
                        <td>
                            <a href="javascript:void(0)" class="fw-bold text-decoration-none" onclick="TM.openMemberDetail('${esc(r.kode_member)}')">${esc(r.kode_member)}</a>
                            <div class="small">${esc(r.nama_member)}</div>
                            <small class="text-muted">${esc(r.no_hp || '-')} ${r.mr ? '· MR ' + esc(r.mr) : ''}</small>
                        </td>
                        <td>${pill(r.sumber.replace('_', ' '), r.sumber === 'KUPON_KLIK' ? 'primary' : (r.sumber === 'PENUKARAN_KUPON' ? 'success' : 'info'))}</td>
                        <td>
                            <div class="font-monospace fw-bold">${esc(r.kode_voucher)}</div>
                            <div class="small">${esc(r.nama_voucher)}</div>
                            ${Number(r.nilai_voucher) > 0 ? `<small class="text-primary fw-semibold">${fmtRp(r.nilai_voucher)}</small>` : ''}
                        </td>
                        <td class="font-monospace small">
                            <div>${esc(r.kode_kupon)}</div>
                            <small class="text-muted">Qty: ${fmtNum(r.qty)}</small>
                        </td>
                        <td class="font-monospace small">${esc(r.no_ref)}</td>
                        <td>${pill(r.status_voucher, 'success')}</td>
                        <td class="text-end text-nowrap">
                            ${r.wa_number ? `<a href="${waLink(r.wa_number, r.nama_member)}" target="_blank" class="btn btn-xs btn-success btn-sm" title="WhatsApp Member"><i class="fa-brands fa-whatsapp"></i></a>` : ''}
                        </td>
                    </tr>
                `).join('') : '<tr><td colspan="8" class="tm-empty">Belum ada member mendapat/menggunakan vocer pada periode ini.</td></tr>';
                pageEl.textContent = `Halaman ${res.page} dari ${res.total_pages} (${fmtNum(res.total)} data)`;
                renderPagination('vpPagination', res.page, res.total_pages, loadVpActiveSub);
            } else if (sub === 'point_history') {
                const type = document.getElementById('vpPointType')?.value || 'all';
                const res = await apiGet('vp_point_history', { ...vpDateParams(), type, q, page, limit: 30 });
                thead.innerHTML = `
                    <tr>
                        <th>Waktu Proses / Tgl PB</th>
                        <th>Member</th>
                        <th>Tipe</th>
                        <th>Kode Transaksi &amp; Promo</th>
                        <th>Keterangan Detail</th>
                        <th class="text-end">Poin Masuk (+)</th>
                        <th class="text-end">Poin Keluar (-)</th>
                        <th>Sync Server Poin</th>
                    </tr>`;
                sumEl.innerHTML = `Total <strong>${fmtNum(res.total)}</strong> mutasi &bull; Masuk: <strong class="text-success">+${fmtNum(res.sum_masuk)}</strong> &bull; Keluar: <strong class="text-danger">-${fmtNum(res.sum_keluar)}</strong> &bull; Gagal Sync: <strong class="${res.cnt_gagal > 0 ? 'text-danger' : 'text-success'}">${fmtNum(res.cnt_gagal)}</strong>`;
                const items = res.items || [];
                tbody.innerHTML = items.length ? items.map(r => {
                    const isEarn = r.tipe === 'PEROLEHAN';
                    const syncOk = r.sync_status === 'SUKSES';
                    return `
                        <tr>
                            <td class="small text-nowrap font-monospace">
                                <div>${esc(r.tgl_proses)}</div>
                                <small class="text-muted">PB: ${esc(r.tgl_pb)}</small>
                            </td>
                            <td>
                                <a href="javascript:void(0)" class="fw-bold text-decoration-none" onclick="TM.openMemberPointDetail('${esc(r.kode_member)}')">${esc(r.kode_member)}</a>
                                <div class="small">${esc(r.nama_member)}</div>
                                <small class="text-muted font-monospace">${esc(r.kode_mypoin || r.no_hp || '-')}</small>
                            </td>
                            <td>${pill(r.tipe, isEarn ? 'success' : 'warning')}</td>
                            <td class="font-monospace small">
                                <div class="fw-semibold">${esc(r.kode_transaksi)}</div>
                                <span class="badge bg-light text-dark border">${esc(r.kode_promo)}</span>
                            </td>
                            <td class="small">${esc(r.deskripsi)}</td>
                            <td class="text-end fw-bold text-success">${Number(r.poin_masuk) > 0 ? '+' + fmtNum(r.poin_masuk) : '-'}</td>
                            <td class="text-end fw-bold text-danger">${Number(r.poin_keluar) > 0 ? '-' + fmtNum(r.poin_keluar) : '-'}</td>
                            <td class="small">
                                ${pill(r.sync_status, syncOk ? 'success' : 'danger')}
                                ${!syncOk && r.server_response ? `<div class="text-danger mt-1" style="font-size:0.7rem;max-width:220px;word-break:break-word;">${esc(r.server_response)}</div>` : ''}
                            </td>
                        </tr>`;
                }).join('') : '<tr><td colspan="8" class="tm-empty">Tidak ada riwayat poin pada periode &amp; filter ini.</td></tr>';
                pageEl.textContent = `Halaman ${res.page} dari ${res.total_pages} (${fmtNum(res.total)} data)`;
                renderPagination('vpPagination', res.page, res.total_pages, loadVpActiveSub);
            } else {
                const sort = document.getElementById('vpPointSort')?.value || 'saldo_desc';
                const res = await apiGet('vp_member_points', { q, sort, page, limit: 30 });
                thead.innerHTML = `
                    <tr>
                        <th>Member</th>
                        <th>No HP / ID MyPoin</th>
                        <th class="text-end">Total Diperoleh</th>
                        <th class="text-end">Total Ditukar</th>
                        <th class="text-end">Estimasi Saldo Poin</th>
                        <th class="text-end">Gagal Sync</th>
                        <th class="text-end">Akumulasi Belanja</th>
                        <th>Aktivitas Terakhir</th>
                        <th class="text-end">Detail</th>
                    </tr>`;
                sumEl.innerHTML = `<strong>${fmtNum(res.total)}</strong> member &bull; Saldo Total: <strong class="text-primary">${fmtNum(res.sum_saldo)}</strong> &bull; Gagal Sync: <strong class="${res.sum_gagal > 0 ? 'text-danger' : 'text-success'}">${fmtNum(res.sum_gagal)}</strong>`;
                const items = res.items || [];
                tbody.innerHTML = items.length ? items.map(r => `
                    <tr>
                        <td>
                            <a href="javascript:void(0)" class="fw-bold text-decoration-none" onclick="TM.openMemberDetail('${esc(r.kode_member)}')">${esc(r.kode_member)}</a>
                            <div class="small">${esc(r.nama_member)}</div>
                            <small class="text-muted">${r.mr ? 'MR ' + esc(r.mr) : '-'}</small>
                        </td>
                        <td class="font-monospace small">${esc(r.kode_mypoin || r.no_hp || '-')}</td>
                        <td class="text-end text-success fw-semibold">
                            +${fmtNum(r.total_dapat)}
                            <div><small class="text-muted">${fmtNum(r.jml_trx_dapat)}x trx</small></div>
                        </td>
                        <td class="text-end text-danger fw-semibold">
                            -${fmtNum(r.total_tukar)}
                            <div><small class="text-muted">${fmtNum(r.jml_trx_tukar)}x tukar</small></div>
                        </td>
                        <td class="text-end fw-bold fs-6 ${Number(r.estimasi_saldo) < 0 ? 'text-danger' : 'text-primary'}">${fmtNum(r.estimasi_saldo)}</td>
                        <td class="text-end ${Number(r.poin_gagal) > 0 ? 'text-danger fw-bold' : 'text-muted'}">${Number(r.poin_gagal) > 0 ? fmtNum(r.poin_gagal) : '0'}</td>
                        <td class="text-end small">${fmtRp(r.total_belanja_akm)}</td>
                        <td class="small font-monospace text-nowrap">${esc(r.last_poin_dt || '-')}</td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-xs btn-primary btn-sm" onclick="TM.openMemberPointDetail('${esc(r.kode_member)}')">
                                <i class="fa-solid fa-magnifying-glass-chart me-1"></i> Detail Poin
                            </button>
                        </td>
                    </tr>
                `).join('') : '<tr><td colspan="9" class="tm-empty">Tidak ada data poin member.</td></tr>';
                pageEl.textContent = `Halaman ${res.page} dari ${res.total_pages} (${fmtNum(res.total)} member)`;
                renderPagination('vpPagination', res.page, res.total_pages, loadVpActiveSub);
            }
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-danger p-3">${esc(err.message)}</td></tr>`;
        }
    }

    async function openMemberPointDetail(kodeMember) {
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalMemberPointDetail'));
        document.getElementById('mpdTitle').textContent = 'Detail Poin Member: ' + kodeMember;
        document.getElementById('mpdSubtitle').textContent = 'Memuat rincian perolehan, penukaran, dan akumulasi...';
        const body = document.getElementById('mpdBody');
        body.innerHTML = '<div class="tm-loading"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat rincian poin member...</div>';
        modal.show();

        try {
            const d = await apiGet('vp_member_point_detail', { kode_member: kodeMember });
            const m = d.member || {};
            const s = d.summary || {};
            document.getElementById('mpdTitle').textContent = `${m.kode_member || kodeMember} — ${m.nama_member || ''}`;
            document.getElementById('mpdSubtitle').textContent = `No HP: ${m.no_hp || '-'} • MR: ${m.mr || '-'}`;

            const earnRows = (d.perolehan || []).map(r => {
                const ok = r.flag_update === 'Y';
                return `
                    <tr>
                        <td class="font-monospace small text-nowrap">${esc(r.tgl_proses)}<br><small class="text-muted">PB: ${esc(r.tgl_pb)}</small></td>
                        <td class="font-monospace small">${esc(r.kode_transaksi)}</td>
                        <td><span class="badge bg-light text-dark border font-monospace">${esc(r.kode_promo)}</span></td>
                        <td class="small">${esc(r.deskripsi)}</td>
                        <td class="text-end fw-bold text-success">+${fmtNum(r.poin)}</td>
                        <td class="small">${pill(ok ? 'SUKSES' : 'GAGAL', ok ? 'success' : 'danger')}${!ok && r.server_response ? `<div class="text-danger mt-1" style="font-size:0.7rem;">${esc(r.server_response)}</div>` : ''}</td>
                    </tr>`;
            }).join('') || '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat perolehan poin.</td></tr>';

            const redeemRows = (d.penukaran || []).map(r => `
                <tr>
                    <td class="font-monospace small text-nowrap">${esc(r.tgl_tukar)}</td>
                    <td class="font-monospace small">${esc(r.kode_transaksi)}</td>
                    <td class="font-monospace small">${esc(r.invoice_mypoin)}</td>
                    <td class="font-monospace small">${esc(r.kode_mypoin)}</td>
                    <td class="text-end fw-bold text-danger">-${fmtNum(r.poin_tukar)}</td>
                </tr>
            `).join('') || '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat penukaran poin.</td></tr>';

            const akmRows = (d.akumulasi || []).map(r => `
                <tr>
                    <td class="font-monospace small">${esc(r.tgl_transaksi)}</td>
                    <td class="font-monospace small">${esc(r.tgl_pb)}</td>
                    <td class="font-monospace small">${esc(r.kode_transaksi)}</td>
                    <td class="text-end fw-semibold">${fmtRp(r.nominal)}</td>
                    <td class="text-end text-muted">${fmtRp(r.nominal_nonpromo)}</td>
                </tr>
            `).join('') || '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada data akumulasi belanja poin.</td></tr>';

            body.innerHTML = `
                <div class="row g-2 mb-3">
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded-3 bg-light">
                            <div class="small text-muted">Total Diperoleh</div>
                            <div class="fs-5 fw-bold text-success">+${fmtNum(s.total_dapat)}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded-3 bg-light">
                            <div class="small text-muted">Total Ditukar</div>
                            <div class="fs-5 fw-bold text-danger">-${fmtNum(s.total_tukar)}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded-3 bg-light">
                            <div class="small text-muted">Estimasi Saldo Poin</div>
                            <div class="fs-5 fw-bold text-primary">${fmtNum(s.estimasi_saldo)}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded-3 bg-light">
                            <div class="small text-muted">Gagal Sync / Akumulasi</div>
                            <div class="fw-bold ${Number(s.poin_gagal) > 0 ? 'text-danger' : 'text-success'}">${fmtNum(s.poin_gagal)} poin</div>
                            <small class="text-muted">Belanja: ${fmtRp(s.total_belanja_akm)}</small>
                        </div>
                    </div>
                </div>

                <ul class="nav nav-tabs nav-sm mb-2" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#mpdTabEarn" type="button">Perolehan Poin (${(d.perolehan || []).length})</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#mpdTabRedeem" type="button">Penukaran Poin (${(d.penukaran || []).length})</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#mpdTabAkm" type="button">Akumulasi Belanja (${(d.akumulasi || []).length})</button></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="mpdTabEarn">
                        <div class="table-responsive border rounded" style="max-height:360px;">
                            <table class="table table-sm mb-0"><thead class="table-light"><tr><th>Waktu</th><th>No Transaksi</th><th>Kode Promo</th><th>Deskripsi</th><th class="text-end">Poin</th><th>Sync Server</th></tr></thead><tbody>${earnRows}</tbody></table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="mpdTabRedeem">
                        <div class="table-responsive border rounded" style="max-height:360px;">
                            <table class="table table-sm mb-0"><thead class="table-light"><tr><th>Waktu</th><th>No Transaksi</th><th>Invoice MyPoin</th><th>ID MyPoin</th><th class="text-end">Poin Ditukar</th></tr></thead><tbody>${redeemRows}</tbody></table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="mpdTabAkm">
                        <div class="table-responsive border rounded" style="max-height:360px;">
                            <table class="table table-sm mb-0"><thead class="table-light"><tr><th>Tgl Transaksi</th><th>Tgl PB</th><th>Kode Transaksi</th><th class="text-end">Nominal Belanja</th><th class="text-end">Non-Promo</th></tr></thead><tbody>${akmRows}</tbody></table>
                        </div>
                    </div>
                </div>
            `;
        } catch (err) {
            body.innerHTML = `<div class="alert alert-danger mb-0">${esc(err.message)}</div>`;
        }
    }

    // =========================================================================
    // INIT
    // =========================================================================
    function init() {
        // Tabs
        document.querySelectorAll('#tmMainTabs .nav-link').forEach(btn => {
            btn.addEventListener('click', () => switchTab(btn.dataset.tab));
        });

        // Period presets
        document.querySelectorAll('#periodPresetGroup button').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#periodPresetGroup button').forEach(b => {
                    b.classList.remove('btn-primary', 'active');
                    b.classList.add('btn-outline-primary');
                });
                btn.classList.remove('btn-outline-primary');
                btn.classList.add('btn-primary', 'active');
                state.preset = btn.dataset.preset;
                const cWrap = document.getElementById('customDateWrap');
                if (state.preset === 'custom') {
                    cWrap.classList.remove('d-none');
                    cWrap.classList.add('d-flex');
                } else {
                    cWrap.classList.add('d-none');
                    cWrap.classList.remove('d-flex');
                    refreshActiveTab(false);
                }
            });
        });

        // Debounced filters for Agenda
        let agT;
        document.getElementById('agSearch').addEventListener('input', () => { clearTimeout(agT); agT = setTimeout(() => loadAgenda(1), 300); });
        ['agMr', 'agKec', 'agPriority', 'agStatus', 'agContactState', 'agSort'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', () => loadAgenda(1));
        });

        // Debounced promo master & log search
        let prT, plT, whT;
        document.getElementById('promoMasterSearch').addEventListener('input', () => { clearTimeout(prT); prT = setTimeout(loadMasterPromos, 350); });
        document.getElementById('promoLogSearch')?.addEventListener('input', () => { clearTimeout(plT); plT = setTimeout(loadPromoLogs, 350); });

        // Debounced warehouse stock search & filters
        document.getElementById('whSearch')?.addEventListener('input', () => { clearTimeout(whT); whT = setTimeout(() => loadWarehouseStock(1), 320); });
        ['whRak', 'whTipe', 'whStock'].forEach(id => {
            document.getElementById(id)?.addEventListener('change', () => loadWarehouseStock(1));
        });

        // Voucher & Poin sub-tabs and debounced search
        let vpT;
        document.querySelectorAll('#vpSubTabs button').forEach(btn => {
            btn.addEventListener('click', () => switchVpSubTab(btn.dataset.vp));
        });
        document.getElementById('vpSearch')?.addEventListener('input', () => {
            clearTimeout(vpT);
            vpT = setTimeout(() => loadVpActiveSub(1), 350);
        });
        ['vpStart', 'vpEnd'].forEach(id => {
            document.getElementById(id)?.addEventListener('change', () => loadVpActiveSub(1));
        });

        // Autocompletes
        bindMemberAutocomplete('actMemberSearch', 'actMemberCode', 'actMemberAc', 'actMemberInfo');
        bindMemberAutocomplete('plMemberSearch', 'plMemberCode', 'plMemberAc');
        bindMemberAutocomplete('cmpMemberSearch', 'cmpMemberCode', 'cmpMemberAc');
        bindProductAutocomplete();
        bindPromoAutocomplete();

        // Enter key in AI modal
        document.getElementById('aiQuestionInput').addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); runAi(); }
        });

        // Initial load
        loadDashboard(false);
    }

    document.addEventListener('DOMContentLoaded', init);

    // =========================================================================
    // WA BLAST (MAKS 10 NOMOR BERBEDA + JEDA 1 MENIT / 60 DETIK)
    // =========================================================================
    function normalizeWaNumber(raw) {
        let digits = String(raw || '').replace(/[^0-9]/g, '');
        if (!digits) return '';
        if (digits.startsWith('0')) digits = '62' + digits.slice(1);
        else if (digits.startsWith('8')) digits = '62' + digits;
        if (digits.length < 9 || digits.length > 16) return '';
        return digits;
    }

    function updateWaBlastBadges() {
        const cnt = state.waBlastQueue.length;
        const topBadge = document.getElementById('topWaBlastCount');
        if (topBadge) topBadge.textContent = `${cnt}/10`;
        document.querySelectorAll('.wa-blast-cnt').forEach(el => {
            el.textContent = String(cnt);
        });
        const qBadge = document.getElementById('wbQueueBadge');
        if (qBadge) qBadge.textContent = `${cnt} / 10 Nomor`;

        // Sinkronisasi checkbox di tabel yang sedang tampil
        document.querySelectorAll('.wa-blast-chk').forEach(chk => {
            chk.checked = state.waBlastQueue.some(x => x.wa === chk.dataset.wa);
        });
    }

    function toggleWaBlast(checkbox, item) {
        if (state.waBlastRunning) {
            checkbox.checked = !checkbox.checked;
            toast('WA Blast sedang berjalan, tunggu selesai atau hentikan dulu.', 'warning');
            return;
        }
        const wa = normalizeWaNumber(item.wa || item.no_hp);
        if (!wa) {
            checkbox.checked = false;
            toast('Nomor WhatsApp member tidak valid.', 'warning');
            return;
        }
        const idx = state.waBlastQueue.findIndex(x => x.wa === wa);
        if (checkbox.checked) {
            if (idx !== -1) {
                toast(`Nomor ${wa} sudah ada dalam daftar (duplikat diabaikan).`, 'warning');
                return;
            }
            if (state.waBlastQueue.length >= 10) {
                checkbox.checked = false;
                toast('Maksimal 10 nomor berbeda dalam 1x pengiriman WA Blast!', 'danger');
                return;
            }
            state.waBlastQueue.push({
                kode_member: item.kode_member || '',
                nama_member: item.nama_member || wa,
                wa,
                last_trx_date: item.last_trx_date || '-',
                days_since_trx: item.days_since_trx ?? '-',
                status: 'Menunggu'
            });
        } else {
            if (idx !== -1) state.waBlastQueue.splice(idx, 1);
        }
        updateWaBlastBadges();
        renderWaBlastList();
    }

    function addManualWaNumber() {
        if (state.waBlastRunning) return;
        const inp = document.getElementById('wbManualPhone');
        const wa = normalizeWaNumber(inp.value);
        if (!wa) {
            toast('Masukkan nomor HP/WA yang valid (contoh: 0812xxxx).', 'warning');
            return;
        }
        if (state.waBlastQueue.some(x => x.wa === wa)) {
            toast(`Nomor ${wa} sudah ada di daftar (harus nomor berbeda).`, 'warning');
            return;
        }
        if (state.waBlastQueue.length >= 10) {
            toast('Maksimal 10 nomor berbeda dalam 1x pengiriman WA Blast!', 'danger');
            return;
        }
        state.waBlastQueue.push({
            kode_member: '',
            nama_member: 'Member (' + wa + ')',
            wa,
            last_trx_date: '-',
            days_since_trx: '-',
            status: 'Menunggu'
        });
        inp.value = '';
        updateWaBlastBadges();
        renderWaBlastList();
    }

    function removeWaBlastItem(wa) {
        if (state.waBlastRunning) return;
        state.waBlastQueue = state.waBlastQueue.filter(x => x.wa !== wa);
        updateWaBlastBadges();
        renderWaBlastList();
    }

    function clearWaBlastList() {
        if (state.waBlastRunning) return;
        state.waBlastQueue = [];
        updateWaBlastBadges();
        renderWaBlastList();
    }

    function applyWaTemplate(type) {
        const box = document.getElementById('wbMessage');
        if (!box) return;
        if (type === 'promo') {
            box.value = 'Halo {nama_member}, kami dari tim Telemarketing SPI Indogrosir Subang. Kami ada promo terbaru & cashback menarik minggu ini. Apakah ada barang yang bisa kami bantu pesankan hari ini?';
        } else if (type === 'reaktivasi') {
            box.value = 'Halo {nama_member}, kami dari Telemarketing SPI Indogrosir Subang. Terakhir belanja tercatat {terakhir_belanja} ({hari_vakum} hari lalu). Kami siap bantu cek stok & simulasi ongkir hemat untuk pesanan toko Bapak/Ibu.';
        } else {
            box.value = 'Halo {nama_member}, kami dari tim Telemarketing SPI Indogrosir Subang ingin follow-up kebutuhan order toko Bapak/Ibu hari ini. Silakan balas jika ada daftar barang yang ingin kami siapkan.';
        }
    }

    function renderWaBlastList() {
        const wrap = document.getElementById('wbRecipientList');
        if (!wrap) return;
        if (!state.waBlastQueue.length) {
            wrap.innerHTML = '<div class="text-muted text-center py-3">Belum ada nomor dipilih. Centang member di tabel Agenda / Tidak Aktif, atau tambah manual di bawah.</div>';
            return;
        }
        wrap.innerHTML = state.waBlastQueue.map((item, i) => {
            const stCls = item.status === 'Terkirim' ? 'bg-success' : (item.status.startsWith('Jeda') ? 'bg-warning text-dark' : (item.status === 'Dibatalkan' ? 'bg-danger' : 'bg-secondary'));
            return `
                <div class="d-flex justify-content-between align-items-center border-bottom py-1 gap-2">
                    <div class="text-truncate">
                        <span class="fw-bold">${i + 1}. ${esc(item.nama_member)}</span>
                        <div class="text-muted font-monospace" style="font-size:0.72rem;">+${esc(item.wa)} ${item.kode_member ? '· ' + esc(item.kode_member) : ''}</div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <span class="badge ${stCls}">${esc(item.status)}</span>
                        ${!state.waBlastRunning ? `<button type="button" class="btn btn-sm btn-link text-danger p-0 ms-1" onclick="TM.removeWaBlastItem('${esc(item.wa)}')" title="Hapus"><i class="fa-solid fa-xmark"></i></button>` : ''}
                    </div>
                </div>
            `;
        }).join('');
    }

    function openWaBlastModal() {
        updateWaBlastBadges();
        renderWaBlastList();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalWaBlast')).show();
    }

    function formatBlastMsg(tpl, item) {
        const cleanName = String(item.nama_member || 'Bapak/Ibu').replace(/^SPI-\s*/i, '').trim();
        return tpl
            .replace(/\{nama_member\}/gi, cleanName)
            .replace(/\{kode_member\}/gi, item.kode_member || '-')
            .replace(/\{terakhir_belanja\}/gi, item.last_trx_date || '-')
            .replace(/\{hari_vakum\}/gi, String(item.days_since_trx ?? '-'));
    }

    function stopWaBlast(silent = false) {
        if (state.waBlastTimer) clearTimeout(state.waBlastTimer);
        if (state.waBlastCountdownTimer) clearInterval(state.waBlastCountdownTimer);
        state.waBlastTimer = null;
        state.waBlastCountdownTimer = null;
        if (state.waBlastRunning) {
            state.waBlastRunning = false;
            state.waBlastQueue.forEach(x => {
                if (x.status === 'Menunggu' || x.status.startsWith('Jeda')) x.status = 'Dibatalkan';
            });
            renderWaBlastList();
            if (!silent) toast('Pengiriman WA Blast dihentikan.', 'warning');
        }
        document.getElementById('wbStartBtn')?.classList.remove('d-none');
        document.getElementById('wbStopBtn')?.classList.add('d-none');
    }

    async function startWaBlast() {
        if (state.waBlastRunning) return;
        const tpl = (document.getElementById('wbMessage')?.value || '').trim();
        if (!tpl) {
            toast('Pesan WA Blast tidak boleh kosong.', 'warning');
            return;
        }
        if (!state.waBlastQueue.length) {
            toast('Pilih minimal 1 nomor penerima terlebih dahulu.', 'warning');
            return;
        }
        if (state.waBlastQueue.length > 10) {
            toast('Maksimal 10 nomor berbeda dalam 1x pengiriman!', 'danger');
            return;
        }

        const logAct = document.getElementById('wbLogActivity')?.checked;
        state.waBlastRunning = true;
        state.waBlastQueue.forEach(x => { x.status = 'Menunggu'; });

        document.getElementById('wbStartBtn')?.classList.add('d-none');
        document.getElementById('wbStopBtn')?.classList.remove('d-none');
        document.getElementById('wbProgressBox')?.classList.remove('d-none');

        const total = state.waBlastQueue.length;

        const sendOne = async (idx) => {
            if (!state.waBlastRunning || idx >= total) {
                state.waBlastRunning = false;
                document.getElementById('wbStartBtn')?.classList.remove('d-none');
                document.getElementById('wbStopBtn')?.classList.add('d-none');
                document.getElementById('wbCountdownBadge').textContent = 'Selesai';
                document.getElementById('wbProgressText').textContent = `Selesai ${total} / ${total} nomor`;
                document.getElementById('wbProgressBar').style.width = '100%';
                toast(`WA Blast selesai dikirim ke ${total} nomor.`);
                return;
            }

            const item = state.waBlastQueue[idx];
            const msg = formatBlastMsg(tpl, item);
            const url = `https://wa.me/${encodeURIComponent(item.wa)}?text=${encodeURIComponent(msg)}`;
            window.open(url, '_blank');

            item.status = 'Terkirim';
            renderWaBlastList();

            document.getElementById('wbProgressText').textContent = `Terkirim ${idx + 1} / ${total}`;
            document.getElementById('wbProgressBar').style.width = `${Math.round(((idx + 1) / total) * 100)}%`;
            document.getElementById('wbCurrentTarget').textContent = `Terakhir dikirim: ${item.nama_member} (+${item.wa})`;

            if (logAct && item.kode_member) {
                try {
                    await apiPost('save_activity', {
                        idempotency_key: uuid(),
                        cus_kodemember: item.kode_member,
                        channel: 'whatsapp',
                        contact_status: 'berhasil_dihubungi',
                        summary: `[WA Blast] ${msg.slice(0, 180)}`,
                    });
                } catch {}
            }

            if (idx + 1 >= total) {
                sendOne(idx + 1);
                return;
            }

            // Jeda wajib 60 detik (1 menit) sebelum nomor berikutnya
            let remaining = 60;
            state.waBlastQueue[idx + 1].status = `Jeda ${remaining}s`;
            renderWaBlastList();
            document.getElementById('wbCountdownBadge').textContent = `Jeda: 01:00`;

            state.waBlastCountdownTimer = setInterval(() => {
                if (!state.waBlastRunning) {
                    clearInterval(state.waBlastCountdownTimer);
                    return;
                }
                remaining--;
                const mm = String(Math.floor(remaining / 60)).padStart(2, '0');
                const ss = String(remaining % 60).padStart(2, '0');
                document.getElementById('wbCountdownBadge').textContent = `Jeda: ${mm}:${ss}`;
                if (state.waBlastQueue[idx + 1]) {
                    state.waBlastQueue[idx + 1].status = `Jeda ${remaining}s`;
                    renderWaBlastList();
                }
                if (remaining <= 0) {
                    clearInterval(state.waBlastCountdownTimer);
                }
            }, 1000);

            state.waBlastTimer = setTimeout(() => {
                clearInterval(state.waBlastCountdownTimer);
                sendOne(idx + 1);
            }, 60000);
        };

        sendOne(0);
    }

    return {
        switchTab, refreshActiveTab, applyCustomPeriod,
        loadDashboard, loadAgenda, loadActivities, loadInactive, setInactiveClass,
        loadMasterPromos, loadPromoLogs, loadTargetBelanja, loadOrders, openOrderItems,
        loadVpServerHealth, toggleVpServerErrors, downloadVpServerErrors, loadVpActiveSub, openMemberPointDetail, setVpDatePreset,
        loadWarehouseStock, openStockPromoDetail, offerProductFromStock, openAiOngkir, zoomImg,
        loadComplaints, loadReports, setReportBucket,
        openQuickActivity, onActStatusChange, submitActivity, markFollowupDone,
        openMemberDetail, submitMemberProfile,
        openPromoLogModal, editPromoLog, openPromoLogFromMaster, submitPromoLog,
        openComplaintModal, editComplaint, submitComplaint,
        openSettingsModal, submitSettings,
        openAiModal, runAi, exportCsv,
        openWaBlastModal, toggleWaBlast, addManualWaNumber, removeWaBlastItem, clearWaBlastList, applyWaTemplate, startWaBlast, stopWaBlast,
    };
})();
