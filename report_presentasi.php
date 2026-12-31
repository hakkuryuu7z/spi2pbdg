<?php
require_once __DIR__ . '/includes/branch_info.php';
// 1. Tangkap parameter filter tanggal utama dari URL
$start_date = isset($_GET['bulan_mulai']) ? $_GET['bulan_mulai'] : date('Y-m', strtotime('-1 month'));
$end_date   = isset($_GET['bulan_selesai']) ? $_GET['bulan_selesai'] : date('Y-m');

// 🔹 TANGKAP PARAMETER KHUSUS SL SUPPLIER
$sl_start = isset($_GET['sl_start']) ? $_GET['sl_start'] : $start_date;
$sl_end   = isset($_GET['sl_end']) ? $_GET['sl_end'] : $end_date;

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

// 3. FUNGSI WADAH HTML
function getHtmlLaporan($tipe, $labelMulai, $labelSelesai, $customData = null)
{
    $html = "";
    switch ($tipe) {
        case 'grafik_pie':
            $html .= "<div id='pieChartMember' class='anim-element' style='width: 100%; height: 500px;'></div>";
            break;
        case 'map_member':
            $html .= "<div id='mapMember' class='anim-element' style='height: 550px; width: 100%; border-radius: 10px; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 10px 30px rgba(0,0,0,0.5);'></div>";
            break;
        case 'member_kecamatan':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelMemberKecamatan' class='table table-sm table-bordered text-center text-white'><thead><tr style='background-color: #9bc2e6; color: #000;'><th>#</th><th>KECAMATAN</th><th>MEMBER</th></tr></thead><tbody></tbody><tfoot style='background-color: #d9e1f2; color: #000;'><tr><td colspan='2' class='text-right'>Total</td><td>0</td></tr></tfoot></table></div>";
            break;
        case 'sales_kecamatan':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelSalesKecamatan' class='table table-sm table-bordered text-center text-white'><thead><tr style='background-color: #a9d08e; color: #000;'><th rowspan='2' class='align-middle'>KECAMATAN</th><th id='thBulanDari' colspan='2'>$labelMulai</th><th id='thBulanSampai' colspan='2'>$labelSelesai</th><th rowspan='2' class='align-middle'>GROWTH</th><th id='thKontribusi' rowspan='2' class='align-middle'>KONTRIBUSI</th></tr><tr style='background-color: #c6e0b4; color: #000;'><th>Sales</th><th>Margin</th><th>Sales</th><th>Margin</th></tr></thead><tbody></tbody></table></div>";
            break;
        case 'variabel_transaksi':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelVariabel' class='table table-sm table-bordered text-center text-white'><thead><tr style='background-color: #b4c6e7; color: #000;'><th rowspan='2' class='align-middle'>No</th><th rowspan='2' class='align-middle'>Variabel</th><th id='thVarP1' rowspan='2' class='align-middle'>$labelMulai</th><th id='thVarP2' rowspan='2' class='align-middle'>$labelSelesai</th><th colspan='2'>Growth</th></tr><tr style='background-color: #d9e1f2; color: #000;'><th>Qty/Rph</th><th>%</th></tr></thead><tbody></tbody></table></div>";
            break;
        case 'sales_dept':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelSalesDept' class='table table-sm table-bordered text-right text-white'><thead class='text-center text-dark'><tr><th rowspan='2' style='background-color: #a9d08e;'>NO</th><th rowspan='2' style='background-color: #a9d08e;'>DIV</th><th rowspan='2' style='background-color: #a9d08e;'>DEPARTEMEN</th><th id='thBulanP1' colspan='3' style='background-color: #5b9bd5; color:#fff !important;'>$labelMulai</th><th id='thBulanP2' colspan='3' style='background-color: #9bc2e6;'>$labelSelesai</th><th colspan='3' style='background-color: #ffc000;'>GROWTH</th></tr><tr style='background-color: #c6e0b4;'><th>MEM</th><th>SALES</th><th>MARG</th><th>MEM</th><th>SALES</th><th>MARG</th><th>MM%</th><th>SLS%</th><th>MRG%</th></tr></thead><tbody></tbody><tfoot class='text-dark' style='background-color: #d9e1f2;'></tfoot></table></div>";
            break;
        case 'rekap_pb':
            $html .= "<div class='table-slide-container anim-element'><table id='tabelRekapPb' class='table table-sm table-bordered text-center text-white'><thead style='background-color: #5b9bd5; color: #fff !important;'><tr><th>BULAN</th><th>PB MASUK</th><th>COD</th><th>ADT</th><th>RASIO COD</th><th>RASIO ADT</th><th>JML HARI</th><th>AVG PB/HARI</th></tr></thead><tbody></tbody></table></div>";
            break;
        case 'komparasi_cod_adt':
        case 'komparasi_cod_adt':
            $html .= "<div class='table-slide-container anim-element'>
                <table id='tabelCodAdt' class='table table-sm table-bordered text-right text-white' style='width:100% !important;'>
                    <thead>
                        <tr>
                            <th rowspan='2' class='text-center align-middle' style='background-color: #3b82f6; color:#fff !important;'>BULAN</th>
                            <th rowspan='2' class='text-center align-middle' style='background-color: #3b82f6; color:#fff !important;'>TOTAL PB</th>
                            <th colspan='5' class='text-center' style='background-color: #2e75b6; color:#fff !important;'>INDOPAKET</th>
                            <th colspan='4' class='text-center' style='background-color: #548235; color:#fff !important;'>AMBIL DI SPI</th>
                            <th rowspan='2' class='text-center text-dark align-middle' style='background-color: #e5e7eb;'>TOTAL SALES</th>
                            <th rowspan='2' class='text-center text-dark align-middle' style='background-color: #e5e7eb;'>TOTAL MARGIN</th>
                        </tr>
                        <tr style='font-size:0.8em; color:#fff !important;'>
                            <th style='background-color: #5b9bd5;'>JML MM</th>
                            <th style='background-color: #5b9bd5;'>JML TRX</th>
                            <th style='background-color: #5b9bd5;'>SALES</th>
                            <th style='background-color: #5b9bd5;'>MARG</th>
                            <th style='background-color: #5b9bd5;'>ONGKIR</th>
                            <th style='background-color: #70ad47;'>JML MM</th>
                            <th style='background-color: #70ad47;'>JML TRX</th>
                            <th style='background-color: #70ad47;'>SALES</th>
                            <th style='background-color: #70ad47;'>MARGIN</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
              </div>";
            break;
        case 'chart_rekap_pb':
            $html .= "<div id='chartTotalPb' class='anim-element' style='width: 100%; height: 500px;'></div>";
            break;

        // 🔹 TAMBAHAN WADAH SL SUPPLIER
        case 'sl_supplier':
            $html .= "<div class='table-slide-container anim-element'>
                        <table id='tabelServiceLevel' class='table table-sm table-bordered text-center text-white' style='width:100% !important;'>
                            <thead id='theadServiceLevel' class='text-dark'></thead>
                            <tbody></tbody>
                        </table>
                      </div>";
            break;

        case 'custom_content':
            $html .= "<div class='anim-element w-100' style='position: relative; height: 65vh; border-radius: 10px;'>";
            if (is_array($customData) && count($customData) > 0) {
                foreach ($customData as $el) {
                    $top = isset($el['top']) ? $el['top'] : '10';
                    $left = isset($el['left']) ? $el['left'] : '10';
                    $type = isset($el['type']) ? $el['type'] : 'text';
                    $style = "position: absolute; top: {$top}%; left: {$left}%; z-index: 10;";

                    if ($type == 'text') {
                        $text = isset($el['content']) ? nl2br(htmlspecialchars($el['content'])) : "";
                        $color = isset($el['color']) ? $el['color'] : "#ffffff";
                        $size = isset($el['size']) ? $el['size'] . "px" : "32px";
                        $html .= "<div style='{$style} color: {$color}; font-size: {$size}; font-weight: bold; text-shadow: 0 5px 15px rgba(0,0,0,0.8); line-height: 1.3;'>{$text}</div>";
                    } else if ($type == 'image') {
                        $src = isset($el['content']) ? $el['content'] : "";
                        $width = isset($el['width']) ? $el['width'] . "px" : "200px";
                        $html .= "<img src='{$src}' style='{$style} width: {$width}; max-height: 100%; border-radius:10px; box-shadow: 0 10px 20px rgba(0,0,0,0.5);' />";
                    }
                }
            } else {
                $html .= "<div style='position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); color:rgba(255,255,255,0.3); font-size:2em;'>Tidak ada elemen kustom</div>";
            }
            $html .= "</div>";
            break;

        default:
            $cleanType = str_replace('chart_', '', $tipe);
            $camelID = "chart" . str_replace(' ', '', ucwords(str_replace('_', ' ', $cleanType)));
            if (strpos($tipe, 'chart_') === 0) {
                $tableID = "table" . ucfirst($camelID);
                $html .= "<div class='row align-items-center'>
                            <div class='col-md-5'>
                                <div class='table-slide-container anim-element' style='max-height: 540px; overflow-y: auto;'>
                                    <table id='$tableID' class='table table-sm table-bordered text-white mb-0 chart-detail-table'>
                                        <thead></thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                            <div class='col-md-7'>
                                <div id='$camelID' class='anim-element' style='width: 100%; height: 480px;'></div>
                            </div>
                          </div>";
            } else {
                $html .= "<div id='$camelID' class='anim-element' style='width: 100%; height: 500px;'></div>";
            }
            break;
    }
    return $html;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Dashboard SPI - Interactive Presentasi</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="plugins/revealjs/dist/reveal.css">
    <link rel="stylesheet" href="plugins/revealjs/dist/theme/night.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">

    <style>
        body {
            background-color: #171717 !important;
            background-image:
                radial-gradient(720px 340px at 88% 0%, rgba(255, 122, 89, 0.09), transparent 72%),
                radial-gradient(rgba(203, 225, 204, 0.055) 1px, transparent 1px) !important;
            background-size: 100% 100%, 24px 24px !important;
            overflow: hidden;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #E4E4E7;
        }

        .reveal {
            background: transparent !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        }

        .reveal h1, .reveal h2, .reveal h3, .reveal h4 {
            font-family: 'Inter', sans-serif !important;
            letter-spacing: -0.025em;
            color: #FFFFFF;
        }

        .wind-line {
            position: fixed;
            height: 1px;
            background: rgba(203, 225, 204, 0.14);
            border-radius: 50%;
            z-index: 1;
            pointer-events: none;
            animation: blow-wind 12s linear infinite;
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

        .cloud-transition {
            position: fixed;
            top: -20%;
            left: -150%;
            width: 150%;
            height: 140%;
            background: radial-gradient(ellipse at center, rgba(255, 255, 255, 0.7) 0%, rgba(200, 230, 255, 0.4) 40%, rgba(255, 255, 255, 0) 70%);
            z-index: 9999;
            pointer-events: none;
            filter: blur(40px);
        }

        .cloud-transition.active {
            animation: cloudSwipe 1.2s ease-in-out forwards;
        }

        @keyframes cloudSwipe {
            0% {
                left: -150%;
                opacity: 0;
            }

            50% {
                left: -10%;
                opacity: 1;
            }

            100% {
                left: 150%;
                opacity: 0;
            }
        }

        .fixed-logo {
            position: fixed;
            top: 25px;
            right: 35px;
            z-index: 999;
            height: 54px;
            filter: drop-shadow(0 0 12px rgba(255, 122, 89, 0.28));
            transition: transform 0.3s ease;
        }

        .fixed-logo-left {
            position: fixed;
            top: 25px;
            left: 35px;
            z-index: 999;
            height: 54px;
            filter: drop-shadow(0 0 12px rgba(255, 122, 89, 0.28));
            transition: transform 0.3s ease;
        }

        .reveal .slides {
            z-index: 10;
        }

        .reveal .slides section {
            height: 100%;
            padding: 20px 30px;
            overflow: hidden;
            background: rgba(26, 26, 26, 0.88) !important;
            border: 1px solid rgba(203, 225, 204, 0.14);
            border-radius: 8px;
            backdrop-filter: blur(8px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        }

        .reveal table {
            font-size: 0.45em;
            width: 100% !important;
            color: #fff;
            border-collapse: collapse;
        }

        .reveal table th {
            border: 1px solid rgba(0, 0, 0, 0.2) !important;
            font-weight: bold;
            padding: 3px 5px !important;
        }

        .text-dark th,
        th.text-dark,
        .text-dark {
            color: #000 !important;
            font-weight: 800 !important;
        }

        .reveal table td {
            padding: 2.5px 5px !important;
            vertical-align: middle !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            line-height: 1.2;
            background-color: rgba(0, 0, 0, 0.4);
        }

        .reveal table tbody tr:hover td {
            background-color: rgba(0, 210, 255, 0.2);
        }

        .row .col-md-6 table {
            font-size: 0.35em;
        }

        .table-slide-container {
            width: 100% !important;
            max-height: 78vh;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgba(0, 210, 255, 0.5) transparent;
        }

        .table-slide-container::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }

        .table-slide-container::-webkit-scrollbar-thumb {
            background: rgba(0, 210, 255, 0.4);
            border-radius: 10px;
        }

        /* 🔹 Khusus tabel Sales Dept agar 24 departemen + Grand Total pas 1 layar tanpa scroll */
        #tabelSalesDept {
            font-size: 0.35em !important;
        }
        #tabelSalesDept td,
        #tabelSalesDept th {
            padding: 1.5px 4px !important;
            line-height: 1.1 !important;
        }

        /* 🔹 Tabel detail YoY di sebelah grafik presentasi */
        .chart-detail-table {
            font-size: 0.48em !important;
            width: 100% !important;
        }
        .chart-detail-table th,
        .chart-detail-table td {
            padding: 7px 6px !important;
            line-height: 1.28 !important;
            white-space: nowrap;
        }
        .chart-detail-table thead th {
            background-color: rgba(15, 23, 42, 0.95) !important;
            color: #fbbf24 !important;
            border-color: rgba(255, 255, 255, 0.18) !important;
        }

        /* 🔹 Perbesar & padatkan tabel PERFORMANCE (#tabelVariabel) agar mengisi layar presentasi */
        #tabelVariabel {
            font-size: 0.68em !important;
        }
        #tabelVariabel th,
        #tabelVariabel td {
            padding: 10px 14px !important;
            line-height: 1.35 !important;
        }

        /* 🔹 Proporsi tabel Sales Kecamatan (kiri lebar) & Member Kecamatan (kanan padat) */
        #tabelSalesKecamatan {
            font-size: 0.38em !important;
        }
        #tabelMemberKecamatan {
            font-size: 0.36em !important;
        }

        /* 🔹 Khusus tabel Item Turun Naik 1 Halaman Atas-Bawah */
        .ppt-produk-container {
            width: 100% !important;
            max-height: 86vh !important;
        }
        .ppt-produk-container .card-table-wrapper {
            background: rgba(15, 23, 42, 0.65) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 8px;
            padding: 3px 6px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.35);
            width: 100% !important;
        }
        .ppt-produk-container table {
            font-size: 0.34em !important;
            width: 100% !important;
        }
        .ppt-produk-container table th {
            padding: 2px 4px !important;
            font-weight: 800 !important;
            line-height: 1.15 !important;
        }
        .ppt-produk-container table td {
            padding: 1.8px 4px !important;
            line-height: 1.15 !important;
            font-weight: 600 !important;
        }
        .ppt-produk-container .text-truncate {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_info,
        .reveal .dataTables_wrapper .pagination {
            display: none !important;
        }

        /* 🔹 Sembunyikan toolbar zoom/pan/download bawaan ApexCharts agar grafik presentasi bersih */
        .apexcharts-toolbar {
            display: none !important;
        }

        @keyframes dropDown {
            0% {
                opacity: 0;
                transform: translateY(-40px);
            }

            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes popUp {
            0% {
                opacity: 0;
                transform: translateY(40px) scale(0.95);
            }

            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes zoomIn {
            0% {
                opacity: 0;
                transform: scale(0.8);
            }

            100% {
                opacity: 1;
                transform: scale(1);
            }
        }

        .slide-title {
            color: #00d2ff;
            font-weight: 800;
            margin-bottom: 12px;
            text-transform: uppercase;
            text-align: center;
            text-shadow: 0 0 15px rgba(0, 210, 255, 0.5);
            font-size: 1.8em;
            letter-spacing: 2px;
            opacity: 0;
        }

        .slide-subtitle {
            font-size: 1.0em;
            font-weight: 600;
            letter-spacing: 1.5px;
            margin-top: -6px;
            margin-bottom: 15px;
            text-align: center;
            opacity: 0;
            color: #94a3b8;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.6);
        }

        /* 🔹 KURSOR BULATAN LASER POINTER PRESENTASI */
        body.laser-mode,
        body.laser-mode * {
            cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 28 28"><circle cx="14" cy="14" r="8" fill="%23ff1744" stroke="%23ffffff" stroke-width="2"/><circle cx="14" cy="14" r="3" fill="%23ffffff"/></svg>') 14 14, default !important;
        }

        .laser-pointer {
            position: fixed;
            top: -100px;
            left: -100px;
            pointer-events: none;
            z-index: 9999999;
            transform: translate(-50%, -50%);
            opacity: 1;
            transition: opacity 0.2s ease;
        }

        body.laser-mode .laser-pointer {
            opacity: 1;
        }

        .laser-dot {
            width: 14px;
            height: 14px;
            background: #ff1744;
            border-radius: 50%;
            box-shadow: 0 0 10px #ff1744, 0 0 20px #ff1744, 0 0 35px rgba(255, 23, 68, 0.9);
            transition: transform 0.1s ease, background 0.3s, box-shadow 0.3s;
        }

        .laser-ring {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 32px;
            height: 32px;
            border: 2px solid rgba(255, 23, 68, 0.5);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            animation: laserPulse 1.4s infinite ease-in-out;
            transition: border-color 0.3s;
        }

        .laser-pointer.laser-click .laser-dot {
            transform: scale(1.6);
            box-shadow: 0 0 15px #ff1744, 0 0 30px #ff1744, 0 0 50px rgba(255, 23, 68, 1);
        }

        .laser-pointer.laser-click .laser-ring {
            animation: none;
            transform: translate(-50%, -50%) scale(1.8);
            border-color: rgba(255, 23, 68, 0.9);
            opacity: 1;
        }

        @keyframes laserPulse {
            0% {
                transform: translate(-50%, -50%) scale(0.8);
                opacity: 0.9;
            }
            50% {
                transform: translate(-50%, -50%) scale(1.4);
                opacity: 0.25;
            }
            100% {
                transform: translate(-50%, -50%) scale(0.8);
                opacity: 0.9;
            }
        }

        /* Floating Toolbar Laser Pointer */
        .laser-toolbar {
            position: fixed;
            bottom: 18px;
            left: 20px;
            z-index: 99999;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 30px;
            padding: 5px 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.6);
            transition: opacity 0.3s ease;
            opacity: 0.35;
        }

        .laser-toolbar:hover {
            opacity: 1;
        }

        .laser-btn {
            background: transparent;
            border: none;
            color: #fff;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            border-radius: 20px;
            transition: all 0.2s ease;
        }

        .laser-btn.active {
            background: rgba(255, 23, 68, 0.25);
            color: #ff1744;
            border: 1px solid #ff1744;
        }

        .laser-color-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            cursor: pointer;
            border: 2px solid transparent;
            transition: transform 0.2s;
        }

        .laser-color-dot:hover,
        .laser-color-dot.active {
            transform: scale(1.3);
            border-color: #fff;
        }

        .anim-element,
        .anim-cover {
            opacity: 0;
        }

        section.present .slide-title {
            animation: dropDown 0.8s cubic-bezier(0.25, 1, 0.5, 1) forwards;
            animation-delay: 0.2s;
        }

        section.present .slide-subtitle {
            animation: dropDown 0.8s cubic-bezier(0.25, 1, 0.5, 1) forwards;
            animation-delay: 0.3s;
        }

        section.present .anim-cover {
            animation: zoomIn 1s cubic-bezier(0.25, 1, 0.5, 1) forwards;
            animation-delay: 0.3s;
        }

        section.present .anim-element {
            animation: popUp 0.8s cubic-bezier(0.25, 1, 0.5, 1) forwards;
            animation-delay: 0.4s;
        }

        section.present .col-md-6:nth-child(2) .anim-element {
            animation-delay: 0.7s;
        }
    </style>
</head>

<body>
    <!-- 🔹 LASER POINTER ELEMENT (BULETAN PRESENTASI) -->
    <div id="laser-pointer" class="laser-pointer">
        <div class="laser-dot"></div>
        <div class="laser-ring"></div>
    </div>

    <!-- 🔹 FLOATING PRESENTATION TOOLBAR -->
    <div class="laser-toolbar" id="laserToolbar">
        <button type="button" class="laser-btn active" id="btnToggleLaser" onclick="toggleLaserPointer()" title="Shortcut: Tekan tombol L di keyboard">
            <i class="fas fa-bullseye"></i> <span>Laser ON</span>
        </button>
        <div style="height: 14px; width: 1px; background: rgba(255,255,255,0.2);"></div>
        <div class="laser-color-dot active" style="background:#ff1744;" onclick="setLaserColor('#ff1744')" title="Merah Laser"></div>
        <div class="laser-color-dot" style="background:#00d2ff;" onclick="setLaserColor('#00d2ff')" title="Cyan Neon"></div>
        <div class="laser-color-dot" style="background:#ffc107;" onclick="setLaserColor('#ffc107')" title="Gold / Kuning"></div>
        <div class="laser-color-dot" style="background:#00e396;" onclick="setLaserColor('#00e396')" title="Hijau Neon"></div>
    </div>

    <div id="cloud-transition" class="cloud-transition"></div>

    <div class="cloud c1"></div>
    <div class="cloud c2"></div>
    <div class="cloud c3"></div>
    <div class="wind-line w1"></div>
    <div class="wind-line w2"></div>
    <div class="wind-line w3"></div>
    <div class="wind-line w4"></div>

    <img src="dist/img/MDIH.png" class="fixed-logo-left" alt="Logo Kiri" onerror="this.style.display='none'">
    <img src="dist/img/logo-spi.png" class="fixed-logo" alt="Logo Kanan" onerror="this.style.display='none'">

    <form id="formTarget" style="display:none;"><input id="inputTargetBulan"><input id="inputTargetValue"><button type="submit"></button></form>
    <input type="hidden" id="filterLimitProduk" value="12">
    <input type="hidden" id="limitDataPb" value="all">
    <input type="hidden" id="bulan_mulai" name="bulan_mulai" value="<?php echo htmlspecialchars($start_date); ?>">
    <input type="hidden" id="bulan_selesai" name="bulan_selesai" value="<?php echo htmlspecialchars($end_date); ?>">
    <input type="hidden" id="filterBulanMulai" value="<?php echo htmlspecialchars($start_date); ?>">
    <input type="hidden" id="filterBulanSelesai" value="<?php echo htmlspecialchars($end_date); ?>">

    <input type="hidden" id="slBulanMulai" value="<?php echo htmlspecialchars($sl_start); ?>">
    <input type="hidden" id="slBulanSelesai" value="<?php echo htmlspecialchars($sl_end); ?>">

    <div class="reveal">
        <div class="slides">
            <?php
            foreach ($slides as $slide) {
                // Parameter warna & kustomisasi (dengan fallback default elegan)
                $warnaJudul = !empty($slide['warna_judul']) ? $slide['warna_judul'] : '#00d2ff';
                $warnaSub   = !empty($slide['warna_subjudul']) ? $slide['warna_subjudul'] : '#94a3b8';
                $warnaBg    = !empty($slide['warna_bg']) ? $slide['warna_bg'] : '';
                $warnaTeks  = !empty($slide['warna_teks']) ? $slide['warna_teks'] : '#ffffff';
                $warnaAksen = !empty($slide['warna_aksen']) ? $slide['warna_aksen'] : $warnaJudul;
                $subjudul   = !empty($slide['subjudul']) ? $slide['subjudul'] : '';

                // Styling section per slide
                $styleSection = "";
                if (!empty($warnaBg)) {
                    $styleSection .= "background: {$warnaBg} !important;";
                }
                if (!empty($warnaTeks)) {
                    $styleSection .= "color: {$warnaTeks} !important;";
                }
                $styleSectionAttr = !empty($styleSection) ? " style='{$styleSection}'" : "";

                if ($slide['tipe'] == 'produk_naik_turun') {
                    $kategori_list = [
                        ['id' => 'food', 'title' => 'DIVISI 1 : FOOD'],
                        ['id' => 'nonfood', 'title' => 'DIVISI 2 : NON FOOD'],
                        ['id' => 'gms', 'title' => 'DIVISI 3 : GMS'],
                        ['id' => 'perishable', 'title' => 'DIVISI 4 : PERISHABLE'],
                        ['id' => 'tobacco', 'title' => 'KHUSUS : TOBACCO']
                    ];
                    foreach ($kategori_list as $kat) {
                        echo "<section data-transition='convex'{$styleSectionAttr}>";
                        echo "<h2 class='slide-title' style='color: {$warnaJudul} !important; text-shadow: 0 0 15px {$warnaJudul}80; margin-bottom: 6px !important;'>" . htmlspecialchars($slide['judul']) . "</h2>";
                        if (!empty($subjudul)) {
                            echo "<div class='slide-subtitle' style='color: {$warnaSub} !important; margin-bottom: 6px !important;'>" . htmlspecialchars($subjudul) . "</div>";
                        }
                        echo "<div id='containerProdukNaikTurun_{$kat['id']}' class='table-slide-container ppt-produk-container anim-element' data-kategori='{$kat['id']}'></div>";
                        echo "</section>";
                    }
                    continue;
                }

                // 🔹 Cover dan Penutup pakai efek transisi ZOOM biar megah
                $transition = ($slide['tipe'] == 'cover' || $slide['tipe'] == 'closing') ? "zoom" : "convex";

                echo "<section data-transition='$transition'{$styleSectionAttr}>";

                // Jangan nampilin judul standar kalau itu slide cover atau penutup
                if ($slide['tipe'] != 'cover' && $slide['tipe'] != 'closing') {
                    echo "<h2 class='slide-title' style='color: {$warnaJudul} !important; text-shadow: 0 0 15px {$warnaJudul}80;'>" . htmlspecialchars($slide['judul']) . "</h2>";
                    if (!empty($subjudul)) {
                        echo "<div class='slide-subtitle' style='color: {$warnaSub} !important;'>" . htmlspecialchars($subjudul) . "</div>";
                    }
                }

                if ($slide['tipe'] == 'cover') {
                    $judulCover = !empty($slide['judul']) ? htmlspecialchars($slide['judul']) : htmlspecialchars("RAKOR " . $ORB_BRANCH_NAME);
                    $subjudulCover = !empty($subjudul) ? htmlspecialchars($subjudul) : "PERIODE: $labelBulanDari - $labelBulanSampai";
                    $warnaCoverJudul = !empty($slide['warna_judul']) ? $slide['warna_judul'] : '#ffffff';
                    $warnaCoverSub = !empty($slide['warna_subjudul']) ? $slide['warna_subjudul'] : '#00d2ff';
                    $aksenCover = !empty($slide['warna_aksen']) ? $slide['warna_aksen'] : $warnaCoverSub;

                    echo "<div class='d-flex flex-column justify-content-center align-items-center anim-cover' style='height: 100%;'>
                            <h1 style='color: {$warnaCoverJudul}; font-size: 3.5em; font-weight: 900; text-shadow: 0 0 20px {$aksenCover}80;'>" . $judulCover . "</h1>
                            <h3 style='color: {$warnaCoverSub}; font-weight: bold; letter-spacing: 2px;' class='mt-3'>{$subjudulCover}</h3>
                            <div style='margin-top: 40px; width: 60px; height: 4px; background: {$aksenCover}; border-radius: 5px; box-shadow: 0 0 10px {$aksenCover};'></div>
                          </div>";
                } else if ($slide['tipe'] == 'closing') {
                    $judul_tutup = !empty($slide['judul']) ? htmlspecialchars($slide['judul']) : "TERIMA KASIH";
                    $subjudul_tutup = !empty($subjudul) ? htmlspecialchars($subjudul) : "REPORT PERIODE: $labelBulanDari - $labelBulanSampai";
                    $warnaTutupJudul = !empty($slide['warna_judul']) ? $slide['warna_judul'] : '#ffffff';
                    $warnaTutupSub = !empty($slide['warna_subjudul']) ? $slide['warna_subjudul'] : '#00e396';
                    $aksenTutup = !empty($slide['warna_aksen']) ? $slide['warna_aksen'] : $warnaTutupSub;

                    echo "<div class='d-flex flex-column justify-content-center align-items-center anim-cover' style='height: 100%;'>
                            <i class='fas fa-check-circle mb-4' style='font-size: 5em; color: {$aksenTutup}; filter: drop-shadow(0 0 15px {$aksenTutup}80);'></i>
                            <h1 style='color: {$warnaTutupJudul}; font-size: 4em; font-weight: 900; text-shadow: 0 0 20px {$aksenTutup}80; letter-spacing: 3px; text-transform: uppercase;'>" . $judul_tutup . "</h1>
                            
                            <h3 style='color: {$warnaTutupSub}; font-weight: bold; letter-spacing: 2px;' class='mt-3'>{$subjudul_tutup}</h3>
                            
                            <div style='margin-top: 30px; width: 80px; height: 4px; background: {$aksenTutup}; border-radius: 5px; box-shadow: 0 0 10px {$aksenTutup};'></div>
                          </div>";
                } else {
                    $custom1 = isset($slide['custom1']) ? $slide['custom1'] : null;
                    $custom2 = isset($slide['custom2']) ? $slide['custom2'] : null;

                    if (isset($slide['layout']) && $slide['layout'] == '2_kolom') {
                        $col1 = 'col-md-6';
                        $col2 = 'col-md-6';
                        if ($slide['tipe'] == 'sales_kecamatan' && $slide['tipe2'] == 'member_kecamatan') {
                            $col1 = 'col-md-8';
                            $col2 = 'col-md-4';
                        }
                        echo "<div class='container-fluid p-0'><div class='row'>";
                        echo "<div class='{$col1}'>" . getHtmlLaporan($slide['tipe'], $labelBulanDari, $labelBulanSampai, $custom1) . "</div>";
                        echo "<div class='{$col2}'>" . getHtmlLaporan($slide['tipe2'], $labelBulanDari, $labelBulanSampai, $custom2) . "</div>";
                        echo "</div></div>";
                    } else {
                        echo "<div class='container-fluid'>" . getHtmlLaporan($slide['tipe'], $labelBulanDari, $labelBulanSampai, $custom1) . "</div>";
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
        // 🔹 FUNGSI RENDER TABEL PRODUK (UNTUK PRESENTASI - 1 HALAMAN ATAS BAWAH)
        window.renderTabelProduk = function() {
            let dataRaw = [];
            try {
                if (typeof globalDataProduk !== 'undefined') dataRaw = globalDataProduk;
            } catch (e) {}

            document.querySelectorAll('.ppt-produk-container').forEach(container => {
                const catId = container.getAttribute('data-kategori');

                let divTitle = '';
                if (catId === 'food') divTitle = 'DIVISI 1 : FOOD';
                else if (catId === 'nonfood') divTitle = 'DIVISI 2 : NON FOOD';
                else if (catId === 'gms') divTitle = 'DIVISI 3 : GMS';
                else if (catId === 'perishable') divTitle = 'DIVISI 4 : PERISHABLE';
                else if (catId === 'tobacco') divTitle = 'KHUSUS : TOBACCO';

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

                const mkTable = (d, t, c, icon) => {
                    let rows = d.map(i => {
                        let pctSales = i.sales_p1 != 0 ? (i.grow_sales / i.sales_p1) * 100 : (i.grow_sales > 0 ? 100 : 0);
                        let pctMargin = i.margin_p1 != 0 ? (i.grow_margin / i.margin_p1) * 100 : (i.grow_margin > 0 ? 100 : 0);

                        return `<tr>
                            <td class='text-left text-truncate' style='max-width: 110px;' title='${i.dept_nama || '-'}'>${i.dept_nama || '-'}</td>
                            <td class='text-center' style='width: 80px;'>${i.plu || i.prdcd || '-'}</td>
                            <td class='text-left text-truncate font-weight-bold text-white' style='max-width: 260px;' title='${i.nama_barang || '-'}'>${i.nama_barang || '-'}</td>
                            <td class='text-right'>${Math.round(i.sales_p1 || 0).toLocaleString('id-ID')}</td>
                            <td class='text-right'>${Math.round(i.margin_p1 || 0).toLocaleString('id-ID')}</td>
                            <td class='text-right'>${Math.round(i.sales_p2 || 0).toLocaleString('id-ID')}</td>
                            <td class='text-right'>${Math.round(i.margin_p2 || 0).toLocaleString('id-ID')}</td>
                            <td class='text-right ${c} font-weight-bold'>${Math.round(i.grow_sales || 0).toLocaleString('id-ID')}</td>
                            <td class='text-right ${c} font-weight-bold'>${Math.abs(pctSales).toFixed(1)}%</td>
                            <td class='text-right ${c} font-weight-bold'>${Math.round(i.grow_margin || 0).toLocaleString('id-ID')}</td>
                            <td class='text-right ${c} font-weight-bold'>${Math.abs(pctMargin).toFixed(1)}%</td>
                        </tr>`;
                    }).join('');

                    return `
                    <div class="card-table-wrapper mb-2">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class='${c} font-weight-bold text-left' style='font-size: 0.78em; letter-spacing: 0.5px;'>${icon} ${t}</span>
                            <span class="badge badge-dark text-muted" style="font-size: 0.52em; border: 1px solid rgba(255,255,255,0.15); padding: 2px 5px;">Top 10</span>
                        </div>
                        <table class='table table-bordered m-0 w-100'>
                            <thead class='text-dark'>
                                <tr>
                                    <th rowspan='2' class='align-middle text-center' style='background-color: #f8f9fa;'>DEPT</th>
                                    <th rowspan='2' class='align-middle text-center' style='background-color: #f8f9fa;'>PLU</th>
                                    <th rowspan='2' class='align-middle text-center' style='background-color: #f8f9fa;'>BARANG</th>
                                    <th colspan='2' class='text-center' style='background-color: #ffff00;'>${window.namaBulanP1}</th>
                                    <th colspan='2' class='text-center' style='background-color: #00b050; color:#fff !important;'>${window.namaBulanP2}</th>
                                    <th colspan='4' class='text-center' style='background-color: #5b9bd5; color:#fff !important;'>GROWTH</th>
                                </tr>
                                <tr>
                                    <th class='text-center' style='background-color: #fff2cc;'>SALES</th>
                                    <th class='text-center' style='background-color: #fff2cc;'>MARG</th>
                                    <th class='text-center' style='background-color: #e2efda;'>SALES</th>
                                    <th class='text-center' style='background-color: #e2efda;'>MARG</th>
                                    <th class='text-center' style='background-color: #ddebf7;'>Rp SLS</th>
                                    <th class='text-center' style='background-color: #ddebf7;'>% SLS</th>
                                    <th class='text-center' style='background-color: #ddebf7;'>Rp MRG</th>
                                    <th class='text-center' style='background-color: #ddebf7;'>% MRG</th>
                                </tr>
                            </thead>
                            <tbody>${rows || `<tr><td colspan="11" class="text-center text-white py-2">No Data</td></tr>`}</tbody>
                        </table>
                    </div>`;
                };

                container.innerHTML = `
                    <div style="background: linear-gradient(90deg, #1e293b, #2b395d, #1e293b); border: 1px solid rgba(0, 210, 255, 0.35); border-radius: 6px; padding: 4px 14px; margin-bottom: 6px; color: white; width: 100%; box-shadow: 0 3px 8px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: space-between;">
                        <h5 style="margin:0; font-size: 0.95em; font-weight: bold; letter-spacing: 1.2px; color: #00d2ff;"><i class="fas fa-layer-group mr-2"></i> ${divTitle}</h5>
                        <span class="badge badge-dark text-muted" style="font-size: 0.58em; border: 1px solid rgba(255,255,255,0.15);">Top 10 Item Turun & Naik</span>
                    </div>
                    ${mkTable(worst, 'ITEM TURUN (Worst Growth)', 'text-danger', '🔻')}
                    ${mkTable(best, 'ITEM NAIK (Best Growth)', 'text-success', '🔼')}`;
            });
        };

        // 🔹 FUNGSI KHUSUS SL SUPPLIER UNTUK MODE PRESENTASI
        function renderSLSupplierPresentasi() {
            // Ngambil data dari input hidden khusus SL Supplier
            let startDate = document.getElementById('slBulanMulai').value;
            let endDate = document.getElementById('slBulanSelesai').value;

            fetch(`report_spi/api_sl_perbulan.php?start_date=${startDate}&end_date=${endDate}`)
                .then(response => response.json())
                .then(res => {
                    if (res.status === 'error' || !res.meta) return;

                    if ($.fn.DataTable.isDataTable('#tabelServiceLevel')) {
                        $('#tabelServiceLevel').DataTable().clear().destroy();
                    }

                    let months = res.meta.months;
                    let tr1 = `<tr><th rowspan="2" class="align-middle" style="background-color: #a9d08e; color: #000;">NO</th>
                                   <th rowspan="2" class="align-middle" style="background-color: #a9d08e; color: #000;">KODE</th>
                                   <th rowspan="2" class="align-middle text-left" style="background-color: #a9d08e; color: #000;">NAMA SUPPLIER</th>`;
                    let tr2 = `<tr>`;

                    let bgColors = ['#5b9bd5', '#9bc2e6', '#ffc000', '#f4b084', '#c6e0b4'];
                    let subColors = ['#d9e1f2', '#d9e1f2', '#fff2cc', '#fce4d6', '#e2efda'];

                    months.forEach((m, index) => {
                        let c1 = bgColors[index % bgColors.length];
                        let c2 = subColors[index % subColors.length];
                        tr1 += `<th colspan="3" style="background-color: ${c1}; color: #000;">${m.label}</th>`;
                        tr2 += `<th style="background-color: ${c2}; color: #000;">PO</th>
                                <th style="background-color: ${c2}; color: #000;">BPB</th>
                                <th style="background-color: ${c2}; color: #000;">%</th>`;
                    });

                    tr1 += `</tr>`;
                    tr2 += `</tr>`;
                    document.getElementById('theadServiceLevel').innerHTML = tr1 + tr2;

                    let dtColumns = [{
                            data: null,
                            className: "text-center",
                            render: (d, t, r, meta) => meta.row + 1
                        },
                        {
                            data: "kode_supplier",
                            className: "text-center font-weight-bold text-info"
                        },
                        {
                            data: "nama_supplier",
                            className: "text-left"
                        }
                    ];

                    months.forEach(m => {
                        let key = m.key;
                        dtColumns.push({
                            data: `${key}.rph_po`,
                            className: "text-right",
                            render: $.fn.dataTable.render.number(',', '.', 0)
                        });
                        dtColumns.push({
                            data: `${key}.rph_bpb`,
                            className: "text-right",
                            render: $.fn.dataTable.render.number(',', '.', 0)
                        });
                        dtColumns.push({
                            data: `${key}.persen`,
                            className: "text-center font-weight-bold",
                            render: d => d + '%'
                        });
                    });

                    $('#tabelServiceLevel').DataTable({
                        data: res.data,
                        columns: dtColumns,
                        paging: false,
                        info: false,
                        searching: false,
                        autoWidth: false,
                        ordering: true
                    });
                });
        }

        // 🔹 INIT REVEAL.JS
        Reveal.initialize({
            controls: true,
            progress: true,
            center: true,
            hash: true,
            transitionSpeed: 'slow',
            width: "100%",
            height: "100%",
            margin: 0.05
        });

        // 🔹 EVENT SAAT SLIDE READY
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

            // Panggil SL Supplier Jika ada
            if (document.getElementById('tabelServiceLevel')) {
                renderSLSupplierPresentasi();
            }

            setTimeout(() => clearInterval(t), 10000);
        });

        // 🔹 EVENT SAAT GANTI SLIDE (Transisi Awan)
        Reveal.on('slidechanged', () => {
            const cloudWipe = document.getElementById('cloud-transition');
            if (cloudWipe) {
                cloudWipe.classList.remove('active');
                void cloudWipe.offsetWidth;
                cloudWipe.classList.add('active');
            }
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 500);
        });

        // ================= LASER POINTER CONTROLLER =================
        let laserActive = true;
        let currentLaserColor = '#ff1744';

        function getSvgCursor(hex) {
            let encodedHex = encodeURIComponent(hex);
            return `url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 28 28"><circle cx="14" cy="14" r="8" fill="${encodedHex}" stroke="%23ffffff" stroke-width="2"/><circle cx="14" cy="14" r="3" fill="%23ffffff"/></svg>') 14 14, default`;
        }

        // Set default laser mode on load
        document.body.classList.add('laser-mode');
        document.body.style.cursor = getSvgCursor(currentLaserColor);

        window.addEventListener('mousemove', (e) => {
            if (!laserActive) return;
            const lp = document.getElementById('laser-pointer');
            if (lp) {
                lp.style.left = e.clientX + 'px';
                lp.style.top = e.clientY + 'px';
            }
        });

        window.addEventListener('mousedown', () => {
            const lp = document.getElementById('laser-pointer');
            if (lp) lp.classList.add('laser-click');
        });

        window.addEventListener('mouseup', () => {
            const lp = document.getElementById('laser-pointer');
            if (lp) lp.classList.remove('laser-click');
        });

        function toggleLaserPointer() {
            laserActive = !laserActive;
            const lp = document.getElementById('laser-pointer');
            const laserBtn = document.getElementById('btnToggleLaser');

            if (laserActive) {
                document.body.classList.add('laser-mode');
                document.body.style.cursor = getSvgCursor(currentLaserColor);
                if (laserBtn) {
                    laserBtn.classList.add('active');
                    laserBtn.innerHTML = '<i class="fas fa-bullseye"></i> <span>Laser ON</span>';
                    laserBtn.style.color = currentLaserColor;
                    laserBtn.style.borderColor = currentLaserColor;
                    laserBtn.style.background = `${currentLaserColor}25`;
                }
                if (lp) lp.style.display = 'block';
            } else {
                document.body.classList.remove('laser-mode');
                document.body.style.cursor = 'default';
                if (laserBtn) {
                    laserBtn.classList.remove('active');
                    laserBtn.innerHTML = '<i class="fas fa-mouse-pointer"></i> <span>Laser OFF</span>';
                    laserBtn.style.color = '#fff';
                    laserBtn.style.borderColor = 'transparent';
                    laserBtn.style.background = 'transparent';
                }
                if (lp) lp.style.display = 'none';
            }
        }

        function setLaserColor(hex) {
            currentLaserColor = hex;
            document.body.style.cursor = getSvgCursor(hex);

            const lp = document.getElementById('laser-pointer');
            const laserBtn = document.getElementById('btnToggleLaser');
            const dot = lp ? lp.querySelector('.laser-dot') : null;
            const ring = lp ? lp.querySelector('.laser-ring') : null;

            if (dot) {
                dot.style.background = hex;
                dot.style.boxShadow = `0 0 10px ${hex}, 0 0 20px ${hex}, 0 0 35px ${hex}E6`;
            }
            if (ring) {
                ring.style.borderColor = `${hex}80`;
            }
            if (laserBtn && laserActive) {
                laserBtn.style.color = hex;
                laserBtn.style.borderColor = hex;
                laserBtn.style.background = `${hex}25`;
            }
            document.querySelectorAll('.laser-color-dot').forEach(el => {
                let isMatch = el.style.background.includes(hex) || el.getAttribute('style').includes(hex);
                el.classList.toggle('active', isMatch);
            });
        }

        // Shortcut Keyboard: Tekan 'L' untuk On/Off Laser
        window.addEventListener('keydown', (e) => {
            if (e.key === 'l' || e.key === 'L') {
                if (['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) return;
                toggleLaserPointer();
            }
        });
    </script>
</body>

</html>