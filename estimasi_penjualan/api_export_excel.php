<?php
// estimasi_penjualan/api_export_excel.php
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../lib/SimpleXLSXGen.php';

use Shuchkin\SimpleXLSXGen;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true);

if (!is_array($payload) || !isset($payload['rows']) || !is_array($payload['rows'])) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Payload data tidak valid']);
    exit;
}

$rows       = $payload['rows'];
$basisHarga = isset($payload['basis_harga']) ? (string) $payload['basis_harga'] : 'net_mm';
$basisLabel = isset($payload['basis_label']) ? (string) $payload['basis_label'] : 'Harga Net MM';
$filterInfo = isset($payload['filter_info']) ? (string) $payload['filter_info'] : 'Semua';

function cleanCellText($val)
{
    // SimpleXLSXGen sudah melakukan XML escaping via self::esc(),
    // cukup ganti '<' agar tidak dianggap tag HTML oleh SimpleXLSXGen
    return str_replace('<', '‹', (string) $val);
}

function fmtNum($val, $dec = 2)
{
    $num = (float) $val;
    if (abs($num) < 0.0000001) {
        $num = 0.0;
    }
    return number_format($num, $dec, '.', '');
}

// Accounting formats (Excel Indonesia)
$nfRpInt  = '_(&quot;Rp&quot;* #,##0_);_(&quot;Rp&quot;* (#,##0);_(&quot;Rp&quot;* &quot;-&quot;_);_(@_)';
$nfRpDec  = '_(&quot;Rp&quot;* #,##0.00_);_(&quot;Rp&quot;* (#,##0.00);_(&quot;Rp&quot;* &quot;-&quot;??_);_(@_)';
$nfQtyInt = '_(* #,##0_);_(* (#,##0);_(* &quot;-&quot;_);_(@_)';
$nfQtyDec = '_(* #,##0.00_);_(* (#,##0.00);_(* &quot;-&quot;??_);_(@_)';
$nfPct    = '0.00%;[Red]-0.00%;&quot;-&quot;';

// Tentukan kolom harga di Sheet 1 untuk formula Est. Sales & DPP
$priceColLetter = 'N';
$dppSrcCol      = 'L';
if ($basisHarga === 'mm') {
    $priceColLetter = 'L';
} elseif ($basisHarga === 'normal') {
    $priceColLetter = 'K';
    $dppSrcCol      = 'K';
}

// Style definitions
$titleStyle    = 'font-size="14" bgcolor="#1B365D" color="#FFFFFF" height="28" border="thin"';
$subtitleStyle = 'font-size="10" bgcolor="#EBF3FA" color="#1B365D" height="20" border="thin"';

$grpProd  = 'bgcolor="#2C3E50" color="#FFFFFF" border="thin" height="20"';
$grpAvg   = 'bgcolor="#1F618D" color="#FFFFFF" border="thin" height="20"';
$grpHrg   = 'bgcolor="#117864" color="#FFFFFF" border="thin" height="20"';
$grpCost  = 'bgcolor="#7D6608" color="#FFFFFF" border="thin" height="20"';
$grpStock = 'bgcolor="#B7950B" color="#FFFFFF" border="thin" height="20"';
$grpSim   = 'bgcolor="#154360" color="#FFFFFF" border="thin" height="20"';

$hdrProd  = 'bgcolor="#34495E" color="#FFFFFF" border="thin" height="28"';
$hdrAvg   = 'bgcolor="#2980B9" color="#FFFFFF" border="thin" height="28"';
$hdrHrg   = 'bgcolor="#16A085" color="#FFFFFF" border="thin" height="28"';
$hdrCost  = 'bgcolor="#9A7D0A" color="#FFFFFF" border="thin" height="28"';
$hdrStock = 'bgcolor="#F9E79F" color="#1A252F" border="thin" height="28"';
$hdrSim   = 'bgcolor="#2471A3" color="#FFFFFF" border="thin" height="28"';
$hdrSimIn = 'bgcolor="#D6EAF8" color="#154360" border="thin" height="28"';

$totalStyle = 'bgcolor="#D4EFDF" color="#145A32" border="thin" height="22"';

$sheet1 = [];
$emptyCols28 = array_fill(0, 28, '');

// Row 1: Group Headers
$row1 = $emptyCols28;
$row1[0]  = '<style ' . $grpProd . '><center><middle><b>INFORMASI PRODUK</b></middle></center></style>';
$row1[8]  = '<style ' . $grpAvg . '><center><middle><b>AVG SALES / BLN</b></middle></center></style>';
$row1[10] = '<style ' . $grpHrg . '><center><middle><b>HARGA JUAL & DPP</b></middle></center></style>';
$row1[15] = '<style ' . $grpCost . '><center><middle><b>COST & MARGIN (BASIS IAS)</b></middle></center></style>';
$row1[21] = '<style ' . $grpStock . '><center><middle><b>STOCK / LPP</b></middle></center></style>';
$row1[24] = '<style ' . $grpSim . '><center><middle><b>SIMULASI & ESTIMASI PENJUALAN</b></middle></center></style>';
$sheet1[] = $row1;

// Row 2: Column Headers
$sheet1[] = [
    '<style ' . $hdrProd . '><center><middle><wraptext><b>No</b></wraptext></middle></center></style>',
    '<style ' . $hdrProd . '><center><middle><wraptext><b>Div</b></wraptext></middle></center></style>',
    '<style ' . $hdrProd . '><center><middle><wraptext><b>Dept</b></wraptext></middle></center></style>',
    '<style ' . $hdrProd . '><center><middle><wraptext><b>PLU IGR</b></wraptext></middle></center></style>',
    '<style ' . $hdrProd . '><left><middle><wraptext><b>Nama Produk</b></wraptext></middle></left></style>',
    '<style ' . $hdrProd . '><center><middle><wraptext><b>Unit</b></wraptext></middle></center></style>',
    '<style ' . $hdrProd . '><center><middle><wraptext><b>Frac</b></wraptext></middle></center></style>',
    '<style ' . $hdrProd . '><center><middle><wraptext><b>Status Tag</b></wraptext></middle></center></style>',
    '<style ' . $hdrAvg . '><center><middle><wraptext><b>Avg Sales/Bln (Rp)</b></wraptext></middle></center></style>',
    '<style ' . $hdrAvg . '><center><middle><wraptext><b>Avg Qty/Bln</b></wraptext></middle></center></style>',
    '<style ' . $hdrHrg . '><center><middle><wraptext><b>Harga Normal</b></wraptext></middle></center></style>',
    '<style ' . $hdrHrg . '><center><middle><wraptext><b>Harga Jual / MD</b></wraptext></middle></center></style>',
    '<style ' . $hdrHrg . '><center><middle><wraptext><b>Cashback MM</b></wraptext></middle></center></style>',
    '<style ' . $hdrHrg . '><center><middle><wraptext><b>Harga Net MM</b></wraptext></middle></center></style>',
    '<style ' . $hdrHrg . '><center><middle><wraptext><b>DPP</b></wraptext></middle></center></style>',
    '<style ' . $hdrCost . '><center><middle><wraptext><b>ACost</b></wraptext></middle></center></style>',
    '<style ' . $hdrCost . '><center><middle><wraptext><b>LCost</b></wraptext></middle></center></style>',
    '<style ' . $hdrCost . '><center><middle><wraptext><b>Margin ACost (%)</b></wraptext></middle></center></style>',
    '<style ' . $hdrCost . '><center><middle><wraptext><b>Margin ACost (Rp)</b></wraptext></middle></center></style>',
    '<style ' . $hdrCost . '><center><middle><wraptext><b>Margin LCost (%)</b></wraptext></middle></center></style>',
    '<style ' . $hdrCost . '><center><middle><wraptext><b>Margin LCost (Rp)</b></wraptext></middle></center></style>',
    '<style ' . $hdrStock . '><center><middle><wraptext><b>LPP (Pcs)</b></wraptext></middle></center></style>',
    '<style ' . $hdrStock . '><center><middle><wraptext><b>Stock (Ctn)</b></wraptext></middle></center></style>',
    '<style ' . $hdrStock . '><center><middle><wraptext><b>Rp Stock</b></wraptext></middle></center></style>',
    '<style ' . $hdrSimIn . '><center><middle><wraptext><b>Simulasi (Ctn)</b></wraptext></middle></center></style>',
    '<style ' . $hdrSim . '><center><middle><wraptext><b>Est. Margin ACost</b></wraptext></middle></center></style>',
    '<style ' . $hdrSim . '><center><middle><wraptext><b>Est. Margin LCost</b></wraptext></middle></center></style>',
    '<style ' . $hdrSim . '><center><middle><wraptext><b>Est. Sales (Rp)</b></wraptext></middle></center></style>',
];

$sumAvgSales       = 0.0;
$sumLppPcs         = 0.0;
$sumStockCtn       = 0.0;
$sumRpStock        = 0.0;
$sumSimQty         = 0.0;
$sumEstMarginAcost = 0.0;
$sumEstMarginLcost = 0.0;
$sumEstSales       = 0.0;
$simItemCount      = 0;

$startDataRow = 3;

foreach ($rows as $idx => $r) {
    $excelRow = $startDataRow + $idx;
    $isAlt    = ($idx % 2 === 1);
    $bgAttr   = $isAlt ? ' bgcolor="#F8FAFC"' : '';
    $baseSt   = 'border="thin"' . $bgAttr;

    $frac        = (float) ($r['frac'] ?? 0);
    $unit        = (string) ($r['unit'] ?? '');
    $isBkp       = !empty($r['is_bkp']);
    $nilaippn    = (float) ($r['nilaippn'] ?? 11);
    $ppnFactor   = 1.0 + ($nilaippn / 100.0);
    $ppnFactorStr = rtrim(rtrim(number_format($ppnFactor, 4, '.', ''), '0'), '.');

    $avgSalesRph = (float) ($r['avg_sales_rph'] ?? 0);
    $avgQtyUnit  = (float) ($r['avg_qty_unit'] ?? 0);
    $hrgNormal   = (float) ($r['hrg_normal'] ?? 0);
    $hrgMm       = (float) ($r['hrg_mm'] ?? 0);
    $cbMm        = (float) ($r['cb_mm'] ?? 0);
    $hrgNetMm    = (float) ($r['hrg_net_mm'] ?? 0);
    $dpp         = (float) ($r['dpp'] ?? 0);
    $acost       = (float) ($r['acost'] ?? 0);
    $lcost       = (float) ($r['lcost'] ?? 0);
    $mgnPctA     = ((float) ($r['margin_pct_acost'] ?? 0)) / 100.0;
    $mgnRpA      = (float) ($r['margin_rp_acost'] ?? 0);
    $mgnPctL     = ((float) ($r['margin_pct_lcost'] ?? 0)) / 100.0;
    $mgnRpL      = (float) ($r['margin_rp_lcost'] ?? 0);
    $lppPcs      = (float) ($r['lpp_pcs'] ?? 0);
    $stockCtn    = (float) ($r['stock_ctn'] ?? 0);
    $rpStock     = (float) ($r['rp_stock'] ?? 0);
    $simQty      = (float) ($r['sim_qty'] ?? 0);

    // Formula Excel per kolom turunan
    $fNetMm   = 'L' . $excelRow . '-M' . $excelRow;
    $fDpp     = ($isBkp && $unit !== 'KG') ? ($dppSrcCol . $excelRow . '/' . $ppnFactorStr) : ($dppSrcCol . $excelRow);
    $fMgnPctA = 'IFERROR((O' . $excelRow . '-P' . $excelRow . ')/O' . $excelRow . ',0)';
    $fMgnRpA  = 'O' . $excelRow . '-P' . $excelRow;
    $fMgnPctL = 'IFERROR((O' . $excelRow . '-Q' . $excelRow . ')/O' . $excelRow . ',0)';
    $fMgnRpL  = 'O' . $excelRow . '-Q' . $excelRow;
    if ($unit === 'KG' && $frac == 1000.0) {
        $fStockCtn = 'V' . $excelRow . '/1000';
    } elseif ($frac > 0) {
        $fStockCtn = 'V' . $excelRow . '/G' . $excelRow;
    } else {
        $fStockCtn = 'V' . $excelRow;
    }
    $fRpStock = 'W' . $excelRow . '*P' . $excelRow;

    $hargaBasis = $hrgNetMm;
    if ($basisHarga === 'mm') {
        $hargaBasis = $hrgMm;
    } elseif ($basisHarga === 'normal') {
        $hargaBasis = $hrgNormal;
    }

    $estMarginA = $simQty * $mgnRpA;
    $estMarginL = $simQty * $mgnRpL;
    $estSales   = $simQty * $hargaBasis;

    $sumAvgSales       += $avgSalesRph;
    $sumLppPcs         += $lppPcs;
    $sumStockCtn       += $stockCtn;
    $sumRpStock        += $rpStock;
    $sumSimQty         += $simQty;
    $sumEstMarginAcost += $estMarginA;
    $sumEstMarginLcost += $estMarginL;
    $sumEstSales       += $estSales;
    if ($simQty > 0) {
        $simItemCount++;
    }

    $mgnAColor  = ($mgnRpA < 0) ? ' color="#C0392B"' : '';
    $mgnLColor  = ($mgnRpL < 0) ? ' color="#C0392B"' : '';
    $estAColor  = ($estMarginA < 0) ? ' color="#C0392B"' : '';
    $estLColor  = ($estMarginL < 0) ? ' color="#C0392B"' : '';
    $tagColor   = (($r['status_tag'] ?? '') === 'Discontinue') ? ' color="#C0392B"' : ' color="#1E8449"';

    $stockCtnSt = 'border="thin" bgcolor="#FEF9E7" color="#7D6608"';
    $simInSt    = 'border="thin" bgcolor="#EBF5FB" color="#154360"';

    $sheet1[] = [
        '<style ' . $baseSt . '><center>' . ($idx + 1) . '</center></style>',
        '<style ' . $baseSt . '><center>' . cleanCellText($r['div'] ?? '') . '</center></style>',
        '<style ' . $baseSt . '><center>' . cleanCellText($r['dept'] ?? '') . '</center></style>',
        '<style ' . $baseSt . '><center><raw>' . cleanCellText($r['plu'] ?? '') . '</raw></center></style>',
        '<style ' . $baseSt . '><left>' . cleanCellText($r['nama_barang'] ?? '') . '</left></style>',
        '<style ' . $baseSt . '><center>' . cleanCellText($r['unit'] ?? '') . '</center></style>',
        '<style ' . $baseSt . ' nf="' . $nfQtyInt . '">' . fmtNum($r['frac'] ?? 0, 0) . '</style>',
        '<style ' . $baseSt . $tagColor . '><center>' . cleanCellText($r['status_tag'] ?? '') . '</center></style>',
        '<style ' . $baseSt . ' nf="' . $nfRpInt . '">' . fmtNum($avgSalesRph, 0) . '</style>',
        '<style ' . $baseSt . ' nf="' . $nfQtyDec . '">' . fmtNum($avgQtyUnit, 2) . '</style>',
        '<style ' . $baseSt . ' nf="' . $nfRpInt . '">' . fmtNum($hrgNormal, 0) . '</style>',
        '<style ' . $baseSt . ' nf="' . $nfRpInt . '">' . fmtNum($hrgMm, 0) . '</style>',
        '<style ' . $baseSt . ($cbMm > 0 ? ' color="#1E8449"' : '') . ' nf="' . $nfRpInt . '">' . fmtNum($cbMm, 0) . '</style>',
        '<style ' . $baseSt . ' color="#1F618D" nf="' . $nfRpInt . '"><b><f v="' . fmtNum($hrgNetMm, 0) . '">' . $fNetMm . '</f></b></style>',
        '<style ' . $baseSt . ' nf="' . $nfRpDec . '"><f v="' . fmtNum($dpp, 6) . '">' . $fDpp . '</f></style>',
        '<style ' . $baseSt . ' nf="' . $nfRpDec . '">' . fmtNum($acost, 6) . '</style>',
        '<style ' . $baseSt . ' nf="' . $nfRpDec . '">' . fmtNum($lcost, 6) . '</style>',
        '<style ' . $baseSt . $mgnAColor . ' nf="' . $nfPct . '"><f v="' . fmtNum($mgnPctA, 6) . '">' . $fMgnPctA . '</f></style>',
        '<style ' . $baseSt . $mgnAColor . ' nf="' . $nfRpDec . '"><f v="' . fmtNum($mgnRpA, 6) . '">' . $fMgnRpA . '</f></style>',
        '<style ' . $baseSt . $mgnLColor . ' nf="' . $nfPct . '"><f v="' . fmtNum($mgnPctL, 6) . '">' . $fMgnPctL . '</f></style>',
        '<style ' . $baseSt . $mgnLColor . ' nf="' . $nfRpDec . '"><f v="' . fmtNum($mgnRpL, 6) . '">' . $fMgnRpL . '</f></style>',
        '<style ' . $baseSt . ' nf="' . $nfQtyInt . '">' . fmtNum($lppPcs, 0) . '</style>',
        '<style ' . $stockCtnSt . ' nf="' . $nfQtyInt . '"><b><f v="' . fmtNum($stockCtn, 4) . '">' . $fStockCtn . '</f></b></style>',
        '<style ' . $baseSt . ' nf="' . $nfRpInt . '"><f v="' . fmtNum($rpStock, 2) . '">' . $fRpStock . '</f></style>',
        '<style ' . $simInSt . ' nf="' . $nfQtyInt . '"><b>' . fmtNum($simQty, 0) . '</b></style>',
        '<style ' . $baseSt . $estAColor . ' nf="' . $nfRpDec . '"><f v="' . fmtNum($estMarginA, 2) . '">Y' . $excelRow . '*S' . $excelRow . '</f></style>',
        '<style ' . $baseSt . $estLColor . ' nf="' . $nfRpDec . '"><f v="' . fmtNum($estMarginL, 2) . '">Y' . $excelRow . '*U' . $excelRow . '</f></style>',
        '<style ' . $baseSt . ' color="#154360" nf="' . $nfRpInt . '"><b><f v="' . fmtNum($estSales, 0) . '">Y' . $excelRow . '*' . $priceColLetter . $excelRow . '</f></b></style>',
    ];
}

$lastDataRow = $startDataRow + max(0, count($rows) - 1);
$totalRowNum = $lastDataRow + 1;

// Row Total Keseluruhan
if (count($rows) > 0) {
    $sheet1[] = [
        '<style ' . $totalStyle . '><center><b>TOTAL KESELURUHAN</b></center></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '><left><b>' . count($rows) . ' Produk</b></left></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . ' nf="' . $nfRpInt . '"><b><f v="' . fmtNum($sumAvgSales, 0) . '">SUM(I' . $startDataRow . ':I' . $lastDataRow . ')</f></b></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . '></style>',
        '<style ' . $totalStyle . ' nf="' . $nfQtyInt . '"><b><f v="' . fmtNum($sumLppPcs, 0) . '">SUM(V' . $startDataRow . ':V' . $lastDataRow . ')</f></b></style>',
        '<style ' . $totalStyle . ' nf="' . $nfQtyInt . '"><b><f v="' . fmtNum($sumStockCtn, 0) . '">SUM(W' . $startDataRow . ':W' . $lastDataRow . ')</f></b></style>',
        '<style ' . $totalStyle . ' nf="' . $nfRpInt . '"><b><f v="' . fmtNum($sumRpStock, 0) . '">SUM(X' . $startDataRow . ':X' . $lastDataRow . ')</f></b></style>',
        '<style ' . $totalStyle . ' nf="' . $nfQtyInt . '"><b><f v="' . fmtNum($sumSimQty, 0) . '">SUM(Y' . $startDataRow . ':Y' . $lastDataRow . ')</f></b></style>',
        '<style ' . $totalStyle . ' nf="' . $nfRpDec . '"><b><f v="' . fmtNum($sumEstMarginAcost, 2) . '">SUM(Z' . $startDataRow . ':Z' . $lastDataRow . ')</f></b></style>',
        '<style ' . $totalStyle . ' nf="' . $nfRpDec . '"><b><f v="' . fmtNum($sumEstMarginLcost, 2) . '">SUM(AA' . $startDataRow . ':AA' . $lastDataRow . ')</f></b></style>',
        '<style ' . $totalStyle . ' nf="' . $nfRpInt . '"><b><f v="' . fmtNum($sumEstSales, 0) . '">SUM(AB' . $startDataRow . ':AB' . $lastDataRow . ')</f></b></style>',
    ];
}

// ==================================================
// SHEET 2: RINGKASAN SIMULASI
// ==================================================
$s2Hdr = 'bgcolor="#1B365D" color="#FFFFFF" border="thin" height="24"';
$s2Lbl = 'bgcolor="#F8FAFC" border="thin" height="22"';
$s2Val = 'bgcolor="#FFFFFF" border="thin" height="22"';
$s2Hi  = 'bgcolor="#EBF5FB" color="#154360" border="thin" height="22"';

$sheet2 = [
    ['<style ' . $titleStyle . '><center><middle><b>RINGKASAN ESTIMASI PENJUALAN & MARGIN</b></middle></center></style>', '', ''],
    ['<style ' . $subtitleStyle . '><left><middle>Export: ' . date('d/m/Y H:i') . ' WIB  |  Filter: ' . cleanCellText($filterInfo) . '</middle></left></style>', '', ''],
    ['', '', ''],
    [
        '<style ' . $s2Hdr . '><left><middle><b>Indikator Ringkasan</b></middle></left></style>',
        '<style ' . $s2Hdr . '><right><middle><b>Nilai</b></middle></right></style>',
        '<style ' . $s2Hdr . '><left><middle><b>Keterangan</b></middle></left></style>',
    ],
    [
        '<style ' . $s2Lbl . '><left><b>Basis Harga Est. Sales</b></left></style>',
        '<style ' . $s2Val . '><right><b>' . cleanCellText($basisLabel) . '</b></right></style>',
        '<style ' . $s2Val . '><left>Margin ACost & LCost dihitung dari Harga Normal / Promo MD (IAS)</left></style>',
    ],
    [
        '<style ' . $s2Lbl . '><left><b>Total Produk Ditampilkan</b></left></style>',
        '<style ' . $s2Val . ' nf="' . $nfQtyInt . '">' . count($rows) . '</style>',
        '<style ' . $s2Val . '><left>Jumlah baris produk sesuai filter saat export</left></style>',
    ],
    [
        '<style ' . $s2Lbl . '><left><b>Item Disimulasikan</b></left></style>',
        '<style ' . $s2Val . ' nf="' . $nfQtyInt . '">' . $simItemCount . '</style>',
        '<style ' . $s2Val . '><left>Jumlah item yang diisi Qty Simulasi lebih dari 0</left></style>',
    ],
    [
        '<style ' . $s2Lbl . '><left><b>Total Qty Simulasi (Ctn/Unit)</b></left></style>',
        '<style ' . $s2Hi . ' nf="' . $nfQtyInt . '"><b><f v="' . fmtNum($sumSimQty, 0) . '">\'Estimasi Penjualan\'!Y' . $totalRowNum . '</f></b></style>',
        '<style ' . $s2Val . '><left>Akumulasi kolom Simulasi (Ctn)</left></style>',
    ],
    [
        '<style ' . $s2Lbl . '><left><b>Total Estimasi Sales (Rp)</b></left></style>',
        '<style ' . $s2Hi . ' nf="' . $nfRpInt . '"><b><f v="' . fmtNum($sumEstSales, 0) . '">\'Estimasi Penjualan\'!AB' . $totalRowNum . '</f></b></style>',
        '<style ' . $s2Val . '><left>Akumulasi Est. Sales sesuai basis harga terpilih</left></style>',
    ],
    [
        '<style ' . $s2Lbl . '><left><b>Total Estimasi Margin ACost (Rp)</b></left></style>',
        '<style ' . $s2Hi . ' nf="' . $nfRpDec . '"><b><f v="' . fmtNum($sumEstMarginAcost, 2) . '">\'Estimasi Penjualan\'!Z' . $totalRowNum . '</f></b></style>',
        '<style ' . $s2Val . '><left>Akumulasi Estimasi Margin basis ACost</left></style>',
    ],
    [
        '<style ' . $s2Lbl . '><left><b>Total Estimasi Margin LCost (Rp)</b></left></style>',
        '<style ' . $s2Hi . ' nf="' . $nfRpDec . '"><b><f v="' . fmtNum($sumEstMarginLcost, 2) . '">\'Estimasi Penjualan\'!AA' . $totalRowNum . '</f></b></style>',
        '<style ' . $s2Val . '><left>Akumulasi Estimasi Margin basis LCost</left></style>',
    ],
    [
        '<style ' . $s2Lbl . '><left><b>Total Stock (Ctn)</b></left></style>',
        '<style ' . $s2Val . ' nf="' . $nfQtyInt . '"><f v="' . fmtNum($sumStockCtn, 0) . '">\'Estimasi Penjualan\'!W' . $totalRowNum . '</f></style>',
        '<style ' . $s2Val . '><left>Total stok Ctn dari produk terfilter</left></style>',
    ],
    [
        '<style ' . $s2Lbl . '><left><b>Total Nilai Stock (Rp)</b></left></style>',
        '<style ' . $s2Val . ' nf="' . $nfRpInt . '"><f v="' . fmtNum($sumRpStock, 0) . '">\'Estimasi Penjualan\'!X' . $totalRowNum . '</f></style>',
        '<style ' . $s2Val . '><left>Total valuasi stok berdasarkan ACost</left></style>',
    ],
];

$xlsx = new SimpleXLSXGen();
$xlsx->setDefaultFont('Calibri');
$xlsx->setDefaultFontSize(10);
$xlsx->setTitle('Monitoring Estimasi Penjualan');

// Setup Sheet 1
$xlsx->addSheet($sheet1, 'Estimasi Penjualan');
$xlsx->mergeCells('A1:H1');
$xlsx->mergeCells('I1:J1');
$xlsx->mergeCells('K1:O1');
$xlsx->mergeCells('P1:U1');
$xlsx->mergeCells('V1:X1');
$xlsx->mergeCells('Y1:AB1');
$xlsx->autoFilter('A2:AB2');
$xlsx->freezePanes('F3');

$colWidths = [
    1 => 6,   // No
    2 => 6,   // Div
    3 => 7,   // Dept
    4 => 12,  // PLU IGR
    5 => 42,  // Nama Produk
    6 => 7,   // Unit
    7 => 8,   // Frac
    8 => 13,  // Status Tag
    9 => 20,  // Avg Sales/Bln
    10 => 13, // Avg Qty/Bln
    11 => 17, // Harga Normal
    12 => 17, // Harga Jual / MD
    13 => 16, // Cashback MM
    14 => 17, // Harga Net MM
    15 => 18, // DPP
    16 => 18, // ACost
    17 => 18, // LCost
    18 => 14, // Margin ACost (%)
    19 => 18, // Margin ACost (Rp)
    20 => 14, // Margin LCost (%)
    21 => 18, // Margin LCost (Rp)
    22 => 13, // LPP (Pcs)
    23 => 14, // Stock (Ctn)
    24 => 21, // Rp Stock
    25 => 15, // Simulasi (Ctn)
    26 => 20, // Est. Margin ACost
    27 => 20, // Est. Margin LCost
    28 => 22, // Est. Sales (Rp)
];
foreach ($colWidths as $colIdx => $w) {
    $xlsx->setColWidth($colIdx, $w);
}

// Setup Sheet 2
$xlsx->addSheet($sheet2, 'Ringkasan Simulasi');
$xlsx->mergeCells('A1:C1');
$xlsx->mergeCells('A2:C2');
$xlsx->setColWidth(1, 34);
$xlsx->setColWidth(2, 26);
$xlsx->setColWidth(3, 52);

$filename = 'Monitoring_Estimasi_Penjualan_' . date('Y-m-d') . '.xlsx';
$xlsx->downloadAs($filename);
exit;
