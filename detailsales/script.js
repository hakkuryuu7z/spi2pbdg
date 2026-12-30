// ===================================================================
// === FUNGSI GLOBAL (DI LUAR DOCUMENT READY) ===
// Diletakkan di sini agar bisa dipanggil dari tombol `onclick` yang dibuat dinamis.
// ===================================================================
/**
 * Menampilkan modal rekap Sales per PB berdasarkan MR
 */

// Variable Global untuk simpan cache data pending
let globalPendingData = null;
// Variable Global untuk antrean alert modal pertama kali
let isAutoAlertActive = false;
let autoAlertQueue = [];

function queueAutoAlert(showFn) {
    if (isAutoAlertActive || $('.modal.show, .modal:visible').length > 0) {
        autoAlertQueue.push(showFn);
    } else {
        isAutoAlertActive = true;
        showFn();
    }
}


/**
 * Fungsi Fetch Data PB Pending ADT (Alert & Card)
 */
function checkPbPendingAdt() {
    $.ajax({
        url: 'detailsales/api_alert_pbpending.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                globalPendingData = response;

                // 1. Update Card Angka Total Pending
                $('#total_pb_pending_card').text(Number(response.total_pending).toLocaleString('id-ID'));

                // 2. Cek apakah Alert sudah pernah dibuka di sesi browser ini
                const alertShown = sessionStorage.getItem('alert_pb_pending_shown');

                if (!alertShown && response.total_pending > 0) {
                    // Tandai bahwa alert sudah pernah muncul
                    sessionStorage.setItem('alert_pb_pending_shown', 'true');
                    
                    // Tampilkan Modal secara otomatis pertama kali (via antrean aman)
                    queueAutoAlert(bukaModalPbPending);
                }
            }
        },
        error: function() {
            console.error("Gagal memeriksa data PB Pending ADT");
        }
    });
}

/**
 * Menampilkan Modal Detail PB Pending
 */
function bukaModalPbPending() {
    if (!globalPendingData) return;

    const data = globalPendingData;
    const ringkasanWrapper = $('#ringkasanBulanWrapper');
    const tbody = $('#bodyPbPending');

    let grandTotalBayar = 0; // Siapkan variabel total

    ringkasanWrapper.empty();
    tbody.empty();

    // Render Ringkasan Badges per Bulan
    if (data.summary.length > 0) {
        data.summary.forEach(item => {
            ringkasanWrapper.append(`
                <span class="badge badge-danger p-2 mr-2 mb-2" style="font-size: 13px;">
                    <i class="far fa-calendar-alt mr-1"></i> Bulan ${item.bulan}: <strong>${item.pb_adt} PB</strong>
                </span>
            `);
        });
    } else {
        ringkasanWrapper.html('<span class="text-success">Tidak ada PB Pending.</span>');
    }

    // Render Tabel Detail Transaksi
    if (data.detail.length > 0) {
        let html = '';
        data.detail.forEach((item, index) => {
            // Tambahkan nilai ke grand total
            grandTotalBayar += parseFloat(item.totalbayar) || 0;

            html += `
                <tr>
                    <td class="text-center">${index + 1}</td>
                    <td class="text-center">${item.obi_tglpb || '-'}</td>
                    <td class="font-weight-bold text-info">${item.obi_nopb || '-'}</td>
                    <td class="text-center">${item.obi_kdmember || '-'}</td>
                    <td class="text-center"><span class="badge badge-warning">${item.status || 'NULL'}</span></td>
                    <td>${item.obi_kdekspedisi || '-'}</td>
                    <td class="text-right font-weight-bold text-success">${formatRupiah(item.totalbayar)}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-info" onclick="lihatDetail('${item.obi_nopb}')">
                            <i class="fas fa-eye"></i> Detail
                        </button>
                    </td>
                </tr>
            `;
        });
        tbody.html(html);
    } else {
        tbody.html('<tr><td colspan="8" class="text-center text-muted">Tidak ada detail PB Pending.</td></tr>');
    }

    // Update text Grand Total di footer modal
    $('#grandTotalAdt').text(formatRupiah(grandTotalBayar));

    // Tampilkan Modal
    $('#modalPbPendingAdt').modal('show');
}


// Variable Global untuk simpan cache data pending dikirim
let globalPendingDikirimData = null;

/**
 * Fungsi Fetch Data PB Pending Dikirim
 */
function checkPbPendingDikirim() {
    $.ajax({
        url: 'detailsales/api_alert_pbpending_dikirim.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                globalPendingDikirimData = response;
                
                // Update Card Angka
                $('#total_pb_pending_dikirim_card').text(Number(response.total_pending).toLocaleString('id-ID'));
                
                // Cek alert popup sekali jalan (Optional, kalo pengen yg Dikirim juga popup otomatis di awal)
                const alertDikirimShown = sessionStorage.getItem('alert_pb_dikirim_shown');
                if (!alertDikirimShown && response.total_pending > 0) {
                    sessionStorage.setItem('alert_pb_dikirim_shown', 'true');
                    queueAutoAlert(bukaModalPbPendingDikirim);
                }
            }
        },
        error: function() {
            console.error("Gagal memeriksa data PB Pending Dikirim");
        }
    });
}

/**
 * Menampilkan Modal Detail PB Pending Dikirim
 */
function bukaModalPbPendingDikirim() {
    if (!globalPendingDikirimData) return;

    const data = globalPendingDikirimData;
    const ringkasanWrapper = $('#ringkasanBulanDikirimWrapper');
    const tbody = $('#bodyPbPendingDikirim');

    let grandTotalBayar = 0; // Siapkan variabel total

    ringkasanWrapper.empty();
    tbody.empty();

    // Render Badges
    if (data.summary.length > 0) {
        data.summary.forEach(item => {
            ringkasanWrapper.append(`
                <span class="badge badge-primary p-2 mr-2 mb-2" style="font-size: 13px;">
                    <i class="far fa-calendar-alt mr-1"></i> Bulan ${item.bulan}: <strong>${item.pb_dikirim} PB</strong>
                </span>
            `);
        });
    } else {
        ringkasanWrapper.html('<span class="text-success">Tidak ada PB Dikirim Pending.</span>');
    }

    // Render Tabel Detail
    if (data.detail.length > 0) {
        let html = '';
        data.detail.forEach((item, index) => {
            // Tambahkan nilai ke grand total
            grandTotalBayar += parseFloat(item.totalbayar) || 0;

            html += `
                <tr>
                    <td class="text-center">${index + 1}</td>
                    <td class="text-center">${item.obi_tglpb || '-'}</td>
                    <td class="font-weight-bold text-info">${item.obi_nopb || '-'}</td>
                    <td class="text-center">${item.obi_kdmember || '-'}</td>
                    <td class="text-center"><span class="badge badge-warning">${item.status || 'NULL'}</span></td>
                    <td>${item.obi_kdekspedisi || '-'}</td>
                    <td class="text-right font-weight-bold text-success">${formatRupiah(item.totalbayar)}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-info" onclick="lihatDetail('${item.obi_nopb}')">
                            <i class="fas fa-eye"></i> Detail
                        </button>
                    </td>
                </tr>
            `;
        });
        tbody.html(html);
    } else {
        tbody.html('<tr><td colspan="8" class="text-center text-muted">Tidak ada detail PB Dikirim Pending.</td></tr>');
    }

    // Update text Grand Total di footer modal
    $('#grandTotalDikirim').text(formatRupiah(grandTotalBayar));

    $('#modalPbPendingDikirim').modal('show');
}

function lihatSalesPerPb() {
    let tglMulai = $('#filterTanggalMulai').val();
    let tglSelesai = $('#filterTanggalSelesai').val();
    const today = new Date().toISOString().split('T')[0];

    if (!tglMulai && !tglSelesai) {
        tglMulai = today;
        tglSelesai = today;
    }

    // Set label periode
    $('#periodeSalesPerPb').text(`Periode: ${tglMulai} s/d ${tglSelesai}`);
    
    // Tampilkan modal & loading
    $('#modalSalesPerPb').modal('show');
    $('#loadingSalesPerPb').show();
    $('#tabelDetailSalesMR').hide();
    
    const tbody = $('#bodySalesPerPb');
    const tfoot = $('#footerSalesPerPb');
    tbody.empty();
    tfoot.empty();

    $.ajax({
        url: 'detailsales/api_sales_perpb_mr.php',
        type: 'GET',
        dataType: 'json',
        data: {
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        },
        success: function(response) {
            $('#loadingSalesPerPb').hide();
            $('#tabelDetailSalesMR').show();

            if (response.status === 'success' && response.data.length > 0) {
                let html = '';
                
                // Variabel untuk Grand Total
                let gtPbAdt = 0, gtPbCod = 0, gtPbTotal = 0;
                let gtNominalAdt = 0, gtNominalCod = 0, gtNominalTotal = 0;

                response.data.forEach(item => {
                    // Penjumlahan untuk Grand Total
                    gtPbAdt += parseInt(item.jml_pb_adt);
                    gtPbCod += parseInt(item.jml_pb_cod);
                    gtPbTotal += parseInt(item.total_pb);
                    gtNominalAdt += parseFloat(item.total_bayar_adt);
                    gtNominalCod += parseFloat(item.total_bayar_cod);
                    gtNominalTotal += parseFloat(item.total_bayar_keseluruhan);

                    // Hapus class bg-light, ganti highlight ke text-warning, ubah border ke border-secondary
                    html += `
                        <tr>
                            <td class="font-weight-bold text-center border-secondary">${item.cus_pic_member}</td>
                            <td class="text-right border-secondary">${Number(item.jml_pb_adt).toLocaleString('id-ID')}</td>
                            <td class="text-right border-secondary">${Number(item.jml_pb_cod).toLocaleString('id-ID')}</td>
                            <td class="text-right font-weight-bold border-secondary text-warning">${Number(item.total_pb).toLocaleString('id-ID')}</td>
                            <td class="text-right text-success border-secondary">${formatRupiah(item.total_bayar_adt)}</td>
                            <td class="text-right text-info border-secondary">${formatRupiah(item.total_bayar_cod)}</td>
                            <td class="text-right font-weight-bold border-secondary text-warning">${formatRupiah(item.total_bayar_keseluruhan)}</td>
                        </tr>
                    `;
                });

                // Render Data
                tbody.html(html);

                // Render Grand Total di Footer (Teks putih biar kebaca, highlight total tetep kuning)
                tfoot.html(`
                    <tr class="text-right text-white">
                        <td class="text-center text-uppercase border-secondary">Grand Total</td>
                        <td class="border-secondary">${gtPbAdt.toLocaleString('id-ID')}</td>
                        <td class="border-secondary">${gtPbCod.toLocaleString('id-ID')}</td>
                        <td class="border-secondary font-weight-bold text-warning">${gtPbTotal.toLocaleString('id-ID')}</td>
                        <td class="text-success border-secondary">${formatRupiah(gtNominalAdt)}</td>
                        <td class="text-info border-secondary">${formatRupiah(gtNominalCod)}</td>
                        <td class="border-secondary font-weight-bold text-warning">${formatRupiah(gtNominalTotal)}</td>
                    </tr>
                `);

            } else {
                tbody.html(`<tr><td colspan="7" class="text-center text-muted">Tidak ada data rekap MR pada periode ini.</td></tr>`);
            }
        },
        error: function() {
            $('#loadingSalesPerPb').hide();
            $('#tabelDetailSalesMR').show();
            tbody.html(`<tr><td colspan="7" class="text-center text-danger">Gagal mengambil data dari server.</td></tr>`);
        }
    });
}

/**
 * Helper badge status transaksi
 */
function getStatusBadge(status) {
    const s = String(status || '').toUpperCase();
    if (s.includes('SELESAI')) return '<span class="badge badge-success px-2 py-1">' + (status || 'SELESAI') + '</span>';
    if (s.includes('BATAL')) return '<span class="badge badge-secondary px-2 py-1">' + (status || 'BATAL') + '</span>';
    if (s.includes('STRUK')) return '<span class="badge badge-info px-2 py-1">' + (status || 'SIAP STRUK') + '</span>';
    if (s.includes('BAYAR')) return '<span class="badge badge-danger px-2 py-1">' + (status || 'KONFIRMASI BAYAR') + '</span>';
    if (s.includes('PACKING')) return '<span class="badge badge-warning text-dark px-2 py-1">' + (status || 'SIAP PACKING') + '</span>';
    if (s.includes('PICKING')) return '<span class="badge badge-primary px-2 py-1">' + (status || 'SIAP PICKING') + '</span>';
    if (s.includes('SEND')) return '<span class="badge badge-info px-2 py-1">' + (status || 'SIAP SEND HH') + '</span>';
    return '<span class="badge badge-light px-2 py-1">' + (status || '-') + '</span>';
}

// Variables Global untuk Modal PB ADT, PB Kirim, dan PB Ongkir
let globalPbAdtModalData = [];
let globalPbKirimModalData = [];
let globalPbOngkirModalData = [];
let globalPbPotOngkirModalData = [];

/**
 * Menampilkan Modal Daftar PB ADT
 */
function bukaModalPbAdt() {
    let tglMulai = $('#filterTanggalMulai').val();
    let tglSelesai = $('#filterTanggalSelesai').val();
    const today = new Date().toISOString().split('T')[0];

    if (!tglMulai && !tglSelesai) {
        tglMulai = today;
        tglSelesai = today;
    } else if (!tglMulai) {
        tglMulai = tglSelesai;
    } else if (!tglSelesai) {
        tglSelesai = tglMulai;
    }

    $('#periodePbAdtModal').text(`Periode: ${tglMulai} s/d ${tglSelesai}`);
    $('#searchPbAdtModal').val('');
    $('#modalPbAdtList').modal('show');
    $('#loadingPbAdtModal').show();
    $('#tabelPbAdtModal').hide();

    $.ajax({
        url: 'detailsales/api_get_pb_adt_list.php',
        type: 'GET',
        dataType: 'json',
        data: {
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        },
        success: function(response) {
            $('#loadingPbAdtModal').hide();
            $('#tabelPbAdtModal').show();

            globalPbAdtModalData = (response.status === 'success' && response.data) ? response.data : [];
            renderTablePbAdtModal(globalPbAdtModalData);
        },
        error: function() {
            $('#loadingPbAdtModal').hide();
            $('#tabelPbAdtModal').show();
            $('#bodyPbAdtModal').html('<tr><td colspan="9" class="text-center text-danger">Gagal memuat data PB ADT.</td></tr>');
            $('#summaryCountPbAdt').text('0 PB');
            $('#grandTotalPbAdt').text('Rp 0');
        }
    });
}

function renderTablePbAdtModal(dataList) {
    const tbody = $('#bodyPbAdtModal');
    tbody.empty();

    if (!dataList || dataList.length === 0) {
        tbody.html('<tr><td colspan="9" class="text-center text-muted py-3">Tidak ada data PB ADT pada periode ini.</td></tr>');
        $('#summaryCountPbAdt').text('0 PB');
        $('#grandTotalPbAdt').text('Rp 0');
        return;
    }

    let html = '';
    let grandTotalBayar = 0;

    dataList.forEach((item, index) => {
        const totalBayar = parseFloat(item.totalbayar) || 0;
        grandTotalBayar += totalBayar;

        html += `
            <tr>
                <td class="text-center align-middle">${index + 1}</td>
                <td class="text-center align-middle">${item.tgl_pb || '-'}</td>
                <td class="font-weight-bold text-info align-middle">${item.obi_nopb || '-'}</td>
                <td class="text-center align-middle">${item.obi_notrans || '-'}</td>
                <td class="text-center align-middle">${item.obi_kdmember || '-'}</td>
                <td class="align-middle">${item.cus_namamember || '-'}</td>
                <td class="text-center align-middle">${getStatusBadge(item.status)}</td>
                <td class="text-right font-weight-bold text-success align-middle">${formatRupiah(totalBayar)}</td>
                <td class="text-center align-middle">
                    <button class="btn btn-sm btn-outline-info" onclick="lihatDetail('${item.obi_nopb}')">
                        <i class="fas fa-eye"></i> Detail
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.html(html);
    $('#summaryCountPbAdt').text(dataList.length + ' PB');
    $('#grandTotalPbAdt').text(formatRupiah(grandTotalBayar));
}

/**
 * Menampilkan Modal Daftar PB Kirim (Non-ADT)
 */
function bukaModalPbKirim() {
    let tglMulai = $('#filterTanggalMulai').val();
    let tglSelesai = $('#filterTanggalSelesai').val();
    const today = new Date().toISOString().split('T')[0];

    if (!tglMulai && !tglSelesai) {
        tglMulai = today;
        tglSelesai = today;
    } else if (!tglMulai) {
        tglMulai = tglSelesai;
    } else if (!tglSelesai) {
        tglSelesai = tglMulai;
    }

    $('#periodePbKirimModal').text(`Periode: ${tglMulai} s/d ${tglSelesai}`);
    $('#searchPbKirimModal').val('');
    $('#modalPbKirimList').modal('show');
    $('#loadingPbKirimModal').show();
    $('#tabelPbKirimModal').hide();

    $.ajax({
        url: 'detailsales/api_get_pb_kirim_list.php',
        type: 'GET',
        dataType: 'json',
        data: {
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        },
        success: function(response) {
            $('#loadingPbKirimModal').hide();
            $('#tabelPbKirimModal').show();

            globalPbKirimModalData = (response.status === 'success' && response.data) ? response.data : [];
            renderTablePbKirimModal(globalPbKirimModalData);
        },
        error: function() {
            $('#loadingPbKirimModal').hide();
            $('#tabelPbKirimModal').show();
            $('#bodyPbKirimModal').html('<tr><td colspan="11" class="text-center text-danger">Gagal memuat data PB Kirim.</td></tr>');
            $('#summaryCountPbKirim').text('0 PB');
            $('#grandTotalPbKirim').text('Rp 0');
        }
    });
}

function renderTablePbKirimModal(dataList) {
    const tbody = $('#bodyPbKirimModal');
    tbody.empty();

    if (!dataList || dataList.length === 0) {
        tbody.html('<tr><td colspan="11" class="text-center text-muted py-3">Tidak ada data PB Kirim pada periode ini.</td></tr>');
        $('#summaryCountPbKirim').text('0 PB');
        $('#grandTotalPbKirim').text('Rp 0');
        return;
    }

    let html = '';
    let grandTotalBayar = 0;

    dataList.forEach((item, index) => {
        const totalBayar = parseFloat(item.totalbayar) || 0;
        const ongkir = parseFloat(item.ongkir) || 0;
        grandTotalBayar += totalBayar;

        html += `
            <tr>
                <td class="text-center align-middle">${index + 1}</td>
                <td class="text-center align-middle">${item.tgl_pb || '-'}</td>
                <td class="font-weight-bold text-info align-middle">${item.obi_nopb || '-'}</td>
                <td class="text-center align-middle">${item.obi_notrans || '-'}</td>
                <td class="text-center align-middle">${item.obi_kdmember || '-'}</td>
                <td class="align-middle">${item.cus_namamember || '-'}</td>
                <td class="align-middle"><small class="text-light">${item.obi_kdekspedisi || '-'}</small></td>
                <td class="text-center align-middle">${getStatusBadge(item.status)}</td>
                <td class="text-right font-weight-bold text-warning align-middle">${formatRupiah(ongkir)}</td>
                <td class="text-right font-weight-bold text-success align-middle">${formatRupiah(totalBayar)}</td>
                <td class="text-center align-middle">
                    <button class="btn btn-sm btn-outline-info" onclick="lihatDetail('${item.obi_nopb}')">
                        <i class="fas fa-eye"></i> Detail
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.html(html);
    $('#summaryCountPbKirim').text(dataList.length + ' PB');
    $('#grandTotalPbKirim').text(formatRupiah(grandTotalBayar));
}

/**
 * Menampilkan Modal Daftar PB Ongkir > 0
 */
function bukaModalPbOngkir() {
    let tglMulai = $('#filterTanggalMulai').val();
    let tglSelesai = $('#filterTanggalSelesai').val();
    const today = new Date().toISOString().split('T')[0];

    if (!tglMulai && !tglSelesai) {
        tglMulai = today;
        tglSelesai = today;
    } else if (!tglMulai) {
        tglMulai = tglSelesai;
    } else if (!tglSelesai) {
        tglSelesai = tglMulai;
    }

    $('#periodePbOngkirModal').text(`Periode: ${tglMulai} s/d ${tglSelesai}`);
    $('#searchPbOngkirModal').val('');
    $('#modalPbOngkirList').modal('show');
    $('#loadingPbOngkirModal').show();
    $('#tabelPbOngkirModal').hide();

    $.ajax({
        url: 'detailsales/api_get_pb_ongkir_list.php',
        type: 'GET',
        dataType: 'json',
        data: {
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        },
        success: function(response) {
            $('#loadingPbOngkirModal').hide();
            $('#tabelPbOngkirModal').show();

            globalPbOngkirModalData = (response.status === 'success' && response.data) ? response.data : [];
            renderTablePbOngkirModal(globalPbOngkirModalData);
        },
        error: function() {
            $('#loadingPbOngkirModal').hide();
            $('#tabelPbOngkirModal').show();
            $('#bodyPbOngkirModal').html('<tr><td colspan="11" class="text-center text-danger">Gagal memuat data PB Ongkir.</td></tr>');
            $('#summaryCountPbOngkir').text('0 PB');
            $('#summaryNominalOngkir').text('Rp 0');
            $('#grandTotalPbOngkir').text('Rp 0');
        }
    });
}

function renderTablePbOngkirModal(dataList) {
    const tbody = $('#bodyPbOngkirModal');
    tbody.empty();

    if (!dataList || dataList.length === 0) {
        tbody.html('<tr><td colspan="11" class="text-center text-muted py-3">Tidak ada data PB dengan Ongkir > 0 pada periode ini.</td></tr>');
        $('#summaryCountPbOngkir').text('0 PB');
        $('#summaryNominalOngkir').text('Rp 0');
        $('#grandTotalPbOngkir').text('Rp 0');
        return;
    }

    let html = '';
    let grandTotalBayar = 0;
    let grandTotalOngkir = 0;

    dataList.forEach((item, index) => {
        const totalBayar = parseFloat(item.totalbayar) || 0;
        const ongkir = parseFloat(item.ongkir) || 0;
        grandTotalBayar += totalBayar;
        grandTotalOngkir += ongkir;

        html += `
            <tr>
                <td class="text-center align-middle">${index + 1}</td>
                <td class="text-center align-middle">${item.tgl_pb || '-'}</td>
                <td class="font-weight-bold text-info align-middle">${item.obi_nopb || '-'}</td>
                <td class="text-center align-middle">${item.obi_notrans || '-'}</td>
                <td class="text-center align-middle">${item.obi_kdmember || '-'}</td>
                <td class="align-middle">${item.cus_namamember || '-'}</td>
                <td class="align-middle"><small class="text-light">${item.obi_kdekspedisi || '-'}</small></td>
                <td class="text-center align-middle">${getStatusBadge(item.status)}</td>
                <td class="text-right font-weight-bold text-danger align-middle">${formatRupiah(ongkir)}</td>
                <td class="text-right font-weight-bold text-success align-middle">${formatRupiah(totalBayar)}</td>
                <td class="text-center align-middle">
                    <button class="btn btn-sm btn-outline-info" onclick="lihatDetail('${item.obi_nopb}')">
                        <i class="fas fa-eye"></i> Detail
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.html(html);
    $('#summaryCountPbOngkir').text(dataList.length + ' PB');
    $('#summaryNominalOngkir').text(formatRupiah(grandTotalOngkir));
    $('#grandTotalPbOngkir').text(formatRupiah(grandTotalBayar));
}

/**
 * Menampilkan Modal Daftar PB Potongan Ongkir
 */
function bukaModalPbPotOngkir() {
    let tglMulai = $('#filterTanggalMulai').val();
    let tglSelesai = $('#filterTanggalSelesai').val();
    const today = new Date().toISOString().split('T')[0];

    if (!tglMulai && !tglSelesai) {
        tglMulai = today;
        tglSelesai = today;
    } else if (!tglMulai) {
        tglMulai = tglSelesai;
    } else if (!tglSelesai) {
        tglSelesai = tglMulai;
    }

    $('#periodePbPotOngkirModal').text(`Periode: ${tglMulai} s/d ${tglSelesai}`);
    $('#searchPbPotOngkirModal').val('');
    $('#modalPbPotOngkirList').modal('show');
    $('#loadingPbPotOngkirModal').show();
    $('#tabelPbPotOngkirModal').hide();

    $.ajax({
        url: 'detailsales/api_get_pb_pot_ongkir_list.php',
        type: 'GET',
        dataType: 'json',
        data: {
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        },
        success: function(response) {
            $('#loadingPbPotOngkirModal').hide();
            $('#tabelPbPotOngkirModal').show();

            globalPbPotOngkirModalData = (response.status === 'success' && response.data) ? response.data : [];
            renderTablePbPotOngkirModal(globalPbPotOngkirModalData);
        },
        error: function() {
            $('#loadingPbPotOngkirModal').hide();
            $('#tabelPbPotOngkirModal').show();
            $('#bodyPbPotOngkirModal').html('<tr><td colspan="12" class="text-center text-danger">Gagal memuat data PB Potongan Ongkir.</td></tr>');
            $('#summaryCountPbPotOngkir').text('0 PB');
            $('#summaryNominalPotOngkir').text('Rp 0');
            $('#grandTotalPbPotOngkir').text('Rp 0');
        }
    });
}

function renderTablePbPotOngkirModal(dataList) {
    const tbody = $('#bodyPbPotOngkirModal');
    tbody.empty();

    if (!dataList || dataList.length === 0) {
        tbody.html('<tr><td colspan="12" class="text-center text-muted py-3">Tidak ada data PB dengan Potongan Ongkir pada periode ini.</td></tr>');
        $('#summaryCountPbPotOngkir').text('0 PB');
        $('#summaryNominalPotOngkir').text('Rp 0');
        $('#grandTotalPbPotOngkir').text('Rp 0');
        return;
    }

    let html = '';
    let grandTotalBayar = 0;
    let grandTotalPotOngkir = 0;

    dataList.forEach((item, index) => {
        const totalBayar = parseFloat(item.totalbayar) || 0;
        const potOngkir = parseFloat(item.pot_ongkir) || 0;
        const ongkir = parseFloat(item.ongkir) || 0;
        grandTotalBayar += totalBayar;
        grandTotalPotOngkir += potOngkir;

        html += `
            <tr>
                <td class="text-center align-middle">${index + 1}</td>
                <td class="text-center align-middle">${item.tgl_pb || '-'}</td>
                <td class="font-weight-bold text-info align-middle">${item.obi_nopb || '-'}</td>
                <td class="text-center align-middle">${item.obi_notrans || '-'}</td>
                <td class="text-center align-middle">${item.obi_kdmember || '-'}</td>
                <td class="align-middle">${item.cus_namamember || '-'}</td>
                <td class="align-middle"><small class="text-light">${item.obi_kdekspedisi || '-'}</small></td>
                <td class="text-center align-middle">${getStatusBadge(item.status)}</td>
                <td class="text-right font-weight-bold text-success align-middle">${formatRupiah(potOngkir)}</td>
                <td class="text-right font-weight-bold text-danger align-middle">${formatRupiah(ongkir)}</td>
                <td class="text-right font-weight-bold text-info align-middle">${formatRupiah(totalBayar)}</td>
                <td class="text-center align-middle">
                    <button class="btn btn-sm btn-outline-info" onclick="lihatDetail('${item.obi_nopb}')">
                        <i class="fas fa-eye"></i> Detail
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.html(html);
    $('#summaryCountPbPotOngkir').text(dataList.length + ' PB');
    $('#summaryNominalPotOngkir').text(formatRupiah(grandTotalPotOngkir));
    $('#grandTotalPbPotOngkir').text(formatRupiah(grandTotalBayar));
}

// Bind to window to guarantee availability
window.bukaModalPbAdt = bukaModalPbAdt;
window.bukaModalPbKirim = bukaModalPbKirim;
window.bukaModalPbOngkir = bukaModalPbOngkir;
window.renderTablePbAdtModal = renderTablePbAdtModal;
window.renderTablePbKirimModal = renderTablePbKirimModal;
window.renderTablePbOngkirModal = renderTablePbOngkirModal;
window.bukaModalPbPotOngkir = bukaModalPbPotOngkir;
window.renderTablePbPotOngkirModal = renderTablePbPotOngkirModal;
window.exportRekapDanDetailPb = exportRekapDanDetailPb;

/**
 * Export Rekapan PB & Detail PB ke File Excel (.xlsx) dengan 2 Sheet:
 * Sheet 1: Rekapan PB (PB Masuk, Transaksi Batal, PB ADT, PB Kirim, Rupiah masing-masing)
 * Sheet 2: Detail PB (No, Tanggal PB, No PB, No Trans, Kode Member, Nama Member, Tipe, Ekspedisi, Status, Ongkir, Total Rupiah)
 */
function exportRekapDanDetailPb() {
    let tglMulai = $('#filterTanggalMulai').val();
    let tglSelesai = $('#filterTanggalSelesai').val();
    const today = new Date().toISOString().split('T')[0];

    if (!tglMulai && !tglSelesai) {
        tglMulai = today;
        tglSelesai = today;
    } else if (!tglMulai) {
        tglMulai = tglSelesai;
    } else if (!tglSelesai) {
        tglSelesai = tglMulai;
    }

    const exportBtns = $('#btnExportXlsx, .btn-export-pb');
    const originalTexts = [];
    exportBtns.each(function() {
        originalTexts.push($(this).html());
    });
    exportBtns.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyiapkan...');

    const downloadUrl = `detailsales/api_export_pb.php?action=download&tanggal_mulai=${encodeURIComponent(tglMulai)}&tanggal_selesai=${encodeURIComponent(tglSelesai)}`;

    // Trigger download langsung ke browser via iframe tersembunyi agar halaman tetap stabil
    const iframe = document.createElement('iframe');
    iframe.style.display = 'none';
    iframe.src = downloadUrl;
    document.body.appendChild(iframe);

    setTimeout(() => {
        exportBtns.each(function(i) {
            $(this).prop('disabled', false).html(originalTexts[i]);
        });
        setTimeout(() => {
            if (iframe.parentNode) {
                document.body.removeChild(iframe);
            }
        }, 5000);
    }, 1500);
}

/**
 * */
function exportTableToExcel(tableID, filename = '') {
    // 1. Ambil element tabel berdasarkan ID
    const tableSelect = document.getElementById(tableID);
    
    // 2. Konversi tabel HTML menjadi objek workbook dari SheetJS
    // { raw: false } memastikan format angka/rupiah tetap terbaca rapi di excel
    const wb = XLSX.utils.table_to_book(tableSelect, { sheet: "Rekap Sales MR", raw: false });
    
    // 3. Tentukan nama file akhir (.xlsx)
    filename = filename ? filename + '.xlsx' : 'Export_Data.xlsx';
    
    // 4. Proses generate file dan otomatis terunduh di browser
    XLSX.writeFile(wb, filename);
}
/**
 * Memformat angka menjadi format mata uang Rupiah.
 */
function formatRupiah(angka) {
    if (angka === null || isNaN(angka)) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(angka);
}

/**
 * Menampilkan modal untuk detail PB List.
 */
function lihatDetail(nomorPb) {
    const modalTitle = $('#detailPbModalLabel');
    const modalBody = $('#modalBodyContent');
    
    // Set judul dan loading
    modalTitle.text('Detail Pesanan: ' + nomorPb);
    modalBody.html('<div class="text-center p-4"><div class="spinner-border text-primary"></div></div>');
    
    // Tampilkan modal
    $('#detailPbModal').modal('show');
    
    $.ajax({
        url: 'detailsales/api_get_detail_po.php',
        type: 'GET',
        dataType: 'json',
        data: {
            nopb: nomorPb
        },
        success: function(response) {
            if (response.status === 'success' && response.data.length > 0) {
                const header = response.data[0];
                
                // Helper format jam:menit untuk visual
                let formatDateTime = (d, withSeconds = false) => {
                    let day = d.getDate().toString().padStart(2, '0');
                    let month = (d.getMonth() + 1).toString().padStart(2, '0'); // Bulan dimulai dari 0, makanya +1
                    let year = d.getFullYear();
                    let hours = d.getHours().toString().padStart(2, '0');
                    let minutes = d.getMinutes().toString().padStart(2, '0');
                    let secStr = withSeconds ? ':' + d.getSeconds().toString().padStart(2, '0') : '';
                    return `${day}-${month}-${year} ${hours}:${minutes}${secStr}`;
                };

                // ==========================================
                // --- LOGIKA HITUNG TOTAL DURASI PICKING ---
                // ==========================================
                let globalMulai = null;
                let globalSelesai = null;

                response.data.forEach(item => {
                    // Cari waktu paling awal (Mulai)
                    if (item.mulai_pick) {
                        let pickDate = new Date(item.mulai_pick.replace(' ', 'T')); // Replace spasi ke T biar support semua browser
                        if (!isNaN(pickDate.getTime()) && (!globalMulai || pickDate < globalMulai)) globalMulai = pickDate;
                    }
                    // Cari waktu paling akhir (Selesai)
                    if (item.selesai_pick) {
                        let closeDate = new Date(item.selesai_pick.replace(' ', 'T'));
                        if (!isNaN(closeDate.getTime()) && (!globalSelesai || closeDate > globalSelesai)) globalSelesai = closeDate;
                    }
                });

                let durasiText = "-";
                if (globalMulai && globalSelesai) {
                    let diffMs = Math.max(0, globalSelesai - globalMulai);
                    let diffMenit = Math.floor(diffMs / 60000); // Convert miliseconds ke menit
                    durasiText = `${diffMenit} Menit (${formatDateTime(globalMulai)} s/d ${formatDateTime(globalSelesai)})`;
                } else if (globalMulai) {
                    durasiText = "Sedang diproses..."; // Kalau ada mulai_pick tapi belum ada selesai_pick
                }
                // ==========================================

                // ==========================================
                // --- LOGIKA HITUNG TOTAL DURASI PACKING ---
                // ==========================================
                let globalMulaiPack = null;
                let globalSelesaiPack = null;

                response.data.forEach(item => {
                    let scanDt = item.obi_scan_dt || item.mulai_pack;
                    let closeScanDt = item.obi_closescan_dt || item.selesai_pack;

                    // Cari waktu scan paling awal (Mulai Packing)
                    if (scanDt && scanDt !== 'null' && typeof scanDt === 'string' && scanDt.trim() !== '') {
                        let scanDate = new Date(scanDt.replace(' ', 'T'));
                        if (!isNaN(scanDate.getTime()) && (!globalMulaiPack || scanDate < globalMulaiPack)) {
                            globalMulaiPack = scanDate;
                        }
                    }
                    // Cari waktu closescan paling akhir (Selesai Packing)
                    if (closeScanDt && closeScanDt !== 'null' && typeof closeScanDt === 'string' && closeScanDt.trim() !== '') {
                        let closeScanDate = new Date(closeScanDt.replace(' ', 'T'));
                        if (!isNaN(closeScanDate.getTime()) && (!globalSelesaiPack || closeScanDate > globalSelesaiPack)) {
                            globalSelesaiPack = closeScanDate;
                        }
                    }
                });

                let durasiPackingText = "-";
                if (globalMulaiPack && globalSelesaiPack) {
                    let diffMsPack = Math.max(0, globalSelesaiPack - globalMulaiPack);
                    let diffMenitPack = Math.floor(diffMsPack / 60000);
                    let diffDetikPack = Math.floor((diffMsPack % 60000) / 1000);
                    let durasiPackLabel = diffMenitPack > 0 ? `${diffMenitPack} Menit` : `${diffDetikPack} Detik`;
                    let useSec = diffMenitPack === 0;
                    durasiPackingText = `${durasiPackLabel} (${formatDateTime(globalMulaiPack, useSec)} s/d ${formatDateTime(globalSelesaiPack, useSec)})`;
                } else if (globalMulaiPack) {
                    durasiPackingText = "Sedang diproses...";
                } else if (globalSelesaiPack) {
                    durasiPackingText = `Selesai (${formatDateTime(globalSelesaiPack)})`;
                }
                // ==========================================
                
                // Bagian Informasi Header (Atas Tabel)
                let contentHtml = `
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>No. PB:</strong> <span>${header.nopb || 'N/A'}</span><br>
                            <strong>Kode Member:</strong> <span>${header.kodemember || 'N/A'}</span><br>
                            <strong>Nama Member:</strong> <span>${header.nama_member || 'N/A'}</span>
                        </div>
                        <div class="col-md-6 text-md-right">
                            <strong>No. Transaksi:</strong> <span>${header.notrans || 'N/A'}</span><br>
                            <strong>Tgl. Transaksi:</strong> <span>${header.tgltrans || 'N/A'}</span><br>
                            <strong>Tgl. Struk:</strong> <span>${header.tglstruk || '-'}</span><br>
                            <div class="mt-1">
                                <strong>Durasi Picking:</strong> <span class="badge px-2 py-1" style="font-size: 13px; background-color: rgba(23, 162, 184, 0.1); color: #17a2b8; border: 1px solid #17a2b8;">${durasiText}</span>
                            </div>
                            <div class="mt-1">
                                <strong>Durasi Packing:</strong> <span class="badge px-2 py-1" style="font-size: 13px; background-color: rgba(40, 167, 69, 0.1); color: #28a745; border: 1px solid #28a745;">${durasiPackingText}</span>
                            </div>
                        </div>
                    </div><hr>
                    
                    <h5><i class="fas fa-box-open"></i> Detail Barang</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="thead-dark">
                                <tr>
                                    <th width="5%">No</th> 
                                    <th>PLU</th>
                                    <th>Nama Produk</th>
                                    <th class="text-right">Qty Order</th>
                                    <th class="text-right">Qty Real</th>
                                    <th>Picker</th> 
                                </tr>
                            </thead>
                            <tbody>`;
                
                // Looping Data Barang (Kolom tabel kembali seperti semula)
                response.data.forEach((item, index) => {
                    contentHtml += `
                        <tr>
                            <td>${index + 1}</td> 
                            <td>${item.plu || 'N/A'}</td>
                            <td>${item.nama_produk || 'N/A'}</td>
                            <td class="text-right">${item.qty_order || 0}</td>
                            <td class="text-right">${item.qty_real || 0}</td>
                            <td>${item.obi_picker || '-'}</td> 
                        </tr>`;
                });

                // Bagian Footer (Total, Ongkir, dll)
                contentHtml += `</tbody></table></div><hr>
                    <div class="row mb-3 text-center">
                        <div class="col-md-4">
                            <strong>Total Order</strong>
                            <h5 class="font-weight-bold">${formatRupiah(header.ttlorder)}</h5>
                        </div>
                        <div class="col-md-4">
                            <strong>Total Real</strong>
                            <h5 class="font-weight-bold">${formatRupiah(header.realorder)}</h5>
                        </div>
                        <div class="col-md-4">
                            <strong>Total Diskon</strong>
                            <h5 class="font-weight-bold text-success">${formatRupiah(header.obi_realdiskon)}</h5>
                        </div>
                    </div><hr>`;
                
                contentHtml += `
                    <div class="row">
                        <div class="col-md-4"><strong>Tipe Bayar:</strong><br><span class="badge badge-pill badge-info">${header.tipebayar || 'N/A'}</span></div>
                        <div class="col-md-4"><strong>Ekspedisi:</strong><br><span>${header.ekspedisi || 'N/A'}</span></div>
                        <div class="col-md-4 text-md-right"><strong>Ongkir:</strong><br><h4>${formatRupiah(header.ongkir)}</h4></div>
                    </div>`;

                const qrData = response.qr_data || null;
                if (qrData && qrData.encrypted) {
                    contentHtml += `
                        <hr>
                        <div class="text-center">
                            <div class="d-flex justify-content-center align-items-center mb-3">
                                <strong class="mr-2"><i class="fas fa-qrcode mr-1"></i>QR Code:</strong>
                                <select id="qrTypeSelect" class="form-control form-control-sm" style="width: auto; max-width: 220px;">
                                    <option value="QR Serah Terima IPP" selected>QR Serah Terima IPP</option>
                                    <option value="QR BPB TMI">QR BPB TMI</option>
                                </select>
                            </div>
                            <div id="modalQrContainer" class="d-inline-block bg-white p-3 rounded shadow-sm"></div>
                            <div class="mt-2 small text-muted">
                                No. AWB: <strong class="text-light">${qrData.no_awb || '-'}</strong>
                            </div>
                        </div>`;
                }

                modalBody.html(contentHtml);

                if (qrData && qrData.encrypted && typeof QRCode !== 'undefined') {
                    const renderQr = (type) => {
                        const qrEl = document.getElementById('modalQrContainer');
                        if (!qrEl) return;
                        qrEl.innerHTML = '';
                        const encryptedText = qrData.encrypted[type] || '';
                        if (encryptedText) {
                            new QRCode(qrEl, {
                                text: encryptedText,
                                width: 240,
                                height: 240,
                                colorDark: '#000000',
                                colorLight: '#ffffff',
                                correctLevel: QRCode.CorrectLevel.M
                            });
                        }
                    };
                    renderQr('QR Serah Terima IPP');
                    $('#qrTypeSelect').on('change', function() {
                        renderQr($(this).val());
                    });
                }
            } else {
                modalBody.html('<div class="alert alert-warning">Detail data tidak ditemukan.</div>');
            }
        },
        error: function() {
            modalBody.html('<div class="alert alert-danger">Gagal mengambil data dari server.</div>');
        }
    });
}

/**
 * Menampilkan modal untuk detail PLU.
 */
function lihatDetailPlu(plu, namaProduk) {
    const modalTitle = $('#detailPluModalLabel');
    const modalBody = $('#modalBodyContentPlu');
    
    let tglMulai = $('#filterTanggalMulai').val();
    let tglSelesai = $('#filterTanggalSelesai').val();
    const today = new Date().toISOString().split('T')[0];

    if (!tglMulai && !tglSelesai) {
        tglMulai = today;
        tglSelesai = today;
    } else if (!tglMulai) {
        tglMulai = tglSelesai;
    } else if (!tglSelesai) {
        tglSelesai = tglMulai;
    }

    modalTitle.text('Detail Transaksi: ' + namaProduk + ` (PLU: ${plu})`);
    modalBody.html('<div class="text-center p-4"><div class="spinner-border text-primary"></div></div>');
    $('#detailPluModal').modal('show');
    $.ajax({
        url: 'detailsales/api_get_detail_plu.php',
        type: 'GET',
        dataType: 'json',
        data: {
            plu: plu,
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        },
        success: function(response) {
            if (response.status === 'success' && response.data.length > 0) {
                
                let contentHtml = `<div class="table-responsive"><table class="table table-sm table-bordered table-hover"><thead class="thead-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                        <th>No. PB</th>
                                        <th>Member</th>
                                        <th class="text-right">Qty Order</th>
                                        <th class="text-right">Qty Real</th>
                                    </tr>
                                  </thead><tbody>`;
                
                response.data.forEach(item => {
                    contentHtml += `<tr>
                                        <td>${item.tanggal_pb || 'N/A'}</td>
                                        <td>${item.status}</td>
                                        <td>${item.obi_nopb}</td>
                                        <td>${item.cus_namamember}</td>
                                        <td class="text-right">${item.obi_qtyorder}</td>
                                        <td class="text-right">${item.obi_qtyrealisasi}</td>
                                    </tr>`;
                });
                contentHtml += `</tbody></table></div>`;
                modalBody.html(contentHtml);
            } else {
                modalBody.html(`<div class="alert alert-warning">Tidak ada detail transaksi untuk produk ini pada rentang tanggal ${tglMulai} s/d ${tglSelesai}.</div>`);
            }
        },
        error: function() {
            modalBody.html('<div class="alert alert-danger">Gagal mengambil data dari server.</div>');
        }
    });
}


/**
 * Menampilkan modal untuk detail ADT.
 */
function lihatDetailAdt(bulan) {
    const modalTitle = $('#detailAdtModalLabel');
    const modalBody = $('#modalBodyContentAdt');
    modalTitle.text('Detail Transaksi ADT Bulan: ' + bulan);
    modalBody.html('<div class="text-center p-4"><div class="spinner-border text-primary"></div></div>');
    $('#detailAdtModal').modal('show');
    $.ajax({
        url: 'detailsales/api_get_detail_adt.php',
        type: 'GET',
        dataType: 'json',
        data: {
            bulan: bulan
        },
        success: function(response) {
            if (response.status === 'success' && response.data.length > 0) {
                let tableHtml = `<div class="table-responsive"><table class="table table-sm table-bordered table-hover"><thead class="thead-light"><tr><th>Tgl PB</th><th>No PB</th><th>Kode</th><th>Nama Member</th><th>Status</th><th class="text-right">Sales</th></tr></thead><tbody>`;
                response.data.forEach(item => {
                    tableHtml += `<tr><td>${item.tglpb}</td><td>${item.nopb}</td><td>${item.kode}</td><td>${item.nama}</td><td><span class="badge badge-success">${item.status}</span></td><td class="text-right">${formatRupiah(item.sales)}</td></tr>`;
                });
                tableHtml += `</tbody></table></div>`;
                modalBody.html(tableHtml);
            } else {
                modalBody.html('<div class="alert alert-warning">Tidak ada detail transaksi untuk bulan ini.</div>');
            }
        },
        error: function() {
            modalBody.html('<div class="alert alert-danger">Gagal mengambil data dari server.</div>');
        }
    });
}

// ======================================================================
// === SCRIPT UTAMA SETELAH HALAMAN SIAP (DOCUMENT READY) ===
// ======================================================================
$(document).ready(function() {

    // ==========================================================
    // --- FIX MODAL BERTUMPUK (MULTIPLE MODALS Z-INDEX & BACKDROP) ---
    // ==========================================================
    let modalStackCount = 0;

    $(document).on('show.bs.modal', '.modal', function () {
        const visibleModals = $('.modal.show, .modal:visible').not(this).length;
        if (visibleModals === 0) {
            modalStackCount = 0;
        }
        modalStackCount++;

        const modalZIndex = 1050 + (modalStackCount * 20);
        const backdropZIndex = modalZIndex - 5;

        this.style.setProperty('z-index', modalZIndex.toString(), 'important');

        setTimeout(() => {
            $('.modal-backdrop').not('.modal-stack').each(function() {
                this.style.setProperty('z-index', backdropZIndex.toString(), 'important');
                $(this).addClass('modal-stack');
            });
        }, 0);
    });

    $(document).on('hidden.bs.modal', '.modal', function () {
        this.style.removeProperty('z-index');
        const remaining = $('.modal.show, .modal:visible').length;
        if (remaining === 0) {
            modalStackCount = 0;
        } else {
            $('body').addClass('modal-open');
        }
    });

    // Jalankan alert berikutnya yang mengantre saat alert pertama ditutup
    $(document).on('hidden.bs.modal', '#modalPbPendingAdt, #modalPbPendingDikirim', function() {
        isAutoAlertActive = false;
        if (autoAlertQueue.length > 0) {
            const nextAlert = autoAlertQueue.shift();
            setTimeout(() => {
                isAutoAlertActive = true;
                nextAlert();
            }, 350);
        }
    });

    // --- DEKLARASI VARIABEL ---
    let allData = [],
        currentPage = 1,
        rowsPerPage = 10;
    
    let allPluData = [],
        currentPluPage = 1,
        rowsPerPluPage = 10;
    
    // --- [BARU] VARIABEL UNTUK PB LIST ADT ---
    let allPbAdtData = [],
        currentPbAdtPage = 1,
        rowsPerPbAdtPage = 10;


    // ==========================================================
    // --- 1. CONFIG CHART ADT (Ambil Di Toko) ---
    // ==========================================================
    const adtChartOptions = {
        series: [],
        chart: { type: 'bar', height: 380, toolbar: { show: false } },
        theme: { mode: 'dark' },
        plotOptions: { bar: { horizontal: false, columnWidth: '60%' } },
        dataLabels: { enabled: false },
        stroke: { show: true, width: 2, colors: ['transparent'] },
        colors: ['#008FFB', '#00E396', '#FEB019'],
        xaxis: { categories: [] },
        yaxis: [
            { title: { text: 'Jumlah' } }, 
            { 
                opposite: true, 
                title: { text: 'Rupiah (Rp)' },
                labels: {
                    formatter: function(val) {
                        if (val >= 1000000) return (val / 1000000).toFixed(1) + ' Jt';
                        return val.toLocaleString('id-ID');
                    }
                }
            }
        ],
        tooltip: {
            y: {
                formatter: function(val, { seriesIndex }) {
                    if (seriesIndex === 0 || seriesIndex === 1) {
                        return val.toLocaleString('id-ID');
                    }
                    return formatRupiah(val);
                }
            }
        },
        legend: { position: 'top', horizontalAlign: 'left' }
    };
    const adtChart = new ApexCharts(document.querySelector("#adtChartContainer"), adtChartOptions);
    adtChart.render();

    // ==========================================================
    // --- 2. CONFIG CHART PICKER (DARK ELEGANT & INTERAKTIF) ---
    // ==========================================================
    
    function showPickerDetails(pickerName) {
    const tglMulai = $('#filterTanggalMulai').val();
    const tglSelesai = $('#filterTanggalSelesai').val();
    
    $('#modalPickerName').text(pickerName);
    $('#pickerDetailModal').modal('show');
    $('#loadingPickerDetail').show();
    $('#listPickerContent').empty(); // Kosongkan container div

    $.ajax({
        url: 'detailsales/api_get_pb_by_picker.php',
        type: 'GET',
        dataType: 'json',
        data: {
            picker: pickerName,
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        },
        success: function(response) {
            $('#loadingPickerDetail').hide();
            
            if(response.status === 'success' && response.data.length > 0) {
                let html = '';
                response.data.forEach(item => {
                    // Logic Warna Badge Status
                    let badgeClass = 'badge-secondary';
                    let statusUpper = (item.status || '').toUpperCase();
                    if (statusUpper.includes('SIAP')) badgeClass = 'badge-warning';
                    if (statusUpper.includes('SELESAI')) badgeClass = 'badge-success';
                    if (statusUpper.includes('BATAL')) badgeClass = 'badge-danger';
                    if (statusUpper.includes('PACKING') || statusUpper.includes('STRUK')) badgeClass = 'badge-info';

                    // Format PB (Pecah string panjang)
                    let rawPb = item.obi_nopb || '-';
                    let splitPb = rawPb.split('/');
                    let mainPb = splitPb[0]; 
                    let subPb = splitPb.length > 1 ? '/' + splitPb.slice(1).join('/') : ''; 

                    // ==========================================
                    // --- HITUNG DURASI PICKING PER TRANSAKSI ---
                    // ==========================================
                    let durasiBadgeHtml = ''; 
                    
                    if (item.mulai_pick && item.selesai_pick) {
                        let globalMulai = new Date(item.mulai_pick.replace(' ', 'T'));
                        let globalSelesai = new Date(item.selesai_pick.replace(' ', 'T'));
                        
                        let diffMs = globalSelesai - globalMulai;
                        let diffMenit = Math.floor(diffMs / 60000); 

                        let formatDateTime = (d) => {
                            let day = d.getDate().toString().padStart(2, '0');
                            let month = (d.getMonth() + 1).toString().padStart(2, '0'); 
                            let year = d.getFullYear();
                            let hours = d.getHours().toString().padStart(2, '0');
                            let minutes = d.getMinutes().toString().padStart(2, '0');
                            return `${day}-${month}-${year} ${hours}:${minutes}`;
                        };
                        
                        let durasiText = `${diffMenit} Menit (${formatDateTime(globalMulai)} s/d ${formatDateTime(globalSelesai)})`;
                        
                        // Buat Badge transparan yang warnanya seger
                        durasiBadgeHtml = `<div class="mt-2"><span class="badge px-2 py-1" style="font-size: 11px; background-color: rgba(23, 162, 184, 0.1); color: #17a2b8; border: 1px solid #17a2b8;">
                            <i class="far fa-clock mr-1"></i> ${durasiText}
                        </span></div>`;
                    } else if (item.mulai_pick) {
                        durasiBadgeHtml = `<div class="mt-2"><span class="badge px-2 py-1 text-muted" style="font-size: 11px; border: 1px dashed #6c757d;">Sedang diproses...</span></div>`;
                    }
                    // ==========================================

                    // --- RENDER HTML RESPONSIF (BOOTSTRAP GRID) ---
                    html += `
                    <div class="transaction-item p-3 mb-3">
                        <div class="row align-items-center">
                            
                            <div class="col-12 col-md-4 mb-2 mb-md-0">
                                <div class="d-flex align-items-center">
                                    <div class="mr-3 d-md-none"> <i class="fas fa-store text-muted"></i>
                                    </div>
                                    <div>
                                        <div class="text-label-small">Member</div>
                                        <div class="member-name-lg">${item.cus_namamember || 'NON MEMBER'}</div>
                                        <small class="text-muted">${item.obi_kdmember || '-'}</small>
                                    </div>
                                </div>
                            </div>

                            <div class="col-8 col-md-4">
                                <div class="text-label-small">No. Transaksi</div>
                                <div class="pb-main-text">${mainPb}</div>
                                <div class="text-muted small text-truncate" style="max-width: 150px;">${subPb}</div>
                            </div>

                            <div class="col-4 col-md-4 text-right d-flex flex-column align-items-end justify-content-center">
                                <div>
                                    <span class="badge ${badgeClass} mb-2 d-inline-block">${item.status}</span>
                                    <button class="btn btn-sm btn-outline-info rounded-circle ml-2" onclick="lihatDetail('${item.obi_nopb}')" style="width: 32px; height: 32px; padding: 0; line-height: 30px;">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
                                <!-- TAMPILIN BADGE WAKTU DI BAWAH STATUS -->
                                ${durasiBadgeHtml}
                            </div>

                        </div>
                    </div>
                    `;
                });
                $('#listPickerContent').html(html);
            } else {
                $('#listPickerContent').html(`
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-ghost fa-3x mb-3 opacity-50"></i>
                        <p>Tidak ada data ditemukan.</p>
                    </div>
                `);
            }
        },
        error: function() {
            $('#loadingPickerDetail').hide();
            $('#listPickerContent').html('<div class="alert alert-danger">Gagal memuat data.</div>');
        }
    });
}

// ==========================================================
    // --- 3. CONFIG CHART ITEM/LINES (UPDATE) ---
    // ==========================================================
    const itemChartOptions = {
        series: [{
            name: 'Total Lines',
            data: []
        }],
        chart: {
            type: 'bar',
            height: 350,
            fontFamily: 'Segoe UI, sans-serif',
            background: 'transparent',
            toolbar: { show: false },
            animations: { enabled: true }
        },
        theme: { mode: 'dark' },
        plotOptions: {
            bar: {
                borderRadius: 4,
                columnWidth: '45%',
                distributed: true, 
                dataLabels: { position: 'top' }
            }
        },
        dataLabels: {
            enabled: true,
            offsetY: -20,
            style: {
                fontSize: '12px',
                colors: ["#fff"],
                fontWeight: 600
            },
            background: { enabled: false }
        },
        xaxis: {
            categories: [],
            labels: {
                style: { fontSize: '12px', colors: '#ced4da' },
                rotate: -45
            },
            axisBorder: { show: false },
            axisTicks: { show: false }
        },
        yaxis: {
            labels: {
                style: { colors: '#ced4da' },
                formatter: function (val) { return val.toFixed(0); } // Angka bulat (karena item gak mungkin desimal)
            }
        },
        grid: {
            borderColor: '#6c757d',
            strokeDashArray: 4,
            opacity: 0.2
        },
        colors: ['#FF9F43', '#EE5A24', '#B33771', '#6D214F', '#1B1464'], // Warna tema oranye/hangat
        tooltip: {
            theme: 'dark',
            y: {
                formatter: function (val) { return val + " Item/Line"; } // Label Tooltip
            }
        },
        legend: { show: false }
    };

    // Render Chart Item
    const itemChart = new ApexCharts(document.querySelector("#pickerItemChartContainer"), itemChartOptions);
    itemChart.render();

    const pickerChartOptions = {
        series: [{
            name: 'Jumlah PB',
            data: []
        }],
        chart: {
            type: 'bar',
            height: 350,
            fontFamily: 'Segoe UI, Roboto, Helvetica, Arial, sans-serif',
            background: 'transparent',
            toolbar: { show: false },
            events: {
                // --- EVENT KLIK ---
                dataPointSelection: function(event, chartContext, config) {
                    // Ambil nama picker dari index data yang diklik
                    const dataIndex = config.dataPointIndex;
                    const pickerName = config.w.globals.labels[dataIndex];
                    showPickerDetails(pickerName);
                }
            }
        },
        theme: {
            mode: 'dark'
        },
        plotOptions: {
            bar: {
                borderRadius: 4,
                columnWidth: '40%', // Tidak terlalu gemuk
                distributed: true,  // Agar warna bisa variasi (opsional) atau matikan jadi false biar 1 warna
                dataLabels: {
                    position: 'top', // Angka di atas
                }
            }
        },
        dataLabels: {
            enabled: true,
            offsetY: -20,
            style: {
                fontSize: '14px',
                colors: ["#fff"], // Putih bersih
                fontFamily: 'Segoe UI',
                fontWeight: 600
            },
            background: {
                enabled: false // Hilangkan kotak background biar gak lebay
            }
        },
        xaxis: {
            categories: [],
            labels: {
                style: {
                    fontSize: '12px',
                    fontWeight: 500,
                    colors: '#ced4da' // Abu terang
                },
                rotate: -45
            },
            axisBorder: { show: false },
            axisTicks: { show: false }
        },
        yaxis: {
            labels: {
                style: { colors: '#ced4da' },
                formatter: function (val) { return val.toFixed(0); }
            }
        },
        grid: {
            borderColor: '#6c757d',
            strokeDashArray: 4,
            opacity: 0.2 // Grid samar
        },
        // Warna Chart: Gradient Biru ke Hijau (Modern & Professional)
        // Atau gunakan satu warna solid jika ingin sangat simpel
        colors: ['#008FFB', '#00E396', '#FEB019', '#FF4560', '#775DD0'], 
        fill: {
            opacity: 1
        },
        tooltip: {
            theme: 'dark',
            y: {
                formatter: function (val) { return val + " PB"; }
            }
        },
        legend: { show: false } // Sembunyikan legend
    };

    // Render Chart
    const pickerChart = new ApexCharts(document.querySelector("#pickerChartContainer"), pickerChartOptions);
    pickerChart.render();

    // --- Event Listener Filter Status ---
    $('.status-filter-card').not('#reset-filter-card').on('click', function() {
        $('.status-filter-card .card').removeClass('active-card');
        $(this).find('.card').addClass('active-card');
        const statusText = $(this).find('.ds-status-label, .text-muted').first().text().trim();
        const statusFilter = statusText.toUpperCase();
        $('#searchInputPb').val(statusFilter);
        currentPage = 1;
        displayData();
        $('html, body').animate({
            scrollTop: $("#tabel-pb").offset().top - 200
        }, 500);
    });

    $('#reset-filter-card').on('click', function() {
        $('.status-filter-card .card').removeClass('active-card');
        $(this).find('.card').addClass('active-card');
        $('#searchInputPb').val('');
        currentPage = 1;
        displayData();
        $('html, body').animate({
            scrollTop: $("#tabel-pb").offset().top - 200
        }, 300);
    });

    // --- FUNGSI-FUNGSI UPDATE UI ---
    
    // --- FUNGSI FETCH DATA (UPDATE VARIABLE) ---
    function fetchPickerItemData(tglMulai, tglSelesai) { 
        $.ajax({
            url: 'detailsales/api_perbandingan_picker_item.php', 
            type: 'GET',
            dataType: 'json',
            data: { 
                tanggal_mulai: tglMulai,
                tanggal_selesai: tglSelesai
            },
            success: function(response) {
                if (response.status === 'success' && response.data.length > 0) {
                    
                    const pickerNames = response.data.map(item => item.obi_picker);
                    // Ambil 'total_item' dari API (bukan total_qty lagi)
                    const pickerItems = response.data.map(item => parseInt(item.total_item)); 

                    // Update Chart
                    itemChart.updateOptions({
                        xaxis: { categories: pickerNames }
                    });
                    itemChart.updateSeries([{
                        name: 'Total Item',
                        data: pickerItems
                    }]);

                } else {
                    itemChart.updateSeries([{ data: [] }]);
                    itemChart.updateOptions({ xaxis: { categories: [] } });
                }
            },
            error: function() {
                console.error("Gagal memuat data item picker.");
            }
        });
    }

    function updateTotalCards(tglMulai, tglSelesai) {
        const poCardTitle = $('#po-card-title');
        const today = new Date().toISOString().split('T')[0];

        if (tglMulai === tglSelesai) {
            if (tglMulai === today) {
                poCardTitle.text('PO Hari ini');
            } else {
                const formattedDate = tglMulai.split('-').reverse().join('/');
                poCardTitle.text('PO Tgl: ' + formattedDate);
            }
        } else {
            poCardTitle.text('Total PO');
        }

        $.getJSON('detailsales/api_get_sales.php', {
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        }, function(response) {
            $('#sales').text(response.sales || 'Rp 0');
        }).fail(() => $('#sales').text('Error'));

        $.getJSON('detailsales/api_get_sales_perpb.php', {
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        }, function(response) {
            if (response.status === 'success') {
                // Gunakan fungsi formatRupiah yang sudah ada di script.js
                $('#sales_perpb').text(formatRupiah(response.sales_perpb));
            } else {
                $('#sales_perpb').text('Rp 0');
            }
        }).fail(() => $('#sales_perpb').text('Error'));
        
        $.getJSON('detailsales/api_get_stats.php', {
            tanggal_mulai: tglMulai,
            tanggal_selesai: tglSelesai
        }, function(response) {
            if (response.stats) {
                $('#countpo').text(response.stats.total_po || '0');
                $('#totalmember').text(response.stats.totalmember || '0');
                $('#totalmemberdouble').text(response.stats.doublemember || '0');
                $('#total_pb_adt_card').text(Number(response.stats.total_pb_adt || 0).toLocaleString('id-ID'));
                $('#total_pb_kirim_card').text(Number(response.stats.total_pb_kirim || 0).toLocaleString('id-ID'));
                $('#total_pb_ongkir_card').text(Number(response.stats.total_pb_ongkir || 0).toLocaleString('id-ID'));
                $('#total_nominal_pot_ongkir_card').text(formatRupiah(response.stats.total_nominal_pot_ongkir || 0));
                $('#total_pb_pot_ongkir_card').text(Number(response.stats.total_pb_pot_ongkir || 0).toLocaleString('id-ID'));
            }
            if (response.status_counts) {
                const statusMap = {
                    'SIAP SEND HANDHELD': '#totalsendhh',
                    'SIAP PICKING': '#totalpicking',
                    'SIAP PACKING': '#totalpacking',
                    'SIAP DRAFT STRUK': '#totaldsp',
                    'KONFIRMASI PEMBAYARAN': '#totalkonfirmasipembayaran',
                    'SIAP STRUK': '#totalstruk',
                    'SELESAI': '#totalselesai',
                    'BATAL': '#totalbatal'
                };
                Object.values(statusMap).forEach(id => $(id).text('0'));
                response.status_counts.forEach(item => {
                    if (statusMap[item.status]) $(statusMap[item.status]).text(item.kemunculan);
                });
            }
        }).fail(() => console.error("Gagal mengambil data statistik gabungan."));
    }

    function fetchData(tglMulai, tglSelesai) {
        $.ajax({
            url: 'detailsales/api_table_pb_hari_ini.php',
            type: 'GET',
            dataType: 'json',
            data: {
                tanggal_mulai: tglMulai,
                tanggal_selesai: tglSelesai
            },
            success: function(response) {
                allData = (response.status === 'success' && response.data) ? response.data : [];
                displayData();
            },
            error: function() {
                $('#tabel-pb tbody').html('<tr><td colspan="7" class="text-center">Gagal memuat data.</td></tr>');
            }
        });
    }

   // --- FUNGSI BARU: Fetch Picker Data (Support Range Date) ---
    function fetchPickerData(tglMulai, tglSelesai) {
        $.ajax({
            url: 'detailsales/api_perbandingan_picker.php',
            type: 'GET',
            dataType: 'json',
            // --- PERUBAHAN PARAMETER DI SINI ---
            data: { 
                tanggal_mulai: tglMulai,
                tanggal_selesai: tglSelesai
            },
            success: function(response) {
                if (response.status === 'success' && response.data.length > 0) {
                    
                    //Filter data null
                    const cleanData = response.data.filter(item => 
                        item.obi_picker !== null && 
                        item.obi_picker !== "" && 
                        item.obi_picker !== "null"
                    );
                    // const cleanData = response.data;
                    const pickerNames = cleanData.map(item => item.obi_picker);
                    const pickerCounts = cleanData.map(item => parseInt(item.jumlah_pb));

                    // Update Chart
                    pickerChart.updateOptions({
                        xaxis: { categories: pickerNames }
                    });
                    pickerChart.updateSeries([{
                        name: 'Jumlah PB',
                        data: pickerCounts
                    }]);

                } else {
                    pickerChart.updateSeries([{ data: [] }]);
                    pickerChart.updateOptions({ xaxis: { categories: [] } });
                }
            },
            error: function() {
                console.error("Gagal memuat data picker.");
            }
        });
    }

    // ======================================================
    // --- [BARU] LOGIKA FETCH & DISPLAY UNTUK PB LIST ADT ---
    // ======================================================

    function fetchPbAdtData(tglMulai, tglSelesai) {
        $.ajax({
            url: 'detailsales/api_get_pb_adt_list.php', // Pastikan API ini sudah dibuat
            type: 'GET',
            dataType: 'json',
            data: {
                tanggal_mulai: tglMulai,
                tanggal_selesai: tglSelesai
            },
            success: function(response) {
                allPbAdtData = (response.status === 'success' && response.data) ? response.data : [];
                displayPbAdtData();
            },
            error: function() {
                $('#tabel-pb-adt tbody').html('<tr><td colspan="7" class="text-center text-danger">Gagal memuat data ADT.</td></tr>');
            }
        });
    }

    function displayPbAdtData() {
        const query = $('#searchInputPbAdt').val().toLowerCase().trim();
        const tableBody = $('#tabel-pb-adt tbody');
        tableBody.empty();

        const filteredData = allPbAdtData.filter(item => {
            const namaMember = String(item.cus_namamember || '').toLowerCase();
            const noPb = String(item.obi_nopb || '').toLowerCase();
            const kdMember = String(item.obi_kdmember || '').toLowerCase();
            const noTrans = String(item.obi_notrans || '').toLowerCase();
            const status = String(item.status || '').toLowerCase();

            return namaMember.includes(query) ||
                noPb.includes(query) ||
                kdMember.includes(query) ||
                noTrans.includes(query) ||
                status.includes(query);
        });

        if (filteredData.length === 0) {
            tableBody.html('<tr><td colspan="7" class="text-center">Data ADT tidak ditemukan.</td></tr>');
            renderPaginationPbAdt(0);
            return;
        }

        const totalPages = Math.ceil(filteredData.length / rowsPerPbAdtPage);
        if (currentPbAdtPage > totalPages) {
            currentPbAdtPage = 1;
        }

        const paginatedData = filteredData.slice((currentPbAdtPage - 1) * rowsPerPbAdtPage, currentPbAdtPage * rowsPerPbAdtPage);

        paginatedData.forEach((item, index) => {
            const rowNumber = (currentPbAdtPage - 1) * rowsPerPbAdtPage + index + 1;
            const status = item.status || 'N/A';
            const row = `<tr>
                <td>${rowNumber}</td>
                <td><span class="badge badge-info">${status}</span></td>
                <td>${item.obi_kdmember || '-'}</td>
                <td>${item.obi_nopb || '-'}</td>
                <td>${item.obi_notrans || '-'}</td>
                <td>${item.cus_namamember || '-'}</td>
                <td><button class="btn btn-sm btn-outline-info" onclick="lihatDetail('${item.obi_nopb}')"><i class="fas fa-eye"></i> Detail</button></td>
            </tr>`;
            tableBody.append(row);
        });

        renderPaginationPbAdt(totalPages);
    }

    function renderWindowedPagination($wrapper, activePage, totalPages, useActionAttr) {
        $wrapper.empty();
        if (!totalPages || totalPages <= 1) return;

        const prevAttr = useActionAttr ? 'data-action="prev"' : `data-page="${activePage - 1}"`;
        const nextAttr = useActionAttr ? 'data-action="next"' : `data-page="${activePage + 1}"`;

        $wrapper.append(`<li class="page-item ${activePage === 1 ? 'disabled' : ''}"><a class="page-link" href="#" ${prevAttr}>&lsaquo;</a></li>`);

        const pages = [];
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= activePage - 2 && i <= activePage + 2)) {
                pages.push(i);
            } else if (pages[pages.length - 1] !== '...') {
                pages.push('...');
            }
        }

        pages.forEach(p => {
            if (p === '...') {
                $wrapper.append('<li class="page-item disabled"><span class="page-link">&hellip;</span></li>');
            } else {
                $wrapper.append(`<li class="page-item ${p === activePage ? 'active' : ''}"><a class="page-link" href="#" data-page="${p}">${p}</a></li>`);
            }
        });

        $wrapper.append(`<li class="page-item ${activePage === totalPages ? 'disabled' : ''}"><a class="page-link" href="#" ${nextAttr}>&rsaquo;</a></li>`);
    }

    function renderPaginationPbAdt(totalPages) {
        renderWindowedPagination($('#paginationWrapperPbAdt'), currentPbAdtPage, totalPages, true);
    }

    // ======================================================

    function displayData() {
        const query = $('#searchInputPb').val().toLowerCase().trim();
        const tableBody = $('#tabel-pb tbody');
        tableBody.empty();

        const filteredData = allData.filter(item => {
            const namaMember = String(item.cus_namamember || '').toLowerCase();
            const noPb = String(item.obi_nopb || '').toLowerCase();
            const kdMember = String(item.obi_kdmember || '').toLowerCase();
            const noTrans = String(item.obi_notrans || '').toLowerCase();
            const status = String(item.status || '').toLowerCase(); 

            return namaMember.includes(query) ||
                noPb.includes(query) ||
                kdMember.includes(query) ||
                noTrans.includes(query) ||
                status.includes(query);
        });

        if (filteredData.length === 0) {
            tableBody.html('<tr><td colspan="7" class="text-center">Data tidak ditemukan.</td></tr>');
            renderPagination(0); 
            return;
        }

        const totalPages = Math.ceil(filteredData.length / rowsPerPage);
        if (currentPage > totalPages) {
            currentPage = 1; 
        }

        const paginatedData = filteredData.slice((currentPage - 1) * rowsPerPage, currentPage * rowsPerPage);

        paginatedData.forEach((item, index) => {
            const rowNumber = (currentPage - 1) * rowsPerPage + index + 1;
            const status = item.status || 'N/A';
            const kdMember = item.obi_kdmember || 'N/A';
            const noPb = item.obi_nopb || 'N/A';
            const noTrans = item.obi_notrans || 'N/A';
            const namaMember = item.cus_namamember || 'N/A';

            const row = `<tr>
                <td>${rowNumber}</td>
                <td>${status}</td>
                <td>${kdMember}</td>
                <td>${noPb}</td>
                <td>${noTrans}</td>
                <td>${namaMember}</td>
                <td><button class="btn btn-sm btn-info" onclick="lihatDetail('${noPb}')">Detail</button></td>
            </tr>`;
            tableBody.append(row);
        });

        renderPagination(totalPages);
    }

    function renderPagination(totalPages) {
        renderWindowedPagination($('#paginationWrapperPb'), currentPage, totalPages, false);
    }

    function fetchPluData(tglMulai, tglSelesai) {
        $.ajax({
            url: 'detailsales/api_get_pb_plu.php',
            type: 'GET',
            dataType: 'json',
            data: {
                tanggal_mulai: tglMulai,
                tanggal_selesai: tglSelesai
            },
            success: function(response) {
                allPluData = (response.status === 'success' && response.data) ? response.data : [];
                displayPluData();
            },
            error: function() {
                $('#tabel-pb_plu tbody').html('<tr><td colspan="5" class="text-center">Gagal memuat data PLU.</td></tr>');
            }
        });
    }

    function displayPluData() {
        const query = $('#searchPluInput').val().toLowerCase();
        const filteredPluData = allPluData.filter(item => (item.nama_produk && item.nama_produk.toLowerCase().includes(query)) || (item.plu && item.plu.toLowerCase().includes(query)));
        const tableBody = $('#tabel-pb_plu tbody');
        tableBody.empty();
        if (filteredPluData.length === 0) {
            tableBody.html('<tr><td colspan="5" class="text-center">Data PLU tidak ditemukan.</td></tr>');
            renderPluPagination(0);
            return;
        }
        const totalPages = Math.ceil(filteredPluData.length / rowsPerPluPage);
        if (currentPluPage > totalPages) currentPluPage = 1;
        const paginatedData = filteredPluData.slice((currentPluPage - 1) * rowsPerPluPage, currentPluPage * rowsPerPluPage);
        paginatedData.forEach(item => {
            const escapedNamaProduk = item.nama_produk ? item.nama_produk.replace(/'/g, "\\'").replace(/"/g, "&quot;") : '';
            const row = `<tr><td>${item.nama_produk || 'N/A'}</td><td>${item.plu}</td><td>${item.real || 0}</td><td>${item.order || 0}</td><td><button class="btn btn-sm btn-info" onclick="lihatDetailPlu('${item.plu}', '${escapedNamaProduk}')"><i class="fas fa-eye"></i> Detail</button></td></tr>`;
            tableBody.append(row);
        });
        renderPluPagination(totalPages);
    }
    
    function renderPluPagination(totalPages) {
        renderWindowedPagination($('#paginationPluWrapper'), currentPluPage, totalPages, false);
    }

    function fetchAdtData() {
        const tableBody = $('#tabel-adt tbody');
        tableBody.html('<tr><td colspan="6" class="text-center">Memuat data...</td></tr>');
        $.getJSON('detailsales/api_get_adt.php', function(response) {
            tableBody.empty();
            if (response.data && response.data.length > 0) {
                response.data.forEach(item => {
                    const row = `<tr>
                            <td>${item.tglpb}</td>
                            <td class="text-right">${Number(item.jumlah_member).toLocaleString('id-ID')}</td>
                            <td class="text-right">${Number(item.std).toLocaleString('id-ID')}</td>
                            <td class="text-right">${formatRupiah(item.sales)}</td>
                            <td class="text-right">${formatRupiah(item.margin)}</td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-info" onclick="lihatDetailAdt('${item.tglpb}')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>`;
                    tableBody.append(row);
                });

                const reversedData = response.data.slice().reverse();
                const labels = reversedData.map(item => item.tglpb);

                adtChart.updateOptions({
                    series: [{
                        name: 'Jumlah Member',
                        data: reversedData.map(item => item.jumlah_member)
                    },
                    {
                        name: 'Total Sales',
                        data: reversedData.map(item => item.sales)
                    },
                    {
                        name: 'Total Margin',
                        data: reversedData.map(item => item.margin)
                    }
                    ],
                    xaxis: { categories: labels }
                });
            } else {
                tableBody.html('<tr><td colspan="6" class="text-center">Data tidak ditemukan.</td></tr>');
                adtChart.updateOptions({ series: [], xaxis: { categories: [] } });
            }
        }).fail(function() {
            console.error("Gagal mengambil data ADT.");
            tableBody.html('<tr><td colspan="6" class="text-center text-danger">Gagal memuat data.</td></tr>');
        });
    }

    // --- INISIALISASI & EVENT LISTENERS ---
    
    function runAllUpdates(tglMulai, tglSelesai) {
        updateTotalCards(tglMulai, tglSelesai);
        fetchData(tglMulai, tglSelesai);
        fetchPluData(tglMulai, tglSelesai);
        fetchAdtData(); 
        fetchPickerData(tglMulai, tglSelesai); 
        fetchPickerItemData(tglMulai, tglSelesai);
        
        // --- [BARU] LOAD DATA PB LIST ADT ---
        fetchPbAdtData(tglMulai, tglSelesai);
    }

    // --- Inisialisasi Halaman ---
    const today = new Date().toISOString().split('T')[0];
    $('#filterTanggalMulai').val(today);    
    $('#filterTanggalSelesai').val(today);  
    runAllUpdates(today, today);            

    checkPbPendingAdt();
    checkPbPendingDikirim();
    // --- Interval Update ---
    setInterval(() => {
        let tglMulai = $('#filterTanggalMulai').val();
        let tglSelesai = $('#filterTanggalSelesai').val();
        const today = new Date().toISOString().split('T')[0];

        if (!tglMulai && !tglSelesai) {
            tglMulai = today;
            tglSelesai = today;
        } else if (!tglMulai) {
            tglMulai = tglSelesai; 
        } else if (!tglSelesai) {
            tglSelesai = tglMulai; 
        }

        runAllUpdates(tglMulai, tglSelesai);

        checkPbPendingAdt();
        checkPbPendingDikirim();
    }, 30000);

    // --- Tombol Terapkan Filter ---
    $('#applyFilterBtn').on('click', function() {
        let tglMulai = $('#filterTanggalMulai').val();
        let tglSelesai = $('#filterTanggalSelesai').val();
        const today = new Date().toISOString().split('T')[0];

        if (!tglMulai && !tglSelesai) {
            tglMulai = today;
            tglSelesai = today;
            $('#filterTanggalMulai').val(tglMulai);
            $('#filterTanggalSelesai').val(tglSelesai);
        } else if (!tglMulai) {
            tglMulai = tglSelesai; 
            $('#filterTanggalMulai').val(tglMulai);
        } else if (!tglSelesai) {
            tglSelesai = tglMulai; 
            $('#filterTanggalSelesai').val(tglSelesai);
        }
        
        runAllUpdates(tglMulai, tglSelesai);
    });

    // --- Tombol Export XLSX (Rekap & Detail PB 2 Sheet) ---
    $('#btnExportXlsx, .btn-export-pb').on('click', function(e) {
        e.preventDefault();
        exportRekapDanDetailPb();
    });

    $('#searchInputPb').on('keyup', function() {
        currentPage = 1;
        displayData();
    });
    $('#searchPluInput').on('keyup', function() {
        currentPluPage = 1;
        displayPluData();
    });

    $('#paginationWrapperPb').on('click', 'a.page-link', function(e) {
        e.preventDefault();
        const page = parseInt($(this).data('page'));
        if (page && !$(this).parent().hasClass('disabled')) {
            currentPage = page;
            displayData();
        }
    });

    $('#paginationPluWrapper').on('click', 'a.page-link', function(e) {
        e.preventDefault();
        const page = parseInt($(this).data('page'));
        if (page && !$(this).parent().hasClass('disabled')) {
            currentPluPage = page;
            displayPluData();
        }
    });

    // --- [BARU] EVENT LISTENER UNTUK PB ADT ---
    
    $('#searchInputPbAdt').on('keyup', function() { 
        currentPbAdtPage = 1;
        displayPbAdtData();
    });

    $('#paginationWrapperPbAdt').on('click', 'a.page-link', function(e) {
        e.preventDefault();
        const action = $(this).data('action');
        const page = $(this).data('page');

        if (action === 'prev') {
            if (currentPbAdtPage > 1) {
                currentPbAdtPage--;
                displayPbAdtData();
            }
        } else if (action === 'next') {
             const query = $('#searchInputPbAdt').val().toLowerCase().trim();
             const filteredLen = allPbAdtData.filter(item => 
                 String(item.cus_namamember || '').toLowerCase().includes(query) || 
                 String(item.obi_nopb || '').toLowerCase().includes(query)
            ).length;
            const totalPages = Math.ceil(filteredLen / rowsPerPbAdtPage);

            if (currentPbAdtPage < totalPages) {
                currentPbAdtPage++;
                displayPbAdtData();
            }
        } else if (page) {
            currentPbAdtPage = parseInt(page);
            displayPbAdtData();
        }
    });

    // --- Event Listener Search Filter Modal PB ADT ---
    $('#searchPbAdtModal').on('keyup', function() {
        const q = $(this).val().toLowerCase().trim();
        const filtered = globalPbAdtModalData.filter(item => {
            return String(item.obi_nopb || '').toLowerCase().includes(q) ||
                   String(item.obi_kdmember || '').toLowerCase().includes(q) ||
                   String(item.cus_namamember || '').toLowerCase().includes(q) ||
                   String(item.obi_notrans || '').toLowerCase().includes(q) ||
                   String(item.status || '').toLowerCase().includes(q);
        });
        renderTablePbAdtModal(filtered);
    });

    // --- Event Listener Search Filter Modal PB Kirim ---
    $('#searchPbKirimModal').on('keyup', function() {
        const q = $(this).val().toLowerCase().trim();
        const filtered = globalPbKirimModalData.filter(item => {
            return String(item.obi_nopb || '').toLowerCase().includes(q) ||
                   String(item.obi_kdmember || '').toLowerCase().includes(q) ||
                   String(item.cus_namamember || '').toLowerCase().includes(q) ||
                   String(item.obi_notrans || '').toLowerCase().includes(q) ||
                   String(item.obi_kdekspedisi || '').toLowerCase().includes(q) ||
                   String(item.status || '').toLowerCase().includes(q);
        });
        renderTablePbKirimModal(filtered);
    });

    // --- Event Listener Search Filter Modal PB Ongkir ---
    $('#searchPbOngkirModal').on('keyup', function() {
        const q = $(this).val().toLowerCase().trim();
        const filtered = globalPbOngkirModalData.filter(item => {
            return String(item.obi_nopb || '').toLowerCase().includes(q) ||
                   String(item.obi_kdmember || '').toLowerCase().includes(q) ||
                   String(item.cus_namamember || '').toLowerCase().includes(q) ||
                   String(item.obi_notrans || '').toLowerCase().includes(q) ||
                   String(item.obi_kdekspedisi || '').toLowerCase().includes(q) ||
                   String(item.status || '').toLowerCase().includes(q);
        });
        renderTablePbOngkirModal(filtered);
    });

    // --- Event Listener Search Filter Modal PB Potongan Ongkir ---
    $('#searchPbPotOngkirModal').on('keyup', function() {
        const q = $(this).val().toLowerCase().trim();
        const filtered = globalPbPotOngkirModalData.filter(item => {
            return String(item.obi_nopb || '').toLowerCase().includes(q) ||
                   String(item.obi_kdmember || '').toLowerCase().includes(q) ||
                   String(item.cus_namamember || '').toLowerCase().includes(q) ||
                   String(item.obi_notrans || '').toLowerCase().includes(q) ||
                   String(item.obi_kdekspedisi || '').toLowerCase().includes(q) ||
                   String(item.status || '').toLowerCase().includes(q);
        });
        renderTablePbPotOngkirModal(filtered);
    });

    // Fix scroll bar issue when multiple/nested modals are closed
    $(document).on('hidden.bs.modal', '#detailPbModal', function() {
        if ($('.modal.show').length > 0) {
            $('body').addClass('modal-open');
        }
    });

});