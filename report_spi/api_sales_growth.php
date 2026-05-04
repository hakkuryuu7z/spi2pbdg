<?php
// report_spi/api_sales_growth.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Database Error']);
    exit;
}

// Query Growth Sales Netto (History Lengkap)
$sql = "
WITH RawDetail AS (
    SELECT 
        date_trunc('month', trjd_transactiondate) as dtl_bulan,
        CASE
            WHEN trjd_transactiontype = 'R' THEN (
                CASE
                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt
                    ELSE trjd_nominalamt - (
                        CASE
                            WHEN trjd_flagtax2 = 'Y' AND coalesce(prd_ppn, 10) > 0 THEN 
                                (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100))))
                            ELSE 0
                        END
                    )
                END * -1
            )
            ELSE (
                CASE
                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt
                    ELSE trjd_nominalamt - (
                        CASE
                            WHEN trjd_flagtax2 = 'Y' AND coalesce(prd_ppn, 10) > 0 THEN 
                                (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100))))
                            ELSE 0
                        END
                    )
                END
            )
        END as dtl_netto
    FROM tbtr_jualdetail
    LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd
    LEFT JOIN tbmaster_tokoigr ON trjd_cus_kodemember = tko_kodecustomer
    LEFT JOIN tbmaster_customer ON trjd_cus_kodemember = cus_kodemember
),
MonthlySales AS (
    SELECT 
        TO_CHAR(dtl_bulan, 'YYYY-MM') AS periode,
        SUM(dtl_netto) AS total_netto
    FROM RawDetail
    GROUP BY dtl_bulan, periode
),
GrowthCalc AS (
    SELECT 
        periode,
        total_netto AS sales_netto,
        LAG(total_netto) OVER (ORDER BY periode) AS sales_netto_prev
    FROM MonthlySales
)
SELECT 
    periode,
    TRUNC(sales_netto) AS sales_netto,
    CASE 
        WHEN sales_netto_prev IS NULL OR sales_netto_prev = 0 THEN 0 
        ELSE ROUND(((sales_netto - sales_netto_prev) / sales_netto_prev) * 100, 2)
    END AS growth_pct
FROM GrowthCalc
ORDER BY periode DESC;
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        // Casting tipe data biar di JSON nggak jadi string semua
        $data[] = [
            'periode'      => $row['periode'],
            'sales_netto'  => (float)$row['sales_netto'],
            'growth_pct'   => (float)$row['growth_pct']
        ];
    }
    echo json_encode($data);
} else {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Gagal eksekusi query: ' . pg_last_error($conn)
    ]);
}
