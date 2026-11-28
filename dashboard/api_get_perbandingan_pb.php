<?php
// dashboard/api_get_perbandingan_pb.php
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
$prev_start = date('Y-m-d', strtotime($curr_start . ' -1 month'));
$prev_end   = date('Y-m-d', strtotime($curr_end . ' -1 month'));

$today = date('Y-m-d');
$ttl = ($curr_end < $today) ? 21600 : 60;
$cacheKey = "perbandingan_pb_{$curr_start}_{$curr_end}" . ($curr_end >= $today ? "_{$today}" : '');

$output = dashboard_cache_remember($cacheKey, $ttl, function () use ($curr_start, $curr_end, $prev_start, $prev_end) {
    include "../connection/index.php";

    if (!isset($conn)) {
        return ['status' => 'error', 'message' => 'Koneksi Error'];
    }

    $tgl_terakhir = $curr_end;
    $tgl_kemarin  = date('Y-m-d', strtotime($curr_end . ' -1 day'));

    // Query SARGable: filter rentang timestamp langsung agar index obi_tglpb bisa dipakai
    $sql = "
    SELECT
        EXTRACT(DAY FROM obi_tglpb)::int AS hari,
        COUNT(CASE WHEN obi_tglpb >= $1::timestamp AND obi_tglpb < ($2::date + INTERVAL '1 day') THEN 1 END) AS val_curr,
        COUNT(CASE WHEN obi_tglpb >= $3::timestamp AND obi_tglpb < ($4::date + INTERVAL '1 day') THEN 1 END) AS val_prev,
        COUNT(CASE WHEN
                (obi_recid IN ('B', 'B1', 'B2', 'B3', 'B4') OR obi_recid ~ '^[A-Z]')
                AND obi_tglpb >= $1::timestamp AND obi_tglpb < ($2::date + INTERVAL '1 day')
              THEN 1 END) AS val_batal,
        COUNT(CASE WHEN
                (obi_recid IN ('B', 'B1', 'B2', 'B3', 'B4') OR obi_recid ~ '^[A-Z]')
                AND obi_tglpb >= $3::timestamp AND obi_tglpb < ($4::date + INTERVAL '1 day')
              THEN 1 END) AS val_batal_prev
    FROM tbtr_obi_h
    WHERE (obi_tglpb >= $1::timestamp AND obi_tglpb < ($2::date + INTERVAL '1 day'))
       OR (obi_tglpb >= $3::timestamp AND obi_tglpb < ($4::date + INTERVAL '1 day'))
    GROUP BY 1
    ORDER BY 1
    ";

    $result = pg_query_params($conn, $sql, [$curr_start, $curr_end, $prev_start, $prev_end]);
    $db_data = [];

    $total_curr = 0;
    $total_prev = 0;
    $total_batal = 0;
    $total_batal_prev = 0;

    if ($result) {
        while ($row = pg_fetch_assoc($result)) {
            $d = (int)$row['hari'];
            $vc = (int)$row['val_curr'];
            $vp = (int)$row['val_prev'];
            $vb = (int)$row['val_batal'];
            $vbp = (int)$row['val_batal_prev'];

            $db_data[$d] = ['curr' => $vc, 'prev' => $vp];

            $total_curr += $vc;
            $total_prev += $vp;
            $total_batal += $vb;
            $total_batal_prev += $vbp;
        }
    }

    $sql_daily = "
    SELECT
        COUNT(CASE WHEN obi_tglpb >= $1::timestamp AND obi_tglpb < ($1::date + INTERVAL '1 day') THEN 1 END) AS last_day_count,
        COUNT(CASE WHEN obi_tglpb >= $2::timestamp AND obi_tglpb < ($2::date + INTERVAL '1 day') THEN 1 END) AS day_before_count
    FROM tbtr_obi_h
    WHERE (obi_tglpb >= $1::timestamp AND obi_tglpb < ($1::date + INTERVAL '1 day'))
       OR (obi_tglpb >= $2::timestamp AND obi_tglpb < ($2::date + INTERVAL '1 day'))
    ";

    $res_daily = pg_query_params($conn, $sql_daily, [$tgl_terakhir, $tgl_kemarin]);
    $row_daily = $res_daily ? pg_fetch_assoc($res_daily) : ['last_day_count' => 0, 'day_before_count' => 0];
    $last_day_val = (int)($row_daily['last_day_count'] ?? 0);
    $prev_day_val = (int)($row_daily['day_before_count'] ?? 0);

    pg_close($conn);

    $labels = [];
    $data_curr = [];
    $data_prev = [];

    $start = new DateTime($curr_start);
    $end   = new DateTime($curr_end);
    $end->modify('+1 day');
    $daterange = new DatePeriod($start, new DateInterval('P1D'), $end);

    foreach ($daterange as $date) {
        $day_num = (int)$date->format('d');
        $labels[] = $date->format('d M');
        $data_curr[] = $db_data[$day_num]['curr'] ?? 0;
        $data_prev[] = $db_data[$day_num]['prev'] ?? 0;
    }

    return [
        'status' => 'success',
        'categories' => $labels,
        'series' => [
            ['name' => 'Bulan Ini', 'data' => $data_curr],
            ['name' => 'Bulan Lalu', 'data' => $data_prev]
        ],
        'totals' => [
            'current' => $total_curr,
            'previous' => $total_prev,
            'batal' => $total_batal,
            'batal_prev' => $total_batal_prev,
            'last_day' => $last_day_val,
            'day_before' => $prev_day_val
        ]
    ];
});

echo json_encode($output);
