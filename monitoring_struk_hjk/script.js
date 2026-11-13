$(document).ready(function () {
    var tableStruk = $('#tableStrukHJK').DataTable({
        "processing": true,
        "serverSide": false,
        "ajax": {
            "url": "monitoring_struk_hjk/api_struk_hjk.php",
            "type": "GET",
            "data": function(d) {
                d.start_date = $('#start_date').val();
                d.end_date = $('#end_date').val();
            },
            "dataSrc": function (json) {
                if (json.status === 'success') {
                    return json.data;
                } else {
                    alert("Error: " + json.message);
                    return [];
                }
            }
        },
        "columns": [
            { 
                "data": null, 
                "render": function (data, type, row, meta) {
                    return meta.row + 1; 
                }
            },
            { "data": "referensi_struk" },
            { "data": "qty", className: "text-right" },
            { 
                "data": "harga_satuan", 
                className: "text-right",
                "render": $.fn.dataTable.render.number(',', '.', 0, 'Rp ')
            },
            { 
                "data": "nominal", 
                className: "text-right",
                "render": $.fn.dataTable.render.number(',', '.', 0, 'Rp ')
            },
            { "data": "skp" },
            { 
                "data": "instansi",
                "render": function (data, type, row) {
                    return data ? data : '-';
                }
            },
            { 
                "data": "nama_produk",
                "render": function (data, type, row) {
                    return data ? data : '-'; 
                } 
            }
        ],
        "dom": "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
               "<'row'<'col-sm-12'B>>" +
               "<'row'<'col-sm-12'tr>>" +
               "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel"></i> Export Excel',
                className: 'btn btn-success btn-sm mb-3',
                title: function() {
                    return 'Data Monitoring Struk HJK (' + $('#start_date').val() + ' sd ' + $('#end_date').val() + ')';
                },
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7]
                }
            }
        ],
        "language": {
            "emptyTable": "Tidak ada data transaksi HJK pada rentang tanggal ini.",
            "search": "Cari Data:"
        }
    });

    $('#btnFilter').click(function(){
        tableStruk.ajax.reload();
    });
});