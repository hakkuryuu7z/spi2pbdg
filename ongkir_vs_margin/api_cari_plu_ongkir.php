<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../connection/index.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if (strlen($q) < 2) {
    echo json_encode(['status' => 'error', 'message' => 'Ketik minimal 2 karakter']);
    exit;
}

$sql = "
    WITH matched_prd AS (
        SELECT
            prd_prdcd,
            prd_deskripsipanjang,
            COALESCE(prd_frac, 1) AS prd_frac,
            COALESCE(prd_unit, 'PCS') AS prd_unit,
            COALESCE(prd_dimensipanjang, 0) AS prd_p,
            COALESCE(prd_dimensilebar, 0) AS prd_l,
            COALESCE(prd_dimensitinggi, 0) AS prd_t
        FROM tbmaster_prodmast
        WHERE prd_prdcd ILIKE $1
           OR prd_deskripsipanjang ILIKE $1
        ORDER BY prd_prdcd
        LIMIT 20
    ),
    latest_dim AS (
        SELECT DISTINCT ON (d.obi_prdcd)
            d.obi_prdcd,
            COALESCE(d.obi_berat, 0) AS obi_berat,
            COALESCE(d.obi_panjang, 0) AS obi_panjang,
            COALESCE(d.obi_lebar, 0) AS obi_lebar,
            COALESCE(d.obi_tinggi, 0) AS obi_tinggi
        FROM tbtr_obi_d d
        JOIN matched_prd mp ON mp.prd_prdcd = d.obi_prdcd
        WHERE d.obi_tgltrans >= CURRENT_DATE - INTERVAL '30 days'
        ORDER BY d.obi_prdcd, d.obi_tgltrans DESC
    )
    SELECT
        mp.prd_prdcd AS prdcd,
        mp.prd_deskripsipanjang AS nama_barang,
        mp.prd_frac,
        mp.prd_unit,
        COALESCE(ld.obi_berat, 0) AS berat_gram,
        CASE WHEN COALESCE(ld.obi_panjang, 0) > 0 THEN ld.obi_panjang ELSE mp.prd_p END AS panjang_cm,
        CASE WHEN COALESCE(ld.obi_lebar, 0) > 0 THEN ld.obi_lebar ELSE mp.prd_l END AS lebar_cm,
        CASE WHEN COALESCE(ld.obi_tinggi, 0) > 0 THEN ld.obi_tinggi ELSE mp.prd_t END AS tinggi_cm
    FROM matched_prd mp
    LEFT JOIN latest_dim ld ON ld.obi_prdcd = mp.prd_prdcd
    ORDER BY mp.prd_prdcd
";

$res = pg_query_params($conn, $sql, ['%' . $q . '%']);
$rows = $res ? pg_fetch_all($res) : [];
if ($rows === false) {
    $rows = [];
}

echo json_encode([
    'status' => 'success',
    'data' => $rows
]);
