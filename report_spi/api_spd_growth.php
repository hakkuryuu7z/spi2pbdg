<?php
// report_spi/api_spd_growth.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Database Error']);
    exit;
}

// Kueri Growth SPD (Sales Per Day / Average Daily Sales)
$sql = "
WITH RawDetail AS (
    SELECT 
        date_trunc('day', trjd_transactiondate) AS dtl_tanggal,
        CASE
            WHEN trjd_transactiontype = 'R' THEN (
                CASE
                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt
                    ELSE trjd_nominalamt - (CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END)
                END
            ) * -1
            ELSE (
                CASE
                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt
                    ELSE trjd_nominalamt - (CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END)
                END
            )
        END AS dtl_netto_final
    FROM tbtr_jualdetail
    LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd
    WHERE trjd_transactiondate >= '2025-01-01'
),
DailySales AS (
    SELECT 
        dtl_tanggal,
        SUM(dtl_netto_final) AS sales_harian
    FROM RawDetail
    GROUP BY dtl_tanggal
    HAVING SUM(dtl_netto_final) <> 0
),
MonthlySPD AS (
    SELECT 
        TO_CHAR(dtl_tanggal, 'YYYY-MM') AS periode,
        SUM(sales_harian) AS total_sales_bulan,
        COUNT(dtl_tanggal) AS jumlah_hari_kerja,
        SUM(sales_harian) / COUNT(dtl_tanggal) AS spd_value
    FROM DailySales
    GROUP BY TO_CHAR(dtl_tanggal, 'YYYY-MM')
)
SELECT 
    periode,
    TRUNC(total_sales_bulan) AS total_sales,
    jumlah_hari_kerja,
    TRUNC(spd_value) AS spd_value,
    TRUNC(LAG(spd_value) OVER (ORDER BY periode)) AS spd_prev_month,
    CASE 
        WHEN LAG(spd_value) OVER (ORDER BY periode) IS NULL OR LAG(spd_value) OVER (ORDER BY periode) = 0 THEN 0
        ELSE ROUND(((spd_value - LAG(spd_value) OVER (ORDER BY periode)) / LAG(spd_value) OVER (ORDER BY periode)) * 100, 2)
    END AS growth_spd_pct
FROM MonthlySPD
ORDER BY periode DESC;
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $data[] = [
            'periode'        => $row['periode'],
            'spd_value'      => (float)$row['spd_value'],
            'growth_spd_pct' => (float)$row['growth_spd_pct'],
            'hari_kerja'     => (int)$row['jumlah_hari_kerja'] // Tambahan info kalau mau dipake di tooltip
        ];
    }
    echo json_encode($data);
} else {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Gagal eksekusi kueri: ' . pg_last_error($conn)
    ]);
}
