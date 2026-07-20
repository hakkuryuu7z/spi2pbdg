<?php
// File: detailsales/api_alert_pbpending_dikirim.php
header("Content-Type: application/json");
include "../connection/index.php";

$response = [];

// 1. Query Rekap Per Bulan 
$sql_summary = "
    SELECT 
        TO_CHAR(obi_tglpb, 'YYYY-MM') AS bulan, 
        COUNT(*) AS pb_dikirim
    FROM 
        tbtr_obi_h
    WHERE
        ((obi_recid != '6' AND obi_recid NOT LIKE 'B%') OR obi_recid IS NULL)
        AND (obi_kdekspedisi != 'Ambil di Stock Point Indogrosir' OR obi_kdekspedisi IS NULL)
    GROUP BY 
        TO_CHAR(obi_tglpb, 'YYYY-MM')
    ORDER BY 
        bulan ASC
";

// 2. Query Detail All Dikirim Pending
$sql_detail = "
    SELECT 
        obi_tglpb,
        case 
    when obi_recid is null then 'siap send hh'
    when obi_recid = '1' then 'siap picking'
    when obi_recid = '2' then 'siap packing'
    when obi_recid = '3' then 'siap draft struk'
    when obi_recid = '4' then 'konfirmasi pembayaran'
    when obi_recid = '5' then 'siap struk'
    when obi_recid = '6' then 'selesai struk'
    else 'BATAL'
    end as status,
        obi_nopb,
        obi_kdmember,
        obi_kdekspedisi,
        CASE 
            WHEN dsp_totaldsp IS NULL THEN SUM(total)
            ELSE dsp_totaldsp
        END AS totalbayar
    FROM tbtr_obi_h 
    LEFT JOIN payment_klikigr AS k ON k.no_pb = obi_nopb
    LEFT JOIN tbtr_dsp_spi AS spi ON spi.dsp_nopb = obi_nopb
    WHERE 
        ((obi_recid != '6' AND obi_recid NOT LIKE 'B%') OR obi_recid IS NULL)
        AND (obi_kdekspedisi != 'Ambil di Stock Point Indogrosir' OR obi_kdekspedisi IS NULL)
    GROUP BY 
        obi_tglpb,
        obi_recid,
        obi_nopb,
        obi_kdmember,
        obi_kdekspedisi,
        dsp_totaldsp
    ORDER BY 
        obi_tglpb ASC
";

$q_summary = pg_query($conn, $sql_summary);
$q_detail = pg_query($conn, $sql_detail);

if ($q_summary && $q_detail) {
    $summary_data = pg_fetch_all($q_summary) ?: [];
    $detail_data = pg_fetch_all($q_detail) ?: [];

    // Hitung grand total PB pending
    $total_pending = 0;
    foreach ($summary_data as $row) {
        $total_pending += (int)$row['pb_dikirim'];
    }

    $response['status'] = 'success';
    $response['total_pending'] = $total_pending;
    $response['summary'] = $summary_data;
    $response['detail'] = $detail_data;
} else {
    http_response_code(500);
    $response['status'] = 'error';
    $response['message'] = 'Gagal mengambil data: ' . pg_last_error($conn);
}

echo json_encode($response);
pg_close($conn);
