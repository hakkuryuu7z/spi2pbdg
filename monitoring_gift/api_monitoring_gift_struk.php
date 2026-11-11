<?php
header('Content-Type: application/json');
require_once "../connection/index.php";

$response = [];

if (!isset($_GET['kodepromosi'])) {
    echo json_encode(['status' => 'error', 'message' => 'Kode Promosi tidak dikirim']);
    exit;
}

$kodepromosi = $_GET['kodepromosi'];

try {
    $sql = "SELECT 
                cus_nosalesman,
                cus_kodemember,
                cus_namamember,
                gfh_kodepromosi,
                gfh_kethadiah,
                obi_nopb,
                obi_tglpb,
                trans_no as no_struk,
                to_char(tgl_trans, 'dd/mm/yyyy') as tgl_struk,
                jmlh_hadiah
            FROM m_gift_h 
            LEFT JOIN tbmaster_customer ON kd_member = cus_kodemember 
            LEFT JOIN tbtr_gift_hdr ON kd_promosi = gfh_kodepromosi 
            LEFT JOIN tbtr_obi_h ON obi_nostruk = trans_no AND obi_tglstruk::date = tgl_trans::date
            WHERE kd_promosi = $1";

    $result = pg_query_params($conn, $sql, array($kodepromosi));

    if (!$result) throw new Exception("Query gagal: " . pg_last_error($conn));

    $data = pg_fetch_all($result);
    $response['status'] = 'success';
    $response['data'] = ($data === false) ? [] : $data;
} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
}

pg_close($conn);
echo json_encode($response);
