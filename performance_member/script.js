$(document).ready(function () {
    // Variable global
    let rawDataMember = [];
    let currentDetailCusno = '';
    let detailChartInstance = null; 
    let globalChartInstance = null; 

    // Set Default All Time: Dari awal sampai hari ini (misal di-set default batas akhirnya)
    $('#filter-start').val('2000-01-01');
    $('#filter-end').val('2026-07-10');

    function formatTglApi(dateString) {
        return dateString.replace(/-/g, '');
    }

    // Init Load pertama kali halaman dibuka
    let initialStart = formatTglApi($('#filter-start').val());
    let initialEnd = formatTglApi($('#filter-end').val());
    fetchMemberPerformance(initialStart, initialEnd);
    // renderGlobalChartDummy(); 

    // Event Submit Filter Tanggal Utama
    $('#form-filter-member').on('submit', function(e) {
        e.preventDefault();
        let start = formatTglApi($('#filter-start').val());
        let end = formatTglApi($('#filter-end').val());
        fetchMemberPerformance(start, end);
    });

    // Event filter pencarian member
    $('#filter-search').on('keyup', function() {
        renderPerformanceDashboard(); 
    });

    // ==========================================
    // FUNGSI UTAMA: LOAD DATA LIST MEMBER
    // ==========================================
    function fetchMemberPerformance(start, end) {
        $.ajax({
            url: 'performance_member/api_get_sales_member.php',
            type: 'GET',
            data: { start_date: start, end_date: end },
            dataType: 'json',
            beforeSend: function() {
                let loadingHtml = '<li class="list-group-item bg-transparent text-center text-muted border-secondary py-4"><i class="fas fa-spinner fa-spin mr-2"></i>Loading data...</li>';
                $('#container-tumbuh').html(loadingHtml);
                $('#container-turun').html(loadingHtml);
            },
            success: function (response) {
                if (response.status === 'success') {
                    rawDataMember = response.data;
                    renderPerformanceDashboard(); 
                } else {
                    alert('Gagal mengambil data: ' + response.message);
                }
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error: ' + error);
                let errorHtml = '<li class="list-group-item bg-transparent text-center text-danger border-secondary"><i class="fas fa-exclamation-triangle mr-2"></i>Gagal memuat data dari server</li>';
                $('#container-tumbuh').html(errorHtml);
                $('#container-turun').html(errorHtml);
            }
        });
    }

    // ==========================================
    // FUNGSI RENDER TABEL TUMBUH & TURUN
    // ==========================================
    function renderPerformanceDashboard() {
        $('#container-tumbuh').empty();
        $('#container-turun').empty();

        let keyword = $('#filter-search').val().toLowerCase();

        // Filter data berdasarkan keyword
        let filteredData = rawDataMember.filter(item => {
            let cusNo = (item.dtl_cusno || '').toLowerCase();
            let nama = (item.dtl_namamember || '').toLowerCase();
            return cusNo.includes(keyword) || nama.includes(keyword);
        });

        if (!filteredData || filteredData.length === 0) {
            let emptyHtml = '<li class="list-group-item bg-transparent text-center text-muted border-secondary py-3">Tidak ada data ditemukan</li>';
            $('#container-tumbuh').html(emptyHtml);
            $('#container-turun').html(emptyHtml);
            return;
        }

        // Urutkan & Ambil Top 10 & Bottom 10
        let dataTumbuh = [...filteredData].sort((a, b) => parseFloat(b.dtl_netto) - parseFloat(a.dtl_netto)).slice(0, 10);
        let dataTurun = [...filteredData].sort((a, b) => parseFloat(a.dtl_netto) - parseFloat(b.dtl_netto)).slice(0, 10);

        // Render Top 10
        dataTumbuh.forEach((item, index) => {
            let canvasId = `spark-up-${index}`;
            let htmlRow = createRowHtml(item, canvasId, 'up');
            $('#container-tumbuh').append(htmlRow);
            createSparkline(canvasId, generateDummyTrend(item.dtl_netto, 'up'), '#28a745');
        });

        // Render Bottom 10
        dataTurun.forEach((item, index) => {
            let canvasId = `spark-down-${index}`;
            let htmlRow = createRowHtml(item, canvasId, 'down');
            $('#container-turun').append(htmlRow);
            createSparkline(canvasId, generateDummyTrend(item.dtl_netto, 'down'), '#dc3545');
        });
    }

    function createRowHtml(item, canvasId, type) {
        let formattedSales = formatRupiah(item.dtl_netto);
        let dummyPercent = type === 'up' ? (Math.random() * 25 + 1).toFixed(1) : (Math.random() * -45 - 1).toFixed(1);
        let badgeClass = type === 'up' ? 'badge-success' : 'badge-danger';
        let itemDataStr = encodeURIComponent(JSON.stringify(item));

        return `
            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center border-secondary py-2 row-member-click" data-info="${itemDataStr}">
                <div style="flex: 1; min-width: 0;">
                    <span class="font-weight-bold text-white d-block text-truncate" title="${item.dtl_namamember}">${item.dtl_namamember}</span>
                    <small class="text-muted">Sales: ${formattedSales}</small>
                </div>
                <div class="mr-3" style="width: 80px; height: 30px; flex-shrink: 0;">
                    <canvas id="${canvasId}"></canvas>
                </div>
                <div style="width: 65px; text-align: right; flex-shrink: 0;">
                    <span class="badge ${badgeClass} px-2 py-1">${type === 'up' ? '+' : ''}${dummyPercent}%</span>
                </div>
            </li>
        `;
    }

    // ==========================================
    // INTERAKSI MODAL DETAIL MEMBER
    // ==========================================
    $(document).on('click', '.row-member-click', function() {
        let dataRaw = $(this).attr('data-info');
        let data = JSON.parse(decodeURIComponent(dataRaw));

        currentDetailCusno = data.dtl_cusno; 

        // Isi data statis ke kiri modal
        $('#modalMemberName').text(data.dtl_namamember);
        $('#m-kdmember').text(data.dtl_cusno);
        $('#m-netto').text(formatRupiah(data.dtl_netto));
        $('#m-margin').text(formatRupiah(data.dtl_margin));
        $('#m-margin-persen').text(data.dtl_margin_persen + ' %');
        $('#m-kunjungan').text(data.kunjungan + ' Kali');
        $('#m-pertama').text(data.dtl_belanja_pertama ? data.dtl_belanja_pertama.split(' ')[0] : '-');
        $('#m-terakhir').text(data.dtl_belanja_terakhir ? data.dtl_belanja_terakhir.split(' ')[0] : '-');

        // Reset tombol filter di modal ke 'month'
        $('.btn-filter-chart').removeClass('btn-info').addClass('btn-outline-info');
        $('.btn-filter-chart[data-period="month"]').removeClass('btn-outline-info').addClass('btn-info');
        
        $('#modalDetailMember').modal('show');

        // Load awal data chart (Bulanan)
        loadDetailChart('month');
    });

    // Event Filter Periode di Chart Modal (Harian/Bulanan/Tahunan)
    $('.btn-filter-chart').on('click', function() {
        $('.btn-filter-chart').removeClass('btn-info').addClass('btn-outline-info');
        $(this).removeClass('btn-outline-info').addClass('btn-info');
        let period = $(this).attr('data-period');
        loadDetailChart(period);
    });

    // Proses AJAX tarik data chart member
    function loadDetailChart(period) {
        if (!currentDetailCusno) return;

        $.ajax({
            url: 'performance_member/api_get_detail_member.php',
            type: 'GET',
            data: { cusno: currentDetailCusno, period: period },
            dataType: 'json',
            success: function(response) {
                if(response.status === 'success') {
                    let labels = [];
                    let dataNetto = [];
                    let dataMargin = [];
                    
                    response.data.forEach(item => {
                        labels.push(item.periode);
                        dataNetto.push(parseFloat(item.total_netto || 0));
                        dataMargin.push(parseFloat(item.total_margin || 0));
                    });

                    renderDetailChart(labels, dataNetto, dataMargin);
                } else {
                    console.error("API Error: ", response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error("Gagal menarik data chart detail: ", error);
            }
        });
    }

    // ==========================================
    // RENDER GRAFIK CHART.JS
    // ==========================================
    
    // 1. Chart Detail Modal (Combo: Bar untuk Sales, Line untuk Margin)
    function renderDetailChart(labels, dataNetto, dataMargin) {
        let ctx = document.getElementById('memberDetailChart').getContext('2d');
        if (detailChartInstance) detailChartInstance.destroy(); 

        detailChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Total Netto',
                        type: 'bar',
                        data: dataNetto,
                        backgroundColor: 'rgba(23, 162, 184, 0.7)', 
                        borderColor: 'rgba(23, 162, 184, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'Total Margin',
                        type: 'line',
                        data: dataMargin,
                        backgroundColor: 'transparent',
                        borderColor: 'rgba(40, 167, 69, 1)', // Garis Hijau
                        borderWidth: 2,
                        pointRadius: 3,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { 
                    display: true,
                    labels: { fontColor: '#fff' }
                },
                scales: {
                    xAxes: [{ ticks: { fontColor: '#aaa' }, gridLines: { color: '#444' } }],
                    yAxes: [{ 
                        ticks: { 
                            fontColor: '#aaa',
                            callback: function(value) { return 'Rp ' + (value/1000000).toFixed(0) + ' Jt'; } 
                        }, 
                        gridLines: { color: '#444', borderDash: [2, 5] } 
                    }]
                },
                tooltips: {
                    callbacks: {
                        label: function(tooltipItem, data) {
                            let datasetLabel = data.datasets[tooltipItem.datasetIndex].label || '';
                            return datasetLabel + ': ' + formatRupiah(tooltipItem.yLabel);
                        }
                    }
                }
            }
        });
    }

    // 2. Chart Sparkline List (Mini Line Chart tanpa axis)
    function createSparkline(canvasId, dataPoints, color) {
        let ctx = document.getElementById(canvasId).getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['', '', '', ''],
                datasets: [{
                    data: dataPoints,
                    borderColor: color,
                    borderWidth: 2,
                    fill: false,
                    pointRadius: 0, 
                    pointBackgroundColor: color,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                tooltips: { enabled: false },
                scales: {
                    xAxes: [{ display: false }],
                    yAxes: [{ display: false }]
                }
            }
        });
    }

    // 3. Chart Global Dummy (Bar Chart di halaman utama)
    function renderGlobalChartDummy() {
        let ctx = document.getElementById('mainGlobalChart').getContext('2d');
        if(globalChartInstance) globalChartInstance.destroy();

        globalChartInstance = new Chart(ctx, {
            type: 'bar', 
            data: {
                labels: ['Feb 2026', 'Mar 2026', 'Apr 2026', 'Mei 2026', 'Jun 2026', 'Jul 2026'],
                datasets: [{
                    label: 'Total Sales All Member',
                    data: [120000000, 150000000, 140000000, 180000000, 165000000, 210000000], 
                    backgroundColor: '#17a2b8', 
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                    xAxes: [{ ticks: { fontColor: '#aaa' }, gridLines: { display: false } }],
                    yAxes: [{ 
                        ticks: { fontColor: '#aaa', callback: function(val) { return (val/1000000) + ' Jt'; } },
                        gridLines: { color: '#444', borderDash: [2, 5] }
                    }]
                },
                tooltips: {
                    callbacks: {
                        label: function(t) { return formatRupiah(t.yLabel); }
                    }
                }
            }
        });
    }

    // ==========================================
    // FUNGSI HELPER / BANTUAN
    // ==========================================
    function generateDummyTrend(baseStr, type) {
        let baseVal = parseFloat(baseStr) || 0;
        if (type === 'up') {
            return [baseVal * 0.7, baseVal * 0.85, baseVal * 0.8, baseVal];
        } else {
            return [baseVal * 1.5, baseVal * 1.3, baseVal * 1.1, baseVal];
        }
    }

    function formatRupiah(number) {
        return 'Rp ' + parseFloat(number).toLocaleString('id-ID');
    }
});