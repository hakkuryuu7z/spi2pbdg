<?php
header('Content-Type: application/json');
include '../connection/index.php';

$filterTanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$filterBulan = date('Y-m', strtotime($filterTanggal));

// Tanggal mulai (tanggal 1 bulan ini) dan selesai (berdasarkan filter) untuk kebutuhan filter PB
$tanggal_mulai = $filterBulan . '-01';
$tanggal_selesai = $filterTanggal;

// ==========================================
// 1. LOGIKA GET MEMBER (TIDAK DIUBAH SAMA SEKALI)
// ==========================================
$jsonFile = 'target_bulanan.json';
$targetGoalDariJSON = 0;

if (file_exists($jsonFile)) {
    $jsonContent = file_get_contents($jsonFile);
    $targetDataList = json_decode($jsonContent, true);
    foreach ($targetDataList as $row) {
        if (isset($row['Bulan']) && $row['Bulan'] == $filterBulan) {
            $targetGoalDariJSON = (int)$row['Total_Target'];
            break;
        }
    }
}

$sql = "
    SELECT 
        cus_nosalesman as mr,
        COUNT(cus_kodemember) as total_member_all_time,
        COUNT(CASE WHEN TO_CHAR(cus_tglregistrasi::date, 'YYYY-MM') = '$filterBulan' THEN 1 END) as jmlh_get_bulan_ini,
        COUNT(CASE WHEN cus_tglregistrasi::date = '$filterTanggal' THEN 1 END) as get_harian
    FROM 
        TBMASTER_CUSTOMER
    WHERE 
        CUS_RECORDID IS NULL
        AND CUS_KODEIGR = '2P'
        AND CUS_NAMAKTP <> 'NEW'
        AND cus_kodemember != 'KLZVMJ'
    GROUP BY 
        cus_nosalesman
    ORDER BY 
        COUNT(cus_kodemember) DESC
";

$result = pg_query($conn, $sql);

if (!$result) {
    echo json_encode(["status" => "error", "message" => pg_last_error($conn)]);
    exit;
}

$rawData = [];
$totalMemberAreaAllTime = 0;
$totalGetBulanIniArea = 0;
$jumlahMR = pg_num_rows($result);

while ($row = pg_fetch_assoc($result)) {
    $rawData[] = $row;
    $totalMemberAreaAllTime += (int)$row['total_member_all_time'];
    $totalGetBulanIniArea += (int)$row['jmlh_get_bulan_ini'];
}

$totalMemberSebelumBulanIni = $totalMemberAreaAllTime - $totalGetBulanIniArea;
$targetAreaBulanIni = $targetGoalDariJSON - $totalMemberSebelumBulanIni;

if ($targetAreaBulanIni < 0) {
    $targetAreaBulanIni = 0;
}

$targetPerMR = 0;
if ($jumlahMR > 0 && $targetAreaBulanIni > 0) {
    $targetPerMR = ceil($targetAreaBulanIni / $jumlahMR);
}


$targetPbPerMR = 0;
$fileTargetPb = 'target_pb_harian.json';
if (file_exists($fileTargetPb)) {
    $pbData = json_decode(file_get_contents($fileTargetPb), true);
    if (isset($pbData['target_pb'])) {
        $targetPbPerMR = (int)$pbData['target_pb'];
    }
}
$sql_pb = "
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
            h.obi_tglpb::date = $1 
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
        COUNT(*) AS total_pb,
        COUNT(CASE WHEN ekspedisi = 'ADT' THEN 1 END) AS jml_adt,
        COUNT(CASE WHEN ekspedisi = 'COD' THEN 1 END) AS jml_cod,
        SUM(CASE WHEN ekspedisi = 'ADT' THEN totalbayar ELSE 0 END) AS rupiah_adt,
        SUM(CASE WHEN ekspedisi = 'COD' THEN totalbayar ELSE 0 END) AS rupiah_cod,
        SUM(totalbayar) AS total_bayar_keseluruhan
    FROM 
        DataTransaksi
    GROUP BY 
        cus_nosalesman;
";

$params_pb = [$filterTanggal];
$query_pb = pg_query_params($conn, $sql_pb, $params_pb);

$dataPB = [];
if ($query_pb) {
    while ($rowPB = pg_fetch_assoc($query_pb)) {
        $dataPB[$rowPB['cus_nosalesman']] = [
            'total_pb' => (int)$rowPB['total_pb'],
            'jml_adt' => (int)$rowPB['jml_adt'],
            'jml_cod' => (int)$rowPB['jml_cod'],
            'rupiah_adt' => (float)$rowPB['rupiah_adt'],
            'rupiah_cod' => (float)$rowPB['rupiah_cod'],
            'total_bayar' => (float)$rowPB['total_bayar_keseluruhan']
        ];
    }
}

// ==========================================
// 3. GABUNGKAN DATA GET DENGAN DATA PB
// ==========================================
$finalData = [];
foreach ($rawData as $row) {
    $mrName = $row['mr'];

    // --- KODE YANG HILANG (DIKEMBALIKAN) ---
    $realisasiBulanIni = (int)$row['jmlh_get_bulan_ini'];
    $totalAllTime = (int)$row['total_member_all_time'];

    $persen = 0;
    if ($targetPerMR > 0) {
        $persen = round(($realisasiBulanIni / $targetPerMR) * 100);
    } else if ($targetPerMR == 0 && $realisasiBulanIni > 0) {
        $persen = 100;
    }
    // ---------------------------------------

    $jml_pb = isset($dataPB[$mrName]) ? $dataPB[$mrName]['total_pb'] : 0;
    $jml_adt = isset($dataPB[$mrName]) ? $dataPB[$mrName]['jml_adt'] : 0;
    $jml_cod = isset($dataPB[$mrName]) ? $dataPB[$mrName]['jml_cod'] : 0;
    $rupiah_adt = isset($dataPB[$mrName]) ? $dataPB[$mrName]['rupiah_adt'] : 0;
    $rupiah_cod = isset($dataPB[$mrName]) ? $dataPB[$mrName]['rupiah_cod'] : 0;
    $rupiah_order = isset($dataPB[$mrName]) ? $dataPB[$mrName]['total_bayar'] : 0;

    // --- KODE TARGET PB YANG HILANG (DIKEMBALIKAN) ---
    $target_pb = $targetPbPerMR;
    $persen_pb = 0;
    if ($target_pb > 0) {
        $persen_pb = round(($jml_pb / $target_pb) * 100);
    } else if ($target_pb == 0 && $jml_pb > 0) {
        $persen_pb = 100;
    }
    // -------------------------------------------------

    $finalData[] = [
        'mr' => $mrName,
        'target' => $targetPerMR,
        'jmlh_get' => $realisasiBulanIni,
        'get_harian' => (int)$row['get_harian'],
        'persen' => $persen,
        'total_all_time' => $totalAllTime,
        'target_pb' => $target_pb,
        'jml_pb' => $jml_pb,
        'jml_adt' => $jml_adt,
        'jml_cod' => $jml_cod,
        'rupiah_adt' => $rupiah_adt,
        'rupiah_cod' => $rupiah_cod,
        'rupiah_order' => $rupiah_order,
        'persen_pb' => $persen_pb
    ];
}

echo json_encode([
    "summary" => [
        "target_bulan_ini" => $targetGoalDariJSON,
        "total_member_all_time" => $totalMemberAreaAllTime
    ],
    "data_mr" => $finalData
]);
pg_close($conn);
