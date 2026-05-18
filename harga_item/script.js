$(document).ready(function() {
    // Fungsi buat ngerubah angka jadi format ribuan
    function formatRupiah(angka) {
        return new Intl.NumberFormat('id-ID').format(angka);
    }

    // Fungsi COPY Super Aman (Bisa jalan di HTTP Lokal maupun HTTPS)
    function copyToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        } else {
            // Fallback untuk HTTP biasa
            let textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.position = "fixed";
            textArea.style.left = "-999999px";
            textArea.style.top = "-999999px";
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            return new Promise((res, rej) => {
                document.execCommand('copy') ? res() : rej();
                textArea.remove();
            });
        }
    }

    // Inisialisasi DataTable
    var table = $('#tabelHargaItem').DataTable({
        ajax: {
            url: 'harga_item/api_harga_item.php', 
            type: 'GET',
            dataSrc: 'data'
        },
        columns: [
            { data: 'div' },
            { data: 'dept' },
            { data: 'kat' },
            { data: 'plu' },
            { data: 'desk' },
            { data: 'unit' },
            { 
                data: 'hrgmm', 
                className: 'text-right',
                render: function(data) { return formatRupiah(data); }
            },
            { 
                data: 'cbmm', 
                className: 'text-right text-success font-weight-bold',
                render: function(data) { return formatRupiah(data); }
            },
            { 
                data: 'hrg_netmm', 
                className: 'text-right text-primary font-weight-bold',
                render: function(data) { return formatRupiah(data); }
            },
            {
                // PERBAIKAN: Hilangkan data-* attribute supaya aman dari tanda kutip di nama produk
                data: null,
                orderable: false,
                className: 'text-center',
                render: function(data, type, row) {
                    return `
                        <button class="btn btn-xs btn-primary btn-copy-mr">
                            <i class="fas fa-copy"></i> Copy MR
                        </button>
                    `;
                }
            }
        ],
        initComplete: function() {
            var api = this.api();
            
            // Isi dropdown filter
            api.column(0).data().unique().sort().each(function(d, j) {
                if(d) $('#filterDiv').append('<option value="'+d+'">'+d+'</option>');
            });
            api.column(1).data().unique().sort().each(function(d, j) {
                if(d) $('#filterDept').append('<option value="'+d+'">'+d+'</option>');
            });
        }
    });

    // --- LOGIKA CUSTOM FILTER DATATABLES ---
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex, rowData) {
        var filterDiv = $('#filterDiv').val();
        var filterDept = $('#filterDept').val();
        var filterPLU = $('#filterPLU').val();
        var filterCB = $('#filterCB').is(':checked');

        var div = rowData.div || "";
        var dept = rowData.dept || "";
        var plu = rowData.plu || "";
        var cbmm = parseFloat(rowData.cbmm) || 0;

        if (filterDiv && div !== filterDiv) return false;
        if (filterDept && dept !== filterDept) return false;
        if (filterPLU && !plu.endsWith(filterPLU)) return false;
        if (filterCB && cbmm <= 0) return false;

        return true;
    });

    $('#filterDiv, #filterDept, #filterPLU, #filterCB').on('change', function() {
        table.draw();
    });

    // --- LOGIKA COPY MR (SATU BARIS) ---
    $('#tabelHargaItem tbody').on('click', '.btn-copy-mr', function() {
        // PERBAIKAN: Ngambil data langsung dari object DataTables, bukan dari HTML
        var tr = $(this).closest('tr');
        var row = table.row(tr).data();
        
        var formattedNet = formatRupiah(row.hrg_netmm);
        var textToCopy = `${row.desk} ${formattedNet} /${row.unit}`;
        
        copyToClipboard(textToCopy).then(function() {
            $(document).Toasts('create', {
                class: 'bg-success',
                title: 'Tercopy!',
                subtitle: 'Clipboard',
                body: '<b>' + textToCopy + '</b>',
                autohide: true,
                delay: 3000
            });
        }).catch(function() {
            alert('Gagal mengcopy text. Coba cek izin browser.');
        });
    });

    // --- LOGIKA COPY SEMUA MR (YANG TER-FILTER SAJA) ---
    $('#btnCopyAll').on('click', function() {
        // Tarik data yang sedang tampil (sudah kena filter Divisi, Cashback, dll)
        var filteredData = table.rows({ filter: 'applied' }).data().toArray();

        if (filteredData.length === 0) {
            alert("Tidak ada data untuk dicopy!");
            return;
        }

        var textToCopy = "";
        // Loop datanya dan susun kalimat per baris
        filteredData.forEach(function(row) {
            var formattedNet = formatRupiah(row.hrg_netmm);
            textToCopy += `${row.desk} ${formattedNet} /${row.unit} \n`;
        });

        copyToClipboard(textToCopy).then(function() {
            $(document).Toasts('create', {
                class: 'bg-info',
                title: 'Tercopy Semua!',
                subtitle: filteredData.length + ' Item',
                body: 'Berhasil mengcopy ' + filteredData.length + ' item ke clipboard.',
                autohide: true,
                delay: 3000
            });
        }).catch(function() {
            alert('Gagal mengcopy text.');
        });
    });
});