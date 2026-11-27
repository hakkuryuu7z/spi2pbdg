<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_connect.php';

$response = [];
$conn = null;

try {
    $cfg = null;
    $conn = getOprEdpConnection($cfg);
    $prs = getActivePerusahaanInfo($conn);

    $response['status'] = 'success';
    $response['data'] = [
        'db_mode'            => $cfg['mode'],
        'db_label'           => $cfg['label'],
        'db_host'            => $cfg['host'],
        'db_name'            => $cfg['dbname'],
        'prs_kodeigr'        => $prs['kodeigr'],
        'prs_periodeterakhir'=> $prs['periode_terakhir'],
        'prs_bulanberjalan'  => $prs['bulan'],
        'prs_tahunberjalan'  => $prs['tahun'],
        'prs_fmflcs'         => $prs['fmflcs'],
        'prs_nilaippn'       => $prs['nilaippn'],
        'period_label'       => $prs['period_label'],
        'month_start'        => $prs['month_start'],
        'month_end'          => $prs['month_end'],
    ];
} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
} finally {
    if ($conn) {
        pg_close($conn);
    }
}

echo json_encode($response);
