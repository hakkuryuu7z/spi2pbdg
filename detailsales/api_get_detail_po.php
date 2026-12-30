<?php
// File: detailsales/api_get_detail_po.php

header("Content-Type: application/json");
include "../connection/index.php";

$response = [];

// Ambil nomor PB dari parameter GET
$nomor_pb = isset($_GET['nopb']) ? $_GET['nopb'] : null;

if (!$nomor_pb) {
    http_response_code(400); // Bad Request
    $response['status'] = 'error';
    $response['message'] = 'Nomor PB (nopb) diperlukan.';
    echo json_encode($response);
    exit();
}

// Query yang sudah diperbaiki
$sql = "
    SELECT 
        h.obi_kodeigr AS kodeigr,
        h.obi_recid AS recid,
        h.obi_kdmember AS kodemember,
        h.obi_nopb AS nopb,
        h.obi_notrans AS notrans,
        TO_CHAR(h.obi_tgltrans, 'DD-MM-YYYY HH24:MI:SS') AS tgltrans,
        TO_CHAR(h.obi_tgltrans, 'dd-mm-yyyy') AS tgl_trans_qr,
        TO_CHAR(h.obi_tglstruk, 'DD-MM-YYYY HH24:MI:SS') AS tglstruk,
        COALESCE(NULLIF(TRIM(a.awi_noawb), ''), '-') AS no_awb,
        c.cus_namamember AS nama_member,
        p.prd_deskripsipendek AS nama_produk,
        d.obi_prdcd AS plu,
        d.obi_qtyrealisasi AS qty_real,
        d.obi_qtyorder AS qty_order,
        d.obi_picker, 
        MIN(d.obi_pick_dt) AS mulai_pick,
        MAX(d.obi_close_dt) AS selesai_pick,
        MIN(d.obi_scan_dt) AS obi_scan_dt,
        MAX(d.obi_closescan_dt) AS obi_closescan_dt,
        MIN(d.obi_scan_dt) AS mulai_pack,
        MAX(d.obi_closescan_dt) AS selesai_pack,
        h.obi_tipebayar AS tipebayar,
        h.obi_kdekspedisi AS ekspedisi,
        sum(total) AS ttlorder,
        spi.dsp_totaldsp AS realorder, 
        h.obi_realdiskon,
        sum(k.ongkir) AS ongkir

    FROM 
        tbtr_obi_h AS h
    LEFT JOIN 
        tbmaster_customer AS c ON h.obi_kdmember = c.cus_kodemember 
    LEFT JOIN 
        tbtr_obi_d AS d ON h.obi_notrans = d.obi_notrans AND d.obi_tgltrans = h.obi_tgltrans 
    LEFT JOIN 
        tbmaster_prodmast AS p ON d.obi_prdcd = p.prd_prdcd
    LEFT JOIN 
        payment_klikigr AS k ON h.obi_kdmember = k.kode_member AND h.obi_nopb = k.no_pb
    LEFT JOIN
        tbtr_dsp_spi AS spi ON spi.dsp_nopb = h.obi_nopb -- Diberi alias 'spi'
    LEFT JOIN (
        SELECT
            awi_nopb,
            awi_noawb,
            ROW_NUMBER() OVER (
                PARTITION BY awi_nopb
                ORDER BY
                    CASE WHEN awi_noorder LIKE 'A%' THEN 1 ELSE 2 END,
                    awi_create_dt DESC
            ) AS rn
        FROM tbtr_awb_ipp
        WHERE awi_nopb = $1
    ) a ON h.obi_nopb = a.awi_nopb AND a.rn = 1
    WHERE 
        h.obi_nopb = $1

    GROUP BY -- Diperbaiki dari GORUP BY
        h.obi_kodeigr,
        h.obi_recid,
        h.obi_kdmember,
        h.obi_nopb,
        h.obi_notrans,
        h.obi_tgltrans,
        h.obi_tglstruk,
        a.awi_noawb,
        c.cus_namamember,
        p.prd_deskripsipendek,
        d.obi_prdcd,
        d.obi_qtyrealisasi,
        d.obi_qtyorder,
        
        -- --- PENAMBAHAN GROUP BY (PICKER) ---
        d.obi_picker,
        -- ------------------------------------

        h.obi_tipebayar,
        h.obi_kdekspedisi,
        
        spi.dsp_totaldsp, -- Disesuaikan dengan alias yang benar
        h.obi_realdiskon
        ; -- Ditambahkan karena ada di SELECT
";

$params = [$nomor_pb];
$query = pg_query_params($conn, $sql, $params);

if ($query) {
    $data = pg_fetch_all($query);
    $response['status'] = 'success';
    $response['data'] = $data ? $data : [];

    if ($data && count($data) > 0) {
        $first = $data[0];
        $recid = trim((string)($first['recid'] ?? ''));

        if (in_array($recid, ['4', '5', '6'], true)) {
            $dataUtuh = [
                'kode_igr'  => $first['kodeigr'] ?? '',
                'no_pb'     => $first['nopb'] ?? '',
                'tgl_trans' => $first['tgl_trans_qr'] ?? '',
                'no_awb'    => !empty($first['no_awb']) ? $first['no_awb'] : '-',
            ];
            $plaintext = json_encode($dataUtuh, JSON_UNESCAPED_SLASHES);

            $qrKeys = [
                'QR Serah Terima IPP' => [
                    'key' => 'yAQpup3xlRcgLZa/HjpkSQi2xEJdlcE2',
                    'iv'  => '83HurDggVVQ52UHf',
                ],
                'QR BPB TMI' => [
                    'key' => '8794o08rg04hug404077ge4au3bax795',
                    'iv'  => '98428wgurhvshh35',
                ],
            ];

            $qrEncrypted = [];
            foreach ($qrKeys as $type => $cfg) {
                $qrEncrypted[$type] = openssl_encrypt($plaintext, 'aes-256-cbc', $cfg['key'], 0, $cfg['iv']);
            }

            $response['qr_data'] = [
                'no_awb'    => $dataUtuh['no_awb'],
                'encrypted' => $qrEncrypted,
            ];
        }
    }
} else {
    http_response_code(500);
    $response['status'] = 'error';
    $response['message'] = 'Query Gagal: ' . pg_last_error($conn);
}

echo json_encode($response);
pg_close($conn);
