$(document).ready(function () {
    // Format Rupiah standar
    const formatRupiah = (angka) => {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka);
    };

    // Format Angka biasa (untuk nyamain kayak di screenshot tanpa embel-embel Rp)
    const formatAngka = (angka) => {
        return new Intl.NumberFormat('id-ID').format(Math.round(angka));
    };

    // Objek penampung data rekap
    let rekapDivisi = {};

    // Fungsi untuk me-reset nilai rekap sebelum data di-load
    const resetRekap = () => {
        rekapDivisi = {
            "1": { nama: "FOOD", item: 0, lpp: 0, plano: 0, minus: 0, plus: 0, selisih: 0 },
            "2": { nama: "NON FOOD", item: 0, lpp: 0, plano: 0, minus: 0, plus: 0, selisih: 0 },
            "3": { nama: "GENERAL MERCHANDISING", item: 0, lpp: 0, plano: 0, minus: 0, plus: 0, selisih: 0 },
            "4": { nama: "PERISHABLE", item: 0, lpp: 0, plano: 0, minus: 0, plus: 0, selisih: 0 }
        };
    };

    // Inisialisasi DataTables
    let table = $('#tableLppPlano').DataTable({
        "processing": true,
        "serverSide": false,
        "ajax": {
            "url": "LPPVSPLANO/api_get_lppvsplano.php",
            "type": "GET",
            "dataSrc": function (json) {
                if (json.status === "success") {
                    resetRekap();
                    let totalSemua = { item: 0, lpp: 0, plano: 0, minus: 0, plus: 0, selisih: 0 };

                    // Looping data untuk menghitung REKAP
                    json.data.forEach(row => {
                        let divCode = row.div; // Mengambil kode divisi (1, 2, 3, 4) dari JSON API
                        
                        // Parse ke float supaya bisa dihitung matematis
                        let valLpp = parseFloat(row.lpp_rph) || 0;
                        let valPlano = parseFloat(row.rp_plano) || 0;
                        let valSelisih = parseFloat(row.sel_rph) || 0;

                        if (rekapDivisi[divCode]) {
                            rekapDivisi[divCode].item += 1;
                            rekapDivisi[divCode].lpp += valLpp;
                            rekapDivisi[divCode].plano += valPlano;
                            rekapDivisi[divCode].selisih += valSelisih;

                            if (valSelisih < 0) rekapDivisi[divCode].minus += valSelisih;
                            if (valSelisih > 0) rekapDivisi[divCode].plus += valSelisih;

                            // Hitung Grand Total
                            totalSemua.item += 1;
                            totalSemua.lpp += valLpp;
                            totalSemua.plano += valPlano;
                            totalSemua.selisih += valSelisih;
                            if (valSelisih < 0) totalSemua.minus += valSelisih;
                            if (valSelisih > 0) totalSemua.plus += valSelisih;
                        }
                    });

                    // Render (Tampilkan) data rekap ke Tabel Rekap
                    renderTabelRekap(totalSemua);

                    return json.data; // Lanjutkan passing data mentah ke DataTables
                } else {
                    console.error("Gagal memuat data:", json.message);
                    return [];
                }
            }
        },
        "columns": [
            { "data": "plu", "className": "font-weight-bold" },
            { "data": "deskripsi" },
            { "data": "display_toko" },
            { "data": "display_omi" },
            { "data": "lpp_qty", "className": "text-center" },
            { "data": "plano_qty", "className": "text-center" },
            { "data": "total_plano", "className": "text-center" },
            { 
                "data": "sel_qty", 
                "className": "text-center font-weight-bold",
                "render": function (data) {
                    let colorClass = data < 0 ? 'text-danger' : (data > 0 ? 'text-warning' : 'text-success');
                    return `<span class="${colorClass}">${data}</span>`;
                }
            },
            { 
                "data": "sel_rph", 
                "className": "text-right",
                "render": function (data) {
                    let colorClass = data < 0 ? 'text-danger' : '';
                    return `<span class="${colorClass}">${formatRupiah(data)}</span>`;
                }
            },
            { 
                "data": "kategori",
                "className": "text-center",
                "render": function (data) {
                    let badgeClass = data === 'PLANO>LPP' ? 'badge-warning' : (data === 'PLANO<LPP' ? 'badge-danger' : 'badge-success');
                    return `<span class="badge ${badgeClass} p-2">${data}</span>`;
                }
            }
        ],
        "language": { "search": "Cari PLU / Deskripsi:" },
        "pageLength": 50,
        "order": [[ 7, "asc" ]],
        "scrollX": true
    });

    // Fungsi Render HTML untuk Tabel Rekap
    // Fungsi Render HTML untuk Tabel Rekap
    const renderTabelRekap = (grandTotal) => {
        let htmlRows = "";
        for (let key in rekapDivisi) {
            let row = rekapDivisi[key];
            let warnaSelisih = row.selisih < 0 ? 'text-danger' : (row.selisih > 0 ? 'text-warning' : '');
            
            htmlRows += `
                <tr>
                    <td class="text-center">${key}</td>
                    <td>${row.nama}</td>
                    <td class="text-center">${formatAngka(row.item)}</td>
                    <td class="text-right">${formatAngka(row.lpp)}</td>
                    <td class="text-right">${formatAngka(row.plano)}</td>
                    <td class="text-right text-danger">${formatAngka(row.minus)}</td>
                    <td class="text-right text-warning">${formatAngka(row.plus)}</td>
                    <td class="text-right font-weight-bold ${warnaSelisih}">${formatAngka(row.selisih)}</td>
                </tr>
            `;
        }
        $('#tbodyRekap').html(htmlRows);

        // Update bagian TFOOT (Grand Total)
        $('#totItem').text(formatAngka(grandTotal.item));
        $('#totLpp').text(formatAngka(grandTotal.lpp));
        $('#totPlano').text(formatAngka(grandTotal.plano));
        $('#totMinus').text(formatAngka(grandTotal.minus));
        $('#totPlus').text(formatAngka(grandTotal.plus));
        
        let warnaTotSelisih = grandTotal.selisih < 0 ? 'text-danger' : (grandTotal.selisih > 0 ? 'text-warning' : '');
        $('#totSelisih').text(formatAngka(grandTotal.selisih)).addClass(warnaTotSelisih);
    };

    // ==========================================
    // LOGIC TOMBOL GANTI MODE (DETAIL VS REKAP)
    // ==========================================
   // LOGIC TOMBOL GANTI MODE (DETAIL VS REKAP)
    $('#btnModeRekap').click(function() {
        $(this).removeClass('btn-outline-primary').addClass('btn-primary active');
        $('#btnModeDetail').removeClass('btn-primary active').addClass('btn-outline-primary');
        
        $('#containerDetail').hide();
        $('#filterDetailContainer').hide();
        $('#containerRekap').fadeIn();
    });

    $('#btnModeDetail').click(function() {
        $(this).removeClass('btn-outline-primary').addClass('btn-primary active');
        $('#btnModeRekap').removeClass('btn-primary active').addClass('btn-outline-primary');
        
        $('#containerRekap').hide();
        $('#containerDetail').fadeIn();
        $('#filterDetailContainer').fadeIn();
        
        table.columns.adjust().draw();
    });

    // LOGIC TOMBOL FILTER SELISIH DI DETAIL
    $('#btnFilterSelisih').on('click', function() {
        $('#btnFilterSemua').removeClass('btn-primary').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-danger').addClass('btn-danger');
        table.column(9).search('^(?!.*PLANO=LPP).*$', true, false).draw();
    });

    $('#btnFilterSemua').on('click', function() {
        $('#btnFilterSelisih').removeClass('btn-danger').addClass('btn-outline-danger');
        $(this).removeClass('btn-outline-primary').addClass('btn-primary');
        table.column(9).search('').draw();
    });
});