<?php
header('Content-Type: application/json');
require_once "../connection/index.php"; // Sesuaikan path ke koneksi lu

$response = [];

try {
    // Query untuk mengambil jumlah PO aktif per supplier
    $sql = "SELECT 
                sup.sup_kodesupplier,
                COALESCE(sup.sup_namasupplier, 'Tidak diketahui') AS st_nama_supplier,
                COUNT(DISTINCT poo.tpod_nopo) AS jumlah_po_aktif
            FROM tbtr_po_d poo
            INNER JOIN tbtr_po_h h ON poo.tpod_nopo = h.tpoh_nopo
            LEFT JOIN tbmaster_hargabeli hgb ON poo.tpod_prdcd = hgb.hgb_prdcd AND hgb.hgb_tipe = '2'
            LEFT JOIN tbmaster_supplier sup ON hgb.hgb_kodesupplier = sup.sup_kodesupplier
            WHERE 
            -- h.tpoh_recordid IS NULL AND
                 (h.tpoh_tglpo + INTERVAL '1 day' * h.tpoh_jwpb) >= CURRENT_DATE
            GROUP BY 
                sup.sup_kodesupplier,
                sup.sup_namasupplier";

    $result = pg_query($conn, $sql);

    if (!$result) {
        throw new Exception("Query gagal: " . pg_last_error($conn));
    }

    $data = pg_fetch_all($result);

    $response['status'] = 'success';
    $response['data'] = ($data === false) ? [] : $data;
} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
}

pg_close($conn);
echo json_encode($response);
