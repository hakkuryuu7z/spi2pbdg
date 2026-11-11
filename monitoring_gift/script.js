$(document).ready(function() {
    let globalDataGift = []; // Simpan data dari API ke sini biar gampang diolah

    // Konfigurasi bawaan DataTables dengan Export Excel
    const dtConfig = {
        responsive: true,
        autoWidth: false,
        dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
             "<'row'<'col-sm-12'B>>" + 
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel"></i> Export Excel',
                className: 'btn btn-success btn-sm mb-3'
            }
        ],
        language: { emptyTable: "Silakan masukkan Kode Promosi dan klik Cari", zeroRecords: "Data tidak ditemukan" }
    };

    // Inisialisasi 2 Tabel (Detail & Rekap)
    let tableGift = $('#tableGiftStruk').DataTable($.extend(true, {}, dtConfig, {
        buttons: [{ extend: 'excelHtml5', title: 'Data Detail Gift Struk' }]
    }));
    
    let tableRekap = $('#tableGiftRekap').DataTable($.extend(true, {}, dtConfig, {
        buttons: [{ extend: 'excelHtml5', title: 'Data Rekapan Gift Struk' }]
    }));

    // Fungsi Hitung Rekapan
    function generateRekap() {
        let groupBy = $('#selectGroupRekap').val();
        let rekapData = {};

        // Ubah Label Header Tabel
        let textKategori = $('#selectGroupRekap option:selected').text();
        $('#labelKategori').text('(' + textKategori + ')');

        // Proses Grouping (Reduce)
        globalDataGift.forEach(item => {
            let key = '';
            let label = '';

            if (groupBy === 'salesman') {
                key = item.cus_nosalesman || 'Tidak Ada';
                label = key;
            } else if (groupBy === 'member') {
                key = item.cus_kodemember || 'Tidak Ada';
                label = key + (item.cus_namamember ? ' - ' + item.cus_namamember : '');
            } else if (groupBy === 'promosi') {
                key = item.gfh_kodepromosi || 'Tidak Ada';
                label = key + (item.gfh_kethadiah ? ' - ' + item.gfh_kethadiah : '');
            }

            if (!rekapData[key]) {
                rekapData[key] = { label: label, total_struk: 0, total_hadiah: 0 };
            }
            rekapData[key].total_struk += 1;
            rekapData[key].total_hadiah += parseInt(item.jmlh_hadiah || 0);
        });

        // Masukkan ke array DataTables
        let rows = [];
        let no = 1;
        for (let k in rekapData) {
            rows.push([
                no++,
                rekapData[k].label,
                rekapData[k].total_struk,
                rekapData[k].total_hadiah
            ]);
        }
        
        tableRekap.clear();
        if (rows.length > 0) tableRekap.rows.add(rows);
        tableRekap.draw();
    }

    // Trigger pergerakan dropdown filter rekapan
    $('#selectGroupRekap').on('change', function() {
        generateRekap();
    });

    // Request Data ke API
    $('#btnSearch').on('click', function() {
        let kodePromosi = $('#inputKodePromosi').val().trim();

        if (!kodePromosi) {
            alert('Kode Promosi tidak boleh kosong!');
            $('#inputKodePromosi').focus();
            return;
        }

        let btn = $(this);
        let originalText = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...');
        btn.prop('disabled', true);

        $.ajax({
            url: 'monitoring_gift/api_monitoring_gift_struk.php', 
            type: 'GET',
            data: { kodepromosi: kodePromosi },
            dataType: 'json',
            success: function(response) {
                btn.html(originalText);
                btn.prop('disabled', false);

                if (response.status === 'success') {
                    globalDataGift = response.data || []; // Simpan ke global variable
                    tableGift.clear();

                    if (globalDataGift.length > 0) {
                        let rows = [];
                        $.each(globalDataGift, function(index, item) {
                            rows.push([
                                index + 1,
                                item.cus_nosalesman || '-',
                                item.cus_kodemember || '-',
                                item.cus_namamember || '-',
                                item.gfh_kodepromosi || '-',
                                item.gfh_kethadiah || '-',
                                item.obi_nopb || '-',
                                item.obi_tglpb ? item.obi_tglpb.split(' ')[0] : '-',
                                item.no_struk || '-',
                                item.tgl_struk || '-',
                                item.jmlh_hadiah || '0'
                            ]);
                        });
                        tableGift.rows.add(rows);
                    }
                    tableGift.draw();
                    
                    // Otomatis bikin rekapan setiap selesai fetch data
                    generateRekap();
                } else {
                    alert('Gagal mengambil data: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                btn.html(originalText);
                btn.prop('disabled', false);
                alert('Terjadi kesalahan koneksi.');
            }
        });
    });

    $('#inputKodePromosi').keypress(function(e) {
        if(e.which === 13) $('#btnSearch').click();
    });
});