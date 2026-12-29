<?php
require_once '../connection/index.php';
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Jakarta');

$action   = $_GET['action'] ?? '';
$picker   = trim($_GET['picker'] ?? '');
$username = trim($_GET['username'] ?? $picker);
$nopb     = trim($_GET['nopb'] ?? '');
$jenis    = $_GET['jenis'] ?? 'all';
$tanggal1 = $_GET['tanggal1'] ?? date('Y-m-d');
$tanggal2 = $_GET['tanggal2'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal1)) $tanggal1 = date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal2)) $tanggal2 = date('Y-m-d');
if ($tanggal1 > $tanggal2) {
    $tmp = $tanggal1;
    $tanggal1 = $tanggal2;
    $tanggal2 = $tmp;
}

function buildJenisClause($jenis, $alias = 'h') {
    if ($jenis === 'amb') return "AND {$alias}.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir'";
    if ($jenis === 'cod') return "AND COALESCE({$alias}.obi_kdekspedisi, '') <> 'Ambil di Stock Point Indogrosir'";
    return '';
}

$jenisSql = buildJenisClause($jenis, 'h');

/* ══════════════════════════════════════════════════════════════════
   1. FULL DETAIL PERSONIL (PICKER / PACKER)
   ══════════════════════════════════════════════════════════════════ */
if ($action === 'user_full') {
    if ($username === '') {
        echo json_encode(['ok' => false, 'error' => 'Parameter personil kosong']);
        exit;
    }

    $sqlPb = "
        SELECT
            status,
            jenis_kirim,
            trx,
            TO_CHAR(tglpb, 'DD-MM-YYYY') AS tglpb_fmt,
            tglpb,
            COUNT(plu)::int AS jumlh_item,
            picker,
            packer,
            CASE
                WHEN picker = $1 AND packer = $1 THEN 'PICK & PACK'
                WHEN picker = $1 THEN 'PICKER'
                ELSE 'PACKER'
            END AS role_user,
            TO_CHAR(MIN(tgl_pick), 'HH24:MI:SS') AS mulai_pick,
            TO_CHAR(MAX(tgl_pickselesai), 'HH24:MI:SS') AS selesai_pick,
            GREATEST(EXTRACT(EPOCH FROM (MAX(tgl_pickselesai) - MIN(tgl_pick))), 0)::int AS dur_pick_sec,
            TO_CHAR(MIN(tgl_scan), 'HH24:MI:SS') AS mulai_scan,
            TO_CHAR(MAX(tgl_scanselesai), 'HH24:MI:SS') AS selesai_scan,
            MAX(rp)::numeric AS rp,
            SUM(COALESCE(qty_order, 0))::numeric AS total_qty_order,
            SUM(COALESCE(qty_realisasi, 0))::numeric AS total_qty_realisasi,
            ROUND(
                SUM(COALESCE(qty_realisasi, 0))::numeric
                / NULLIF(SUM(COALESCE(qty_order, 0)), 0) * 100,
                2
            ) AS sl_pct,
            COUNT(CASE WHEN COALESCE(qty_realisasi, 0) < COALESCE(qty_order, 0) THEN 1 END)::int AS item_kurang
        FROM (
            SELECT
                CASE
                    WHEN h.obi_recid IS NULL THEN 'SEND HH'
                    WHEN h.obi_recid = '1' THEN 'SIAP PICKING'
                    WHEN h.obi_recid = '2' THEN 'SIAP PACKING'
                    WHEN h.obi_recid = '3' THEN 'SIAP DSP'
                    WHEN h.obi_recid = '4' THEN 'KONFIRMASI BAYAR'
                    WHEN h.obi_recid = '5' THEN 'SIAP STRUK'
                    WHEN h.obi_recid = '6' THEN 'SELESAI STRUK'
                    ELSE 'LAINNYA'
                END AS status,
                CASE
                    WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'AMBIL DI SPI'
                    ELSE 'COD'
                END AS jenis_kirim,
                h.obi_nopb AS trx,
                h.obi_tglpb AS tglpb,
                NULLIF(TRIM(d.obi_picker), '') AS picker,
                p.pobi_create_by AS packer,
                d.obi_pick_dt AS tgl_pick,
                d.obi_close_dt AS tgl_pickselesai,
                d.obi_scan_dt AS tgl_scan,
                d.obi_closescan_dt AS tgl_scanselesai,
                ROUND(COALESCE(h.obi_realorder, 0) + COALESCE(h.obi_realppn, 0)) AS rp,
                d.obi_prdcd AS plu,
                d.obi_qtyorder AS qty_order,
                d.obi_qtyrealisasi AS qty_realisasi
            FROM tbtr_obi_h AS h
            JOIN tbtr_obi_d AS d
                ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
            LEFT JOIN LATERAL (
                SELECT MAX(NULLIF(TRIM(pobi_create_by), '')) AS pobi_create_by
                FROM tbtr_packing_obi
                WHERE pobi_tgltransaksi = h.obi_tgltrans
                  AND pobi_notransaksi = h.obi_notrans
            ) AS p ON TRUE
            WHERE h.obi_tgltrans >= ($2::date - INTERVAL '30 days')
              AND h.obi_tgltrans < ($3::date + INTERVAL '2 days')
              AND (NULLIF(TRIM(d.obi_picker), '') = $1 OR p.pobi_create_by = $1)
              AND d.obi_pick_dt >= $2::timestamp
              AND d.obi_pick_dt < ($3::date + INTERVAL '1 day')
              AND d.obi_close_dt IS NOT NULL
              AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
              $jenisSql
        ) AS main
        GROUP BY status, jenis_kirim, trx, tglpb, picker, packer
        ORDER BY MIN(tgl_pick) DESC, trx ASC
    ";

    $resPb = pg_query_params($conn, $sqlPb, [$username, $tanggal1, $tanggal2]);
    if (!$resPb) {
        echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
        exit;
    }

    $pbRows = [];
    $pickPb = 0; $pickItem = 0; $pickRp = 0; $durSum = 0; $durCnt = 0;
    $packPb = 0; $packItem = 0; $packRp = 0;
    $totOrd = 0; $totReal = 0; $pluKurang = 0; $distinctRp = 0;

    while ($r = pg_fetch_assoc($resPb)) {
        $pbRows[] = $r;
        $isPick = ($r['picker'] === $username);
        $isPack = ($r['packer'] === $username);
        $itm = (int)$r['jumlh_item'];
        $rp  = (float)$r['rp'];
        if ($isPick) {
            $pickPb++;
            $pickItem += $itm;
            $pickRp += $rp;
            if ((int)$r['dur_pick_sec'] > 0) {
                $durSum += (int)$r['dur_pick_sec'];
                $durCnt++;
            }
        }
        if ($isPack) {
            $packPb++;
            $packItem += $itm;
            $packRp += $rp;
        }
        $distinctRp += $rp;
        $totOrd     += (float)$r['total_qty_order'];
        $totReal    += (float)$r['total_qty_realisasi'];
        $pluKurang  += (int)$r['item_kurang'];
    }

    // Breakdown Per Jam
    $sqlHr = "
        WITH pick_hr AS (
            SELECT
                EXTRACT(HOUR FROM MIN(d.obi_pick_dt))::int AS jam,
                h.obi_nopb,
                h.obi_kdekspedisi AS ekspedisi,
                COUNT(d.obi_prdcd)::int AS item_cnt
            FROM tbtr_obi_h h
            JOIN tbtr_obi_d d ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
            WHERE h.obi_tgltrans >= ($2::date - INTERVAL '30 days')
              AND h.obi_tgltrans < ($3::date + INTERVAL '2 days')
              AND NULLIF(TRIM(d.obi_picker), '') = $1
              AND d.obi_pick_dt >= $2::timestamp
              AND d.obi_pick_dt < ($3::date + INTERVAL '1 day')
              AND d.obi_close_dt IS NOT NULL
              AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
              $jenisSql
            GROUP BY h.obi_nopb, h.obi_kdekspedisi, DATE(d.obi_pick_dt)
        ),
        pick_agg AS (
            SELECT
                jam,
                COUNT(*)::int AS pick_pb,
                COUNT(CASE WHEN ekspedisi = 'Ambil di Stock Point Indogrosir' THEN 1 END)::int AS pick_amb,
                COUNT(CASE WHEN COALESCE(ekspedisi, '') <> 'Ambil di Stock Point Indogrosir' THEN 1 END)::int AS pick_cod,
                SUM(item_cnt)::int AS pick_item
            FROM pick_hr GROUP BY jam
        ),
        pack_hr AS (
            SELECT
                EXTRACT(HOUR FROM COALESCE(MIN(d.obi_scan_dt), MIN(d.obi_pick_dt)))::int AS jam,
                h.obi_nopb,
                COUNT(d.obi_prdcd)::int AS item_cnt
            FROM tbtr_obi_h h
            JOIN tbtr_obi_d d ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
            WHERE h.obi_tgltrans >= ($2::date - INTERVAL '30 days')
              AND h.obi_tgltrans < ($3::date + INTERVAL '2 days')
              AND EXISTS (
                  SELECT 1 FROM tbtr_packing_obi p
                  WHERE p.pobi_tgltransaksi = h.obi_tgltrans
                    AND p.pobi_notransaksi = h.obi_notrans
                    AND NULLIF(TRIM(p.pobi_create_by), '') = $1
              )
              AND d.obi_pick_dt >= $2::timestamp
              AND d.obi_pick_dt < ($3::date + INTERVAL '1 day')
              AND d.obi_close_dt IS NOT NULL
              AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
              $jenisSql
            GROUP BY h.obi_nopb, DATE(COALESCE(d.obi_scan_dt, d.obi_pick_dt))
        ),
        pack_agg AS (
            SELECT jam, COUNT(*)::int AS pack_pb, SUM(item_cnt)::int AS pack_item FROM pack_hr GROUP BY jam
        )
        SELECT
            COALESCE(pi.jam, pa.jam)::int AS jam,
            COALESCE(pi.pick_pb, 0)::int AS pick_pb,
            COALESCE(pi.pick_amb, 0)::int AS pick_amb,
            COALESCE(pi.pick_cod, 0)::int AS pick_cod,
            COALESCE(pi.pick_item, 0)::int AS pick_item,
            COALESCE(pa.pack_pb, 0)::int AS pack_pb,
            COALESCE(pa.pack_item, 0)::int AS pack_item
        FROM pick_agg pi
        FULL OUTER JOIN pack_agg pa ON pi.jam = pa.jam
        ORDER BY jam ASC
    ";
    $resHr = pg_query_params($conn, $sqlHr, [$username, $tanggal1, $tanggal2]);
    $hrRows = [];
    if ($resHr) {
        while ($h = pg_fetch_assoc($resHr)) {
            $j = (int)$h['jam'];
            $h['jam_label'] = sprintf('%02d:00 - %02d:00', $j, $j + 1);
            $hrRows[] = $h;
        }
    }

    // Breakdown Per Tanggal
    $sqlDay = "
        WITH pick_d AS (
            SELECT
                TO_CHAR(MIN(d.obi_pick_dt), 'YYYY-MM-DD') AS tgl,
                h.obi_nopb,
                h.obi_kdekspedisi AS ekspedisi,
                COUNT(d.obi_prdcd)::int AS item_cnt
            FROM tbtr_obi_h h
            JOIN tbtr_obi_d d ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
            WHERE h.obi_tgltrans >= ($2::date - INTERVAL '30 days')
              AND h.obi_tgltrans < ($3::date + INTERVAL '2 days')
              AND NULLIF(TRIM(d.obi_picker), '') = $1
              AND d.obi_pick_dt >= $2::timestamp
              AND d.obi_pick_dt < ($3::date + INTERVAL '1 day')
              AND d.obi_close_dt IS NOT NULL
              AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
              $jenisSql
            GROUP BY h.obi_nopb, h.obi_kdekspedisi, DATE(d.obi_pick_dt)
        ),
        pick_d_agg AS (
            SELECT
                tgl,
                COUNT(*)::int AS pick_pb,
                COUNT(CASE WHEN ekspedisi = 'Ambil di Stock Point Indogrosir' THEN 1 END)::int AS pick_amb,
                COUNT(CASE WHEN COALESCE(ekspedisi, '') <> 'Ambil di Stock Point Indogrosir' THEN 1 END)::int AS pick_cod,
                SUM(item_cnt)::int AS pick_item
            FROM pick_d GROUP BY tgl
        ),
        pack_d AS (
            SELECT
                TO_CHAR(COALESCE(MIN(d.obi_scan_dt), MIN(d.obi_pick_dt)), 'YYYY-MM-DD') AS tgl,
                h.obi_nopb,
                COUNT(d.obi_prdcd)::int AS item_cnt
            FROM tbtr_obi_h h
            JOIN tbtr_obi_d d ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
            WHERE h.obi_tgltrans >= ($2::date - INTERVAL '30 days')
              AND h.obi_tgltrans < ($3::date + INTERVAL '2 days')
              AND EXISTS (
                  SELECT 1 FROM tbtr_packing_obi p
                  WHERE p.pobi_tgltransaksi = h.obi_tgltrans
                    AND p.pobi_notransaksi = h.obi_notrans
                    AND NULLIF(TRIM(p.pobi_create_by), '') = $1
              )
              AND d.obi_pick_dt >= $2::timestamp
              AND d.obi_pick_dt < ($3::date + INTERVAL '1 day')
              AND d.obi_close_dt IS NOT NULL
              AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
              $jenisSql
            GROUP BY h.obi_nopb, DATE(COALESCE(d.obi_scan_dt, d.obi_pick_dt))
        ),
        pack_d_agg AS (
            SELECT tgl, COUNT(*)::int AS pack_pb, SUM(item_cnt)::int AS pack_item FROM pack_d GROUP BY tgl
        )
        SELECT
            COALESCE(pi.tgl, pa.tgl) AS tgl,
            TO_CHAR(COALESCE(pi.tgl, pa.tgl)::date, 'DD Mon YYYY') AS tgl_fmt,
            COALESCE(pi.pick_pb, 0)::int AS pick_pb,
            COALESCE(pi.pick_amb, 0)::int AS pick_amb,
            COALESCE(pi.pick_cod, 0)::int AS pick_cod,
            COALESCE(pi.pick_item, 0)::int AS pick_item,
            COALESCE(pa.pack_pb, 0)::int AS pack_pb,
            COALESCE(pa.pack_item, 0)::int AS pack_item
        FROM pick_d_agg pi
        FULL OUTER JOIN pack_d_agg pa ON pi.tgl = pa.tgl
        ORDER BY tgl ASC
    ";
    $resDay = pg_query_params($conn, $sqlDay, [$username, $tanggal1, $tanggal2]);
    $dayRows = [];
    if ($resDay) while ($d = pg_fetch_assoc($resDay)) $dayRows[] = $d;

    echo json_encode([
        'ok'      => true,
        'summary' => [
            'pick_pb'      => $pickPb,
            'pick_item'    => $pickItem,
            'pick_rp'      => $pickRp,
            'avg_pick_sec' => $durCnt > 0 ? round($durSum / $durCnt) : 0,
            'pack_pb'      => $packPb,
            'pack_item'    => $packItem,
            'pack_rp'      => $packRp,
            'total_pb'     => count($pbRows),
            'total_item'   => $pickItem + $packItem,
            'total_rp'     => $distinctRp,
            'sl_pct'       => $totOrd > 0 ? round($totReal / $totOrd * 100, 2) : 100,
            'plu_kurang'   => $pluKurang,
        ],
        'daily'  => $dayRows,
        'hourly' => $hrRows,
        'data'   => $pbRows,
    ]);
    exit;
}

/* ══════════════════════════════════════════════════════════════════
   2. ITEM DETAIL PER PB (DENGAN INFO LOKASI RAK)
   ══════════════════════════════════════════════════════════════════ */
if ($action === 'pb_items') {
    if ($nopb === '') {
        echo json_encode(['ok' => false, 'error' => 'Parameter nopb kosong']);
        exit;
    }

    $params = [$nopb];
    $pickerFilter = '';
    if ($picker !== '' && $picker !== '__ALL__') {
        $pickerFilter = "AND (NULLIF(TRIM(d.obi_picker), '') = $2 OR EXISTS (SELECT 1 FROM tbtr_packing_obi p WHERE p.pobi_tgltransaksi = h.obi_tgltrans AND p.pobi_notransaksi = h.obi_notrans AND NULLIF(TRIM(p.pobi_create_by), '') = $2))";
        $params[] = $picker;
    }

    $sql = "
        SELECT
            d.obi_prdcd AS plu,
            COALESCE(prd.prd_deskripsipanjang, '-') AS nama_produk,
            TRIM(BOTH '-' FROM CONCAT_WS('.', NULLIF(TRIM(d.obi_koderak), ''), NULLIF(TRIM(d.obi_kodesubrak), ''), NULLIF(TRIM(d.obi_tiperak), ''), NULLIF(TRIM(d.obi_shelvingrak), ''))) AS lokasi_rak,
            NULLIF(TRIM(d.obi_picker), '') AS picker_item,
            COALESCE(d.obi_qtyorder, 0) AS qty_order,
            COALESCE(d.obi_qtyrealisasi, 0) AS qty_realisasi,
            (COALESCE(d.obi_qtyorder, 0) - COALESCE(d.obi_qtyrealisasi, 0)) AS selisih,
            COALESCE(prd.prd_frac, 1) AS frac,
            COALESCE(prd.prd_unit, '-') AS unit,
            ROUND(
                COALESCE(d.obi_qtyrealisasi, 0)::numeric
                / NULLIF(COALESCE(d.obi_qtyorder, 0), 0) * 100,
                2
            ) AS sl_item_pct
        FROM tbtr_obi_h AS h
        LEFT JOIN tbtr_obi_d AS d
            ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
        LEFT JOIN tbmaster_prodmast AS prd
            ON prd.prd_prdcd = d.obi_prdcd
        WHERE h.obi_nopb = $1
          $pickerFilter
        ORDER BY
            CASE WHEN COALESCE(d.obi_qtyrealisasi, 0) < COALESCE(d.obi_qtyorder, 0) THEN 0 ELSE 1 END,
            (COALESCE(d.obi_qtyorder, 0) - COALESCE(d.obi_qtyrealisasi, 0)) DESC,
            d.obi_prdcd ASC
    ";

    $res = pg_query_params($conn, $sql, $params);
    if (!$res) {
        echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
        exit;
    }
    $rows = [];
    while ($r = pg_fetch_assoc($res)) $rows[] = $r;
    echo json_encode(['ok' => true, 'data' => $rows]);
    exit;
}

/* ══════════════════════════════════════════════════════════════════
   3. DETAIL PLU KURANG / SHORTAGE (PER PERSONIL ATAU SEMUA PERIODE)
   ══════════════════════════════════════════════════════════════════ */
if ($action === 'shortage_detail') {
    $params = [$tanggal1, $tanggal2];
    $userCond = '';
    if ($username !== '' && $username !== '__ALL__') {
        $userCond = "AND NULLIF(TRIM(d.obi_picker), '') = $3";
        $params[] = $username;
    }

    $sql = "
        SELECT
            h.obi_nopb AS trx,
            TO_CHAR(h.obi_tglpb, 'DD-MM-YYYY') AS tglpb_fmt,
            CASE WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'AMBIL DI SPI' ELSE 'COD' END AS jenis_kirim,
            COALESCE(NULLIF(TRIM(d.obi_picker), ''), '-') AS picker,
            d.obi_prdcd AS plu,
            COALESCE(prd.prd_deskripsipanjang, '-') AS nama_produk,
            TRIM(BOTH '-' FROM CONCAT_WS('.', NULLIF(TRIM(d.obi_koderak), ''), NULLIF(TRIM(d.obi_kodesubrak), ''), NULLIF(TRIM(d.obi_tiperak), ''), NULLIF(TRIM(d.obi_shelvingrak), ''))) AS lokasi_rak,
            COALESCE(prd.prd_unit, '-') AS unit,
            COALESCE(prd.prd_frac, 1) AS frac,
            COALESCE(d.obi_qtyorder, 0) AS qty_order,
            COALESCE(d.obi_qtyrealisasi, 0) AS qty_realisasi,
            (COALESCE(d.obi_qtyorder, 0) - COALESCE(d.obi_qtyrealisasi, 0)) AS selisih,
            ROUND(COALESCE(d.obi_qtyrealisasi, 0)::numeric / NULLIF(COALESCE(d.obi_qtyorder, 0), 0) * 100, 2) AS sl_item_pct
        FROM tbtr_obi_h h
        JOIN tbtr_obi_d d ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
        LEFT JOIN tbmaster_prodmast prd ON prd.prd_prdcd = d.obi_prdcd
        WHERE d.obi_tgltrans >= ($1::date - INTERVAL '30 days')
          AND d.obi_tgltrans < ($2::date + INTERVAL '2 days')
          AND d.obi_pick_dt >= $1::timestamp
          AND d.obi_pick_dt < ($2::date + INTERVAL '1 day')
          AND d.obi_close_dt IS NOT NULL
          AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
          AND COALESCE(d.obi_qtyrealisasi, 0) < COALESCE(d.obi_qtyorder, 0)
          $jenisSql
          $userCond
        ORDER BY (COALESCE(d.obi_qtyorder, 0) - COALESCE(d.obi_qtyrealisasi, 0)) DESC, h.obi_nopb ASC
        LIMIT 500
    ";
    $res = pg_query_params($conn, $sql, $params);
    if (!$res) {
        echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
        exit;
    }
    $rows = [];
    $topPluMap = [];
    while ($r = pg_fetch_assoc($res)) {
        $rows[] = $r;
        $k = $r['plu'];
        if (!isset($topPluMap[$k])) {
            $topPluMap[$k] = [
                'plu' => $r['plu'],
                'nama_produk' => $r['nama_produk'],
                'lokasi_rak' => $r['lokasi_rak'],
                'frekuensi_pb' => 0,
                'total_selisih' => 0,
            ];
        }
        $topPluMap[$k]['frekuensi_pb']++;
        $topPluMap[$k]['total_selisih'] += (float)$r['selisih'];
    }
    $topPlu = array_values($topPluMap);
    usort($topPlu, fn($a, $b) => ($b['frekuensi_pb'] <=> $a['frekuensi_pb']) ?: ($b['total_selisih'] <=> $a['total_selisih']));

    echo json_encode([
        'ok' => true,
        'top_plu' => array_slice($topPlu, 0, 10),
        'data' => $rows,
    ]);
    exit;
}

/* ══════════════════════════════════════════════════════════════════
   4. KPI & PIPELINE STATUS DRILLDOWN (SESUAI PERIODE FILTER TANGGAL)
   ══════════════════════════════════════════════════════════════════ */
if ($action === 'kpi_detail' || $action === 'status_detail') {
    $whereCond = '';

    if ($action === 'status_detail') {
        $stage = $_GET['stage'] ?? '';
        $basePeriod = "(
            (h.obi_sendpick >= $1::timestamp AND h.obi_sendpick < ($2::date + INTERVAL '1 day'))
            OR (h.obi_selesaipick >= $1::timestamp AND h.obi_selesaipick < ($2::date + INTERVAL '1 day'))
            OR (h.obi_sendpick IS NULL AND COALESCE(h.obi_tglpb, h.obi_tgltrans) >= $1::timestamp AND COALESCE(h.obi_tglpb, h.obi_tgltrans) < ($2::date + INTERVAL '1 day'))
        )";
        if ($stage === 'NULL') $whereCond = "$basePeriod AND h.obi_recid IS NULL";
        elseif ($stage === '1') $whereCond = "$basePeriod AND h.obi_recid = '1'";
        elseif ($stage === '2') $whereCond = "$basePeriod AND h.obi_recid = '2'";
        elseif ($stage === '3_4') $whereCond = "$basePeriod AND h.obi_recid IN ('3','4')";
        elseif ($stage === '5') $whereCond = "$basePeriod AND h.obi_recid = '5'";
        elseif ($stage === '6') $whereCond = "$basePeriod AND h.obi_recid = '6'";
        else {
            echo json_encode(['ok' => false, 'error' => 'Stage status tidak dikenal']);
            exit;
        }
    } else {
        $type = $_GET['type'] ?? '';
        if ($type === 'scan_hh') {
            $whereCond = "h.obi_sendpick >= $1::timestamp AND h.obi_sendpick < ($2::date + INTERVAL '1 day') AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')";
        } elseif ($type === 'antrean') {
            $whereCond = "h.obi_sendpick >= $1::timestamp AND h.obi_sendpick < ($2::date + INTERVAL '1 day') AND h.obi_recid = '1'";
        } elseif ($type === 'siap_hh') {
            $whereCond = "h.obi_sendpick >= $1::timestamp AND h.obi_sendpick < ($2::date + INTERVAL '1 day') AND h.obi_recid = '1' AND NOT EXISTS (SELECT 1 FROM tbtr_obi_d d2 WHERE d2.obi_tgltrans = h.obi_tgltrans AND d2.obi_notrans = h.obi_notrans AND d2.obi_picker IS NOT NULL AND d2.obi_picker <> '')";
        } elseif ($type === 'sedang') {
            $whereCond = "h.obi_sendpick >= $1::timestamp AND h.obi_sendpick < ($2::date + INTERVAL '1 day') AND h.obi_recid = '1' AND EXISTS (SELECT 1 FROM tbtr_obi_d d2 WHERE d2.obi_tgltrans = h.obi_tgltrans AND d2.obi_notrans = h.obi_notrans AND d2.obi_picker IS NOT NULL AND d2.obi_picker <> '')";
        } elseif ($type === 'selesai_pick') {
            $whereCond = "h.obi_selesaipick >= $1::timestamp AND h.obi_selesaipick < ($2::date + INTERVAL '1 day') AND h.obi_recid IN ('2','3','4','5','6','7')";
        } elseif ($type === 'selesai_pack') {
            $whereCond = "(h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%') AND EXISTS (SELECT 1 FROM tbtr_obi_d d2 WHERE d2.obi_tgltrans = h.obi_tgltrans AND d2.obi_notrans = h.obi_notrans AND d2.obi_pick_dt >= $1::timestamp AND d2.obi_pick_dt < ($2::date + INTERVAL '1 day') AND d2.obi_close_dt IS NOT NULL) AND EXISTS (SELECT 1 FROM tbtr_packing_obi p2 WHERE p2.pobi_tgltransaksi = h.obi_tgltrans AND p2.pobi_notransaksi = h.obi_notrans AND NULLIF(TRIM(p2.pobi_create_by), '') IS NOT NULL)";
        } else {
            echo json_encode(['ok' => false, 'error' => 'Tipe KPI tidak dikenal']);
            exit;
        }
    }

    $sql = "
        SELECT
            CASE
                WHEN h.obi_recid IS NULL THEN 'SEND HH'
                WHEN h.obi_recid = '1' THEN 'SIAP PICKING'
                WHEN h.obi_recid = '2' THEN 'SIAP PACKING'
                WHEN h.obi_recid = '3' THEN 'SIAP DSP'
                WHEN h.obi_recid = '4' THEN 'KONFIRMASI BAYAR'
                WHEN h.obi_recid = '5' THEN 'SIAP STRUK'
                WHEN h.obi_recid = '6' THEN 'SELESAI STRUK'
                ELSE 'LAINNYA'
            END AS status,
            CASE WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'AMBIL DI SPI' ELSE 'COD' END AS jenis_kirim,
            h.obi_nopb AS trx,
            TO_CHAR(h.obi_tglpb, 'DD-MM-YYYY') AS tglpb_fmt,
            COUNT(d.obi_prdcd)::int AS jumlh_item,
            MAX(NULLIF(TRIM(d.obi_picker), '')) AS picker,
            MAX(NULLIF(TRIM(p.pobi_create_by), '')) AS packer,
            TO_CHAR(MIN(d.obi_pick_dt), 'HH24:MI:SS') AS mulai_pick,
            TO_CHAR(MAX(d.obi_close_dt), 'HH24:MI:SS') AS selesai_pick,
            ROUND(COALESCE(h.obi_realorder, 0) + COALESCE(h.obi_realppn, 0))::numeric AS rp,
            ROUND(SUM(COALESCE(d.obi_qtyrealisasi, 0))::numeric / NULLIF(SUM(COALESCE(d.obi_qtyorder, 0)), 0) * 100, 2) AS sl_pct,
            COUNT(CASE WHEN COALESCE(d.obi_qtyrealisasi, 0) < COALESCE(d.obi_qtyorder, 0) THEN 1 END)::int AS item_kurang
        FROM tbtr_obi_h h
        LEFT JOIN tbtr_obi_d d ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
        LEFT JOIN LATERAL (
            SELECT MAX(NULLIF(TRIM(pobi_create_by), '')) AS pobi_create_by
            FROM tbtr_packing_obi
            WHERE pobi_tgltransaksi = h.obi_tgltrans AND pobi_notransaksi = h.obi_notrans
        ) p ON TRUE
        WHERE h.obi_tgltrans >= ($1::date - INTERVAL '30 days')
          AND h.obi_tgltrans < ($2::date + INTERVAL '2 days')
          AND $whereCond
          $jenisSql
        GROUP BY h.obi_recid, h.obi_kdekspedisi, h.obi_nopb, h.obi_tglpb, h.obi_realorder, h.obi_realppn
        ORDER BY MIN(d.obi_pick_dt) DESC NULLS LAST, h.obi_nopb ASC
        LIMIT 500
    ";

    $res = pg_query_params($conn, $sql, [$tanggal1, $tanggal2]);
    if (!$res) {
        echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
        exit;
    }
    $rows = [];
    while ($r = pg_fetch_assoc($res)) $rows[] = $r;
    echo json_encode(['ok' => true, 'data' => $rows]);
    exit;
}

/* ══════════════════════════════════════════════════════════════════
   5. DETAIL PER JAM / PER TANGGAL / TOTAL PB PERSONIL
   ══════════════════════════════════════════════════════════════════ */
if ($action === 'hour_detail') {
    $jam  = isset($_GET['jam']) ? (int)$_GET['jam'] : -1;
    $mode = $_GET['mode'] ?? 'all';
    if ($username === '' || $jam < -1 || $jam > 23) {
        echo json_encode(['ok' => false, 'error' => 'Parameter username atau jam tidak valid']);
        exit;
    }

    $isAllUsers = ($username === '__ALL__');
    $userWhere = $isAllUsers ? 'TRUE' : "(NULLIF(TRIM(d.obi_picker), '') = $1 OR p.pobi_create_by = $1)";

    $sql = "
        WITH base AS (
            SELECT
                CASE
                    WHEN h.obi_recid IS NULL THEN 'SEND HH'
                    WHEN h.obi_recid = '1' THEN 'SIAP PICKING'
                    WHEN h.obi_recid = '2' THEN 'SIAP PACKING'
                    WHEN h.obi_recid = '3' THEN 'SIAP DSP'
                    WHEN h.obi_recid = '4' THEN 'KONFIRMASI BAYAR'
                    WHEN h.obi_recid = '5' THEN 'SIAP STRUK'
                    WHEN h.obi_recid = '6' THEN 'SELESAI STRUK'
                    ELSE 'LAINNYA'
                END AS status,
                CASE WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'AMBIL DI SPI' ELSE 'COD' END AS jenis_kirim,
                h.obi_nopb AS trx,
                TO_CHAR(h.obi_tglpb, 'DD-MM-YYYY') AS tglpb_fmt,
                NULLIF(TRIM(d.obi_picker), '') AS picker,
                p.pobi_create_by AS packer,
                COUNT(d.obi_prdcd)::int AS jumlh_item,
                TO_CHAR(MIN(d.obi_pick_dt), 'HH24:MI:SS') AS mulai_pick,
                TO_CHAR(MAX(d.obi_close_dt), 'HH24:MI:SS') AS selesai_pick,
                TO_CHAR(MIN(d.obi_scan_dt), 'HH24:MI:SS') AS mulai_scan,
                TO_CHAR(MAX(d.obi_closescan_dt), 'HH24:MI:SS') AS selesai_scan,
                EXTRACT(HOUR FROM MIN(d.obi_pick_dt))::int AS pick_hour,
                EXTRACT(HOUR FROM COALESCE(MIN(d.obi_scan_dt), MIN(d.obi_pick_dt)))::int AS pack_hour,
                ROUND(COALESCE(h.obi_realorder, 0) + COALESCE(h.obi_realppn, 0))::numeric AS rp,
                ROUND(SUM(COALESCE(d.obi_qtyrealisasi, 0))::numeric / NULLIF(SUM(COALESCE(d.obi_qtyorder, 0)), 0) * 100, 2) AS sl_pct,
                COUNT(CASE WHEN COALESCE(d.obi_qtyrealisasi, 0) < COALESCE(d.obi_qtyorder, 0) THEN 1 END)::int AS item_kurang
            FROM tbtr_obi_h h
            JOIN tbtr_obi_d d ON h.obi_tgltrans = d.obi_tgltrans AND h.obi_notrans = d.obi_notrans
            LEFT JOIN LATERAL (
                SELECT MAX(NULLIF(TRIM(pobi_create_by), '')) AS pobi_create_by
                FROM tbtr_packing_obi
                WHERE pobi_tgltransaksi = h.obi_tgltrans AND pobi_notransaksi = h.obi_notrans
            ) p ON TRUE
            WHERE h.obi_tgltrans >= ($2::date - INTERVAL '30 days')
              AND h.obi_tgltrans < ($3::date + INTERVAL '2 days')
              AND $userWhere
              AND d.obi_pick_dt >= $2::timestamp
              AND d.obi_pick_dt < ($3::date + INTERVAL '1 day')
              AND d.obi_close_dt IS NOT NULL
              AND (h.obi_recid IS NULL OR h.obi_recid NOT LIKE 'B%')
              $jenisSql
            GROUP BY h.obi_recid, h.obi_kdekspedisi, h.obi_nopb, h.obi_tglpb, NULLIF(TRIM(d.obi_picker), ''), p.pobi_create_by, h.obi_realorder, h.obi_realppn
        )
        SELECT
            *,
            CASE
                WHEN $1 = '__ALL__' THEN 'ALL'
                WHEN picker = $1 AND packer = $1 THEN 'PICK & PACK'
                WHEN picker = $1 THEN 'PICKER'
                ELSE 'PACKER'
            END AS role_user
        FROM base
        WHERE (
            ($5 = -1 AND (
                ($4 = 'pick' AND ($1 = '__ALL__' OR picker = $1) AND picker IS NOT NULL)
                OR ($4 = 'pack' AND ($1 = '__ALL__' OR packer = $1) AND packer IS NOT NULL)
                OR ($4 = 'all' AND ($1 = '__ALL__' OR picker = $1 OR packer = $1))
            ))
            OR ($5 >= 0 AND (
                ($4 = 'pick' AND ($1 = '__ALL__' OR picker = $1) AND picker IS NOT NULL AND pick_hour = $5)
                OR ($4 = 'pack' AND ($1 = '__ALL__' OR packer = $1) AND packer IS NOT NULL AND pack_hour = $5)
                OR ($4 = 'all' AND (
                    (($1 = '__ALL__' OR picker = $1) AND picker IS NOT NULL AND pick_hour = $5)
                    OR (($1 = '__ALL__' OR packer = $1) AND packer IS NOT NULL AND pack_hour = $5)
                ))
            ))
        )
        ORDER BY mulai_pick ASC, trx ASC
        LIMIT 500
    ";

    $res = pg_query_params($conn, $sql, [$username, $tanggal1, $tanggal2, $mode, $jam]);
    if (!$res) {
        echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
        exit;
    }
    $rows = [];
    $hourlyMap = [];
    while ($r = pg_fetch_assoc($res)) {
        $rows[] = $r;
        $isPick = $isAllUsers ? ($r['picker'] !== null) : ($r['picker'] === $username);
        $isPack = $isAllUsers ? ($r['packer'] !== null) : ($r['packer'] === $username);
        $isAmb  = ($r['jenis_kirim'] === 'AMBIL DI SPI');
        $itm    = (int)$r['jumlh_item'];
        if ($isPick && $r['pick_hour'] !== null) {
            $jh = (int)$r['pick_hour'];
            if (!isset($hourlyMap[$jh])) $hourlyMap[$jh] = ['jam' => $jh, 'jam_label' => sprintf('%02d:00 - %02d:00', $jh, $jh + 1), 'pick_pb' => 0, 'pick_amb' => 0, 'pick_cod' => 0, 'pick_item' => 0, 'pack_pb' => 0, 'pack_item' => 0];
            $hourlyMap[$jh]['pick_pb']++;
            if ($isAmb) $hourlyMap[$jh]['pick_amb']++; else $hourlyMap[$jh]['pick_cod']++;
            $hourlyMap[$jh]['pick_item'] += $itm;
        }
        if ($isPack && $r['pack_hour'] !== null) {
            $jh = (int)$r['pack_hour'];
            if (!isset($hourlyMap[$jh])) $hourlyMap[$jh] = ['jam' => $jh, 'jam_label' => sprintf('%02d:00 - %02d:00', $jh, $jh + 1), 'pick_pb' => 0, 'pick_amb' => 0, 'pick_cod' => 0, 'pick_item' => 0, 'pack_pb' => 0, 'pack_item' => 0];
            $hourlyMap[$jh]['pack_pb']++;
            $hourlyMap[$jh]['pack_item'] += $itm;
        }
    }
    ksort($hourlyMap);
    echo json_encode(['ok' => true, 'hourly' => array_values($hourlyMap), 'data' => $rows]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Action tidak dikenal']);
