<?php
// report_spi/api_member_aktif_belanja.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

$sql = "
WITH Semua_Bulan AS (
    SELECT TO_CHAR(CUS_TGLMULAI, 'yyyy-mm') AS Bulan 
    FROM TBMASTER_CUSTOMER 
    WHERE CUS_TGLMULAI IS NOT NULL AND CUS_KODEIGR = '2P'
    UNION
    SELECT TO_CHAR(TRJD_TRANSACTIONDATE, 'yyyy-mm') AS Bulan 
    FROM TBTR_JUALDETAIL 
    WHERE TRJD_TRANSACTIONDATE IS NOT NULL
),
Rekap_Aktif AS (
    SELECT 
        TO_CHAR(CUS_TGLMULAI, 'yyyy-mm') AS Bulan,
        COUNT(CUS_KODEMEMBER) AS Tambahan_Aktif
    FROM TBMASTER_CUSTOMER
    WHERE CUS_RECORDID IS NULL 
        AND CUS_KODEIGR = '2P' 
        AND CUS_NAMAKTP <> 'NEW'
        AND CUS_TGLMULAI IS NOT NULL
    GROUP BY TO_CHAR(CUS_TGLMULAI, 'yyyy-mm')
),
Rekap_Belanja AS (
    SELECT 
        TO_CHAR(A.TRJD_TRANSACTIONDATE, 'yyyy-mm') AS Bulan,
        COUNT(DISTINCT A.TRJD_CUS_KODEMEMBER) AS Total_Member_Belanja
    FROM TBTR_JUALDETAIL A
    INNER JOIN TBMASTER_CUSTOMER B ON A.TRJD_CUS_KODEMEMBER = B.CUS_KODEMEMBER 
    WHERE B.CUS_RECORDID IS NULL 
        AND B.CUS_KODEIGR = '2P' 
        AND B.CUS_NAMAKTP <> 'NEW'
    GROUP BY TO_CHAR(A.TRJD_TRANSACTIONDATE, 'yyyy-mm')
)
SELECT 
    S.Bulan,
    SUM(COALESCE(A.Tambahan_Aktif, 0)) OVER (ORDER BY S.Bulan) AS Total_Member_Aktif_Kumulatif,
    COALESCE(B.Total_Member_Belanja, 0) AS Total_Member_Belanja_Bulan_Ini
FROM Semua_Bulan S
LEFT JOIN Rekap_Aktif A ON S.Bulan = A.Bulan
LEFT JOIN Rekap_Belanja B ON S.Bulan = B.Bulan
WHERE S.Bulan IS NOT NULL
ORDER BY S.Bulan;
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        // Format bulan dari "2026-01" menjadi "Jan '26" untuk sumbu X
        $timestamp = strtotime($row['bulan'] . '-01');
        $row['bulan_format'] = date('M \'y', $timestamp);

        $data[] = $row;
    }
    echo json_encode($data);
} else {
    echo json_encode(['status' => 'error', 'message' => pg_last_error($conn)]);
}
