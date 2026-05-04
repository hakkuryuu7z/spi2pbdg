<?php
// report_spi/api_apm_growth.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Database Error']);
    exit;
}

// Kueri Growth APM
$sql = "
WITH DetailTransaksi AS (
    SELECT 
        date_trunc('day', trjd_transactiondate) AS dtl_tanggal,
        trjd_cus_kodemember AS dtl_cusno,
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
APM_Harian AS (
    SELECT 
        dtl_tanggal,
        SUM(dtl_netto_final) AS sales_netto_harian,
        COUNT(DISTINCT dtl_cusno) AS jml_member_harian,
        SUM(dtl_netto_final) / NULLIF(COUNT(DISTINCT dtl_cusno), 0) AS apm_hari_ini
    FROM DetailTransaksi
    GROUP BY dtl_tanggal
    HAVING coalesce(SUM(dtl_netto_final), 0) <> 0
),
MonthlyAPM AS (
    SELECT 
        TO_CHAR(dtl_tanggal, 'YYYY-MM') AS periode,
        COUNT(dtl_tanggal) AS jumlah_hari_aktif,
        SUM(apm_hari_ini) / COUNT(dtl_tanggal) AS apm_rata_rata
    FROM APM_Harian
    GROUP BY TO_CHAR(dtl_tanggal, 'YYYY-MM')
)
SELECT 
    periode,
    TRUNC(apm_rata_rata) AS apm_value,
    TRUNC(LAG(apm_rata_rata) OVER (ORDER BY periode)) AS apm_prev_month,
    CASE 
        WHEN LAG(apm_rata_rata) OVER (ORDER BY periode) IS NULL OR LAG(apm_rata_rata) OVER (ORDER BY periode) = 0 THEN 0
        ELSE ROUND(((apm_rata_rata - LAG(apm_rata_rata) OVER (ORDER BY periode)) / LAG(apm_rata_rata) OVER (ORDER BY periode)) * 100, 2)
    END AS growth_apm_pct
FROM MonthlyAPM
ORDER BY periode DESC;
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $data[] = [
            'periode'        => $row['periode'],
            'apm_value'      => (float)$row['apm_value'],
            'growth_apm_pct' => (float)$row['growth_apm_pct']
        ];
    }
    echo json_encode($data);
} else {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Gagal eksekusi kueri: ' . pg_last_error($conn)
    ]);
}
