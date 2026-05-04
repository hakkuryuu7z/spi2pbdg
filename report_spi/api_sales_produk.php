<?php
// report_spi/api_sales_produk.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

include "../connection/index.php";

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Error']);
    exit;
}

// 1. Tangkap filter (Pakai !empty supaya aman dari string kosong)
// Default: Bulan 1 = Sebulan lalu, Bulan 2 = Bulan ini
$start_date = !empty($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01', strtotime('-1 month'));
$end_date   = !empty($_GET['end_date'])   ? $_GET['end_date']   : date('Y-m-01');

// Setup Periode 1 (Dari Bulan)
$p1_start = date('Ymd', strtotime($start_date));
$p1_end   = date('Ymt', strtotime($start_date));

// Setup Periode 2 (Sampai Bulan)
$p2_start = date('Ymd', strtotime($end_date));
$p2_end   = date('Ymt', strtotime($end_date));

// 2. Query Optimasi 2 Periode untuk Level Produk (PLU)
$sql = "
WITH BaseDetail AS (
    SELECT
        date_trunc('day', trjd_transactiondate) AS dtl_tanggal,
        substr(trjd_prdcd, 1, 6) || '0' AS dtl_prdcd_ctn,
        prd.prd_deskripsipanjang AS dtl_nama_barang,
        dep.dep_namadepartement AS dtl_nama_dept,
        trjd_transactiontype,
        trim(trjd_divisioncode) AS dtl_k_div, -- 🔹 DITAMBAHKAN DI SINI
        
        -- Perhitungan Netto (Sesuai logic asli)
        CASE 
            WHEN trim(trjd_divisioncode) = '5' AND substr(trjd_division, 1, 2) = '39' THEN 
                CASE WHEN 'Y' = 'Y' THEN trjd_nominalamt END 
            ELSE 
                CASE 
                    WHEN coalesce(tko_kodesbu, 'z') IN ('O', 'I') THEN 
                        CASE 
                            WHEN tko_tipeomi IN ('HE', 'HG') THEN trjd_nominalamt - (CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END) 
                            ELSE trjd_nominalamt 
                        END 
                    ELSE trjd_nominalamt - (CASE WHEN substr(trjd_create_by, 1, 2) = 'EX' THEN 0 ELSE CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END END) 
                END 
        END AS dtl_netto_calc,
        
        -- Perhitungan HPP (Sesuai logic asli)
        CASE 
            WHEN trim(trjd_divisioncode) = '5' AND substr(trjd_division, 1, 2) = '39' THEN 
                CASE WHEN 'Y' = 'Y' THEN trjd_nominalamt - (CASE WHEN prd.prd_markupstandard IS NULL THEN (5 * trjd_nominalamt) / 100 ELSE (prd.prd_markupstandard * trjd_nominalamt) / 100 END) END 
            ELSE (trjd_quantity / CASE WHEN prd.prd_unit = 'KG' THEN 1000 ELSE 1 END) * trjd_baseprice 
        END AS dtl_hpp_calc

    FROM tbtr_jualdetail
    LEFT JOIN tbmaster_prodmast prd ON trjd_prdcd = prd.prd_prdcd
    LEFT JOIN tbmaster_tokoigr ON trjd_cus_kodemember = tko_kodecustomer
    LEFT JOIN tbmaster_departement dep ON substr(trjd_division, 1, 2) = dep.dep_kodedepartement
    
    WHERE 
        -- Filter cerdas: Ambil range terdalam dari kedua periode
        to_char(trjd_transactiondate, 'yyyymmdd') BETWEEN LEAST('$p1_start', '$p2_start') AND GREATEST('$p1_end', '$p2_end')
        AND trjd_recordid IS NULL
),
RawData AS (
    SELECT
        dtl_tanggal,
        dtl_k_div,
        dtl_prdcd_ctn,
        dtl_nama_barang,
        dtl_nama_dept,
        CASE WHEN trjd_transactiontype = 'R' THEN (dtl_netto_calc * -1) ELSE dtl_netto_calc END AS dtl_netto,
        CASE WHEN trjd_transactiontype = 'S' THEN (dtl_netto_calc - dtl_hpp_calc) ELSE (dtl_netto_calc - dtl_hpp_calc) * -1 END AS dtl_margin
    FROM BaseDetail
)
SELECT
    dtl_k_div AS divisi,
    COALESCE(dtl_nama_dept, 'TIDAK DIKETAHUI') AS dept_nama,
    dtl_prdcd_ctn AS plu,
    COALESCE(dtl_nama_barang, 'TIDAK DIKETAHUI') AS nama_barang,
    
    -- PERIODE 1
    SUM(CASE WHEN to_char(dtl_tanggal, 'yyyymmdd') BETWEEN '$p1_start' AND '$p1_end' THEN dtl_netto ELSE 0 END) AS sales_p1,
    SUM(CASE WHEN to_char(dtl_tanggal, 'yyyymmdd') BETWEEN '$p1_start' AND '$p1_end' THEN dtl_margin ELSE 0 END) AS margin_p1,
    
    -- PERIODE 2
    SUM(CASE WHEN to_char(dtl_tanggal, 'yyyymmdd') BETWEEN '$p2_start' AND '$p2_end' THEN dtl_netto ELSE 0 END) AS sales_p2,
    SUM(CASE WHEN to_char(dtl_tanggal, 'yyyymmdd') BETWEEN '$p2_start' AND '$p2_end' THEN dtl_margin ELSE 0 END) AS margin_p2

FROM RawData
WHERE dtl_prdcd_ctn IS NOT NULL
GROUP BY dtl_k_div, dtl_nama_dept, dtl_prdcd_ctn, dtl_nama_barang
HAVING (SUM(CASE WHEN to_char(dtl_tanggal, 'yyyymmdd') BETWEEN '$p1_start' AND '$p1_end' THEN dtl_netto ELSE 0 END) <> 0 
     OR SUM(CASE WHEN to_char(dtl_tanggal, 'yyyymmdd') BETWEEN '$p2_start' AND '$p2_end' THEN dtl_netto ELSE 0 END) <> 0)
ORDER BY 
    (SUM(CASE WHEN to_char(dtl_tanggal, 'yyyymmdd') BETWEEN '$p2_start' AND '$p2_end' THEN dtl_netto ELSE 0 END) - 
     SUM(CASE WHEN to_char(dtl_tanggal, 'yyyymmdd') BETWEEN '$p1_start' AND '$p1_end' THEN dtl_netto ELSE 0 END)) ASC
";

$result = pg_query($conn, $sql);
$data = [];

if ($result) {
    while ($row = pg_fetch_assoc($result)) {
        $sp1  = (float)$row['sales_p1'];
        $mp1  = (float)$row['margin_p1'];
        $sp2  = (float)$row['sales_p2'];
        $mp2  = (float)$row['margin_p2'];

        $grow_sales  = $sp2 - $sp1;
        $grow_margin = $mp2 - $mp1;

        $data[] = [
            'divisi'      => $row['divisi'],
            'dept_nama'   => $row['dept_nama'],
            'plu'         => $row['plu'],
            'nama_barang' => $row['nama_barang'],
            'sales_p1'    => $sp1,
            'margin_p1'   => $mp1,
            'sales_p2'    => $sp2,
            'margin_p2'   => $mp2,
            'grow_sales'  => $grow_sales,
            'grow_margin' => $grow_margin
        ];
    }
} else {
    echo json_encode(['status' => 'error', 'message' => pg_last_error($conn)]);
    exit;
}

echo json_encode($data);
