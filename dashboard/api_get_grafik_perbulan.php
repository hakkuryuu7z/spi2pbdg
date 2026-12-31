<?php
// File: dashboard/api_get_grafik_perbulan.php

header('Content-Type: application/json');
require_once __DIR__ . '/cache_helper.php';

$buildMonthlySql = function (string $dateWhere): string {
    return "
        SELECT
            TO_CHAR(trjd_transactiondate, 'YYYY-MM') AS bulan,
            SUM(ROUND(
                CASE
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') = 'Y' AND trjd_transactiontype = 'S' THEN trjd_nominalamt / 1.11
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'S' THEN trjd_nominalamt
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'N' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'S' THEN trjd_nominalamt
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') = 'Y' AND trjd_transactiontype = 'R' THEN (trjd_nominalamt / 1.11) * -1
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'N' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'R' THEN trjd_nominalamt * -1
                    ELSE trjd_nominalamt * -1
                END, 0)) AS sales,
            SUM(ROUND(
                CASE
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') = 'Y' AND trjd_transactiontype = 'S' AND prd_unit = 'KG' THEN (trjd_nominalamt / 1.11) - ((trjd_baseprice * trjd_quantity) / 1000)
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'S' AND prd_unit = 'KG' THEN trjd_nominalamt - ((trjd_baseprice * trjd_quantity) / 1000)
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'N' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'S' AND prd_unit = 'KG' THEN trjd_nominalamt - ((trjd_baseprice * trjd_quantity) / 1000)
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') = 'Y' AND trjd_transactiontype = 'S' THEN (trjd_nominalamt / 1.11) - (trjd_baseprice * trjd_quantity)
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'S' THEN trjd_nominalamt - (trjd_baseprice * trjd_quantity)
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'N' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'S' THEN trjd_nominalamt - (trjd_baseprice * trjd_quantity)
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') = 'Y' AND trjd_transactiontype = 'R' AND prd_unit = 'KG' THEN (((trjd_nominalamt / 1.11) - ((trjd_baseprice * trjd_quantity) / 1000)) * -1)
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'R' AND prd_unit = 'KG' THEN ((trjd_nominalamt - ((trjd_baseprice * trjd_quantity) / 1000)) * -1)
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'N' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'R' AND prd_unit = 'KG' THEN ((trjd_nominalamt - ((trjd_baseprice * trjd_quantity) / 1000)) * -1)
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') = 'Y' AND trjd_transactiontype = 'R' THEN ((trjd_nominalamt / 1.11) - (trjd_baseprice * trjd_quantity)) * -1
                    WHEN COALESCE(trjd_flagtax1, 'Y') = 'Y' AND COALESCE(trjd_flagtax2, 'T') <> 'Y' AND trjd_transactiontype = 'R' THEN ((trjd_nominalamt - (trjd_baseprice * trjd_quantity)) * -1)
                    ELSE (trjd_nominalamt - (trjd_baseprice * trjd_quantity)) * -1
                END, 0)) AS margin
        FROM tbtr_jualdetail AS a
        LEFT JOIN tbmaster_prodmast AS b ON trjd_prdcd = prd_prdcd
        WHERE trjd_recordid IS NULL
          AND $dateWhere
        GROUP BY bulan
        ORDER BY bulan ASC
    ";
};

try {
    $currMonthKey = date('Y-m');
    $todayKey = date('Y-m-d');

    // Bulan-bulan lampau sudah final -> cache 12 jam
    $historyRows = dashboard_cache_remember('api_get_grafik_perbulan_hist_' . $currMonthKey, 43200, function () use ($buildMonthlySql) {
        include '../connection/index.php';
        $sql = $buildMonthlySql("trjd_transactiondate < DATE_TRUNC('month', CURRENT_DATE)");
        $result = pg_query($conn, $sql);
        $rows = [];
        if ($result) {
            while ($row = pg_fetch_assoc($result)) {
                $rows[] = $row;
            }
        }
        pg_close($conn);
        return $rows;
    });

    // Bulan berjalan -> cache 10 menit
    $currRows = dashboard_cache_remember('api_get_grafik_perbulan_curr_' . $todayKey, 600, function () use ($buildMonthlySql) {
        include '../connection/index.php';
        $sql = $buildMonthlySql("trjd_transactiondate >= DATE_TRUNC('month', CURRENT_DATE) AND trjd_transactiondate < CURRENT_DATE + INTERVAL '1 day'");
        $result = pg_query($conn, $sql);
        $rows = [];
        if ($result) {
            while ($row = pg_fetch_assoc($result)) {
                $rows[] = $row;
            }
        }
        pg_close($conn);
        return $rows;
    });

    $response = [
        'bulan' => [],
        'sales' => [],
        'margin' => []
    ];

    foreach (array_merge($historyRows, $currRows) as $row) {
        $dateObj = DateTime::createFromFormat('!Y-m', $row['bulan']);
        $response['bulan'][] = $dateObj ? $dateObj->format('M Y') : $row['bulan'];
        $response['sales'][] = (float) $row['sales'];
        $response['margin'][] = (float) $row['margin'];
    }
} catch (Exception $e) {
    http_response_code(500);
    $response = ['error' => $e->getMessage()];
}

echo json_encode($response);
