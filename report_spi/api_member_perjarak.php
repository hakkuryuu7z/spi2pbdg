<?php
// api_member_perjarak.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Sesuaikan path koneksi dengan lokasi file ini disimpan
include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

// Tangkap filter bulan dari JS
$bulan_selesai = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-01');
$end_date_db = date('Ymt', strtotime($bulan_selesai)); // Ubah ke format akhir bulan yyyymmdd

// Query Agregasi Jarak Member
$sql = "
SELECT
    CASE
        WHEN CUS_JARAK::FLOAT < 5 THEN '< 5 KM'
        WHEN CUS_JARAK::FLOAT BETWEEN 5 AND 10 THEN '5 - 10 KM'
        WHEN CUS_JARAK::FLOAT > 10 AND CUS_JARAK::FLOAT <= 15 THEN '10 - 15 KM'
        WHEN CUS_JARAK::FLOAT > 15 AND CUS_JARAK::FLOAT <= 20 THEN '15 - 20 KM'
        WHEN CUS_JARAK::FLOAT > 20 THEN '> 20 KM'
        ELSE 'Belum Ada Jarak'
    END AS kategori_jarak,
    COUNT(CUS_KODEMEMBER) AS jumlah_member
FROM
    TBMASTER_CUSTOMER
WHERE
    CUS_KODEIGR = '2P'
    AND CUS_KODEMEMBER <> 'KLZVMJ'
    -- TAMBAHAN: Filter batas maksimal registrasi
    AND to_char(CUS_TGLREGISTRASI, 'yyyymmdd') <= '$end_date_db'
GROUP BY
    kategori_jarak
ORDER BY
    kategori_jarak
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $data[] = [
            'kategori_jarak' => $row['kategori_jarak'],
            'jumlah_member'  => (int)$row['jumlah_member']
        ];
    }
} else {
    echo json_encode(['status' => 'error', 'message' => pg_last_error($conn)]);
    exit;
}

echo json_encode($data);
