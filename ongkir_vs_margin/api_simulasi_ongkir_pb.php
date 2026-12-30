<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../connection/index.php';

$no_pb = isset($_GET['no_pb']) ? trim($_GET['no_pb']) : '';
if ($no_pb === '') {
    echo json_encode(['status' => 'error', 'message' => 'No PB wajib diisi']);
    exit;
}

$sqlHeader = "
    SELECT
        h.obi_nopb AS no_pb,
        h.obi_tgltrans,
        h.obi_notrans,
        h.obi_kdmember AS kode_member,
        COALESCE(c.cus_namamember, '') AS nama_member,
        COALESCE(c.cus_jarak, 0) AS cus_jarak,
        COALESCE(h.obi_kdekspedisi, 'Indopaket Mobil NEXTDAY') AS obi_kdekspedisi,
        COALESCE(p.pot_ongkir, 0) + COALESCE(p.ongkir, 0) AS ongkir_aktual
    FROM tbtr_obi_h h
    LEFT JOIN payment_klikigr p ON p.no_pb = h.obi_nopb
    LEFT JOIN tbmaster_customer c ON c.cus_kodemember = h.obi_kdmember AND c.cus_kodeigr = h.obi_kodeigr
    WHERE h.obi_nopb = $1
    LIMIT 1
";

$resHeader = pg_query_params($conn, $sqlHeader, [$no_pb]);
if (!$resHeader || pg_num_rows($resHeader) === 0) {
    echo json_encode(['status' => 'error', 'message' => 'No PB tidak ditemukan di tbtr_obi_h']);
    exit;
}

$header = pg_fetch_assoc($resHeader);

$sqlItems = "
    SELECT
        d.obi_prdcd AS prdcd,
        COALESCE(m.prd_deskripsipanjang, d.obi_prdcd) AS nama_barang,
        COALESCE(m.prd_frac, 1) AS prd_frac,
        COALESCE(m.prd_unit, 'PCS') AS prd_unit,
        COALESCE(d.obi_qtyorder, 0) AS qty_order,
        COALESCE(d.obi_berat, 0) AS berat_gram,
        COALESCE(d.obi_panjang, 0) AS panjang_cm,
        COALESCE(d.obi_lebar, 0) AS lebar_cm,
        COALESCE(d.obi_tinggi, 0) AS tinggi_cm
    FROM tbtr_obi_d d
    LEFT JOIN tbmaster_prodmast m ON m.prd_prdcd = d.obi_prdcd
    WHERE d.obi_tgltrans = $1
      AND d.obi_notrans = $2
    ORDER BY d.obi_prdcd
";

$resItems = pg_query_params($conn, $sqlItems, [$header['obi_tgltrans'], $header['obi_notrans']]);
$items = $resItems ? pg_fetch_all($resItems) : [];
if ($items === false) {
    $items = [];
}

echo json_encode([
    'status' => 'success',
    'header' => $header,
    'items' => $items
]);
