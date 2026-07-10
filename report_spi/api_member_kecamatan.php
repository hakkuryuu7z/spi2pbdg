<?php
// report_spi/api_member_kecamatan.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

// 1. Tangkap filter bulan (Hanya butuh Sampai Bulan untuk batas maksimal registrasi)
// Kalau kosong, default pakai bulan ini
$bulan_selesai = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-01');

// Format jadi tanggal terakhir di bulan tersebut (contoh: 20260331)
$end_date_db = date('Ymt', strtotime($bulan_selesai));

// 2. Query dinamis dengan filter TGL REGISTRASI
$sql = "
SELECT 
    COALESCE(NULLIF(TRIM(UPPER(crm.crm_kecamatan_usaha)), ''), 'TIDAK DIKETAHUI') AS kecamatan,
    COUNT(c.cus_kodemember) AS jumlah_member
FROM tbmaster_customer c
LEFT JOIN tbmaster_customercrm crm 
       ON c.cus_kodemember = crm.crm_kodemember 
      AND c.cus_kodeigr = crm.crm_kodeigr
WHERE c.cus_kodeigr = '2P'
    and CUS_RECORDID IS NULL
  -- Filter member yang daftarnya kurang dari atau sama dengan akhir bulan yang dipilih
  AND to_char(c.cus_tglregistrasi, 'yyyymmdd') <= '$end_date_db'
GROUP BY 
    COALESCE(NULLIF(TRIM(UPPER(crm.crm_kecamatan_usaha)), ''), 'TIDAK DIKETAHUI')
ORDER BY 
    jumlah_member DESC
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $data[] = [
            'kecamatan'     => $row['kecamatan'],
            'jumlah_member' => (int)$row['jumlah_member']
        ];
    }
} else {
    echo json_encode(['status' => 'error', 'message' => pg_last_error($conn)]);
    exit;
}

echo json_encode($data);
