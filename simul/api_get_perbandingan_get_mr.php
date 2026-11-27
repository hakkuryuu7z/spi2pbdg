<?php
// simul/api_get_perbandingan_get_mr.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal']);
    exit;
}

// 1. Tangkap parameter filter range
$tgl_start = isset($_GET['start']) && !empty($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$tgl_end   = isset($_GET['end']) && !empty($_GET['end']) ? $_GET['end'] : date('Y-m-d');

// Sanitasi tanggal
$start_clean = pg_escape_string($conn, date('Y-m-d', strtotime($tgl_start)));
$end_clean   = pg_escape_string($conn, date('Y-m-d', strtotime($tgl_end)));

// Format tanggal untuk tampilan UI (dd/mm/yyyy)
$start_display = date('d/m/Y', strtotime($start_clean));
$end_display   = date('d/m/Y', strtotime($end_clean));

// 2. Query agregasi GET member per salesman/MR
$sql = "
    SELECT 
        COALESCE(NULLIF(TRIM(cus_pic_member), ''), 'NON MR') AS salesman,
        COUNT(cus_kodemember) AS total_member_all_time,
        COUNT(CASE WHEN cus_tglregistrasi::date BETWEEN '$start_clean' AND '$end_clean' THEN 1 END) AS total_get
    FROM 
        TBMASTER_CUSTOMER
    WHERE 
        CUS_RECORDID IS NULL
        AND CUS_KODEIGR = '2P'
        AND CUS_NAMAKTP <> 'NEW'
        AND cus_kodemember != 'KLZVMJ'
    GROUP BY 
        COALESCE(NULLIF(TRIM(cus_pic_member), ''), 'NON MR')
    ORDER BY 
        total_get DESC, total_member_all_time DESC
";

$result = pg_query($conn, $sql);

if (!$result) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal mengambil data: ' . pg_last_error($conn)
    ]);
    exit;
}

$data = [];
$totalAreaGet = 0;
$topSalesman = '-';
$topGet = 0;

$tempRows = [];
while ($row = pg_fetch_assoc($result)) {
    $total_get = (int)$row['total_get'];
    $total_all_time = (int)$row['total_member_all_time'];
    $salesman = $row['salesman'];

    $totalAreaGet += $total_get;

    if ($total_get > $topGet) {
        $topGet = $total_get;
        $topSalesman = $salesman;
    }

    $tempRows[] = [
        'salesman'              => $salesman,
        'total_get'             => $total_get,
        'total_member_all_time' => $total_all_time
    ];
}

$mrCount = count($tempRows);
$avgPerMR = $mrCount > 0 ? round($totalAreaGet / $mrCount, 1) : 0;

foreach ($tempRows as $item) {
    $kontribusi = $totalAreaGet > 0 ? round(($item['total_get'] / $totalAreaGet) * 100, 1) : 0;
    $data[] = [
        'salesman'              => $item['salesman'],
        'total_get'             => $item['total_get'],
        'total_member_all_time' => $item['total_member_all_time'],
        'kontribusi'            => $kontribusi
    ];
}

echo json_encode([
    'status' => 'success',
    'summary' => [
        'total_get'     => $totalAreaGet,
        'total_mr'      => $mrCount,
        'avg_per_mr'    => $avgPerMR,
        'top_salesman'  => $topSalesman,
        'top_get'       => $topGet,
        'start_date'    => $start_clean,
        'end_date'      => $end_clean,
        'start_display' => $start_display,
        'end_display'   => $end_display
    ],
    'data' => $data
]);

pg_close($conn);
