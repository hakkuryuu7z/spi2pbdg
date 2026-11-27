<?php
header('Content-Type: application/json');
require_once "../connection/index.php";

$response = [];

if (!isset($_GET['kodepromosi']) || empty(trim($_GET['kodepromosi']))) {
    echo json_encode(['status' => 'error', 'message' => 'Kode Promosi tidak dikirim']);
    exit;
}

// 1. Tangkap input dan pecah berdasarkan koma
$input = $_GET['kodepromosi'];
$kodepromosi_arr = explode(',', $input);

// 2. Bersihkan spasi (trim) di tiap kode & hapus jika ada array kosong (kalau user ngetik koma di akhir)
$kodepromosi_arr = array_map('trim', $kodepromosi_arr);
$kodepromosi_arr = array_filter($kodepromosi_arr);

// 3. Bikin placeholder $1, $2, $3 sesuai jumlah array buat query IN
$placeholders = [];
for ($i = 1; $i <= count($kodepromosi_arr); $i++) {
    $placeholders[] = "$" . $i;
}
$in_clause = implode(', ', $placeholders);

try {
    // 4. Masukkan $in_clause ke dalam query
    $sql = "SELECT 
                cus_kodemember,
                cus_namamember,
                cus_pic_member,
                gfh_kodepromosi,
                gfh_kethadiah,
                gfh_namapromosi,
                obi_nopb,
                obi_tglpb,
                trans_no as no_struk,
                to_char(tgl_trans, 'dd/mm/yyyy') as tgl_struk,
                jmlh_hadiah
            FROM m_gift_h 
            LEFT JOIN tbmaster_customer ON kd_member = cus_kodemember 
            LEFT JOIN tbtr_gift_hdr ON kd_promosi = gfh_kodepromosi 
            LEFT JOIN tbtr_obi_h ON obi_nostruk = trans_no AND obi_tglstruk::date = tgl_trans::date
            WHERE kd_promosi IN ($in_clause)";

    // 5. Eksekusi query dengan array dari data asli yang udah dibersihkan
    $result = pg_query_params($conn, $sql, array_values($kodepromosi_arr));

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
