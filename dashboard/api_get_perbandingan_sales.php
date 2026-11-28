<?php
header('Content-Type: application/json');
require_once __DIR__ . '/cache_helper.php';

$response = [
    'status' => 'error',
    'message' => 'Terjadi kesalahan',
    'data' => [],
    'info_date' => []
];

$sanitizeDate = function ($val, $fallback) {
    if (!is_string($val) || trim($val) === '') return $fallback;
    $dt = DateTime::createFromFormat('Y-m-d', trim($val));
    return ($dt && $dt->format('Y-m-d') === trim($val)) ? trim($val) : $fallback;
};

try {
    $period = isset($_GET['period']) ? $_GET['period'] : 'daily';
    $start_current = $sanitizeDate($_GET['start_date'] ?? '', date('Y-m-01'));
    $end_current   = $sanitizeDate($_GET['end_date'] ?? '', date('Y-m-d'));

    $start_last_month = date('Y-m-d', strtotime($start_current . ' -1 month'));
    $end_last_month   = date('Y-m-d', strtotime($end_current . ' -1 month'));
    $start_last_year  = date('Y-m-d', strtotime($start_current . ' -1 year'));
    $end_last_year    = date('Y-m-d', strtotime($end_current . ' -1 year'));

    $response['info_date'] = [
        'start' => date('d M Y', strtotime($start_current)),
        'end'   => date('d M Y', strtotime($end_current))
    ];

    $today = date('Y-m-d');

    // Ambil agregasi harian per window tanggal secara terpisah agar histori bulan lalu & tahun lalu bisa di-cache 6 jam
    $fetchDailyWindow = function (string $start, string $end) use ($today) {
        $ttl = ($end < $today) ? 21600 : 60;
        $cacheKey = "perbandingan_sales_win_{$start}_{$end}" . ($end >= $today ? "_{$today}" : '');

        return dashboard_cache_remember($cacheKey, $ttl, function () use ($start, $end) {
            include '../connection/index.php';

            $sql = "
                WITH SalesDaily AS (
                    SELECT
                        date_trunc('day', trjd_transactiondate)::date AS dtl_tanggal,
                        SUM(
                            CASE
                                WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt
                                ELSE
                                    CASE
                                        WHEN coalesce(tko_kodesbu, 'z') IN ('O', 'I') THEN
                                            CASE WHEN tko_tipeomi IN ('HE', 'HG') THEN
                                                trjd_nominalamt - (CASE WHEN trjd_flagtax2 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END)
                                            ELSE trjd_nominalamt END
                                        ELSE
                                            trjd_nominalamt - (CASE WHEN substr(trjd_create_by, 1, 2) = 'EX' THEN 0 ELSE CASE WHEN trjd_flagtax2 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END END)
                                    END
                            END
                        ) AS sales,
                        SUM(
                            (
                                CASE
                                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN trjd_nominalamt
                                    ELSE
                                        CASE WHEN coalesce(tko_kodesbu, 'z') IN ('O', 'I') THEN CASE WHEN tko_tipeomi IN ('HE', 'HG') THEN trjd_nominalamt - (CASE WHEN trjd_flagtax2 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END) ELSE trjd_nominalamt END ELSE trjd_nominalamt - (CASE WHEN substr(trjd_create_by, 1, 2) = 'EX' THEN 0 ELSE CASE WHEN trjd_flagtax2 = 'Y' AND coalesce(trjd_flagtax2, 'z') IN ('Y', 'z') AND coalesce(prd_kodetag, 'zz') <> 'Q' THEN (trjd_nominalamt - (trjd_nominalamt / (1 + (coalesce(prd_ppn, 10) / 100)))) ELSE 0 END END) END
                                END
                            ) -
                            (
                                CASE
                                    WHEN trjd_divisioncode = '5' AND substr(trjd_division, 1, 2) = '39' THEN
                                        trjd_nominalamt - (CASE WHEN prd_markupstandard IS NULL THEN (5 * trjd_nominalamt) / 100 ELSE (prd_markupstandard * trjd_nominalamt) / 100 END)
                                    ELSE
                                        (trjd_quantity / CASE WHEN prd_unit = 'KG' THEN 1000 ELSE 1 END) * trjd_baseprice
                                END
                            )
                        ) AS margin
                    FROM tbtr_jualdetail
                    LEFT JOIN tbmaster_prodmast ON trjd_prdcd = prd_prdcd
                    LEFT JOIN tbmaster_tokoigr ON trjd_cus_kodemember = tko_kodecustomer
                    WHERE trjd_transactiondate >= $1::timestamp
                      AND trjd_transactiondate < ($2::date + INTERVAL '1 day')
                    GROUP BY date_trunc('day', trjd_transactiondate)::date
                ),
                OngkirDaily AS (
                    SELECT
                        date_trunc('day', b.obi_tglstruk)::date AS dtl_tanggal,
                        SUM(COALESCE(p.pot_ongkir, 0)) AS ongkir
                    FROM tbtr_obi_h b
                    LEFT JOIN payment_klikigr p ON b.obi_kdmember = p.kode_member AND b.obi_nopb = p.no_pb
                    WHERE b.obi_recid = '6'
                      AND b.obi_tglstruk >= $1::timestamp
                      AND b.obi_tglstruk < ($2::date + INTERVAL '1 day')
                      AND p.pot_ongkir <> 0
                    GROUP BY date_trunc('day', b.obi_tglstruk)::date
                )
                SELECT
                    COALESCE(s.dtl_tanggal, o.dtl_tanggal) AS tanggal,
                    TRUNC(COALESCE(s.sales, 0)) AS sales,
                    TRUNC(COALESCE(s.margin, 0)) AS margin,
                    TRUNC(COALESCE(o.ongkir, 0)) AS ongkir
                FROM SalesDaily s
                FULL OUTER JOIN OngkirDaily o ON s.dtl_tanggal = o.dtl_tanggal
                ORDER BY tanggal ASC
            ";

            $res = pg_query_params($conn, $sql, [$start, $end]);
            if (!$res) {
                $err = pg_last_error($conn);
                pg_close($conn);
                throw new Exception('Query error: ' . $err);
            }
            $rows = pg_fetch_all($res);
            pg_close($conn);
            return $rows ? $rows : [];
        });
    };

    $rowsCurr = $fetchDailyWindow($start_current, $end_current);
    $rowsPrevMonth = $fetchDailyWindow($start_last_month, $end_last_month);
    $rowsPrevYear = $fetchDailyWindow($start_last_year, $end_last_year);

    if ($period === 'monthly') {
        $sumRows = function (array $rows): array {
            $s = 0; $m = 0; $o = 0;
            foreach ($rows as $r) {
                $s += (float)$r['sales'];
                $m += (float)$r['margin'];
                $o += (float)$r['ongkir'];
            }
            return [$s, $m, $o];
        };
        [$sCurr, $mCurr, $oCurr] = $sumRows($rowsCurr);
        [$sPrevM, $mPrevM, $oPrevM] = $sumRows($rowsPrevMonth);
        [$sPrevY, $mPrevY, $oPrevY] = $sumRows($rowsPrevYear);

        $data = [[
            'tanggal' => 'Periode Ini',
            'sales_bulan_ini' => $sCurr,
            'margin_bulan_ini' => $mCurr,
            'ongkir_bulan_ini' => $oCurr,
            'sales_bulan_lalu' => $sPrevM,
            'margin_bulan_lalu' => $mPrevM,
            'ongkir_bulan_lalu' => $oPrevM,
            'sales_tahun_lalu' => $sPrevY,
            'margin_tahun_lalu' => $mPrevY,
            'ongkir_tahun_lalu' => $oPrevY
        ]];
    } else {
        $maxCount = max(count($rowsCurr), count($rowsPrevMonth), count($rowsPrevYear));
        $dailyData = [];

        for ($i = 0; $i < $maxCount; $i++) {
            $c = $rowsCurr[$i] ?? null;
            $pm = $rowsPrevMonth[$i] ?? null;
            $py = $rowsPrevYear[$i] ?? null;
            $dailyData[] = [
                'rank' => $i + 1,
                'sales_bulan_ini' => (float)($c['sales'] ?? 0),
                'margin_bulan_ini' => (float)($c['margin'] ?? 0),
                'ongkir_bulan_ini' => (float)($c['ongkir'] ?? 0),
                'sales_bulan_lalu' => (float)($pm['sales'] ?? 0),
                'margin_bulan_lalu' => (float)($pm['margin'] ?? 0),
                'ongkir_bulan_lalu' => (float)($pm['ongkir'] ?? 0),
                'sales_tahun_lalu' => (float)($py['sales'] ?? 0),
                'margin_tahun_lalu' => (float)($py['margin'] ?? 0),
                'ongkir_tahun_lalu' => (float)($py['ongkir'] ?? 0),
            ];
        }

        if ($period === 'weekly') {
            $weekly = [];
            foreach ($dailyData as $row) {
                $wk = (int)ceil($row['rank'] / 7.0);
                if (!isset($weekly[$wk])) {
                    $weekly[$wk] = [
                        'tanggal' => 'Minggu Ke-' . $wk,
                        'sales_bulan_ini' => 0, 'margin_bulan_ini' => 0, 'ongkir_bulan_ini' => 0,
                        'sales_bulan_lalu' => 0, 'margin_bulan_lalu' => 0, 'ongkir_bulan_lalu' => 0,
                        'sales_tahun_lalu' => 0, 'margin_tahun_lalu' => 0, 'ongkir_tahun_lalu' => 0,
                    ];
                }
                foreach (['sales_bulan_ini', 'margin_bulan_ini', 'ongkir_bulan_ini', 'sales_bulan_lalu', 'margin_bulan_lalu', 'ongkir_bulan_lalu', 'sales_tahun_lalu', 'margin_tahun_lalu', 'ongkir_tahun_lalu'] as $k) {
                    $weekly[$wk][$k] += $row[$k];
                }
            }
            $data = array_values($weekly);
        } else {
            $data = [];
            foreach ($dailyData as $row) {
                $row['tanggal'] = 'Hari Ke-' . $row['rank'];
                unset($row['rank']);
                $data[] = $row;
            }
        }

        if (count($data) > 0) {
            $total_row = [
                'tanggal' => 'Total',
                'sales_bulan_ini' => 0, 'margin_bulan_ini' => 0, 'ongkir_bulan_ini' => 0,
                'sales_bulan_lalu' => 0, 'margin_bulan_lalu' => 0, 'ongkir_bulan_lalu' => 0,
                'sales_tahun_lalu' => 0, 'margin_tahun_lalu' => 0, 'ongkir_tahun_lalu' => 0
            ];
            foreach ($data as $row) {
                foreach (['sales_bulan_ini', 'margin_bulan_ini', 'ongkir_bulan_ini', 'sales_bulan_lalu', 'margin_bulan_lalu', 'ongkir_bulan_lalu', 'sales_tahun_lalu', 'margin_tahun_lalu', 'ongkir_tahun_lalu'] as $k) {
                    $total_row[$k] += (float)$row[$k];
                }
            }
            $data[] = $total_row;
        }
    }

    $response['status'] = 'success';
    $response['message'] = 'Data berhasil diambil';
    $response['data'] = $data;
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
