<?php
// estimasi_penjualan/api_get_estimasi_penjualan.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../connection/index.php';

$response = [];

try {
    if (!isset($conn) || !$conn) {
        throw new Exception('Koneksi database gagal.');
    }

    // Filter akhiran PLU: '0' (default), '1', '2', '3', atau 'all'
    $pluSuffix = isset($_GET['plu_suffix']) ? trim($_GET['plu_suffix']) : '0';
    $allowedSuffixes = ['0', '1', '2', '3', 'all'];
    if (!in_array($pluSuffix, $allowedSuffixes, true)) {
        $pluSuffix = '0';
    }

    $pluWhereClause = ($pluSuffix === 'all')
        ? "prd.prd_prdcd IS NOT NULL"
        : "prd.prd_prdcd LIKE '%" . pg_escape_string($conn, $pluSuffix) . "'";

    $sql = <<<SQL
WITH prs AS (
    SELECT COALESCE(prs_nilaippn, 11)::numeric AS nilaippn
    FROM tbmaster_perusahaan
    LIMIT 1
),
spd AS (
    SELECT
        sls_prdcd AS spd_prdcd,
        -- Qty 3 bulan terakhir (otomatis berdasarkan CURRENT_DATE, sama seperti api_get_monitor_pareto.php)
        COALESCE(SUM(CASE
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 1 THEN sls_qty_10
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 2 THEN sls_qty_11
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 3 THEN sls_qty_12
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 4 THEN sls_qty_01
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 5 THEN sls_qty_02
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 6 THEN sls_qty_03
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 7 THEN sls_qty_04
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 8 THEN sls_qty_05
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 9 THEN sls_qty_06
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 10 THEN sls_qty_07
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 11 THEN sls_qty_08
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 12 THEN sls_qty_09
        END), 0) AS spd_qty_1,
        COALESCE(SUM(CASE
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 1 THEN sls_qty_11
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 2 THEN sls_qty_12
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 3 THEN sls_qty_01
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 4 THEN sls_qty_02
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 5 THEN sls_qty_03
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 6 THEN sls_qty_04
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 7 THEN sls_qty_05
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 8 THEN sls_qty_06
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 9 THEN sls_qty_07
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 10 THEN sls_qty_08
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 11 THEN sls_qty_09
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 12 THEN sls_qty_10
        END), 0) AS spd_qty_2,
        COALESCE(SUM(CASE
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 1 THEN sls_qty_12
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 2 THEN sls_qty_01
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 3 THEN sls_qty_02
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 4 THEN sls_qty_03
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 5 THEN sls_qty_04
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 6 THEN sls_qty_05
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 7 THEN sls_qty_06
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 8 THEN sls_qty_07
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 9 THEN sls_qty_08
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 10 THEN sls_qty_09
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 11 THEN sls_qty_10
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 12 THEN sls_qty_11
        END), 0) AS spd_qty_3,

        -- Rupiah sales 3 bulan terakhir (otomatis berdasarkan CURRENT_DATE)
        COALESCE(SUM(CASE
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 1 THEN sls_rph_10
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 2 THEN sls_rph_11
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 3 THEN sls_rph_12
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 4 THEN sls_rph_01
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 5 THEN sls_rph_02
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 6 THEN sls_rph_03
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 7 THEN sls_rph_04
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 8 THEN sls_rph_05
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 9 THEN sls_rph_06
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 10 THEN sls_rph_07
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 11 THEN sls_rph_08
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 12 THEN sls_rph_09
        END), 0) AS spd_rph_1,
        COALESCE(SUM(CASE
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 1 THEN sls_rph_11
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 2 THEN sls_rph_12
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 3 THEN sls_rph_01
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 4 THEN sls_rph_02
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 5 THEN sls_rph_03
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 6 THEN sls_rph_04
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 7 THEN sls_rph_05
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 8 THEN sls_rph_06
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 9 THEN sls_rph_07
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 10 THEN sls_rph_08
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 11 THEN sls_rph_09
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 12 THEN sls_rph_10
        END), 0) AS spd_rph_2,
        COALESCE(SUM(CASE
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 1 THEN sls_rph_12
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 2 THEN sls_rph_01
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 3 THEN sls_rph_02
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 4 THEN sls_rph_03
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 5 THEN sls_rph_04
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 6 THEN sls_rph_05
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 7 THEN sls_rph_06
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 8 THEN sls_rph_07
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 9 THEN sls_rph_08
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 10 THEN sls_rph_09
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 11 THEN sls_rph_10
            WHEN EXTRACT(MONTH FROM CURRENT_DATE) = 12 THEN sls_rph_11
        END), 0) AS spd_rph_3
    FROM tbtr_salesbulanan
    GROUP BY sls_prdcd
),
promo_mm AS (
    SELECT DISTINCT ON (prmd_prdcd)
        prmd_prdcd AS plup,
        prmd_hrgjual AS hrgp,
        prmd_tglawal,
        prmd_tglakhir
    FROM tbtr_promomd
    LEFT JOIN tbtr_promomd_alokasi ON SUBSTR(prmd_prdcd, 1, 6) || '0' = alk_prdcd
    WHERE DATE_TRUNC('days', prmd_tglawal) <= CURRENT_DATE
      AND DATE_TRUNC('days', prmd_tglakhir) >= CURRENT_DATE
      AND (
          CASE
              WHEN alk_member = 'PLATINUM' THEN 'PLATINUM'
              WHEN alk_member IN ('REGBIRUPLUS', 'REGBIRU') THEN 'BIRU'
              ELSE 'MERAH'
          END
      ) = 'MERAH'
    ORDER BY prmd_prdcd, prmd_tglawal DESC
),
cb_mm AS (
    SELECT
        pluN,
        ROUND(HRG::numeric, 0) * MINJUALN AS hrgmm,
        COALESCE(SUM(COALESCE(jmlcbh * cbh, 0) + COALESCE(jmlcbd * cbd, 0)), 0) AS cbmm,
        (ROUND(HRG::numeric, 0) * MINJUALN) - COALESCE(SUM(COALESCE(jmlcbh * cbh, 0) + COALESCE(jmlcbd * cbd, 0)), 0) AS hrg_netmm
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
                WHEN pluN LIKE '%0' THEN
                    CASE
                        WHEN COALESCE(MINRPHC, 0) <> 0 THEN
                            CASE
                                WHEN hrg > MAXRPHC THEN FLOOR(MAXRPHC / NULLIF(MINRPHC, 0))
                                ELSE FLOOR(hrg / NULLIF(MINRPHC, 0))
                            END
                        ELSE 0
                    END
                ELSE
                    CASE
                        WHEN COALESCE(MINRPHC, 0) <> 0 THEN
                            CASE
                                WHEN (hrg * qty) > MAXRPHC THEN FLOOR(MAXRPHC / NULLIF(MINRPHC, 0))
                                ELSE FLOOR((hrg * qty) / NULLIF(MINRPHC, 0))
                            END
                        ELSE 0
                    END
            END) AS jmlcbh,
            SUM(CASE
                WHEN COALESCE(MINJUALC, 0) <> 0 THEN
                    CASE
                        WHEN UNIT = 'RCG' THEN FLOOR((QTY * FRACN) / NULLIF(MINJUALC, 0))
                        ELSE
                            CASE
                                WHEN qty > MAXJUALC THEN FLOOR(MAXJUALC / NULLIF(MINJUALC, 0))
                                ELSE FLOOR(qty / NULLIF(MINJUALC, 0))
                            END
                    END
                ELSE 0
            END) AS jmlcbd
        FROM (
            SELECT
                prd.prd_prdcd AS pluN,
                prd.prd_frac AS fracN,
                prd.prd_unit AS unit,
                COALESCE(NULLIF(prd.prd_minjual, 0), 1) AS minjualN,
                CASE
                    WHEN prd.prd_unit LIKE '%RCG%' THEN (1 * COALESCE(NULLIF(prd.prd_minjual, 0), 1))
                    ELSE (prd.prd_frac * COALESCE(NULLIF(prd.prd_minjual, 0), 1))
                END AS qty,
                CASE
                    WHEN COALESCE(prm.hrgp, 0) = 0 THEN COALESCE(prd.prd_hrgjual, 0)
                    ELSE prm.hrgp
                END AS hrg,
                cb.minrphC,
                cb.minjualC,
                cb.maxjualC,
                cb.maxrphC,
                cb.cbh,
                cb.cbd
            FROM tbmaster_prodmast prd
            LEFT JOIN promo_mm prm ON prd.prd_prdcd = prm.plup
            LEFT JOIN (
                SELECT
                    cbd_prdcd AS pluC,
                    CASE
                        WHEN cbh_minrphprodukpromo < cbh_mintotbelanja THEN cbh_mintotbelanja
                        WHEN cbh_minrphprodukpromo > 0 THEN cbh_minrphprodukpromo
                        ELSE cbh_mintotbelanja
                    END AS minrphC,
                    cbd_minstruk AS minjualC,
                    CASE WHEN cbd_maxstruk > '-1' THEN 999999999 ELSE cbd_maxstruk END AS maxjualC,
                    CASE WHEN cbh_maxstrkperhari = '999999' THEN 999999999 ELSE cbh_maxstrkperhari END AS maxrphC,
                    COALESCE(cbh_cashback, 0) AS cbh,
                    COALESCE(cbd_cashback, 0) AS cbd
                FROM tbtr_cashback_hdr
                LEFT JOIN tbtr_cashback_dtl ON cbh_kodepromosi = cbd_kodepromosi
                LEFT JOIN tbtr_cashback_alokasi ON cbh_kodepromosi = cba_kodepromosi
                WHERE DATE_TRUNC('days', cbh_tglakhir) >= DATE_TRUNC('days', CURRENT_DATE)
                  AND DATE_TRUNC('days', cbh_tglawal) <= DATE_TRUNC('days', CURRENT_DATE)
                  AND cbh_namapromosi NOT LIKE 'KLIK%'
                  AND (
                      COALESCE(cba_retailer, '0') = '1'
                      OR COALESCE(cba_silver, '0') = '1'
                      OR COALESCE(cba_gold1, '0') = '1'
                      OR COALESCE(cba_gold2, '0') = '1'
                  )
                  AND cbh_namapromosi NOT LIKE '%UNIQUE%'
                  AND cbh_namapromosi NOT LIKE '%PWP%'
                  AND cbh_namapromosi NOT LIKE '%UNICODE%'
                  AND COALESCE(cbd_recordid, '2') <> '1'
                  AND COALESCE(cbd_redeempoint, '0') = '0'
            ) cb ON SUBSTR(prd.prd_prdcd, 1, 6) || '0' = cb.pluC
            WHERE prd.prd_recordid IS NULL
              AND prd.prd_frac IS NOT NULL
              AND {$pluWhereClause}
        ) subq5
        GROUP BY pluN, minrphC, minjualC, maxjualC, maxrphC, cbd, cbh, minjualN, hrg, qty
    ) subq4
    GROUP BY pluN, minjualN, hrg
),
base AS (
    SELECT
        prd.prd_kodedivisi AS div,
        div.div_namadivisi AS div_nama,
        prd.prd_kodedepartement AS dept,
        dep.dep_namadepartement AS dept_nama,
        prd.prd_kodekategoribarang AS katb,
        kat.kat_namakategori AS katb_nama,
        prd.prd_prdcd AS plu,
        prd.prd_deskripsipanjang AS nama_barang,
        prd.prd_unit AS unit,
        prd.prd_frac AS frac,
        COALESCE(NULLIF(prd.prd_minjual, 0), 1) AS min_jual,
        COALESCE(prd.prd_kodetag, ' ') AS tag,
        prd.prd_kodetag as status_tag,
        -- CASE
        --     WHEN COALESCE(prd.prd_kodetag, ' ') IN ('A', 'R', 'N', 'H', 'O', 'T', 'X') THEN 'Discontinue'
        --     ELSE 'Active'
        -- END AS status_tag,
        COALESCE(prd.prd_flagbkp1, 'T') AS flagbkp1,
        COALESCE(prd.prd_flagbkp2, 'T') AS flagbkp2,
        COALESCE(prs.nilaippn, 11) AS nilaippn,

        -- Harga Normal & Harga Net Member Merah
        COALESCE(prd.prd_hrgjual, 0)::numeric AS hrg_normal,
        COALESCE(prm.hrgp, 0)::numeric AS hrg_promo_mm,
        COALESCE(cb.hrgmm, COALESCE(prd.prd_hrgjual, 0))::numeric AS hrg_mm,
        COALESCE(cb.cbmm, 0)::numeric AS cb_mm,
        COALESCE(cb.hrg_netmm, COALESCE(prd.prd_hrgjual, 0))::numeric AS hrg_net_mm,

        -- ACost & LCost
        CASE
            WHEN prd.prd_unit = 'KG' AND prd.prd_frac = 1000 THEN COALESCE(stk.st_avgcost, 0) * prd.prd_frac / 1000.0
            ELSE COALESCE(stk.st_avgcost, 0) * prd.prd_frac
        END::numeric AS acost,
        CASE
            WHEN prd.prd_unit = 'KG' AND prd.prd_frac = 1000 THEN COALESCE(stk.st_lastcost, 0) * prd.prd_frac / 1000.0
            ELSE COALESCE(stk.st_lastcost, 0) * prd.prd_frac
        END::numeric AS lcost,

        -- Stock / LPP
        COALESCE(stk.st_saldoakhir, 0)::numeric AS lpp_pcs,
        CASE
            WHEN prd.prd_unit = 'KG' AND prd.prd_frac = 1000 THEN COALESCE(stk.st_saldoakhir, 0) / 1000.0
            WHEN COALESCE(prd.prd_frac, 0) > 0 THEN COALESCE(stk.st_saldoakhir, 0)::numeric / prd.prd_frac
            ELSE COALESCE(stk.st_saldoakhir, 0)::numeric
        END AS stock_ctn,
        CASE
            WHEN prd.prd_unit = 'KG' AND prd.prd_frac = 1000 THEN COALESCE(stk.st_saldoakhir, 0) * COALESCE(stk.st_avgcost, 0) / 1000.0
            ELSE COALESCE(stk.st_saldoakhir, 0) * COALESCE(stk.st_avgcost, 0)
        END::numeric AS rp_stock,

        -- Sales & Avg Sales (mengikuti pola api_get_monitor_pareto.php)
        COALESCE(spd.spd_qty_1, 0)::numeric AS sales_qty_1,
        COALESCE(spd.spd_qty_2, 0)::numeric AS sales_qty_2,
        COALESCE(spd.spd_qty_3, 0)::numeric AS sales_qty_3,
        COALESCE(stk.st_sales, 0)::numeric AS sales_qty_bln_ini,
        ((COALESCE(spd.spd_qty_1, 0) + COALESCE(spd.spd_qty_2, 0) + COALESCE(spd.spd_qty_3, 0) + COALESCE(stk.st_sales, 0)) / 4.0)::numeric AS avg_qty_bln,
        (((COALESCE(spd.spd_qty_1, 0) + COALESCE(spd.spd_qty_2, 0) + COALESCE(spd.spd_qty_3, 0) + COALESCE(stk.st_sales, 0)) / 4.0) / 30.0)::numeric AS avg_qty_hari,

        COALESCE(spd.spd_rph_1, 0)::numeric AS sales_rph_1,
        COALESCE(spd.spd_rph_2, 0)::numeric AS sales_rph_2,
        COALESCE(spd.spd_rph_3, 0)::numeric AS sales_rph_3,
        ((COALESCE(spd.spd_rph_1, 0) + COALESCE(spd.spd_rph_2, 0) + COALESCE(spd.spd_rph_3, 0)) / 3.0)::numeric AS avg_sales_rph
    FROM tbmaster_prodmast prd
    CROSS JOIN prs
    LEFT JOIN (
        SELECT st_prdcd, st_saldoakhir, st_avgcost, st_lastcost, st_sales
        FROM tbmaster_stock
        WHERE st_lokasi = '01'
    ) stk ON SUBSTR(prd.prd_prdcd, 1, 6) || '0' = stk.st_prdcd
    LEFT JOIN spd ON prd.prd_prdcd = spd.spd_prdcd
    LEFT JOIN promo_mm prm ON prd.prd_prdcd = prm.plup
    LEFT JOIN cb_mm cb ON prd.prd_prdcd = cb.pluN
    LEFT JOIN tbmaster_divisi div ON prd.prd_kodedivisi = div.div_kodedivisi
    LEFT JOIN tbmaster_departement dep ON prd.prd_kodedepartement = dep.dep_kodedepartement
    LEFT JOIN (
        SELECT kat_kodedepartement || kat_kodekategori AS kat_kodekategori, kat_namakategori
        FROM tbmaster_kategori
    ) kat ON prd.prd_kodedepartement || prd.prd_kodekategoribarang = kat.kat_kodekategori
    WHERE prd.prd_recordid IS NULL
      AND prd.prd_frac IS NOT NULL
      AND {$pluWhereClause}
),
calc AS (
    SELECT
        b.*,
        -- DPP Harga Jual Normal / Promo MD (sesuai IAS)
        CASE
            WHEN b.unit = 'KG' THEN b.hrg_mm
            WHEN b.flagbkp1 = 'Y' AND b.flagbkp2 = 'Y' THEN b.hrg_mm / (1 + (b.nilaippn / 100.0))
            ELSE b.hrg_mm
        END AS dpp_mm,
        -- DPP Harga Net MM & Harga Normal (tanpa promo)
        CASE
            WHEN b.unit = 'KG' THEN b.hrg_net_mm
            WHEN b.flagbkp1 = 'Y' AND b.flagbkp2 = 'Y' THEN b.hrg_net_mm / (1 + (b.nilaippn / 100.0))
            ELSE b.hrg_net_mm
        END AS dpp_net_mm,
        CASE
            WHEN b.unit = 'KG' THEN b.hrg_normal
            WHEN b.flagbkp1 = 'Y' AND b.flagbkp2 = 'Y' THEN b.hrg_normal / (1 + (b.nilaippn / 100.0))
            ELSE b.hrg_normal
        END AS dpp_normal
    FROM base b
)
SELECT
    div,
    div_nama,
    dept,
    dept_nama,
    katb,
    katb_nama,
    plu,
    nama_barang,
    unit,
    frac,
    min_jual,
    tag,
    status_tag,
    flagbkp1,
    flagbkp2,
    nilaippn,
    hrg_normal,
    hrg_promo_mm,
    hrg_mm,
    cb_mm,
    hrg_net_mm,
    dpp_mm,
    dpp_net_mm,
    dpp_normal,
    acost,
    lcost,
    -- Margin Normal / Promo MD (sesuai IAS)
    (dpp_mm - acost) AS margin_rp_acost_mm,
    CASE WHEN dpp_mm > 0 THEN ((dpp_mm - acost) / dpp_mm) * 100.0 ELSE 0 END AS margin_pct_acost_mm,
    (dpp_mm - lcost) AS margin_rp_lcost_mm,
    CASE WHEN dpp_mm > 0 THEN ((dpp_mm - lcost) / dpp_mm) * 100.0 ELSE 0 END AS margin_pct_lcost_mm,
    -- Margin Net MM (Rp & %)
    (dpp_net_mm - acost) AS margin_rp_acost_net,
    CASE WHEN dpp_net_mm > 0 THEN ((dpp_net_mm - acost) / dpp_net_mm) * 100.0 ELSE 0 END AS margin_pct_acost_net,
    (dpp_net_mm - lcost) AS margin_rp_lcost_net,
    CASE WHEN dpp_net_mm > 0 THEN ((dpp_net_mm - lcost) / dpp_net_mm) * 100.0 ELSE 0 END AS margin_pct_lcost_net,
    -- Margin Harga Normal tanpa promo (Rp & %)
    (dpp_normal - acost) AS margin_rp_acost_normal,
    CASE WHEN dpp_normal > 0 THEN ((dpp_normal - acost) / dpp_normal) * 100.0 ELSE 0 END AS margin_pct_acost_normal,
    (dpp_normal - lcost) AS margin_rp_lcost_normal,
    CASE WHEN dpp_normal > 0 THEN ((dpp_normal - lcost) / dpp_normal) * 100.0 ELSE 0 END AS margin_pct_lcost_normal,
    -- Stock & Sales
    lpp_pcs,
    stock_ctn,
    rp_stock,
    sales_qty_1,
    sales_qty_2,
    sales_qty_3,
    sales_qty_bln_ini,
    avg_qty_bln,
    avg_qty_hari,
    sales_rph_1,
    sales_rph_2,
    sales_rph_3,
    avg_sales_rph
FROM calc
ORDER BY avg_sales_rph DESC NULLS LAST, avg_qty_bln DESC NULLS LAST, plu ASC
SQL;

    $result = pg_query($conn, $sql);
    if (!$result) {
        throw new Exception('Query Gagal: ' . pg_last_error($conn));
    }

    $data = [];
    while ($row = pg_fetch_assoc($result)) {
        $data[] = [
            'div'                     => $row['div'],
            'div_nama'                => $row['div_nama'],
            'dept'                    => $row['dept'],
            'dept_nama'               => $row['dept_nama'],
            'katb'                    => $row['katb'],
            'katb_nama'               => $row['katb_nama'],
            'plu'                     => $row['plu'],
            'nama_barang'             => $row['nama_barang'],
            'unit'                    => $row['unit'],
            'frac'                    => (float) $row['frac'],
            'min_jual'                => (float) $row['min_jual'],
            'tag'                     => trim((string) $row['tag']),
            'status_tag'              => $row['status_tag'],
            'is_bkp'                  => ($row['flagbkp1'] === 'Y' && $row['flagbkp2'] === 'Y'),
            'nilaippn'                => (float) $row['nilaippn'],
            'hrg_normal'              => (float) $row['hrg_normal'],
            'hrg_promo_mm'            => (float) $row['hrg_promo_mm'],
            'hrg_mm'                  => (float) $row['hrg_mm'],
            'cb_mm'                   => (float) $row['cb_mm'],
            'hrg_net_mm'              => (float) $row['hrg_net_mm'],
            'dpp_mm'                  => (float) $row['dpp_mm'],
            'dpp_net_mm'              => (float) $row['dpp_net_mm'],
            'dpp_normal'              => (float) $row['dpp_normal'],
            'acost'                   => (float) $row['acost'],
            'lcost'                   => (float) $row['lcost'],
            'margin_rp_acost_mm'      => (float) $row['margin_rp_acost_mm'],
            'margin_pct_acost_mm'     => (float) $row['margin_pct_acost_mm'],
            'margin_rp_lcost_mm'      => (float) $row['margin_rp_lcost_mm'],
            'margin_pct_lcost_mm'     => (float) $row['margin_pct_lcost_mm'],
            'margin_rp_acost_net'     => (float) $row['margin_rp_acost_net'],
            'margin_pct_acost_net'    => (float) $row['margin_pct_acost_net'],
            'margin_rp_lcost_net'     => (float) $row['margin_rp_lcost_net'],
            'margin_pct_lcost_net'    => (float) $row['margin_pct_lcost_net'],
            'margin_rp_acost_normal'  => (float) $row['margin_rp_acost_normal'],
            'margin_pct_acost_normal' => (float) $row['margin_pct_acost_normal'],
            'margin_rp_lcost_normal'  => (float) $row['margin_rp_lcost_normal'],
            'margin_pct_lcost_normal' => (float) $row['margin_pct_lcost_normal'],
            'lpp_pcs'                 => (float) $row['lpp_pcs'],
            'stock_ctn'               => (float) $row['stock_ctn'],
            'rp_stock'                => (float) $row['rp_stock'],
            'avg_qty_bln'             => (float) $row['avg_qty_bln'],
            'avg_qty_hari'            => (float) $row['avg_qty_hari'],
            'avg_sales_rph'           => (float) $row['avg_sales_rph'],
        ];
    }

    $response = [
        'status' => 'success',
        'count'  => count($data),
        'data'   => $data,
    ];
} catch (Exception $e) {
    $response = [
        'status'  => 'error',
        'message' => $e->getMessage(),
    ];
}

if (isset($conn) && $conn) {
    pg_close($conn);
}

echo json_encode($response);
