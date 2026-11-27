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
        FROM tbtr_mstran_d
        WHERE
            to_char(mstd_create_dt, 'YYYYMM') = $1
            AND mstd_typetrn = 'Z'
            AND mstd_flagdisc1 IS NULL
            AND mstd_flagdisc2 IS NULL;
    ";

    $result = @pg_query_params($conn, $sql, [$prs['yyyymm']]);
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
