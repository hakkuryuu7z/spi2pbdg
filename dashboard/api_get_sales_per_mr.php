<?php
header('Content-Type: application/json');
require_once __DIR__ . '/cache_helper.php';

$sanitizeDate = function ($val, $fallback) {
    if (!is_string($val) || trim($val) === '') return $fallback;
    $dt = DateTime::createFromFormat('Y-m-d', trim($val));
    return ($dt && $dt->format('Y-m-d') === trim($val)) ? trim($val) : $fallback;
};

$start_date = $sanitizeDate($_GET['start_date'] ?? '', date('Y-m-01'));
$end_date   = $sanitizeDate($_GET['end_date'] ?? '', date('Y-m-d'));
$mode       = (isset($_GET['mode']) && $_GET['mode'] === 'daily') ? 'daily' : 'monthly';

$currStartObj = new DateTime($start_date);
$currEndObj   = new DateTime($end_date);
$prevStartObj = clone $currStartObj;
$prevEndObj   = clone $currEndObj;

if ($mode === 'daily') {
    if ($currStartObj->format('N') == 1) {
        $prevStartObj->modify('-2 days');
        $prevEndObj->modify('-2 days');
    } else {
        $prevStartObj->modify('-1 day');
        $prevEndObj->modify('-1 day');
    }
} else {
    $prevStartObj->modify('-1 month');
    $prevEndObj->modify('-1 month');
}

$prev_start = $prevStartObj->format('Y-m-d');
$prev_end   = $prevEndObj->format('Y-m-d');

$today = date('Y-m-d');

// Pisah query per periode agar periode pembanding (yang sudah lampau) di-cache 6 jam
$fetchSalesMrPeriod = function (string $s, string $e) use ($today) {
    $ttl = ($e < $today) ? 21600 : 60;
    $cacheKey = "sales_per_mr_win_{$s}_{$e}" . ($e >= $today ? "_{$today}" : '');

    return dashboard_cache_remember($cacheKey, $ttl, function () use ($s, $e) {
        include '../connection/index.php';

        $sql = "
        SELECT
            CASE
                WHEN cus_pic_member IS NULL OR cus_pic_member = '' THEN 'HJK'
                ELSE cus_pic_member
            END AS kode_salesman,
            COUNT(DISTINCT TRJD_TRANSACTIONTYPE || TRJD_CREATE_DT || TRJD_CREATE_BY || TRJD_CASHIERSTATION || TRJD_TRANSACTIONNO) AS struk,
            SUM(ROUND(
                CASE
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') = 'Y' AND TRJD_TRANSACTIONTYPE = 'S' THEN TRJD_NOMINALAMT / 1.11
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'S' THEN TRJD_NOMINALAMT
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'N' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'S' THEN TRJD_NOMINALAMT
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') = 'Y' AND TRJD_TRANSACTIONTYPE = 'R' THEN (TRJD_NOMINALAMT / 1.11) * -1
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'N' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'R' THEN TRJD_NOMINALAMT * -1
                    ELSE TRJD_NOMINALAMT * -1
                END, 0)) AS sales,
            SUM(
                CASE
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') = 'Y' AND TRJD_TRANSACTIONTYPE = 'S' AND PRD_UNIT = 'KG' THEN (TRJD_NOMINALAMT / 1.11) - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'S' AND PRD_UNIT = 'KG' THEN TRJD_NOMINALAMT - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'N' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'S' AND PRD_UNIT = 'KG' THEN TRJD_NOMINALAMT - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') = 'Y' AND TRJD_TRANSACTIONTYPE = 'S' THEN (TRJD_NOMINALAMT / 1.11) - (TRJD_BASEPRICE * TRJD_QUANTITY)
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'S' THEN TRJD_NOMINALAMT - (TRJD_BASEPRICE * TRJD_QUANTITY)
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'N' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'S' THEN TRJD_NOMINALAMT - (TRJD_BASEPRICE * TRJD_QUANTITY)
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') = 'Y' AND TRJD_TRANSACTIONTYPE = 'R' AND PRD_UNIT = 'KG' THEN (((TRJD_NOMINALAMT / 1.11) - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)) * -1)
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'R' AND PRD_UNIT = 'KG' THEN ((TRJD_NOMINALAMT - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)) * -1)
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'N' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'R' AND PRD_UNIT = 'KG' THEN ((TRJD_NOMINALAMT - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)) * -1)
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') = 'Y' AND TRJD_TRANSACTIONTYPE = 'R' THEN ((TRJD_NOMINALAMT / 1.11) - (TRJD_BASEPRICE * TRJD_QUANTITY)) * -1
                    WHEN coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' AND coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' AND TRJD_TRANSACTIONTYPE = 'R' THEN ((TRJD_NOMINALAMT - (TRJD_BASEPRICE * TRJD_QUANTITY)) * -1)
                    ELSE (TRJD_NOMINALAMT - (TRJD_BASEPRICE * TRJD_QUANTITY)) * -1
                END
            ) AS margin
        FROM TBTR_JUALDETAIL
        LEFT JOIN TBMASTER_CUSTOMER ON TRJD_CUS_KODEMEMBER = CUS_KODEMEMBER
        LEFT JOIN TBMASTER_PRODMAST ON TRJD_PRDCD = PRD_PRDCD
        WHERE TRJD_RECORDID IS NULL
          AND TRJD_TRANSACTIONDATE >= $1::timestamp
          AND TRJD_TRANSACTIONDATE < ($2::date + INTERVAL '1 day')
        GROUP BY 1
        ";

        $query = pg_query_params($conn, $sql, [$s, $e]);
        $map = [];
        if ($query) {
            while ($row = pg_fetch_assoc($query)) {
                $map[$row['kode_salesman']] = [
                    'sales' => (float)$row['sales'],
                    'margin' => (float)$row['margin'],
                    'struk' => (int)$row['struk']
                ];
            }
        }
        pg_close($conn);
        return $map;
    });
};

$currMap = $fetchSalesMrPeriod($start_date, $end_date);
$prevMap = $fetchSalesMrPeriod($prev_start, $prev_end);

$allSalesmen = array_unique(array_merge(array_keys($currMap), array_keys($prevMap)));
$merged = [];
foreach ($allSalesmen as $salesman) {
    $merged[] = [
        'kode_salesman' => $salesman,
        'sales_now' => $currMap[$salesman]['sales'] ?? 0.0,
        'sales_prev' => $prevMap[$salesman]['sales'] ?? 0.0,
        'struk_now' => $currMap[$salesman]['struk'] ?? 0,
        'struk_prev' => $prevMap[$salesman]['struk'] ?? 0,
        'margin_now' => $currMap[$salesman]['margin'] ?? 0.0,
        'margin_prev' => $prevMap[$salesman]['margin'] ?? 0.0,
    ];
}

usort($merged, function ($a, $b) {
    return $b['sales_now'] <=> $a['sales_now'];
});

$categories = [];
$dataNow = [];
$dataPrev = [];
$dataStrukNow = [];
$dataMarginNow = [];
$dataMarginPrev = [];

$total_sales_now_all = 0;
$total_sales_mr_now = 0;
$total_sales_prev_all = 0;
$total_sales_mr_prev = 0;

$total_margin_all = 0;
$total_margin_mr_now = 0;
$total_margin_mr_prev = 0;

$total_struk_now_all = 0;
$total_struk_mr_now = 0;
$total_struk_prev_all = 0;
$total_struk_mr_prev = 0;

foreach ($merged as $row) {
    $salesman    = $row['kode_salesman'];
    $now         = $row['sales_now'];
    $prev        = $row['sales_prev'];
    $struk       = $row['struk_now'];
    $struk_prev  = $row['struk_prev'];
    $margin      = $row['margin_now'];
    $margin_prev = $row['margin_prev'];

    $categories[]     = $salesman;
    $dataNow[]        = $now;
    $dataPrev[]       = $prev;
    $dataStrukNow[]   = $struk;
    $dataMarginNow[]  = $margin;
    $dataMarginPrev[] = $margin_prev;

    $total_sales_now_all += $now;
    $total_sales_prev_all += $prev;
    $total_margin_all += $margin;
    $total_struk_now_all += $struk;
    $total_struk_prev_all += $struk_prev;

    if ($salesman !== 'HJK') {
        $total_sales_mr_now += $now;
        $total_sales_mr_prev += $prev;
        $total_margin_mr_now += $margin;
        $total_margin_mr_prev += $margin_prev;
        $total_struk_mr_now += $struk;
        $total_struk_mr_prev += $struk_prev;
    }
}

echo json_encode([
    "status" => "success",
    "categories" => $categories,
    "series" => [
        ["name" => "Periode Ini", "data" => $dataNow],
        ["name" => "Periode Lalu", "data" => $dataPrev]
    ],
    "struk_data" => $dataStrukNow,
    "margin_data" => $dataMarginNow,
    "margin_prev_data" => $dataMarginPrev,
    "summary" => [
        "total_mr_now" => $total_sales_mr_now,
        "total_mr_prev" => $total_sales_mr_prev,
        "total_margin_mr_now" => $total_margin_mr_now,
        "total_margin_mr_prev" => $total_margin_mr_prev,
        "total_now" => $total_sales_now_all,
        "total_prev" => $total_sales_prev_all,
        "total_margin_all" => $total_margin_all,
        "total_struk_mr" => $total_struk_mr_now,
        "total_struk_mr_prev" => $total_struk_mr_prev,
        "total_struk_all" => $total_struk_now_all,
        "total_struk_all_prev" => $total_struk_prev_all
    ]
]);
