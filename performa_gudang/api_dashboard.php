<?php
require_once '../connection/index.php';
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Jakarta');

$tanggal1 = $_GET['tanggal1'] ?? date('Y-m-d');
$tanggal2 = $_GET['tanggal2'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal1)) $tanggal1 = date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal2)) $tanggal2 = date('Y-m-d');
if ($tanggal1 > $tanggal2) {
    $tmp = $tanggal1;
    $tanggal1 = $tanggal2;
    $tanggal2 = $tmp;
}

$nocache = ($_GET['nocache'] ?? '0') === '1';

function pgFetchAll($res) {
    $rows = [];
    if ($res) {
        while ($r = pg_fetch_assoc($res)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

/* ── FILE CACHE ── */
$cacheDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'spi2pbdg_performa_gudang_v2';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0777, true);
$todayStr = date('Y-m-d');
$isHistorical = ($tanggal2 < $todayStr);
$cacheTtl = $isHistorical ? 600 : 30;
$cacheFile = $cacheDir . DIRECTORY_SEPARATOR . "dash_{$tanggal1}_{$tanggal2}.json";

if (!$nocache && is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
    $raw = @file_get_contents($cacheFile);
    if ($raw !== false) {
        $dec = json_decode($raw, true);
        if (is_array($dec) && !empty($dec['ok'])) {
            $dec['cached'] = true;
            $dec['updated_at'] = date('H:i:s');
            echo json_encode($dec);
            exit;
        }
    }
}

/* ══════════════════════════════════════════════════════════════════
   1. PIPELINE & OPERATIONAL SUMMARY (SESUAI PERIODE FILTER TANGGAL)
   ══════════════════════════════════════════════════════════════════ */
$sqlSummary = "
    WITH h_periode AS (
        SELECT
            h.obi_nopb,
            h.obi_tgltrans,
            h.obi_notrans,
            h.obi_recid,
            h.obi_sendpick,
            h.obi_selesaipick,
            h.obi_tglpb,
            CASE WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'amb' ELSE 'cod' END AS jns,
            EXISTS (
                SELECT 1 FROM tbtr_obi_d d
                WHERE d.obi_tgltrans = h.obi_tgltrans
                  AND d.obi_notrans = h.obi_notrans
                  AND d.obi_picker IS NOT NULL AND d.obi_picker <> ''
            ) AS has_picker
        FROM tbtr_obi_h h
        WHERE h.obi_tgltrans >= ($1::date - INTERVAL '30 days')
          AND h.obi_tgltrans < ($2::date + INTERVAL '2 days')
          AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
          AND (
              (h.obi_sendpick >= $1::timestamp AND h.obi_sendpick < ($2::date + INTERVAL '1 day'))
              OR (h.obi_selesaipick >= $1::timestamp AND h.obi_selesaipick < ($2::date + INTERVAL '1 day'))
              OR (h.obi_sendpick IS NULL AND COALESCE(h.obi_tglpb, h.obi_tgltrans) >= $1::timestamp AND COALESCE(h.obi_tglpb, h.obi_tgltrans) < ($2::date + INTERVAL '1 day'))
          )
    )
    SELECT
        -- Send HH
        COUNT(*) FILTER (WHERE obi_sendpick >= $1::timestamp AND obi_sendpick < ($2::date + INTERVAL '1 day'))::int AS scan_hh_all,
        COUNT(*) FILTER (WHERE obi_sendpick >= $1::timestamp AND obi_sendpick < ($2::date + INTERVAL '1 day') AND jns = 'amb')::int AS scan_hh_amb,
        COUNT(*) FILTER (WHERE obi_sendpick >= $1::timestamp AND obi_sendpick < ($2::date + INTERVAL '1 day') AND jns = 'cod')::int AS scan_hh_cod,

        -- Siap Picking (recid 1 belum ada picker)
        COUNT(*) FILTER (WHERE obi_sendpick >= $1::timestamp AND obi_sendpick < ($2::date + INTERVAL '1 day') AND obi_recid = '1' AND NOT has_picker)::int AS siap_hh_all,
        COUNT(*) FILTER (WHERE obi_sendpick >= $1::timestamp AND obi_sendpick < ($2::date + INTERVAL '1 day') AND obi_recid = '1' AND NOT has_picker AND jns = 'amb')::int AS siap_hh_amb,
        COUNT(*) FILTER (WHERE obi_sendpick >= $1::timestamp AND obi_sendpick < ($2::date + INTERVAL '1 day') AND obi_recid = '1' AND NOT has_picker AND jns = 'cod')::int AS siap_hh_cod,

        -- Sedang Picking (recid 1 sudah ada picker)
        COUNT(*) FILTER (WHERE obi_sendpick >= $1::timestamp AND obi_sendpick < ($2::date + INTERVAL '1 day') AND obi_recid = '1' AND has_picker)::int AS sedang_all,
        COUNT(*) FILTER (WHERE obi_sendpick >= $1::timestamp AND obi_sendpick < ($2::date + INTERVAL '1 day') AND obi_recid = '1' AND has_picker AND jns = 'amb')::int AS sedang_amb,
        COUNT(*) FILTER (WHERE obi_sendpick >= $1::timestamp AND obi_sendpick < ($2::date + INTERVAL '1 day') AND obi_recid = '1' AND has_picker AND jns = 'cod')::int AS sedang_cod,

        -- Selesai Picking (recid 2..7)
        COUNT(*) FILTER (WHERE obi_selesaipick >= $1::timestamp AND obi_selesaipick < ($2::date + INTERVAL '1 day') AND obi_recid IN ('2','3','4','5','6','7'))::int AS selesai_all,
        COUNT(*) FILTER (WHERE obi_selesaipick >= $1::timestamp AND obi_selesaipick < ($2::date + INTERVAL '1 day') AND obi_recid IN ('2','3','4','5','6','7') AND jns = 'amb')::int AS selesai_amb,
        COUNT(*) FILTER (WHERE obi_selesaipick >= $1::timestamp AND obi_selesaipick < ($2::date + INTERVAL '1 day') AND obi_recid IN ('2','3','4','5','6','7') AND jns = 'cod')::int AS selesai_cod,

        -- Pipeline Stages
        COUNT(*) FILTER (WHERE obi_recid IS NULL AND jns = 'amb')::int AS st_null_amb,
        COUNT(*) FILTER (WHERE obi_recid IS NULL AND jns = 'cod')::int AS st_null_cod,
        COUNT(*) FILTER (WHERE obi_recid = '1' AND jns = 'amb')::int AS st_1_amb,
        COUNT(*) FILTER (WHERE obi_recid = '1' AND jns = 'cod')::int AS st_1_cod,
        COUNT(*) FILTER (WHERE obi_recid = '2' AND jns = 'amb')::int AS st_2_amb,
        COUNT(*) FILTER (WHERE obi_recid = '2' AND jns = 'cod')::int AS st_2_cod,
        COUNT(*) FILTER (WHERE obi_recid IN ('3','4') AND jns = 'amb')::int AS st_34_amb,
        COUNT(*) FILTER (WHERE obi_recid IN ('3','4') AND jns = 'cod')::int AS st_34_cod,
        COUNT(*) FILTER (WHERE obi_recid = '5' AND jns = 'amb')::int AS st_5_amb,
        COUNT(*) FILTER (WHERE obi_recid = '5' AND jns = 'cod')::int AS st_5_cod,
        COUNT(*) FILTER (WHERE obi_recid = '6' AND jns = 'amb')::int AS st_6_amb,
        COUNT(*) FILTER (WHERE obi_recid = '6' AND jns = 'cod')::int AS st_6_cod
    FROM h_periode
";

$resSum = pg_query_params($conn, $sqlSummary, [$tanggal1, $tanggal2]);
if (!$resSum) {
    echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
    exit;
}
$sumRow = pg_fetch_assoc($resSum) ?: [];

$pipeline = [
    'NULL' => ['label' => 'Siap Send HH',       'amb' => (int)($sumRow['st_null_amb'] ?? 0), 'cod' => (int)($sumRow['st_null_cod'] ?? 0)],
    '1'    => ['label' => 'Proses Picking',     'amb' => (int)($sumRow['st_1_amb'] ?? 0),    'cod' => (int)($sumRow['st_1_cod'] ?? 0)],
    '2'    => ['label' => 'Proses Packing',     'amb' => (int)($sumRow['st_2_amb'] ?? 0),    'cod' => (int)($sumRow['st_2_cod'] ?? 0)],
    '3_4'  => ['label' => 'Draft / Konfirmasi', 'amb' => (int)($sumRow['st_34_amb'] ?? 0),   'cod' => (int)($sumRow['st_34_cod'] ?? 0)],
    '5'    => ['label' => 'Siap Struk',         'amb' => (int)($sumRow['st_5_amb'] ?? 0),    'cod' => (int)($sumRow['st_5_cod'] ?? 0)],
    '6'    => ['label' => 'Selesai Struk',      'amb' => (int)($sumRow['st_6_amb'] ?? 0),    'cod' => (int)($sumRow['st_6_cod'] ?? 0)],
];

/* ══════════════════════════════════════════════════════════════════
   2. PROGRESS PICKING PER PICKER (SESUAI PERIODE FILTER TANGGAL)
   ══════════════════════════════════════════════════════════════════ */
$sqlProgress = "
    SELECT
        d.obi_picker AS picker,
        COUNT(d.obi_prdcd)::int AS total_item,
        COUNT(d.obi_close_dt)::int AS item_done,
        COUNT(DISTINCT d.obi_notrans)::int AS total_pb,
        COUNT(DISTINCT CASE WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN d.obi_notrans END)::int AS amb_pb,
        COUNT(DISTINCT CASE WHEN COALESCE(h.obi_kdekspedisi, '') <> 'Ambil di Stock Point Indogrosir' THEN d.obi_notrans END)::int AS cod_pb,
        COUNT(d.obi_prdcd) FILTER (WHERE h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir')::int AS amb_total_item,
        COUNT(d.obi_close_dt) FILTER (WHERE h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir')::int AS amb_item_done,
        COUNT(d.obi_prdcd) FILTER (WHERE COALESCE(h.obi_kdekspedisi, '') <> 'Ambil di Stock Point Indogrosir')::int AS cod_total_item,
        COUNT(d.obi_close_dt) FILTER (WHERE COALESCE(h.obi_kdekspedisi, '') <> 'Ambil di Stock Point Indogrosir')::int AS cod_item_done,
        ROUND(COUNT(d.obi_close_dt)::numeric / NULLIF(COUNT(d.obi_prdcd), 0) * 100, 1) AS pct_done
    FROM tbtr_obi_d d
    JOIN tbtr_obi_h h ON d.obi_tgltrans = h.obi_tgltrans AND d.obi_notrans = h.obi_notrans
    WHERE h.obi_tgltrans >= ($1::date - INTERVAL '30 days')
      AND h.obi_tgltrans < ($2::date + INTERVAL '2 days')
      AND h.obi_sendpick >= $1::timestamp
      AND h.obi_sendpick < ($2::date + INTERVAL '1 day')
      AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
      AND d.obi_picker IS NOT NULL AND d.obi_picker <> ''
    GROUP BY d.obi_picker
    ORDER BY item_done DESC, total_item DESC
";
$progressRows = pgFetchAll(pg_query_params($conn, $sqlProgress, [$tanggal1, $tanggal2]));

/* ══════════════════════════════════════════════════════════════════
   3. TOP 10 ITEM TERBANYAK DI-PICK (SESUAI PERIODE FILTER TANGGAL)
   ══════════════════════════════════════════════════════════════════ */
$sqlTopItems = "
    SELECT
        COALESCE(p.prd_deskripsipendek, SUBSTRING(d.obi_prdcd FROM 1 FOR 6)) AS desk,
        SUBSTRING(d.obi_prdcd FROM 1 FOR 6) AS plu6,
        COUNT(d.obi_prdcd)::int AS picking,
        COUNT(d.obi_prdcd) FILTER (WHERE h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir')::int AS picking_amb,
        COUNT(d.obi_prdcd) FILTER (WHERE COALESCE(h.obi_kdekspedisi, '') <> 'Ambil di Stock Point Indogrosir')::int AS picking_cod,
        SUM(COALESCE(d.obi_qtyrealisasi, 0))::numeric AS qty_real,
        COUNT(DISTINCT h.obi_kdmember)::int AS member_order
    FROM tbtr_obi_d d
    JOIN tbtr_obi_h h ON d.obi_tgltrans = h.obi_tgltrans AND d.obi_notrans = h.obi_notrans
    LEFT JOIN tbmaster_prodmast p ON p.prd_prdcd = (SUBSTRING(d.obi_prdcd FROM 1 FOR 6) || '0')
    WHERE d.obi_tgltrans >= ($1::date - INTERVAL '30 days')
      AND d.obi_tgltrans < ($2::date + INTERVAL '2 days')
      AND d.obi_pick_dt >= $1::timestamp
      AND d.obi_pick_dt < ($2::date + INTERVAL '1 day')
      AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
    GROUP BY COALESCE(p.prd_deskripsipendek, SUBSTRING(d.obi_prdcd FROM 1 FOR 6)), SUBSTRING(d.obi_prdcd FROM 1 FOR 6)
    ORDER BY picking DESC
    LIMIT 10
";
$topItems = pgFetchAll(pg_query_params($conn, $sqlTopItems, [$tanggal1, $tanggal2]));

/* ══════════════════════════════════════════════════════════════════
   4. SINGLE-PASS CTE: PERFORMA PERSONIL, MATRIKS JAM, & MATRIKS HARI
   ══════════════════════════════════════════════════════════════════ */
$sqlSinglePass = "
    WITH pb_d AS (
        SELECT
            h.obi_nopb AS no_pb,
            h.obi_notrans AS no_trans,
            h.obi_tgltrans AS tgl_trans,
            h.obi_recid AS recid,
            h.obi_selesaipick AS selesaipick,
            CASE WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'amb' ELSE 'cod' END AS jns,
            ROUND(COALESCE(h.obi_realorder, 0) + COALESCE(h.obi_realppn, 0)) AS rp,
            NULLIF(TRIM(d.obi_picker), '') AS picker,
            COUNT(d.obi_prdcd)::int AS item_cnt,
            SUM(COALESCE(d.obi_qtyorder, 0))::numeric AS qty_ord,
            SUM(COALESCE(d.obi_qtyrealisasi, 0))::numeric AS qty_real,
            COUNT(CASE WHEN COALESCE(d.obi_qtyrealisasi, 0) < COALESCE(d.obi_qtyorder, 0) THEN 1 END)::int AS plu_kurang,
            MIN(d.obi_pick_dt) AS min_pick,
            MAX(d.obi_close_dt) AS max_close,
            GREATEST(EXTRACT(EPOCH FROM (MAX(d.obi_close_dt) - MIN(d.obi_pick_dt))), 0)::numeric AS pick_dur_sec,
            MIN(d.obi_scan_dt) AS min_scan,
            MAX(d.obi_closescan_dt) AS max_scan,
            EXTRACT(HOUR FROM MIN(d.obi_pick_dt))::int AS pick_hour,
            EXTRACT(HOUR FROM COALESCE(MIN(d.obi_scan_dt), MIN(d.obi_pick_dt)))::int AS pack_hour,
            TO_CHAR(MIN(d.obi_pick_dt), 'YYYY-MM-DD') AS pick_date,
            TO_CHAR(COALESCE(MIN(d.obi_scan_dt), MIN(d.obi_pick_dt)), 'YYYY-MM-DD') AS pack_date
        FROM tbtr_obi_h h
        JOIN tbtr_obi_d d ON d.obi_notrans = h.obi_notrans AND d.obi_tgltrans = h.obi_tgltrans
        WHERE d.obi_tgltrans >= ($1::date - INTERVAL '30 days')
          AND d.obi_tgltrans < ($2::date + INTERVAL '2 days')
          AND d.obi_pick_dt >= $1::timestamp
          AND d.obi_pick_dt < ($2::date + INTERVAL '1 day')
          AND d.obi_close_dt IS NOT NULL
          AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
        GROUP BY
            h.obi_nopb, h.obi_notrans, h.obi_tgltrans, h.obi_recid,
            h.obi_selesaipick, h.obi_kdekspedisi, h.obi_realorder, h.obi_realppn,
            NULLIF(TRIM(d.obi_picker), '')
    ),
    pb_base AS (
        SELECT
            pb_d.*,
            pk.packer
        FROM pb_d
        LEFT JOIN LATERAL (
            SELECT MAX(NULLIF(TRIM(p.pobi_create_by), '')) AS packer
            FROM tbtr_packing_obi p
            WHERE p.pobi_tgltransaksi = pb_d.tgl_trans
              AND p.pobi_notransaksi = pb_d.no_trans
        ) pk ON TRUE
    ),
    pick_user AS (
        SELECT
            picker AS username,
            COUNT(DISTINCT no_pb)::int AS pick_pb_all,
            COUNT(DISTINCT CASE WHEN jns = 'amb' THEN no_pb END)::int AS pick_pb_amb,
            COUNT(DISTINCT CASE WHEN jns = 'cod' THEN no_pb END)::int AS pick_pb_cod,
            SUM(item_cnt)::int AS pick_item_all,
            SUM(CASE WHEN jns = 'amb' THEN item_cnt ELSE 0 END)::int AS pick_item_amb,
            SUM(CASE WHEN jns = 'cod' THEN item_cnt ELSE 0 END)::int AS pick_item_cod,
            SUM(rp)::numeric AS pick_rp_all,
            SUM(CASE WHEN jns = 'amb' THEN rp ELSE 0 END)::numeric AS pick_rp_amb,
            SUM(CASE WHEN jns = 'cod' THEN rp ELSE 0 END)::numeric AS pick_rp_cod,
            SUM(qty_ord)::numeric AS pick_ord_all,
            SUM(CASE WHEN jns = 'amb' THEN qty_ord ELSE 0 END)::numeric AS pick_ord_amb,
            SUM(CASE WHEN jns = 'cod' THEN qty_ord ELSE 0 END)::numeric AS pick_ord_cod,
            SUM(qty_real)::numeric AS pick_real_all,
            SUM(CASE WHEN jns = 'amb' THEN qty_real ELSE 0 END)::numeric AS pick_real_amb,
            SUM(CASE WHEN jns = 'cod' THEN qty_real ELSE 0 END)::numeric AS pick_real_cod,
            SUM(plu_kurang)::int AS kurang_all,
            SUM(CASE WHEN jns = 'amb' THEN plu_kurang ELSE 0 END)::int AS kurang_amb,
            SUM(CASE WHEN jns = 'cod' THEN plu_kurang ELSE 0 END)::int AS kurang_cod,
            ROUND(AVG(NULLIF(pick_dur_sec, 0)))::int AS avg_pick_sec,
            TO_CHAR(MIN(min_pick), 'HH24:MI') AS pick_start,
            TO_CHAR(MAX(max_close), 'HH24:MI') AS pick_end
        FROM pb_base
        WHERE picker IS NOT NULL
        GROUP BY picker
    ),
    pack_pb_dedup AS (
        SELECT
            packer,
            no_pb,
            jns,
            SUM(item_cnt)::int AS item_cnt,
            MAX(rp)::numeric AS rp,
            SUM(qty_ord)::numeric AS qty_ord,
            SUM(qty_real)::numeric AS qty_real,
            MIN(min_scan) AS min_scan,
            MAX(max_scan) AS max_scan,
            MIN(pack_hour)::int AS pack_hour,
            MIN(pack_date) AS pack_date
        FROM pb_base
        WHERE packer IS NOT NULL
        GROUP BY packer, no_pb, jns
    ),
    pack_user AS (
        SELECT
            packer AS username,
            COUNT(*)::int AS pack_pb_all,
            COUNT(*) FILTER (WHERE jns = 'amb')::int AS pack_pb_amb,
            COUNT(*) FILTER (WHERE jns = 'cod')::int AS pack_pb_cod,
            SUM(item_cnt)::int AS pack_item_all,
            SUM(CASE WHEN jns = 'amb' THEN item_cnt ELSE 0 END)::int AS pack_item_amb,
            SUM(CASE WHEN jns = 'cod' THEN item_cnt ELSE 0 END)::int AS pack_item_cod,
            SUM(rp)::numeric AS pack_rp_all,
            SUM(CASE WHEN jns = 'amb' THEN rp ELSE 0 END)::numeric AS pack_rp_amb,
            SUM(CASE WHEN jns = 'cod' THEN rp ELSE 0 END)::numeric AS pack_rp_cod,
            SUM(qty_ord)::numeric AS pack_ord_all,
            SUM(CASE WHEN jns = 'amb' THEN qty_ord ELSE 0 END)::numeric AS pack_ord_amb,
            SUM(CASE WHEN jns = 'cod' THEN qty_ord ELSE 0 END)::numeric AS pack_ord_cod,
            SUM(qty_real)::numeric AS pack_real_all,
            SUM(CASE WHEN jns = 'amb' THEN qty_real ELSE 0 END)::numeric AS pack_real_amb,
            SUM(CASE WHEN jns = 'cod' THEN qty_real ELSE 0 END)::numeric AS pack_real_cod,
            TO_CHAR(MIN(min_scan), 'HH24:MI') AS pack_start,
            TO_CHAR(MAX(max_scan), 'HH24:MI') AS pack_end
        FROM pack_pb_dedup
        GROUP BY packer
    ),
    unified_users AS (
        SELECT
            COALESCE(pi.username, pa.username) AS username,
            COALESCE(pi.pick_pb_all, 0)::int AS pick_pb_all,
            COALESCE(pi.pick_pb_amb, 0)::int AS pick_pb_amb,
            COALESCE(pi.pick_pb_cod, 0)::int AS pick_pb_cod,
            COALESCE(pi.pick_item_all, 0)::int AS pick_item_all,
            COALESCE(pi.pick_item_amb, 0)::int AS pick_item_amb,
            COALESCE(pi.pick_item_cod, 0)::int AS pick_item_cod,
            COALESCE(pi.pick_rp_all, 0)::numeric AS pick_rp_all,
            COALESCE(pi.pick_rp_amb, 0)::numeric AS pick_rp_amb,
            COALESCE(pi.pick_rp_cod, 0)::numeric AS pick_rp_cod,
            COALESCE(pi.pick_ord_all, 0)::numeric AS pick_ord_all,
            COALESCE(pi.pick_ord_amb, 0)::numeric AS pick_ord_amb,
            COALESCE(pi.pick_ord_cod, 0)::numeric AS pick_ord_cod,
            COALESCE(pi.pick_real_all, 0)::numeric AS pick_real_all,
            COALESCE(pi.pick_real_amb, 0)::numeric AS pick_real_amb,
            COALESCE(pi.pick_real_cod, 0)::numeric AS pick_real_cod,
            COALESCE(pi.kurang_all, 0)::int AS kurang_all,
            COALESCE(pi.kurang_amb, 0)::int AS kurang_amb,
            COALESCE(pi.kurang_cod, 0)::int AS kurang_cod,
            COALESCE(pi.avg_pick_sec, 0)::int AS avg_pick_sec,
            pi.pick_start,
            pi.pick_end,
            COALESCE(pa.pack_pb_all, 0)::int AS pack_pb_all,
            COALESCE(pa.pack_pb_amb, 0)::int AS pack_pb_amb,
            COALESCE(pa.pack_pb_cod, 0)::int AS pack_pb_cod,
            COALESCE(pa.pack_item_all, 0)::int AS pack_item_all,
            COALESCE(pa.pack_item_amb, 0)::int AS pack_item_amb,
            COALESCE(pa.pack_item_cod, 0)::int AS pack_item_cod,
            COALESCE(pa.pack_rp_all, 0)::numeric AS pack_rp_all,
            COALESCE(pa.pack_rp_amb, 0)::numeric AS pack_rp_amb,
            COALESCE(pa.pack_rp_cod, 0)::numeric AS pack_rp_cod,
            COALESCE(pa.pack_ord_all, 0)::numeric AS pack_ord_all,
            COALESCE(pa.pack_ord_amb, 0)::numeric AS pack_ord_amb,
            COALESCE(pa.pack_ord_cod, 0)::numeric AS pack_ord_cod,
            COALESCE(pa.pack_real_all, 0)::numeric AS pack_real_all,
            COALESCE(pa.pack_real_amb, 0)::numeric AS pack_real_amb,
            COALESCE(pa.pack_real_cod, 0)::numeric AS pack_real_cod,
            pa.pack_start,
            pa.pack_end
        FROM pick_user pi
        FULL OUTER JOIN pack_user pa ON pi.username = pa.username
        ORDER BY (COALESCE(pi.pick_pb_all, 0) + COALESCE(pa.pack_pb_all, 0)) DESC,
                 (COALESCE(pi.pick_item_all, 0) + COALESCE(pa.pack_item_all, 0)) DESC
    ),
    pick_hr AS (
        SELECT
            picker AS username,
            pick_hour AS jam,
            COUNT(DISTINCT no_pb)::int AS pick_pb,
            COUNT(DISTINCT CASE WHEN jns = 'amb' THEN no_pb END)::int AS pick_amb,
            COUNT(DISTINCT CASE WHEN jns = 'cod' THEN no_pb END)::int AS pick_cod,
            SUM(item_cnt)::int AS pick_item,
            SUM(CASE WHEN jns = 'amb' THEN item_cnt ELSE 0 END)::int AS pick_item_amb,
            SUM(CASE WHEN jns = 'cod' THEN item_cnt ELSE 0 END)::int AS pick_item_cod
        FROM pb_base
        WHERE picker IS NOT NULL AND pick_hour IS NOT NULL
        GROUP BY picker, pick_hour
    ),
    pack_hr AS (
        SELECT
            packer AS username,
            pack_hour AS jam,
            COUNT(*)::int AS pack_pb,
            COUNT(*) FILTER (WHERE jns = 'amb')::int AS pack_amb,
            COUNT(*) FILTER (WHERE jns = 'cod')::int AS pack_cod,
            SUM(item_cnt)::int AS pack_item,
            SUM(CASE WHEN jns = 'amb' THEN item_cnt ELSE 0 END)::int AS pack_item_amb,
            SUM(CASE WHEN jns = 'cod' THEN item_cnt ELSE 0 END)::int AS pack_item_cod
        FROM pack_pb_dedup
        WHERE pack_hour IS NOT NULL
        GROUP BY packer, pack_hour
    ),
    hourly_all AS (
        SELECT
            COALESCE(pi.username, pa.username) AS username,
            COALESCE(pi.jam, pa.jam)::int AS jam,
            COALESCE(pi.pick_pb, 0)::int AS pick_pb,
            COALESCE(pi.pick_amb, 0)::int AS pick_amb,
            COALESCE(pi.pick_cod, 0)::int AS pick_cod,
            COALESCE(pi.pick_item, 0)::int AS pick_item,
            COALESCE(pi.pick_item_amb, 0)::int AS pick_item_amb,
            COALESCE(pi.pick_item_cod, 0)::int AS pick_item_cod,
            COALESCE(pa.pack_pb, 0)::int AS pack_pb,
            COALESCE(pa.pack_amb, 0)::int AS pack_amb,
            COALESCE(pa.pack_cod, 0)::int AS pack_cod,
            COALESCE(pa.pack_item, 0)::int AS pack_item,
            COALESCE(pa.pack_item_amb, 0)::int AS pack_item_amb,
            COALESCE(pa.pack_item_cod, 0)::int AS pack_item_cod
        FROM pick_hr pi
        FULL OUTER JOIN pack_hr pa ON pi.username = pa.username AND pi.jam = pa.jam
        ORDER BY username ASC, jam ASC
    ),
    pick_day AS (
        SELECT
            picker AS username,
            pick_date AS tgl,
            COUNT(DISTINCT no_pb)::int AS pick_pb,
            COUNT(DISTINCT CASE WHEN jns = 'amb' THEN no_pb END)::int AS pick_amb,
            COUNT(DISTINCT CASE WHEN jns = 'cod' THEN no_pb END)::int AS pick_cod,
            SUM(item_cnt)::int AS pick_item
        FROM pb_base
        WHERE picker IS NOT NULL AND pick_date IS NOT NULL
        GROUP BY picker, pick_date
    ),
    pack_day AS (
        SELECT
            packer AS username,
            pack_date AS tgl,
            COUNT(*)::int AS pack_pb,
            COUNT(*) FILTER (WHERE jns = 'amb')::int AS pack_amb,
            COUNT(*) FILTER (WHERE jns = 'cod')::int AS pack_cod,
            SUM(item_cnt)::int AS pack_item
        FROM pack_pb_dedup
        WHERE pack_date IS NOT NULL
        GROUP BY packer, pack_date
    ),
    daily_all AS (
        SELECT
            COALESCE(pi.username, pa.username) AS username,
            COALESCE(pi.tgl, pa.tgl) AS tgl,
            COALESCE(pi.pick_pb, 0)::int AS pick_pb,
            COALESCE(pi.pick_amb, 0)::int AS pick_amb,
            COALESCE(pi.pick_cod, 0)::int AS pick_cod,
            COALESCE(pi.pick_item, 0)::int AS pick_item,
            COALESCE(pa.pack_pb, 0)::int AS pack_pb,
            COALESCE(pa.pack_amb, 0)::int AS pack_amb,
            COALESCE(pa.pack_cod, 0)::int AS pack_cod,
            COALESCE(pa.pack_item, 0)::int AS pack_item
        FROM pick_day pi
        FULL OUTER JOIN pack_day pa ON pi.username = pa.username AND pi.tgl = pa.tgl
        ORDER BY username ASC, tgl ASC
    ),
    period_totals AS (
        SELECT
            COUNT(DISTINCT no_pb)::int AS pb_picked_all,
            COUNT(DISTINCT CASE WHEN jns = 'amb' THEN no_pb END)::int AS pb_picked_amb,
            COUNT(DISTINCT CASE WHEN jns = 'cod' THEN no_pb END)::int AS pb_picked_cod,
            COUNT(DISTINCT CASE WHEN packer IS NOT NULL THEN no_pb END)::int AS pb_packed_all,
            COUNT(DISTINCT CASE WHEN packer IS NOT NULL AND jns = 'amb' THEN no_pb END)::int AS pb_packed_amb,
            COUNT(DISTINCT CASE WHEN packer IS NOT NULL AND jns = 'cod' THEN no_pb END)::int AS pb_packed_cod,
            COALESCE(SUM(item_cnt), 0)::int AS item_picked_all,
            COALESCE(SUM(CASE WHEN jns = 'amb' THEN item_cnt ELSE 0 END), 0)::int AS item_picked_amb,
            COALESCE(SUM(CASE WHEN jns = 'cod' THEN item_cnt ELSE 0 END), 0)::int AS item_picked_cod,
            COALESCE(SUM(CASE WHEN packer IS NOT NULL THEN item_cnt ELSE 0 END), 0)::int AS item_packed_all,
            COALESCE(SUM(CASE WHEN packer IS NOT NULL AND jns = 'amb' THEN item_cnt ELSE 0 END), 0)::int AS item_packed_amb,
            COALESCE(SUM(CASE WHEN packer IS NOT NULL AND jns = 'cod' THEN item_cnt ELSE 0 END), 0)::int AS item_packed_cod,
            COALESCE(SUM(qty_ord), 0)::numeric AS qty_ord_all,
            COALESCE(SUM(CASE WHEN jns = 'amb' THEN qty_ord ELSE 0 END), 0)::numeric AS qty_ord_amb,
            COALESCE(SUM(CASE WHEN jns = 'cod' THEN qty_ord ELSE 0 END), 0)::numeric AS qty_ord_cod,
            COALESCE(SUM(qty_real), 0)::numeric AS qty_real_all,
            COALESCE(SUM(CASE WHEN jns = 'amb' THEN qty_real ELSE 0 END), 0)::numeric AS qty_real_amb,
            COALESCE(SUM(CASE WHEN jns = 'cod' THEN qty_real ELSE 0 END), 0)::numeric AS qty_real_cod,
            COALESCE(SUM(plu_kurang), 0)::int AS kurang_all,
            COALESCE(SUM(CASE WHEN jns = 'amb' THEN plu_kurang ELSE 0 END), 0)::int AS kurang_amb,
            COALESCE(SUM(CASE WHEN jns = 'cod' THEN plu_kurang ELSE 0 END), 0)::int AS kurang_cod,
            COUNT(DISTINCT picker)::int AS picker_cnt_all,
            COUNT(DISTINCT CASE WHEN jns = 'amb' THEN picker END)::int AS picker_cnt_amb,
            COUNT(DISTINCT CASE WHEN jns = 'cod' THEN picker END)::int AS picker_cnt_cod,
            COUNT(DISTINCT packer)::int AS packer_cnt_all,
            COUNT(DISTINCT CASE WHEN jns = 'amb' THEN packer END)::int AS packer_cnt_amb,
            COUNT(DISTINCT CASE WHEN jns = 'cod' THEN packer END)::int AS packer_cnt_cod
        FROM pb_base
    )
    SELECT json_build_object(
        'users',        COALESCE((SELECT json_agg(row_to_json(unified_users)) FROM unified_users), '[]'::json),
        'hourly_raw',   COALESCE((SELECT json_agg(row_to_json(hourly_all)) FROM hourly_all), '[]'::json),
        'daily_raw',    COALESCE((SELECT json_agg(row_to_json(daily_all)) FROM daily_all), '[]'::json),
        'totals',       (SELECT row_to_json(period_totals) FROM period_totals)
    ) AS payload
";

$resSingle = pg_query_params($conn, $sqlSinglePass, [$tanggal1, $tanggal2]);
if (!$resSingle) {
    echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
    exit;
}
$rowSingle = pg_fetch_assoc($resSingle);
$rekap = json_decode($rowSingle['payload'] ?? '{}', true) ?: [];

/* ── FORMAT HOURLY MATRIX & CHART SERIES ── */
$hoursSet = [];
$hourlyByUser = [];
$hourlySummary = [];

foreach (($rekap['hourly_raw'] ?? []) as $hr) {
    $u = $hr['username'];
    $j = (int)$hr['jam'];
    $hoursSet[$j] = true;

    if (!isset($hourlySummary[$j])) {
        $hourlySummary[$j] = [
            'jam' => $j,
            'label' => sprintf('%02d:00', $j),
            'pick_pb_all' => 0, 'pick_pb_amb' => 0, 'pick_pb_cod' => 0,
            'pack_pb_all' => 0, 'pack_pb_amb' => 0, 'pack_pb_cod' => 0,
            'pick_item_all' => 0, 'pick_item_amb' => 0, 'pick_item_cod' => 0,
            'pack_item_all' => 0, 'pack_item_amb' => 0, 'pack_item_cod' => 0,
        ];
    }
    $hourlySummary[$j]['pick_pb_all']   += (int)$hr['pick_pb'];
    $hourlySummary[$j]['pick_pb_amb']   += (int)$hr['pick_amb'];
    $hourlySummary[$j]['pick_pb_cod']   += (int)$hr['pick_cod'];
    $hourlySummary[$j]['pack_pb_all']   += (int)$hr['pack_pb'];
    $hourlySummary[$j]['pack_pb_amb']   += (int)$hr['pack_amb'];
    $hourlySummary[$j]['pack_pb_cod']   += (int)$hr['pack_cod'];
    $hourlySummary[$j]['pick_item_all'] += (int)$hr['pick_item'];
    $hourlySummary[$j]['pick_item_amb'] += (int)$hr['pick_item_amb'];
    $hourlySummary[$j]['pick_item_cod'] += (int)$hr['pick_item_cod'];
    $hourlySummary[$j]['pack_item_all'] += (int)$hr['pack_item'];
    $hourlySummary[$j]['pack_item_amb'] += (int)$hr['pack_item_amb'];
    $hourlySummary[$j]['pack_item_cod'] += (int)$hr['pack_item_cod'];

    if (!isset($hourlyByUser[$u])) {
        $hourlyByUser[$u] = [
            'username' => $u,
            'pick_amb' => [], 'pick_cod' => [],
            'pack_amb' => [], 'pack_cod' => [],
            'total_pick' => 0, 'total_pack' => 0,
        ];
    }
    $hourlyByUser[$u]['pick_amb'][$j] = (int)$hr['pick_amb'];
    $hourlyByUser[$u]['pick_cod'][$j] = (int)$hr['pick_cod'];
    $hourlyByUser[$u]['pack_amb'][$j] = (int)$hr['pack_amb'];
    $hourlyByUser[$u]['pack_cod'][$j] = (int)$hr['pack_cod'];
    $hourlyByUser[$u]['total_pick']  += (int)$hr['pick_pb'];
    $hourlyByUser[$u]['total_pack']  += (int)$hr['pack_pb'];
}

$hoursList = array_keys($hoursSet);
sort($hoursList);
if (empty($hoursList)) {
    $hoursList = range(7, 17);
}
$hourlyChartSeries = [];
foreach ($hoursList as $h) {
    $hourlyChartSeries[] = $hourlySummary[$h] ?? [
        'jam' => $h,
        'label' => sprintf('%02d:00', $h),
        'pick_pb_all' => 0, 'pick_pb_amb' => 0, 'pick_pb_cod' => 0,
        'pack_pb_all' => 0, 'pack_pb_amb' => 0, 'pack_pb_cod' => 0,
        'pick_item_all' => 0, 'pick_item_amb' => 0, 'pick_item_cod' => 0,
        'pack_item_all' => 0, 'pack_item_amb' => 0, 'pack_item_cod' => 0,
    ];
}
$hourlyRows = array_values($hourlyByUser);
usort($hourlyRows, fn($a, $b) => ($b['total_pick'] + $b['total_pack']) <=> ($a['total_pick'] + $a['total_pack']));

/* ── FORMAT DAILY MATRIX & CHART SERIES ── */
$datesSet = [];
$dailyByUser = [];
$dailySummary = [];

foreach (($rekap['daily_raw'] ?? []) as $dr) {
    $u = $dr['username'];
    $t = $dr['tgl'];
    $datesSet[$t] = true;

    if (!isset($dailySummary[$t])) {
        $dailySummary[$t] = [
            'tgl' => $t,
            'label' => date('d M', strtotime($t)),
            'pick_pb_all' => 0, 'pick_pb_amb' => 0, 'pick_pb_cod' => 0,
            'pack_pb_all' => 0, 'pack_pb_amb' => 0, 'pack_pb_cod' => 0,
            'pick_item_all' => 0, 'pack_item_all' => 0,
        ];
    }
    $dailySummary[$t]['pick_pb_all']   += (int)$dr['pick_pb'];
    $dailySummary[$t]['pick_pb_amb']   += (int)$dr['pick_amb'];
    $dailySummary[$t]['pick_pb_cod']   += (int)$dr['pick_cod'];
    $dailySummary[$t]['pack_pb_all']   += (int)$dr['pack_pb'];
    $dailySummary[$t]['pack_pb_amb']   += (int)$dr['pack_amb'];
    $dailySummary[$t]['pack_pb_cod']   += (int)$dr['pack_cod'];
    $dailySummary[$t]['pick_item_all'] += (int)$dr['pick_item'];
    $dailySummary[$t]['pack_item_all'] += (int)$dr['pack_item'];

    if (!isset($dailyByUser[$u])) {
        $dailyByUser[$u] = [
            'username' => $u,
            'pick_amb' => [], 'pick_cod' => [],
            'pack_amb' => [], 'pack_cod' => [],
            'total_pick' => 0, 'total_pack' => 0,
        ];
    }
    $dailyByUser[$u]['pick_amb'][$t] = (int)$dr['pick_amb'];
    $dailyByUser[$u]['pick_cod'][$t] = (int)$dr['pick_cod'];
    $dailyByUser[$u]['pack_amb'][$t] = (int)$dr['pack_amb'];
    $dailyByUser[$u]['pack_cod'][$t] = (int)$dr['pack_cod'];
    $dailyByUser[$u]['total_pick']  += (int)$dr['pick_pb'];
    $dailyByUser[$u]['total_pack']  += (int)$dr['pack_pb'];
}

$datesList = array_keys($datesSet);
sort($datesList);
$dailyChartSeries = [];
foreach ($datesList as $dt) {
    $dailyChartSeries[] = $dailySummary[$dt];
}
$dailyRows = array_values($dailyByUser);
usort($dailyRows, fn($a, $b) => ($b['total_pick'] + $b['total_pack']) <=> ($a['total_pick'] + $a['total_pack']));

$tot = $rekap['totals'] ?? [];
$kpi = [
    'scan_hh'      => ['all' => (int)($sumRow['scan_hh_all'] ?? 0), 'amb' => (int)($sumRow['scan_hh_amb'] ?? 0), 'cod' => (int)($sumRow['scan_hh_cod'] ?? 0)],
    'siap_hh'      => ['all' => (int)($sumRow['siap_hh_all'] ?? 0), 'amb' => (int)($sumRow['siap_hh_amb'] ?? 0), 'cod' => (int)($sumRow['siap_hh_cod'] ?? 0)],
    'sedang'       => ['all' => (int)($sumRow['sedang_all'] ?? 0),  'amb' => (int)($sumRow['sedang_amb'] ?? 0),  'cod' => (int)($sumRow['sedang_cod'] ?? 0)],
    'selesai_pick' => ['all' => (int)($sumRow['selesai_all'] ?? 0), 'amb' => (int)($sumRow['selesai_amb'] ?? 0), 'cod' => (int)($sumRow['selesai_cod'] ?? 0)],
    'pb_picked'    => ['all' => (int)($tot['pb_picked_all'] ?? 0),   'amb' => (int)($tot['pb_picked_amb'] ?? 0),   'cod' => (int)($tot['pb_picked_cod'] ?? 0)],
    'pb_packed'    => ['all' => (int)($tot['pb_packed_all'] ?? 0),   'amb' => (int)($tot['pb_packed_amb'] ?? 0),   'cod' => (int)($tot['pb_packed_cod'] ?? 0)],
    'item_picked'  => ['all' => (int)($tot['item_picked_all'] ?? 0), 'amb' => (int)($tot['item_picked_amb'] ?? 0), 'cod' => (int)($tot['item_picked_cod'] ?? 0)],
    'item_packed'  => ['all' => (int)($tot['item_packed_all'] ?? 0), 'amb' => (int)($tot['item_packed_amb'] ?? 0), 'cod' => (int)($tot['item_packed_cod'] ?? 0)],
    'qty_ord'      => ['all' => (float)($tot['qty_ord_all'] ?? 0),   'amb' => (float)($tot['qty_ord_amb'] ?? 0),   'cod' => (float)($tot['qty_ord_cod'] ?? 0)],
    'qty_real'     => ['all' => (float)($tot['qty_real_all'] ?? 0),  'amb' => (float)($tot['qty_real_amb'] ?? 0),  'cod' => (float)($tot['qty_real_cod'] ?? 0)],
    'plu_kurang'   => ['all' => (int)($tot['kurang_all'] ?? 0),      'amb' => (int)($tot['kurang_amb'] ?? 0),      'cod' => (int)($tot['kurang_cod'] ?? 0)],
    'picker_cnt'   => ['all' => (int)($tot['picker_cnt_all'] ?? 0),  'amb' => (int)($tot['picker_cnt_amb'] ?? 0),  'cod' => (int)($tot['picker_cnt_cod'] ?? 0)],
    'packer_cnt'   => ['all' => (int)($tot['packer_cnt_all'] ?? 0),  'amb' => (int)($tot['packer_cnt_amb'] ?? 0),  'cod' => (int)($tot['packer_cnt_cod'] ?? 0)],
];

$periodeLabel = ($tanggal1 === $tanggal2)
    ? date('d M Y', strtotime($tanggal1))
    : date('d M Y', strtotime($tanggal1)) . ' s.d. ' . date('d M Y', strtotime($tanggal2));

$payload = [
    'ok'            => true,
    'cached'        => false,
    'tanggal1'      => $tanggal1,
    'tanggal2'      => $tanggal2,
    'periode_label' => $periodeLabel,
    'updated_at'    => date('H:i:s'),
    'kpi'           => $kpi,
    'pipeline'      => $pipeline,
    'users'         => $rekap['users'] ?? [],
    'hourly'        => ['hours' => $hoursList, 'series' => $hourlyChartSeries, 'rows' => $hourlyRows],
    'daily'         => ['dates' => $datesList, 'series' => $dailyChartSeries,  'rows' => $dailyRows],
    'progress'      => $progressRows,
    'top_items'     => $topItems,
];

@file_put_contents($cacheFile, json_encode($payload));
echo json_encode($payload);
