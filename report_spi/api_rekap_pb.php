<?php
// report_spi/api_rekap_pb.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

// 1. Tangkap filter Sampai Bulan
$bulan_selesai = isset($_GET['bulan_selesai']) && $_GET['bulan_selesai'] !== '' ? $_GET['bulan_selesai'] : date('Y-m');

// Format jadi tanggal terakhir di bulan tersebut (contoh: 20260430)
$end_date_db = date('Ymt', strtotime($bulan_selesai));

// Query narik SEMUA BULAN & TAHUN <= Batas Akhir
$sql = "
WITH obi_base AS (
    SELECT
        obi_nopb,
        obi_kdmember,
        cus_namamember,
        obi_tglpb,
        obi_tglstruk,
        obi_kdekspedisi,
        obi_flagbayar,
        obi_userambil,
        obi_tglambil,
        EXTRACT(YEAR FROM obi_tglstruk) AS tahun,
        TO_CHAR(obi_tglstruk, 'Mon') AS bulan,
        EXTRACT(MONTH FROM obi_tglstruk) AS bln_angka,
        DATE(obi_tglstruk) AS tgl_transaksi,
        TO_CHAR(obi_tglstruk, 'yyyy.mm.dd') || '-' || obi_kdstation || '-' || obi_cashierid || '-' || obi_nostruk || '-' || obi_tipe AS struk_obi
    FROM tbtr_obi_h
    LEFT JOIN tbmaster_customer ON cus_kodemember = obi_kdmember
    WHERE 
        obi_recid = '6'
        -- 🔹 Filter: Ambil semua transaksi sampai batas akhir bulan
        AND TO_CHAR(obi_tglstruk, 'YYYYMMDD') <= '$end_date_db'
),
hk_bulan AS (
    SELECT 
        tahun, 
        bln_angka, 
        COUNT(DISTINCT tgl_transaksi) AS hk_sebulan 
    FROM obi_base 
    GROUP BY tahun, bln_angka
),
payment_clean AS (
    SELECT
        kode_member,
        no_pb,
        pot_ongkir
    FROM payment_klikigr
    WHERE pot_ongkir <> 0
),
obi_with_ongkir AS (
    SELECT 
        b.*,
        COALESCE(p.pot_ongkir, 0) AS pot_ongkir
    FROM obi_base b
    LEFT JOIN payment_clean p
        ON b.obi_kdmember = p.kode_member AND b.obi_nopb = p.no_pb
),
detail_summary AS (
    SELECT
        EXTRACT(YEAR FROM d.trjd_transactiondate) AS tahun,
        TO_CHAR(d.trjd_transactiondate, 'Mon') AS bulan,
        EXTRACT(MONTH FROM d.trjd_transactiondate) AS bln_angka,
        TO_CHAR(d.trjd_transactiondate, 'yyyy.mm.dd') || '-' || d.trjd_cashierstation || '-' || d.trjd_create_by || '-' || d.trjd_transactionno || '-' || d.trjd_transactiontype AS dtl_struk,
        d.trjd_cus_kodemember,

        SUM(
            CASE 
                WHEN d.trjd_transactiontype = 'S' THEN 
                    CASE
                        WHEN d.trjd_flagtax1 = 'Y' AND d.trjd_flagtax2 = 'Y'
                            AND d.trjd_create_by NOT IN ('IDM','ID1','ID2','OMI','BKL') THEN d.trjd_nominalamt / 11.1 * 10
                        ELSE d.trjd_nominalamt
                    END
                ELSE 
                    CASE
                        WHEN d.trjd_flagtax1 = 'Y' AND d.trjd_flagtax2 = 'Y'
                            AND d.trjd_create_by NOT IN ('IDM','ID1','ID2','OMI','BKL') THEN -d.trjd_nominalamt / 11.1 * 10
                        ELSE -d.trjd_nominalamt
                    END
            END
        ) AS rp_sales,

        SUM(
            CASE 
                WHEN d.trjd_transactiontype = 'S' THEN 
                    CASE 
                        WHEN d.trjd_flagtax1 = 'Y' AND d.trjd_flagtax2 = 'Y' 
                            AND d.trjd_create_by NOT IN ('IDM','ID1','ID2','OMI','BKL') 
                            THEN (d.trjd_nominalamt / 11.1 * 10) - (d.trjd_quantity * d.trjd_baseprice)
                        ELSE d.trjd_nominalamt - (d.trjd_quantity * d.trjd_baseprice)
                    END
                ELSE 
                    CASE 
                        WHEN d.trjd_flagtax1 = 'Y' AND d.trjd_flagtax2 = 'Y' 
                            AND d.trjd_create_by NOT IN ('IDM','ID1','ID2','OMI','BKL') 
                            THEN -((d.trjd_nominalamt / 11.1 * 10) - (d.trjd_quantity * d.trjd_baseprice))
                        ELSE -(d.trjd_nominalamt - (d.trjd_quantity * d.trjd_baseprice))
                    END
            END
        ) AS margin
    FROM tbtr_jualdetail d
    WHERE d.trjd_recordid IS NULL
    -- 🔹 Filter juga detailnya biar enteng
    AND TO_CHAR(d.trjd_transactiondate, 'YYYYMMDD') <= '$end_date_db'
    GROUP BY dtl_struk, d.trjd_cus_kodemember, EXTRACT(YEAR FROM d.trjd_transactiondate), TO_CHAR(d.trjd_transactiondate, 'Mon'), EXTRACT(MONTH FROM d.trjd_transactiondate)
),
joined_summary AS (
    SELECT
        b.tahun,
        b.bulan,
        b.bln_angka,
        CASE 
            WHEN b.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'ADT'
            ELSE 'COD'
        END AS jenis_armada,
        b.obi_kdmember,
        d.rp_sales,
        d.margin,
        b.pot_ongkir
    FROM obi_with_ongkir b
    LEFT JOIN detail_summary d ON b.struk_obi = d.dtl_struk
),
final_summary AS (
    SELECT
        j.tahun,
        j.bulan,
        j.bln_angka,
        j.jenis_armada,
        h.hk_sebulan AS jml_hk,
        COUNT(DISTINCT j.obi_kdmember) AS jmlh_mm,
        COUNT(*) AS jmlh_trx,
        SUM(COALESCE(j.rp_sales, 0)) AS rp_sales,
        SUM(COALESCE(j.margin, 0)) AS margin,
        SUM(COALESCE(j.pot_ongkir, 0)) AS total_ongkir
    FROM joined_summary j
    LEFT JOIN hk_bulan h ON j.tahun = h.tahun AND j.bln_angka = h.bln_angka
    GROUP BY j.tahun, j.bulan, j.bln_angka, j.jenis_armada, h.hk_sebulan
)

SELECT * FROM final_summary
ORDER BY tahun, bln_angka, jenis_armada
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $data[] = [
            'tahun'        => (int)$row['tahun'],
            'bulan'        => $row['bulan'],
            'bln_angka'    => (int)$row['bln_angka'],
            'jenis_armada' => $row['jenis_armada'],
            'jml_hk'       => (int)$row['jml_hk'],

            'jmlh_mm'      => (int)$row['jmlh_mm'],
            'jmlh_trx'     => (int)$row['jmlh_trx'],
            'rp_sales'     => (float)$row['rp_sales'],
            'margin'       => (float)$row['margin'],
            'total_ongkir' => (float)$row['total_ongkir']
        ];
    }
}

echo json_encode($data);
