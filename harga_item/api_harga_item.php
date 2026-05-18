<?php
// report_spi/api_harga_item.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Sesuaikan path connection
include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Database Error']);
    exit;
}

// Kueri Harga & Cashback Member Merah (MM) - All Kode Jual
$sql = "
SELECT 
    subs1.DIV,
    subs1.DEPT,
    subs1.KAT,
    subs1.PLU,
    subs1.DESK,
    subs1.UNIT,
    subq1.HRGMM,
    subq1.CBMM,
    subq1.HRG_NETMM
FROM (
    -- Subquery 1: Mengambil Metadata Produk Lengkap (Semua Kode Jual)
    SELECT 
        PRD_KODEDIVISI AS DIV,
        PRD_KODEDEPARTEMENT AS DEPT,
        PRD_KODEKATEGORIBARANG AS KAT,
        PRD_DESKRIPSIPANJANG AS DESK,
        PRD_PRDCD AS PLU,
        PRD_UNIT AS UNIT
    FROM TBMASTER_PRODMAST 
) subs1
LEFT JOIN (
    -- Subquery Utama untuk perhitungan harga dan cashback
    SELECT 
        PLUMM,
        HRGMM,
        CBMM,
        HRG_NETMM
    FROM (
        SELECT 
            pluN AS plumm, 
            (ROUND(HRG, 0) * MINJUALN) AS HRGMM,
            cb AS cbmm,
            ((ROUND(HRG, 0) * MINJUALN) - COALESCE(cb, 0)) AS hrg_netmm
        FROM (
            SELECT 
                pluN,
                MINJUALN,
                hrg,
                SUM((jmlcbh * cbh) + (jmlcbd * cbd)) AS CB 
            FROM (
                SELECT DISTINCT 
                    pluN,
                    MINRPHC,
                    MINJUALC,
                    MAXJUALC,
                    MAXRPHC,
                    cbd,
                    cbh,
                    MINJUALN,
                    hrg,
                    SUM(CASE 
                        WHEN COALESCE(MINRPHC, 0) <> '0' THEN 
                            CASE 
                                WHEN hrg > MAXRPHC THEN FLOOR(MAXRPHC / MINRPHC)
                                ELSE FLOOR(hrg / MINRPHC)
                            END
                        ELSE 0 
                    END) AS jmlcbh,
                    SUM(CASE 
                        WHEN COALESCE(MINJUALC, 0) <> '0' THEN 
                            CASE 
                                WHEN UNIT = 'RCG' THEN FLOOR((QTY * FRACN) / MINJUALC)
                                ELSE 
                                    CASE 
                                        WHEN qty > MAXJUALC THEN FLOOR(MAXJUALC / MINJUALC)
                                        ELSE FLOOR(qty / MINJUALC)
                                    END
                            END
                        ELSE 0 
                    END) AS jmlcbd 
                FROM (
                    SELECT 
                        PLUN,
                        FRACN,
                        UNIT,
                        MINJUALN,
                        (CASE WHEN UNIT LIKE '%RCG%' THEN (1 * MINJUALN) ELSE (FRACN * MINJUALN) END) AS QTY,
                        (CASE WHEN COALESCE(HRGP, 0) = '0' THEN HRGN ELSE HRGP END) AS HRG,
                        MINRPHC, MINJUALC, MAXJUALC, MAXRPHC, CBH, CBD
                    FROM (
                        SELECT PLUN, FRACN, UNIT, MINJUALN, HRGN, PRMD_HRGJUAL AS HRGP
                        FROM (
                            -- Tampilkan semua kode jual dari Master
                            SELECT PRD_PRDCD AS PLUN, PRD_FRAC AS FRACN, PRD_UNIT AS UNIT, 
                                   PRD_MINJUAL AS MINJUALN, PRD_HRGJUAL AS HRGN
                            FROM TBMASTER_PRODMAST
                        ) sub_master
                        LEFT JOIN (
                            -- Tampilkan semua kode jual dari Promo
                            SELECT DISTINCT PRMD_PRDCD AS PLUP, PRMD_HRGJUAL
                            FROM TBTR_PROMOMD 
                            LEFT JOIN TBTR_PROMOMD_ALOKASI ON SUBSTR(PRMD_PRDCD, 1, 6) || 0 = ALK_PRDCD
                            WHERE DATE_TRUNC('days', PRMD_TGLAWAL) <= CURRENT_DATE 
                              AND DATE_TRUNC('days', PRMD_TGLAKHIR) >= CURRENT_DATE
                              AND (CASE WHEN ALK_MEMBER = 'PLATINUM' THEN 'PLATINUM'
                                        WHEN ALK_MEMBER IN ('REGBIRUPLUS', 'REGBIRU') THEN 'BIRU'
                                        ELSE 'MERAH' END) = 'MERAH'
                        ) sub_promo ON PLUN = PLUP
                    ) sub_combined
                    LEFT JOIN (
                        SELECT 
                            cbd_prdcd AS pluC,
                            (CASE WHEN cbh_minrphprodukpromo < cbh_mintotbelanja THEN cbh_mintotbelanja
                                  WHEN cbh_minrphprodukpromo > 0 THEN cbh_minrphprodukpromo
                                  ELSE cbh_mintotbelanja END) AS minrphC,
                            cbd_minstruk AS minjuALC,
                            (CASE WHEN cbd_maxstruk > '-1' THEN 999999999 ELSE cbd_maxstruk END) AS maxjuALC,
                            (CASE WHEN cbh_maxstrkperhari = '999999' THEN 999999999 ELSE cbh_maxstrkperhari END) AS maxrphC,
                            cbh_cashback AS cbh,
                            cbd_cashback AS cbd
                        FROM tbtr_cashback_hdr 
                        LEFT JOIN tbtr_cashback_dtl ON cbh_kodepromosi = cbd_kodepromosi 
                        LEFT JOIN tbtr_cashback_alokasi ON cbh_kodepromosi = cba_kodepromosi 
                        WHERE DATE_TRUNC('days', cbh_tglakhir) >= CURRENT_DATE 
                          AND DATE_TRUNC('days', cbh_tglawal) <= CURRENT_DATE
                          AND CBH_NAMAPROMOSI NOT LIKE 'KLIK%'
                          AND (COALESCE(cba_retailer, '0') = '1' OR COALESCE(cba_silver, '0') = '1' OR 
                               COALESCE(cba_gold1, '0') = '1' OR COALESCE(cba_gold2, '0') = '1')
                          AND cbh_namapromosi NOT LIKE '%UNIQUE%' 
                          AND cbh_namapromosi NOT LIKE '%PWP%' 
                          AND COALESCE(cbd_recordid, '2') <> '1'
                    ) sub_cb ON SUBSTR(PLUN, 1, 6) || 0 = pluC
                ) sub_final_calc
                GROUP BY pluN, MINRPHC, MINJUALC, MAXJUALC, MAXRPHC, cbd, cbh, MINJUALN, hrg
            ) sub_sum
            GROUP BY pluN, MINJUALN, hrg
        ) sub_res
    ) sub_ordered
) subq1 ON subs1.PLU = subq1.PLUMM
ORDER BY subs1.DIV, subs1.DEPT, subs1.PLU
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $data[] = [
            'div'       => $row['div'],
            'dept'      => $row['dept'],
            'kat'       => $row['kat'],
            'plu'       => $row['plu'],
            'desk'      => $row['desk'],
            'unit'      => $row['unit'],
            'hrgmm'     => (float) $row['hrgmm'],
            'cbmm'      => (float) $row['cbmm'],
            'hrg_netmm' => (float) $row['hrg_netmm']
        ];
    }
    echo json_encode([
        'status' => 'success',
        'data'   => $data
    ]);
} else {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Gagal eksekusi kueri: ' . pg_last_error($conn)
    ]);
}
