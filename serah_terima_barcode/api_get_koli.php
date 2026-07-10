<?php

header('Content-Type: application/json');

// Menghubungkan ke database
require_once "../connection/index.php";

$response = [];

// Mengambil parameter NOPB dari GET request (misal: api_get_koli.php?nopb=3488955)
$nopb = isset($_GET['nopb']) ? $_GET['nopb'] : '';

if (empty($nopb)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Parameter nopb wajib diisi'
    ]);
    exit;
}

try {
    // Query SQL menggunakan parameter $1 untuk binding
    $sql = "SELECT 
                CASE
                    WHEN h.obi_recid = '6' THEN 'SELESAI' 
                    WHEN h.obi_recid = '1' THEN 'SIAP PICKING'
                    WHEN h.obi_recid = '2' THEN 'SIAP PACKING'
                    WHEN h.obi_recid = '3' THEN 'SIAP DRAFT STRUK'
                    WHEN h.obi_recid = '4' THEN 'KONFIRMASI PEMBAYARAN'
                    WHEN h.obi_recid = '5' THEN 'SIAP STRUK'
                    WHEN h.obi_recid LIKE 'B%' THEN 'BATAL'
                    WHEN h.obi_recid IS NULL THEN 'SIAP SEND HANDHELD'
                    ELSE h.obi_recid
                END AS status,
                h.obi_nopb,
                h.obi_kdmember,
                c.cus_namamember,
                h.obi_kdekspedisi,
                d.obi_prdcd,
                prd.prd_deskripsipendek,
                p.pobi_nocontainer,
                d.obi_qtyrealisasi
            FROM 
                tbtr_obi_h as h 
            LEFT JOIN 
                tbtr_obi_d as d ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
            LEFT JOIN 
                tbmaster_customer as c ON h.obi_kdmember = c.cus_kodemember
            LEFT JOIN 
                tbmaster_prodmast as prd ON d.obi_prdcd = prd.prd_prdcd 
            LEFT JOIN 
                tbtr_packing_obi as p 
                            ON d.obi_notrans = p.pobi_notransaksi 
                            AND d.obi_tgltrans = p.pobi_tgltransaksi
                            AND d.obi_prdcd = p.pobi_prdcd
            WHERE 
                h.obi_nopb LIKE $1";

    // Eksekusi query dengan parameter (menambahkan % agar berfungsi seperti LIKE di query aslinya)
    $params = [$nopb . '%'];
    $result = pg_query_params($conn, $sql, $params);

    if (!$result) {
        throw new Exception("Query gagal: " . pg_last_error($conn));
    }

    $rawData = pg_fetch_all($result);
    $groupedData = [];

    // Proses grouping berdasarkan pobi_nocontainer
    if ($rawData !== false) {
        foreach ($rawData as $row) {
            $container_id = $row['pobi_nocontainer'];

            // Jika container belum ada arraynya atau isiannya kosong, kita inisialisasi dulu
            if ($container_id == null) {
                $container_id = 'NO_CONTAINER'; // Fallback jika ada barang belum punya container
            }

            if (!isset($groupedData[$container_id])) {
                $groupedData[$container_id] = [
                    'pobi_nocontainer' => $row['pobi_nocontainer'],
                    'status' => $row['status'],
                    'obi_nopb' => $row['obi_nopb'],
                    'obi_kdmember' => $row['obi_kdmember'],
                    'cus_namamember' => $row['cus_namamember'],
                    'obi_kdekspedisi' => $row['obi_kdekspedisi'],
                    'items' => [] // Array untuk menampung isi container
                ];
            }

            // Memasukkan detail barang ke dalam array items di container tersebut
            $groupedData[$container_id]['items'][] = [
                'obi_prdcd' => $row['obi_prdcd'],
                'prd_deskripsipendek' => $row['prd_deskripsipendek'],
                'obi_qtyrealisasi' => $row['obi_qtyrealisasi']
            ];
        }
    }

    $response['status'] = 'success';
    // Menggunakan array_values untuk mereset index array (dari index key string menjadi numerik [0, 1, 2...])
    $response['data'] = array_values($groupedData);
} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
}

if (isset($conn)) {
    pg_close($conn);
}

echo json_encode($response);
