<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_connect.php';

$response = [];
$conn = null;

try {
    $cfg = null;
    $conn = getOprEdpConnection($cfg);
    $prs = getActivePerusahaanInfo($conn);

    $type = isset($_GET['type']) ? trim($_GET['type']) : '';
    $mode = isset($_GET['mode']) ? trim($_GET['mode']) : 'count';

    if ($type === '') {
        throw new Exception("Parameter 'type' wajib diisi.");
    }

    $checks = getMonthendCheckDefinitions($prs);
    if (!isset($checks[$type])) {
        throw new Exception("Tipe cek '{$type}' tidak dikenali.");
    }

    $def = $checks[$type];

    if ($mode === 'count') {
        if (!isset($def['count_sql'])) {
            throw new Exception("Mode count tidak tersedia untuk '{$type}'.");
        }
        $result = @pg_query_params($conn, $def['count_sql'], $def['count_params']);
        if (!$result) {
            throw new Exception("Eksekusi query gagal: " . pg_last_error($conn));
        }
        $row = pg_fetch_assoc($result);
        $response['status'] = 'success';
        $response['data'] = [
            'total' => isset($row['total']) ? (int)$row['total'] : 0,
            'period_label' => $prs['period_label'],
            'db_label' => $cfg['label'],
        ];
    } elseif ($mode === 'detail') {
        if (!isset($def['detail_sql'])) {
            throw new Exception("Mode detail tidak tersedia untuk '{$type}'.");
        }
        $nopbFilter = isset($_GET['nopb']) ? trim($_GET['nopb']) : '';
        if ($nopbFilter !== '' && isset($def['detail_by_pb_sql'])) {
            $result = @pg_query_params($conn, $def['detail_by_pb_sql'], [$nopbFilter]);
        } else {
            $result = @pg_query_params($conn, $def['detail_sql'], $def['detail_params']);
        }
        if (!$result) {
            throw new Exception("Eksekusi query detail gagal: " . pg_last_error($conn));
        }
        $rows = pg_fetch_all($result);

        $summaryRows = null;
        if ($nopbFilter === '' && isset($def['summary_sql'])) {
            $sumParams = isset($def['summary_params']) ? $def['summary_params'] : [];
            $sumRes = @pg_query_params($conn, $def['summary_sql'], $sumParams);
            if ($sumRes) {
                $fetchedSum = pg_fetch_all($sumRes);
                $summaryRows = $fetchedSum ? $fetchedSum : [];
            }
        }

        $responseData = [
            'title'        => $def['title'],
            'subtitle'     => "DB: {$cfg['label']} ({$cfg['host']}) | PERIODE: {$prs['period_label']} (IGR {$prs['kodeigr']})",
            'columns'      => $def['columns'],
            'rows'         => $rows ? $rows : [],
        ];
        if ($summaryRows !== null && isset($def['summary_columns'])) {
            $responseData['summary_columns'] = $def['summary_columns'];
            $responseData['summary_rows']    = $summaryRows;
        }
        $response['status'] = 'success';
        $response['data'] = $responseData;
    } else {
        throw new Exception("Mode '{$mode}' tidak valid.");
    }
} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
} finally {
    if ($conn) {
        pg_close($conn);
    }
}

echo json_encode($response);

function getMonthendCheckDefinitions($prs)
{
    $ms  = $prs['month_start'];
    $me  = $prs['month_end'];
    $nms = $prs['next_month_start'];
    $igr = $prs['kodeigr'];
    $mmyy = $prs['mmyy'];
    $yyyymm = $prs['yyyymm'];

    $buildIntransitDetailSql = function ($extraWhere = '', $limitClause = 'LIMIT 2500') {
        return "
            SELECT
                COALESCE(h.OBI_NOPB, '-') AS obi_nopb,
                d.OBI_NOTRANS AS obi_notrans,
                TO_CHAR(d.OBI_TGLTRANS, 'YYYY-MM-DD') AS obi_tgltrans,
                COALESCE(h.OBI_RECID, '-') AS obi_recid_h,
                COALESCE(d.OBI_RECID, '-') AS obi_recid_d,
                COALESCE(h.OBI_KDMEMBER, '-') AS obi_kdmember,
                d.OBI_PRDCD AS obi_prdcd,
                COALESCE(pm.PRD_DESKRIPSIPANJANG, '-') AS prd_deskripsipanjang,
                COALESCE(d.OBI_QTYORDER, 0) AS obi_qtyorder,
                COALESCE(d.OBI_QTYREALISASI, 0) AS obi_qtyrealisasi,
                COALESCE(d.OBI_QTYINTRANSIT, 0) AS obi_qtyintransit,
                COALESCE(st.ST_SALDOAKHIR, 0) AS st_saldoakhir,
                COALESCE(pobi.POBI_NOCONTAINER, '-') AS pobi_nocontainer,
                COALESCE(pobi.POBI_QTY, 0) AS pobi_qty
            FROM TBTR_OBI_D d
            LEFT JOIN TBTR_OBI_H h
                ON d.OBI_NOTRANS = h.OBI_NOTRANS AND d.OBI_TGLTRANS = h.OBI_TGLPB
            LEFT JOIN TBMASTER_PRODMAST pm
                ON d.OBI_PRDCD = pm.PRD_PRDCD
            LEFT JOIN TBTR_PACKING_OBI pobi
                ON d.OBI_PRDCD = pobi.POBI_PRDCD AND d.OBI_NOTRANS = pobi.POBI_NOTRANSAKSI AND d.OBI_TGLTRANS = pobi.POBI_TGLTRANSAKSI
            LEFT JOIN (
                SELECT SUBSTR(ST_PRDCD, 1, 6) AS ST_PRDCD, ST_SALDOAKHIR
                FROM TBMASTER_STOCK
                WHERE ST_LOKASI = '01'
            ) st ON SUBSTR(d.OBI_PRDCD, 1, 6) = st.ST_PRDCD
            WHERE d.OBI_TGLTRANS BETWEEN CURRENT_DATE - INTERVAL '60 days' AND CURRENT_DATE
              AND d.OBI_QTYINTRANSIT <> '0'
              {$extraWhere}
            ORDER BY d.OBI_TGLTRANS DESC, h.OBI_NOPB ASC, d.OBI_PRDCD ASC
            {$limitClause}
        ";
    };

    $buildIntransitSummarySql = function ($extraWhere = '') {
        return "
            SELECT
                COALESCE(h.OBI_NOPB, '-') AS obi_nopb,
                d.OBI_NOTRANS AS obi_notrans,
                TO_CHAR(d.OBI_TGLTRANS, 'YYYY-MM-DD') AS obi_tgltrans,
                COALESCE(h.OBI_RECID, '-') AS obi_recid_h,
                COALESCE(h.OBI_KDMEMBER, '-') AS obi_kdmember,
                COUNT(DISTINCT d.OBI_PRDCD) AS jml_plu,
                SUM(COALESCE(d.OBI_QTYORDER, 0)) AS total_qty_order,
                SUM(COALESCE(d.OBI_QTYREALISASI, 0)) AS total_qty_realisasi,
                SUM(COALESCE(d.OBI_QTYINTRANSIT, 0)) AS total_qty_intransit,
                SUM(COALESCE(pobi.pobi_qty_sum, 0)) AS total_qty_pack
            FROM TBTR_OBI_D d
            LEFT JOIN TBTR_OBI_H h
                ON d.OBI_NOTRANS = h.OBI_NOTRANS AND d.OBI_TGLTRANS = h.OBI_TGLPB
            LEFT JOIN (
                SELECT
                    POBI_PRDCD,
                    POBI_NOTRANSAKSI,
                    POBI_TGLTRANSAKSI,
                    SUM(COALESCE(POBI_QTY, 0)) AS pobi_qty_sum
                FROM TBTR_PACKING_OBI
                GROUP BY POBI_PRDCD, POBI_NOTRANSAKSI, POBI_TGLTRANSAKSI
            ) pobi
                ON d.OBI_PRDCD = pobi.POBI_PRDCD
               AND d.OBI_NOTRANS = pobi.POBI_NOTRANSAKSI
               AND d.OBI_TGLTRANS = pobi.POBI_TGLTRANSAKSI
            WHERE d.OBI_TGLTRANS BETWEEN CURRENT_DATE - INTERVAL '60 days' AND CURRENT_DATE
              AND d.OBI_QTYINTRANSIT <> '0'
              {$extraWhere}
            GROUP BY
                COALESCE(h.OBI_NOPB, '-'),
                d.OBI_NOTRANS,
                TO_CHAR(d.OBI_TGLTRANS, 'YYYY-MM-DD'),
                COALESCE(h.OBI_RECID, '-'),
                COALESCE(h.OBI_KDMEMBER, '-')
            ORDER BY obi_tgltrans DESC, obi_nopb ASC
        ";
    };

    $intransitSummaryColumns = [
        ['key' => 'obi_nopb', 'label' => 'NO PB', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_notrans', 'label' => 'NO TRANS', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_tgltrans', 'label' => 'TGL TRANS', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_recid_h', 'label' => 'RECID H', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_kdmember', 'label' => 'MEMBER', 'align' => 'center', 'format' => 'text'],
        ['key' => 'jml_plu', 'label' => 'JML PLU', 'align' => 'right', 'format' => 'number'],
        ['key' => 'total_qty_order', 'label' => 'QTY ORD', 'align' => 'right', 'format' => 'number'],
        ['key' => 'total_qty_realisasi', 'label' => 'QTY REAL', 'align' => 'right', 'format' => 'number'],
        ['key' => 'total_qty_intransit', 'label' => 'QTY INTRANSIT', 'align' => 'right', 'format' => 'number_highlight'],
        ['key' => 'total_qty_pack', 'label' => 'QTY PACK', 'align' => 'right', 'format' => 'number'],
        ['key' => '_aksi', 'label' => 'DETAIL', 'align' => 'center', 'format' => 'pb_drill'],
    ];

    $intransitColumns = [
        ['key' => 'obi_nopb', 'label' => 'NO PB', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_notrans', 'label' => 'NO TRANS', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_tgltrans', 'label' => 'TGL TRANS', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_recid_h', 'label' => 'RECID H', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_recid_d', 'label' => 'RECID D', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_kdmember', 'label' => 'MEMBER', 'align' => 'center', 'format' => 'text'],
        ['key' => 'obi_prdcd', 'label' => 'PLU', 'align' => 'center', 'format' => 'text'],
        ['key' => 'prd_deskripsipanjang', 'label' => 'DESKRIPSI', 'align' => 'left', 'format' => 'text'],
        ['key' => 'obi_qtyorder', 'label' => 'QTY ORD', 'align' => 'right', 'format' => 'number'],
        ['key' => 'obi_qtyrealisasi', 'label' => 'QTY REAL', 'align' => 'right', 'format' => 'number'],
        ['key' => 'obi_qtyintransit', 'label' => 'QTY INTRANSIT', 'align' => 'right', 'format' => 'number'],
        ['key' => 'st_saldoakhir', 'label' => 'STOCK LPP', 'align' => 'right', 'format' => 'number'],
        ['key' => 'pobi_nocontainer', 'label' => 'NO CONTAINER', 'align' => 'center', 'format' => 'text'],
        ['key' => 'pobi_qty', 'label' => 'QTY PACK', 'align' => 'right', 'format' => 'number'],
    ];

    return [
        'cashback' => [
            'title' => 'DETAIL CEK CASHBACK (LAP 310 VS LAP CASHBACK/EVENT)',
            'detail_sql' => "
                SELECT DISTINCT
                    ac.tgl_trans::text AS tgl_trans,
                    COALESCE(ac.smph_cashback, 0) AS smph_cashback,
                    COALESCE(ab.strp_cashback, 0) AS strp_cashback,
                    (COALESCE(ac.smph_cashback, 0) - COALESCE(ab.strp_cashback, 0)) AS jml_selisih,
                    CASE 
                        WHEN COALESCE(ac.smph_cashback, 0) BETWEEN (COALESCE(ab.strp_cashback, 0) - 100) AND (COALESCE(ab.strp_cashback, 0) + 100) 
                        THEN 'COCOK' 
                        ELSE 'SELISIH' 
                    END AS status_cb
                FROM (
                    SELECT tgl_trans::date AS tgl_trans, SUM(smph_cashback) AS smph_cashback
                    FROM (
                        SELECT TO_CHAR(tgl_trans::date, 'yyyy-mm-dd') AS tgl_trans, SUM(cashback) AS smph_cashback
                        FROM m_promosi_h
                        WHERE date_trunc('day', tgl_trans) >= $1::date
                          AND date_trunc('day', tgl_trans) <= $2::date
                        GROUP BY tgl_trans
                    ) AS finalq
                    GROUP BY tgl_trans
                ) AS ac
                LEFT JOIN (
                    SELECT trp_transactiondate::date AS trp_transactiondate, SUM(trp_cashback) AS strp_cashback
                    FROM tbtr_transaksi_promosi
                    WHERE date_trunc('day', trp_transactiondate) >= $1::date
                      AND date_trunc('day', trp_transactiondate) <= $2::date
                    GROUP BY trp_transactiondate
                ) AS ab
                ON ac.tgl_trans = ab.trp_transactiondate
                ORDER BY
                    status_cb DESC,
                    tgl_trans ASC
            ",
            'detail_params' => [$ms, $me],
            'columns' => [
                ['key' => 'tgl_trans', 'label' => 'TGL TRANS', 'align' => 'center', 'format' => 'text'],
                ['key' => 'smph_cashback', 'label' => 'SMPH CASHBACK (LAP 310)', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'strp_cashback', 'label' => 'STRP CASHBACK (LAP CB/EVENT)', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'jml_selisih', 'label' => 'JML SELISIH', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'status_cb', 'label' => 'STATUS', 'align' => 'center', 'format' => 'cb_badge'],
            ],
        ],

        'baseprice' => [
            'title' => 'DETAIL BASEPRICE 0 / NULL',
            'detail_sql' => "
                SELECT
                    trjd_cus_kodemember,
                    TO_CHAR(trjd_transactiondate, 'YYYY-MM-DD HH24:MI:SS') AS trjd_transactiondate,
                    trjd_transactionno,
                    trjd_prdcd,
                    COALESCE(prd_deskripsipanjang, '-') AS prd_deskripsipanjang,
                    ROUND(COALESCE(trjd_baseprice, 0)) AS baseprice,
                    ROUND(COALESCE(prd_avgcost, 0)) AS acost,
                    ROUND(COALESCE(trjd_unitprice, 0)) AS unit_price,
                    ROUND(COALESCE(trjd_quantity, 0)) AS qty
                FROM tbtr_jualdetail
                LEFT JOIN (
                    SELECT prd_prdcd, prd_deskripsipanjang, prd_avgcost
                    FROM tbmaster_prodmast
                ) AS prod ON prd_prdcd = trjd_prdcd
                WHERE trjd_create_dt >= $1::date
                  AND trjd_create_dt < $2::date
                  AND COALESCE(trjd_baseprice, 0) = 0
                ORDER BY trjd_transactiondate DESC, trjd_transactionno ASC
                LIMIT 500
            ",
            'detail_params' => [$ms, $nms],
            'columns' => [
                ['key' => 'trjd_cus_kodemember', 'label' => 'KD MEMBER', 'align' => 'center', 'format' => 'text'],
                ['key' => 'trjd_transactiondate', 'label' => 'TGL TRANSAKSI', 'align' => 'center', 'format' => 'text'],
                ['key' => 'trjd_transactionno', 'label' => 'NO STRUK', 'align' => 'center', 'format' => 'text'],
                ['key' => 'trjd_prdcd', 'label' => 'PLU', 'align' => 'center', 'format' => 'text'],
                ['key' => 'prd_deskripsipanjang', 'label' => 'DESKRIPSI', 'align' => 'left', 'format' => 'text'],
                ['key' => 'baseprice', 'label' => 'BASEPRICE', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'acost', 'label' => 'ACOST', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'unit_price', 'label' => 'UNIT PRICE', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'qty', 'label' => 'QTY', 'align' => 'right', 'format' => 'number'],
            ],
        ],

        'status_z' => [
            'title' => 'DETAIL STATUS Z KOSONG (FLAGDISC1 & FLAGDISC2 NULL)',
            'detail_sql' => "
                SELECT
                    mstd_nodoc,
                    TO_CHAR(mstd_tgldoc, 'YYYY-MM-DD') AS mstd_tgldoc,
                    TO_CHAR(mstd_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS mstd_create_dt,
                    mstd_prdcd,
                    mstd_qty,
                    mstd_gross,
                    COALESCE(mstd_flagdisc1, 'NULL') AS mstd_flagdisc1,
                    COALESCE(mstd_flagdisc2, 'NULL') AS mstd_flagdisc2,
                    COALESCE(mstd_recordid, 'NULL') AS mstd_recordid
                FROM tbtr_mstran_d
                WHERE to_char(mstd_create_dt, 'YYYYMM') = $1
                  AND mstd_typetrn = 'Z'
                  AND mstd_flagdisc1 IS NULL
                  AND mstd_flagdisc2 IS NULL
                ORDER BY mstd_create_dt DESC, mstd_nodoc ASC
                LIMIT 500
            ",
            'detail_params' => [$yyyymm],
            'columns' => [
                ['key' => 'mstd_nodoc', 'label' => 'NO DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_tgldoc', 'label' => 'TGL DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_create_dt', 'label' => 'CREATE DT', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_prdcd', 'label' => 'PLU', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_qty', 'label' => 'QTY', 'align' => 'right', 'format' => 'number'],
                ['key' => 'mstd_gross', 'label' => 'GROSS', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'mstd_flagdisc1', 'label' => 'FLAGDISC1', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_flagdisc2', 'label' => 'FLAGDISC2', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_recordid', 'label' => 'RECID', 'align' => 'center', 'format' => 'text'],
            ],
        ],

        'recordid2' => [
            'title' => 'DETAIL RECORDID = 2 (PENERIMAAN / PENGELUARAN MENGGANTUNG)',
            'detail_sql' => "
                SELECT
                    mstd_typetrn,
                    mstd_nodoc,
                    TO_CHAR(mstd_tgldoc, 'YYYY-MM-DD') AS mstd_tgldoc,
                    TO_CHAR(mstd_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS mstd_create_dt,
                    COALESCE(mstd_nopo, '-') AS mstd_nopo,
                    mstd_prdcd,
                    mstd_qty,
                    mstd_gross,
                    mstd_recordid,
                    COALESCE(mstd_create_by, '-') AS mstd_create_by
                FROM tbtr_mstran_d
                WHERE to_char(mstd_create_dt, 'mmyy') = $1
                  AND mstd_recordid = '2'
                ORDER BY mstd_create_dt DESC, mstd_nodoc ASC
                LIMIT 500
            ",
            'detail_params' => [$mmyy],
            'columns' => [
                ['key' => 'mstd_typetrn', 'label' => 'TYPE', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_nodoc', 'label' => 'NO DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_tgldoc', 'label' => 'TGL DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_create_dt', 'label' => 'CREATE DT', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_nopo', 'label' => 'NO PO', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_prdcd', 'label' => 'PLU', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_qty', 'label' => 'QTY', 'align' => 'right', 'format' => 'number'],
                ['key' => 'mstd_gross', 'label' => 'GROSS', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'mstd_recordid', 'label' => 'RECID', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_create_by', 'label' => 'USER', 'align' => 'center', 'format' => 'text'],
            ],
        ],

        'bpb_double_po' => [
            'title' => 'DETAIL BPB DOUBLE PO',
            'count_sql' => "
                SELECT COUNT(*) AS total FROM (
                    SELECT mstd_nodoc
                    FROM (
                        SELECT mstd_nodoc, mstd_nopo
                        FROM tbtr_mstran_d
                        WHERE mstd_typetrn = 'B'
                          AND mstd_tgldoc >= $1::date
                          AND mstd_tgldoc < $2::date
                          AND COALESCE(mstd_recordid, '2') <> '1'
                        GROUP BY mstd_nodoc, mstd_nopo
                    ) aa
                    GROUP BY mstd_nodoc
                    HAVING COUNT(*) > 1
                ) x
            ",
            'count_params' => [$ms, $nms],
            'detail_sql' => "
                SELECT
                    mstd_nodoc,
                    COUNT(*) AS total,
                    STRING_AGG(COALESCE(mstd_nopo, 'NULL'), ', ' ORDER BY COALESCE(mstd_nopo, 'NULL')) AS list_nopo,
                    TO_CHAR(MIN(tgldoc), 'YYYY-MM-DD') AS mstd_tgldoc,
                    TO_CHAR(MIN(create_dt), 'YYYY-MM-DD HH24:MI:SS') AS mstd_create_dt
                FROM (
                    SELECT
                        mstd_nodoc,
                        mstd_nopo,
                        MIN(mstd_tgldoc) AS tgldoc,
                        MIN(mstd_create_dt) AS create_dt
                    FROM tbtr_mstran_d
                    WHERE mstd_typetrn = 'B'
                      AND mstd_tgldoc >= $1::date
                      AND mstd_tgldoc < $2::date
                      AND COALESCE(mstd_recordid, '2') <> '1'
                    GROUP BY mstd_nodoc, mstd_nopo
                ) aa
                GROUP BY mstd_nodoc
                HAVING COUNT(*) > 1
                ORDER BY mstd_nodoc ASC
            ",
            'detail_params' => [$ms, $nms],
            'columns' => [
                ['key' => 'mstd_nodoc', 'label' => 'NO BPB (MSTD_NODOC)', 'align' => 'center', 'format' => 'text'],
                ['key' => 'total', 'label' => 'JML PO', 'align' => 'right', 'format' => 'number'],
                ['key' => 'list_nopo', 'label' => 'DAFTAR NO PO', 'align' => 'left', 'format' => 'text'],
                ['key' => 'mstd_tgldoc', 'label' => 'TGL DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_create_dt', 'label' => 'CREATE DT', 'align' => 'center', 'format' => 'text'],
            ],
        ],

        'po_double_bpb' => [
            'title' => 'DETAIL PO DOUBLE BPB',
            'count_sql' => "
                SELECT COUNT(*) AS total FROM (
                    SELECT mstd_nopo
                    FROM (
                        SELECT mstd_nodoc, mstd_nopo
                        FROM tbtr_mstran_d
                        WHERE mstd_typetrn = 'B'
                          AND mstd_tgldoc >= $1::date
                          AND mstd_tgldoc < $2::date
                          AND COALESCE(mstd_recordid, '2') <> '1'
                        GROUP BY mstd_nodoc, mstd_nopo
                    ) aa
                    GROUP BY mstd_nopo
                    HAVING COUNT(*) > 1
                ) x
            ",
            'count_params' => [$ms, $nms],
            'detail_sql' => "
                SELECT
                    COALESCE(mstd_nopo, 'NULL') AS mstd_nopo,
                    COUNT(*) AS total,
                    STRING_AGG(COALESCE(mstd_nodoc, 'NULL'), ', ' ORDER BY COALESCE(mstd_nodoc, 'NULL')) AS list_nodoc,
                    TO_CHAR(MIN(tgldoc), 'YYYY-MM-DD') AS mstd_tgldoc,
                    TO_CHAR(MIN(create_dt), 'YYYY-MM-DD HH24:MI:SS') AS mstd_create_dt
                FROM (
                    SELECT
                        mstd_nodoc,
                        mstd_nopo,
                        MIN(mstd_tgldoc) AS tgldoc,
                        MIN(mstd_create_dt) AS create_dt
                    FROM tbtr_mstran_d
                    WHERE mstd_typetrn = 'B'
                      AND mstd_tgldoc >= $1::date
                      AND mstd_tgldoc < $2::date
                      AND COALESCE(mstd_recordid, '2') <> '1'
                    GROUP BY mstd_nodoc, mstd_nopo
                ) aa
                GROUP BY mstd_nopo
                HAVING COUNT(*) > 1
                ORDER BY mstd_nopo ASC
            ",
            'detail_params' => [$ms, $nms],
            'columns' => [
                ['key' => 'mstd_nopo', 'label' => 'NO PO (MSTD_NOPO)', 'align' => 'center', 'format' => 'text'],
                ['key' => 'total', 'label' => 'JML BPB', 'align' => 'right', 'format' => 'number'],
                ['key' => 'list_nodoc', 'label' => 'DAFTAR NO BPB', 'align' => 'left', 'format' => 'text'],
                ['key' => 'mstd_tgldoc', 'label' => 'TGL DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_create_dt', 'label' => 'CREATE DT', 'align' => 'center', 'format' => 'text'],
            ],
        ],

        'msth_no_mstd' => [
            'title' => 'DETAIL MSTH ADA - MSTD TIDAK ADA',
            'count_sql' => "
                SELECT COUNT(*) AS total
                FROM tbtr_mstran_h h
                WHERE h.msth_tgldoc >= $1::date
                  AND h.msth_tgldoc < $2::date
                  AND COALESCE(h.msth_recordid, '2') <> '1'
                  AND NOT EXISTS (
                      SELECT 1 FROM tbtr_mstran_d d
                      WHERE d.mstd_tgldoc >= $1::date
                        AND d.mstd_nodoc = h.msth_nodoc
                  )
            ",
            'count_params' => [$ms, $nms],
            'detail_sql' => "
                SELECT
                    h.msth_typetrn,
                    h.msth_nodoc,
                    TO_CHAR(h.msth_tgldoc, 'YYYY-MM-DD') AS msth_tgldoc,
                    COALESCE(h.msth_nopo, '-') AS msth_nopo,
                    COALESCE(h.msth_kodesupplier, '-') AS msth_kodesupplier,
                    COALESCE(h.msth_recordid, 'NULL') AS msth_recordid,
                    COALESCE(h.msth_create_by, '-') AS msth_create_by,
                    TO_CHAR(h.msth_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS msth_create_dt
                FROM tbtr_mstran_h h
                WHERE h.msth_tgldoc >= $1::date
                  AND h.msth_tgldoc < $2::date
                  AND COALESCE(h.msth_recordid, '2') <> '1'
                  AND NOT EXISTS (
                      SELECT 1 FROM tbtr_mstran_d d
                      WHERE d.mstd_tgldoc >= $1::date
                        AND d.mstd_nodoc = h.msth_nodoc
                  )
                ORDER BY h.msth_nodoc ASC
                LIMIT 500
            ",
            'detail_params' => [$ms, $nms],
            'columns' => [
                ['key' => 'msth_typetrn', 'label' => 'TYPE', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_nodoc', 'label' => 'NO DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_tgldoc', 'label' => 'TGL DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_nopo', 'label' => 'NO PO', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_kodesupplier', 'label' => 'SUPPLIER', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_recordid', 'label' => 'RECID', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_create_by', 'label' => 'USER', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_create_dt', 'label' => 'CREATE DT', 'align' => 'center', 'format' => 'text'],
            ],
        ],

        'mstd_no_msth' => [
            'title' => 'DETAIL MSTD ADA - MSTH TIDAK ADA',
            'count_sql' => "
                SELECT COUNT(*) AS total
                FROM tbtr_mstran_d d
                WHERE d.mstd_tgldoc >= $1::date
                  AND d.mstd_tgldoc < $2::date
                  AND COALESCE(d.mstd_recordid, '2') <> '1'
                  AND NOT EXISTS (
                      SELECT 1 FROM tbtr_mstran_h h
                      WHERE h.msth_tgldoc >= $1::date
                        AND h.msth_nodoc = d.mstd_nodoc
                  )
            ",
            'count_params' => [$ms, $nms],
            'detail_sql' => "
                SELECT
                    d.mstd_typetrn,
                    d.mstd_nodoc,
                    TO_CHAR(d.mstd_tgldoc, 'YYYY-MM-DD') AS mstd_tgldoc,
                    COALESCE(d.mstd_nopo, '-') AS mstd_nopo,
                    d.mstd_prdcd,
                    d.mstd_qty,
                    COALESCE(d.mstd_recordid, 'NULL') AS mstd_recordid,
                    COALESCE(d.mstd_create_by, '-') AS mstd_create_by,
                    TO_CHAR(d.mstd_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS mstd_create_dt
                FROM tbtr_mstran_d d
                WHERE d.mstd_tgldoc >= $1::date
                  AND d.mstd_tgldoc < $2::date
                  AND COALESCE(d.mstd_recordid, '2') <> '1'
                  AND NOT EXISTS (
                      SELECT 1 FROM tbtr_mstran_h h
                      WHERE h.msth_tgldoc >= $1::date
                        AND h.msth_nodoc = d.mstd_nodoc
                  )
                ORDER BY d.mstd_nodoc ASC
                LIMIT 500
            ",
            'detail_params' => [$ms, $nms],
            'columns' => [
                ['key' => 'mstd_typetrn', 'label' => 'TYPE', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_nodoc', 'label' => 'NO DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_tgldoc', 'label' => 'TGL DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_nopo', 'label' => 'NO PO', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_prdcd', 'label' => 'PLU', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_qty', 'label' => 'QTY', 'align' => 'right', 'format' => 'number'],
                ['key' => 'mstd_recordid', 'label' => 'RECID', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_create_by', 'label' => 'USER', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_create_dt', 'label' => 'CREATE DT', 'align' => 'center', 'format' => 'text'],
            ],
        ],

        'msth_tgl_diff' => [
            'title' => 'DETAIL MSTH TGLDOC VS CREATE DT BERBEDA',
            'count_sql' => "
                SELECT COUNT(*) AS total
                FROM tbtr_mstran_h
                WHERE msth_tgldoc >= $1::date
                  AND msth_tgldoc < $2::date
                  AND COALESCE(msth_recordid, '2') <> '1'
                  AND TO_CHAR(msth_tgldoc, 'DD-MM-YYYY') <> TO_CHAR(msth_create_dt, 'DD-MM-YYYY')
            ",
            'count_params' => [$ms, $nms],
            'detail_sql' => "
                SELECT
                    msth_typetrn,
                    msth_nodoc,
                    TO_CHAR(msth_tgldoc, 'YYYY-MM-DD HH24:MI:SS') AS msth_tgldoc,
                    TO_CHAR(msth_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS msth_create_dt,
                    COALESCE(msth_recordid, 'NULL') AS msth_recordid,
                    COALESCE(msth_create_by, '-') AS msth_create_by
                FROM tbtr_mstran_h
                WHERE msth_tgldoc >= $1::date
                  AND msth_tgldoc < $2::date
                  AND COALESCE(msth_recordid, '2') <> '1'
                  AND TO_CHAR(msth_tgldoc, 'DD-MM-YYYY') <> TO_CHAR(msth_create_dt, 'DD-MM-YYYY')
                ORDER BY msth_tgldoc DESC, msth_nodoc ASC
                LIMIT 500
            ",
            'detail_params' => [$ms, $nms],
            'columns' => [
                ['key' => 'msth_typetrn', 'label' => 'TYPE', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_nodoc', 'label' => 'NO DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_tgldoc', 'label' => 'MSTH TGLDOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_create_dt', 'label' => 'MSTH CREATE DT', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_recordid', 'label' => 'RECID', 'align' => 'center', 'format' => 'text'],
                ['key' => 'msth_create_by', 'label' => 'USER', 'align' => 'center', 'format' => 'text'],
            ],
        ],

        'mstd_tgl_diff' => [
            'title' => 'DETAIL MSTD TGLDOC VS CREATE DT BERBEDA',
            'count_sql' => "
                SELECT COUNT(*) AS total
                FROM tbtr_mstran_d
                WHERE mstd_tgldoc >= $1::date
                  AND mstd_tgldoc < $2::date
                  AND COALESCE(mstd_recordid, '2') <> '1'
                  AND TO_CHAR(mstd_tgldoc, 'DD-MM-YYYY') <> TO_CHAR(mstd_create_dt, 'DD-MM-YYYY')
            ",
            'count_params' => [$ms, $nms],
            'detail_sql' => "
                SELECT
                    mstd_typetrn,
                    mstd_nodoc,
                    mstd_prdcd,
                    TO_CHAR(mstd_tgldoc, 'YYYY-MM-DD HH24:MI:SS') AS mstd_tgldoc,
                    TO_CHAR(mstd_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS mstd_create_dt,
                    COALESCE(mstd_recordid, 'NULL') AS mstd_recordid,
                    COALESCE(mstd_create_by, '-') AS mstd_create_by
                FROM tbtr_mstran_d
                WHERE mstd_tgldoc >= $1::date
                  AND mstd_tgldoc < $2::date
                  AND COALESCE(mstd_recordid, '2') <> '1'
                  AND TO_CHAR(mstd_tgldoc, 'DD-MM-YYYY') <> TO_CHAR(mstd_create_dt, 'DD-MM-YYYY')
                ORDER BY mstd_tgldoc DESC, mstd_nodoc ASC
                LIMIT 500
            ",
            'detail_params' => [$ms, $nms],
            'columns' => [
                ['key' => 'mstd_typetrn', 'label' => 'TYPE', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_nodoc', 'label' => 'NO DOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_prdcd', 'label' => 'PLU', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_tgldoc', 'label' => 'MSTD TGLDOC', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_create_dt', 'label' => 'MSTD CREATE DT', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_recordid', 'label' => 'RECID', 'align' => 'center', 'format' => 'text'],
                ['key' => 'mstd_create_by', 'label' => 'USER', 'align' => 'center', 'format' => 'text'],
            ],
        ],

        'member_double' => [
            'title' => 'DETAIL MEMBER DOUBLE (TBMASTER_CUSTOMER)',
            'count_sql' => "
                SELECT COUNT(*) AS total FROM (
                    SELECT CUS_KODEMEMBER
                    FROM TBMASTER_CUSTOMER
                    WHERE cus_kodeigr = $1
                    GROUP BY CUS_KODEMEMBER
                    HAVING COUNT(*) > 1
                ) x
            ",
            'count_params' => [$igr],
            'detail_sql' => "
                SELECT
                    CUS_KODEMEMBER AS cus_kodemember,
                    STRING_AGG(DISTINCT COALESCE(CUS_NAMAMEMBER, '-'), ' | ') AS nama_member,
                    COUNT(*) AS total
                FROM TBMASTER_CUSTOMER
                WHERE cus_kodeigr = $1
                GROUP BY CUS_KODEMEMBER
                HAVING COUNT(*) > 1
                ORDER BY total DESC, CUS_KODEMEMBER ASC
            ",
            'detail_params' => [$igr],
            'columns' => [
                ['key' => 'cus_kodemember', 'label' => 'KODE MEMBER', 'align' => 'center', 'format' => 'text'],
                ['key' => 'nama_member', 'label' => 'NAMA MEMBER', 'align' => 'left', 'format' => 'text'],
                ['key' => 'total', 'label' => 'JUMLAH DUPLIKAT', 'align' => 'right', 'format' => 'number'],
            ],
        ],

        'member_double_sales' => [
            'title' => 'DETAIL MEMBER DOUBLE ADA SALES',
            'count_sql' => "
                SELECT COUNT(*) AS total
                FROM (
                    SELECT CUS_KODEMEMBER AS kd_mem, COUNT(*) AS jum
                    FROM TBMASTER_CUSTOMER
                    GROUP BY CUS_KODEMEMBER
                    HAVING COUNT(*) > 1
                ) AS cus
                INNER JOIN (
                    SELECT TRJD_CUS_KODEMEMBER AS memb, SUM(TRJD_NOMINALAMT) AS sales
                    FROM TBTR_JUALDETAIL
                    WHERE DATE(TRJD_TRANSACTIONDATE) >= $1::date
                      AND DATE(TRJD_TRANSACTIONDATE) <= $2::date
                    GROUP BY TRJD_CUS_KODEMEMBER
                ) AS trjd ON cus.kd_mem = trjd.memb
            ",
            'count_params' => [$ms, $me],
            'detail_sql' => "
                SELECT
                    cus.kd_mem,
                    cus.jum,
                    COALESCE(trjd.sales, 0) AS sales
                FROM (
                    SELECT CUS_KODEMEMBER AS kd_mem, COUNT(*) AS jum
                    FROM TBMASTER_CUSTOMER
                    GROUP BY CUS_KODEMEMBER
                    HAVING COUNT(*) > 1
                ) AS cus
                INNER JOIN (
                    SELECT TRJD_CUS_KODEMEMBER AS memb, SUM(TRJD_NOMINALAMT) AS sales
                    FROM TBTR_JUALDETAIL
                    WHERE DATE(TRJD_TRANSACTIONDATE) >= $1::date
                      AND DATE(TRJD_TRANSACTIONDATE) <= $2::date
                    GROUP BY TRJD_CUS_KODEMEMBER
                ) AS trjd ON cus.kd_mem = trjd.memb
                ORDER BY sales DESC
            ",
            'detail_params' => [$ms, $me],
            'columns' => [
                ['key' => 'kd_mem', 'label' => 'KODE MEMBER', 'align' => 'center', 'format' => 'text'],
                ['key' => 'jum', 'label' => 'JML RECORD CUSTOMER', 'align' => 'right', 'format' => 'number'],
                ['key' => 'sales', 'label' => 'TOTAL SALES', 'align' => 'right', 'format' => 'currency'],
            ],
        ],

        'struk_beda_member' => [
            'title' => 'DETAIL 1 NO STRUK BEDA MEMBER',
            'count_sql' => "
                SELECT COUNT(*) AS total FROM (
                    SELECT TGL, KASIR, STATION, NO_TRN
                    FROM (
                        SELECT DISTINCT
                            DATE(TRJD_TRANSACTIONDATE) AS TGL,
                            TRJD_CREATE_BY AS KASIR,
                            TRJD_CASHIERSTATION AS STATION,
                            TRJD_TRANSACTIONNO AS NO_TRN,
                            TRJD_CUS_KODEMEMBER AS KD_MEMBER
                        FROM TBTR_JUALDETAIL
                        WHERE TRJD_RECORDID IS NULL
                          AND TRJD_TRANSACTIONTYPE = 'S'
                          AND DATE(TRJD_TRANSACTIONDATE) BETWEEN $1::date AND $2::date
                    ) AS trjd
                    GROUP BY TGL, KASIR, STATION, NO_TRN
                    HAVING COUNT(*) > 1
                ) x
            ",
            'count_params' => [$ms, $me],
            'detail_sql' => "
                SELECT
                    TO_CHAR(TGL, 'YYYY-MM-DD') AS tgl,
                    KASIR AS kasir,
                    STATION AS station,
                    NO_TRN AS no_trn,
                    COUNT(*) AS total,
                    STRING_AGG(COALESCE(KD_MEMBER, 'NULL'), ', ' ORDER BY COALESCE(KD_MEMBER, 'NULL')) AS list_member
                FROM (
                    SELECT DISTINCT
                        DATE(TRJD_TRANSACTIONDATE) AS TGL,
                        TRJD_CREATE_BY AS KASIR,
                        TRJD_CASHIERSTATION AS STATION,
                        TRJD_TRANSACTIONNO AS NO_TRN,
                        TRJD_CUS_KODEMEMBER AS KD_MEMBER
                    FROM TBTR_JUALDETAIL
                    WHERE TRJD_RECORDID IS NULL
                      AND TRJD_TRANSACTIONTYPE = 'S'
                      AND DATE(TRJD_TRANSACTIONDATE) BETWEEN $1::date AND $2::date
                ) AS trjd
                GROUP BY TGL, KASIR, STATION, NO_TRN
                HAVING COUNT(*) > 1
                ORDER BY TGL DESC, STATION ASC, NO_TRN ASC
            ",
            'detail_params' => [$ms, $me],
            'columns' => [
                ['key' => 'tgl', 'label' => 'TGL', 'align' => 'center', 'format' => 'text'],
                ['key' => 'kasir', 'label' => 'KASIR', 'align' => 'center', 'format' => 'text'],
                ['key' => 'station', 'label' => 'STATION', 'align' => 'center', 'format' => 'text'],
                ['key' => 'no_trn', 'label' => 'NO STRUK', 'align' => 'center', 'format' => 'text'],
                ['key' => 'total', 'label' => 'JML MEMBER', 'align' => 'right', 'format' => 'number'],
                ['key' => 'list_member', 'label' => 'DAFTAR KODE MEMBER', 'align' => 'left', 'format' => 'text'],
            ],
        ],

        'fmflcs' => [
            'title' => 'DETAIL TBMASTER_PERUSAHAAN (PERIODE & FMFLCS)',
            'detail_sql' => "
                SELECT
                    PRS_KODEIGR AS prs_kodeigr,
                    TO_CHAR(PRS_PERIODETERAKHIR, 'YYYY-MM-DD HH24:MI:SS') AS prs_periodeterakhir,
                    PRS_BULANBERJALAN AS prs_bulanberjalan,
                    PRS_TAHUNBERJALAN AS prs_tahunberjalan,
                    COALESCE(NULLIF(TRIM(PRS_FMFLCS), ''), 'NULL / KOSONG') AS prs_fmflcs,
                    PRS_NILAIPPN AS prs_nilaippn
                FROM TBMASTER_PERUSAHAAN
            ",
            'detail_params' => [],
            'columns' => [
                ['key' => 'prs_kodeigr', 'label' => 'KODE IGR', 'align' => 'center', 'format' => 'text'],
                ['key' => 'prs_periodeterakhir', 'label' => 'PERIODE TERAKHIR', 'align' => 'center', 'format' => 'text'],
                ['key' => 'prs_bulanberjalan', 'label' => 'BULAN BERJALAN', 'align' => 'center', 'format' => 'text'],
                ['key' => 'prs_tahunberjalan', 'label' => 'TAHUN BERJALAN', 'align' => 'center', 'format' => 'text'],
                ['key' => 'prs_fmflcs', 'label' => 'PRS_FMFLCS', 'align' => 'center', 'format' => 'text'],
                ['key' => 'prs_nilaippn', 'label' => 'NILAI PPN', 'align' => 'right', 'format' => 'number'],
            ],
        ],

        'intransit' => [
            'title' => 'DETAIL INTRANSIT ≠ 0 (60 HARI TERAKHIR)',
            'detail_sql' => $buildIntransitDetailSql(),
            'detail_by_pb_sql' => $buildIntransitDetailSql("AND COALESCE(h.OBI_NOPB, '-') = $1", ''),
            'detail_params' => [],
            'columns' => $intransitColumns,
            'summary_sql' => $buildIntransitSummarySql(),
            'summary_params' => [],
            'summary_columns' => $intransitSummaryColumns,
        ],

        'intransit_beres' => [
            'title' => 'DETAIL INTRANSIT ≠ 0 + RECID BERES (6, B, B1..B5)',
            'detail_sql' => $buildIntransitDetailSql("AND h.OBI_RECID IN ('6', 'B', 'B1', 'B2', 'B3', 'B4', 'B5')"),
            'detail_by_pb_sql' => $buildIntransitDetailSql("AND h.OBI_RECID IN ('6', 'B', 'B1', 'B2', 'B3', 'B4', 'B5') AND COALESCE(h.OBI_NOPB, '-') = $1", ''),
            'detail_params' => [],
            'columns' => $intransitColumns,
            'summary_sql' => $buildIntransitSummarySql("AND h.OBI_RECID IN ('6', 'B', 'B1', 'B2', 'B3', 'B4', 'B5')"),
            'summary_params' => [],
            'summary_columns' => $intransitSummaryColumns,
        ],
    ];
}
