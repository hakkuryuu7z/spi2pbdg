<?php
// report_spi/api_margin_growth.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Database Error']);
    exit;
}

// Kueri Growth Margin (History Lengkap)
$sql = "
WITH DataDetail AS (
    SELECT 
        dtl_tanggal,
        dtl_netto,
        dtl_margin
    FROM (
        SELECT 
            dtl_tanggal,
            CASE
                WHEN dtl_rtype='R' THEN (dtl_netto * -1)
                ELSE dtl_netto
            END AS dtl_netto,
            CASE
                WHEN dtl_rtype='S' THEN dtl_netto - dtl_hpp
                ELSE (dtl_netto - dtl_hpp) * -1
            END AS dtl_margin
        FROM (
            SELECT 
                date_trunc('day', trjd_transactiondate) AS dtl_tanggal,
                trjd_transactiontype AS dtl_rtype,
                CASE
                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt
                    ELSE trjd_nominalamt - (CASE WHEN trjd_flagtax2 = 'Y' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END)
                END AS dtl_netto,
                CASE
                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt - (coalesce(prd_markupstandard, 5) * trjd_nominalamt / 100)
                    ELSE (trjd_quantity / CASE WHEN prd_unit = 'KG' THEN 1000 ELSE 1 END) * trjd_baseprice
                END AS dtl_hpp
            FROM tbtr_jualdetail
            LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd
        ) sls
    ) detail_final
),
MonthlyAggregated AS (
    SELECT 
        TO_CHAR(dtl_tanggal, 'YYYY-MM') AS periode,
        SUM(dtl_margin) AS total_margin
    FROM DataDetail
    GROUP BY TO_CHAR(dtl_tanggal, 'YYYY-MM')
)
SELECT 
    periode,
    TRUNC(total_margin) AS margin_rp,
    CASE 
        WHEN LAG(total_margin) OVER (ORDER BY periode) IS NULL OR LAG(total_margin) OVER (ORDER BY periode) = 0 THEN 0
        ELSE ROUND(((total_margin - LAG(total_margin) OVER (ORDER BY periode)) / LAG(total_margin) OVER (ORDER BY periode)) * 100, 2)
    END AS growth_margin_pct
FROM MonthlyAggregated
ORDER BY periode DESC;
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $data[] = [
            'periode'           => $row['periode'],
            'margin_rp'         => (float)$row['margin_rp'],
            'growth_margin_pct' => (float)$row['growth_margin_pct']
        ];
    }
    echo json_encode($data);
} else {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Gagal eksekusi kueri: ' . pg_last_error($conn)
    ]);
}
