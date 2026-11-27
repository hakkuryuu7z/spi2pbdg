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
                backgroundColor: ['#00c9a7', '#f6d365', '#ff5e62', '#36A2EB', '#FFCE56', '#9966FF'],
                borderWidth: 2,
                borderColor: '#252538' // Sesuain sama background lu
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutoutPercentage: 60, // Bikin lubangnya agak pas
            legend: {
                position: 'right',
                labels: { fontColor: '#d1d1d1', boxWidth: 12, padding: 15 }
            },
            tooltips: {
                callbacks: {
                    label: function(tooltipItem, data) {
                        var dataset = data.datasets[tooltipItem.datasetIndex];
                        var currentValue = dataset.data[tooltipItem.index];
                        return data.labels[tooltipItem.index] + ": " + currentValue + " Member";
                    }
                }
            }
        },
        // INI PLUGIN AJAIB BUAT NAMPILIN TEKS DI DALAM CHART
        plugins: [{
            afterDraw: function(chart) {
                var ctx = chart.chart.ctx;
                var dataset = chart.data.datasets[0];
                var meta = chart.getDatasetMeta(0);
                var total = dataset.data.reduce(function(a, b) { return a + b; }, 0);

                ctx.font = "bold 11px Arial";
                ctx.fillStyle = "#ffffff";
                ctx.textAlign = "center";
                ctx.textBaseline = "middle";

                meta.data.forEach(function(element, index) {
                    var value = dataset.data[index];
                    if (value > 0) {
                        var percentage = Math.round((value / total) * 100) + "%";
                        var position = element.tooltipPosition();
                        // Gambar bayangan text biar kebaca di warna terang
                        ctx.shadowColor = "rgba(0,0,0,0.5)";
                        ctx.shadowBlur = 4;
                        ctx.fillText(percentage, position.x, position.y);
                        ctx.shadowBlur = 0; // reset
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
        var namaBulan = ["JANUARI", "FEBRUARI", "MARET", "APRIL", "MEI", "JUNI", "JULI", "AGUSTUS", "SEPTEMBER", "OKTOBER", "NOVEMBER", "DESEMBER"];
        $('#judul_mr').html('Target & Realisasi MR <span class="text-warning"> - ' + namaBulan[monthIndex] + ' ' + year + '</span>');
    }

    var tglIndo = tglLengkap.split('-').reverse().join('-');
    $('#th_harian').text('GET HARI INI (' + tglIndo + ')');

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
                var progressClass = persen >= 80 ? 'high' : ''; 
                
                // Styling PB Baru
                var widthStylePb = persen_pb > 100 ? 100 : persen_pb;
                if (widthStylePb < 0) widthStylePb = 0;

                var harianSign = harian > 0 ? '+' : '';
                var harianClass = harian > 0 ? 'text-success' : 'text-muted';

                html += '<tr>';
                html += '<td class="text-center text-muted">' + no++ + '</td>';
                html += '<td><div class="font-weight-bold" style="color:#d1d1d1; font-size: 0.9rem;">' + mrName + '</div></td>';
                html += '<td class="text-center"><span class="text-value-main">' + target + '</span></td>';
                html += '<td class="text-center col-clickable" onclick="showDetailMember(\'' + mrName + '\')" title="Klik untuk lihat detail member"><span class="text-value-main">' + realisasi + '</span></td>';
                html += '<td class="text-center text-muted"><span style="font-size: 1rem;">' + target_pb + '</span></td>';
                html += '<td class="text-center font-weight-bold"><span class="text-info" style="font-size: 1.1rem;">' + jml_pb + '</span></td>';
                
                // ELEMENT BARU YANG DI-RENDER KE TABEL:
                html += '<td class="text-center text-light"><span style="font-size: 0.95rem;">' + jml_adt + '</span></td>';
                html += '<td class="text-center text-light"><span style="font-size: 0.95rem;">' + jml_cod + '</span></td>';
                html += '<td class="text-right text-light"><span style="font-size: 0.9rem;">Rp ' + formatRupiahAdt + '</span></td>';
                html += '<td class="text-right text-light"><span style="font-size: 0.9rem;">Rp ' + formatRupiahCod + '</span></td>';
                html += '<td class="text-right font-weight-bold"><span class="text-success" style="font-size: 1rem;">Rp ' + formatRupiah + '</span></td>';
                
                // KOLOM ACHIEV PB & GET
                html += '<td><div class="d-flex justify-content-between mb-1"><span class="percent-text text-warning">' + persen_pb + '%</span></div><div class="progress-track" style="background-color: rgba(255,193,7,0.1);"><div class="progress-fill" style="width: ' + widthStylePb + '%; background: linear-gradient(90deg, #ff9966, #ffc107);"></div></div></td>';
                html += '<td><div class="d-flex justify-content-between mb-1"><span class="percent-text">' + persen + '%</span></div><div class="progress-track"><div class="progress-fill ' + progressClass + '" style="width: ' + widthStyle + '%"></div></div></td>';
                html += '<td class="highlight-column text-center ' + harianClass + '"><span style="font-size:1.1rem">' + harianSign + harian + '</span></td>';
                html += '</tr>';
            });

            // Perhitungan Total (Grand Total)
            var totPersen = totTarget > 0 ? Math.round((totGet / totTarget) * 100) : (totGet > 0 ? 100 : 0);
            var totWidthStyle = totPersen > 100 ? 100 : totPersen;
            var totProgressClass = totPersen >= 80 ? 'high' : '';
            
            // Perhitungan Total PB Baru
            var totPersenPb = totTargetPB > 0 ? Math.round((totJmlPB / totTargetPB) * 100) : (totJmlPB > 0 ? 100 : 0);
            var totWidthStylePb = totPersenPb > 100 ? 100 : totPersenPb;

            var formatTotRupiahAdt = new Intl.NumberFormat('id-ID').format(totRupiahAdt);
            var formatTotRupiahCod = new Intl.NumberFormat('id-ID').format(totRupiahCod);
            var formatTotRupiah = new Intl.NumberFormat('id-ID').format(totRupiah);

            $('#body_target_mr').html(html);
            
            // FOOTER BARU (GRAND TOTAL) SESUAI URUTAN
            var footerHtml = '<tr class="footer-row" style="border-top: 2px solid #444; background-color: rgba(0,0,0,0.2); font-size:0.95rem;">';
            footerHtml += '<td colspan="2" class="text-right text-white font-weight-bold" style="padding-right:20px;">TOTAL AREA</td>';
            footerHtml += '<td class="text-center text-white font-weight-bold" style="font-size:1.1rem;">' + totTarget + '</td>';
            footerHtml += '<td class="text-center text-white font-weight-bold" style="font-size:1.1rem;">' + totGet + '</td>';
            footerHtml += '<td class="text-center text-muted font-weight-bold" style="font-size:1.1rem;">' + totTargetPB + '</td>';
            footerHtml += '<td class="text-center text-info font-weight-bold" style="font-size:1.1rem;">' + totJmlPB + '</td>';
            
            // FOOTER BARU
            footerHtml += '<td class="text-center text-white font-weight-bold" style="font-size:1rem;">' + totJmlAdt + '</td>';
            footerHtml += '<td class="text-center text-white font-weight-bold" style="font-size:1rem;">' + totJmlCod + '</td>';
            footerHtml += '<td class="text-right text-white font-weight-bold" style="font-size:1rem;">Rp ' + formatTotRupiahAdt + '</td>';
            footerHtml += '<td class="text-right text-white font-weight-bold" style="font-size:1rem;">Rp ' + formatTotRupiahCod + '</td>';
            footerHtml += '<td class="text-right text-success font-weight-bold" style="font-size:1.1rem;">Rp ' + formatTotRupiah + '</td>';

            footerHtml += '<td><div class="d-flex justify-content-between mb-1"><span class="percent-text text-warning">' + totPersenPb + '%</span></div><div class="progress-track" style="background-color: rgba(255,193,7,0.1);"><div class="progress-fill" style="width: ' + totWidthStylePb + '%; background: linear-gradient(90deg, #ff9966, #ffc107);"></div></div></td>';
            footerHtml += '<td><div class="d-flex justify-content-between mb-1"><span class="percent-text text-white">' + totPersen + '%</span></div><div class="progress-track" style="background-color: #555;"><div class="progress-fill ' + totProgressClass + '" style="width: ' + totWidthStyle + '%"></div></div></td>';
            footerHtml += '<td class="text-center text-success font-weight-bold" style="font-size:1.1rem;">+' + totHarian + '</td></tr>';
            
            $('#foot_target_mr').html(footerHtml);

            renderDonutChart(chartLabels, chartData);

        } else {
                $('#body_target_mr').html('<tr><td colspan="6" class="text-center text-muted p-5">Data tidak ditemukan untuk tanggal ini.</td></tr>');
                $('#foot_target_mr').html('');
                $('#info_total_member').text('0'); $('#info_target_bulanan').text('0');
                if (mrDonutChart != null) mrDonutChart.destroy();
            }
        },
        error: function(xhr, status, error) {
            console.error("Error load data:", error);
            $('#body_target_mr').html('<tr><td colspan="6" class="text-center text-danger">Gagal memuat data.</td></tr>');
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

                var subtitle = 'Grafik analisis perolehan member periode <span class="text-info font-weight-bold">' + summary.start_display + '</span> s/d <span class="text-info font-weight-bold">' + summary.end_display + '</span> (Total: ' + summary.total_get + ' Member)';
                $('#get_chart_subtitle').html(subtitle);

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
            bgColors.push('rgba(255, 193, 7, 0.85)');
            borderColors.push('#ffc107');
        } else {
            bgColors.push('rgba(0, 201, 167, 0.75)');
            borderColors.push('#00d2ff');
        }
    }

    mrGetBarChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Jumlah GET Member',
                data: data,
                backgroundColor: bgColors,
                borderColor: borderColors,
                borderWidth: 1.5,
                hoverBackgroundColor: 'rgba(0, 210, 255, 0.95)',
                hoverBorderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: {
                display: false
            },
            tooltips: {
                backgroundColor: 'rgba(20, 20, 35, 0.95)',
                titleFontColor: '#ffffff',
                titleFontStyle: 'bold',
                bodyFontColor: '#00d2ff',
                borderColor: '#444',
                borderWidth: 1,
                cornerRadius: 8,
                xPadding: 12,
                yPadding: 10,
                callbacks: {
                    title: function(items, d) {
                        return 'Salesman (MR): ' + items[0].xLabel;
                    },
                    label: function(item, d) {
                        var val = item.yLabel;
                        var mrItem = fullData[item.index];
                        var kontribusi = mrItem ? mrItem.kontribusi : 0;
                        return [
                            ' GET Member: ' + val + ' Member',
                            ' Kontribusi: ' + kontribusi + '%',
                            ' (Klik batang untuk lihat detail)'
                        ];
                    }
                }
            },
            scales: {
                xAxes: [{
                    gridLines: {
                        display: false,
                        color: 'rgba(255, 255, 255, 0.05)'
                    },
                    ticks: {
                        fontColor: '#e2e2e2',
                        fontStyle: 'bold',
                        fontSize: 12
                    }
                }],
                yAxes: [{
                    gridLines: {
                        color: 'rgba(255, 255, 255, 0.08)',
                        zeroLineColor: 'rgba(255, 255, 255, 0.2)'
                    },
                    ticks: {
                        fontColor: '#8f9bb3',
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
                            c.font = "bold 12px Arial";
                            c.fillStyle = "#ffffff";
                            c.textAlign = "center";
                            c.textBaseline = "bottom";
                            c.shadowColor = "rgba(0, 0, 0, 0.9)";
                            c.shadowBlur = 4;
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
        var badgeClass = 'badge-dark text-muted';
        var badgeText = '#' + rankNo;

        if (rankNo === 1 && item.total_get > 0) {
            badgeClass = 'badge-warning text-dark font-weight-bold';
            badgeText = '<i class="fas fa-trophy mr-1"></i>#1';
        } else if (rankNo === 2 && item.total_get > 0) {
            badgeClass = 'badge-secondary text-white font-weight-bold';
            badgeText = '#2';
        } else if (rankNo === 3 && item.total_get > 0) {
            badgeClass = 'badge-danger text-white font-weight-bold';
            badgeText = '#3';
        }

        var barGradient = rankNo === 1 
            ? 'linear-gradient(90deg, #ff9966, #ffc107)' 
            : 'linear-gradient(90deg, #00c9a7, #00d2ff)';

        html += '<tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">';
        html += '  <td width="15%" class="align-middle" style="padding: 8px 4px;">';
        html += '    <span class="badge ' + badgeClass + '" style="font-size:0.75rem;">' + badgeText + '</span>';
        html += '  </td>';
        html += '  <td width="55%" class="align-middle" style="padding: 8px 4px;">';
        html += '    <div class="font-weight-bold text-white" style="font-size:0.9rem;">' + item.salesman + '</div>';
        html += '    <div class="progress" style="height: 5px; background-color: rgba(255,255,255,0.1); border-radius: 4px; margin-top: 3px;">';
        html += '      <div class="progress-bar" style="width: ' + item.kontribusi + '%; background: ' + barGradient + '; border-radius: 4px;"></div>';
        html += '    </div>';
        html += '    <small class="text-muted" style="font-size: 0.7rem;">' + item.kontribusi + '% kontribusi</small>';
        html += '  </td>';
        html += '  <td width="30%" class="text-right align-middle" style="padding: 8px 4px;">';
        html += '    <span class="font-weight-bold text-info mr-2" style="font-size:1.1rem;">' + item.total_get + '</span>';
        html += '    <button class="btn btn-xs btn-outline-info" style="padding: 2px 6px; font-size: 0.7rem;" onclick="showDetailMemberRange(\'' + item.salesman + '\')" title="Lihat detail member ' + item.salesman + '">';
        html += '      <i class="fas fa-eye"></i>';
        html += '    </button>';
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

                    var gradientStyle = '';
                    if(persen >= 90) gradientStyle = 'background: linear-gradient(90deg, #00c9a7, #00d2ff); box-shadow: 0 0 10px rgba(0,210,255,0.5);';
                    else if(persen >= 70) gradientStyle = 'background: linear-gradient(90deg, #f6d365, #fda085);';
                    else gradientStyle = 'background: linear-gradient(90deg, #ff9966, #ff5e62);';

                    html += '<tr>';
                    html += '<td class="text-center text-muted">' + no++ + '</td>';
                    html += '<td><div class="font-weight-bold" style="color:#e2e2e2;">' + mrName + '</div></td>';
                    
                    var todayClass = totalToday > 0 ? 'text-warning font-weight-bold' : 'text-muted';
                    var todaySign = totalToday > 0 ? '+' : '';
                    html += '<td class="text-center" style="border-right: 1px solid #444; background-color:rgba(255, 193, 7, 0.05);">';
                    html += '   <span class="'+todayClass+'" style="font-size:1.1rem">' + todaySign + totalToday + '</span>';
                    html += '   <div style="font-size:0.7rem; color:#888;">Valid: '+validToday+'</div>';
                    html += '</td>';

                    html += '<td class="text-center"><span class="text-value-main">' + totalRange + '</span></td>';
                    html += '<td class="text-center"><span class="font-weight-bold text-success">' + validRange + '</span></td>';
                    html += '<td class="text-center"><span class="font-weight-bold text-danger">' + batalRange + '</span></td>';
                    
                    html += '<td>';
                    html += '   <div class="d-flex justify-content-between mb-1"><span class="small font-weight-bold text-white">' + persen + '% Valid</span></div>';
                    html += '   <div class="progress-track"><div style="height:100%; border-radius:10px; width:'+persen+'%; '+gradientStyle+'"></div></div>';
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
            statusBadge = '<span class="badge badge-warning" style="font-weight:600; padding:5px 8px;"><i class="fas fa-undo-alt mr-1"></i>Sleeper Kembali</span>';
        } else {
            statusBadge = '<span class="badge badge-danger" style="font-weight:600; padding:5px 8px;"><i class="fas fa-bed mr-1"></i>Sleeper</span>';
        }

        var tglRegis = item.tgl_registrasi ? item.tgl_registrasi : '-';
        var tglBelanja = item.tgl_struk_terakhir ? item.tgl_struk_terakhir : '<span class="text-muted font-italic">Belum Belanja</span>';
        var alamatText = item.alamat ? item.alamat : '-';
        var salesmanBadge = item.no_salesman ? '<span class="badge badge-dark border border-secondary text-info">' + item.no_salesman + '</span>' : '-';

        html += '<tr>';
        html += '<td class="text-center text-muted">' + actualNo + '</td>';
        html += '<td><span class="badge badge-secondary" style="font-size:0.9em; background-color:#343a40; border:1px solid #555;">' + item.kdmember + '</span></td>';
        html += '<td class="font-weight-bold text-light">' + item.nama_member + '</td>';
        html += '<td class="small text-muted" style="line-height:1.2; max-width:220px;">' + alamatText + '</td>';
        html += '<td class="text-center text-info font-weight-bold">' + tglRegis + '</td>';
        html += '<td class="text-center text-danger font-weight-bold">' + tglBelanja + '</td>';
        html += '<td class="text-center font-weight-bold text-warning">' + item.bulan_tidur_sekarang + ' bln</td>';
        html += '<td class="text-center">' + salesmanBadge + '</td>';
        html += '<td class="text-center">' + statusBadge + '</td>';
        html += '<td class="text-right text-success font-weight-bold small">Rp ' + omzetFormatted + '</td>';
        html += '</tr>';
    });

    $('#body_sleeper').html(html);
    var showEnd = endIndex > totalItems ? totalItems : endIndex;
    $('#sleeperPageInfo').html('Menampilkan <span class="text-white">' + (startIndex + 1) + '</span> - <span class="text-white">' + showEnd + '</span> dari <span class="text-white">' + totalItems + '</span> Member Sleeper');
    renderSleeperPagination(totalItems);
}

function renderSleeperPagination(totalItems) {
    var totalPages = Math.ceil(totalItems / sleeperItemsPerPage);
    if (totalPages <= 1) { $('#sleeperPaginationControls').html(''); return; }
    var html = '<ul class="pagination-modern">';
    var prevDisabled = currentSleeperPage === 1 ? 'disabled' : '';
    html += '<li class="page-item-modern ' + prevDisabled + '" onclick="if(!this.classList.contains(\'disabled\')) changeSleeperPage(' + (currentSleeperPage - 1) + ')"><span class="page-link-modern"><i class="fas fa-chevron-left"></i></span></li>';
    var startPage = Math.max(1, currentSleeperPage - 2); var endPage = Math.min(totalPages, currentSleeperPage + 2);
    for (var i = startPage; i <= endPage; i++) {
        var activeClass = i === currentSleeperPage ? 'active' : '';
        html += '<li class="page-item-modern ' + activeClass + '" onclick="changeSleeperPage(' + i + ')"><span class="page-link-modern">' + i + '</span></li>';
    }
    var nextDisabled = currentSleeperPage === totalPages ? 'disabled' : '';
    html += '<li class="page-item-modern ' + nextDisabled + '" onclick="if(!this.classList.contains(\'disabled\')) changeSleeperPage(' + (currentSleeperPage + 1) + ')"><span class="page-link-modern"><i class="fas fa-chevron-right"></i></span></li></ul>';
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
        html += '<tr><td class="text-center text-muted">' + actualNo + '</td>';
        html += '<td><span class="badge-code">' + item.kode + '</span></td>';
        html += '<td class="font-weight-bold text-white">' + item.nama + '</td>';
        html += '<td class="small text-muted" style="line-height:1.2;">' + item.alamat + '</td>';
        html += '<td class="text-center text-info">' + item.tgl_reg + '</td></tr>';
    });
    $('#body_detail_member').html(html);
    var showEnd = endIndex > totalItems ? totalItems : endIndex;
    $('#pageInfo').text('Menampilkan ' + (startIndex + 1) + ' - ' + showEnd + ' dari ' + totalItems + ' data');
    renderPaginationControls(totalItems);
}

function renderPaginationControls(totalItems) {
    var totalPages = Math.ceil(totalItems / itemsPerPage);
    if (totalPages <= 1) { $('#paginationControls').html(''); return; }
    var html = '<ul class="pagination-modern">';
    var prevDisabled = currentDetailPage === 1 ? 'disabled' : '';
    html += '<li class="page-item-modern ' + prevDisabled + '" onclick="if(!this.classList.contains(\'disabled\')) changeDetailPage(' + (currentDetailPage - 1) + ')"><span class="page-link-modern"><i class="fas fa-chevron-left"></i></span></li>';
    var startPage = Math.max(1, currentDetailPage - 2); var endPage = Math.min(totalPages, currentDetailPage + 2);
    for (var i = startPage; i <= endPage; i++) {
        var activeClass = i === currentDetailPage ? 'active' : '';
        html += '<li class="page-item-modern ' + activeClass + '" onclick="changeDetailPage(' + i + ')"><span class="page-link-modern">' + i + '</span></li>';
    }
    var nextDisabled = currentDetailPage === totalPages ? 'disabled' : '';
    html += '<li class="page-item-modern ' + nextDisabled + '" onclick="if(!this.classList.contains(\'disabled\')) changeDetailPage(' + (currentDetailPage + 1) + ')"><span class="page-link-modern"><i class="fas fa-chevron-right"></i></span></li></ul>';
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