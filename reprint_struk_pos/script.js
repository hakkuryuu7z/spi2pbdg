let strukRowsMap = {};
let storeMetadata = {
    nama: 'SPI MAJALENGKA',
    alamat1: '',
    alamat2: '',
    npwp: ''
};
let dataTableInstance = null;

document.addEventListener('DOMContentLoaded', function () {
    const formFilter = document.getElementById('formFilterStruk');
    const btnReset = document.getElementById('btnResetFilter');
    const modalBtnCopy = document.getElementById('modalBtnCopy');

    formFilter.addEventListener('submit', function (e) {
        e.preventDefault();
        loadStrukData();
    });

    btnReset.addEventListener('click', function () {
        const today = new Date().toISOString().slice(0, 10);
        document.getElementById('tanggalMulai').value = today;
        document.getElementById('tanggalSelesai').value = today;
        document.getElementById('idkasir').value = '';
        document.getElementById('kasa').value = '';
        document.getElementById('struk').value = '';
        document.getElementById('notrans').value = '';
        document.getElementById('kodemember').value = '';
        document.getElementById('ekspedisi').value = '';
        document.getElementById('tipebayar').value = '';
        loadStrukData();
    });

    modalBtnCopy.addEventListener('click', function () {
        const trxNo = this.getAttribute('data-trxno');
        if (trxNo) {
            copyStruk(trxNo);
        }
    });

    loadStrukData();
});

function escapeHtml(value) {
    if (value === null || value === undefined) {
        return '';
    }
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatRupiah(amount) {
    const num = parseFloat(amount || 0);
    return new Intl.NumberFormat('id-ID').format(isNaN(num) ? 0 : num);
}

async function loadStrukData() {
    const btnCari = document.getElementById('btnCariStruk');
    const tbody = document.getElementById('tbodyReprintStruk');
    const badge = document.getElementById('strukCountBadge');

    const params = new URLSearchParams({
        tanggalMulai: document.getElementById('tanggalMulai').value,
        tanggalSelesai: document.getElementById('tanggalSelesai').value,
        idkasir: document.getElementById('idkasir').value.trim(),
        kasa: document.getElementById('kasa').value.trim(),
        struk: document.getElementById('struk').value.trim(),
        notrans: document.getElementById('notrans').value.trim(),
        kodemember: document.getElementById('kodemember').value.trim(),
        ekspedisi: document.getElementById('ekspedisi').value.trim(),
        tipebayar: document.getElementById('tipebayar').value.trim()
    });

    if ($.fn.DataTable.isDataTable('#tableReprintStruk')) {
        $('#tableReprintStruk').DataTable().destroy();
    }

    tbody.innerHTML = '<tr><td colspan="11" class="text-center"><i class="fas fa-spinner fa-spin mr-2"></i>Memuat data struk...</td></tr>';
    btnCari.disabled = true;

    try {
        const response = await fetch(`reprint_struk_pos/api_get_struk.php?${params.toString()}`);
        const result = await response.json();

        if (result.status !== 'success') {
            tbody.innerHTML = `<tr><td colspan="11" class="text-center text-danger">${escapeHtml(result.message || 'Gagal memuat data')}</td></tr>`;
            badge.textContent = '0 Struk';
            return;
        }

        if (result.store) {
            storeMetadata = result.store;
        }

        if (Array.isArray(result.tipebayar_options)) {
            syncTipeBayarOptions(result.tipebayar_options);
        }

        const rows = result.data || [];
        strukRowsMap = {};
        badge.textContent = `${rows.length} Struk`;

        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted">Tidak ada data struk yang sesuai filter.</td></tr>';
            return;
        }

        let html = '';
        rows.forEach((row, index) => {
            const key = `${row.sig_transactionno}__${row.tanggal_iso}`;
            strukRowsMap[key] = row;

            const printUrl = `reprint_struk_pos/cetak_struk.php?trxno=${encodeURIComponent(row.sig_transactionno)}&date=${encodeURIComponent(row.tanggal_iso)}&action=print`;
            const txtUrl = `reprint_struk_pos/cetak_struk.php?trxno=${encodeURIComponent(row.sig_transactionno)}&date=${encodeURIComponent(row.tanggal_iso)}&action=txt`;

            html += `
                <tr>
                    <td class="text-center">${index + 1}</td>
                    <td>
                        ${escapeHtml(row.tanggal_display)}
                        ${row.jam_struk ? `<br><small class="text-muted">${escapeHtml(row.jam_struk)}</small>` : ''}
                    </td>
                    <td>${escapeHtml(row.tgl_pb_display || '-')}</td>
                    <td>${escapeHtml(row.sig_cashierid || '-')}</td>
                    <td>${escapeHtml(row.sig_cashierstation || '-')}</td>
                    <td>
                        <strong>${escapeHtml(row.no_trx || '-')}</strong>
                        <br><small class="text-muted">${escapeHtml(row.sig_transactionno)}</small>
                    </td>
                    <td>
                        ${escapeHtml(row.sig_invoice || '-')}
                        ${row.obi_nopb ? `<br><small class="text-muted">${escapeHtml(row.obi_nopb)}</small>` : ''}
                    </td>
                    <td>
                        ${row.obi_kdekspedisi ? escapeHtml(row.obi_kdekspedisi) : '<span class="text-muted">-</span>'}
                        ${row.obi_tipebayar ? `<br><span class="badge badge-secondary">${escapeHtml(row.obi_tipebayar)}</span>` : ''}
                    </td>
                    <td>
                        ${row.sig_kodemember
                            ? `<span class="badge badge-info">${escapeHtml(row.sig_kodemember)}</span>`
                            : '<span class="text-muted">-</span>'}
                    </td>
                    <td class="text-right font-weight-bold">${formatRupiah(row.sig_total)}</td>
                    <td>
                        <div class="btn-action-group">
                            <button type="button" class="btn btn-info btn-sm" onclick="openPreviewModal('${escapeHtml(key)}')" title="Lihat Struk">
                                <i class="fas fa-eye"></i> Lihat
                            </button>
                            <a href="${printUrl}" target="_blank" class="btn btn-primary btn-sm" title="Print / Save PDF">
                                <i class="fas fa-print"></i> PDF
                            </a>
                            <a href="${txtUrl}" target="_blank" class="btn btn-success btn-sm" title="Download TXT">
                                <i class="fas fa-file-alt"></i> TXT
                            </a>
                            <button type="button" class="btn btn-warning btn-sm" onclick="copyStruk('${escapeHtml(key)}')" title="Copy Teks Struk">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;

        dataTableInstance = $('#tableReprintStruk').DataTable({
            paging: true,
            lengthChange: true,
            searching: true,
            ordering: true,
            info: true,
            autoWidth: false,
            responsive: true,
            pageLength: 10,
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json'
            }
        });
    } catch (error) {
        console.error('Error fetching struk:', error);
        tbody.innerHTML = '<tr><td colspan="11" class="text-center text-danger">Terjadi kesalahan saat menghubungi API struk.</td></tr>';
        badge.textContent = '0 Struk';
    } finally {
        btnCari.disabled = false;
    }
}

function syncTipeBayarOptions(options) {
    const select = document.getElementById('tipebayar');
    if (!select) {
        return;
    }
    const currentValue = select.value;
    select.innerHTML = '<option value="">Semua Tipe Bayar</option><option value="VA">VA (Semua VA)</option>';
    options.forEach((opt) => {
        const optionEl = document.createElement('option');
        optionEl.value = opt;
        optionEl.textContent = opt;
        select.appendChild(optionEl);
    });
    if (currentValue) {
        select.value = currentValue;
    }
}

function openPreviewModal(key) {
    const row = strukRowsMap[key];
    if (!row) {
        return;
    }

    document.getElementById('modalPreviewStrukLabel').innerHTML =
        `<i class="fas fa-receipt mr-2"></i>Struk ${escapeHtml(row.sig_transactionno)}`;
    document.getElementById('previewStrukContent').textContent = row.sig_struk_formatted || '';

    const printUrl = `reprint_struk_pos/cetak_struk.php?trxno=${encodeURIComponent(row.sig_transactionno)}&date=${encodeURIComponent(row.tanggal_iso)}&action=print`;
    const txtUrl = `reprint_struk_pos/cetak_struk.php?trxno=${encodeURIComponent(row.sig_transactionno)}&date=${encodeURIComponent(row.tanggal_iso)}&action=txt`;

    document.getElementById('modalBtnPrint').setAttribute('href', printUrl);
    document.getElementById('modalBtnTxt').setAttribute('href', txtUrl);
    document.getElementById('modalBtnCopy').setAttribute('data-trxno', key);

    $('#modalPreviewStruk').modal('show');
}

function copyStruk(key) {
    const row = strukRowsMap[key];
    if (!row || !row.sig_struk_formatted) {
        showToast('error', 'Data struk kosong atau tidak ditemukan.');
        return;
    }

    const textToCopy = row.sig_struk_formatted;

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(textToCopy)
            .then(() => showToast('success', `Struk ${row.sig_transactionno} berhasil disalin!`))
            .catch(() => fallbackCopyText(textToCopy, row.sig_transactionno));
    } else {
        fallbackCopyText(textToCopy, row.sig_transactionno);
    }
}

function fallbackCopyText(text, trxNo) {
    const tempTextArea = document.createElement('textarea');
    tempTextArea.value = text;
    tempTextArea.style.position = 'fixed';
    tempTextArea.style.opacity = '0';
    document.body.appendChild(tempTextArea);
    tempTextArea.select();
    try {
        document.execCommand('copy');
        showToast('success', `Struk ${trxNo} berhasil disalin!`);
    } catch (err) {
        showToast('error', 'Gagal menyalin struk ke clipboard.');
    }
    document.body.removeChild(tempTextArea);
}

function showToast(icon, title) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icon,
            title: title,
            showConfirmButton: false,
            timer: 2200,
            timerProgressBar: true
        });
    } else {
        alert(title);
    }
}
