$(document).ready(function () {
    // Jalankan fungsi cari ketika tombol diklik
    $('#btnSearch').click(function () {
        searchKoli();
    });

    // Jalankan fungsi cari ketika menekan tombol Enter di inputan
    $('#inputNopb').keypress(function (e) {
        if (e.which == 13) {
            searchKoli();
            return false;
        }
    });
});

function searchKoli() {
    let nopbVal = $('#inputNopb').val().trim();

    if (nopbVal === '') {
        alert('NOPB tidak boleh kosong!');
        return;
    }

    // Bersihkan hasil sebelumnya & tampilkan loading
    $('#resultContainer').empty();
    $('#loadingData').show();

    // Sesuaikan path URL API dengan struktur folder project
    $.ajax({
        url: 'serah_terima_barcode/api_get_koli.php', // Ubah path ini ke lokasi file api_get_koli.php yang benar
        type: 'GET',
        data: { nopb: nopbVal },
        dataType: 'json',
        success: function (res) {
            $('#loadingData').hide();

            if (res.status === 'success' && res.data.length > 0) {
                renderKoliCards(res.data);
            } else {
                $('#resultContainer').html(`
                    <div class="col-12 text-center">
                        <h4 style="color: red; font-family: 'Courier New';">[!] DATA NOPB TIDAK DITEMUKAN</h4>
                    </div>
                `);
            }
        },
        error: function (err) {
            $('#loadingData').hide();
            console.error("AJAX Error:", err);
            $('#resultContainer').html(`
                <div class="col-12 text-center">
                    <h4 style="color: red; font-family: 'Courier New';">[!] TERJADI KESALAHAN KONEKSI/SERVER</h4>
                </div>
            `);
        }
    });
}

function renderKoliCards(dataArray) {
    let htmlContent = '';

    dataArray.forEach(function (koli) {
        
        let itemsHtml = '';
        koli.items.forEach(function (item, index) {
            itemsHtml += `
                <tr>
                    <td>${index + 1}</td>
                    <td>${item.obi_prdcd}</td>
                    <td>${item.prd_deskripsipendek}</td>
                    <td class="text-center">${item.obi_qtyrealisasi}</td>
                </tr>
            `;
        });

        let collapseId = 'detail-' + koli.pobi_nocontainer.replace(/[^a-zA-Z0-9]/g, '');

        htmlContent += `
            <div class="col-md-6 col-lg-6">
                <div class="card relaxed-card mb-4">
                    
                    <div class="card-header border-0 d-flex justify-content-between align-items-center pb-3">
                        <div>
                            <span class="koli-badge-relaxed mb-2 d-inline-block">
                                <i class="fas fa-box"></i> KOLI: ${koli.pobi_nocontainer}
                            </span>
                            <br>
                            <span class="badge badge-success mb-2 px-2 py-1">${koli.status}</span>
                            <br>
                            <button class="btn btn-sm btn-outline-info" type="button" data-toggle="collapse" data-target="#${collapseId}" aria-expanded="false" aria-controls="${collapseId}">
                                <i class="fas fa-chevron-down"></i> VIEW DETAILS
                            </button>
                        </div>
                        <div class="text-right">
                            <div class="barcode-container shadow-sm">
                                <svg class="barcode-koli" data-koli="${koli.pobi_nocontainer}"></svg>
                            </div>
                        </div>
                    </div>

                    <div class="collapse" id="${collapseId}">
                        <div class="card-body pt-0">
                            <div class="row mb-3 text-muted" style="font-size: 0.9rem;">
                                <div class="col-6">
                                    <strong>MEMBER:</strong><br>
                                    <span class="text-light">${koli.obi_kdmember} - ${koli.cus_namamember}</span>
                                </div>
                                <div class="col-6 text-right">
                                    <strong>EKSPEDISI:</strong><br>
                                    <span class="text-light">${koli.obi_kdekspedisi}</span>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-relaxed">
                                    <thead>
                                        <tr>
                                            <th style="width: 5%">#</th>
                                            <th style="width: 25%">PLU</th>
                                            <th style="width: 50%">DESKRIPSI</th>
                                            <th style="width: 20%" class="text-center">QTY</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${itemsHtml}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer border-0 bg-transparent pt-0 pb-3">
                            <button class="btn btn-info w-100 btn-serah-terima font-weight-bold" data-koli="${koli.pobi_nocontainer}">
                                <i class="fas fa-check-circle"></i> KONFIRMASI SERAH TERIMA
                            </button>
                        </div>
                    </div>
                    
                </div>
            </div>
        `;
    });

    $('#resultContainer').html(htmlContent);

    // INISIALISASI BARCODE (Sekarang warna hitam biar kontras dengan background putih)
    $('.barcode-koli').each(function() {
        let noKoli = $(this).data('koli');
        
        if(noKoli && noKoli !== 'NO_CONTAINER') {
            JsBarcode(this, noKoli, {
                format: "CODE128",
                lineColor: "#000000", // Garis warna hitam
                background: "transparent",
                width: 1.5,
                height: 40,
                displayValue: false,
                margin: 0
            });
        }
    });
}