<?php
// report_spi/api_sl_perbulan.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

// 1. Tangkap Filter Tanggal Khusus SL (Default 3 bulan terakhir)
$start_param = isset($_GET['start_date']) && $_GET['start_date'] != '' ? $_GET['start_date'] : date('Y-m', strtotime('-2 months'));
$end_param   = isset($_GET['end_date']) && $_GET['end_date'] != '' ? $_GET['end_date'] : date('Y-m');

$start_ts = strtotime($start_param . '-01');
$end_ts   = strtotime($end_param . '-01');

// Mencegah error kalau user kebalik masukin tanggal
if ($start_ts > $end_ts) {
    $temp = $start_ts;
    $start_ts = $end_ts;
    $end_ts = $temp;
}

// 2. Generate Array Bulan Dinamis
$months = [];
$current_ts = $start_ts;
while ($current_ts <= $end_ts) {
    $months[] = [
        'yyyymm' => date('Ym', $current_ts),       // cth: 202604
        'label'  => strtoupper(date('M Y', $current_ts)), // cth: APR 2026
        'key'    => 'm_' . date('Ym', $current_ts) // cth: m_202604
    ];
    $current_ts = strtotime('+1 month', $current_ts);
}

// Format untuk filter WHERE klausa paling bawah
$start_date_db = date('Ymd', $start_ts);
$end_date_db   = date('Ymt', $end_ts); // Ambil hari terakhir di bulan end_date

// 3. Generate Query Kolom (Pivot) Dinamis
$select_cols = "";
foreach ($months as $m) {
    $ym = $m['yyyymm'];
    $select_cols .= "
       SUM(CASE WHEN TO_CHAR(sl_tanggal_po, 'YYYYMM') = '$ym' THEN sl_rph_po ELSE 0 END) AS rph_po_$ym,
       SUM(CASE WHEN TO_CHAR(sl_tanggal_po, 'YYYYMM') = '$ym' THEN sl_rph_bpb ELSE 0 END) AS rph_bpb_$ym,
       COALESCE(
           (SUM(CASE WHEN TO_CHAR(sl_tanggal_po, 'YYYYMM') = '$ym' THEN sl_rph_bpb ELSE 0 END) / 
           NULLIF(SUM(CASE WHEN TO_CHAR(sl_tanggal_po, 'YYYYMM') = '$ym' THEN sl_rph_po ELSE 0 END), 0)) * 100, 
       0) AS persen_$ym,";
}
// Hapus koma terakhir
$select_cols = rtrim($select_cols, ",");

// 4. Query Utama
$sql = "
SELECT sl_kode_supplier AS sl_kode_supplier,
       sl_nama_supplier AS sl_nama_supplier,
       $select_cols
FROM (
    SELECT 
        po.tpod_nopo                                                  AS sl_nomor_po,
        date_trunc('day', poh.tpoh_tglpo)                             AS sl_tanggal_po,
        mst.mstd_nodoc                                                AS sl_nomor_bpb,
        mst.mstd_tgldoc                                               AS sl_tanggal_bpb,
        po.tpod_prdcd                                                 AS sl_prdcd_po,
        mst.mstd_prdcd                                                AS sl_prdcd_bpb,
        PO.TPOD_QTYPO                                                 AS sl_qty_po,
        po.tpod_gross + po.tpod_ppn                                   AS sl_rph_po,
        COALESCE(MST.MSTD_QTY,0)                                      AS sl_qty_bpb,
        COALESCE(mst.mstd_gross-mst.mstd_discrph + mst.mstd_ppnrph,0) AS sl_rph_bpb,
        poh.tpoh_kodesupplier                                         AS sl_kode_supplier,
        sup.sup_namasupplier                                          AS sl_nama_supplier
    FROM tbtr_po_d po
    LEFT JOIN tbtr_mstran_d mst ON po.tpod_prdcd = mst.mstd_prdcd AND po.tpod_nopo = mst.mstd_nopo
    LEFT JOIN tbtr_po_h poh ON po.tpod_nopo = poh.tpoh_nopo
    LEFT JOIN tbmaster_supplier sup ON poh.tpoh_kodesupplier = sup.sup_kodesupplier
    WHERE mst.mstd_recordid IS NULL
      AND (po.tpod_recordid IS NULL OR po.tpod_recordid = '2')
) sledp
WHERE TO_CHAR(sl_tanggal_po,'yyyymmdd') BETWEEN '$start_date_db' AND '$end_date_db'  
GROUP BY sl_kode_supplier, sl_nama_supplier 
ORDER BY sl_kode_supplier;
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $item = [
            'kode_supplier' => trim($row['sl_kode_supplier']),
            'nama_supplier' => trim($row['sl_nama_supplier'])
        ];

        // Loop masukin data tiap bulan yang ada di array
        foreach ($months as $m) {
            $ym = $m['yyyymm'];
            $item[$m['key']] = [
                'rph_po'  => (float)$row['rph_po_' . $ym],
                'rph_bpb' => (float)$row['rph_bpb_' . $ym],
                'persen'  => round((float)$row['persen_' . $ym], 2)
            ];
        }
        $data[] = $item;
    }

    $response = [
        'status' => 'success',
        'meta'   => ['months' => $months], // Meta ini penting dibaca JS buat generate Table Header
        'data'   => $data
    ];
} else {
    $response = ['status' => 'error', 'message' => pg_last_error($conn)];
}

echo json_encode($response);
