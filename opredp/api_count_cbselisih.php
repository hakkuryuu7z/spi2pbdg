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
        FROM (
            SELECT 
                tgl_trans,
                smph_cashback,
                strp_cashback,
                status
            FROM (
                SELECT DISTINCT
                    ac.tgl_trans,
                    COALESCE(ac.smph_cashback, 0) AS smph_cashback,
                    COALESCE(ab.strp_cashback, 0) AS strp_cashback,
                    (ac.smph_cashback - COALESCE(ab.strp_cashback, 0)) AS JML_SELISIH,
                    CASE 
                        WHEN ac.smph_cashback BETWEEN (COALESCE(ab.strp_cashback, 0) - 100) AND (COALESCE(ab.strp_cashback, 0) + 100) 
                        THEN 'COCOK' 
                        ELSE 'SELISIH' 
                    END AS status
                FROM (
                    SELECT 
                        tgl_trans::date AS tgl_trans, 
                        SUM(smph_cashback) AS smph_cashback 
                    FROM (
                        SELECT 
                            TO_CHAR(tgl_trans::date, 'yyyy-mm-dd') AS tgl_trans,
                            SUM(cashback) AS smph_cashback
                        FROM m_promosi_h
                        WHERE date_trunc('day', tgl_trans) >= $1::date
                          AND date_trunc('day', tgl_trans) <= $2::date
                        GROUP BY tgl_trans
                    ) AS finalq 
                    GROUP BY tgl_trans
                ) AS ac
                LEFT JOIN (
                    SELECT
                        trp_transactiondate::date AS trp_transactiondate,
                        SUM(trp_cashback) AS strp_cashback
                    FROM tbtr_transaksi_promosi
                    WHERE date_trunc('day', trp_transactiondate) >= $1::date
                      AND date_trunc('day', trp_transactiondate) <= $2::date
                    GROUP BY trp_transactiondate
                ) AS ab ON ac.tgl_trans = ab.trp_transactiondate
                ORDER BY ac.tgl_trans ASC
            ) cb
            WHERE cb.status = 'SELISIH'
        ) AS main;
    ";

    $result = @pg_query_params($conn, $sql, [$prs['month_start'], $prs['month_end']]);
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
