<?php
// File: detailsales/api_sales_perpb_mr.php

header("Content-Type: application/json");
include "../connection/index.php";

$response = [];

// Ambil parameter tanggal dari GET
$tanggal_mulai = isset($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : date('Y-m-d');
$tanggal_selesai = isset($_GET['tanggal_selesai']) ? $_GET['tanggal_selesai'] : date('Y-m-d');

// Query CTE disesuaikan dengan parameter tanggal
$sql = "
    WITH DataTransaksi AS (
        SELECT 
            h.obi_kdmember, 
            h.obi_tglpb, 
            h.obi_nopb, 
            CASE 
                WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'ADT'
                ELSE 'COD'
            END AS ekspedisi,
            c.cus_nosalesman,
            case 
                WHEN dsp_totaldsp is null then sum(total)
                else dsp_totaldsp
            end totalbayar
        FROM 
            tbtr_obi_h AS h
        LEFT JOIN 
            tbtr_dsp_spi AS spi ON spi.dsp_nopb = h.obi_nopb
        LEFT JOIN 
            payment_klikigr AS k ON k.no_pb = h.obi_nopb
        LEFT JOIN 
            tbmaster_customer AS c ON h.obi_kdmember = c.cus_kodemember  
        WHERE 
            h.obi_tglpb::date >= $1 
            AND h.obi_tglpb::date <= $2 
            AND (obi_recid NOT LIKE 'B%' OR obi_recid IS NULL)
        GROUP BY 
            h.obi_kdmember, 
            h.obi_tglpb, 
            h.obi_nopb, 
            h.obi_kdekspedisi, 
            c.cus_nosalesman, 
            spi.dsp_totaldsp
    )
    SELECT 
        COALESCE(cus_nosalesman, 'Tanpa MR') AS cus_nosalesman,
        
        -- Hitung jumlah (count) transaksi
        COUNT(CASE WHEN ekspedisi = 'ADT' THEN 1 END) AS jml_pb_adt,
        COUNT(CASE WHEN ekspedisi = 'COD' THEN 1 END) AS jml_pb_cod,
        COUNT(*) AS total_pb,
        
        -- Hitung total nominal (sum) pembayaran
        SUM(CASE WHEN ekspedisi = 'ADT' THEN totalbayar ELSE 0 END) AS total_bayar_adt,
        SUM(CASE WHEN ekspedisi = 'COD' THEN totalbayar ELSE 0 END) AS total_bayar_cod,
        SUM(totalbayar) AS total_bayar_keseluruhan
        
    FROM 
        DataTransaksi
    GROUP BY 
        cus_nosalesman
    ORDER BY 
        cus_nosalesman;
";

$params = [$tanggal_mulai, $tanggal_selesai];
$query = pg_query_params($conn, $sql, $params);

if ($query) {
    $data = pg_fetch_all($query);
    $response['status'] = 'success';
    $response['data'] = $data ? $data : [];
} else {
    http_response_code(500);
    $response['status'] = 'error';
    $response['message'] = 'Query Gagal: ' . pg_last_error($conn);
}

echo json_encode($response);
pg_close($conn);
