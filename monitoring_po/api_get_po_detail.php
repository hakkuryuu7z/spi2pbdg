<?php
header('Content-Type: application/json');
require_once "../connection/index.php";

$response = [];

if (!isset($_GET['nopo'])) {
    echo json_encode(['status' => 'error', 'message' => 'Nomor PO tidak dikirim']);
    exit;
}

$noPO = $_GET['nopo'];

try {
    // Exact query dari lu
    $sql = "SELECT
                a.pbd_nopb,
                a.tpoh_nopo AS pbd_nopo,
                a.pbh_tglpb,
                a.tpod_prdcd,
                a.pbd_kodesupplier,
                a.pbd_qtypb,
                a.pbh_keteranganpb,
                a.tpoh_nopo,
                a.tpoh_tglpo,
                a.tpoh_kodesupplier,
                a.tpod_prdcd AS prdcd_po,
                a.tpod_qtypo,
                mst.msth_nodoc,
                mst.msth_tgldoc,
                mst.msth_nopo AS mst_nopo,
                mst.mstd_prdcd AS prdcd_mst,
                mst.mstd_qty,
                desk,
                namasupp,
                CASE
                    WHEN a.pbd_nopb IS NULL AND a.tpod_recordid IS NULL THEN 'POmati/Kdlwarsa'
                    WHEN a.pbd_nopb IS NULL AND a.tpod_recordid = '1' THEN 'PO Alokasi/Mati'
                    WHEN a.tpod_recordid = '2' and mst.mstd_qty is null then 'Barang tidak dikirim'
                    WHEN a.pbd_nopb IS NOT NULL AND mst.msth_nodoc IS NULL THEN 'Brg blm dikirim'
                    WHEN a.pbd_nopb IS NOT NULL AND (a.tpod_qtypb = 0 OR a.tpod_qtypb IS NULL) THEN 'QTY BPB 0 (null)'
                    WHEN a.pbd_nopb IS NULL AND (a.tpod_qtypb <> 0 OR a.tpod_qtypb IS NOT NULL) THEN 'PO Alokasi'
                    WHEN a.tpod_recordid = '2' THEN 'Barang sudah diterima'
                    ELSE 'Status Lain'
                END AS ket
            FROM (
                SELECT 
                    pb.pbd_nopb,
                    pb.pbd_nopo,
                    pb.pbh_tglpb,
                    pb.pbd_prdcd,
                    pb.pbd_kodesupplier,
                    pb.pbd_qtypb,
                    pb.pbh_keteranganpb,
                    po.tpod_recordid,
                    po.tpoh_nopo,
                    po.tpoh_tglpo,
                    po.tpoh_kodesupplier,
                    po.tpod_prdcd,
                    po.tpod_qtypo,
                    po.tpod_qtypb,
                    po.sup_jangkawaktukirimbarang,
                    desk,
                    namasupp
                FROM (
                    SELECT
                        pbh.pbh_nopb,
                        pbd.pbd_nopb,
                        pbd.pbd_nopo,
                        pbh.pbh_tglpb,
                        pbd.pbd_prdcd,
                        pbd.pbd_kodesupplier,
                        pbd.pbd_qtypb,
                        pbh.pbh_keteranganpb
                    FROM tbtr_pb_h pbh
                    RIGHT JOIN tbtr_pb_d pbd ON pbh.pbh_nopb = pbd.pbd_nopb
                ) pb
                RIGHT JOIN (
                    SELECT
                        tpod_recordid,
                        tpoh_nopo,
                        tpoh_tglpo,
                        tpoh_kodesupplier,
                        tpod_prdcd,
                        tpod_qtypo,
                        tpod_qtypb,
                        s.sup_jangkawaktukirimbarang,
                        prd_deskripsipanjang as desk,
                        sup_namasupplier as namasupp
                    FROM tbtr_po_h poh
                    INNER JOIN tbtr_po_d pod ON poh.tpoh_nopo = pod.tpod_nopo
                    LEFT JOIN tbmaster_supplier s ON poh.tpoh_kodesupplier = s.sup_kodesupplier
                    LEFT JOIN tbmaster_prodmast ON tpod_prdcd = prd_prdcd 
                    WHERE poh.tpoh_nopo = $1
                ) po ON pb.pbd_nopo = po.tpoh_nopo AND pb.pbd_prdcd = po.tpod_prdcd
            ) a
            LEFT JOIN (
                SELECT
                    msth_nodoc,
                    msth_tgldoc,
                    msth_nopo,
                    mstd_prdcd,
                    mstd_qty
                FROM tbtr_mstran_d mstd
                INNER JOIN tbtr_mstran_h msth ON mstd.mstd_nodoc = msth.msth_nodoc
                WHERE mstd_typetrn = 'B'
            ) mst ON a.tpoh_nopo = mst.msth_nopo AND a.tpod_prdcd = mst.mstd_prdcd
            ORDER BY ket DESC";

    // Eksekusi query dengan parameter biar aman dari injeksi
    $result = pg_query_params($conn, $sql, array($noPO));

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
