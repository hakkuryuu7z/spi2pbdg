<?php
// report_spi/api_performance.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

// 1. Tangkap Parameter Filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01', strtotime('-1 month'));
$end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-01');

$p1_start = date('Y-m-01', strtotime($start_date));
$p1_end   = date('Y-m-t', strtotime($start_date));
$p2_start = date('Y-m-01', strtotime($end_date));
$p2_end   = date('Y-m-t', strtotime($end_date));

// 2. Query Utama
$sql = "
WITH MasterPeriode AS (
    SELECT 
        CAST('$p1_start' AS DATE) AS p1_start, CAST('$p1_end' AS DATE) AS p1_end,
        CAST('$p2_start' AS DATE) AS p2_start, CAST('$p2_end' AS DATE) AS p2_end
),
BaseSales AS (
    SELECT 
        CASE 
            WHEN CAST(date_trunc('day', trjd_transactiondate) AS DATE) BETWEEN (SELECT p1_start FROM MasterPeriode) AND (SELECT p1_end FROM MasterPeriode) THEN 'P1'
            WHEN CAST(date_trunc('day', trjd_transactiondate) AS DATE) BETWEEN (SELECT p2_start FROM MasterPeriode) AND (SELECT p2_end FROM MasterPeriode) THEN 'P2'
        END AS periode,
        CAST(date_trunc('day', trjd_transactiondate) AS DATE) AS dtl_tanggal,
        trjd_cus_kodemember AS dtl_cusno,
        to_char(trjd_transactiondate, 'yyyymmdd') || trjd_create_by || trjd_cashierstation || trjd_transactionno || trjd_transactiontype AS dtl_struk,
        substr(trjd_prdcd, 1, 6) || '0' AS dtl_prdcd_ctn,
        CASE WHEN trjd_transactiontype = 'R' THEN (dtl_netto_calc * -1) ELSE dtl_netto_calc END AS dtl_netto,
        CASE WHEN trjd_transactiontype = 'S' THEN (dtl_netto_calc - dtl_hpp_calc) ELSE (dtl_netto_calc - dtl_hpp_calc) * -1 END AS dtl_margin
    FROM (
        SELECT
            trjd_transactiondate, trjd_transactiontype, trjd_cus_kodemember, trjd_create_by, trjd_cashierstation, trjd_transactionno, trjd_prdcd,
            CASE WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN CASE WHEN 'Y' = 'Y' THEN trjd_nominalamt END ELSE CASE WHEN coalesce(tko_kodesbu, 'z') IN ('O', 'I') THEN CASE WHEN tko_tipeomi IN ('HE', 'HG') THEN trjd_nominalamt - (CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END) ELSE trjd_nominalamt END ELSE trjd_nominalamt - (CASE WHEN substr(trjd_create_by, 1, 2) = 'EX' THEN 0 ELSE CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END END) END END AS dtl_netto_calc,
            CASE WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN CASE WHEN 'Y' = 'Y' THEN trjd_nominalamt - (CASE WHEN prd_markupstandard IS NULL THEN (5 * trjd_nominalamt) / 100 ELSE (prd_markupstandard * trjd_nominalamt) / 100 END) END ELSE (trjd_quantity / CASE WHEN prd_unit = 'KG' THEN 1000 ELSE 1 END) * trjd_baseprice END AS dtl_hpp_calc
        FROM tbtr_jualdetail
        LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd
        LEFT JOIN tbmaster_tokoigr ON trjd_cus_kodemember = tko_kodecustomer
    ) base
    WHERE CAST(date_trunc('day', trjd_transactiondate) AS DATE) BETWEEN (SELECT LEAST(p1_start, p2_start) FROM MasterPeriode) AND (SELECT GREATEST(p1_end, p2_end) FROM MasterPeriode)
),
DailyStats AS (
    SELECT 
        periode, dtl_tanggal,
        COUNT(DISTINCT dtl_cusno) AS daily_member,
        COUNT(DISTINCT dtl_struk) AS daily_struk,
        COUNT(DISTINCT dtl_struk || dtl_prdcd_ctn) AS daily_produk,
        SUM(dtl_netto) AS daily_sales,
        SUM(dtl_margin) AS daily_margin
    FROM BaseSales
    GROUP BY periode, dtl_tanggal
    HAVING SUM(dtl_netto) <> 0
),
PeriodicStats AS (
    SELECT 
        periode,
        COUNT(dtl_tanggal) AS hari_kerja,
        SUM(daily_sales) AS total_sales_sebulan,
        SUM(daily_margin) AS total_margin_sebulan,
        ROUND(AVG(daily_member), 0) AS member_hari_ini,
        ROUND(AVG(daily_struk), 0)  AS std,
        ROUND(AVG(daily_sales), 0)  AS spd,
        ROUND(AVG(daily_margin), 0) AS mpd,
        ROUND(AVG(daily_sales / NULLIF(daily_member, 0)), 0) AS apm,
        ROUND(AVG(daily_sales / NULLIF(daily_struk, 0)), 0)  AS basket_size,
        ROUND(AVG(CAST(daily_produk AS NUMERIC) / NULLIF(daily_member, 0)), 0) AS avg_prod_mix,
        MAX(daily_produk) AS jumlah_produk_dibeli
    FROM DailyStats
    GROUP BY periode
),
KumulatifStats AS (
    SELECT periode, COUNT(DISTINCT dtl_cusno) AS member_trans_kumulatif
    FROM BaseSales GROUP BY periode
),
MasterCustomerStats AS (
    SELECT 
        'P1' AS periode,
        COUNT(CASE WHEN CAST(cus_tglregistrasi AS DATE) <= (SELECT p1_end FROM MasterPeriode) THEN 1 END) AS member_terdaftar,
        COUNT(CASE WHEN CAST(DATE_TRUNC('DAY', cus_tglmulai) AS DATE) <= (SELECT p1_end FROM MasterPeriode) THEN 1 END) AS member_aktif
    FROM tbmaster_customer WHERE cus_kodeigr = '2P' AND cus_recordid IS NULL AND cus_namaktp <> 'NEW' AND cus_kodemember != 'KLZVMJ'
    UNION ALL
    SELECT 
        'P2' AS periode,
        COUNT(CASE WHEN CAST(cus_tglregistrasi AS DATE) <= (SELECT p2_end FROM MasterPeriode) THEN 1 END) AS member_terdaftar,
        COUNT(CASE WHEN CAST(DATE_TRUNC('DAY', cus_tglmulai) AS DATE) <= (SELECT p2_end FROM MasterPeriode) THEN 1 END) AS member_aktif
    FROM tbmaster_customer WHERE cus_kodeigr = '2P' AND cus_recordid IS NULL AND cus_namaktp <> 'NEW' AND cus_kodemember != 'KLZVMJ'
)
SELECT 
    m.periode, m.member_terdaftar, m.member_aktif,
    COALESCE(k.member_trans_kumulatif, 0) AS member_trans_kumulatif,
    COALESCE(p.member_hari_ini, 0) AS member_trans_hari_ini,
    COALESCE(p.std, 0) AS std, COALESCE(p.spd, 0) AS spd, COALESCE(p.apm, 0) AS apm, COALESCE(p.mpd, 0) AS mpd,
    COALESCE(ROUND((p.total_margin_sebulan / NULLIF(p.total_sales_sebulan, 0)) * 100, 2), 0) AS pct_margin,
    COALESCE(p.avg_prod_mix, 0) AS avg_produk_mix, COALESCE(p.jumlah_produk_dibeli, 0) AS jumlah_produk_dibeli, COALESCE(p.basket_size, 0) AS basket_size
FROM MasterCustomerStats m
LEFT JOIN PeriodicStats p ON m.periode = p.periode
LEFT JOIN KumulatifStats k ON m.periode = k.periode
ORDER BY m.periode;
";

$result = pg_query($conn, $sql);

// 3. LOGIC TRANSPOSE (Menyulap Baris Jadi Kolom)
$rawData = ['P1' => [], 'P2' => []];
if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $rawData[$row['periode']] = $row;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => pg_last_error($conn)]);
    exit;
}

// Helper untuk mengambil nilai (default 0 jika tidak ada)
$p1 = $rawData['P1'] ?: array_fill_keys(['member_terdaftar', 'member_aktif', 'member_trans_kumulatif', 'member_trans_hari_ini', 'std', 'spd', 'apm', 'mpd', 'pct_margin', 'avg_produk_mix', 'jumlah_produk_dibeli', 'basket_size'], 0);
$p2 = $rawData['P2'] ?: array_fill_keys(['member_terdaftar', 'member_aktif', 'member_trans_kumulatif', 'member_trans_hari_ini', 'std', 'spd', 'apm', 'mpd', 'pct_margin', 'avg_produk_mix', 'jumlah_produk_dibeli', 'basket_size'], 0);

// Daftar Variabel sesuai PPT
$variables = [
    ['no' => 1, 'nama' => 'Member Terdaftar', 'key' => 'member_terdaftar'],
    ['no' => 2, 'nama' => 'Member Aktif', 'key' => 'member_aktif'],
    ['no' => 3, 'nama' => 'Member Transaksi Bulan Berjalan (Kumulatif)', 'key' => 'member_trans_kumulatif'],
    ['no' => 4, 'nama' => 'Member Transaksi Hari Ini', 'key' => 'member_trans_hari_ini'],
    ['no' => 5, 'nama' => 'STD', 'key' => 'std'],
    ['no' => 6, 'nama' => 'SPD', 'key' => 'spd'],
    ['no' => 7, 'nama' => 'APM', 'key' => 'apm'],
    ['no' => 8, 'nama' => 'MPD', 'key' => 'mpd'],
    ['no' => 9, 'nama' => '% Margin', 'key' => 'pct_margin'],
    ['no' => 10, 'nama' => 'AVG Produk Mix', 'key' => 'avg_produk_mix'],
    ['no' => 11, 'nama' => 'Jumlah Produk yang Dibeli', 'key' => 'jumlah_produk_dibeli'],
    ['no' => 12, 'nama' => 'Basket Size', 'key' => 'basket_size'],
];

$finalData = [];
foreach ($variables as $var) {
    $val1 = (float)$p1[$var['key']];
    $val2 = (float)$p2[$var['key']];

    // Hitung Growth
    $growth_qty = $val2 - $val1;
    $growth_pct = $val1 > 0 ? round((($val2 - $val1) / $val1) * 100, 2) : ($val2 > 0 ? 100 : 0);

    // Exception: Jika Variabel = '% Margin', maka Growth Qty nya adalah selisih persentase (bukan minus murni)
    if ($var['key'] === 'pct_margin') {
        $growth_qty = round($val2 - $val1, 2);
    }

    $finalData[] = [
        'no'         => $var['no'],
        'variabel'   => $var['nama'],
        'nilai_p1'   => $val1,
        'nilai_p2'   => $val2,
        'growth_qty' => $growth_qty,
        'growth_pct' => $growth_pct,
        'is_margin'  => ($var['key'] === 'pct_margin')
    ];
}

echo json_encode($finalData);
