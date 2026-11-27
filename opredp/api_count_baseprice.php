<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_connect.php';

$response = [];
$conn = null;

try {
    $conn = getOprEdpConnection();
    $prs = getActivePerusahaanInfo($conn);

    $sql = "
        SELECT 
            COUNT(*) AS total 
        FROM tbtr_jualdetail
        WHERE 
            trjd_create_dt >= $1::date
            AND trjd_create_dt < $2::date
            AND COALESCE(trjd_baseprice, 0) = 0;
    ";

    $result = @pg_query_params($conn, $sql, [$prs['month_start'], $prs['next_month_start']]);
    if (!$result) {
        throw new Exception("Eksekusi query gagal: " . pg_last_error($conn));
    }

    $data = pg_fetch_assoc($result);
    $response['status'] = 'success';
    $response['data'] = [
        'total' => isset($data['total']) ? (int)$data['total'] : 0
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
