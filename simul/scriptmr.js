// --- VARIABEL GLOBAL UTAMA ---
var currentDataMR = []; 
var globalDetailData = []; 
var currentDetailPage = 1; 
var itemsPerPage = 7;

// --- VARIABEL GLOBAL MEMBER SLEEPER ---
var globalSleeperData = [];
var currentSleeperPage = 1;
var sleeperItemsPerPage = 10; 

// --- VARIABEL CHART ---
var mrDonutChart = null;
var mrGetBarChart = null;
var globalGetChartData = [];

$(document).ready(function() {
    // 1. Setup Tanggal Default
    var now = new Date();
    var day = ("0" + now.getDate()).slice(-2);
    var month = ("0" + (now.getMonth() + 1)).slice(-2);
    var year = now.getFullYear();
    
    var today = year + "-" + month + "-" + day;
    var firstDay = year + "-" + month + "-01";
    
    // Set Input Tanggal Utama (Dashboard)
    $('#filter_tanggal').val(today);

    // Set Input Tanggal Filter PB (Bawah) - Default Awal Bulan s/d Hari Ini
    $('#get_start_date').val(firstDay);
    $('#get_end_date').val(today);

    // Set Input Tanggal Filter PB (Bawah) - Default Awal Bulan s/d Hari Ini
    $('#pb_start_date').val(firstDay);
    $('#pb_end_date').val(today);
    
    // 2. Event Listener Global
    $('#filter_tanggal').change(function() {
        loadMemberData(); 
    });

    // 3. Load Data Awal
    loadMemberData();
    loadGETComparison();
    loadPBComparison();
    loadMemberSleeper(); 
});

// ==========================================
// BUKA MODAL TARGET PB (FIX BACKDROP/Z-INDEX)
// ==========================================
function bukaModalTargetPB() {
    // Pindahin element modal ke body biar gak ketumpuk layout card
    $('#modalTargetPB').appendTo("body").modal('show');
}
// ==========================================
// SIMPAN TARGET PB VIA MODAL
// ==========================================
function saveTargetPB() {
    var targetVal = $('#input_target_pb').val();
    
    if(targetVal === "") {
        alert("Masukkan angka target PB!");
        return;
    }

    $.ajax({
        url: 'simul/api_save_target_pb.php',
        type: 'POST',
        data: { target_pb: targetVal },
        dataType: 'json',
        success: function(res) {
            if(res.status === 'success') {
                $('#modalTargetPB').modal('hide');
                $('#input_target_pb').val(''); // Reset
                
                // Panggil ulang loadMemberData() biar tabelnya langsung refresh otomatis
                loadMemberData(); 
            } else {
                alert(res.message);
            }
        },
        error: function(err) {
            console.error(err);
            alert("Terjadi kesalahan sistem saat menyimpan Target PB.");
        }
    });
}
// ==========================================
// FUNGSI UPLOAD TARGET BACA EXCEL/CSV
// ==========================================
function handleFileUpload(event) {
    var file = event.target.files[0];
    if (!file) return;

    var reader = new FileReader();
    reader.onload = function(e) {
        var data = new Uint8Array(e.target.result);
        var workbook = XLSX.read(data, {type: 'array'});
        var firstSheet = workbook.Sheets[workbook.SheetNames[0]];
        var jsonData = XLSX.utils.sheet_to_json(firstSheet);

        // Kirim data JSON hasil baca excel ke PHP backend
        $.ajax({
            url: 'simul/api_upload_target.php', 
            type: 'POST',
            data: JSON.stringify(jsonData),
            contentType: 'application/json',
            success: function(res) {
                alert('Target bulanan berhasil diupdate!');
                $('#file_target').val(''); // Reset input
                loadMemberData(); // Refresh tabel dan chart
            },
            error: function(err) {
                alert('Gagal upload target. Pastikan format excel benar.');
                console.error(err);
            }
        });
    };
    reader.readAsArrayBuffer(file);
}

// ==========================================
// RENDER DONUT CHART (DENGAN ANGKA DI DALAMNYA)
// ==========================================
function renderDonutChart(labels, data) {
    var ctx = document.getElementById('donutChartMR').getContext('2d');
    if (mrDonutChart != null) mrDonutChart.destroy();

    mrDonutChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: ['#3898ec', '#d99b38', '#3fb950', '#8b949e', '#e5534b', '#6e7681'],
                borderWidth: 2,
                borderColor: '#262b31'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutoutPercentage: 62,
            legend: {
                position: 'bottom',
                labels: {
                    fontColor: '#9aa2ad',
                    fontFamily: "'Plus Jakarta Sans', sans-serif",
                    boxWidth: 10,
                    padding: 10,
                    fontSize: 11
                }
            },
            tooltips: {
                backgroundColor: '#1f2429',
                borderColor: '#383f47',
                borderWidth: 1,
                titleFontColor: '#eceff4',
                bodyFontColor: '#eceff4',
                cornerRadius: 4,
                callbacks: {
                    label: function(tooltipItem, data) {
                        var dataset = data.datasets[tooltipItem.datasetIndex];
                        var currentValue = dataset.data[tooltipItem.index];
                        return ' ' + data.labels[tooltipItem.index] + ': ' + new Intl.NumberFormat('id-ID').format(currentValue) + ' member';
                    }
                }
            }
        },
        plugins: [{
            afterDraw: function(chart) {
                var ctx = chart.chart.ctx;
                var dataset = chart.data.datasets[0];
                var meta = chart.getDatasetMeta(0);
                var total = dataset.data.reduce(function(a, b) { return a + b; }, 0);
                if (total <= 0) return;

                ctx.font = "600 10px 'Plus Jakarta Sans', Arial, sans-serif";
                ctx.fillStyle = "#ffffff";
                ctx.textAlign = "center";
                ctx.textBaseline = "middle";

                meta.data.forEach(function(element, index) {
                    var value = dataset.data[index];
                    var pctNum = Math.round((value / total) * 100);
                    if (pctNum >= 6) {
                        var position = element.tooltipPosition();
                        ctx.fillText(pctNum + "%", position.x, position.y);
                    }
                });
            }
        }]
    });
}

// ==========================================
// 1. LOGIKA TARGET & REALISASI MR (UTAMA)
// ==========================================
function loadMemberData() {
    var tglLengkap = $('#filter_tanggal').val(); 
    
    if(tglLengkap) {
        var parts = tglLengkap.split('-'); 
        var year = parts[0];
        var monthIndex = parseInt(parts[1]) - 1; 
        var namaBulan = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
        $('#judul_mr').text('Target & Realisasi MR (' + namaBulan[monthIndex] + ' ' + year + ')');
    }

    var tglIndo = tglLengkap.split('-').reverse().join('/');
    $('#th_harian').text('GET (' + tglIndo + ')');

    $.ajax({
    url: 'simul/api_table_getmember.php', 
    type: 'GET',
    data: { tanggal: tglLengkap },
    dataType: 'json',
    success: function(response) {
        var data = response.data_mr; 
        currentDataMR = data; 
        
        if(response.summary) {
            $('#info_total_member').text(new Intl.NumberFormat('id-ID').format(response.summary.total_member_all_time));
            $('#info_target_bulanan').text(new Intl.NumberFormat('id-ID').format(response.summary.target_bulan_ini));
        }
        
        var html = '';
        var no = 1;
        var totTarget = 0; var totGet = 0; var totHarian = 0;
        
        // VARIABEL BARU
        var totTargetPB = 0; var totJmlPB = 0; var totRupiah = 0;
        var totJmlAdt = 0; var totJmlCod = 0; 
        var totRupiahAdt = 0; var totRupiahCod = 0;
        
        var chartLabels = []; var chartData = [];

        if(data && data.length > 0) {
            $.each(data, function(key, item) {
                var target = parseInt(item.target);
                var realisasi = parseInt(item.jmlh_get);
                var harian = parseInt(item.get_harian);
                var persen = parseFloat(item.persen);
                var mrName = item.mr ? item.mr : 'UNDEFINED';
                var totalAllTime = parseInt(item.total_all_time); 
                
                // PARSING DATA BARU (PB)
                var target_pb = parseInt(item.target_pb) || 0;
                var jml_pb = parseInt(item.jml_pb) || 0;
                var jml_adt = parseInt(item.jml_adt) || 0;
                var jml_cod = parseInt(item.jml_cod) || 0;
                var rupiah_adt = parseFloat(item.rupiah_adt) || 0;
                var rupiah_cod = parseFloat(item.rupiah_cod) || 0;
                var rupiah_order = parseFloat(item.rupiah_order) || 0;
                var persen_pb = parseFloat(item.persen_pb) || 0;
                
                // Format rupiah IDR
                var formatRupiahAdt = new Intl.NumberFormat('id-ID').format(rupiah_adt);
                var formatRupiahCod = new Intl.NumberFormat('id-ID').format(rupiah_cod);
                var formatRupiah = new Intl.NumberFormat('id-ID').format(rupiah_order);

                totTarget += target;
                totGet += realisasi;
                totHarian += harian;
                
                // SUM PB
            totTargetPB += target_pb;
            totJmlPB += jml_pb;
            totJmlAdt += jml_adt;
            totJmlCod += jml_cod;
            totRupiahAdt += rupiah_adt;
            totRupiahCod += rupiah_cod;
            totRupiah += rupiah_order;

                chartLabels.push(mrName);
                chartData.push(totalAllTime); 

                // Styling GET
                var widthStyle = persen > 100 ? 100 : persen;
                if (widthStyle < 0) widthStyle = 0;
                var getBarCls = persen >= 80 ? 'is-ok' : (persen >= 50 ? '' : 'is-low');

                // Styling PB
                var widthStylePb = persen_pb > 100 ? 100 : persen_pb;
                if (widthStylePb < 0) widthStylePb = 0;
                var pbBarCls = persen_pb >= 80 ? 'is-ok' : 'is-pb';

                var harianSign = harian > 0 ? '+' : '';
                var harianClass = harian > 0 ? 'mr-val-pos' : 'text-muted';

                html += '<tr>';
                html += '<td class="text-center text-muted mr-nowrap">' + no++ + '</td>';
                html += '<td class="font-weight-bold mr-nowrap">' + mrName + '</td>';
                html += '<td class="text-right text-muted mr-nowrap">' + target + '</td>';
                html += '<td class="text-right mr-nowrap"><button type="button" class="mr-num-link" onclick="showDetailMember(\'' + mrName + '\')" title="Lihat daftar member ' + mrName + '">' + realisasi + '</button></td>';
                html += '<td class="text-right text-muted mr-nowrap">' + target_pb + '</td>';
                html += '<td class="text-right font-weight-bold mr-nowrap">' + jml_pb + '</td>';
                html += '<td class="text-right text-muted mr-nowrap">' + jml_adt + '</td>';
                html += '<td class="text-right text-muted mr-nowrap">' + jml_cod + '</td>';
                html += '<td class="text-right text-muted mr-nowrap">Rp ' + formatRupiahAdt + '</td>';
                html += '<td class="text-right text-muted mr-nowrap">Rp ' + formatRupiahCod + '</td>';
                html += '<td class="text-right font-weight-bold mr-nowrap">Rp ' + formatRupiah + '</td>';
                html += '<td class="mr-nowrap"><div class="mr-bar-wrap"><span class="mr-bar-label">' + persen_pb + '%</span><div class="mr-bar-track"><div class="mr-bar-fill ' + pbBarCls + '" style="width:' + widthStylePb + '%"></div></div></div></td>';
                html += '<td class="mr-nowrap"><div class="mr-bar-wrap"><span class="mr-bar-label">' + persen + '%</span><div class="mr-bar-track"><div class="mr-bar-fill ' + getBarCls + '" style="width:' + widthStyle + '%"></div></div></div></td>';
                html += '<td class="mr-col-daily text-right mr-nowrap ' + harianClass + '">' + harianSign + harian + '</td>';
                html += '</tr>';
            });

            // Perhitungan Total (Grand Total)
            var totPersen = totTarget > 0 ? Math.round((totGet / totTarget) * 100) : (totGet > 0 ? 100 : 0);
            var totWidthStyle = totPersen > 100 ? 100 : totPersen;
            var totGetBarCls = totPersen >= 80 ? 'is-ok' : (totPersen >= 50 ? '' : 'is-low');

            // Perhitungan Total PB Baru
            var totPersenPb = totTargetPB > 0 ? Math.round((totJmlPB / totTargetPB) * 100) : (totJmlPB > 0 ? 100 : 0);
            var totWidthStylePb = totPersenPb > 100 ? 100 : totPersenPb;
            var totPbBarCls = totPersenPb >= 80 ? 'is-ok' : 'is-pb';

            var formatTotRupiahAdt = new Intl.NumberFormat('id-ID').format(totRupiahAdt);
            var formatTotRupiahCod = new Intl.NumberFormat('id-ID').format(totRupiahCod);
            var formatTotRupiah = new Intl.NumberFormat('id-ID').format(totRupiah);

            $('#body_target_mr').html(html);

            var footerHtml = '<tr>';
            footerHtml += '<td colspan="2" class="mr-nowrap">Total</td>';
            footerHtml += '<td class="text-right mr-nowrap">' + totTarget + '</td>';
            footerHtml += '<td class="text-right mr-nowrap">' + totGet + '</td>';
            footerHtml += '<td class="text-right text-muted mr-nowrap">' + totTargetPB + '</td>';
            footerHtml += '<td class="text-right mr-nowrap">' + totJmlPB + '</td>';
            footerHtml += '<td class="text-right mr-nowrap">' + totJmlAdt + '</td>';
            footerHtml += '<td class="text-right mr-nowrap">' + totJmlCod + '</td>';
            footerHtml += '<td class="text-right mr-nowrap">Rp ' + formatTotRupiahAdt + '</td>';
            footerHtml += '<td class="text-right mr-nowrap">Rp ' + formatTotRupiahCod + '</td>';
            footerHtml += '<td class="text-right mr-val-pos mr-nowrap">Rp ' + formatTotRupiah + '</td>';
            footerHtml += '<td class="mr-nowrap"><div class="mr-bar-wrap"><span class="mr-bar-label">' + totPersenPb + '%</span><div class="mr-bar-track"><div class="mr-bar-fill ' + totPbBarCls + '" style="width:' + totWidthStylePb + '%"></div></div></div></td>';
            footerHtml += '<td class="mr-nowrap"><div class="mr-bar-wrap"><span class="mr-bar-label">' + totPersen + '%</span><div class="mr-bar-track"><div class="mr-bar-fill ' + totGetBarCls + '" style="width:' + totWidthStyle + '%"></div></div></div></td>';
            footerHtml += '<td class="text-right mr-val-pos mr-nowrap">+' + totHarian + '</td></tr>';

            $('#foot_target_mr').html(footerHtml);

            renderDonutChart(chartLabels, chartData);

        } else {
                $('#body_target_mr').html('<tr><td colspan="14" class="text-center text-muted p-4">Belum ada data pada tanggal ini.</td></tr>');
                $('#foot_target_mr').html('');
                $('#info_total_member').text('0'); $('#info_target_bulanan').text('0');
                if (mrDonutChart != null) mrDonutChart.destroy();
            }
        },
        error: function(xhr, status, error) {
            console.error("Error load data:", error);
            $('#body_target_mr').html('<tr><td colspan="14" class="text-center text-danger p-4">Gagal memuat data MR.</td></tr>');
        }
    });
}

// ==========================================
// KODE LAINNYA DIBAWAH SINI SAMA AJA KAYA SEBELUMNYA
// ==========================================


// ==========================================
// 1.B LOGIKA PERBANDINGAN GET MEMBER PER MR
// ==========================================
function resetGETRangeThisMonth() {
    var now = new Date();
    var day = ("0" + now.getDate()).slice(-2);
    var month = ("0" + (now.getMonth() + 1)).slice(-2);
    var year = now.getFullYear();
    
    var today = year + "-" + month + "-" + day;
    var firstDay = year + "-" + month + "-01";
    
    $('#get_start_date').val(firstDay);
    $('#get_end_date').val(today);
    loadGETComparison();
}

function loadGETComparison() {
    var start = $('#get_start_date').val();
    var end   = $('#get_end_date').val();

    if (!start || !end) {
        alert("Harap pilih tanggal awal dan akhir untuk filter range GET.");
        return;
    }

    if (start > end) {
        alert("Tanggal awal tidak boleh lebih besar dari tanggal akhir.");
        return;
    }

    $('#body_rank_get_mr').html('<tr><td colspan="3" class="text-center p-3 text-muted"><div class="spinner-border spinner-border-sm text-info"></div> Memuat peringkat...</td></tr>');

    $.ajax({
        url: 'simul/api_get_perbandingan_get_mr.php',
        type: 'GET',
        data: { start: start, end: end },
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                var summary = response.summary;
                var list = response.data;
                globalGetChartData = list;

                // Update info cards / summary widgets
                $('#widget_get_total').text(new Intl.NumberFormat('id-ID').format(summary.total_get));
                $('#widget_get_top_mr').text(summary.top_salesman + ' (' + summary.top_get + ')');
                $('#widget_get_avg').text(summary.avg_per_mr);
                $('#widget_get_sales_count').text(summary.total_mr);
                $('#badge_periode_range').text(summary.start_display + ' - ' + summary.end_display);

                var subtitle = 'Periode ' + summary.start_display + ' s/d ' + summary.end_display + ' (' + summary.total_get + ' member)';
                $('#get_chart_subtitle').text(subtitle);

                // Siapkan data untuk Bar Chart
                var chartLabels = [];
                var chartValues = [];

                $.each(list, function(idx, item) {
                    chartLabels.push(item.salesman);
                    chartValues.push(item.total_get);
                });

                renderGetBarChart(chartLabels, chartValues, list, summary);
                renderRankGetTable(list, summary);
            } else {
                console.error("Error API GET:", response.message);
                $('#body_rank_get_mr').html('<tr><td colspan="3" class="text-center text-danger p-3">' + response.message + '</td></tr>');
            }
        },
        error: function(xhr, status, error) {
            console.error("Gagal load perbandingan GET:", error);
            $('#body_rank_get_mr').html('<tr><td colspan="3" class="text-center text-danger p-3">Gagal memuat data GET.</td></tr>');
        }
    });
}

function renderGetBarChart(labels, data, fullData, summary) {
    var canvas = document.getElementById('barChartGetMR');
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    if (mrGetBarChart != null) {
        mrGetBarChart.destroy();
    }

    var maxVal = data.length > 0 ? Math.max.apply(null, data) : 0;
    
    // Warna batang: top performer warna Gold/Amber gradasi, lainnya Cyan/Teal
    var bgColors = [];
    var borderColors = [];

    for (var i = 0; i < data.length; i++) {
        if (data[i] === maxVal && maxVal > 0) {
            bgColors.push('rgba(217, 155, 56, 0.85)');
            borderColors.push('#d99b38');
        } else {
            bgColors.push('rgba(56, 152, 236, 0.82)');
            borderColors.push('#3898ec');
        }
    }

    mrGetBarChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'GET Member',
                data: data,
                backgroundColor: bgColors,
                borderColor: borderColors,
                borderWidth: 1,
                hoverBackgroundColor: 'rgba(88, 166, 255, 0.95)',
                hoverBorderColor: '#eceff4'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: {
                display: false
            },
            tooltips: {
                backgroundColor: '#1f2429',
                titleFontColor: '#eceff4',
                titleFontStyle: 'bold',
                bodyFontColor: '#eceff4',
                borderColor: '#383f47',
                borderWidth: 1,
                cornerRadius: 4,
                xPadding: 10,
                yPadding: 8,
                callbacks: {
                    title: function(items, d) {
                        return 'MR: ' + items[0].xLabel;
                    },
                    label: function(item, d) {
                        var val = item.yLabel;
                        var mrItem = fullData[item.index];
                        var kontribusi = mrItem ? mrItem.kontribusi : 0;
                        return [
                            ' GET: ' + val + ' member',
                            ' Kontribusi: ' + kontribusi + '%'
                        ];
                    }
                }
            },
            scales: {
                xAxes: [{
                    gridLines: {
                        display: false
                    },
                    ticks: {
                        fontColor: '#9aa2ad',
                        fontSize: 11
                    }
                }],
                yAxes: [{
                    gridLines: {
                        color: 'rgba(255, 255, 255, 0.06)',
                        zeroLineColor: 'rgba(255, 255, 255, 0.12)'
                    },
                    ticks: {
                        fontColor: '#9aa2ad',
                        fontSize: 11,
                        beginAtZero: true,
                        precision: 0,
                        suggestedMax: maxVal > 0 ? maxVal + Math.ceil(maxVal * 0.15) + 1 : 5
                    }
                }]
            },
            onClick: function(evt, elements) {
                if (elements && elements.length > 0) {
                    var idx = elements[0]._index;
                    var salesman = labels[idx];
                    showDetailMemberRange(salesman);
                }
            },
            hover: {
                onHover: function(e, el) {
                    var cvs = document.getElementById('barChartGetMR');
                    if (cvs) cvs.style.cursor = el[0] ? 'pointer' : 'default';
                }
            }
        },
        plugins: [{
            afterDatasetsDraw: function(chart) {
                var c = chart.chart.ctx;
                chart.data.datasets.forEach(function(dataset, i) {
                    var meta = chart.getDatasetMeta(i);
                    if (!meta.hidden) {
                        meta.data.forEach(function(element, index) {
                            var dataVal = dataset.data[index];
                            var pos = element.tooltipPosition();
                            c.save();
                            c.font = "600 11px 'Plus Jakarta Sans', Arial, sans-serif";
                            c.fillStyle = "#eceff4";
                            c.textAlign = "center";
                            c.textBaseline = "bottom";
                            c.fillText(dataVal, pos.x, pos.y - 4);
                            c.restore();
                        });
                    }
                });
            }
        }]
    });
}

function renderRankGetTable(list, summary) {
    var html = '';
    if (!list || list.length === 0) {
        html = '<tr><td colspan="3" class="text-center text-muted p-4">Tidak ada data di periode ini.</td></tr>';
        $('#body_rank_get_mr').html(html);
        return;
    }

    $.each(list, function(idx, item) {
        var rankNo = idx + 1;
        var isTop = (rankNo === 1 && item.total_get > 0);
        var barCls = isTop ? 'is-pb' : '';

        html += '<tr>';
        html += '  <td style="width:30px"><span class="mr-rank-no ' + (isTop ? 'is-top' : '') + '">' + rankNo + '</span></td>';
        html += '  <td>';
        html += '    <div class="d-flex justify-content-between align-items-baseline" style="font-size:0.82rem">';
        html += '      <span class="font-weight-bold">' + item.salesman + '</span>';
        html += '      <span class="text-muted" style="font-size:0.73rem">' + item.kontribusi + '%</span>';
        html += '    </div>';
        html += '    <div class="mr-bar-track mt-1"><div class="mr-bar-fill ' + barCls + '" style="width:' + item.kontribusi + '%"></div></div>';
        html += '  </td>';
        html += '  <td class="text-right mr-nowrap" style="width:92px">';
        html += '    <button type="button" class="mr-num-link" onclick="showDetailMemberRange(\'' + item.salesman + '\')" title="Lihat detail member ' + item.salesman + '">' + item.total_get + ' mbr</button>';
        html += '  </td>';
        html += '</tr>';
    });

    $('#body_rank_get_mr').html(html);
}

function showDetailMemberRange(salesmanName) {
    var start = $('#get_start_date').val();
    var end   = $('#get_end_date').val();
    showDetailMember(salesmanName, start, end);
}

function loadPBComparison() {
    var start = $('#pb_start_date').val();
    var end   = $('#pb_end_date').val();

    if(!start || !end) {
        alert("Harap pilih tanggal awal dan akhir.");
        return;
    }

    $('#body_pb_mr').html('<tr><td colspan="7" class="text-center p-4">Sedang memuat data... <div class="spinner-border spinner-border-sm text-info"></div></td></tr>');

    $.ajax({
        url: 'simul/api_get_perbandingan_pb_mr.php',
        type: 'GET',
        data: { start: start, end: end },
        dataType: 'json',
        success: function(data) {
            var html = '';
            var no = 1;

            if(data.length > 0) {
                $.each(data, function(key, item) {
                    var totalRange = parseInt(item.total_range);
                    var validRange = parseInt(item.valid_range);
                    var batalRange = parseInt(item.batal_range);
                    
                    var totalToday = parseInt(item.total_today);
                    var validToday = parseInt(item.valid_today); 

                    var persen = parseFloat(item.persen);
                    var mrName = item.salesman;

                    var barCls = persen >= 90 ? 'is-ok' : (persen >= 70 ? 'is-warn' : 'is-low');

                    html += '<tr>';
                    html += '<td class="text-center text-muted mr-nowrap">' + no++ + '</td>';
                    html += '<td class="font-weight-bold mr-nowrap">' + mrName + '</td>';

                    var todayClass = totalToday > 0 ? 'mr-val-warn font-weight-bold' : 'text-muted';
                    var todaySign = totalToday > 0 ? '+' : '';
                    html += '<td class="text-right mr-nowrap">';
                    html += '  <span class="' + todayClass + '">' + todaySign + totalToday + '</span>';
                    html += '  <div class="text-muted" style="font-size:0.71rem">Valid ' + validToday + '</div>';
                    html += '</td>';

                    html += '<td class="text-right font-weight-bold mr-nowrap">' + totalRange + '</td>';
                    html += '<td class="text-right mr-val-pos mr-nowrap">' + validRange + '</td>';
                    html += '<td class="text-right ' + (batalRange > 0 ? 'mr-val-neg' : 'text-muted') + ' mr-nowrap">' + batalRange + '</td>';

                    html += '<td>';
                    html += '  <div class="mr-bar-wrap"><span class="mr-bar-label">' + persen + '% valid</span>';
                    html += '  <div class="mr-bar-track"><div class="mr-bar-fill ' + barCls + '" style="width:' + persen + '%"></div></div></div>';
                    html += '</td></tr>';
                });
                $('#body_pb_mr').html(html);
            } else {
                $('#body_pb_mr').html('<tr><td colspan="7" class="text-center text-muted p-5">Tidak ada data pada periode ini.</td></tr>');
            }
        },
        error: function(xhr, status, error) {
            console.error("Error load PB:", error);
            $('#body_pb_mr').html('<tr><td colspan="7" class="text-center text-danger">Gagal memuat data.</td></tr>');
        }
    });
}

function loadMemberSleeper() {
    $('#body_sleeper').html('<tr><td colspan="10" class="text-center p-4">Sedang mencari data sleeper... <div class="spinner-border spinner-border-sm text-danger"></div></td></tr>');
    if($('#sleeper_subtitle').length) $('#sleeper_subtitle').text('Monitoring member tidak aktif belanja (Sleeper & Sleeper Kembali)');

    $.ajax({
        url: 'simul/api_get_member_sleeper.php', 
        type: 'GET', 
        dataType: 'json',
        success: function(response) {
            if(response.status === 'success') {
                globalSleeperData = response.data;
                populateSleeperFilters(globalSleeperData);
                currentSleeperPage = 1; 
                renderSleeperTable();
            } else { 
                $('#body_sleeper').html('<tr><td colspan="10" class="text-center text-danger">Error: ' + response.message + '</td></tr>'); 
            }
        },
        error: function(xhr, status, error) { 
            $('#body_sleeper').html('<tr><td colspan="10" class="text-center text-danger">Gagal memuat data sleeper. Periksa koneksi/API.</td></tr>'); 
        }
    });
}

function populateSleeperFilters(data) {
    // 1. Populate Salesman Filter
    var salesmanSet = new Set();
    var bulanSet = new Set();
    $.each(data, function(i, item){ 
        if(item.no_salesman) salesmanSet.add(item.no_salesman); 
        if(item.bulan_tidur_sekarang !== undefined && item.bulan_tidur_sekarang !== null) {
            bulanSet.add(parseInt(item.bulan_tidur_sekarang, 10));
        }
    });

    var selectSalesHtml = '<option value="ALL">SEMUA</option>';
    var sortedSales = Array.from(salesmanSet).sort();
    sortedSales.forEach(function(sales) { 
        selectSalesHtml += '<option value="'+sales+'">'+sales+'</option>'; 
    });
    $('#sleeper_salesman_filter').html(selectSalesHtml).val('ALL');

    // 2. Populate Bulan Tidur Filter
    var selectBulanHtml = '<option value="ALL">SEMUA BULAN</option>';
    var sortedBulan = Array.from(bulanSet).sort(function(a, b) { return a - b; });
    sortedBulan.forEach(function(bln) {
        selectBulanHtml += '<option value="'+bln+'">'+bln+' Bulan</option>';
    });
    $('#sleeper_bulan_filter').html(selectBulanHtml).val('ALL');

    // Reset status filter ke ALL jika ada
    if($('#sleeper_status_filter').length) {
        $('#sleeper_status_filter').val('ALL');
    }
}

// Alias for backwards compatibility
function populateSalesmanFilter(data) {
    populateSleeperFilters(data);
}

function getFilteredSleeperData() {
    var selectedStatus = $('#sleeper_status_filter').val() || 'ALL';
    var selectedBulan = $('#sleeper_bulan_filter').val() || 'ALL';
    var selectedSales = $('#sleeper_salesman_filter').val() || 'ALL';

    return globalSleeperData.filter(function(item) {
        if (selectedStatus !== 'ALL' && item.status_saat_ini !== selectedStatus) {
            return false;
        }
        if (selectedBulan !== 'ALL' && String(item.bulan_tidur_sekarang) !== String(selectedBulan)) {
            return false;
        }
        if (selectedSales !== 'ALL' && item.no_salesman !== selectedSales) {
            return false;
        }
        return true;
    });
}

function applySleeperFilter() {
    currentSleeperPage = 1;
    renderSleeperTable();
}

function renderSleeperTable() {
    var filteredData = getFilteredSleeperData();
    var totalItems = filteredData.length;

    if (totalItems === 0) {
        $('#body_sleeper').html('<tr><td colspan="10" class="text-center text-muted p-5">Tidak ditemukan data member sleeper dengan filter yang dipilih.</td></tr>');
        $('#sleeperPaginationControls').html(''); 
        $('#sleeperPageInfo').text(''); 
        return;
    }

    var totalPages = Math.ceil(totalItems / sleeperItemsPerPage);
    if (currentSleeperPage > totalPages) currentSleeperPage = 1;
    var startIndex = (currentSleeperPage - 1) * sleeperItemsPerPage;
    var endIndex = startIndex + sleeperItemsPerPage;
    var slicedData = filteredData.slice(startIndex, endIndex);
    var html = '';
    
    $.each(slicedData, function(i, item){
        var actualNo = startIndex + i + 1;
        var omzetVal = parseFloat(item.total_sales) || 0;
        var omzetFormatted = new Intl.NumberFormat('id-ID').format(omzetVal);
        
        var statusBadge = '';
        if (item.status_saat_ini === 'Sleeper Kembali') {
            statusBadge = '<span class="mr-tag mr-tag-return">Sleeper Kembali</span>';
        } else {
            statusBadge = '<span class="mr-tag mr-tag-sleeper">Sleeper</span>';
        }

        var tglRegis = item.tgl_registrasi ? item.tgl_registrasi : '-';
        var tglBelanja = item.tgl_struk_terakhir ? item.tgl_struk_terakhir : '<span class="text-muted">Belum belanja</span>';
        var alamatText = item.alamat ? item.alamat : '-';
        var salesmanBadge = item.no_salesman ? '<span class="mr-tag">' + item.no_salesman + '</span>' : '-';

        html += '<tr>';
        html += '<td class="text-center text-muted mr-nowrap">' + actualNo + '</td>';
        html += '<td class="mr-code font-weight-bold mr-nowrap">' + item.kdmember + '</td>';
        html += '<td class="font-weight-bold">' + item.nama_member + '</td>';
        html += '<td class="small text-muted" style="line-height:1.3; max-width:240px;">' + alamatText + '</td>';
        html += '<td class="mr-nowrap text-muted">' + tglRegis + '</td>';
        html += '<td class="mr-nowrap">' + tglBelanja + '</td>';
        html += '<td class="text-right mr-nowrap mr-val-warn font-weight-bold">' + item.bulan_tidur_sekarang + ' bln</td>';
        html += '<td class="text-center mr-nowrap">' + salesmanBadge + '</td>';
        html += '<td class="text-center mr-nowrap">' + statusBadge + '</td>';
        html += '<td class="text-right mr-nowrap font-weight-bold">Rp ' + omzetFormatted + '</td>';
        html += '</tr>';
    });

    $('#body_sleeper').html(html);
    var showEnd = endIndex > totalItems ? totalItems : endIndex;
    $('#sleeperPageInfo').text('Menampilkan ' + (startIndex + 1) + '–' + showEnd + ' dari ' + totalItems + ' member');
    renderSleeperPagination(totalItems);
}

function renderSleeperPagination(totalItems) {
    var totalPages = Math.ceil(totalItems / sleeperItemsPerPage);
    if (totalPages <= 1) { $('#sleeperPaginationControls').html(''); return; }
    var html = '<ul class="mr-pagination">';
    var prevDisabled = currentSleeperPage === 1 ? 'disabled' : '';
    html += '<li class="mr-page-item ' + prevDisabled + '"><button type="button" class="mr-page-btn" ' + (prevDisabled ? 'disabled' : 'onclick="changeSleeperPage(' + (currentSleeperPage - 1) + ')"') + '>&lsaquo;</button></li>';
    var startPage = Math.max(1, currentSleeperPage - 2); var endPage = Math.min(totalPages, currentSleeperPage + 2);
    for (var i = startPage; i <= endPage; i++) {
        var activeClass = i === currentSleeperPage ? 'active' : '';
        html += '<li class="mr-page-item ' + activeClass + '"><button type="button" class="mr-page-btn" onclick="changeSleeperPage(' + i + ')">' + i + '</button></li>';
    }
    var nextDisabled = currentSleeperPage === totalPages ? 'disabled' : '';
    html += '<li class="mr-page-item ' + nextDisabled + '"><button type="button" class="mr-page-btn" ' + (nextDisabled ? 'disabled' : 'onclick="changeSleeperPage(' + (currentSleeperPage + 1) + ')"') + '>&rsaquo;</button></li></ul>';
    $('#sleeperPaginationControls').html(html);
}

function changeSleeperPage(newPage) {
    var filteredData = getFilteredSleeperData();
    var totalItems = filteredData.length; 
    var totalPages = Math.ceil(totalItems / sleeperItemsPerPage);
    if (newPage < 1 || newPage > totalPages) return;
    currentSleeperPage = newPage; 
    renderSleeperTable();
}

function exportSleeperExcel() {
    var dataToExport = getFilteredSleeperData();
    if(!dataToExport || dataToExport.length === 0) { 
        alert("Tidak ada data member sleeper untuk diexport."); 
        return; 
    }

    var exportData = dataToExport.map(function(item, idx) {
        return {
            "No": idx + 1,
            "Kode Member": item.kdmember,
            "Nama Member": item.nama_member,
            "Alamat": item.alamat || '-',
            "Tgl Registrasi": item.tgl_registrasi || '-',
            "Belanja Terakhir": item.tgl_struk_terakhir || 'Belum Belanja',
            "Bulan Tidur": parseInt(item.bulan_tidur_sekarang, 10) || 0,
            "Salesman": item.no_salesman || '-',
            "Status": item.status_saat_ini,
            "Total Sales": parseFloat(item.total_sales) || 0
        };
    });

    var ws = XLSX.utils.json_to_sheet(exportData);

    // Atur lebar kolom agar rapi di Excel
    ws['!cols'] = [
        { wch: 6 },  // No
        { wch: 12 }, // Kode Member
        { wch: 32 }, // Nama Member
        { wch: 45 }, // Alamat
        { wch: 15 }, // Tgl Registrasi
        { wch: 16 }, // Belanja Terakhir
        { wch: 13 }, // Bulan Tidur
        { wch: 11 }, // Salesman
        { wch: 18 }, // Status
        { wch: 18 }  // Total Sales
    ];

    // Deteksi header kolom untuk formatting cell
    var range = XLSX.utils.decode_range(ws['!ref']);
    var colHeaders = {};
    for (var C = range.s.c; C <= range.e.c; ++C) {
        var headerCell = ws[XLSX.utils.encode_cell({r: range.s.r, c: C})];
        if (headerCell && headerCell.v) {
            colHeaders[headerCell.v] = C;
        }
    }

    // Set tipe numerik (t: 'n') dan format koma ribuan (z: '#,##0')
    // Memungkinkan user menghitung (SUM) dan klik icon koma di Excel langsung
    for (var R = range.s.r + 1; R <= range.e.r; ++R) {
        if (colHeaders["Total Sales"] !== undefined) {
            var cellSales = ws[XLSX.utils.encode_cell({r: R, c: colHeaders["Total Sales"]})];
            if (cellSales) {
                cellSales.t = 'n';
                cellSales.v = parseFloat(cellSales.v) || 0;
                cellSales.z = '#,##0';
            }
        }
        if (colHeaders["Bulan Tidur"] !== undefined) {
            var cellBulan = ws[XLSX.utils.encode_cell({r: R, c: colHeaders["Bulan Tidur"]})];
            if (cellBulan) {
                cellBulan.t = 'n';
                cellBulan.v = parseInt(cellBulan.v, 10) || 0;
                cellBulan.z = '#,##0';
            }
        }
        if (colHeaders["No"] !== undefined) {
            var cellNo = ws[XLSX.utils.encode_cell({r: R, c: colHeaders["No"]})];
            if (cellNo) {
                cellNo.t = 'n';
                cellNo.v = parseInt(cellNo.v, 10) || 0;
            }
        }
    }

    var wb = XLSX.utils.book_new(); 
    XLSX.utils.book_append_sheet(wb, ws, "Member Sleeper");

    var dateString = new Date().toISOString().split('T')[0];
    var selStatus = $('#sleeper_status_filter').val() || 'ALL';
    var selBulan = $('#sleeper_bulan_filter').val() || 'ALL';
    var selSales = $('#sleeper_salesman_filter').val() || 'ALL';

    var suffixParts = [];
    if (selStatus !== 'ALL') suffixParts.push(selStatus.replace(/\s+/g, '_'));
    if (selBulan !== 'ALL') suffixParts.push(selBulan + 'Bln');
    if (selSales !== 'ALL') suffixParts.push(selSales);
    var suffix = suffixParts.length > 0 ? '_' + suffixParts.join('_') : '_ALL';

    XLSX.writeFile(wb, 'Laporan_Member_Sleeper' + suffix + '_' + dateString + '.xlsx');
}

function showDetailMember(salesmanName, startDate, endDate) {
    var ajaxData = { salesman: salesmanName };
    var labelPeriode = '';

    if (startDate && endDate) {
        ajaxData.start = startDate;
        ajaxData.end = endDate;
        var startFormatted = startDate.split('-').reverse().join('/');
        var endFormatted   = endDate.split('-').reverse().join('/');
        labelPeriode = ' (' + startFormatted + ' s/d ' + endFormatted + ')';
    } else {
        var tglLengkap = $('#filter_tanggal').val();
        ajaxData.tanggal = tglLengkap;
        if (tglLengkap) {
            var parts = tglLengkap.split('-');
            labelPeriode = ' (Bulan ' + parts[0] + '-' + parts[1] + ')';
        }
    }
    
    $('#modalDetailTitle').text('Detail Member: ' + salesmanName + labelPeriode);
    $('#body_detail_member').html('<tr><td colspan="5" class="text-center p-3">Sedang memuat data... <div class="spinner-border spinner-border-sm" role="status"></div></td></tr>');
    $('#paginationControls').html(''); 
    $('#pageInfo').text(''); 

    // FIX BUG MODAL KETUMPUK BACKDROP: Tambahin .appendTo("body")
    $('#modalDetailMember').appendTo("body").modal('show');

    $.ajax({
        url: 'simul/api_detail_getmember.php',
        type: 'GET',
        data: ajaxData,
        dataType: 'json',
        success: function(data) {
            globalDetailData = data;
            currentDetailPage = 1;
            renderDetailTable();
        },
        error: function(xhr, status, error) {
            console.error("Error detail:", error);
            $('#body_detail_member').html('<tr><td colspan="5" class="text-center text-danger p-3">Gagal mengambil data detail.</td></tr>');
        }
    });
}

function renderDetailTable() {
    var data = globalDetailData; var totalItems = data.length;
    if (totalItems === 0) {
        $('#body_detail_member').html('<tr><td colspan="5" class="text-center p-3 text-muted">Tidak ada data detail member bulan ini.</td></tr>');
        $('#paginationControls').html(''); $('#pageInfo').text('0 data'); return;
    }
    var startIndex = (currentDetailPage - 1) * itemsPerPage; var endIndex = startIndex + itemsPerPage;
    var slicedData = data.slice(startIndex, endIndex); var html = '';
    
    $.each(slicedData, function(i, item){
        var actualNo = startIndex + i + 1;
        html += '<tr><td class="text-center text-muted mr-nowrap">' + actualNo + '</td>';
        html += '<td class="mr-code font-weight-bold mr-nowrap">' + item.kode + '</td>';
        html += '<td class="font-weight-bold">' + item.nama + '</td>';
        html += '<td class="small text-muted" style="line-height:1.3;">' + item.alamat + '</td>';
        html += '<td class="mr-nowrap text-muted">' + item.tgl_reg + '</td></tr>';
    });
    $('#body_detail_member').html(html);
    var showEnd = endIndex > totalItems ? totalItems : endIndex;
    $('#pageInfo').text('Menampilkan ' + (startIndex + 1) + '–' + showEnd + ' dari ' + totalItems + ' data');
    renderPaginationControls(totalItems);
}

function renderPaginationControls(totalItems) {
    var totalPages = Math.ceil(totalItems / itemsPerPage);
    if (totalPages <= 1) { $('#paginationControls').html(''); return; }
    var html = '<ul class="mr-pagination">';
    var prevDisabled = currentDetailPage === 1 ? 'disabled' : '';
    html += '<li class="mr-page-item ' + prevDisabled + '"><button type="button" class="mr-page-btn" ' + (prevDisabled ? 'disabled' : 'onclick="changeDetailPage(' + (currentDetailPage - 1) + ')"') + '>&lsaquo;</button></li>';
    var startPage = Math.max(1, currentDetailPage - 2); var endPage = Math.min(totalPages, currentDetailPage + 2);
    for (var i = startPage; i <= endPage; i++) {
        var activeClass = i === currentDetailPage ? 'active' : '';
        html += '<li class="mr-page-item ' + activeClass + '"><button type="button" class="mr-page-btn" onclick="changeDetailPage(' + i + ')">' + i + '</button></li>';
    }
    var nextDisabled = currentDetailPage === totalPages ? 'disabled' : '';
    html += '<li class="mr-page-item ' + nextDisabled + '"><button type="button" class="mr-page-btn" ' + (nextDisabled ? 'disabled' : 'onclick="changeDetailPage(' + (currentDetailPage + 1) + ')"') + '>&rsaquo;</button></li></ul>';
    $('#paginationControls').html(html);
}

function changeDetailPage(newPage) {
    var totalItems = globalDetailData.length; var totalPages = Math.ceil(totalItems / itemsPerPage);
    if (newPage < 1 || newPage > totalPages) return;
    currentDetailPage = newPage; renderDetailTable(); 
}

function exportToExcel() {
    var table = document.getElementById("table_target_mr");
    var wb = XLSX.utils.table_to_book(table, {sheet: "Laporan MR", raw: true});
    var dateString = new Date().toISOString().split('T')[0];
    XLSX.writeFile(wb, 'Laporan_MR_' + dateString + '.xlsx');
}