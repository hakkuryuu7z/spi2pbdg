<?php
header('Content-Type: application/json');
require_once __DIR__ . '/cache_helper.php';

$cacheKey = 'api_get_member_' . date('Y-m-d');

$response = dashboard_cache_remember($cacheKey, 20, function () {
    include "../connection/index.php";

    // Gabungkan 3 query TBMASTER_CUSTOMER menjadi 1 scan tabel
    $sql_customer = "SELECT
            COUNT(*) AS total_member,
            COUNT(*) FILTER (
                WHERE cus_tglmulai >= DATE_TRUNC('month', CURRENT_DATE)
                  AND cus_tglmulai < DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month'
            ) AS aktivasi_bulan_berjalan,
            COUNT(*) FILTER (WHERE cus_tglmulai IS NOT NULL) AS total_aktif_all
        FROM TBMASTER_CUSTOMER
        WHERE CUS_RECORDID IS NULL
          AND CUS_KODEIGR = '2P'
          AND CUS_NAMAKTP <> 'NEW'
          AND cus_kodemember <> 'KLZVMJ'";

    $query_customer = pg_query($conn, $sql_customer);
    $customer_stats = $query_customer ? pg_fetch_assoc($query_customer) : [];

    // Query Member Belanja Bulan Ini (SARGable range filter)
    $sqlmemberbelanja = "SELECT COUNT(DISTINCT trjd_cus_kodemember) AS member_belanja_bulanberjalan
                         FROM tbtr_jualdetail
                         WHERE TRJD_TRANSACTIONDATE >= DATE_TRUNC('month', CURRENT_DATE)";
    $query_belanja = pg_query($conn, $sqlmemberbelanja);
    $memberbelanja = $query_belanja ? pg_fetch_assoc($query_belanja) : [];

    pg_close($conn);

    return [
        'total_member' => $customer_stats['total_member'] ?? 0,
        'member_belanja_bulanberjalan' => $memberbelanja['member_belanja_bulanberjalan'] ?? 0,
        'aktivasi_bulan_berjalan' => $customer_stats['aktivasi_bulan_berjalan'] ?? 0,
        'member_aktif_total' => $customer_stats['total_aktif_all'] ?? 0
    ];
});

echo json_encode($response);
