<?php
header('Content-Type: application/json');
require_once "../connection/index.php"; // Sesuaikan path koneksi

$response = [];

// Tangkap parameter dari DataTables, default ke hari ini jika kosong
$start_date = isset($_GET['start_date']) && $_GET['start_date'] != '' ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) && $_GET['end_date'] != '' ? $_GET['end_date'] : date('Y-m-d');

try {
    $sql = "SELECT 
                to_char(ket_transactiondate, 'yyyymmdd') || ket_create_by || ket_transactionno as referensi_struk,
                trjd_quantity as qty,
                trjd_unitprice as harga_satuan,
                trjd_nominalamt as nominal,
                ket_keterangan as skp,
                cus_namamember as instansi, 
                prd_deskripsipendek as nama_produk
            FROM tbtr_keterangan_hjk 
            LEFT JOIN tbtr_jualdetail ON ket_transactionno = trjd_transactionno 
                AND ket_transactiondate::date = trjd_transactiondate::date 
                AND trjd_cashierstation = ket_station 
                AND trjd_create_by = ket_create_by
            LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd 
            LEFT JOIN tbmaster_customer ON trjd_cus_kodemember = cus_kodemember
            WHERE ket_transactiondate::date >= $1 AND ket_transactiondate::date <= $2";

    // Gunakan pg_query_params agar aman
    $result = pg_query_params($conn, $sql, array($start_date, $end_date));

    if (!$result) {
        throw new Exception("Query gagal: " . pg_last_error($conn));
    }

    $data = pg_fetch_all($result);
    $response['status'] = 'success';
    $response['data'] = ($data === false) ? [] : $data;
} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
}

pg_close($conn);
echo json_encode($response);
