<?php
// report_spi/api_member_kumulatif.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

// 1. Baca file JSON Target (kalau belum ada, akan dianggap kosong)
$targetFile = 'target_member.json';
$targets = [];
if (file_exists($targetFile)) {
    $jsonTarget = file_get_contents($targetFile);
    $targets = json_decode($jsonTarget, true) ?: [];
}

// 2. Eksekusi Query Akumulasi Bulanan
$sql = "
WITH Rekap_Bulanan AS (
    SELECT 
        TO_CHAR(CUS_TGLREGISTRASI, 'yyyy-mm') AS Bulan, 
        COUNT(CUS_KODEMEMBER) AS Jumlah_Bulan_Ini 
    FROM TBMASTER_CUSTOMER 
    WHERE CUS_RECORDID IS NULL 
        AND CUS_KODEIGR = '2P' 
        AND CUS_NAMAKTP <> 'NEW' 
        AND CUS_TGLREGISTRASI::date < current_date  
        AND CUS_KODEMEMBER != 'KLZVMJ' 
    GROUP BY TO_CHAR(CUS_TGLREGISTRASI, 'yyyy-mm')
)
SELECT 
    Bulan, 
    Jumlah_Bulan_Ini,
    SUM(Jumlah_Bulan_Ini) OVER (ORDER BY Bulan) AS Total_Member_Kumulatif
FROM Rekap_Bulanan
ORDER BY Bulan;
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $bulan = $row['bulan']; // format: '2025-07'

        // 3. Sisipkan data target dari JSON, jika tidak ada set 0
        $row['target'] = isset($targets[$bulan]) ? (int)$targets[$bulan] : 0;

        $data[] = $row;
    }
    echo json_encode($data);
} else {
    echo json_encode(['status' => 'error', 'message' => pg_last_error($conn)]);
}
