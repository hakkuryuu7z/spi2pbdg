<?php
header('Content-Type: application/json');
include __DIR__ . '/../connection/index.php';

// 1. Ambil Parameter
$salesman = isset($_GET['salesman']) ? $_GET['salesman'] : '';
$filterTanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Validasi
if (empty($salesman)) {
    echo json_encode([]);
    exit;
}

// Cek apakah ada parameter filter range tanggal (start & end)
if (isset($_GET['start']) && isset($_GET['end']) && !empty($_GET['start']) && !empty($_GET['end'])) {
    $start_clean = pg_escape_string($conn, date('Y-m-d', strtotime($_GET['start'])));
    $end_clean   = pg_escape_string($conn, date('Y-m-d', strtotime($_GET['end'])));
    $dateCondition = "c.cus_tglregistrasi::date BETWEEN '$start_clean' AND '$end_clean'";
} else {
    // Ambil format Bulan (YYYY-MM) agar detailnya sesuai dengan Total Get Bulan itu
    $filterBulan = date('Y-m', strtotime($filterTanggal));
    $dateCondition = "TO_CHAR(c.cus_tglregistrasi::date, 'YYYY-MM') = '$filterBulan'";
}

// Sanitasi Input (Keamanan dasar)
$salesmanEscaped = pg_escape_string($conn, $salesman);

// 2. Query SQL
$sql = "
    SELECT 
        c.cus_kodemember, 
        c.cus_namamember, 
        COALESCE(
            'Desa:' || COALESCE(crm.crm_alamatusaha4, '') || ', Kec:' || COALESCE(crm.crm_kecamatan_usaha, '') || ', Kab:' || COALESCE(crm.crm_alamatusaha2, ''),
            c.cus_alamatmember1,
            '-'
        ) as alamat,
        c.cus_tlpmember,
        c.cus_jarak,
        c.cus_tglregistrasi,
        c.cus_pic_member
    FROM 
        tbmaster_customer c
    LEFT JOIN
        tbmaster_customercrm crm ON c.cus_kodemember = crm.crm_kodemember AND crm.crm_kodeigr = '2P'
    WHERE 
        c.cus_kodeigr = '2P' 
        AND c.cus_pic_member = '$salesmanEscaped'
        AND c.CUS_RECORDID IS NULL
        AND c.CUS_NAMAKTP <> 'NEW'
        AND c.cus_kodemember != 'KLZVMJ'
        AND $dateCondition
    ORDER BY 
        c.cus_tglregistrasi DESC
";

$result = pg_query($conn, $sql);

if (!$result) {
    echo json_encode(["status" => "error", "message" => pg_last_error($conn)]);
    exit;
}

$data = [];
while ($row = pg_fetch_assoc($result)) {
    // Format tanggal biar enak dibaca (DD-MM-YYYY)
    $tglIndo = date('d-m-Y', strtotime($row['cus_tglregistrasi']));

    $data[] = [
        'kode' => $row['cus_kodemember'],
        'nama' => $row['cus_namamember'],
        'alamat' => $row['alamat'],
        'telp' => $row['cus_tlpmember'],
        'jarak' => $row['cus_jarak'],
        'tgl_reg' => $tglIndo
    ];
}

echo json_encode($data);
pg_close($conn);
