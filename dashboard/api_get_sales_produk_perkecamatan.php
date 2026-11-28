<?php
// dashboard/api_get_sales_produk_perkecamatan.php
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
$sort_order  = (isset($_GET['sort']) && $_GET['sort'] === 'asc') ? 'asc' : 'desc';
$chart_limit = isset($_GET['limit']) ? max(10, min(100, (int)$_GET['limit'])) : 30;
$list_limit  = max($chart_limit, 50);

$today = date('Y-m-d');
$ttl = ($end_date < $today) ? 21600 : 120;
$cacheKey = "sales_kec_{$start_date}_{$end_date}_{$sort_order}_{$chart_limit}" . ($end_date >= $today ? "_{$today}" : '');

try {
    $output = dashboard_cache_remember($cacheKey, $ttl, function () use ($start_date, $end_date, $sort_order, $chart_limit, $list_limit) {
        require_once '../connection/index.php';

        $db = isset($conn) ? $conn : (isset($pdo) ? $pdo : null);
        if (!$db) {
            return ['status' => 'error', 'message' => 'Variabel koneksi database tidak ditemukan. Cek connection/index.php'];
        }

        // Filter tanggal langsung di dalam subquery (SARGable) & hapus join tbmaster_divisi yang tidak terpakai
        $sql = "
            SELECT
                z.dtl_kecamatan,
                z.dtl_prdcd,
                z.dtl_nama_barang,
                COUNT(DISTINCT(z.dtl_struk)) AS jumlah_transaksi,
                SUM(z.dtl_qty_pcs)           AS total_qty_pcs,
                SUM(ROUND(z.dtl_gross))      AS total_gross,
                SUM(ROUND(z.dtl_netto))      AS total_netto,
                SUM(ROUND(z.dtl_margin))     AS total_margin
            FROM (
                SELECT
                    dtl_struk,
                    dtl_prdcd,
                    dtl_nama_barang,
                    dtl_qty_pcs,
                    CASE WHEN dtl_rtype = 'S' THEN dtl_gross ELSE dtl_gross * -1 END AS dtl_gross,
                    CASE WHEN dtl_rtype = 'R' THEN (dtl_netto * -1) ELSE dtl_netto END AS dtl_netto,
                    CASE WHEN dtl_rtype = 'S' THEN dtl_netto - dtl_hpp ELSE (dtl_netto - dtl_hpp) * -1 END AS dtl_margin,
                    dtl_kecamatan
                FROM (
                    SELECT
                        to_char(trjd_transactiondate, 'yyyymmdd') || trjd_create_by || trjd_transactionno || trjd_transactiontype AS dtl_struk,
                        substr(trjd_prdcd, 1, length(trjd_prdcd)-1) || '0' AS dtl_prdcd,
                        prd_deskripsipanjang AS dtl_nama_barang,
                        trjd_transactiontype AS dtl_rtype,
                        UPPER(coalesce(crm_kecamatan_usaha, 'LAIN-LAIN')) AS dtl_kecamatan,
                        CASE WHEN prd_unit = 'KG' AND prd_frac = 1000 THEN trjd_quantity ELSE trjd_quantity * prd_frac END AS dtl_qty_pcs,
                        CASE WHEN trjd_flagtax1 = 'Y' AND trjd_create_by IN ('IDM', 'OMI', 'BKL') THEN trjd_nominalamt * 11.1 / 10 ELSE trjd_nominalamt END AS dtl_gross,
                        CASE WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt ELSE CASE WHEN coalesce(tko_kodesbu, 'z') IN ('O', 'I') THEN CASE WHEN tko_tipeomi IN ('HE', 'HG') THEN trjd_nominalamt - (CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END) ELSE trjd_nominalamt END ELSE trjd_nominalamt - (CASE WHEN substr(trjd_create_by, 1, 2) = 'EX' THEN 0 ELSE CASE WHEN trjd_flagtax1 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END END) END END AS dtl_netto,
                        CASE WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt - (CASE WHEN prd_markupstandard IS NULL THEN (5 * trjd_nominalamt) / 100 ELSE (prd_markupstandard * trjd_nominalamt) / 100 END) ELSE (trjd_quantity / CASE WHEN prd_unit = 'KG' THEN 1000 ELSE 1 END) * trjd_baseprice END AS dtl_hpp
                    FROM tbtr_jualdetail
                    LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd
                    LEFT JOIN tbmaster_tokoigr ON trjd_cus_kodemember = tko_kodecustomer
                    LEFT JOIN tbmaster_customercrm ON trjd_cus_kodemember = crm_kodemember AND crm_kodeigr = '2P'
                    WHERE trjd_transactiondate >= $1::timestamp
                      AND trjd_transactiondate < ($2::date + INTERVAL '1 day')
                ) sls
            ) z
            GROUP BY z.dtl_kecamatan, z.dtl_prdcd, z.dtl_nama_barang
            HAVING coalesce(SUM(dtl_netto), 0) <> 0
            ORDER BY z.dtl_kecamatan ASC, total_netto DESC
        ";

        $result_data = [];
        if ($db instanceof PDO) {
            $stmt = $db->prepare($sql);
            $stmt->execute([$start_date, $end_date]);
            $result_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $query_run = pg_query_params($db, $sql, [$start_date, $end_date]);
            if (!$query_run) {
                throw new Exception(pg_last_error($db));
            }
            $fetched = pg_fetch_all($query_run);
            $result_data = ($fetched !== false) ? $fetched : [];
            pg_close($db);
        }

        $data_by_kecamatan = [];
        $global_total = ['sales' => 0, 'margin' => 0, 'qty' => 0];

        foreach ($result_data as $row) {
            $kec = $row['dtl_kecamatan'];
            if (!isset($data_by_kecamatan[$kec])) {
                $data_by_kecamatan[$kec] = [
                    'name' => $kec,
                    'total_sales' => 0,
                    'total_margin' => 0,
                    'total_trx' => 0,
                    'total_qty' => 0,
                    'products' => []
                ];
            }

            $sales  = floatval($row['total_netto']);
            $margin = floatval($row['total_margin']);
            $trx    = intval($row['jumlah_transaksi']);
            $qty    = floatval($row['total_qty_pcs']);

            $data_by_kecamatan[$kec]['total_sales']  += $sales;
            $data_by_kecamatan[$kec]['total_margin'] += $margin;
            $data_by_kecamatan[$kec]['total_trx']    += $trx;
            $data_by_kecamatan[$kec]['total_qty']    += $qty;

            $global_total['sales']  += $sales;
            $global_total['margin'] += $margin;
            $global_total['qty']    += $qty;

            $data_by_kecamatan[$kec]['products'][] = [
                'name'   => $row['dtl_nama_barang'],
                'code'   => $row['dtl_prdcd'],
                'sales'  => $sales,
                'qty'    => $qty,
                'trx'    => $trx,
                'margin' => $margin
            ];
        }

        $final_data = [];
        foreach ($data_by_kecamatan as $kec_name => $kec_data) {
            $avg_sales = ($kec_data['total_trx'] > 0) ? ($kec_data['total_sales'] / $kec_data['total_trx']) : 0;

            $products_by_qty = $kec_data['products'];
            usort($products_by_qty, function ($a, $b) {
                return $b['qty'] <=> $a['qty'];
            });
            $top_qty = array_slice($products_by_qty, 0, $list_limit);

            $products_by_sales = $kec_data['products'];
            usort($products_by_sales, function ($a, $b) {
                return $b['sales'] <=> $a['sales'];
            });
            $top_sales  = array_slice($products_by_sales, 0, $list_limit);
            $chart_data = array_slice($products_by_sales, 0, $chart_limit);

            $final_data[] = [
                'kecamatan' => $kec_name,
                'summary'   => [
                    'sales'     => $kec_data['total_sales'],
                    'margin'    => $kec_data['total_margin'],
                    'trx'       => $kec_data['total_trx'],
                    'avg_sales' => $avg_sales
                ],
                'top_products_qty'   => $top_qty,
                'top_products_sales' => $top_sales,
                'chart_data'         => $chart_data
            ];
        }

        usort($final_data, function ($a, $b) use ($sort_order) {
            return ($sort_order === 'asc')
                ? ($a['summary']['sales'] <=> $b['summary']['sales'])
                : ($b['summary']['sales'] <=> $a['summary']['sales']);
        });

        return [
            'status' => 'success',
            'global' => $global_total,
            'limit'  => $chart_limit,
            'data'   => $final_data
        ];
    });

    echo json_encode($output);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
