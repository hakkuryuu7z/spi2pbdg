<?php
// dashboard/api_get_member_beli_produk.php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/cache_helper.php';

$sanitizeDate = function ($val, $fallback) {
    if (!is_string($val) || trim($val) === '') return $fallback;
    $dt = DateTime::createFromFormat('Y-m-d', trim($val));
    return ($dt && $dt->format('Y-m-d') === trim($val)) ? trim($val) : $fallback;
};

$start_date  = $sanitizeDate($_GET['start_date'] ?? '', date('Y-m-01'));
$end_date    = $sanitizeDate($_GET['end_date'] ?? '', date('Y-m-d'));
$kecamatan   = isset($_GET['kecamatan']) ? strtoupper(trim($_GET['kecamatan'])) : '';
$nama_barang = isset($_GET['nama_barang']) ? trim($_GET['nama_barang']) : '';

if (empty($kecamatan) || empty($nama_barang)) {
    echo json_encode(['status' => 'success', 'data' => []]);
    exit;
}

$today = date('Y-m-d');
$ttl = ($end_date < $today) ? 21600 : 120;
$cacheKey = 'member_prod_' . md5("{$start_date}_{$end_date}_{$kecamatan}_{$nama_barang}") . ($end_date >= $today ? "_{$today}" : '');

try {
    $output = dashboard_cache_remember($cacheKey, $ttl, function () use ($start_date, $end_date, $kecamatan, $nama_barang) {
        require_once '../connection/index.php';

        $db = isset($conn) ? $conn : (isset($pdo) ? $pdo : null);
        if (!$db) {
            return ['status' => 'error', 'message' => 'Koneksi database gagal.'];
        }

        $sql = "
        SELECT
            dtl_cusno,
            dtl_namamember,
            COUNT(DISTINCT(dtl_tanggal)) AS kunjungan,
            SUM(dtl_qty_pcs) AS qty_in_pcs,
            SUM(dtl_netto) AS dtl_netto,
            SUM(dtl_margin) AS dtl_margin,
            round(SUM(dtl_margin) / NULLIF(SUM(dtl_netto), 0) * 100, 2) AS dtl_margin_persen
        FROM (
            SELECT
                dtl_tanggal,
                CASE WHEN dtl_rtype = 'S' THEN dtl_netto - dtl_hpp ELSE (dtl_netto - dtl_hpp) * -1 END AS dtl_margin,
                CASE WHEN dtl_rtype = 'R' THEN (dtl_netto * -1) ELSE dtl_netto END AS dtl_netto,
                dtl_qty_pcs,
                dtl_cusno,
                dtl_namamember
            FROM (
                SELECT
                    date_trunc('day', trjd_transactiondate) AS dtl_tanggal,
                    trjd_transactiontype AS dtl_rtype,
                    trjd_cus_kodemember AS dtl_cusno,
                    cus_namamember AS dtl_namamember,
                    CASE WHEN prd_unit = 'KG' AND prd_frac = 1000 THEN trjd_quantity ELSE trjd_quantity * prd_frac END AS dtl_qty_pcs,
                    CASE WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt ELSE CASE WHEN coalesce(tko_kodesbu, 'z') IN ('O', 'I') THEN CASE WHEN tko_tipeomi IN ('HE', 'HG') THEN trjd_nominalamt - (CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END) ELSE trjd_nominalamt END ELSE trjd_nominalamt - (CASE WHEN substr(trjd_create_by, 1, 2) = 'EX' THEN 0 ELSE CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END END) END END AS dtl_netto,
                    CASE WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt - (CASE WHEN prd_markupstandard IS NULL THEN (5 * trjd_nominalamt) / 100 ELSE (prd_markupstandard * trjd_nominalamt) / 100 END) ELSE (trjd_quantity / CASE WHEN prd_unit = 'KG' THEN 1000 ELSE 1 END) * trjd_baseprice END AS dtl_hpp
                FROM tbtr_jualdetail
                LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd
                LEFT JOIN tbmaster_tokoigr ON trjd_cus_kodemember = tko_kodecustomer
                LEFT JOIN tbmaster_customer ON trjd_cus_kodemember = cus_kodemember
                LEFT JOIN tbmaster_customercrm ON trjd_cus_kodemember = crm_kodemember
                WHERE trjd_transactiondate >= $1::timestamp
                  AND trjd_transactiondate < ($2::date + INTERVAL '1 day')
                  AND prd_deskripsipanjang = $3
                  AND UPPER(coalesce(crm_kecamatan_usaha, 'LAIN-LAIN')) = $4
            ) sls
        ) z
        GROUP BY z.dtl_cusno, z.dtl_namamember
        HAVING coalesce(SUM(dtl_netto), 0) <> 0
        ORDER BY qty_in_pcs DESC
        ";

        $result_data = [];
        if ($db instanceof PDO) {
            $stmt = $db->prepare($sql);
            $stmt->execute([$start_date, $end_date, $nama_barang, $kecamatan]);
            $result_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $query_run = pg_query_params($db, $sql, [$start_date, $end_date, $nama_barang, $kecamatan]);
            if ($query_run) {
                $fetch = pg_fetch_all($query_run);
                if ($fetch !== false) $result_data = $fetch;
            }
            pg_close($db);
        }

        return ['status' => 'success', 'data' => $result_data];
    });

    echo json_encode($output);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
