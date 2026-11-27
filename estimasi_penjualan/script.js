$(document).ready(function () {
    let simulasiMap = {}; // { [plu]: qty }
    let allRowsByPlu = {}; // { [plu]: row }
    let unitInitialized = false;

    function formatAngka(angka, decimals = 0) {
        const val = Number(angka) || 0;
        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        }).format(val);
    }

    function formatRupiah(angka, decimals = 0) {
        return 'Rp ' + formatAngka(angka, decimals);
    }

    function escapeHtml(text) {
        return String(text || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function getBasisHarga() {
        return $('#simBasisHarga').val() || 'net_mm';
    }

    function getBasisLabel(basis) {
        if (basis === 'normal') return 'Hrg Normal (Non-Promo)';
        if (basis === 'mm') return 'Hrg Normal / Promo MD (IAS)';
        return 'Harga Net MM';
    }

    function getRowMetrics(row) {
        const basis = getBasisHarga();
        if (basis === 'normal') {
            return {
                harga: Number(row.hrg_normal) || 0,
                dppMargin: Number(row.dpp_normal) || 0,
                marginRpAcost: Number(row.margin_rp_acost_normal) || 0,
                marginPctAcost: Number(row.margin_pct_acost_normal) || 0,
                marginRpLcost: Number(row.margin_rp_lcost_normal) || 0,
                marginPctLcost: Number(row.margin_pct_lcost_normal) || 0,
            };
        }
        // Sesuai IAS: Margin ACost & LCost selalu dihitung dari Harga Normal / Promo MD (sebelum cashback MKT)
        const estSalesHarga = basis === 'mm'
            ? (Number(row.hrg_mm) || 0)
            : (Number(row.hrg_net_mm) || 0);
        return {
            harga: estSalesHarga,
            dppMargin: Number(row.dpp_mm) || 0,
            marginRpAcost: Number(row.margin_rp_acost_mm) || 0,
            marginPctAcost: Number(row.margin_pct_acost_mm) || 0,
            marginRpLcost: Number(row.margin_rp_lcost_mm) || 0,
            marginPctLcost: Number(row.margin_pct_lcost_mm) || 0,
        };
    }

    function renderMarginCell(pct, rp) {
        const cls = rp < 0 ? 'margin-neg' : 'margin-pos';
        return `<span class="font-weight-bold ${cls}">${formatAngka(pct, 2)}%</span>
                <span class="sub-val ${cls}">${formatAngka(rp, 0)}</span>`;
    }

    function renderEstValCell(val, qty) {
        if (!qty || qty <= 0) {
            return '<span class="text-muted">-</span>';
        }
        const cls = val < 0 ? 'margin-neg' : 'text-white';
        return `<span class="font-weight-bold ${cls}">${formatAngka(val, 0)}</span>`;
    }

    function updateKpiSummary() {
        let totalItem = 0;
        let totalQty = 0;
        let totalSales = 0;
        let totalMarginAcost = 0;
        let totalMarginLcost = 0;
        let totalDppSales = 0;

        Object.keys(simulasiMap).forEach(function (plu) {
            const qty = Number(simulasiMap[plu]) || 0;
            const row = allRowsByPlu[plu];
            if (qty > 0 && row) {
                const m = getRowMetrics(row);
                totalItem += 1;
                totalQty += qty;
                totalSales += qty * m.harga;
                totalMarginAcost += qty * m.marginRpAcost;
                totalMarginLcost += qty * m.marginRpLcost;
                totalDppSales += qty * m.dppMargin;
            }
        });

        const pctAcost = totalDppSales > 0 ? (totalMarginAcost / totalDppSales) * 100 : 0;
        const pctLcost = totalDppSales > 0 ? (totalMarginLcost / totalDppSales) * 100 : 0;

        $('#kpiTotalItem').text(formatAngka(totalItem));
        $('#kpiTotalQty').text(formatAngka(totalQty, 0) + ' Ctn/Unit');
        $('#kpiTotalSales').text(formatRupiah(totalSales));
        $('#kpiBasisHargaLabel').text('Basis Sales: ' + getBasisLabel(getBasisHarga()));

        $('#kpiTotalMarginAcost')
            .text(formatRupiah(totalMarginAcost))
            .toggleClass('text-danger', totalMarginAcost < 0)
            .toggleClass('text-success', totalMarginAcost >= 0);
        $('#kpiPctMarginAcost').text(formatAngka(pctAcost, 2) + '% dari DPP');

        $('#kpiTotalMarginLcost')
            .text(formatRupiah(totalMarginLcost))
            .toggleClass('text-danger', totalMarginLcost < 0)
            .toggleClass('text-warning', totalMarginLcost >= 0);
        $('#kpiPctMarginLcost').text(formatAngka(pctLcost, 2) + '% dari DPP');
    }

    function populateDropdownFilters(data) {
        const units = new Set();
        const divs = new Map();
        const depts = new Map();

        data.forEach(function (r) {
            if (r.unit) units.add(r.unit);
            if (r.div) divs.set(r.div, r.div_nama ? `${r.div} - ${r.div_nama}` : r.div);
            if (r.dept) depts.set(r.dept, r.dept_nama ? `${r.dept} - ${r.dept_nama}` : r.dept);
        });

        const prevUnit = unitInitialized ? $('#filterUnit').val() : 'CTN';
        $('#filterUnit').empty().append('<option value="">Semua Unit</option>');
        Array.from(units).sort().forEach(function (u) {
            $('#filterUnit').append(`<option value="${escapeHtml(u)}">${escapeHtml(u)}</option>`);
        });
        if (prevUnit && units.has(prevUnit)) {
            $('#filterUnit').val(prevUnit);
        } else {
            $('#filterUnit').val('');
        }
        unitInitialized = true;

        const prevDiv = $('#filterDiv').val();
        $('#filterDiv').empty().append('<option value="">Semua Divisi</option>');
        Array.from(divs.keys()).sort().forEach(function (k) {
            $('#filterDiv').append(`<option value="${escapeHtml(k)}">${escapeHtml(divs.get(k))}</option>`);
        });
        if (prevDiv && divs.has(prevDiv)) $('#filterDiv').val(prevDiv);

        const prevDept = $('#filterDept').val();
        $('#filterDept').empty().append('<option value="">Semua Dept</option>');
        Array.from(depts.keys()).sort().forEach(function (k) {
            $('#filterDept').append(`<option value="${escapeHtml(k)}">${escapeHtml(depts.get(k))}</option>`);
        });
        if (prevDept && depts.has(prevDept)) $('#filterDept').val(prevDept);
    }

    // Custom filter DataTables
    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex, rowData) {
        if (settings.nTable.id !== 'tabelEstimasiPenjualan') return true;

        const fUnit = $('#filterUnit').val();
        const fDiv = $('#filterDiv').val();
        const fDept = $('#filterDept').val();
        const fTag = $('#filterTag').val();
        const fOnlySim = $('#filterOnlySimulasi').is(':checked');

        if (fUnit && (rowData.unit || '') !== fUnit) return false;
        if (fDiv && (rowData.div || '') !== fDiv) return false;
        if (fDept && (rowData.dept || '') !== fDept) return false;
        if (fTag && (rowData.status_tag || '') !== fTag) return false;
        if (fOnlySim && !(Number(simulasiMap[rowData.plu]) > 0)) return false;

        return true;
    });

    const table = $('#tabelEstimasiPenjualan').DataTable({
        processing: true,
        deferRender: true,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, 250], [10, 25, 50, 100, 250]],
        order: [[4, 'desc']], // Default urut Avg Sales/Bln terbanyak
        ajax: {
            url: 'estimasi_penjualan/api_get_estimasi_penjualan.php?plu_suffix=' + encodeURIComponent($('#filterPLU').val()),
            type: 'GET',
            dataSrc: function (json) {
                if (json && json.status === 'success' && Array.isArray(json.data)) {
                    allRowsByPlu = {};
                    json.data.forEach(function (r) {
                        allRowsByPlu[r.plu] = r;
                    });
                    populateDropdownFilters(json.data);
                    updateKpiSummary();
                    return json.data;
                }
                const msg = (json && json.message) ? json.message : 'Gagal memuat data produk.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Error', msg, 'error');
                } else {
                    alert(msg);
                }
                return [];
            }
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            {
                data: 'plu',
                className: 'font-weight-bold text-info'
            },
            {
                data: 'nama_barang',
                className: 'col-nama-produk',
                render: function (data, type, row) {
                    if (type !== 'display') return data || '';
                    let badges = '';
                    if (row.cb_mm > 0) {
                        badges += `<span class="badge badge-success mr-1">CB ${formatAngka(row.cb_mm)}</span>`;
                    }
                    if (row.hrg_promo_mm > 0) {
                        badges += `<span class="badge badge-info mr-1">Promo MD</span>`;
                    }
                    if (row.status_tag === 'Discontinue') {
                        badges += `<span class="badge badge-danger mr-1">Disc (${escapeHtml(row.tag)})</span>`;
                    }
                    return `<div>${escapeHtml(data)}</div>${badges ? '<div class="mt-1">' + badges + '</div>' : ''}`;
                }
            },
            {
                data: 'unit',
                className: 'text-center',
                render: function (data, type, row) {
                    if (type !== 'display') return data || '';
                    return `<span class="font-weight-bold">${escapeHtml(data)}</span>
                            <span class="sub-val">Frac: ${formatAngka(row.frac)}</span>`;
                }
            },
            {
                data: 'avg_sales_rph',
                className: 'text-right',
                render: function (data, type, row) {
                    if (type !== 'display') return Number(data) || 0;
                    const avgCtn = (row.frac > 0 && row.unit !== 'KG') ? (row.avg_qty_bln / row.frac) : row.avg_qty_bln;
                    return `<span class="font-weight-bold text-white">${formatAngka(data, 0)}</span>
                            <span class="sub-val">${formatAngka(avgCtn, 1)} ${escapeHtml(row.unit)}/bln</span>`;
                }
            },
            {
                data: 'hrg_mm',
                className: 'text-right',
                render: function (data, type, row) {
                    if (type !== 'display') return Number(data) || 0;
                    const normalSub = (row.hrg_promo_mm > 0 && row.hrg_mm !== row.hrg_normal)
                        ? `<span class="sub-val">Normal: ${formatAngka(row.hrg_normal, 0)}</span>`
                        : '';
                    return `<span class="font-weight-bold text-white">${formatAngka(data, 0)}</span>${normalSub}`;
                }
            },
            {
                data: 'hrg_net_mm',
                className: 'text-right',
                render: function (data, type, row) {
                    if (type !== 'display') return Number(data) || 0;
                    const cbInfo = row.cb_mm > 0 ? `<span class="sub-val text-success">CB: -${formatAngka(row.cb_mm, 0)}</span>` : '';
                    return `<span class="font-weight-bold text-primary">${formatAngka(data, 0)}</span>${cbInfo}`;
                }
            },
            {
                data: null,
                className: 'text-right',
                render: function (data, type, row) {
                    const m = getRowMetrics(row);
                    if (type !== 'display') return m.dppMargin;
                    const pjkInfo = (row.is_bkp && row.unit !== 'KG')
                        ? `<span class="sub-val">BKP ${formatAngka(row.nilaippn, 0)}%</span>`
                        : `<span class="sub-val">Non-BKP</span>`;
                    return `<span>${formatAngka(m.dppMargin, 2)}</span>${pjkInfo}`;
                }
            },
            {
                data: 'acost',
                className: 'text-right',
                render: function (data, type) {
                    return type === 'display' ? formatAngka(data, 2) : (Number(data) || 0);
                }
            },
            {
                data: 'lcost',
                className: 'text-right',
                render: function (data, type) {
                    return type === 'display' ? formatAngka(data, 2) : (Number(data) || 0);
                }
            },
            {
                data: null,
                className: 'text-right',
                render: function (data, type, row) {
                    const m = getRowMetrics(row);
                    if (type !== 'display') return m.marginPctAcost;
                    return renderMarginCell(m.marginPctAcost, m.marginRpAcost);
                }
            },
            {
                data: null,
                className: 'text-right',
                render: function (data, type, row) {
                    const m = getRowMetrics(row);
                    if (type !== 'display') return m.marginPctLcost;
                    return renderMarginCell(m.marginPctLcost, m.marginRpLcost);
                }
            },
            {
                data: 'lpp_pcs',
                className: 'text-right',
                render: function (data, type) {
                    return type === 'display' ? formatAngka(data, 0) : (Number(data) || 0);
                }
            },
            {
                data: 'stock_ctn',
                className: 'text-right col-stock-ctn',
                render: function (data, type) {
                    return type === 'display' ? formatAngka(data, 0) : (Number(data) || 0);
                }
            },
            {
                data: 'rp_stock',
                className: 'text-right',
                render: function (data, type) {
                    return type === 'display' ? formatAngka(data, 0) : (Number(data) || 0);
                }
            },
            {
                data: null,
                className: 'text-center',
                render: function (data, type, row) {
                    const qty = Number(simulasiMap[row.plu]) || 0;
                    if (type !== 'display') return qty;
                    const valAttr = qty > 0 ? qty : '';
                    return `<input type="number" min="0" step="1" class="form-control form-control-sm input-simulasi-qty" data-plu="${escapeHtml(row.plu)}" value="${valAttr}" placeholder="0">`;
                }
            },
            {
                data: null,
                className: 'text-right col-est-margin-acost',
                render: function (data, type, row) {
                    const qty = Number(simulasiMap[row.plu]) || 0;
                    const m = getRowMetrics(row);
                    const est = qty * m.marginRpAcost;
                    return type === 'display' ? renderEstValCell(est, qty) : est;
                }
            },
            {
                data: null,
                className: 'text-right col-est-margin-lcost',
                render: function (data, type, row) {
                    const qty = Number(simulasiMap[row.plu]) || 0;
                    const m = getRowMetrics(row);
                    const est = qty * m.marginRpLcost;
                    return type === 'display' ? renderEstValCell(est, qty) : est;
                }
            },
            {
                data: null,
                className: 'text-right col-est-sales',
                render: function (data, type, row) {
                    const qty = Number(simulasiMap[row.plu]) || 0;
                    const m = getRowMetrics(row);
                    const estSales = qty * m.harga;
                    if (type !== 'display') return estSales;
                    if (qty <= 0) return '<span class="text-muted">-</span>';
                    return `<span class="font-weight-bold text-info">${formatAngka(estSales, 0)}</span>`;
                }
            }
        ],
        drawCallback: function () {
            // Pastikan nomor urut tetap rapi saat sorting/filtering
            const api = this.api();
            const start = api.page.info().start;
            api.column(0, { page: 'current' }).nodes().each(function (cell, i) {
                cell.innerHTML = start + i + 1;
            });
        }
    });

    // Reload API saat filter akhiran PLU berubah
    $('#filterPLU').on('change', function () {
        const suffix = $(this).val();
        table.ajax.url('estimasi_penjualan/api_get_estimasi_penjualan.php?plu_suffix=' + encodeURIComponent(suffix)).load();
    });

    // Redraw DataTables saat filter client-side berubah
    $('#filterUnit, #filterDiv, #filterDept, #filterTag, #filterOnlySimulasi').on('change', function () {
        table.draw();
    });

    // Refresh perhitungan saat basis harga berubah
    $('#simBasisHarga').on('change', function () {
        table.rows().invalidate().draw(false);
        updateKpiSummary();
    });

    // Input simulasi real-time per baris
    $('#tabelEstimasiPenjualan tbody').on('input', '.input-simulasi-qty', function () {
        const $input = $(this);
        const plu = String($input.data('plu'));
        const rawVal = parseFloat($input.val());
        const qty = (!isNaN(rawVal) && rawVal > 0) ? rawVal : 0;

        if (qty > 0) {
            simulasiMap[plu] = qty;
        } else {
            delete simulasiMap[plu];
        }

        const row = allRowsByPlu[plu];
        if (row) {
            const m = getRowMetrics(row);
            const $tr = $input.closest('tr');
            $tr.find('td.col-est-margin-acost').html(renderEstValCell(qty * m.marginRpAcost, qty));
            $tr.find('td.col-est-margin-lcost').html(renderEstValCell(qty * m.marginRpLcost, qty));
            $tr.find('td.col-est-sales').html(
                qty > 0 ? `<span class="font-weight-bold text-info">${formatAngka(qty * m.harga, 0)}</span>` : '<span class="text-muted">-</span>'
            );
        }

        updateKpiSummary();
    });

    // Auto-isi Top 20 dari Avg Qty/Bln
    $('#btnAutoFillTop').on('click', function () {
        const filteredRows = table.rows({ filter: 'applied', order: 'applied' }).data().toArray();
        if (filteredRows.length === 0) return;

        const topRows = filteredRows.slice(0, 20);
        topRows.forEach(function (r) {
            const avgUnitQty = (r.frac > 0 && r.unit !== 'KG') ? (r.avg_qty_bln / r.frac) : r.avg_qty_bln;
            const qty = Math.max(1, Math.round(avgUnitQty));
            simulasiMap[r.plu] = qty;
        });

        table.rows().invalidate().draw(false);
        updateKpiSummary();
    });

    // Reset semua simulasi
    $('#btnResetSimulasi').on('click', function () {
        simulasiMap = {};
        table.rows().invalidate().draw(false);
        updateKpiSummary();
    });

    // Export Excel (.xlsx) terformat Accounting via SimpleXLSXGen
    $('#btnExportExcel').on('click', async function () {
        const filteredRows = table.rows({ filter: 'applied', order: 'applied' }).data().toArray();
        if (filteredRows.length === 0) {
            alert('Tidak ada data untuk diexport.');
            return;
        }

        const $btn = $(this);
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Generating...');

        try {
            const basisHarga = getBasisHarga();
            const basisLabel = getBasisLabel(basisHarga);
            const filterParts = [
                'PLU=' + ($('#filterPLU option:selected').text() || 'Ujung 0'),
                'Unit=' + ($('#filterUnit').val() || 'Semua'),
                'Div=' + ($('#filterDiv').val() || 'Semua'),
                'Dept=' + ($('#filterDept').val() || 'Semua'),
                'Tag=' + ($('#filterTag').val() || 'Semua')
            ];
            if ($('#filterOnlySimulasi').is(':checked')) {
                filterParts.push('Hanya Simulasi');
            }

            const exportRows = filteredRows.map(function (r) {
                const m = getRowMetrics(r);
                const qty = Number(simulasiMap[r.plu]) || 0;
                const avgCtn = (r.frac > 0 && r.unit !== 'KG') ? (r.avg_qty_bln / r.frac) : r.avg_qty_bln;

                return {
                    div: r.div || '',
                    dept: r.dept || '',
                    plu: r.plu || '',
                    nama_barang: r.nama_barang || '',
                    unit: r.unit || '',
                    frac: r.frac,
                    status_tag: r.status_tag || '',
                    avg_sales_rph: Math.round(r.avg_sales_rph),
                    avg_qty_unit: Number(avgCtn.toFixed(2)),
                    hrg_normal: r.hrg_normal,
                    hrg_mm: r.hrg_mm,
                    cb_mm: r.cb_mm,
                    hrg_net_mm: r.hrg_net_mm,
                    is_bkp: !!r.is_bkp,
                    nilaippn: r.nilaippn || 11,
                    dpp: m.dppMargin,
                    acost: r.acost,
                    lcost: r.lcost,
                    margin_pct_acost: m.marginPctAcost,
                    margin_rp_acost: m.marginRpAcost,
                    margin_pct_lcost: m.marginPctLcost,
                    margin_rp_lcost: m.marginRpLcost,
                    lpp_pcs: r.lpp_pcs,
                    stock_ctn: r.stock_ctn,
                    rp_stock: r.rp_stock,
                    sim_qty: qty
                };
            });

            const res = await fetch('estimasi_penjualan/api_export_excel.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    basis_harga: basisHarga,
                    basis_label: basisLabel,
                    filter_info: filterParts.join(', '),
                    rows: exportRows
                })
            });

            if (!res.ok) {
                throw new Error('Gagal export Excel (HTTP ' + res.status + ')');
            }

            const blob = await res.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            const today = new Date().toISOString().slice(0, 10);
            a.href = url;
            a.download = `Monitoring_Estimasi_Penjualan_${today}.xlsx`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error', err.message || 'Gagal mengexport Excel.', 'error');
            } else {
                alert(err.message || 'Gagal mengexport Excel.');
            }
        } finally {
            $btn.prop('disabled', false).html(origHtml);
        }
    });
});
