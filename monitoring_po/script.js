$(document).ready(function() {
    
    // Format HTML buat Child Row (Dropdown ke bawah)
    function formatChildRow(d) {
        if (!d.list_nopo) return '<div class="p-2 text-danger">Tidak ada PO Aktif</div>';
        
        let poArray = d.list_nopo.split(',');
        let html = '<div class="p-3 bg-secondary rounded"><strong>Daftar Nomor PO Aktif:</strong><br>';
        
        poArray.forEach(function(po) {
            html += `<button class="btn btn-sm btn-info m-1 btn-po-detail" data-nopo="${po}"><i class="fas fa-file-alt"></i> ${po}</button>`;
        });
        
        html += '</div>';
        return html;
    }

    // 1. Inisialisasi DataTable
    let table = $('#tablePoAktif').DataTable({
        "processing": true,
        "ajax": {
            "url": "monitoring_po/api_get_supplier_po.php", // API dari jawaban gua yg sebelumnya
            "type": "GET",
            "dataSrc": function (json) {
                return json.status === 'success' ? json.data : [];
            }
        },
        "columns": [
            {
                "className": 'details-control',
                "orderable": false,
                "data": null,
                "defaultContent": ''
            },
            { "data": "sup_kodesupplier" },
            { "data": "st_nama_supplier" },
            { "data": "jumlah_po_aktif", "className": "text-center font-weight-bold text-primary" }
        ],
        "order": [[1, 'asc']]
    });

    // 2. Event klik buat buka/tutup Child Row
    $('#tablePoAktif tbody').on('click', 'td.details-control', function () {
        let tr = $(this).closest('tr');
        let row = table.row(tr);

        if (row.child.isShown()) {
            row.child.hide();
            tr.removeClass('shown');
        } else {
            row.child(formatChildRow(row.data())).show();
            tr.addClass('shown');
        }
    });

    // 3. Event klik tombol PO di dalam Child Row buat buka Modal
    $('#tablePoAktif tbody').on('click', '.btn-po-detail', function() {
        let noPO = $(this).data('nopo');
        
        $('#modalTitlePO').text(noPO);
        $('#bodyDetailPO').html('<tr><td colspan="13" class="text-center">Loading data... <i class="fas fa-spinner fa-spin"></i></td></tr>');
        $('#modalDetailPO').modal('show');

        // Fetch Detail API
        $.ajax({
            url: 'monitoring_po/api_get_po_detail.php',
            type: 'GET',
            data: { nopo: noPO },
            dataType: 'json',
            success: function(res) {
                let tbody = '';
                if (res.status === 'success' && res.data.length > 0) {
                    $.each(res.data, function(index, item) {
                        tbody += `<tr>
                                    <td>${item.prdcd_po || '-'}</td>
                                    <td>${item.desk || '-'}</td>
                                    
                                    <td>${item.pbd_nopb || '-'}</td>
                                    <td>${item.pbh_tglpb || '-'}</td>
                                    <td class="text-right">${item.pbd_qtypb || '0'}</td>
                                    <td>${item.pbh_keteranganpb || '-'}</td>
                                    
                                    <td>${item.tpoh_nopo || '-'}</td>
                                    <td>${item.tpoh_tglpo || '-'}</td>
                                    <td class="text-right">${item.tpod_qtypo || '0'}</td>
                                    
                                    <td>${item.msth_nodoc || '-'}</td>
                                    <td>${item.msth_tgldoc || '-'}</td>
                                    <td class="text-right">${item.mstd_qty || '0'}</td>
                                    
                                    <td><span class="badge badge-warning">${item.ket}</span></td>
                                  </tr>`;
                    });
                } else {
                    tbody = `<tr><td colspan="13" class="text-center text-danger">Data detail PO kosong / tidak ditemukan.</td></tr>`;
                }
                $('#bodyDetailPO').html(tbody);
            },
            error: function() {
                $('#bodyDetailPO').html(`<tr><td colspan="13" class="text-center text-danger">Gagal menghubungi server.</td></tr>`);
            }
        });
    });
});