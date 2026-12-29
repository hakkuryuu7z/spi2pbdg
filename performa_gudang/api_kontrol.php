<?php
require_once '../connection/index.php';
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Jakarta');

$action   = $_GET['action'] ?? 'summary';
$module   = $_GET['module'] ?? 'slp';
$tanggal1 = $_GET['tanggal1'] ?? date('Y-m-d');
$tanggal2 = $_GET['tanggal2'] ?? date('Y-m-d');
$tanggal  = $_GET['tanggal'] ?? '';
$nocache  = ($_GET['nocache'] ?? '0') === '1';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal1)) $tanggal1 = date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal2)) $tanggal2 = date('Y-m-d');
if ($tanggal1 > $tanggal2) {
    $tmp = $tanggal1;
    $tanggal1 = $tanggal2;
    $tanggal2 = $tmp;
}
if ($tanggal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal1 = $tanggal;
    $tanggal2 = $tanggal;
}

function ctrlFetchAll($res) {
    $rows = [];
    if ($res) {
        while ($r = pg_fetch_assoc($res)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function pctStr($num, $den) {
    if ($den <= 0) return 0.0;
    return round(($num / $den) * 100, 1);
}

/* ══════════════════════════════════════════════════════════════════
   1. SUMMARY & DAILY REKAP FOR ALL 10 MODULES
   ══════════════════════════════════════════════════════════════════ */
if ($action === 'summary') {
    $cacheDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'spi2pbdg_performa_gudang_v2';
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0777, true);
    $todayStr = date('Y-m-d');
    $cacheTtl = ($tanggal2 < $todayStr) ? 600 : 30;
    $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . "kontrol_{$tanggal1}_{$tanggal2}.json";

    if (!$nocache && is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
        $raw = @file_get_contents($cacheFile);
        if ($raw !== false) {
            $dec = json_decode($raw, true);
            if (is_array($dec) && !empty($dec['ok'])) {
                $dec['cached'] = true;
                echo json_encode($dec);
                exit;
            }
        }
    }

    // Build calendar date list [tanggal1 .. tanggal2]
    $dates = [];
    $cur = strtotime($tanggal1);
    $end = strtotime($tanggal2);
    // Cap generated calendar series to 92 days max for UI sanity
    if (($end - $cur) > 92 * 86400) {
        $cur = $end - 92 * 86400;
        $tanggal1 = date('Y-m-d', $cur);
    }
    while ($cur <= $end) {
        $iso = date('Y-m-d', $cur);
        $dates[$iso] = date('d M Y', $cur);
        $cur = strtotime('+1 day', $cur);
    }

    // A. SLP Daily Rekap (tbtr_slp)
    $sqlSlp = "
        SELECT
            TO_CHAR(DATE_TRUNC('day', slp_create_dt), 'YYYY-MM-DD') AS tgl,
            COUNT(slp_id)::int AS jml_slp,
            COUNT(*) FILTER (WHERE slp_flag IS NULL)::int AS belum_realisasi,
            COUNT(*) FILTER (WHERE slp_flag = 'C')::int AS batal,
            COUNT(*) FILTER (WHERE slp_flag = 'P')::int AS sudah_realisasi
        FROM tbtr_slp
        WHERE slp_create_dt >= $1::timestamp
          AND slp_create_dt < ($2::date + INTERVAL '1 day')
          AND slp_id IS NOT NULL
        GROUP BY 1
    ";
    $slpMap = [];
    foreach (ctrlFetchAll(pg_query_params($conn, $sqlSlp, [$tanggal1, $tanggal2])) as $r) {
        $slpMap[$r['tgl']] = $r;
    }

    // B. SPB Daily Rekap — Single Pass for all 4 SPB categories (tbtr_antrianspb)
    $sqlSpb = "
        SELECT
            TO_CHAR(DATE_TRUNC('day', spb_create_dt), 'YYYY-MM-DD') AS tgl,
            CASE
                WHEN SUBSTRING(spb_lokasitujuan, 1, 1) IN ('D', 'G') THEN 'spb_gudang'
                WHEN (spb_lokasiasal LIKE '%S.C%' OR spb_lokasiasal LIKE '%S.K%') THEN 'spb_sk_cks'
                WHEN spb_lokasiasal LIKE '%C%' THEN 'spb_sk_noncks'
                ELSE 'spb_toko'
            END AS kat,
            COUNT(spb_id)::int AS total,
            COUNT(*) FILTER (WHERE spb_recordid = '2')::int AS batal,
            COUNT(*) FILTER (WHERE spb_recordid IS NULL)::int AS belum_turun,
            COUNT(*) FILTER (WHERE spb_recordid = '3')::int AS blm_realisasi,
            COUNT(*) FILTER (WHERE spb_recordid = '1')::int AS sdh_realisasi
        FROM tbtr_antrianspb
        WHERE spb_create_dt >= $1::timestamp
          AND spb_create_dt < ($2::date + INTERVAL '1 day')
        GROUP BY 1, 2
    ";
    $spbMap = [
        'spb_gudang'    => [],
        'spb_toko'      => [],
        'spb_sk_cks'    => [],
        'spb_sk_noncks' => [],
    ];
    foreach (ctrlFetchAll(pg_query_params($conn, $sqlSpb, [$tanggal1, $tanggal2])) as $r) {
        $spbMap[$r['kat']][$r['tgl']] = $r;
    }

    // C. Turun Pajang Daily Rekap (union tbtr_antrianturunpajang & tbtemp_antrianturunpajang)
    $sqlStp = "
        WITH stp_union AS (
            SELECT stp_id, stp_recordid, stp_create_dt
            FROM tbtr_antrianturunpajang
            WHERE stp_create_dt >= $1::timestamp
              AND stp_create_dt < ($2::date + INTERVAL '1 day')
              AND (stp_recordid IS NULL OR stp_recordid <> '2')
            UNION
            SELECT stp_id, stp_recordid, stp_create_dt
            FROM tbtemp_antrianturunpajang
            WHERE stp_create_dt >= $1::timestamp
              AND stp_create_dt < ($2::date + INTERVAL '1 day')
              AND (stp_recordid IS NULL OR stp_recordid <> '2')
        )
        SELECT
            TO_CHAR(DATE_TRUNC('day', stp_create_dt), 'YYYY-MM-DD') AS tgl,
            COUNT(stp_id)::int AS jml_stp,
            COUNT(*) FILTER (WHERE stp_recordid IS NULL)::int AS belum_diturunkan,
            COUNT(*) FILTER (WHERE stp_recordid = '3')::int AS sudah_diturunkan
        FROM stp_union
        WHERE stp_id IS NOT NULL
        GROUP BY 1
    ";
    $stpMap = [];
    foreach (ctrlFetchAll(pg_query_params($conn, $sqlStp, [$tanggal1, $tanggal2])) as $r) {
        $stpMap[$r['tgl']] = $r;
    }

    // D. LPP vs Plano Minus & Plus — Single Pass (tbhistory_lppvsplano)
    $sqlLvp = "
        SELECT
            TO_CHAR(DATE_TRUNC('day', lvp_create_dt), 'YYYY-MM-DD') AS tgl,
            COUNT(*) FILTER (WHERE lvp_sel_qty < 0 AND lvp_display_toko IS NOT NULL AND lvp_display_omi IS NULL)::int AS min_toko,
            COUNT(*) FILTER (WHERE lvp_sel_qty < 0 AND lvp_display_toko IS NULL AND lvp_display_omi IS NOT NULL)::int AS min_gudang,
            COUNT(*) FILTER (WHERE lvp_sel_qty < 0 AND lvp_display_toko IS NOT NULL AND lvp_display_omi IS NOT NULL)::int AS min_both,
            COUNT(*) FILTER (WHERE lvp_sel_qty > 0 AND lvp_display_toko IS NOT NULL AND lvp_display_omi IS NULL)::int AS plus_toko,
            COUNT(*) FILTER (WHERE lvp_sel_qty > 0 AND lvp_display_toko IS NULL AND lvp_display_omi IS NOT NULL)::int AS plus_gudang,
            COUNT(*) FILTER (WHERE lvp_sel_qty > 0 AND lvp_display_toko IS NOT NULL AND lvp_display_omi IS NOT NULL)::int AS plus_both
        FROM tbhistory_lppvsplano
        WHERE lvp_create_dt >= $1::timestamp
          AND lvp_create_dt < ($2::date + INTERVAL '1 day')
          AND lvp_sel_qty <> 0
          AND lvp_keterangan = 'ADA PLANO'
        GROUP BY 1
    ";
    $lvpMap = [];
    foreach (ctrlFetchAll(pg_query_params($conn, $sqlLvp, [$tanggal1, $tanggal2])) as $r) {
        $lvpMap[$r['tgl']] = $r;
    }

    // E. Plano Minus Gudang & Toko — Single Pass (tbhistory_sarapan_planominus)
    $sqlPlm = "
        SELECT
            TO_CHAR(DATE_TRUNC('day', p.plm_create_dt), 'YYYY-MM-DD') AS tgl,
            COUNT(p.plm_rak) FILTER (WHERE p.plm_jenis = 'Gudang')::int AS gudang_qty,
            COUNT(p.plm_rak) FILTER (WHERE p.plm_jenis = 'Toko')::int AS toko_qty
        FROM tbhistory_sarapan_planominus p
        LEFT JOIN tbmaster_prodmast prd ON p.plm_plu = prd.prd_prdcd
        WHERE p.plm_create_dt >= $1::timestamp
          AND p.plm_create_dt < ($2::date + INTERVAL '1 day')
          AND p.plm_qtyplano < 0
          AND COALESCE(prd.prd_kodedivisi, '0') <> '4'
          AND p.plm_plu IS NOT NULL
        GROUP BY 1
    ";
    $plmMap = [];
    foreach (ctrlFetchAll(pg_query_params($conn, $sqlPlm, [$tanggal1, $tanggal2])) as $r) {
        $plmMap[$r['tgl']] = $r;
    }

    // Assemble daily series & totals for each of the 10 modules
    $rekap = [
        'slp'                => [],
        'spb_gudang'         => [],
        'spb_toko'           => [],
        'spb_sk_cks'         => [],
        'spb_sk_noncks'      => [],
        'turun_pajang'       => [],
        'lpp_minus'          => [],
        'lpp_plus'           => [],
        'plano_minus_gudang' => [],
        'plano_minus_toko'   => [],
    ];

    $totSlp = ['total' => 0, 'belum' => 0, 'batal' => 0, 'sudah' => 0];
    $totSpb = [
        'spb_gudang'    => ['total' => 0, 'batal' => 0, 'belum_turun' => 0, 'blm_realisasi' => 0, 'sdh_realisasi' => 0],
        'spb_toko'      => ['total' => 0, 'batal' => 0, 'belum_turun' => 0, 'blm_realisasi' => 0, 'sdh_realisasi' => 0],
        'spb_sk_cks'    => ['total' => 0, 'batal' => 0, 'belum_turun' => 0, 'blm_realisasi' => 0, 'sdh_realisasi' => 0],
        'spb_sk_noncks' => ['total' => 0, 'batal' => 0, 'belum_turun' => 0, 'blm_realisasi' => 0, 'sdh_realisasi' => 0],
    ];
    $totStp = ['total' => 0, 'belum' => 0, 'sudah' => 0];

    $latestLvpDate = $tanggal2;
    $latestPlmDate = $tanggal2;

    foreach ($dates as $iso => $lbl) {
        // 1. SLP
        $s = $slpMap[$iso] ?? null;
        $sJml   = (int)($s['jml_slp'] ?? 0);
        $sBelum = (int)($s['belum_realisasi'] ?? 0);
        $sBatal = (int)($s['batal'] ?? 0);
        $sSudah = (int)($s['sudah_realisasi'] ?? 0);
        $totSlp['total'] += $sJml;
        $totSlp['belum'] += $sBelum;
        $totSlp['batal'] += $sBatal;
        $totSlp['sudah'] += $sSudah;
        $rekap['slp'][] = [
            'tgl' => $iso,
            'tgl_label' => $lbl,
            'total' => $sJml,
            'belum' => $sBelum,
            'batal' => $sBatal,
            'sudah' => $sSudah,
            'pct' => pctStr($sSudah, $sJml),
        ];

        // 2-5. SPB categories
        foreach (['spb_gudang', 'spb_toko', 'spb_sk_cks', 'spb_sk_noncks'] as $sk) {
            $sp = $spbMap[$sk][$iso] ?? null;
            $pTot = (int)($sp['total'] ?? 0);
            $pBat = (int)($sp['batal'] ?? 0);
            $pBlt = (int)($sp['belum_turun'] ?? 0);
            $pBlr = (int)($sp['blm_realisasi'] ?? 0);
            $pSdh = (int)($sp['sdh_realisasi'] ?? 0);
            $totSpb[$sk]['total']         += $pTot;
            $totSpb[$sk]['batal']         += $pBat;
            $totSpb[$sk]['belum_turun']   += $pBlt;
            $totSpb[$sk]['blm_realisasi'] += $pBlr;
            $totSpb[$sk]['sdh_realisasi'] += $pSdh;
            $rekap[$sk][] = [
                'tgl' => $iso,
                'tgl_label' => $lbl,
                'total' => $pTot,
                'batal' => $pBat,
                'belum_turun' => $pBlt,
                'blm_realisasi' => $pBlr,
                'sdh_realisasi' => $pSdh,
                'pct' => pctStr($pSdh, $pTot),
            ];
        }

        // 6. Turun Pajang
        $st = $stpMap[$iso] ?? null;
        $tJml   = (int)($st['jml_stp'] ?? 0);
        $tBelum = (int)($st['belum_diturunkan'] ?? 0);
        $tSudah = (int)($st['sudah_diturunkan'] ?? 0);
        $totStp['total'] += $tJml;
        $totStp['belum'] += $tBelum;
        $totStp['sudah'] += $tSudah;
        $rekap['turun_pajang'][] = [
            'tgl' => $iso,
            'tgl_label' => $lbl,
            'total' => $tJml,
            'belum' => $tBelum,
            'sudah' => $tSudah,
            'pct' => pctStr($tSudah, $tJml),
        ];

        // 7-8. LPP vs Plano Minus & Plus
        $lv = $lvpMap[$iso] ?? null;
        if ($lv) $latestLvpDate = $iso;
        $mGud = (int)($lv['min_gudang'] ?? 0);
        $mTok = (int)($lv['min_toko'] ?? 0);
        $mBth = (int)($lv['min_both'] ?? 0);
        $rekap['lpp_minus'][] = [
            'tgl' => $iso,
            'tgl_label' => $lbl,
            'gudang' => $mGud,
            'toko' => $mTok,
            'toko_gudang' => $mBth,
            'total' => $mGud + $mTok + $mBth,
        ];

        $pGud = (int)($lv['plus_gudang'] ?? 0);
        $pTok = (int)($lv['plus_toko'] ?? 0);
        $pBth = (int)($lv['plus_both'] ?? 0);
        $rekap['lpp_plus'][] = [
            'tgl' => $iso,
            'tgl_label' => $lbl,
            'gudang' => $pGud,
            'toko' => $pTok,
            'toko_gudang' => $pBth,
            'total' => $pGud + $pTok + $pBth,
        ];

        // 9-10. Plano Minus Gudang & Toko
        $pm = $plmMap[$iso] ?? null;
        if ($pm) $latestPlmDate = $iso;
        $pmGud = (int)($pm['gudang_qty'] ?? 0);
        $pmTok = (int)($pm['toko_qty'] ?? 0);
        $rekap['plano_minus_gudang'][] = [
            'tgl' => $iso,
            'tgl_label' => $lbl,
            'total' => $pmGud,
        ];
        $rekap['plano_minus_toko'][] = [
            'tgl' => $iso,
            'tgl_label' => $lbl,
            'total' => $pmTok,
        ];
    }

    $totSlp['pct'] = pctStr($totSlp['sudah'], $totSlp['total']);
    foreach ($totSpb as $k => &$v) {
        $v['pct'] = pctStr($v['sdh_realisasi'], $v['total']);
    }
    unset($v);
    $totStp['pct'] = pctStr($totStp['sudah'], $totStp['total']);

    // Snapshot values for LPP vs Plano & Plano Minus use latest snapshot date within range (defaults to tanggal2)
    $lvSnap = $lvpMap[$latestLvpDate] ?? [];
    $pmSnap = $plmMap[$latestPlmDate] ?? [];

    $snapLppMinus = [
        'snap_date'   => $latestLvpDate,
        'snap_label'  => date('d M Y', strtotime($latestLvpDate)),
        'gudang'      => (int)($lvSnap['min_gudang'] ?? 0),
        'toko'        => (int)($lvSnap['min_toko'] ?? 0),
        'toko_gudang' => (int)($lvSnap['min_both'] ?? 0),
    ];
    $snapLppMinus['total'] = $snapLppMinus['gudang'] + $snapLppMinus['toko'] + $snapLppMinus['toko_gudang'];

    $snapLppPlus = [
        'snap_date'   => $latestLvpDate,
        'snap_label'  => date('d M Y', strtotime($latestLvpDate)),
        'gudang'      => (int)($lvSnap['plus_gudang'] ?? 0),
        'toko'        => (int)($lvSnap['plus_toko'] ?? 0),
        'toko_gudang' => (int)($lvSnap['plus_both'] ?? 0),
    ];
    $snapLppPlus['total'] = $snapLppPlus['gudang'] + $snapLppPlus['toko'] + $snapLppPlus['toko_gudang'];

    $snapPlanoMinus = [
        'snap_date'  => $latestPlmDate,
        'snap_label' => date('d M Y', strtotime($latestPlmDate)),
        'gudang'     => (int)($pmSnap['gudang_qty'] ?? 0),
        'toko'       => (int)($pmSnap['toko_qty'] ?? 0),
    ];

    $payload = [
        'ok'       => true,
        'cached'   => false,
        'tanggal1' => $tanggal1,
        'tanggal2' => $tanggal2,
        'totals'   => [
            'slp'            => $totSlp,
            'spb_gudang'     => $totSpb['spb_gudang'],
            'spb_toko'       => $totSpb['spb_toko'],
            'spb_sk_cks'     => $totSpb['spb_sk_cks'],
            'spb_sk_noncks'  => $totSpb['spb_sk_noncks'],
            'turun_pajang'   => $totStp,
            'lpp_minus'      => $snapLppMinus,
            'lpp_plus'       => $snapLppPlus,
            'plano_minus'    => $snapPlanoMinus,
        ],
        'rekap'    => $rekap,
    ];

    @file_put_contents($cacheFile, json_encode($payload));
    echo json_encode($payload);
    exit;
}

/* ══════════════════════════════════════════════════════════════════
   2. DETAIL DRILLDOWN FOR EACH OF THE 10 MODULES
   ══════════════════════════════════════════════════════════════════ */
if ($action === 'detail') {
    // 1. SLP Detail (slp.sql)
    if ($module === 'slp') {
        $sql = "
            SELECT
                s.slp_id,
                TO_CHAR(s.slp_create_dt, 'DD-MM-YYYY HH24:MI:SS') AS create_dt,
                CONCAT_WS('.', NULLIF(TRIM(s.slp_koderak), ''), NULLIF(TRIM(s.slp_kodesubrak), ''), NULLIF(TRIM(s.slp_tiperak), ''), NULLIF(TRIM(s.slp_shelvingrak), ''), NULLIF(TRIM(s.slp_nourut::text), '')) AS lokasi,
                s.slp_prdcd AS plu,
                COALESCE(s.slp_deskripsi, '-') AS deskripsi,
                COALESCE(s.slp_qtycrt, 0)::numeric AS ctn,
                (COALESCE(s.slp_qtypcs, 0) - (COALESCE(s.slp_qtycrt, 0) * COALESCE(s.slp_frac, 1)))::numeric AS pcs,
                COALESCE(TO_CHAR(s.slp_expdate, 'DD-MM-YYYY'), '-') AS exp_date,
                CASE
                    WHEN s.slp_flag = 'C' THEN 'BATAL'
                    WHEN s.slp_flag = 'P' THEN 'SUDAH'
                    ELSE 'BELUM'
                END AS status,
                CASE WHEN s.slp_flag = 'P' THEN TO_CHAR(s.slp_modify_dt, 'DD-MM-YYYY HH24:MI:SS') ELSE '-' END AS jam_realisasi,
                COALESCE(NULLIF(TRIM(u.username), ''), NULLIF(TRIM(s.slp_modify_by), ''), '-') AS user_hh
            FROM tbtr_slp s
            LEFT JOIN tbmaster_user u ON s.slp_modify_by = u.userid
            WHERE s.slp_create_dt >= $1::timestamp
              AND s.slp_create_dt < ($2::date + INTERVAL '1 day')
              AND s.slp_id IS NOT NULL
            ORDER BY
                CASE WHEN s.slp_flag IS NULL THEN 0 WHEN s.slp_flag = 'P' THEN 1 ELSE 2 END,
                s.slp_create_dt DESC,
                s.slp_id DESC
            LIMIT 1000
        ";
        $res = pg_query_params($conn, $sql, [$tanggal1, $tanggal2]);
        if (!$res) {
            echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
            exit;
        }
        echo json_encode(['ok' => true, 'module' => $module, 'tanggal1' => $tanggal1, 'tanggal2' => $tanggal2, 'data' => ctrlFetchAll($res)]);
        exit;
    }

    // 2-5. SPB Detail (spb_gudang.sql, spb_toko.sql, spb_toko_sk_cks.sql, spb_toko_sk_noncks.sql, or spb_all_toko)
    if (in_array($module, ['spb_gudang', 'spb_toko', 'spb_sk_cks', 'spb_sk_noncks', 'spb_all_toko'], true)) {
        $lokCond = "lok IN ('D', 'G')";
        if ($module === 'spb_toko')      $lokCond = "lok = 'R'";
        if ($module === 'spb_sk_cks')    $lokCond = "lok = 'R-CKS'";
        if ($module === 'spb_sk_noncks') $lokCond = "lok = 'R-NONCKS'";
        if ($module === 'spb_all_toko')  $lokCond = "lok IN ('R', 'R-CKS', 'R-NONCKS')";

        $sql = "
            SELECT * FROM (
                SELECT
                    a.spb_id,
                    TO_CHAR(a.spb_create_dt, 'DD-MM-YYYY HH24:MI:SS') AS create_dt,
                    a.spb_create_dt AS raw_dt,
                    CASE
                        WHEN SUBSTRING(a.spb_lokasitujuan, 1, 1) = 'D' THEN 'D'
                        WHEN SUBSTRING(a.spb_lokasitujuan, 1, 1) = 'G' THEN 'G'
                        WHEN (a.spb_lokasiasal LIKE '%S.C%' OR a.spb_lokasiasal LIKE '%S.K%') THEN 'R-CKS'
                        WHEN a.spb_lokasiasal LIKE '%C%' THEN 'R-NONCKS'
                        ELSE 'R'
                    END AS lok,
                    COALESCE(a.spb_lokasiasal, '-') AS lokasi_asal,
                    COALESCE(a.spb_lokasitujuan, '-') AS lokasi_tujuan,
                    a.spb_prdcd AS plu,
                    COALESCE(p.prd_deskripsipanjang, a.spb_deskripsi, '-') AS deskripsi,
                    COALESCE(a.spb_minus, a.spb_qty, 0)::numeric AS qty_spb,
                    COALESCE(a.spb_jenis, '-') AS jenis,
                    CASE
                        WHEN a.spb_recordid = '2' THEN 'BATAL'
                        WHEN a.spb_recordid IS NULL THEN 'BELUM TURUN'
                        WHEN a.spb_recordid = '3' THEN 'BLM REALISASI'
                        WHEN a.spb_recordid = '1' THEN 'REALISASI'
                        ELSE 'LAINNYA'
                    END AS status,
                    COALESCE(TO_CHAR(a.spb_jamturun, 'HH24:MI:SS'), '-') AS jam_turun,
                    COALESCE(TO_CHAR(a.spb_jamrealisasi, 'HH24:MI:SS'), '-') AS jam_realisasi,
                    COALESCE(a.spb_modify_by, '-') AS id_hh,
                    COALESCE(NULLIF(TRIM(u.username), ''), NULLIF(TRIM(a.spb_modify_by), ''), '-') AS user_hh
                FROM tbtr_antrianspb a
                LEFT JOIN tbmaster_prodmast p ON a.spb_prdcd = p.prd_prdcd
                LEFT JOIN tbmaster_user u ON a.spb_modify_by = u.userid
                WHERE a.spb_create_dt >= $1::timestamp
                  AND a.spb_create_dt < ($2::date + INTERVAL '1 day')
            ) sub
            WHERE $lokCond
            ORDER BY
                CASE WHEN status = 'BELUM TURUN' THEN 0 WHEN status = 'BLM REALISASI' THEN 1 WHEN status = 'REALISASI' THEN 2 ELSE 3 END,
                raw_dt DESC,
                spb_id DESC
            LIMIT 1000
        ";
        $res = pg_query_params($conn, $sql, [$tanggal1, $tanggal2]);
        if (!$res) {
            echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
            exit;
        }
        echo json_encode(['ok' => true, 'module' => $module, 'tanggal1' => $tanggal1, 'tanggal2' => $tanggal2, 'data' => ctrlFetchAll($res)]);
        exit;
    }

    // 6. Turun Pajang Detail (turun_pajang.sql)
    if ($module === 'turun_pajang') {
        $sql = "
            WITH stp_union AS (
                SELECT stp_id, stp_prdcd, stp_lokasi, stp_deskripsi, stp_qty, stp_frac, stp_batasturunpajang, stp_create_by, stp_create_dt, stp_modify_by, stp_modify_dt, stp_nodoc, stp_recordid
                FROM tbtr_antrianturunpajang
                WHERE stp_create_dt >= $1::timestamp AND stp_create_dt < ($2::date + INTERVAL '1 day')
                  AND (stp_recordid IS NULL OR stp_recordid <> '2')
                UNION
                SELECT stp_id, stp_prdcd, stp_lokasi, stp_deskripsi, stp_qty, stp_frac, stp_batasturunpajang, stp_create_by, stp_create_dt, stp_modify_by, stp_modify_dt, stp_nodoc, stp_recordid
                FROM tbtemp_antrianturunpajang
                WHERE stp_create_dt >= $1::timestamp AND stp_create_dt < ($2::date + INTERVAL '1 day')
                  AND (stp_recordid IS NULL OR stp_recordid <> '2')
            )
            SELECT
                stp_id,
                COALESCE(stp_nodoc, '-') AS nodoc,
                COALESCE(stp_lokasi, '-') AS lokasi,
                stp_prdcd AS plu,
                COALESCE(stp_deskripsi, '-') AS deskripsi,
                COALESCE(stp_qty, 0)::numeric AS qty,
                COALESCE(stp_frac, 1)::numeric AS frac,
                COALESCE(stp_batasturunpajang::text, '-') AS batas_turun,
                COALESCE(stp_create_by, '-') AS create_by,
                TO_CHAR(stp_create_dt, 'DD-MM-YYYY HH24:MI:SS') AS create_dt,
                COALESCE(stp_modify_by, '-') AS modify_by,
                COALESCE(TO_CHAR(stp_modify_dt, 'DD-MM-YYYY HH24:MI:SS'), '-') AS modify_dt,
                CASE WHEN stp_recordid = '3' THEN 'SUDAH' ELSE 'BELUM' END AS status
            FROM stp_union
            ORDER BY CASE WHEN stp_recordid IS NULL THEN 0 ELSE 1 END, stp_create_dt DESC
            LIMIT 1000
        ";
        $res = pg_query_params($conn, $sql, [$tanggal1, $tanggal2]);
        if (!$res) {
            echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
            exit;
        }
        echo json_encode(['ok' => true, 'module' => $module, 'tanggal1' => $tanggal1, 'tanggal2' => $tanggal2, 'data' => ctrlFetchAll($res)]);
        exit;
    }

    // 7-8. LPP vs Plano Minus & Plus Detail (lpp_vs_plano_minus.sql & lpp_vs_plano_plus.sql)
    if ($module === 'lpp_minus' || $module === 'lpp_plus') {
        // Snapshot table: drill into a single date ($tanggal2)
        $snapDate = $tanggal2;
        $kat = ($module === 'lpp_minus') ? 'PLANO<LPP' : 'PLANO>LPP';
        $sql = "
            SELECT
                COALESCE(lvp_div, '-') AS div,
                COALESCE(lvp_dept, '-') AS dept,
                COALESCE(lvp_katb, '-') AS katb,
                COALESCE(lvp_display_toko, '-') AS display_toko,
                COALESCE(lvp_display_omi, '-') AS display_omi,
                lvp_prdcd AS plu,
                COALESCE(lvp_deskripsi, '-') AS deskripsi,
                COALESCE(lvp_unit, '-') AS unit,
                COALESCE(lvp_frac, 1)::numeric AS frac,
                COALESCE(lvp_tag, '-') AS tag,
                COALESCE(lvp_flag, '-') AS flag,
                COALESCE(lvp_acost_pcs, 0)::numeric AS acost_pcs,
                COALESCE(lvp_lpp_qty, 0)::numeric AS lpp_qty,
                COALESCE(lvp_plano_qty, 0)::numeric AS plano_qty,
                (COALESCE(lvp_plano_qty, 0) - COALESCE(lvp_lpp_qty, 0))::numeric AS selisih,
                CASE
                    WHEN lvp_display_toko IS NOT NULL AND lvp_display_omi IS NOT NULL THEN 'TOKO+GUDANG'
                    WHEN lvp_display_toko IS NULL AND lvp_display_omi IS NOT NULL THEN 'GUDANG'
                    ELSE 'TOKO'
                END AS area,
                COALESCE(lvp_picking_klik, 0)::numeric AS picking_klik,
                COALESCE(lvp_picking_omi, 0)::numeric AS picking_omi,
                COALESCE(lvp_picking_tmi, 0)::numeric AS picking_tmi,
                COALESCE(lvp_sel_qty, 0)::numeric AS selisih_murni
            FROM tbhistory_lppvsplano
            WHERE lvp_kategori = $1
              AND lvp_keterangan = 'ADA PLANO'
              AND lvp_create_dt >= $2::timestamp
              AND lvp_create_dt < ($2::date + INTERVAL '1 day')
            ORDER BY ABS(COALESCE(lvp_sel_qty, 0)) DESC, lvp_prdcd ASC
            LIMIT 1000
        ";
        $res = pg_query_params($conn, $sql, [$kat, $snapDate]);
        if (!$res) {
            echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
            exit;
        }
        echo json_encode(['ok' => true, 'module' => $module, 'tanggal1' => $snapDate, 'tanggal2' => $snapDate, 'data' => ctrlFetchAll($res)]);
        exit;
    }

    // 9-10. Plano Minus Gudang & Toko Detail (plano_minus_gudang.sql & plano_minus_toko.sql)
    if ($module === 'plano_minus_gudang' || $module === 'plano_minus_toko') {
        $snapDate = $tanggal2;
        $jenis = ($module === 'plano_minus_gudang') ? 'Gudang' : 'Toko';
        $sql = "
            SELECT
                CONCAT_WS('.', NULLIF(TRIM(p.plm_rak), ''), NULLIF(TRIM(p.plm_sub), ''), NULLIF(TRIM(p.plm_tipe), ''), NULLIF(TRIM(p.plm_shelv), '')) AS lokasi_rak,
                p.plm_jenis AS jenis,
                p.plm_plu AS plu,
                COALESCE(p.plm_desk, prd.prd_deskripsipanjang, '-') AS deskripsi,
                COALESCE(prd.prd_kodedivisi, '-') AS divisi,
                COALESCE(p.plm_qtyplano, 0)::numeric AS qty_plano,
                TO_CHAR(p.plm_create_dt, 'DD-MM-YYYY HH24:MI:SS') AS create_dt,
                COALESCE(p.plm_create_by, '-') AS create_by,
                COALESCE(TO_CHAR(p.plm_modify_dt, 'DD-MM-YYYY HH24:MI:SS'), '-') AS modify_dt,
                COALESCE(p.plm_modify_by, '-') AS modify_by
            FROM tbhistory_sarapan_planominus p
            LEFT JOIN tbmaster_prodmast prd ON p.plm_plu = prd.prd_prdcd
            WHERE p.plm_jenis = $1
              AND p.plm_create_dt >= $2::timestamp
              AND p.plm_create_dt < ($2::date + INTERVAL '1 day')
              AND p.plm_qtyplano < 0
              AND COALESCE(prd.prd_kodedivisi, '0') <> '4'
              AND p.plm_plu IS NOT NULL
            ORDER BY p.plm_qtyplano ASC, p.plm_rak ASC, p.plm_plu ASC
            LIMIT 1000
        ";
        $res = pg_query_params($conn, $sql, [$jenis, $snapDate]);
        if (!$res) {
            echo json_encode(['ok' => false, 'error' => pg_last_error($conn)]);
            exit;
        }
        echo json_encode(['ok' => true, 'module' => $module, 'tanggal1' => $snapDate, 'tanggal2' => $snapDate, 'data' => ctrlFetchAll($res)]);
        exit;
    }

    echo json_encode(['ok' => false, 'error' => 'Modul tidak dikenal']);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Action tidak dikenal']);
