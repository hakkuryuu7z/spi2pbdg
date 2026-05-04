<?php
// 1. Tangkap parameter filter tanggal dari URL
$start_date = isset($_GET['bulan_mulai']) ? $_GET['bulan_mulai'] : date('Y-m', strtotime('-1 month'));
$end_date   = isset($_GET['bulan_selesai']) ? $_GET['bulan_selesai'] : date('Y-m');

// --- 🔹 LOGIKA PHP UNTUK NAMA BULAN INDONESIA ---
function getNamaBulanIndo($yyyy_mm)
{
    if (empty($yyyy_mm)) return "";
    $bulanIndo = ["", "JAN", "FEB", "MAR", "APR", "MEI", "JUN", "JUL", "AGT", "SEPT", "OKT", "NOV", "DES"];
    $p = explode('-', $yyyy_mm);
    if (count($p) < 2) return $yyyy_mm;
    return $bulanIndo[(int)$p[1]] . " " . $p[0];
}

$labelBulanDari   = getNamaBulanIndo($start_date);
$labelBulanSampai = getNamaBulanIndo($end_date);

// 2. Baca isi file JSON
$file_json = 'report_spi/template_presentasi.json';
$slides = [];
if (file_exists($file_json)) {
    $json_data = file_get_contents($file_json);
    $slides = json_decode($json_data, true);
}

// 3. FUNGSI WADAH HTML (Disertai class 'anim-element' untuk efek masuk)
function getHtmlLaporan($tipe, $labelMulai, $labelSelesai)
{
    $html = "";
    switch ($tipe) {
        case 'grafik_pie':
            $html .= "<div id='pieChartMember' class='anim-element' style='width: 100%; height: 480px;'></div>";
            break;
        case 'map_member':
            $html .= "<div id='mapMember' class='anim-element' style='height: 520px; width: 100%; border-radius: 10px; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 10px 30px rgba(0,0,0,0.5);'></div>";
            break;
        case 'member_kecamatan':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelMemberKecamatan' class='table table-sm table-bordered text-center text-white'><thead><tr style='background-color: #9bc2e6; color: #000;'><th>#</th><th>KECAMATAN</th><th>MEMBER</th></tr></thead><tbody></tbody><tfoot style='background-color: #d9e1f2; color: #000;'><tr><td colspan='2' class='text-right'>Total</td><td>0</td></tr></tfoot></table></div>";
            break;
        case 'sales_kecamatan':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelSalesKecamatan' class='table table-sm table-bordered text-center text-white'><thead><tr style='background-color: #a9d08e; color: #000;'><th rowspan='2' class='align-middle'>KECAMATAN</th><th colspan='2'>$labelMulai</th><th colspan='2'>$labelSelesai</th><th rowspan='2' class='align-middle'>GROWTH</th><th rowspan='2' class='align-middle'>KONTRIBUSI</th></tr><tr style='background-color: #c6e0b4; color: #000;'><th>Sales</th><th>Margin</th><th>Sales</th><th>Margin</th></tr></thead><tbody></tbody></table></div>";
            break;
        case 'variabel_transaksi':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelVariabel' class='table table-sm table-bordered text-center text-white'><thead><tr style='background-color: #b4c6e7; color: #000;'><th rowspan='2' class='align-middle'>No</th><th rowspan='2' class='align-middle'>Variabel</th><th rowspan='2' class='align-middle'>$labelMulai</th><th rowspan='2' class='align-middle'>$labelSelesai</th><th colspan='2'>Growth</th></tr><tr style='background-color: #d9e1f2; color: #000;'><th>Qty/Rph</th><th>%</th></tr></thead><tbody></tbody></table></div>";
            break;

        // 🔹 FIX: DIKEMBALIKAN KE STRUKTUR 12 KOLOM YANG BENAR!
        case 'sales_dept':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelSalesDept' class='table table-sm table-bordered text-right text-white'><thead class='text-center text-dark'>
                <tr><th rowspan='2' style='background-color: #a9d08e;'>NO</th><th rowspan='2' style='background-color: #a9d08e;'>DIV</th><th rowspan='2' style='background-color: #a9d08e;'>DEPARTEMEN</th><th colspan='3' style='background-color: #5b9bd5; color:#fff;'>$labelMulai</th><th colspan='3' style='background-color: #9bc2e6;'>$labelSelesai</th><th colspan='3' style='background-color: #ffc000;'>GROWTH</th></tr>
                <tr style='background-color: #c6e0b4;'><th>MEM</th><th>SALES</th><th>MARG</th><th>MEM</th><th>SALES</th><th>MARG</th><th>M%</th><th>S%</th><th>M%</th></tr>
            </thead><tbody></tbody><tfoot class='text-dark' style='background-color: #d9e1f2;'></tfoot></table></div>";
            break;

        case 'rekap_pb':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelRekapPb' class='table table-sm table-bordered text-center text-white'><thead style='background-color: #5b9bd5; color: #fff;'><tr><th>BULAN</th><th>PB MASUK</th><th>COD</th><th>ADT</th><th>RASIO COD</th><th>RASIO ADT</th><th>JML HARI</th><th>AVG PB/HARI</th></tr></thead><tbody></tbody></table></div>";
            break;
        case 'komparasi_cod_adt':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelCodAdt' class='table table-sm table-bordered text-right text-white' style='width:100% !important;'><thead><tr><th rowspan='2' class='text-center align-middle' style='background-color: #3b82f6;'>BULAN</th><th rowspan='2' class='text-center align-middle' style='background-color: #3b82f6;'>TOTAL PB</th><th colspan='4' class='text-center' style='background-color: #2e75b6;'>INDOPAKET</th><th colspan='3' class='text-center' style='background-color: #548235;'>AMBIL DI SPI</th><th rowspan='2' class='text-center text-dark align-middle' style='background-color: #e5e7eb;'>TOTAL SALES</th><th rowspan='2' class='text-center text-dark align-middle' style='background-color: #e5e7eb;'>TOTAL MARGIN</th></tr><tr style='font-size:0.8em;'><th style='background-color: #5b9bd5;'>TRX</th><th style='background-color: #5b9bd5;'>SALES</th><th style='background-color: #5b9bd5;'>MARG</th><th style='background-color: #5b9bd5;'>ONGKIR</th><th style='background-color: #70ad47;'>TRX</th><th style='background-color: #70ad47;'>SALES</th><th style='background-color: #70ad47;'>MARGIN</th></tr></thead><tbody></tbody></table></div>";
            break;
        case 'chart_rekap_pb':
            $html .= "<div id='chartTotalPb' class='anim-element' style='width: 100%; height: 450px;'></div>";
            break;
        case 'chart_kumulatif':
            $html .= "<div id='chartKumulatif' class='anim-element' style='width: 100%; height: 480px;'></div>";
            break;
        default:
            $cleanType = str_replace('chart_', '', $tipe);
            $camelID = "chart" . str_replace(' ', '', ucwords(str_replace('_', ' ', $cleanType)));
            $html .= "<div id='$camelID' class='anim-element' style='width: 100%; height: 480px;'></div>";
            break;
    }
    return $html;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Dashboard SPI BDG 2P - Interactive Presentasi</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="plugins/revealjs/dist/reveal.css">
    <link rel="stylesheet" href="plugins/revealjs/dist/theme/night.css">

    <style>
        /* 🔹 FIX BACKGROUND */
        body {
            background: linear-gradient(135deg, #0b131e 0%, #152a43 50%, #1b4b5a 100%) !important;
            overflow: hidden;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .reveal {
            background: transparent !important;
        }

        /* 🔹 Animasi Hembusan Angin */
        .wind-line {
            position: fixed;
            height: 2px;
            background: rgba(255, 255, 255, 0.25);
            border-radius: 50%;
            z-index: 1;
            pointer-events: none;
            animation: blow-wind 10s linear infinite;
        }

        @keyframes blow-wind {
            0% {
                left: -200px;
                opacity: 0;
            }

            10% {
                opacity: 1;
            }

            90% {
                opacity: 1;
            }

            100% {
                left: 100vw;
                opacity: 0;
            }
        }

        .w1 {
            top: 15%;
            width: 120px;
            animation-duration: 8s;
            animation-delay: 0s;
        }

        .w2 {
            top: 35%;
            width: 80px;
            animation-duration: 12s;
            animation-delay: 3s;
        }

        .w3 {
            top: 65%;
            width: 180px;
            animation-duration: 7s;
            animation-delay: 5s;
        }

        .w4 {
            top: 85%;
            width: 90px;
            animation-duration: 15s;
            animation-delay: 2s;
        }

        /* 🔹 Animasi Awan CSS */
        .cloud {
            width: 350px;
            height: 100px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 100px;
            position: fixed;
            z-index: 1;
            pointer-events: none;
            animation: drift-cloud 40s linear infinite;
            filter: blur(15px);
        }

        .cloud::before,
        .cloud::after {
            content: '';
            position: absolute;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
        }

        .cloud::before {
            width: 160px;
            height: 160px;
            top: -80px;
            left: 40px;
        }

        .cloud::after {
            width: 120px;
            height: 120px;
            top: -50px;
            left: 170px;
        }

        .c1 {
            top: 5%;
            animation-duration: 70s;
            transform: scale(1.2);
        }

        .c2 {
            top: 40%;
            animation-duration: 90s;
            transform: scale(0.8);
            animation-delay: -20s;
        }

        .c3 {
            top: 75%;
            animation-duration: 60s;
            transform: scale(1);
            animation-delay: -40s;
        }

        @keyframes drift-cloud {
            0% {
                left: -500px;
            }

            100% {
                left: 100vw;
            }
        }

        /* 🔹 Logo SPI */
        .fixed-logo {
            position: fixed;
            top: 25px;
            right: 35px;
            z-index: 999;
            height: 60px;
            filter: drop-shadow(0 0 10px rgba(0, 210, 255, 0.4));
            transition: transform 0.3s ease;
        }

        .fixed-logo:hover {
            transform: scale(1.1);
        }

        /* 🔹 Slide Glassmorphism */
        .reveal .slides {
            z-index: 10;
        }

        .reveal .slides section {
            height: 100%;
            padding: 15px 30px;
            overflow: hidden;
            background: rgba(0, 0, 0, 0.3) !important;
            backdrop-filter: blur(8px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        }

        /* 🔹 Optimasi Tabel */
        .reveal table {
            font-size: 0.35em;
            width: 100% !important;
            color: #fff;
            border-collapse: collapse;
        }

        .reveal table th {
            background-color: rgba(255, 255, 255, 0.1) !important;
            color: #fff !important;
            font-weight: bold;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
        }

        .reveal table td {
            padding: 2px 4px !important;
            vertical-align: middle !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            line-height: 1.2;
            background-color: rgba(0, 0, 0, 0.3);
        }

        .reveal table tbody tr:hover td {
            background-color: rgba(0, 210, 255, 0.2);
        }

        .row .col-md-6 table {
            font-size: 0.22em;
        }

        .table-slide-container {
            max-height: 520px;
            overflow-y: auto;
            scrollbar-width: none;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_info,
        .reveal .dataTables_wrapper .pagination {
            display: none !important;
        }

        /* ========================================================
           🔥 ANIMASI DATA MASUK (STAGGERED ENTRANCE) 🔥
           ======================================================== */
        .slide-title {
            color: #00d2ff !important;
            font-weight: 800;
            margin-bottom: 15px;
            text-transform: uppercase;
            text-align: center;
            text-shadow: 0 0 15px rgba(0, 210, 255, 0.5);
            font-size: 1.6em;
            letter-spacing: 2px;
            opacity: 0;
            transform: translateY(-30px);
            transition: all 0.8s cubic-bezier(0.25, 1, 0.5, 1);
        }

        .anim-element {
            opacity: 0;
            transform: translateY(40px) scale(0.95);
            transition: all 0.8s cubic-bezier(0.25, 1, 0.5, 1);
        }

        .anim-cover {
            opacity: 0;
            transform: scale(0.8);
            transition: all 1s cubic-bezier(0.25, 1, 0.5, 1);
        }

        section.present .slide-title {
            opacity: 1 !important;
            transform: translateY(0) !important;
            transition-delay: 0.1s;
        }

        section.present .anim-cover {
            opacity: 1 !important;
            transform: scale(1) !important;
            transition-delay: 0.2s;
        }

        section.present .anim-element {
            opacity: 1 !important;
            transform: translateY(0) scale(1) !important;
            transition-delay: 0.3s;
        }

        section.present .col-md-6:nth-child(2) .anim-element {
            transition-delay: 0.6s;
        }
    </style>
</head>

<body>
    <!-- Elemen Alam (Awan & Angin) -->
    <div class="cloud c1"></div>
    <div class="cloud c2"></div>
    <div class="cloud c3"></div>
    <div class="wind-line w1"></div>
    <div class="wind-line w2"></div>
    <div class="wind-line w3"></div>
    <div class="wind-line w4"></div>

    <!-- LOGO SPI -->
    <img src="dist/img/logo-spi.png" class="fixed-logo" alt="Logo SPI" onerror="this.style.display='none'">

    <!-- Form Dummy -->
    <form id="formTarget" style="display:none;"><input id="inputTargetBulan"><input id="inputTargetValue"><button type="submit"></button></form>
    <input type="hidden" id="filterLimitProduk" value="12">
    <input type="hidden" id="limitDataPb" value="all">

    <div class="reveal">
        <div class="slides">
            <?php
            foreach ($slides as $slide) {
                if ($slide['tipe'] == 'produk_naik_turun') {
                    $kategori_list = [['id' => 'food', 'title' => 'DIVISI 1 : FOOD'], ['id' => 'nonfood', 'title' => 'DIVISI 2 : NON FOOD'], ['id' => 'gms', 'title' => 'DIVISI 3 : GMS'], ['id' => 'perishable', 'title' => 'DIVISI 4 : PERISHABLE'], ['id' => 'tobacco', 'title' => 'KHUSUS : TOBACCO']];
                    foreach ($kategori_list as $kat) {
                        echo "<section data-transition='convex'>";
                        echo "<h2 class='slide-title'>" . htmlspecialchars($slide['judul']) . "</h2><h4 class='slide-title' style='font-size:1.1em;'>" . $kat['title'] . "</h4><div id='containerProdukNaikTurun_{$kat['id']}' class='table-slide-container ppt-produk-container anim-element' data-kategori='{$kat['id']}'></div></section>";
                    }
                    continue;
                }

                echo "<section data-transition='convex'>";
                if ($slide['tipe'] != 'cover') {
                    echo "<h2 class='slide-title'>" . htmlspecialchars($slide['judul']) . "</h2>";
                }

                if ($slide['tipe'] == 'cover') {
                    echo "<div class='d-flex flex-column justify-content-center align-items-center anim-cover' style='height: 100%;'>
                            <h1 style='color: #fff; font-size: 3.5em; font-weight: 900; text-shadow: 0 0 20px rgba(0,210,255,0.6);'>" . htmlspecialchars($slide['judul']) . "</h1>
                            <h3 style='color: #00d2ff; font-weight: bold; letter-spacing: 2px;' class='mt-3'>PERIODE: $labelBulanDari - $labelBulanSampai</h3>
                            <div style='margin-top: 40px; width: 60px; height: 4px; background: #00d2ff; border-radius: 5px; box-shadow: 0 0 10px #00d2ff;'></div>
                          </div>";
                } else {
                    if (isset($slide['layout']) && $slide['layout'] == '2_kolom') {
                        echo "<div class='container-fluid p-0'><div class='row'><div class='col-md-6'>" . getHtmlLaporan($slide['tipe'], $labelBulanDari, $labelBulanSampai) . "</div><div class='col-md-6'>" . getHtmlLaporan($slide['tipe2'], $labelBulanDari, $labelBulanSampai) . "</div></div></div>";
                    } else {
                        echo "<div class='container-fluid'>" . getHtmlLaporan($slide['tipe'], $labelBulanDari, $labelBulanSampai) . "</div>";
                    }
                }
                echo "</section>";
            }
            ?>
        </div>
    </div>

    <script src="plugins/jquery/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="dist/js/jquery.dataTables.min.js"></script>
    <script src="dist/js/dataTables.bootstrap4.min.js"></script>
    <script src="plugins/revealjs/dist/reveal.js"></script>

    <script>
        window.namaBulanP1 = "<?php echo $labelBulanDari; ?>";
        window.namaBulanP2 = "<?php echo $labelBulanSampai; ?>";
        $.extend(true, $.fn.dataTable.defaults, {
            "paging": false,
            "info": false,
            "searching": false,
            "ordering": false
        });
    </script>

    <script src="report_spi/script.js"></script>

    <script>
        window.renderTabelProduk = function() {
            let dataRaw = [];
            try {
                if (typeof globalDataProduk !== 'undefined') dataRaw = globalDataProduk;
            } catch (e) {}

            document.querySelectorAll('.ppt-produk-container').forEach(container => {
                const catId = container.getAttribute('data-kategori');
                const filtered = dataRaw.filter(item => {
                    let div = String(item.divisi).trim();
                    let isT = (item.dept_nama || '').toUpperCase().includes('TOBACCO');
                    if (catId === 'food') return div === '1' && !isT;
                    if (catId === 'nonfood') return div === '2';
                    if (catId === 'gms') return div === '3';
                    if (catId === 'perishable') return div === '4';
                    if (catId === 'tobacco') return div === '1' && isT;
                    return false;
                });

                const worst = filtered.filter(i => i.grow_sales < 0).sort((a, b) => a.grow_sales - b.grow_sales).slice(0, 10);
                const best = filtered.filter(i => i.grow_sales > 0).sort((a, b) => b.grow_sales - a.grow_sales).slice(0, 10);

                const mk = (d, t, c) => {
                    let rows = d.map(i => `<tr><td>${i.dept_nama}</td><td>${i.nama_barang}</td><td class='text-right'>${Math.round(i.sales_p2).toLocaleString('id-ID')}</td><td class='text-right ${c}'>${Math.round(i.grow_sales).toLocaleString('id-ID')}</td></tr>`).join('');
                    return `<h6 class='${c} m-0 font-weight-bold' style='font-size:12px; margin-top:10px !important;'>${t}</h6><table class='table table-bordered mb-2'><thead><tr style='background: rgba(0,0,0,0.5);'><th>DEPT</th><th>BARANG</th><th>SALES</th><th>GROWTH</th></tr></thead><tbody>${rows || '<tr><td colspan="4">No Data</td></tr>'}</tbody></table>`;
                };
                container.innerHTML = mk(worst, 'WORST GROWTH', 'text-danger') + mk(best, 'BEST GROWTH', 'text-success');
            });
        };

        Reveal.initialize({
            controls: true,
            progress: true,
            center: true,
            hash: true,
            transition: 'convex',
            transitionSpeed: 'slow',
            width: "100%",
            height: "100%",
            margin: 0.05
        });

        Reveal.on('ready', () => {
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 1000);
            let t = setInterval(() => {
                if (typeof globalDataProduk !== 'undefined' && globalDataProduk.length > 0) {
                    window.renderTabelProduk();
                    clearInterval(t);
                }
            }, 500);
            setTimeout(() => clearInterval(t), 10000);
        });

        // Trigger resize untuk Map & Chart saat ganti slide
        Reveal.on('slidechanged', () => {
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 500);
        });
    </script>
</body>

</html>