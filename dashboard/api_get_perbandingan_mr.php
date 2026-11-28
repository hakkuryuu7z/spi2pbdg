<?php
// dashboard/api_get_perbandingan_mr.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/cache_helper.php';

$sanitizeDate = function ($val, $fallback) {
    if (!is_string($val) || trim($val) === '') return $fallback;
    $dt = DateTime::createFromFormat('Y-m-d', trim($val));
    return ($dt && $dt->format('Y-m-d') === trim($val)) ? trim($val) : $fallback;
};

$curr_start = $sanitizeDate($_GET['start_date'] ?? '', date('Y-m-01'));
$curr_end   = $sanitizeDate($_GET['end_date'] ?? '', date('Y-m-d'));
$status_filter = isset($_GET['status']) && $_GET['status'] === 'all' ? 'all' : 'valid';

$today = date('Y-m-d');
$ttl = ($curr_end < $today) ? 21600 : 60;
$cacheKey = "perbandingan_mr_{$curr_start}_{$curr_end}_{$status_filter}" . ($curr_end >= $today ? "_{$today}" : '');

$output = dashboard_cache_remember($cacheKey, $ttl, function () use ($curr_start, $curr_end, $status_filter) {
    include "../connection/index.php";

    if (!isset($conn)) {
        return ['status' => 'error', 'message' => 'Koneksi Error'];
    }

    $sql_condition = "";
    if ($status_filter === 'valid') {
        $sql_condition = " AND (h.obi_recid IS NULL OR (h.obi_recid NOT IN ('B', 'B1', 'B2', 'B3', 'B4') AND h.obi_recid !~ '^[A-Z]')) ";
    }

    // SARGable timestamp range
    $sql = "
    SELECT
        COALESCE(c.cus_pic_member, 'NA') AS salesman,
        COUNT(*) AS val_curr
    FROM tbtr_obi_h h
    LEFT JOIN tbmaster_customer c ON h.obi_kdmember = c.cus_kodemember
    WHERE h.obi_tglpb >= $1::timestamp
      AND h.obi_tglpb < ($2::date + INTERVAL '1 day')
      $sql_condition
    GROUP BY 1
    HAVING COUNT(*) > 0
    ORDER BY val_curr DESC
    LIMIT 20
    ";

    $result = pg_query_params($conn, $sql, [$curr_start, $curr_end]);

    $categories = [];
    $data_curr = [];

    if ($result) {
        while ($row = pg_fetch_assoc($result)) {
            $categories[] = $row['salesman'];
            $data_curr[] = (int)$row['val_curr'];
        }
    }

    pg_close($conn);

    return [
        'status' => 'success',
        'debug_filter' => $status_filter,
        'categories' => $categories,
        'series' => [
            ['name' => 'Jumlah Dokumen', 'data' => $data_curr]
        ]
    ];
});

echo json_encode($output);
