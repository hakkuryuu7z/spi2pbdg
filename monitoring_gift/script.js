$(document).ready(function() {
    let globalDataGift = []; 
    let listKodePromosi = []; // Array untuk nampung kode promosi yang ditambahkan

    const dtConfig = {
        responsive: true,
        autoWidth: false,
        dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
             "<'row'<'col-sm-12'B>>" + 
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Export Excel', className: 'btn btn-success btn-sm mb-3' }
        ],
        language: { emptyTable: "Silakan masukkan Kode Promosi dan klik Cari", zeroRecords: "Data tidak ditemukan" }
    };

    let tableGift = $('#tableGiftStruk').DataTable($.extend(true, {}, dtConfig, { buttons: [{ extend: 'excelHtml5', title: 'Data Detail Gift Struk' }] }));
    let tableRekap = $('#tableGiftRekap').DataTable($.extend(true, {}, dtConfig, { buttons: [{ extend: 'excelHtml5', title: 'Data Rekapan Gift Struk' }] }));

    // ================= FITUR INPUT MULTIPLE PROMO =================
    
    // Render tampilan badge promo
    function renderPromoTags() {
        $('#promoContainer').empty();
        
        if (listKodePromosi.length > 0) {
            listKodePromosi.forEach(function(kode, index) {
                let badge = $(`
                    <span class="badge badge-info p-2 mr-2 mb-2" style="font-size: 14px;">
                        ${kode} 
                        <i class="fas fa-times ml-1 text-danger cursor-pointer btn-remove-promo" style="cursor: pointer;" data-index="${index}" title="Hapus"></i>
                    </span>
                `);
                $('#promoContainer').append(badge);
            });
            $('#btnSearch').prop('disabled', false); // Aktifkan tombol cari
            $('#btnClearPromo').show(); // Munculkan tombol reset
        } else {
            $('#btnSearch').prop('disabled', true); // Matikan tombol cari kalau kosong
            $('#btnClearPromo').hide();
        }
    }

    // Fungsi tambah promo ke array
    function addPromo() {
        let val = $('#inputKodePromosi').val().trim().toUpperCase(); // Bikin huruf besar otomatis
        
        if (val === '') {
            alert('Masukkan kode promosi terlebih dahulu!');
            $('#inputKodePromosi').focus();
            return;
        }
        
        if (listKodePromosi.includes(val)) {
            alert('Kode promosi sudah ada di list!');
            $('#inputKodePromosi').val('').focus();
            return;
        }

        listKodePromosi.push(val);
        $('#inputKodePromosi').val('').focus();
        renderPromoTags();
    }

    // Klik tombol tambah
    $('#btnAddPromo').on('click', function() {
        addPromo();
    });

    // Tekan Enter di input text
    $('#inputKodePromosi').on('keypress', function(e) {
        if(e.which === 13) {
            e.preventDefault(); // Mencegah form reload kalau ditaro di dalam tag <form>
            addPromo();
        }
    });

    // Hapus satu promo kalau tanda X di badge diklik
    $('#promoContainer').on('click', '.btn-remove-promo', function() {
        let index = $(this).data('index');
        listKodePromosi.splice(index, 1);
        renderPromoTags();
    });

    // Tombol Reset (Bersihkan semua)
    $('#btnClearPromo').on('click', function() {
        listKodePromosi = [];
        globalDataGift = [];
        renderPromoTags();
        tableGift.clear().draw();
        tableRekap.clear().draw();
    });

    // ================= END FITUR INPUT =================

    function generateRekap() {
        let groupBy = $('#selectGroupRekap').val();
        let rekapData = {};
        let textKategori = $('#selectGroupRekap option:selected').text();
        $('#labelKategori').text('(' + textKategori + ')');

        globalDataGift.forEach(item => {
            let key = '', label = '';
            if (groupBy === 'salesman') {
                key = item.cus_pic_member || 'Tidak Ada';
                label = key;
            } else if (groupBy === 'member') {
                key = item.cus_kodemember || 'Tidak Ada';
                label = key + (item.cus_namamember ? ' - ' + item.cus_namamember : '');
            } else if (groupBy === 'promosi') {
                key = item.gfh_kodepromosi || 'Tidak Ada';
                label = key + (item.gfh_kethadiah ? ' - ' + item.gfh_kethadiah : '');
            }

            if (!rekapData[key]) rekapData[key] = { label: label, total_struk: 0, total_hadiah: 0 };
            rekapData[key].total_struk += 1;
            rekapData[key].total_hadiah += parseInt(item.jmlh_hadiah || 0);
        });

        let rows = [];
        let no = 1;
        for (let k in rekapData) {
            rows.push([ no++, rekapData[k].label, rekapData[k].total_struk, rekapData[k].total_hadiah ]);
        }
        
        tableRekap.clear();
        if (rows.length > 0) tableRekap.rows.add(rows);
        tableRekap.draw();
    }

    $('#selectGroupRekap').on('change', generateRekap);

    // Request Data ke API saat klik tombol CARI
    $('#btnSearch').on('click', function() {
        if (listKodePromosi.length === 0) return;

        // Gabungkan array jadi string koma (contoh: "GLT62,GJLS30") buat dikirim ke PHP
        let kodePromosiGabungan = listKodePromosi.join(',');

        let btn = $(this);
        let originalText = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...');
        btn.prop('disabled', true);
        $('#btnAddPromo, #inputKodePromosi, .btn-remove-promo, #btnClearPromo').prop('disabled', true);

        $.ajax({
            url: 'monitoring_gift/api_monitoring_gift_struk.php', 
            type: 'GET',
            data: { kodepromosi: kodePromosiGabungan },
            dataType: 'json',
            success: function(response) {
                btn.html(originalText);
                btn.prop('disabled', false);
                $('#btnAddPromo, #inputKodePromosi, .btn-remove-promo, #btnClearPromo').prop('disabled', false);

                if (response.status === 'success') {
                    globalDataGift = response.data || []; 
                    tableGift.clear();

                    if (globalDataGift.length > 0) {
                        let rows = [];
                        $.each(globalDataGift, function(index, item) {
                            rows.push([
                            index + 1,
                            item.cus_pic_member || '-',
                            item.cus_kodemember || '-',
                            item.cus_namamember || '-',
                            item.gfh_kodepromosi || '-',
                            item.gfh_namapromosi || '-', // Baris Baru Untuk Nama Promosi
                            (item.gfh_kethadiah || '-') + (item.nama_hadiah ? ' - ' + item.nama_hadiah : ''),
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
                    generateRekap();
                } else {
                    alert('Gagal mengambil data: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                btn.html(originalText);
                btn.prop('disabled', false);
                $('#btnAddPromo, #inputKodePromosi, .btn-remove-promo, #btnClearPromo').prop('disabled', false);
                alert('Terjadi kesalahan koneksi.');
            }
        });
    });
});