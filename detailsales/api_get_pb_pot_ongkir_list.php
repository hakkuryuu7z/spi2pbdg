<?php
// File: detailsales/api_get_pb_pot_ongkir_list.php
header("Content-Type: application/json");
include "../connection/index.php";

$response = [];

$tgl_mulai = isset($_GET['tanggal_mulai']) && !empty($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : null;
$tgl_selesai = isset($_GET['tanggal_selesai']) && !empty($_GET['tanggal_selesai']) ? $_GET['tanggal_selesai'] : null;

if (!$tgl_mulai || !$tgl_selesai) {
    http_response_code(400);
    $response['status'] = 'error';
    $response['message'] = 'Parameter tanggal_mulai dan tanggal_selesai wajib diisi.';
    echo json_encode($response);
    pg_close($conn);
    exit;
}

$sql = "
    SELECT 
        TO_CHAR(h.obi_tglpb, 'YYYY-MM-DD') AS tgl_pb,
        CASE
            WHEN h.obi_recid IS NULL OR TRIM(h.obi_recid) = '' THEN 'Siap Send HH'
            WHEN h.obi_recid = '1' THEN 'Siap Picking'
            WHEN h.obi_recid = '2' THEN 'Siap Packing'
            WHEN h.obi_recid = '3' THEN 'Siap Draft Struk'
            WHEN h.obi_recid = '4' THEN 'Konfirmasi Pembayaran'
            WHEN h.obi_recid = '5' THEN 'Siap Struk'
            WHEN h.obi_recid = '6' THEN 'Selesai Struk'
            WHEN h.obi_recid ILIKE 'B%' THEN 'Transaksi Batal'
            ELSE h.obi_recid
        END AS status,
        h.obi_kdmember,
        c.cus_namamember,
        h.obi_nopb,
        h.obi_notrans,
        h.obi_kdekspedisi,
        SUM(p.pot_ongkir) AS pot_ongkir,
        GREATEST(COALESCE(h.obi_ekspedisi, 0), COALESCE(MAX(p.ongkir), 0)) AS ongkir,
        CASE 
            WHEN spi.dsp_totaldsp IS NULL THEN COALESCE(SUM(p.total), 0)
            ELSE spi.dsp_totaldsp
        END AS totalbayar
    FROM payment_klikigr p
    LEFT JOIN tbtr_obi_h h ON p.no_pb = h.obi_nopb
    LEFT JOIN tbmaster_customer c ON h.obi_kdmember = c.cus_kodemember
    LEFT JOIN tbtr_dsp_spi spi ON spi.dsp_nopb = h.obi_nopb
    WHERE (h.obi_tglpb::date BETWEEN $1 AND $2)
      AND COALESCE(TRIM(h.obi_recid), '') NOT ILIKE '%B%'
    GROUP BY h.obi_nopb, h.obi_notrans, h.obi_tglpb, h.obi_kdmember, c.cus_namamember, h.obi_kdekspedisi, h.obi_recid, spi.dsp_totaldsp, h.obi_ekspedisi
    HAVING SUM(p.pot_ongkir) > 0
    ORDER BY h.obi_notrans DESC;
";

$params = [$tgl_mulai, $tgl_selesai];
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
