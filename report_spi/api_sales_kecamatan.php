<?php
// report_spi/api_sales_kecamatan.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

// 1. Tangkap filter (Default: Bulan 1 = Sebulan lalu, Bulan 2 = Bulan ini)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01', strtotime('-1 month'));
$end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-01');

// Setup Periode 1 (Dari Bulan)
$p1_start = date('Ymd', strtotime($start_date));
$p1_end   = date('Ymt', strtotime($start_date));

// Setup Periode 2 (Sampai Bulan)
$p2_start = date('Ymd', strtotime($end_date));
$p2_end   = date('Ymt', strtotime($end_date));

// 2. Query Super Kenceng untuk 2 Periode
$sql = "
WITH RawSales AS (
    SELECT
        z.dtl_cusno,
        SUM(CASE WHEN to_char(z.dtl_tanggal, 'yyyymmdd') BETWEEN '$p1_start' AND '$p1_end' THEN z.dtl_netto ELSE 0 END) AS netto_p1,
        SUM(CASE WHEN to_char(z.dtl_tanggal, 'yyyymmdd') BETWEEN '$p2_start' AND '$p2_end' THEN z.dtl_netto ELSE 0 END) AS netto_p2,
        SUM(CASE WHEN to_char(z.dtl_tanggal, 'yyyymmdd') BETWEEN '$p1_start' AND '$p1_end' THEN z.dtl_margin ELSE 0 END) AS margin_p1,
        SUM(CASE WHEN to_char(z.dtl_tanggal, 'yyyymmdd') BETWEEN '$p2_start' AND '$p2_end' THEN z.dtl_margin ELSE 0 END) AS margin_p2
    FROM (
        SELECT
            date_trunc('day', trjd_transactiondate) AS dtl_tanggal,
            trjd_cus_kodemember AS dtl_cusno,
            CASE WHEN trjd_transactiontype = 'R' THEN (dtl_netto_calc * -1) ELSE dtl_netto_calc END AS dtl_netto,
            CASE WHEN trjd_transactiontype = 'S' THEN (dtl_netto_calc - dtl_hpp_calc) ELSE (dtl_netto_calc - dtl_hpp_calc) * -1 END AS dtl_margin
        FROM (
            SELECT
                trjd_transactiondate,
                trjd_transactiontype,
                trjd_cus_kodemember,
                CASE WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN CASE WHEN 'Y' = 'Y' THEN trjd_nominalamt END ELSE CASE WHEN coalesce(tko_kodesbu, 'z') IN ('O', 'I') THEN CASE WHEN tko_tipeomi IN ('HE', 'HG') THEN trjd_nominalamt - (CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END) ELSE trjd_nominalamt END ELSE trjd_nominalamt - (CASE WHEN substr(trjd_create_by, 1, 2) = 'EX' THEN 0 ELSE CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END END) END END AS dtl_netto_calc,
                CASE WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN CASE WHEN 'Y' = 'Y' THEN trjd_nominalamt - (CASE WHEN prd_markupstandard IS NULL THEN (5 * trjd_nominalamt) / 100 ELSE (prd_markupstandard * trjd_nominalamt) / 100 END) END ELSE (trjd_quantity / CASE WHEN prd_unit = 'KG' THEN 1000 ELSE 1 END) * trjd_baseprice END AS dtl_hpp_calc
            FROM tbtr_jualdetail
            LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd
            LEFT JOIN tbmaster_tokoigr ON trjd_cus_kodemember = tko_kodecustomer
        ) base
    ) z
    -- Trik Optimasi: Tarik data hanya dari batas terkecil sampai terbesar
    WHERE to_char(z.dtl_tanggal, 'yyyymmdd') BETWEEN LEAST('$p1_start', '$p2_start') AND GREATEST('$p1_end', '$p2_end')
    GROUP BY z.dtl_cusno
),
Customer2P AS (
    SELECT 
        c.cus_kodemember,
        COALESCE(NULLIF(TRIM(UPPER(crm.crm_kecamatan_usaha)), ''), 'TIDAK DIKETAHUI') AS kecamatan
    FROM tbmaster_customer c
    LEFT JOIN tbmaster_customercrm crm ON c.cus_kodemember = crm.crm_kodemember AND c.cus_kodeigr = crm.crm_kodeigr
    WHERE c.cus_kodeigr = '2P'
),
SalesKecamatan AS (
    SELECT 
        c.kecamatan,
        SUM(rs.netto_p1) AS total_netto_p1, SUM(rs.netto_p2) AS total_netto_p2,
        SUM(rs.margin_p1) AS total_margin_p1, SUM(rs.margin_p2) AS total_margin_p2
    FROM RawSales rs
    INNER JOIN Customer2P c ON rs.dtl_cusno = c.cus_kodemember
    GROUP BY c.kecamatan
),
MasterKecamatan AS (
    SELECT DISTINCT kecamatan FROM Customer2P WHERE kecamatan <> 'TIDAK DIKETAHUI'
)
SELECT 
    COALESCE(m.kecamatan, s.kecamatan) AS kecamatan,
    TRUNC(COALESCE(s.total_netto_p1, 0)) AS sales_p1,
    TRUNC(COALESCE(s.total_netto_p2, 0)) AS sales_p2,
    TRUNC(COALESCE(s.total_margin_p1, 0)) AS margin_p1,
    TRUNC(COALESCE(s.total_margin_p2, 0)) AS margin_p2,
    COALESCE(ROUND((s.total_netto_p2 / NULLIF(SUM(s.total_netto_p2) OVER(), 0)) * 100, 2), 0) AS kontribusi
FROM MasterKecamatan m
FULL OUTER JOIN SalesKecamatan s ON m.kecamatan = s.kecamatan
ORDER BY sales_p2 DESC, kecamatan ASC;
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $sp1 = (float)$row['sales_p1'];
        $sp2 = (float)$row['sales_p2'];
        $mp1 = (float)$row['margin_p1'];
        $mp2 = (float)$row['margin_p2'];

        // Hitung Growth Sales
        $grow_sales = $sp1 > 0 ? round((($sp2 - $sp1) / $sp1) * 100, 2) : ($sp2 > 0 ? 100 : 0);
        // Hitung Growth Margin
        $grow_margin = $mp1 > 0 ? round((($mp2 - $mp1) / $mp1) * 100, 2) : ($mp2 > 0 ? 100 : 0);

        $data[] = [
            'kecamatan'   => $row['kecamatan'],
            'sales_p1'    => $sp1,
            'sales_p2' => $sp2,
            'grow_sales' => $grow_sales,
            'margin_p1'   => $mp1,
            'margin_p2' => $mp2,
            'grow_margin' => $grow_margin,
            'kontribusi'  => (float)$row['kontribusi']
        ];
    }
} else {
    echo json_encode(['status' => 'error', 'message' => pg_last_error($conn)]);
    exit;
}
echo json_encode($data);
