<?php
header('Content-Type: application/json');
require_once __DIR__ . '/cache_helper.php';

// Helper builder query SARGable untuk rentang tanggal tertentu (menghindari scan seluruh riwayat & join tak terpakai)
$buildGrafikSql = function (string $dateWhere): string {
    return "SELECT
        dtl_tanggal AS tanggal,
        TRUNC(SUM(dtl_netto)) AS sales,
        TRUNC(SUM(dtl_margin)) AS margin
    FROM (
        SELECT
            dtl_tanggal,
            CASE WHEN dtl_rtype='R' THEN (dtl_netto * -1) ELSE dtl_netto END as dtl_netto,
            CASE WHEN dtl_rtype='S' THEN dtl_netto - dtl_hpp ELSE (dtl_netto - dtl_hpp) * -1 END as dtl_margin
        FROM (
            SELECT
                date_trunc('day', trjd_transactiondate) as dtl_tanggal,
                trjd_transactiontype as dtl_rtype,
                CASE
                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN
                        trjd_nominalamt
                    ELSE
                        CASE
                            WHEN coalesce(tko_kodesbu, 'z') IN ('O', 'I') THEN
                                CASE
                                    WHEN tko_tipeomi IN ('HE', 'HG') THEN
                                        trjd_nominalamt - (
                                            CASE
                                                WHEN trjd_flagtax2 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN
                                                    (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100))))
                                                ELSE 0
                                            END
                                        )
                                    ELSE trjd_nominalamt
                                END
                            ELSE
                                trjd_nominalamt - (
                                    CASE
                                        WHEN substr(trjd_create_by, 1, 2) = 'EX' THEN 0
                                        ELSE
                                            CASE
                                                WHEN trjd_flagtax2 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN
                                                    (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100))))
                                                ELSE 0
                                            END
                                    END
                                )
                        END
                END as dtl_netto,
                CASE
                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN
                        trjd_nominalamt - (
                            CASE
                                WHEN prd_markupstandard IS NULL THEN (5 * trjd_nominalamt) / 100
                                ELSE (prd_markupstandard * trjd_nominalamt) / 100
                            END
                        )
                    ELSE
                        (trjd_quantity / CASE WHEN prd_unit = 'KG' THEN 1000 ELSE 1 END) * trjd_baseprice
                END as dtl_hpp
            FROM tbtr_jualdetail
            LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd
            LEFT JOIN tbmaster_tokoigr ON trjd_cus_kodemember = tko_kodecustomer
            WHERE $dateWhere
        ) sls
    ) detailstruk
    GROUP BY dtl_tanggal
    HAVING COALESCE(SUM(dtl_netto), 0) <> 0
    ORDER BY dtl_tanggal ASC";
};

$today = date('Y-m-d');
$firstOfMonth = date('Y-m-01');

// 1. Data hari-hari sebelumnya di bulan berjalan (sudah final, cache 6 jam per tanggal hari ini)
$pastDays = [];
if ($today > $firstOfMonth) {
    $pastDays = dashboard_cache_remember('api_get_grafik_past_' . $today, 21600, function () use ($buildGrafikSql) {
        include "../connection/index.php";
        $sql = $buildGrafikSql("trjd_transactiondate >= DATE_TRUNC('month', CURRENT_DATE) AND trjd_transactiondate < CURRENT_DATE");
        $query = pg_query($conn, $sql);
        $rows = [];
        if ($query) {
            while ($row = pg_fetch_assoc($query)) {
                $rows[] = $row;
            }
        }
        pg_close($conn);
        return $rows;
    });
}

// 2. Data hari ini (live, cache 20 detik)
$todayRows = dashboard_cache_remember('api_get_grafik_today_' . $today, 20, function () use ($buildGrafikSql) {
    include "../connection/index.php";
    $sql = $buildGrafikSql("trjd_transactiondate >= CURRENT_DATE AND trjd_transactiondate < CURRENT_DATE + INTERVAL '1 day'");
    $query = pg_query($conn, $sql);
    $rows = [];
    if ($query) {
        while ($row = pg_fetch_assoc($query)) {
            $rows[] = $row;
        }
    }
    pg_close($conn);
    return $rows;
});

$tanggal_data = [];
$sales_data = [];
$margin_data = [];

foreach (array_merge($pastDays, $todayRows) as $row) {
    $tanggal_data[] = $row['tanggal'];
    $sales_data[] = $row['sales'];
    $margin_data[] = $row['margin'];
}

echo json_encode([
    'tanggal' => $tanggal_data,
    'sales' => $sales_data,
    'margin' => $margin_data
]);
