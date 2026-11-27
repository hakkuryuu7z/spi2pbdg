<?php
// File: opredp/api_check_db_connection.php
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/db_connect.php';
$cfg = getOprEdpDbConfig();

$ip = $cfg['host'];
$port = (int)$cfg['port'];
$timeout = 2;

$start_time = microtime(true);
$connection = @fsockopen($ip, $port, $errno, $errstr, $timeout);
$end_time = microtime(true);

$latency = round(($end_time - $start_time) * 1000);

if ($connection) {
    fclose($connection);
    $pesan = "ONLINE - " . $latency . "ms";

    echo json_encode([
        'status' => 'success',
        'data' => [
            'connected' => true,
            'message' => $pesan,
            'ms' => $latency,
            'host' => $ip,
            'db_label' => $cfg['label'],
        ]
    ]);
} else {
    echo json_encode([
        'status' => 'success',
        'data' => [
            'connected' => false,
            'message' => 'RTO / OFFLINE',
            'ms' => 0,
            'host' => $ip,
            'db_label' => $cfg['label'],
        ]
    ]);
}
