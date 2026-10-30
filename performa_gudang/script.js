/**
 * Performa Gudang Dashboard Script
 * SPI BDG 2P - Operasional & Monitoring Gudang
 */

$(document).ready(function () {
    // 1. Digital Live Clock
    function updateClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        $('#digitalClock').text(`${hours}:${minutes}:${seconds}`);
    }
    updateClock();
    setInterval(updateClock, 1000);

    // 2. Initialize DataTables for all Operational Tables
    const defaultTableOptions = {
        responsive: true,
        pageLength: 10,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Semua"]],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Cari data...",
            lengthMenu: "Tampilkan _MENU_ baris",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            infoEmpty: "Data tidak ditemukan",
            infoFiltered: "(disaring dari _MAX_ total data)",
            paginate: {
                first: "Awal",
                last: "Akhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        },
        autoWidth: false
    };

    const tablePenerimaan = $('#tablePenerimaan').DataTable(defaultTableOptions);
    const tablePicking = $('#tablePicking').DataTable(defaultTableOptions);
    const tableRealisasi = $('#tableRealisasi').DataTable(defaultTableOptions);
    const tablePlano = $('#tablePlano').DataTable(defaultTableOptions);

    // 3. Fix DataTables alignment when switching tabs
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    });

    // 4. Initialize Chart 1: Hourly Productivity (Picking vs Packing)
    const ctxProd = document.getElementById('chartProductivity');
    if (ctxProd) {
        new Chart(ctxProd.getContext('2d'), {
            type: 'line',
            data: {
                labels: ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00'],
                datasets: [
                    {
                        label: 'Picking (Item/Jam)',
                        data: [420, 680, 850, 720, 310, 690, 780, 520, 150],
                        borderColor: '#ffc107',
                        backgroundColor: 'rgba(255, 193, 7, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                        pointBackgroundColor: '#ffc107'
                    },
                    {
                        label: 'Packing (Koli/Jam)',
                        data: [90, 160, 210, 185, 80, 175, 205, 140, 45],
                        borderColor: '#3894ff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                        pointBackgroundColor: '#3894ff'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    labels: { fontColor: '#ced4da' }
                },
                scales: {
                    xAxes: [{
                        gridLines: { color: '#2f3542' },
                        ticks: { fontColor: '#adb5bd' }
                    }],
                    yAxes: [{
                        gridLines: { color: '#2f3542' },
                        ticks: {
                            fontColor: '#adb5bd',
                            beginAtZero: true
                        }
                    }]
                },
                tooltips: {
                    mode: 'index',
                    intersect: false
                }
            }
        });
    }

    // 5. Initialize Chart 2: Realisasi & Plano per Divisi
    const ctxDiv = document.getElementById('chartDivision');
    if (ctxDiv) {
        new Chart(ctxDiv.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Food', 'Non Food', 'Personal', 'Fresh', 'General'],
                datasets: [
                    {
                        label: '% Realisasi Order',
                        data: [97.5, 94.2, 99.0, 93.8, 98.0],
                        backgroundColor: 'rgba(40, 167, 69, 0.8)',
                        borderColor: '#28a745',
                        borderWidth: 1
                    },
                    {
                        label: '% Akurasi Plano',
                        data: [99.2, 97.1, 100.0, 96.5, 98.4],
                        backgroundColor: 'rgba(102, 16, 242, 0.8)',
                        borderColor: '#6610f2',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    labels: { fontColor: '#ced4da' }
                },
                scales: {
                    xAxes: [{
                        gridLines: { color: '#2f3542' },
                        ticks: { fontColor: '#adb5bd' }
                    }],
                    yAxes: [{
                        gridLines: { color: '#2f3542' },
                        ticks: {
                            fontColor: '#adb5bd',
                            min: 80,
                            max: 100,
                            callback: function(value) { return value + '%'; }
                        }
                    }]
                }
            }
        });
    }

    // 6. Refresh Button Handler with animation
    $('#btnRefreshData').on('click', function () {
        const icon = $('#refreshIcon');
        icon.addClass('fa-spin');
        
        setTimeout(function () {
            icon.removeClass('fa-spin');
            // Flash notification or feedback
            const toast = $('<div class="alert alert-warning position-fixed" style="top: 20px; right: 20px; z-index: 9999; box-shadow: 0 4px 12px rgba(0,0,0,0.5); border-left: 5px solid #ffc107;">')
                .html('<i class="fas fa-flask mr-1"></i> <strong>MODE SIMULASI:</strong> Data tampilan performa gudang berhasil diperbarui!')
                .appendTo('body')
                .fadeIn();

            setTimeout(function () {
                toast.fadeOut(function () { $(this).remove(); });
            }, 2500);
        }, 800);
    });

    // 7. Filter Change Listener
    $('#filterShift, #filterTgl').on('change', function () {
        console.log("[SIMULASI] Filter diterapkan:", {
            tanggal: $('#filterTgl').val(),
            shift: $('#filterShift').val()
        });
    });
});

// Global Function for Detail Modal View
window.viewDetail = function (docId) {
    $('#modalQuickDetailTitle').html(`<i class="fas fa-flask text-warning mr-2"></i> Rincian Dokumen (Simulasi): <strong class="text-white">${docId}</strong>`);
    $('#modalQuickDetailBody').html(`
        <div class="alert alert-warning bg-dark border-warning text-warning small mb-3">
            <i class="fas fa-exclamation-triangle mr-1"></i> <strong>Pemberitahuan:</strong> Rincian dokumen ini merupakan data mockup/simulasi untuk preview tampilan modal.
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <span class="text-muted d-block small">ID / Nomor Dokumen:</span>
                <strong>${docId}</strong>
            </div>
            <div class="col-md-6">
                <span class="text-muted d-block small">Status Saat Ini:</span>
                <span class="badge badge-success">Terverifikasi (Contoh)</span>
            </div>
        </div>
        <table class="table table-sm table-dark table-bordered w-100">
            <thead>
                <tr>
                    <th>Parameter</th>
                    <th>Nilai</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Waktu Pemrosesan</td>
                    <td>08:35:12 WIB</td>
                </tr>
                <tr>
                    <td>Lokasi Rak / Zona</td>
                    <td>Zona A - Rak 04-B</td>
                </tr>
                <tr>
                    <td>Operator Penanggung Jawab</td>
                    <td>Supervisor Gudang SPI 2P</td>
                </tr>
            </tbody>
        </table>
    `);
    $('#modalQuickDetail').modal('show');
};
