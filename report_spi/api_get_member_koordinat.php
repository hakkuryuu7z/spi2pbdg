<?php
// report_spi/api_get_member_koordinat.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

// Tangkap filter bulan dari JS
$bulan_selesai = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-01');
$end_date_db = date('Ymt', strtotime($bulan_selesai)); // Ubah ke format akhir bulan yyyymmdd

$sql = "
SELECT 
    b.cus_kodemember,
    b.cus_namamember,
    a.crm_kecamatan_usaha as cus_kecamatan,
    b.cus_nosalesman,
    a.crm_koordinat 
FROM tbmaster_customer as b
LEFT JOIN tbmaster_customercrm as a 
       ON b.cus_kodemember = a.crm_kodemember 
      AND b.cus_kodeigr = a.crm_kodeigr
WHERE b.cus_kodeigr = '2P' 
  AND b.cus_kodemember <> 'KLZVMJ'
  -- TAMBAHAN: Filter batas maksimal registrasi
  AND to_char(b.cus_tglregistrasi, 'yyyymmdd') <= '$end_date_db'
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        // Hanya ambil data yang koordinatnya tidak kosong
        if (!empty($row['crm_koordinat'])) {
            $coords = explode(',', $row['crm_koordinat']);
            if (count($coords) == 2) {
                // Bersihkan spasi jika ada, dan masukkan ke array
                $row['lat'] = trim($coords[0]);
                $row['lng'] = trim($coords[1]);
                $data[] = $row;
            }
        }
    }
    echo json_encode($data);
} else {
    echo json_encode(['status' => 'error', 'message' => pg_last_error($conn)]);
}
