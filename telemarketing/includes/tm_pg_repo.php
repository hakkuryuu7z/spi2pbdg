<?php
declare(strict_types=1);

/**
 * REPOSITORY POSTGRESQL READ-ONLY (spibdg2h)
 * Menggunakan koneksi existing getPDO() dari config_shared/config.php.
 * Semua query menggunakan parameter binding, agregasi PostgreSQL, sargable date ranges,
 * dan file caching ringan (90 detik) untuk agregasi member agar performa tetap cepat.
 */

require_once __DIR__ . '/tm_config.php';

class TelemarketingPgRepo {
    private static ?PDO $pg = null;

    public static function pg(): PDO {
        if (self::$pg === null) {
            self::$pg = getPDO();
            try {
                self::$pg->exec("SET statement_timeout = '20000'");
                self::$pg->exec("SET TIME ZONE 'Asia/Jakarta'");
            } catch (Throwable $e) {
                // ignore if unsupported
            }
        }
        return self::$pg;
    }

    /**
     * Filter SQL standar untuk Member Merah SPI Cabang 2H
     */
    private static function memberScopeSql(string $scope, string $alias = 'c'): string {
        $base = "
            {$alias}.cus_kodeigr = '2H'
            AND ({$alias}.cus_recordid IS NULL OR {$alias}.cus_recordid = '')
            AND COALESCE(UPPER(TRIM({$alias}.cus_namamember)), '') <> 'NEW'
            AND COALESCE(UPPER(TRIM({$alias}.cus_namamember)), '') NOT LIKE 'SIMULASI%'
            AND COALESCE({$alias}.cus_flagmemberkhusus, '') = 'Y'
        ";
        if ($scope === 'spi_only') {
            $base .= " AND COALESCE(UPPER(TRIM({$alias}.cus_flag_spi)), '') = 'Y' ";
        }
        return $base;
    }

    /**
     * Ambil seluruh master Member Merah 2H + agregasi transaksi 180 hari (dari tbtr_obi_h & tbtr_jualheader)
     * Di-cache 90 detik karena mencakup 2.034 member aktif (ringan di RAM ~1.5MB, hemat 95% beban DB!)
     */
    public static function getMemberMetricsDataset(string $scope, string $periodStart, string $periodEnd, string $prevStart, string $prevEnd, bool $forceRefresh = false): array {
        $cacheKey = "tm_dataset_v2_{$scope}_{$periodStart}_{$periodEnd}_{$prevStart}_{$prevEnd}";
        if (!$forceRefresh) {
            $cached = tmCacheGet($cacheKey, 90);
            if ($cached !== null) {
                return $cached;
            }
        }

        $pg = self::pg();
        $scopeSql = self::memberScopeSql($scope, 'c');

        // 1. Master Member + CRM + Outlet (2.034 baris, super cepat <150ms)
        $sqlMembers = "
            SELECT
                TRIM(c.cus_kodemember) AS kode_member,
                TRIM(COALESCE(c.cus_namamember, '')) AS nama_member,
                TRIM(COALESCE(c.cus_namaktp, '')) AS nama_pemilik,
                TRIM(COALESCE(NULLIF(TRIM(c.cus_hpmember), ''), NULLIF(TRIM(c.cus_tlpmember), ''), NULLIF(TRIM(crm.crm_nohppic1), ''), '')) AS no_hp,
                TRIM(COALESCE(NULLIF(TRIM(crm.crm_alamatusaha1), ''), NULLIF(TRIM(c.cus_alamatmember1), ''), '')) AS alamat,
                TRIM(COALESCE(crm.crm_kecamatan_usaha, c.cus_kecamatan_surat, '')) AS kecamatan,
                TRIM(COALESCE(c.cus_nosalesman, '')) AS mr,
                TRIM(COALESCE(o.out_namaoutlet, c.cus_kodeoutlet, '')) AS jenis_outlet,
                COALESCE(c.cus_flag_spi, 'N') AS flag_spi,
                COALESCE(c.cus_jarak, 0) AS jarak_km,
                TO_CHAR(c.cus_tglregistrasi, 'YYYY-MM-DD') AS tgl_registrasi,
                COALESCE(c.cus_flagdaftarklik, 'N') AS flag_klik
            FROM tbmaster_customer c
            LEFT JOIN tbmaster_customercrm crm ON crm.crm_kodemember = c.cus_kodemember
            LEFT JOIN tbmaster_outlet o ON o.out_kodeoutlet = c.cus_kodeoutlet AND o.out_kodeigr = c.cus_kodeigr
            WHERE {$scopeSql}
            ORDER BY c.cus_kodemember ASC
        ";
        $members = $pg->query($sqlMembers)->fetchAll(PDO::FETCH_ASSOC);

        // 2. Agregasi transaksi 180 hari terakhir dari tbtr_obi_h (sumber PB/Order SPI yang terindeks pada obi_tgltrans)
        //    plus periode aktif & periode sebelumnya dalam 1 single-pass query!
        $win180 = date('Y-m-d', strtotime('-180 days'));
        $minDate = min($win180, $prevStart);

        $sqlObi = "
            WITH base_obi AS (
                SELECT
                    TRIM(obi_kdmember) AS kd,
                    obi_tglpb::date AS tgl,
                    obi_nopb,
                    COALESCE(NULLIF(obi_realorder, 0), obi_ttlorder, 0)
                        + COALESCE(NULLIF(obi_realppn, 0), obi_ttlppn, 0)
                        - COALESCE(NULLIF(obi_realdiskon, 0), obi_ttldiskon, 0) AS nilai_order,
                    COALESCE(obi_recid, '0') AS recid
                FROM tbtr_obi_h
                WHERE obi_tgltrans >= :min_date::date
                  AND obi_tgltrans < CURRENT_DATE + INTERVAL '1 day'
                  AND obi_kdmember IS NOT NULL
                  AND COALESCE(UPPER(obi_recid), '') NOT LIKE '%B%'
            ),
            last_row AS (
                SELECT DISTINCT ON (kd)
                    kd,
                    tgl AS last_trx_date,
                    nilai_order AS last_trx_value,
                    obi_nopb AS last_nopb
                FROM base_obi
                ORDER BY kd, tgl DESC, obi_nopb DESC
            ),
            agg AS (
                SELECT
                    kd,
                    COUNT(DISTINCT obi_nopb) AS freq_180d,
                    MIN(tgl) AS first_180d,
                    MAX(tgl) AS max_180d,
                    COALESCE(SUM(nilai_order), 0) AS total_180d,
                    COUNT(DISTINCT obi_nopb) FILTER (WHERE tgl BETWEEN :p_start::date AND :p_end::date) AS freq_curr,
                    COALESCE(SUM(nilai_order) FILTER (WHERE tgl BETWEEN :p_start::date AND :p_end::date), 0) AS val_curr,
                    COUNT(DISTINCT obi_nopb) FILTER (WHERE tgl BETWEEN :prev_start::date AND :prev_end::date) AS freq_prev,
                    COALESCE(SUM(nilai_order) FILTER (WHERE tgl BETWEEN :prev_start::date AND :prev_end::date), 0) AS val_prev,
                    COUNT(DISTINCT obi_nopb) FILTER (WHERE tgl >= DATE_TRUNC('month', CURRENT_DATE)::date) AS freq_mtd,
                    COALESCE(SUM(nilai_order) FILTER (WHERE tgl >= DATE_TRUNC('month', CURRENT_DATE)::date), 0) AS val_mtd
                FROM base_obi
                GROUP BY kd
            )
            SELECT
                a.kd,
                TO_CHAR(l.last_trx_date, 'YYYY-MM-DD') AS last_trx_date,
                COALESCE(l.last_trx_value, 0) AS last_trx_value,
                l.last_nopb,
                a.freq_180d,
                TO_CHAR(a.first_180d, 'YYYY-MM-DD') AS first_180d,
                a.total_180d,
                a.freq_curr,
                a.val_curr,
                a.freq_prev,
                a.val_prev,
                a.freq_mtd,
                a.val_mtd
            FROM agg a
            LEFT JOIN last_row l ON l.kd = a.kd
        ";
        $stmtObi = $pg->prepare($sqlObi);
        $stmtObi->execute([
            ':min_date'   => $minDate,
            ':p_start'    => $periodStart,
            ':p_end'      => $periodEnd,
            ':prev_start' => $prevStart,
            ':prev_end'   => $prevEnd,
        ]);
        $obiMap = [];
        foreach ($stmtObi->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $obiMap[$r['kd']] = $r;
        }

        // 3. Fallback cepat untuk transaksi POS non-OBI (tbtr_jualheader) agar member yang belanja langsung di kasir juga terdeteksi
        $sqlJh = "
            SELECT
                TRIM(jh_cus_kodemember) AS kd,
                TO_CHAR(MAX(jh_transactiondate)::date, 'YYYY-MM-DD') AS last_jh_date,
                COUNT(DISTINCT jh_transactionno) FILTER (WHERE jh_transactiondate >= :p_start::date AND jh_transactiondate < :p_end::date + INTERVAL '1 day') AS jh_freq_curr,
                COALESCE(SUM(jh_transactionamt) FILTER (WHERE jh_transactiondate >= :p_start::date AND jh_transactiondate < :p_end::date + INTERVAL '1 day'), 0) AS jh_val_curr,
                COUNT(DISTINCT jh_transactionno) FILTER (WHERE jh_transactiondate >= :prev_start::date AND jh_transactiondate < :prev_end::date + INTERVAL '1 day') AS jh_freq_prev,
                COALESCE(SUM(jh_transactionamt) FILTER (WHERE jh_transactiondate >= :prev_start::date AND jh_transactiondate < :prev_end::date + INTERVAL '1 day'), 0) AS jh_val_prev,
                COALESCE(SUM(jh_transactionamt) FILTER (WHERE jh_transactiondate >= DATE_TRUNC('month', CURRENT_DATE)), 0) AS jh_val_mtd
            FROM tbtr_jualheader
            WHERE jh_transactiondate >= :min_date::date
              AND jh_transactiondate < CURRENT_DATE + INTERVAL '1 day'
              AND jh_cus_kodemember IS NOT NULL
              AND COALESCE(jh_flagrefund, '') <> 'Y'
            GROUP BY TRIM(jh_cus_kodemember)
        ";
        $stmtJh = $pg->prepare($sqlJh);
        $stmtJh->execute([
            ':min_date'   => $minDate,
            ':p_start'    => $periodStart,
            ':p_end'      => $periodEnd,
            ':prev_start' => $prevStart,
            ':prev_end'   => $prevEnd,
        ]);
        $jhMap = [];
        foreach ($stmtJh->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $jhMap[$r['kd']] = $r;
        }

        $todayTs = strtotime(date('Y-m-d'));
        $dataset = [];
        $mrList = [];
        $kecList = [];

        foreach ($members as $m) {
            $kd = $m['kode_member'];
            $obi = $obiMap[$kd] ?? null;
            $jh  = $jhMap[$kd] ?? null;

            // Gabungkan tanggal terakhir transaksi dari OBI maupun POS (ambil terbaru)
            $lastDate = $obi['last_trx_date'] ?? null;
            if (!empty($jh['last_jh_date']) && ($lastDate === null || $jh['last_jh_date'] > $lastDate)) {
                $lastDate = $jh['last_jh_date'];
            }

            $daysSince = $lastDate ? max(0, (int)(($todayTs - strtotime($lastDate)) / 86400)) : null;

            // Prioritaskan nilai transaksi OBI; jika OBI kosong tapi POS ada, gunakan POS (hindari double count karena OBI masuk ke jualheader saat struk!)
            $freqCurr = ($obi && (int)$obi['freq_curr'] > 0) ? (int)$obi['freq_curr'] : (int)($jh['jh_freq_curr'] ?? 0);
            $valCurr  = ($obi && (float)$obi['val_curr'] > 0) ? (float)$obi['val_curr'] : (float)($jh['jh_val_curr'] ?? 0);
            $freqPrev = ($obi && (int)$obi['freq_prev'] > 0) ? (int)$obi['freq_prev'] : (int)($jh['jh_freq_prev'] ?? 0);
            $valPrev  = ($obi && (float)$obi['val_prev'] > 0) ? (float)$obi['val_prev'] : (float)($jh['jh_val_prev'] ?? 0);
            $valMtd   = ($obi && (float)$obi['val_mtd'] > 0) ? (float)$obi['val_mtd'] : (float)($jh['jh_val_mtd'] ?? 0);

            $freq180  = (int)($obi['freq_180d'] ?? 0);
            $total180 = (float)($obi['total_180d'] ?? 0);
            $avgTrx   = $freq180 > 0 ? round($total180 / $freq180, 0) : ($freqCurr > 0 ? round($valCurr / $freqCurr, 0) : 0);

            // Interval belanja normal (hari rata-rata antar order dalam 180 hari)
            $normalInterval = null;
            if ($freq180 > 1 && !empty($obi['first_180d']) && !empty($obi['last_trx_date'])) {
                $spanDays = max(1, (int)((strtotime($obi['last_trx_date']) - strtotime($obi['first_180d'])) / 86400));
                $normalInterval = (int)round($spanDays / ($freq180 - 1));
            }

            if ($m['mr'] !== '') $mrList[$m['mr']] = true;
            if ($m['kecamatan'] !== '') $kecList[$m['kecamatan']] = true;

            $dataset[$kd] = [
                'kode_member'     => $kd,
                'nama_member'     => $m['nama_member'],
                'nama_pemilik'    => $m['nama_pemilik'],
                'no_hp'           => $m['no_hp'],
                'wa_number'       => tmFormatWaNumber($m['no_hp']),
                'alamat'          => $m['alamat'],
                'kecamatan'       => $m['kecamatan'],
                'mr'              => $m['mr'],
                'jenis_outlet'    => $m['jenis_outlet'],
                'flag_spi'        => $m['flag_spi'],
                'jarak_km'        => (float)$m['jarak_km'],
                'tgl_registrasi'  => $m['tgl_registrasi'],
                'last_trx_date'   => $lastDate,
                'days_since_trx'  => $daysSince,
                'last_trx_value'  => (float)($obi['last_trx_value'] ?? 0),
                'last_nopb'       => $obi['last_nopb'] ?? null,
                'normal_interval' => $normalInterval,
                'avg_trx_value'   => (float)$avgTrx,
                'freq_180d'       => $freq180,
                'total_180d'      => $total180,
                'freq_curr'       => $freqCurr,
                'val_curr'        => $valCurr,
                'freq_prev'       => $freqPrev,
                'val_prev'        => $valPrev,
                'val_mtd'         => $valMtd,
            ];
        }

        $mrArr = array_keys($mrList);
        sort($mrArr);
        $kecArr = array_keys($kecList);
        sort($kecArr);

        $result = [
            'generated_at' => date('Y-m-d H:i:s'),
            'total_target' => count($dataset),
            'mr_list'      => $mrArr,
            'kec_list'     => $kecArr,
            'members'      => $dataset,
        ];

        tmCacheSet($cacheKey, $result);
        return $result;
    }

    /**
     * Ambil daftar order/transaksi PB OBI member (dengan filter & pagination di PostgreSQL)
     */
    public static function getOrders(array $filters): array {
        $pg = self::pg();
        $start  = $filters['start'] ?? date('Y-m-01');
        $end    = $filters['end'] ?? date('Y-m-d');
        $q      = trim((string)($filters['q'] ?? ''));
        $status = trim((string)($filters['status'] ?? ''));
        $minVal = isset($filters['min_val']) && $filters['min_val'] !== '' ? (float)$filters['min_val'] : null;
        $mr     = trim((string)($filters['mr'] ?? ''));
        $member = trim((string)($filters['member'] ?? ''));
        $allowedNoPbs = $filters['allowed_nopbs'] ?? null;
        $page   = max(1, (int)($filters['page'] ?? 1));
        $limit  = max(10, min(100, (int)($filters['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $where = [
            "h.obi_tgltrans >= :start::date",
            "h.obi_tgltrans < :end::date + INTERVAL '1 day'",
            "h.obi_kdmember IS NOT NULL"
        ];
        $params = [':start' => $start, ':end' => $end];

        if (is_array($allowedNoPbs)) {
            if (empty($allowedNoPbs)) {
                return [
                    'summary'     => ['total_rows' => 0, 'valid_orders' => 0, 'total_value' => 0.0],
                    'page'        => $page,
                    'limit'       => $limit,
                    'total_pages' => 1,
                    'items'       => [],
                ];
            }
            $inPh = [];
            foreach (array_values($allowedNoPbs) as $idx => $npb) {
                $pk = ':npb_' . $idx;
                $inPh[] = $pk;
                $params[$pk] = strtoupper(trim((string)$npb));
            }
            $where[] = "UPPER(TRIM(h.obi_nopb)) IN (" . implode(',', $inPh) . ")";
        }

        if ($member !== '') {
            $where[] = "TRIM(h.obi_kdmember) = :member";
            $params[':member'] = strtoupper($member);
        }
        if ($mr !== '') {
            $where[] = "TRIM(c.cus_nosalesman) = :mr";
            $params[':mr'] = $mr;
        }
        if ($q !== '') {
            $where[] = "(h.obi_nopb ILIKE :q OR h.obi_notrans ILIKE :q OR h.obi_kdmember ILIKE :q OR c.cus_namamember ILIKE :q)";
            $params[':q'] = '%' . $q . '%';
        }
        if ($status === 'selesai') {
            $where[] = "h.obi_recid = '6'";
        } elseif ($status === 'proses') {
            $where[] = "(h.obi_recid IS NULL OR h.obi_recid IN ('0','1','2','3','4','5','7'))";
        } elseif ($status === 'batal') {
            $where[] = "UPPER(COALESCE(h.obi_recid,'')) LIKE '%B%'";
        }
        if ($minVal !== null) {
            $where[] = "(COALESCE(NULLIF(h.obi_realorder,0), h.obi_ttlorder, 0) + COALESCE(NULLIF(h.obi_realppn,0), h.obi_ttlppn, 0) - COALESCE(NULLIF(h.obi_realdiskon,0), h.obi_ttldiskon, 0)) >= :minv";
            $params[':minv'] = $minVal;
        }

        $whereSql = implode(' AND ', $where);

        $sqlCnt = "
            SELECT
                COUNT(*) AS total_rows,
                COUNT(*) FILTER (WHERE COALESCE(UPPER(h.obi_recid),'') NOT LIKE '%B%') AS valid_orders,
                COALESCE(SUM(
                    CASE WHEN COALESCE(UPPER(h.obi_recid),'') NOT LIKE '%B%'
                    THEN COALESCE(NULLIF(h.obi_realorder,0), h.obi_ttlorder, 0)
                       + COALESCE(NULLIF(h.obi_realppn,0), h.obi_ttlppn, 0)
                       - COALESCE(NULLIF(h.obi_realdiskon,0), h.obi_ttldiskon, 0)
                    ELSE 0 END
                ), 0) AS total_value
            FROM tbtr_obi_h h
            LEFT JOIN tbmaster_customer c ON c.cus_kodemember = h.obi_kdmember
            WHERE {$whereSql}
        ";
        $stCnt = $pg->prepare($sqlCnt);
        $stCnt->execute($params);
        $summary = $stCnt->fetch(PDO::FETCH_ASSOC);

        $sqlList = "
            SELECT
                TO_CHAR(h.obi_tglpb, 'YYYY-MM-DD HH24:MI') AS tgl_pb,
                TO_CHAR(h.obi_tglpb, 'YYYY-MM-DD') AS tgl_date,
                h.obi_nopb AS no_pb,
                h.obi_notrans AS no_trans,
                COALESCE(h.obi_nostruk, '-') AS no_struk,
                TRIM(h.obi_kdmember) AS kode_member,
                COALESCE(TRIM(c.cus_namamember), 'MEMBER') AS nama_member,
                COALESCE(TRIM(c.cus_nosalesman), '-') AS mr,
                COALESCE(NULLIF(h.obi_realorder,0), h.obi_ttlorder, 0)
                    + COALESCE(NULLIF(h.obi_realppn,0), h.obi_ttlppn, 0)
                    - COALESCE(NULLIF(h.obi_realdiskon,0), h.obi_ttldiskon, 0) AS nilai_transaksi,
                COALESCE(NULLIF(h.obi_realitem,0), h.obi_itemorder, 0) AS jumlah_item,
                CASE
                    WHEN h.obi_recid IS NULL OR h.obi_recid = '0' THEN 'Siap Send HH'
                    WHEN h.obi_recid = '1' THEN 'Picking'
                    WHEN h.obi_recid = '2' THEN 'Packing'
                    WHEN h.obi_recid = '3' THEN 'Siap DSP'
                    WHEN h.obi_recid = '4' THEN 'Konfirmasi Bayar'
                    WHEN h.obi_recid = '5' THEN 'Siap Struk'
                    WHEN h.obi_recid = '6' THEN 'Selesai Struk'
                    WHEN h.obi_recid = '7' THEN 'Selesai Packing'
                    WHEN UPPER(h.obi_recid) LIKE '%B%' THEN 'Batal'
                    ELSE 'Lainnya'
                END AS status_pb,
                COALESCE(h.obi_recid, '0') AS obi_recid,
                CASE
                    WHEN h.obi_kdekspedisi ILIKE '%Ambil%' OR h.obi_kdekspedisi ILIKE '%Stock Point%' THEN 'Ambil Toko (ADT)'
                    WHEN h.obi_kdekspedisi ILIKE '%Mobil%' THEN 'COD Mobil'
                    WHEN h.obi_kdekspedisi ILIKE '%Motor%' THEN 'COD Motor'
                    ELSE COALESCE(h.obi_kdekspedisi, 'Lainnya')
                END AS status_pengiriman,
                COALESCE(NULLIF(TRIM(h.obi_clientsource),''), 'PB Online / KlikIGR') AS sumber_transaksi,
                COALESCE(h.obi_tipebayar, '-') AS tipe_bayar,
                COALESCE(h.obi_alasanbtl, '') AS alasan_batal,
                TO_CHAR(h.obi_mindeliverytime, 'DD/MM HH24:MI') AS est_kirim_mulai,
                TO_CHAR(h.obi_maxdeliverytime, 'DD/MM HH24:MI') AS est_kirim_maks,
                TO_CHAR(h.obi_sendpick, 'HH24:MI') AS jam_sendpick,
                TO_CHAR(h.obi_selesaipick, 'HH24:MI') AS jam_selesaipick
            FROM tbtr_obi_h h
            LEFT JOIN tbmaster_customer c ON c.cus_kodemember = h.obi_kdmember
            WHERE {$whereSql}
            ORDER BY h.obi_tglpb DESC, h.obi_notrans DESC
            LIMIT :lim OFFSET :off
        ";
        $stList = $pg->prepare($sqlList);
        foreach ($params as $k => $v) {
            $stList->bindValue($k, $v);
        }
        $stList->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stList->bindValue(':off', $offset, PDO::PARAM_INT);
        $stList->execute();

        return [
            'summary' => [
                'total_rows'   => (int)($summary['total_rows'] ?? 0),
                'valid_orders' => (int)($summary['valid_orders'] ?? 0),
                'total_value'  => (float)($summary['total_value'] ?? 0),
            ],
            'page'       => $page,
            'limit'      => $limit,
            'total_pages'=> max(1, (int)ceil(((int)($summary['total_rows'] ?? 0)) / $limit)),
            'items'      => $stList->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    /**
     * Ambil daftar transaksi OBI dalam periode untuk pencocokan atribusi telemarketing
     */
    public static function getValidOrdersForAttribution(string $start, string $end): array {
        $pg = self::pg();
        $stmt = $pg->prepare("
            SELECT
                TRIM(obi_kdmember) AS kode_member,
                TRIM(obi_nopb) AS no_pb,
                TO_CHAR(obi_tglpb, 'YYYY-MM-DD') AS tgl_pb,
                COALESCE(NULLIF(obi_realorder,0), obi_ttlorder, 0)
                    + COALESCE(NULLIF(obi_realppn,0), obi_ttlppn, 0)
                    - COALESCE(NULLIF(obi_realdiskon,0), obi_ttldiskon, 0) AS nilai_order
            FROM tbtr_obi_h
            WHERE obi_tgltrans >= :s::date
              AND obi_tgltrans < :e::date + INTERVAL '1 day'
              AND obi_kdmember IS NOT NULL
              AND COALESCE(UPPER(obi_recid), '') NOT LIKE '%B%'
        ");
        $stmt->execute([':s' => $start, ':e' => $end]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil master promo aktif untuk Member Merah SPI dari PostgreSQL (MD, Cashback, Gift)
     */
    public static function getActiveMasterPromos(string $type = 'all', string $q = '', int $limit = 60): array {
        $pg = self::pg();
        $results = [];
        $like = '%' . $q . '%';

        if ($type === 'all' || $type === 'promomd') {
            $sql = "
                SELECT
                    'PROMO_MD' AS jenis_promo,
                    TRIM(m.prmd_prdcd) AS kode_promo,
                    COALESCE(TRIM(p.prd_deskripsipanjang), TRIM(m.prmd_prdcd)) AS nama_promo,
                    TRIM(m.prmd_prdcd) AS plu,
                    COALESCE(TRIM(p.prd_deskripsipanjang), '-') AS nama_produk,
                    TO_CHAR(m.prmd_tglawal, 'YYYY-MM-DD') AS tgl_awal,
                    TO_CHAR(m.prmd_tglakhir, 'YYYY-MM-DD') AS tgl_akhir,
                    COALESCE(p.prd_hrgjual, 0) AS harga_normal,
                    COALESCE(m.prmd_hrgjual, 0) AS harga_promo,
                    COALESCE(m.prmd_potonganrph, 0) AS potongan_rp,
                    COALESCE(m.prmd_potonganpersen, 0) AS potongan_pct,
                    'Harga Promo Rp ' || TO_CHAR(COALESCE(m.prmd_hrgjual,0), 'FM999G999G999') || ' (Normal Rp ' || TO_CHAR(COALESCE(p.prd_hrgjual,0), 'FM999G999G999') || ')' AS info_promo
                FROM tbtr_promomd m
                LEFT JOIN tbmaster_prodmast p ON p.prd_prdcd = m.prmd_prdcd
                WHERE DATE(m.prmd_tglakhir) >= CURRENT_DATE
                  AND (:q = '' OR m.prmd_prdcd ILIKE :like OR p.prd_deskripsipanjang ILIKE :like)
                ORDER BY m.prmd_tglakhir ASC, m.prmd_prdcd ASC
                LIMIT :lim
            ";
            $st = $pg->prepare($sql);
            $st->bindValue(':q', $q);
            $st->bindValue(':like', $like);
            $st->bindValue(':lim', $limit, PDO::PARAM_INT);
            $st->execute();
            $results = array_merge($results, $st->fetchAll(PDO::FETCH_ASSOC));
        }

        if ($type === 'all' || $type === 'cashback') {
            $sql = "
                SELECT
                    'CASHBACK' AS jenis_promo,
                    TRIM(h.cbh_kodepromosi) AS kode_promo,
                    TRIM(h.cbh_namapromosi) AS nama_promo,
                    COALESCE((SELECT TRIM(d.cbd_prdcd) FROM tbtr_cashback_dtl d WHERE d.cbd_kodepromosi = h.cbh_kodepromosi LIMIT 1), '-') AS plu,
                    COALESCE(h.cbh_namasupplier, 'Multi Produk') AS nama_produk,
                    TO_CHAR(h.cbh_tglawal, 'YYYY-MM-DD') AS tgl_awal,
                    TO_CHAR(h.cbh_tglakhir, 'YYYY-MM-DD') AS tgl_akhir,
                    0 AS harga_normal,
                    0 AS harga_promo,
                    COALESCE(h.cbh_cashback, 0) AS potongan_rp,
                    0 AS potongan_pct,
                    COALESCE(NULLIF(TRIM(h.cbh_mekanisme),''), 'Cashback Rp ' || TO_CHAR(COALESCE(h.cbh_cashback,0), 'FM999G999G999') || ' | Min Belanja Rp ' || TO_CHAR(COALESCE(h.cbh_mintotbelanja,0), 'FM999G999G999')) AS info_promo
                FROM tbtr_cashback_hdr h
                LEFT JOIN tbtr_cashback_alokasi a ON a.cba_kodepromosi = h.cbh_kodepromosi
                WHERE DATE(h.cbh_tglakhir) >= CURRENT_DATE
                  AND h.cbh_recordid IS NULL
                  AND COALESCE(a.cba_retailer, '1') <> '0'
                  AND (:q = '' OR h.cbh_kodepromosi ILIKE :like OR h.cbh_namapromosi ILIKE :like)
                ORDER BY h.cbh_tglakhir ASC
                LIMIT :lim
            ";
            $st = $pg->prepare($sql);
            $st->bindValue(':q', $q);
            $st->bindValue(':like', $like);
            $st->bindValue(':lim', $limit, PDO::PARAM_INT);
            $st->execute();
            $results = array_merge($results, $st->fetchAll(PDO::FETCH_ASSOC));
        }

        if ($type === 'all' || $type === 'gift') {
            $sql = "
                SELECT
                    'GIFT' AS jenis_promo,
                    TRIM(h.gfh_kodepromosi) AS kode_promo,
                    TRIM(h.gfh_namapromosi) AS nama_promo,
                    COALESCE(TRIM(h.gfh_kethadiah), '-') AS plu,
                    COALESCE(TRIM(p.prd_deskripsipanjang), TRIM(h.gfh_kethadiah), '-') AS nama_produk,
                    TO_CHAR(h.gfh_tglawal, 'YYYY-MM-DD') AS tgl_awal,
                    TO_CHAR(h.gfh_tglakhir, 'YYYY-MM-DD') AS tgl_akhir,
                    0 AS harga_normal,
                    0 AS harga_promo,
                    COALESCE(h.gfh_rphhadiah, 0) AS potongan_rp,
                    0 AS potongan_pct,
                    COALESCE(NULLIF(TRIM(h.gfh_mekanisme),''), 'Hadiah ' || COALESCE(TRIM(p.prd_deskripsipanjang), TRIM(h.gfh_kethadiah), 'Promo') || ' | Min Sponsor Rp ' || TO_CHAR(COALESCE(h.gfh_mintotsponsor,0), 'FM999G999G999')) AS info_promo
                FROM tbtr_gift_hdr h
                LEFT JOIN tbtr_gift_alokasi a ON a.gfa_kodepromosi = h.gfh_kodepromosi
                LEFT JOIN tbmaster_prodmast p ON TRIM(p.prd_prdcd) = TRIM(h.gfh_kethadiah)
                WHERE DATE(h.gfh_tglakhir) >= CURRENT_DATE
                  AND h.gfh_recordid IS NULL
                  AND COALESCE(a.gfa_retailer, '1') <> '0'
                  AND (:q = '' OR h.gfh_kodepromosi ILIKE :like OR h.gfh_namapromosi ILIKE :like OR h.gfh_kethadiah ILIKE :like)
                ORDER BY h.gfh_tglakhir ASC
                LIMIT :lim
            ";
            $st = $pg->prepare($sql);
            $st->bindValue(':q', $q);
            $st->bindValue(':like', $like);
            $st->bindValue(':lim', $limit, PDO::PARAM_INT);
            $st->execute();
            $results = array_merge($results, $st->fetchAll(PDO::FETCH_ASSOC));
        }

        return $results;
    }

    /**
     * Detail histori transaksi & tren 6 bulan untuk 1 member spesifik (AJAX lazy load)
     */
    public static function getMemberDetailTransactions(string $memberCode): array {
        $pg = self::pg();
        $code = strtoupper(trim($memberCode));

        // 20 transaksi PB terakhir
        $stOrders = $pg->prepare("
            SELECT
                TO_CHAR(obi_tglpb, 'YYYY-MM-DD HH24:MI') AS tgl_pb,
                obi_nopb AS no_pb,
                obi_notrans AS no_trans,
                COALESCE(obi_nostruk, '-') AS no_struk,
                COALESCE(NULLIF(obi_realorder,0), obi_ttlorder, 0)
                    + COALESCE(NULLIF(obi_realppn,0), obi_ttlppn, 0)
                    - COALESCE(NULLIF(obi_realdiskon,0), obi_ttldiskon, 0) AS nilai,
                COALESCE(NULLIF(obi_realitem,0), obi_itemorder, 0) AS jml_item,
                CASE
                    WHEN obi_recid = '6' THEN 'Selesai Struk'
                    WHEN UPPER(COALESCE(obi_recid,'')) LIKE '%B%' THEN 'Batal'
                    ELSE 'Proses (' || COALESCE(obi_recid,'0') || ')'
                END AS status_pb,
                COALESCE(obi_kdekspedisi, '-') AS ekspedisi
            FROM tbtr_obi_h
            WHERE TRIM(obi_kdmember) = :m
              AND obi_tgltrans >= CURRENT_DATE - INTERVAL '180 days'
            ORDER BY obi_tglpb DESC
            LIMIT 20
        ");
        $stOrders->execute([':m' => $code]);
        $recentOrders = $stOrders->fetchAll(PDO::FETCH_ASSOC);

        // Tren belanja 6 bulan terakhir
        $stTrend = $pg->prepare("
            SELECT
                TO_CHAR(DATE_TRUNC('month', obi_tglpb), 'YYYY-MM') AS ym,
                COUNT(DISTINCT obi_nopb) AS freq,
                COALESCE(SUM(
                    COALESCE(NULLIF(obi_realorder,0), obi_ttlorder, 0)
                    + COALESCE(NULLIF(obi_realppn,0), obi_ttlppn, 0)
                    - COALESCE(NULLIF(obi_realdiskon,0), obi_ttldiskon, 0)
                ), 0) AS total_val
            FROM tbtr_obi_h
            WHERE TRIM(obi_kdmember) = :m
              AND obi_tgltrans >= DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '5 months'
              AND COALESCE(UPPER(obi_recid),'') NOT LIKE '%B%'
            GROUP BY 1
            ORDER BY 1 ASC
        ");
        $stTrend->execute([':m' => $code]);
        $trendRows = $stTrend->fetchAll(PDO::FETCH_ASSOC);

        // Top 15 produk Pareto (180 hari terakhir) dari tbtr_jualdetail (mencakup POS & OBI struk)
        $stTop = $pg->prepare("
            WITH prod_agg AS (
                SELECT
                    TRIM(d.trjd_prdcd) AS plu,
                    COALESCE(MAX(TRIM(p.prd_deskripsipanjang)), TRIM(d.trjd_prdcd)) AS nama_produk,
                    COALESCE(MAX(TRIM(p.prd_unit)), 'PCS') AS unit,
                    COUNT(DISTINCT d.trjd_transactionno) AS freq_beli,
                    COALESCE(SUM(CASE WHEN d.trjd_transactiontype = 'S' THEN d.trjd_quantity ELSE -d.trjd_quantity END), 0) AS total_qty,
                    COALESCE(SUM(CASE WHEN d.trjd_transactiontype = 'S' THEN d.trjd_nominalamt ELSE -d.trjd_nominalamt END), 0) AS total_nilai
                FROM tbtr_jualdetail d
                LEFT JOIN tbmaster_prodmast p ON p.prd_prdcd = d.trjd_prdcd
                WHERE TRIM(d.trjd_cus_kodemember) = :m
                  AND d.trjd_transactiondate >= CURRENT_DATE - INTERVAL '180 days'
                GROUP BY TRIM(d.trjd_prdcd)
                HAVING COALESCE(SUM(CASE WHEN d.trjd_transactiontype = 'S' THEN d.trjd_nominalamt ELSE -d.trjd_nominalamt END), 0) > 0
            ),
            grand AS (
                SELECT COALESCE(SUM(total_nilai), 0) AS gt FROM prod_agg
            )
            SELECT
                pa.plu,
                pa.nama_produk,
                pa.unit,
                pa.freq_beli,
                pa.total_qty,
                pa.total_nilai,
                CASE WHEN g.gt > 0 THEN ROUND((pa.total_nilai / g.gt) * 100, 1) ELSE 0 END AS pct_share
            FROM prod_agg pa
            CROSS JOIN grand g
            ORDER BY pa.total_nilai DESC, pa.freq_beli DESC
            LIMIT 15
        ");
        $stTop->execute([':m' => $code]);
        $topProducts = $stTop->fetchAll(PDO::FETCH_ASSOC);

        // Fallback jika member belum ada di jualdetail (misal baru order OBI belum struk)
        if (empty($topProducts)) {
            $stTopObi = $pg->prepare("
                WITH prod_agg AS (
                    SELECT
                        TRIM(d.obi_prdcd) AS plu,
                        COALESCE(MAX(TRIM(p.prd_deskripsipanjang)), TRIM(d.obi_prdcd)) AS nama_produk,
                        COALESCE(MAX(TRIM(p.prd_unit)), 'PCS') AS unit,
                        COUNT(DISTINCT h.obi_nopb) AS freq_beli,
                        COALESCE(SUM(COALESCE(d.obi_qtyrealisasi, d.obi_qtyorder, 0)), 0) AS total_qty,
                        COALESCE(SUM(COALESCE(d.obi_qtyrealisasi, d.obi_qtyorder, 0) * COALESCE(d.obi_hargasatuan, 0)), 0) AS total_nilai
                    FROM tbtr_obi_h h
                    JOIN tbtr_obi_d d ON d.obi_notrans = h.obi_notrans AND d.obi_tgltrans = h.obi_tgltrans
                    LEFT JOIN tbmaster_prodmast p ON p.prd_prdcd = d.obi_prdcd
                    WHERE TRIM(h.obi_kdmember) = :m
                      AND h.obi_tgltrans >= CURRENT_DATE - INTERVAL '180 days'
                      AND COALESCE(UPPER(h.obi_recid),'') NOT LIKE '%B%'
                    GROUP BY TRIM(d.obi_prdcd)
                ),
                grand AS (
                    SELECT COALESCE(SUM(total_nilai), 0) AS gt FROM prod_agg
                )
                SELECT
                    pa.plu,
                    pa.nama_produk,
                    pa.unit,
                    pa.freq_beli,
                    pa.total_qty,
                    pa.total_nilai,
                    CASE WHEN g.gt > 0 THEN ROUND((pa.total_nilai / g.gt) * 100, 1) ELSE 0 END AS pct_share
                FROM prod_agg pa
                CROSS JOIN grand g
                ORDER BY pa.total_nilai DESC, pa.freq_beli DESC
                LIMIT 15
            ");
            $stTopObi->execute([':m' => $code]);
            $topProducts = $stTopObi->fetchAll(PDO::FETCH_ASSOC);
        }

        // Hitung kumulatif Pareto A/B/C
        $cumPct = 0.0;
        foreach ($topProducts as &$tp) {
            $share = (float)($tp['pct_share'] ?? 0);
            $cumPct = min(100.0, round($cumPct + $share, 1));
            $tp['pct_cum'] = $cumPct;
            $tp['pareto_class'] = $cumPct <= 80.0 ? 'A' : ($cumPct <= 95.0 ? 'B' : 'C');
        }
        unset($tp);

        // Detail item belanja terakhir (prioritaskan transaksi terbaru antara POS tbtr_jualheader vs OBI tbtr_obi_h)
        $lastOrderHeader = null;
        $lastOrderItems  = [];

        $stLastJh = $pg->prepare("
            SELECT
                jh_transactionno AS no_trans,
                TO_CHAR(jh_transactiondate, 'YYYY-MM-DD HH24:MI') AS tgl_trx,
                jh_transactiondate::date AS tgl_date,
                COALESCE(jh_transactionamt, 0) AS total_nilai
            FROM tbtr_jualheader
            WHERE TRIM(jh_cus_kodemember) = :m
              AND COALESCE(jh_flagrefund, '') <> 'Y'
            ORDER BY jh_transactiondate DESC, jh_transactionno DESC
            LIMIT 1
        ");
        $stLastJh->execute([':m' => $code]);
        $lastJh = $stLastJh->fetch(PDO::FETCH_ASSOC) ?: null;

        $lastObi = !empty($recentOrders) ? $recentOrders[0] : null;
        $useObi = false;
        if ($lastObi && (!$lastJh || substr((string)$lastObi['tgl_pb'], 0, 10) >= (string)$lastJh['tgl_date'])) {
            $useObi = true;
        }

        if ($useObi && $lastObi) {
            $lastOrderHeader = [
                'sumber'      => 'PB Online (OBI)',
                'no_ref'      => $lastObi['no_pb'],
                'tgl_trx'     => $lastObi['tgl_pb'],
                'total_nilai' => (float)$lastObi['nilai'],
                'status'      => $lastObi['status_pb'],
            ];
            $stLastObiItems = $pg->prepare("
                SELECT
                    TRIM(d.obi_prdcd) AS plu,
                    COALESCE(TRIM(p.prd_deskripsipanjang), TRIM(d.obi_prdcd)) AS nama_produk,
                    COALESCE(TRIM(p.prd_unit), 'PCS') AS unit,
                    COALESCE(NULLIF(d.obi_qtyrealisasi, 0), d.obi_qtyorder, 0) AS qty,
                    COALESCE(d.obi_hargasatuan, 0) AS harga,
                    COALESCE(NULLIF(d.obi_qtyrealisasi, 0), d.obi_qtyorder, 0) * COALESCE(d.obi_hargasatuan, 0) AS subtotal
                FROM tbtr_obi_d d
                INNER JOIN tbtr_obi_h h ON h.obi_notrans = d.obi_notrans AND h.obi_tgltrans = d.obi_tgltrans
                LEFT JOIN tbmaster_prodmast p ON p.prd_prdcd = d.obi_prdcd
                WHERE UPPER(TRIM(h.obi_nopb)) = UPPER(TRIM(:pb))
                ORDER BY subtotal DESC, d.obi_prdcd ASC
                LIMIT 30
            ");
            $stLastObiItems->execute([':pb' => $lastObi['no_pb']]);
            $lastOrderItems = $stLastObiItems->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($lastJh) {
            $lastOrderHeader = [
                'sumber'      => 'Kasir POS',
                'no_ref'      => $lastJh['no_trans'],
                'tgl_trx'     => $lastJh['tgl_trx'],
                'total_nilai' => (float)$lastJh['total_nilai'],
                'status'      => 'Selesai Struk',
            ];
            $stLastJhItems = $pg->prepare("
                SELECT
                    TRIM(d.trjd_prdcd) AS plu,
                    COALESCE(TRIM(p.prd_deskripsipanjang), TRIM(d.trjd_prdcd)) AS nama_produk,
                    COALESCE(TRIM(p.prd_unit), 'PCS') AS unit,
                    COALESCE(d.trjd_quantity, 0) AS qty,
                    CASE WHEN COALESCE(d.trjd_quantity, 0) > 0 THEN ROUND(d.trjd_nominalamt / d.trjd_quantity, 0) ELSE 0 END AS harga,
                    COALESCE(d.trjd_nominalamt, 0) AS subtotal
                FROM tbtr_jualdetail d
                LEFT JOIN tbmaster_prodmast p ON p.prd_prdcd = d.trjd_prdcd
                WHERE TRIM(d.trjd_cus_kodemember) = :m
                  AND d.trjd_transactionno = :no
                  AND d.trjd_transactiondate::date = :dt::date
                  AND d.trjd_transactiontype = 'S'
                ORDER BY subtotal DESC, d.trjd_prdcd ASC
                LIMIT 30
            ");
            $stLastJhItems->execute([
                ':m'  => $code,
                ':no' => $lastJh['no_trans'],
                ':dt' => $lastJh['tgl_date'],
            ]);
            $lastOrderItems = $stLastJhItems->fetchAll(PDO::FETCH_ASSOC);
        }

        return [
            'recent_orders'     => $recentOrders,
            'monthly_trend'     => $trendRows,
            'top_products'      => $topProducts,
            'last_order_header' => $lastOrderHeader,
            'last_order_items'  => $lastOrderItems,
        ];
    }

    /**
     * Pencarian cepat produk (PLU / Nama) + stok toko untuk form tawaran produk/promo
     */
    public static function searchProducts(string $q, int $limit = 15): array {
        $pg = self::pg();
        $q = trim($q);
        if ($q === '') return [];
        $stmt = $pg->prepare("
            SELECT
                TRIM(p.prd_prdcd) AS plu,
                TRIM(p.prd_deskripsipanjang) AS nama_produk,
                COALESCE(p.prd_unit, 'PCS') AS unit,
                COALESCE(p.prd_frac, 1) AS frac,
                COALESCE(p.prd_hrgjual, 0) AS harga_jual,
                COALESCE(s.st_saldoakhir, 0) AS stok_toko
            FROM tbmaster_prodmast p
            LEFT JOIN tbmaster_stock s ON s.st_prdcd = p.prd_prdcd AND s.st_lokasi = '01'
            WHERE (p.prd_prdcd ILIKE :like OR p.prd_deskripsipanjang ILIKE :like)
              AND p.prd_prdcd LIKE '%0'
            ORDER BY p.prd_deskripsipanjang ASC
            LIMIT :lim
        ");
        $stmt->bindValue(':like', '%' . $q . '%');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Detail item untuk 1 Nomor PB (koordinasi ketersediaan barang: qty order vs realisasi)
     */
    public static function getOrderItems(string $noPb): array {
        $pg = self::pg();
        $stH = $pg->prepare("
            SELECT
                h.obi_nopb AS no_pb,
                h.obi_notrans AS no_trans,
                TO_CHAR(h.obi_tglpb, 'YYYY-MM-DD HH24:MI') AS tgl_pb,
                TRIM(h.obi_kdmember) AS kode_member,
                COALESCE(TRIM(c.cus_namamember), '-') AS nama_member,
                COALESCE(h.obi_kdekspedisi, '-') AS ekspedisi,
                TO_CHAR(h.obi_mindeliverytime, 'DD-MM-YYYY HH24:MI') AS est_kirim_mulai,
                TO_CHAR(h.obi_maxdeliverytime, 'DD-MM-YYYY HH24:MI') AS est_kirim_maks,
                TO_CHAR(h.obi_sendpick, 'HH24:MI:SS') AS jam_sendpick,
                TO_CHAR(h.obi_selesaipick, 'HH24:MI:SS') AS jam_selesaipick,
                COALESCE(h.obi_recid, '0') AS obi_recid,
                COALESCE(h.obi_alasanbtl, '') AS alasan_batal
            FROM tbtr_obi_h h
            LEFT JOIN tbmaster_customer c ON c.cus_kodemember = h.obi_kdmember
            WHERE UPPER(TRIM(h.obi_nopb)) = UPPER(TRIM(:pb))
            LIMIT 1
        ");
        $stH->execute([':pb' => $noPb]);
        $hdr = $stH->fetch(PDO::FETCH_ASSOC);
        if (!$hdr) return [];

        $stD = $pg->prepare("
            SELECT
                TRIM(d.obi_prdcd) AS plu,
                SUBSTR(TRIM(d.obi_prdcd), 1, 6) || '0' AS img_plu,
                COALESCE(TRIM(p.prd_deskripsipanjang), TRIM(d.obi_prdcd)) AS nama_produk,
                COALESCE(p.prd_unit, 'PCS') AS unit,
                COALESCE(p.prd_frac, 1) AS frac,
                COALESCE(d.obi_qtyorder, 0) AS qty_order,
                COALESCE(d.obi_qtyrealisasi, 0) AS qty_realisasi,
                COALESCE(d.obi_hargasatuan, 0) AS harga_satuan,
                COALESCE(d.obi_koderak, '-') AS kode_rak,
                COALESCE(s.st_saldoakhir, 0) AS stok_lpp
            FROM tbtr_obi_d d
            INNER JOIN tbtr_obi_h h ON h.obi_notrans = d.obi_notrans AND h.obi_tgltrans = d.obi_tgltrans
            LEFT JOIN tbmaster_prodmast p ON p.prd_prdcd = d.obi_prdcd
            LEFT JOIN tbmaster_stock s ON s.st_prdcd = d.obi_prdcd AND s.st_lokasi = '01'
            WHERE UPPER(TRIM(h.obi_nopb)) = UPPER(TRIM(:pb))
            ORDER BY d.obi_prdcd ASC
        ");
        $stD->execute([':pb' => $noPb]);
        $items = $stD->fetchAll(PDO::FETCH_ASSOC);

        return ['header' => $hdr, 'items' => $items];
    }

    /**
     * Stok Barang di Gudang per Alamat Rak (tbmaster_lokasi + tbmaster_prodmast + tbmaster_stock + Promo MD + Cashback + Gift + HJK)
     * Menampilkan sisa stok detail (alamat ini, total Display/Storage, LPP Toko) + seluruh potongan/promo aktif.
     */
    public static function getWarehouseStockByAddress(array $filters): array {
        $pg = self::pg();
        $q      = trim((string)($filters['q'] ?? ''));
        $rak    = trim((string)($filters['rak'] ?? ''));
        $tipe   = strtoupper(trim((string)($filters['tipe'] ?? '')));
        $stock  = trim((string)($filters['stock'] ?? '')); // positive, low, empty, promo
        $page   = max(1, (int)($filters['page'] ?? 1));
        $limit  = max(12, min(100, (int)($filters['limit'] ?? 24)));
        $offset = ($page - 1) * $limit;

        $where = ["l.lks_prdcd IS NOT NULL", "COALESCE(l.lks_delete, '') <> 'Y'"];
        $params = [];

        if ($rak !== '') {
            $where[] = "TRIM(l.lks_koderak) = :rak";
            $params[':rak'] = $rak;
        }
        if (in_array($tipe, ['B', 'S', 'H'], true)) {
            $where[] = "UPPER(TRIM(l.lks_tiperak)) = :tipe";
            $params[':tipe'] = $tipe;
        }
        if ($stock === 'positive') {
            $where[] = "COALESCE(l.lks_qty, 0) > 0";
        } elseif ($stock === 'low') {
            $where[] = "COALESCE(l.lks_qty, 0) > 0 AND COALESCE(l.lks_qty, 0) <= (GREATEST(1, COALESCE(p.prd_frac, 1)) * 2)";
        } elseif ($stock === 'empty') {
            $where[] = "COALESCE(l.lks_qty, 0) <= 0";
        } elseif ($stock === 'promo') {
            $where[] = "(pm.prmd_hrgjual IS NOT NULL OR cb.cb_cnt > 0 OR gf.gf_cnt > 0 OR hjk.hgk_hrgjual IS NOT NULL)";
        } elseif ($stock === 'limited') {
            $where[] = "(COALESCE(lm.lim_merah, lp.lim_merah, 0) > 0 OR COALESCE(lm.lim_biru, lp.lim_biru, 0) > 0 OR COALESCE(lm.lim_platinum, lp.lim_platinum, 0) > 0)";
        }
        if ($q !== '') {
            $where[] = "(
                l.lks_prdcd ILIKE :q
                OR p.prd_deskripsipanjang ILIKE :q
                OR (l.lks_koderak || '.' || l.lks_kodesubrak || '.' || l.lks_tiperak || '.' || l.lks_shelvingrak || '.' || l.lks_nourut::text) ILIKE :q
                OR l.lks_koderak ILIKE :q
            )";
            $params[':q'] = '%' . $q . '%';
        }
        $wSql = implode(' AND ', $where);

        $cteSql = "
            WITH promo_md AS (
                SELECT DISTINCT ON (prmd_prdcd)
                    prmd_prdcd,
                    prmd_hrgjual,
                    COALESCE(prmd_potonganrph, 0) AS prmd_potonganrph,
                    COALESCE(prmd_potonganpersen, 0) AS prmd_potonganpersen,
                    COALESCE(prmd_alokasi, 0) AS prmd_alokasi,
                    TO_CHAR(prmd_tglawal, 'DD/MM') AS prmd_awal,
                    TO_CHAR(prmd_tglakhir, 'DD/MM/YY') AS prmd_akhir
                FROM tbtr_promomd
                WHERE DATE(prmd_tglakhir) >= CURRENT_DATE
                ORDER BY prmd_prdcd, prmd_tglakhir DESC
            ),
            promo_cb AS (
                SELECT
                    TRIM(d.cbd_prdcd) AS prdcd,
                    COUNT(DISTINCT h.cbh_kodepromosi) AS cb_cnt,
                    MAX(GREATEST(COALESCE(h.cbh_cashback, 0), COALESCE(d.cbd_cashback, 0))) AS cb_max_rp,
                    MAX(TRIM(h.cbh_namapromosi)) AS cb_nama
                FROM tbtr_cashback_dtl d
                INNER JOIN tbtr_cashback_hdr h ON h.cbh_kodepromosi = d.cbd_kodepromosi
                LEFT JOIN tbtr_cashback_alokasi a ON a.cba_kodepromosi = h.cbh_kodepromosi
                WHERE DATE(h.cbh_tglakhir) >= CURRENT_DATE
                  AND h.cbh_recordid IS NULL
                  AND COALESCE(a.cba_retailer, '1') <> '0'
                GROUP BY TRIM(d.cbd_prdcd)
            ),
            promo_gf AS (
                SELECT
                    TRIM(d.gfd_prdcd) AS prdcd,
                    COUNT(DISTINCT h.gfh_kodepromosi) AS gf_cnt,
                    MAX(TRIM(h.gfh_namapromosi)) AS gf_nama
                FROM tbtr_gift_dtl d
                INNER JOIN tbtr_gift_hdr h ON h.gfh_kodepromosi = d.gfd_kodepromosi
                LEFT JOIN tbtr_gift_alokasi a ON a.gfa_kodepromosi = h.gfh_kodepromosi
                WHERE DATE(h.gfh_tglakhir) >= CURRENT_DATE
                  AND h.gfh_recordid IS NULL
                  AND COALESCE(a.gfa_retailer, '1') <> '0'
                GROUP BY TRIM(d.gfd_prdcd)
            ),
            promo_hjk AS (
                SELECT DISTINCT ON (TRIM(hgk_prdcd))
                    TRIM(hgk_prdcd) AS prdcd,
                    hgk_hrgjual,
                    TO_CHAR(hgk_tglakhir, 'DD/MM/YY') AS hjk_akhir
                FROM tbtr_hargakhusus
                WHERE DATE(hgk_tglakhir) >= CURRENT_DATE
                ORDER BY TRIM(hgk_prdcd), hgk_tglakhir DESC
            ),
            plu_loc_agg AS (
                SELECT
                    TRIM(lks_prdcd) AS prdcd,
                    COUNT(*) AS jml_lokasi,
                    COALESCE(SUM(COALESCE(lks_qty, 0)), 0) AS total_plano,
                    COALESCE(SUM(COALESCE(lks_qty, 0)) FILTER (WHERE UPPER(TRIM(lks_tiperak)) = 'B'), 0) AS qty_beam,
                    COALESCE(SUM(COALESCE(lks_qty, 0)) FILTER (WHERE UPPER(TRIM(lks_tiperak)) = 'S'), 0) AS qty_storage,
                    COALESCE(SUM(COALESCE(lks_qty, 0)) FILTER (WHERE UPPER(TRIM(lks_tiperak)) = 'H'), 0) AS qty_hadiah
                FROM tbmaster_lokasi
                WHERE COALESCE(lks_delete, '') <> 'Y'
                GROUP BY TRIM(lks_prdcd)
            ),
            limit_exact AS (
                SELECT DISTINCT ON (TRIM(m.mtr_prdcd))
                    TRIM(m.mtr_prdcd) AS prdcd,
                    TRIM(m.mtr_prdcd) AS lim_plu,
                    COALESCE(TRIM(mp.prd_unit), 'PCS') AS lim_unit,
                    GREATEST(1, COALESCE(mp.prd_frac, 1)) AS lim_frac,
                    COALESCE(TRIM(mp.prd_kodedepartement), '') AS lim_dept,
                    COALESCE(m.mtr_qtyretailermerah, 0) AS lim_merah,
                    COALESCE(m.mtr_qtyregulerbiru, 0) AS lim_biru,
                    COALESCE(m.mtr_qtyplatinum, 0) AS lim_platinum
                FROM tbtabel_maxtransaksi m
                LEFT JOIN tbmaster_prodmast mp ON TRIM(mp.prd_prdcd) = TRIM(m.mtr_prdcd)
                WHERE COALESCE(m.mtr_qtyretailermerah, 0) > 0
                   OR COALESCE(m.mtr_qtyregulerbiru, 0) > 0
                   OR COALESCE(m.mtr_qtyplatinum, 0) > 0
                ORDER BY TRIM(m.mtr_prdcd)
            ),
            limit_pref AS (
                SELECT DISTINCT ON (SUBSTR(TRIM(m.mtr_prdcd), 1, 6))
                    SUBSTR(TRIM(m.mtr_prdcd), 1, 6) AS prd_pref,
                    TRIM(m.mtr_prdcd) AS lim_plu,
                    COALESCE(TRIM(mp.prd_unit), 'PCS') AS lim_unit,
                    GREATEST(1, COALESCE(mp.prd_frac, 1)) AS lim_frac,
                    COALESCE(TRIM(mp.prd_kodedepartement), '') AS lim_dept,
                    COALESCE(m.mtr_qtyretailermerah, 0) AS lim_merah,
                    COALESCE(m.mtr_qtyregulerbiru, 0) AS lim_biru,
                    COALESCE(m.mtr_qtyplatinum, 0) AS lim_platinum
                FROM tbtabel_maxtransaksi m
                LEFT JOIN tbmaster_prodmast mp ON TRIM(mp.prd_prdcd) = TRIM(m.mtr_prdcd)
                WHERE COALESCE(m.mtr_qtyretailermerah, 0) > 0
                   OR COALESCE(m.mtr_qtyregulerbiru, 0) > 0
                   OR COALESCE(m.mtr_qtyplatinum, 0) > 0
                ORDER BY SUBSTR(TRIM(m.mtr_prdcd), 1, 6),
                         CASE WHEN RIGHT(TRIM(m.mtr_prdcd), 1) = '0' THEN 0
                              WHEN RIGHT(TRIM(m.mtr_prdcd), 1) = '3' THEN 1
                              ELSE 2 END ASC,
                         TRIM(m.mtr_prdcd) ASC
            )
        ";

        // Daftar rak (cached 5 menit)
        $raks = tmCacheGet('tm_warehouse_raks_v1', 300);
        if ($raks === null) {
            $raks = $pg->query("SELECT DISTINCT TRIM(lks_koderak) FROM tbmaster_lokasi WHERE lks_koderak IS NOT NULL AND TRIM(lks_koderak) <> '' ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN);
            tmCacheSet('tm_warehouse_raks_v1', $raks);
        }

        $sqlSum = $cteSql . "
            SELECT
                COUNT(*) AS total_rows,
                COUNT(DISTINCT l.lks_prdcd) AS unique_plu,
                COUNT(*) FILTER (WHERE COALESCE(l.lks_qty, 0) > 0) AS filled_slots,
                COUNT(*) FILTER (WHERE pm.prmd_hrgjual IS NOT NULL OR cb.cb_cnt > 0 OR gf.gf_cnt > 0 OR hjk.hgk_hrgjual IS NOT NULL) AS promo_slots,
                COUNT(*) FILTER (WHERE COALESCE(lm.lim_merah, lp.lim_merah, 0) > 0 OR COALESCE(lm.lim_biru, lp.lim_biru, 0) > 0 OR COALESCE(lm.lim_platinum, lp.lim_platinum, 0) > 0) AS limited_slots,
                COALESCE(SUM(COALESCE(l.lks_qty, 0)), 0) AS total_qty_pcs
            FROM tbmaster_lokasi l
            JOIN tbmaster_prodmast p ON p.prd_prdcd = l.lks_prdcd
            LEFT JOIN promo_md pm ON pm.prmd_prdcd = l.lks_prdcd
            LEFT JOIN promo_cb cb ON cb.prdcd = TRIM(l.lks_prdcd)
            LEFT JOIN promo_gf gf ON gf.prdcd = TRIM(l.lks_prdcd)
            LEFT JOIN promo_hjk hjk ON hjk.prdcd = TRIM(l.lks_prdcd)
            LEFT JOIN limit_exact lm ON lm.prdcd = TRIM(l.lks_prdcd)
            LEFT JOIN limit_pref lp ON lp.prd_pref = SUBSTR(TRIM(l.lks_prdcd), 1, 6)
            WHERE {$wSql}
        ";
        $stSum = $pg->prepare($sqlSum);
        $stSum->execute($params);
        $summary = $stSum->fetch(PDO::FETCH_ASSOC) ?: [];

        $sqlList = $cteSql . "
            SELECT
                TRIM(l.lks_koderak) AS kode_rak,
                TRIM(COALESCE(l.lks_kodesubrak, '')) AS sub_rak,
                UPPER(TRIM(COALESCE(l.lks_tiperak, ''))) AS tipe_rak,
                TRIM(COALESCE(l.lks_shelvingrak, '')) AS shelving,
                COALESCE(l.lks_nourut, 0) AS no_urut,
                TRIM(l.lks_koderak) || '.' || TRIM(COALESCE(l.lks_kodesubrak,'')) || '.' || UPPER(TRIM(COALESCE(l.lks_tiperak,''))) || '.' || TRIM(COALESCE(l.lks_shelvingrak,'')) || '.' || COALESCE(l.lks_nourut,0)::text AS alamat_rak,
                TRIM(l.lks_prdcd) AS plu,
                SUBSTR(TRIM(l.lks_prdcd), 1, 6) || '0' AS img_plu,
                TRIM(COALESCE(p.prd_deskripsipanjang, l.lks_prdcd)) AS nama_produk,
                COALESCE(TRIM(p.prd_unit), 'PCS') AS unit,
                GREATEST(1, COALESCE(p.prd_frac, 1)) AS frac,
                COALESCE(p.prd_minjual, 1) AS min_jual,
                COALESCE(TRIM(p.prd_kodetag), '-') AS kode_tag,
                COALESCE(l.lks_qty, 0) AS qty_alamat,
                COALESCE(l.lks_maxplano, 0) AS max_plano,
                COALESCE(s.st_saldoakhir, 0) AS stok_lpp,
                COALESCE(la.jml_lokasi, 1) AS jml_lokasi,
                COALESCE(la.total_plano, COALESCE(l.lks_qty, 0)) AS total_plano,
                COALESCE(la.qty_beam, 0) AS qty_beam,
                COALESCE(la.qty_storage, 0) AS qty_storage,
                COALESCE(la.qty_hadiah, 0) AS qty_hadiah,
                COALESCE(p.prd_hrgjual, 0) AS harga_normal,
                COALESCE(pm.prmd_hrgjual, 0) AS harga_promo,
                COALESCE(pm.prmd_potonganrph, 0) AS potongan_rp_md,
                COALESCE(pm.prmd_potonganpersen, 0) AS potongan_pct_md,
                COALESCE(pm.prmd_awal, '') AS promo_awal,
                COALESCE(pm.prmd_akhir, '') AS promo_akhir,
                COALESCE(pm.prmd_alokasi, 0) AS promo_alokasi,
                COALESCE(cb.cb_cnt, 0) AS cb_cnt,
                COALESCE(cb.cb_max_rp, 0) AS cb_max_rp,
                COALESCE(cb.cb_nama, '') AS cb_nama,
                COALESCE(gf.gf_cnt, 0) AS gf_cnt,
                COALESCE(gf.gf_nama, '') AS gf_nama,
                COALESCE(hjk.hgk_hrgjual, 0) AS hjk_harga,
                COALESCE(hjk.hjk_akhir, '') AS hjk_akhir,
                COALESCE(lm.lim_plu, lp.lim_plu, '') AS limit_plu,
                COALESCE(lm.lim_unit, lp.lim_unit, '') AS limit_unit,
                COALESCE(lm.lim_frac, lp.lim_frac, 1) AS limit_frac,
                COALESCE(lm.lim_dept, lp.lim_dept, '') AS limit_dept,
                COALESCE(lm.lim_merah, lp.lim_merah, 0) AS limit_merah,
                COALESCE(lm.lim_biru, lp.lim_biru, 0) AS limit_biru,
                COALESCE(lm.lim_platinum, lp.lim_platinum, 0) AS limit_platinum,
                TO_CHAR(l.lks_expdate, 'YYYY-MM-DD') AS exp_date
            FROM tbmaster_lokasi l
            JOIN tbmaster_prodmast p ON p.prd_prdcd = l.lks_prdcd
            LEFT JOIN tbmaster_stock s ON s.st_prdcd = l.lks_prdcd AND s.st_lokasi = '01'
            LEFT JOIN plu_loc_agg la ON la.prdcd = TRIM(l.lks_prdcd)
            LEFT JOIN promo_md pm ON pm.prmd_prdcd = l.lks_prdcd
            LEFT JOIN promo_cb cb ON cb.prdcd = TRIM(l.lks_prdcd)
            LEFT JOIN promo_gf gf ON gf.prdcd = TRIM(l.lks_prdcd)
            LEFT JOIN promo_hjk hjk ON hjk.prdcd = TRIM(l.lks_prdcd)
            LEFT JOIN limit_exact lm ON lm.prdcd = TRIM(l.lks_prdcd)
            LEFT JOIN limit_pref lp ON lp.prd_pref = SUBSTR(TRIM(l.lks_prdcd), 1, 6)
            WHERE {$wSql}
            ORDER BY l.lks_koderak ASC, l.lks_kodesubrak ASC, l.lks_shelvingrak ASC, l.lks_nourut ASC
            LIMIT :lim OFFSET :off
        ";
        $stList = $pg->prepare($sqlList);
        foreach ($params as $k => $v) $stList->bindValue($k, $v);
        $stList->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stList->bindValue(':off', $offset, PDO::PARAM_INT);
        $stList->execute();
        $rows = $stList->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $frac = max(1, (int)$r['frac']);
            $qty = (int)$r['qty_alamat'];
            $lpp = (int)$r['stok_lpp'];
            $hNorm = (float)$r['harga_normal'];
            $hPrm  = (float)$r['harga_promo'];

            $r['qty_ctn'] = (int)floor($qty / $frac);
            $r['qty_pcs'] = $qty % $frac;
            $r['lpp_ctn'] = (int)floor($lpp / $frac);
            $r['lpp_pcs'] = $lpp % $frac;
            $r['beam_ctn'] = (int)floor(((int)$r['qty_beam']) / $frac);
            $r['storage_ctn'] = (int)floor(((int)$r['qty_storage']) / $frac);

            // Hitung potongan riil MD
            $hematRp = ($hPrm > 0 && $hNorm > $hPrm) ? ($hNorm - $hPrm) : (float)$r['potongan_rp_md'];
            $hematPct = ($hematRp > 0 && $hNorm > 0) ? round(($hematRp / $hNorm) * 100, 1) : (float)$r['potongan_pct_md'];
            $r['hemat_rp']  = $hematRp;
            $r['hemat_pct'] = $hematPct;

            // Status ketersediaan stok
            if ($lpp <= 0 && $qty <= 0) {
                $r['stock_status'] = 'kosong';
                $r['stock_status_label'] = 'Stok Habis';
            } elseif ($qty <= ($frac * 2)) {
                $r['stock_status'] = 'menipis';
                $r['stock_status_label'] = 'Stok Menipis';
            } else {
                $r['stock_status'] = 'aman';
                $r['stock_status_label'] = 'Stok Aman';
            }

            $r['tipe_label'] = match ($r['tipe_rak']) {
                'B' => 'Beam (Display)',
                'S' => 'Storage (Gudang)',
                'H' => 'Hadiah (HDH)',
                default => $r['tipe_rak'] ?: '-'
            };

            // Pembatasan / Limit transaksi (tbtabel_maxtransaksi)
            $lMerah = (int)($r['limit_merah'] ?? 0);
            $lBiru  = (int)($r['limit_biru'] ?? 0);
            $lPlat  = (int)($r['limit_platinum'] ?? 0);
            $lPlu   = trim((string)($r['limit_plu'] ?? ''));
            $lUnit  = strtoupper(trim((string)($r['limit_unit'] ?? '')));
            $lDept  = trim((string)($r['limit_dept'] ?? ''));
            $isSlop = ($lDept === '14' && (substr($lPlu, -1) === '3' || $lUnit === 'SLP'));
            $unitLbl = $isSlop ? 'Slp' : ($lUnit !== '' ? $lUnit : 'Pcs');

            $r['limit_merah']      = $lMerah;
            $r['limit_biru']       = $lBiru;
            $r['limit_platinum']   = $lPlat;
            $r['has_limit']        = ($lMerah > 0 || $lBiru > 0 || $lPlat > 0);
            $r['limit_unit_label'] = $r['has_limit'] ? $unitLbl : '-';
            $r['limit_is_sibling'] = ($r['has_limit'] && $lPlu !== '' && $lPlu !== $r['plu']);
        }
        unset($r);

        $totalRows = (int)($summary['total_rows'] ?? 0);
        return [
            'raks'    => $raks,
            'summary' => [
                'total_rows'    => $totalRows,
                'unique_plu'    => (int)($summary['unique_plu'] ?? 0),
                'filled_slots'  => (int)($summary['filled_slots'] ?? 0),
                'promo_slots'   => (int)($summary['promo_slots'] ?? 0),
                'limited_slots' => (int)($summary['limited_slots'] ?? 0),
                'total_qty_pcs' => (int)($summary['total_qty_pcs'] ?? 0),
            ],
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => max(1, (int)ceil($totalRows / $limit)),
            'items'       => $rows,
        ];
    }

    /**
     * Detail lengkap 1 PLU: semua alamat rak di gudang + seluruh promo & potongan aktif (MD, Cashback, Gift, HJK)
     */
    public static function getProductStockAndPromoDetail(string $plu): array {
        $pg = self::pg();
        $clean = trim($plu);
        $pluPrefix = substr($clean, 0, 6) . '%';

        $stProd = $pg->prepare("
            SELECT
                TRIM(p.prd_prdcd) AS plu,
                SUBSTR(TRIM(p.prd_prdcd), 1, 6) || '0' AS img_plu,
                TRIM(p.prd_deskripsipanjang) AS nama_produk,
                COALESCE(TRIM(p.prd_unit), 'PCS') AS unit,
                GREATEST(1, COALESCE(p.prd_frac, 1)) AS frac,
                COALESCE(p.prd_minjual, 1) AS min_jual,
                COALESCE(TRIM(p.prd_kodetag), '-') AS kode_tag,
                COALESCE(p.prd_hrgjual, 0) AS harga_normal,
                COALESCE(s.st_saldoakhir, 0) AS stok_lpp
            FROM tbmaster_prodmast p
            LEFT JOIN tbmaster_stock s ON s.st_prdcd = p.prd_prdcd AND s.st_lokasi = '01'
            WHERE TRIM(p.prd_prdcd) = :plu
            LIMIT 1
        ");
        $stProd->execute([':plu' => $clean]);
        $prod = $stProd->fetch(PDO::FETCH_ASSOC);
        if (!$prod) return [];

        $frac = max(1, (int)$prod['frac']);
        $lpp  = (int)$prod['stok_lpp'];
        $prod['lpp_ctn'] = (int)floor($lpp / $frac);
        $prod['lpp_pcs'] = $lpp % $frac;

        // Semua alamat rak untuk PLU ini
        $stLoc = $pg->prepare("
            SELECT
                TRIM(lks_koderak) || '.' || TRIM(COALESCE(lks_kodesubrak,'')) || '.' || UPPER(TRIM(COALESCE(lks_tiperak,''))) || '.' || TRIM(COALESCE(lks_shelvingrak,'')) || '.' || COALESCE(lks_nourut,0)::text AS alamat_rak,
                UPPER(TRIM(COALESCE(lks_tiperak,''))) AS tipe_rak,
                COALESCE(lks_qty, 0) AS qty,
                COALESCE(lks_maxplano, 0) AS max_plano,
                TO_CHAR(lks_expdate, 'YYYY-MM-DD') AS exp_date
            FROM tbmaster_lokasi
            WHERE TRIM(lks_prdcd) = :plu AND COALESCE(lks_delete, '') <> 'Y'
            ORDER BY lks_tiperak ASC, lks_koderak ASC, lks_shelvingrak ASC
        ");
        $stLoc->execute([':plu' => $clean]);
        $locations = $stLoc->fetchAll(PDO::FETCH_ASSOC);
        foreach ($locations as &$loc) {
            $q = (int)$loc['qty'];
            $loc['qty_ctn'] = (int)floor($q / $frac);
            $loc['qty_pcs'] = $q % $frac;
            $loc['tipe_label'] = match ($loc['tipe_rak']) {
                'B' => 'Beam (Display)',
                'S' => 'Storage (Gudang)',
                'H' => 'Hadiah (HDH)',
                default => $loc['tipe_rak'] ?: '-'
            };
        }
        unset($loc);

        // Promo MD aktif
        $stMd = $pg->prepare("
            SELECT
                TRIM(prmd_prdcd) AS plu,
                COALESCE(prmd_hrgjual, 0) AS harga_promo,
                COALESCE(prmd_potonganrph, 0) AS potongan_rp,
                COALESCE(prmd_potonganpersen, 0) AS potongan_pct,
                COALESCE(prmd_alokasi, 0) AS alokasi,
                TO_CHAR(prmd_tglawal, 'YYYY-MM-DD') AS tgl_awal,
                TO_CHAR(prmd_tglakhir, 'YYYY-MM-DD') AS tgl_akhir
            FROM tbtr_promomd
            WHERE prmd_prdcd LIKE :pref AND DATE(prmd_tglakhir) >= CURRENT_DATE
            ORDER BY prmd_prdcd ASC
        ");
        $stMd->execute([':pref' => $pluPrefix]);
        $promoMd = $stMd->fetchAll(PDO::FETCH_ASSOC);

        // Promo Cashback aktif
        $stCb = $pg->prepare("
            SELECT
                TRIM(h.cbh_kodepromosi) AS kode_promo,
                TRIM(h.cbh_namapromosi) AS nama_promo,
                COALESCE(h.cbh_mekanisme, '-') AS mekanisme,
                COALESCE(h.cbh_mintotbelanja, 0) AS min_belanja,
                COALESCE(d.cbd_minstruk, 0) AS min_struk,
                GREATEST(COALESCE(h.cbh_cashback, 0), COALESCE(d.cbd_cashback, 0)) AS nilai_cashback,
                TO_CHAR(h.cbh_tglawal, 'YYYY-MM-DD') AS tgl_awal,
                TO_CHAR(h.cbh_tglakhir, 'YYYY-MM-DD') AS tgl_akhir
            FROM tbtr_cashback_dtl d
            INNER JOIN tbtr_cashback_hdr h ON h.cbh_kodepromosi = d.cbd_kodepromosi
            LEFT JOIN tbtr_cashback_alokasi a ON a.cba_kodepromosi = h.cbh_kodepromosi
            WHERE d.cbd_prdcd LIKE :pref
              AND DATE(h.cbh_tglakhir) >= CURRENT_DATE
              AND h.cbh_recordid IS NULL
              AND COALESCE(a.cba_retailer, '1') <> '0'
            ORDER BY h.cbh_tglakhir ASC
        ");
        $stCb->execute([':pref' => $pluPrefix]);
        $promoCb = $stCb->fetchAll(PDO::FETCH_ASSOC);

        // Promo Gift aktif
        $stGf = $pg->prepare("
            SELECT
                TRIM(h.gfh_kodepromosi) AS kode_promo,
                TRIM(h.gfh_namapromosi) AS nama_promo,
                COALESCE(h.gfh_mekanisme, '-') AS mekanisme,
                COALESCE(TRIM(p.prd_deskripsipanjang), TRIM(h.gfh_kethadiah), '-') AS nama_hadiah,
                COALESCE(d.gfd_pcs, 0) AS min_pcs,
                COALESCE(d.gfd_rph, 0) AS min_rph,
                TO_CHAR(h.gfh_tglawal, 'YYYY-MM-DD') AS tgl_awal,
                TO_CHAR(h.gfh_tglakhir, 'YYYY-MM-DD') AS tgl_akhir
            FROM tbtr_gift_dtl d
            INNER JOIN tbtr_gift_hdr h ON h.gfh_kodepromosi = d.gfd_kodepromosi
            LEFT JOIN tbtr_gift_alokasi a ON a.gfa_kodepromosi = h.gfh_kodepromosi
            LEFT JOIN tbmaster_prodmast p ON TRIM(p.prd_prdcd) = TRIM(h.gfh_kethadiah)
            WHERE d.gfd_prdcd LIKE :pref
              AND DATE(h.gfh_tglakhir) >= CURRENT_DATE
              AND h.gfh_recordid IS NULL
              AND COALESCE(a.gfa_retailer, '1') <> '0'
            ORDER BY h.gfh_tglakhir ASC
        ");
        $stGf->execute([':pref' => $pluPrefix]);
        $promoGf = $stGf->fetchAll(PDO::FETCH_ASSOC);

        // HJK aktif
        $stHjk = $pg->prepare("
            SELECT
                TRIM(hgk_prdcd) AS plu,
                COALESCE(hgk_hrgjual, 0) AS harga_khusus,
                TO_CHAR(hgk_tglawal, 'YYYY-MM-DD') AS tgl_awal,
                TO_CHAR(hgk_tglakhir, 'YYYY-MM-DD') AS tgl_akhir
            FROM tbtr_hargakhusus
            WHERE hgk_prdcd LIKE :pref AND DATE(hgk_tglakhir) >= CURRENT_DATE
            ORDER BY hgk_tglakhir DESC
        ");
        $stHjk->execute([':pref' => $pluPrefix]);
        $promoHjk = $stHjk->fetchAll(PDO::FETCH_ASSOC);

        // Pembatasan / Limit transaksi (tbtabel_maxtransaksi) seluruh varian PLU 6-digit
        $stLim = $pg->prepare("
            SELECT
                TRIM(m.mtr_prdcd) AS plu,
                COALESCE(TRIM(mp.prd_unit), 'PCS') AS unit,
                GREATEST(1, COALESCE(mp.prd_frac, 1)) AS frac,
                COALESCE(TRIM(mp.prd_kodedepartement), '') AS dept,
                COALESCE(m.mtr_qtyretailermerah, 0) AS limit_merah,
                COALESCE(m.mtr_qtyregulerbiru, 0) AS limit_biru,
                COALESCE(m.mtr_qtysilver, 0) AS limit_silver,
                COALESCE(m.mtr_qtygold1, 0) AS limit_gold1,
                COALESCE(m.mtr_qtyplatinum, 0) AS limit_platinum,
                TO_CHAR(COALESCE(m.mtr_modify_dt, m.mtr_create_dt), 'YYYY-MM-DD') AS updated_at
            FROM tbtabel_maxtransaksi m
            LEFT JOIN tbmaster_prodmast mp ON TRIM(mp.prd_prdcd) = TRIM(m.mtr_prdcd)
            WHERE m.mtr_prdcd LIKE :pref
              AND (
                  COALESCE(m.mtr_qtyretailermerah, 0) > 0
                  OR COALESCE(m.mtr_qtyregulerbiru, 0) > 0
                  OR COALESCE(m.mtr_qtyplatinum, 0) > 0
              )
            ORDER BY m.mtr_prdcd ASC
        ");
        $stLim->execute([':pref' => $pluPrefix]);
        $limits = $stLim->fetchAll(PDO::FETCH_ASSOC);
        foreach ($limits as &$lmRow) {
            $isSlp = ($lmRow['dept'] === '14' && (substr($lmRow['plu'], -1) === '3' || strtoupper($lmRow['unit']) === 'SLP'));
            $lmRow['unit_label'] = $isSlp ? 'Slp' : strtoupper($lmRow['unit']);
        }
        unset($lmRow);

        return [
            'product'   => $prod,
            'locations' => $locations,
            'limits'    => $limits,
            'promo_md'  => $promoMd,
            'promo_cb'  => $promoCb,
            'promo_gf'  => $promoGf,
            'promo_hjk' => $promoHjk,
        ];
    }

    /**
     * Cek daftar transaksi promo dari m_gift_h untuk promo kode tertentu (atribusi promo riil jika ada)
     */
    public static function getGiftTransactionsByPromoCodes(array $codes, string $start, string $end): array {
        if (empty($codes)) return [];
        $pg = self::pg();
        $placeholders = [];
        $params = [':s' => $start, ':e' => $end];
        foreach (array_values($codes) as $i => $c) {
            $k = ':c' . $i;
            $placeholders[] = $k;
            $params[$k] = $c;
        }
        $in = implode(',', $placeholders);
        $stmt = $pg->prepare("
            SELECT
                TRIM(kd_promosi) AS promo_code,
                COUNT(DISTINCT trans_no) AS trx_count,
                COUNT(DISTINCT TRIM(kd_member)) AS member_count
            FROM m_gift_h
            WHERE TRIM(kd_promosi) IN ({$in})
              AND tgl_trans >= :s::date
              AND tgl_trans < :e::date + INTERVAL '1 day'
            GROUP BY TRIM(kd_promosi)
        ");
        $stmt->execute($params);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[$r['promo_code']] = $r;
        }
        return $out;
    }

    // =========================================================================
    // MODUL VOUCHER / I-KUPON & POIN MEMBER (MYPOIN) + CEK SERVER POIN
    // =========================================================================

    /**
     * Cek kesehatan server MyPoin secara real-time dari log sinkronisasi PostgreSQL
     * (mypoin_log_temp, tbtr_perolehanmypoin.por_flagupdate, tblog_error_csmypoin)
     */
    public static function getPointServerHealth(bool $forceRefresh = false): array {
        $cacheKey = 'tm_vp_server_health_v1';
        if (!$forceRefresh) {
            $cached = tmCacheGet($cacheKey, 30);
            if ($cached !== null) {
                return $cached;
            }
        }
        $pg = self::pg();

        $todayRow = $pg->query("
            SELECT
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE log_response ILIKE '%\"status\":\"success\"%') AS ok_cnt,
                COUNT(*) FILTER (WHERE log_response IS NULL OR log_response = '') AS pending_cnt,
                COUNT(*) FILTER (WHERE log_response IS NOT NULL AND log_response <> '' AND log_response NOT ILIKE '%\"status\":\"success\"%') AS err_cnt,
                MAX(log_create_dt) AS last_sync_at
            FROM mypoin_log_temp
            WHERE log_create_dt >= CURRENT_DATE
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        $daily7 = $pg->query("
            SELECT
                TO_CHAR(DATE(log_create_dt), 'YYYY-MM-DD') AS tgl,
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE log_response ILIKE '%\"status\":\"success\"%') AS ok_cnt,
                COUNT(*) FILTER (WHERE log_response IS NULL OR log_response = '') AS pending_cnt,
                COUNT(*) FILTER (WHERE log_response IS NOT NULL AND log_response <> '' AND log_response NOT ILIKE '%\"status\":\"success\"%') AS err_cnt
            FROM mypoin_log_temp
            WHERE log_create_dt >= CURRENT_DATE - INTERVAL '6 days'
            GROUP BY DATE(log_create_dt)
            ORDER BY DATE(log_create_dt) DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $recentErrors = $pg->query("
            SELECT
                l.log_trx_id,
                l.log_nohp,
                l.log_response,
                TO_CHAR(l.log_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS log_create_dt,
                l.log_request
            FROM mypoin_log_temp l
            WHERE l.log_create_dt >= CURRENT_DATE - INTERVAL '14 days'
              AND (l.log_response IS NULL OR l.log_response = '' OR l.log_response NOT ILIKE '%\"status\":\"success\"%')
            ORDER BY l.log_create_dt DESC
            LIMIT 25
        ")->fetchAll(PDO::FETCH_ASSOC);

        $failedPerolehanCnt = (int)$pg->query("
            SELECT COUNT(*)
            FROM tbtr_perolehanmypoin
            WHERE por_kodeigr = '2H'
              AND por_create_dt >= CURRENT_DATE - INTERVAL '14 days'
              AND COALESCE(por_flagupdate, '') <> 'Y'
        ")->fetchColumn();

        $csErrors = $pg->query("
            SELECT
                logerrmp_serverip,
                logerrmp_clientip,
                logerrmp_err_msg,
                TO_CHAR(logerrmp_created_at, 'YYYY-MM-DD HH24:MI:SS') AS created_at,
                logerrmp_created_by
            FROM tblog_error_csmypoin
            ORDER BY logerrmp_created_at DESC
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);

        $todayTotal = (int)($todayRow['total'] ?? 0);
        $todayOk    = (int)($todayRow['ok_cnt'] ?? 0);
        $todayErr   = (int)($todayRow['err_cnt'] ?? 0);
        $todayPend  = (int)($todayRow['pending_cnt'] ?? 0);

        $serverStatus = 'normal';
        $statusLabel  = 'Server Poin Normal';
        if ($todayErr > 0 || $failedPerolehanCnt > 0) {
            $serverStatus = 'warning';
            $statusLabel  = 'Ada Error / Rate-Limit Parsial';
        }
        if ($todayTotal > 0 && $todayOk === 0 && $todayErr > 0) {
            $serverStatus = 'error';
            $statusLabel  = 'Server Poin Gangguan';
        }

        $res = [
            'status'               => $serverStatus,
            'status_label'         => $statusLabel,
            'today_total'          => $todayTotal,
            'today_ok'             => $todayOk,
            'today_err'            => $todayErr,
            'today_pending'        => $todayPend,
            'last_sync_at'         => $todayRow['last_sync_at'] ?? null,
            'failed_perolehan_14d' => $failedPerolehanCnt,
            'daily_7d'             => $daily7,
            'recent_errors'        => $recentErrors,
            'cs_errors'            => $csErrors,
        ];
        tmCacheSet($cacheKey, $res);
        return $res;
    }

    /**
     * Ambil seluruh log error sinkronisasi poin (mypoin_log_temp + info member & perolehan poin) untuk export Excel/CSV
     */
    public static function getPointServerErrorExport(int $days = 14): array {
        $pg = self::pg();
        $dateCond = $days > 0 ? "AND l.log_create_dt >= CURRENT_DATE - (:days || ' days')::interval" : "";
        $sql = "
            SELECT
                TO_CHAR(l.log_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS waktu_error,
                TO_CHAR(l.log_modify_dt, 'YYYY-MM-DD HH24:MI:SS') AS waktu_update,
                l.log_trx_id AS id_transaksi_log,
                COALESCE(TRIM(p.por_kodetransaksi), SPLIT_PART(l.log_trx_id, '|', 2)) AS kode_transaksi,
                COALESCE(TRIM(p.por_kodepromosi), SPLIT_PART(l.log_trx_id, '|', 1)) AS kode_promo,
                COALESCE(TRIM(p.por_kodemember), '-') AS kode_member,
                COALESCE(TRIM(c.cus_namamember), '-') AS nama_member,
                COALESCE(TRIM(c.cus_nosalesman), '-') AS mr,
                l.log_nohp AS no_hp_mypoin,
                COALESCE(p.por_perolehanpoint, 0) AS poin,
                TO_CHAR(p.por_tglpb, 'YYYY-MM-DD') AS tgl_pb,
                COALESCE(p.por_flagupdate, '-') AS flag_update,
                COALESCE(p.por_deskripsi, '-') AS deskripsi,
                COALESCE(l.log_response, 'Belum ada respon (pending)') AS respon_server,
                COALESCE(l.log_request, '') AS request_payload
            FROM mypoin_log_temp l
            LEFT JOIN tbtr_perolehanmypoin p
              ON p.por_kodeigr = '2H'
             AND TRIM(p.por_kodepromosi) || '|' || TRIM(p.por_kodetransaksi) = l.log_trx_id
            LEFT JOIN tbmaster_customer c
              ON c.cus_kodeigr = '2H'
             AND TRIM(c.cus_kodemember) = TRIM(p.por_kodemember)
            WHERE (l.log_response IS NULL OR l.log_response = '' OR l.log_response NOT ILIKE '%\"status\":\"success\"%')
              {$dateCond}
            ORDER BY l.log_create_dt DESC
        ";
        $st = $pg->prepare($sql);
        if ($days > 0) {
            $st->bindValue(':days', $days, PDO::PARAM_INT);
        }
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Daftar Vocer / i-Kupon Aktif & Tidak Aktif dari tbtr_cashback_hdr & tbtr_gift_hdr
     */
    public static function getVouchers(string $status = 'active', string $q = '', int $page = 1, int $limit = 30): array {
        $pg = self::pg();
        $q = trim($q);
        $like = '%' . $q . '%';
        $page = max(1, $page);
        $limit = max(10, min(100, $limit));
        $offset = ($page - 1) * $limit;
        $isActive = ($status === 'active');

        $cbCond = $isActive
            ? "DATE(h.cbh_tglawal) <= CURRENT_DATE AND DATE(h.cbh_tglakhir) >= CURRENT_DATE AND h.cbh_recordid IS NULL"
            : "(DATE(h.cbh_tglakhir) < CURRENT_DATE OR DATE(h.cbh_tglawal) > CURRENT_DATE OR h.cbh_recordid IS NOT NULL)";

        $gfCond = $isActive
            ? "DATE(h.gfh_tglawal) <= CURRENT_DATE AND DATE(h.gfh_tglakhir) >= CURRENT_DATE AND h.gfh_recordid IS NULL"
            : "(DATE(h.gfh_tglakhir) < CURRENT_DATE OR DATE(h.gfh_tglawal) > CURRENT_DATE OR h.gfh_recordid IS NOT NULL)";

        $baseSql = "
            WITH kupon_usage AS (
                SELECT kode_promosi, COUNT(DISTINCT kode_member) AS jml_member, COUNT(*) AS jml_pakai
                FROM (
                    SELECT TRIM(kode_promosi) AS kode_promosi, TRIM(kode_member) AS kode_member FROM kupon_klikigr WHERE kode_igr = '2H'
                    UNION ALL
                    SELECT TRIM(kpn_kdpromosi), TRIM(kpn_kodemember) FROM tbtr_penukarankupon WHERE kpn_kodeigr = '2H'
                    UNION ALL
                    SELECT TRIM(ik_kodepromosi), TRIM(ik_kodemember) FROM tbtr_perolehanikupon WHERE ik_kodeigr = '2H'
                ) u
                GROUP BY kode_promosi
            ),
            all_vouchers AS (
                SELECT
                    'CASHBACK' AS sumber,
                    TRIM(h.cbh_kodepromosi) AS kode_voucher,
                    TRIM(h.cbh_namapromosi) AS nama_voucher,
                    COALESCE(NULLIF(TRIM(h.cbh_mekanisme), ''), 'Potongan / Cashback Rp ' || TO_CHAR(COALESCE(h.cbh_cashback,0), 'FM999G999G999')) AS mekanisme,
                    COALESCE(h.cbh_cashback, 0)::numeric AS nilai_voucher,
                    COALESCE(h.cbh_mintotbelanja, 0)::numeric AS min_belanja,
                    TO_CHAR(h.cbh_tglawal, 'YYYY-MM-DD') AS tgl_awal,
                    TO_CHAR(h.cbh_tglakhir, 'YYYY-MM-DD') AS tgl_akhir,
                    COALESCE(h.cbh_flagspi, 'N') AS flag_spi,
                    COALESCE(h.cbh_flagklik, 'N') AS flag_klik,
                    CASE
                        WHEN h.cbh_recordid IS NOT NULL THEN 'Nonaktif / Dihapus'
                        WHEN DATE(h.cbh_tglawal) > CURRENT_DATE THEN 'Belum Mulai'
                        WHEN DATE(h.cbh_tglakhir) < CURRENT_DATE THEN 'Kadaluarsa'
                        ELSE 'Aktif'
                    END AS status_label,
                    COALESCE(ku.jml_member, 0) AS jml_member,
                    COALESCE(ku.jml_pakai, 0) AS jml_pakai
                FROM tbtr_cashback_hdr h
                LEFT JOIN kupon_usage ku ON ku.kode_promosi = TRIM(h.cbh_kodepromosi)
                WHERE h.cbh_kodeigr = '2H'
                  AND (h.cbh_namapromosi ILIKE '%KUPON%' OR h.cbh_namapromosi ILIKE '%VOUCHER%' OR h.cbh_namapromosi ILIKE '%VOCER%' OR h.cbh_mekanisme ILIKE '%KUPON%' OR h.cbh_mekanisme ILIKE '%VOUCHER%')
                  AND {$cbCond}
                  AND (:q = '' OR h.cbh_kodepromosi ILIKE :like OR h.cbh_namapromosi ILIKE :like OR h.cbh_mekanisme ILIKE :like)

                UNION ALL

                SELECT
                    'GIFT' AS sumber,
                    TRIM(h.gfh_kodepromosi) AS kode_voucher,
                    TRIM(h.gfh_namapromosi) AS nama_voucher,
                    COALESCE(NULLIF(TRIM(h.gfh_mekanisme), ''), 'Hadiah ' || COALESCE(TRIM(h.gfh_kethadiah), 'Promo')) AS mekanisme,
                    COALESCE(h.gfh_rphhadiah, 0)::numeric AS nilai_voucher,
                    COALESCE(h.gfh_mintotbelanja, 0)::numeric AS min_belanja,
                    TO_CHAR(h.gfh_tglawal, 'YYYY-MM-DD') AS tgl_awal,
                    TO_CHAR(h.gfh_tglakhir, 'YYYY-MM-DD') AS tgl_akhir,
                    COALESCE(h.gfh_flagspi, 'N') AS flag_spi,
                    COALESCE(h.gfh_flagklik, 'N') AS flag_klik,
                    CASE
                        WHEN h.gfh_recordid IS NOT NULL THEN 'Nonaktif / Dihapus'
                        WHEN DATE(h.gfh_tglawal) > CURRENT_DATE THEN 'Belum Mulai'
                        WHEN DATE(h.gfh_tglakhir) < CURRENT_DATE THEN 'Kadaluarsa'
                        ELSE 'Aktif'
                    END AS status_label,
                    COALESCE(ku.jml_member, 0) AS jml_member,
                    COALESCE(ku.jml_pakai, 0) AS jml_pakai
                FROM tbtr_gift_hdr h
                LEFT JOIN kupon_usage ku ON ku.kode_promosi = TRIM(h.gfh_kodepromosi)
                WHERE h.gfh_kodeigr = '2H'
                  AND (h.gfh_namapromosi ILIKE '%KUPON%' OR h.gfh_namapromosi ILIKE '%VOUCHER%' OR h.gfh_namapromosi ILIKE '%VOCER%' OR h.gfh_mekanisme ILIKE '%KUPON%' OR h.gfh_mekanisme ILIKE '%VOUCHER%')
                  AND {$gfCond}
                  AND (:q = '' OR h.gfh_kodepromosi ILIKE :like OR h.gfh_namapromosi ILIKE :like OR h.gfh_mekanisme ILIKE :like)
            )
        ";

        $stCnt = $pg->prepare($baseSql . " SELECT COUNT(*) FROM all_vouchers");
        $stCnt->execute([':q' => $q, ':like' => $like]);
        $total = (int)$stCnt->fetchColumn();

        $orderSql = $isActive ? "ORDER BY tgl_akhir ASC, kode_voucher ASC" : "ORDER BY tgl_akhir DESC, kode_voucher ASC";
        $st = $pg->prepare($baseSql . " SELECT * FROM all_vouchers {$orderSql} LIMIT :lim OFFSET :off");
        $st->bindValue(':q', $q);
        $st->bindValue(':like', $like);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        $items = $st->fetchAll(PDO::FETCH_ASSOC);

        // Ringkasan total aktif vs tidak aktif
        $cntActive = (int)$pg->query("
            SELECT
                (SELECT COUNT(*) FROM tbtr_cashback_hdr h WHERE h.cbh_kodeigr='2H' AND (h.cbh_namapromosi ILIKE '%KUPON%' OR h.cbh_namapromosi ILIKE '%VOUCHER%' OR h.cbh_namapromosi ILIKE '%VOCER%' OR h.cbh_mekanisme ILIKE '%KUPON%' OR h.cbh_mekanisme ILIKE '%VOUCHER%') AND DATE(h.cbh_tglawal) <= CURRENT_DATE AND DATE(h.cbh_tglakhir) >= CURRENT_DATE AND h.cbh_recordid IS NULL)
              + (SELECT COUNT(*) FROM tbtr_gift_hdr h WHERE h.gfh_kodeigr='2H' AND (h.gfh_namapromosi ILIKE '%KUPON%' OR h.gfh_namapromosi ILIKE '%VOUCHER%' OR h.gfh_namapromosi ILIKE '%VOCER%' OR h.gfh_mekanisme ILIKE '%KUPON%' OR h.gfh_mekanisme ILIKE '%VOUCHER%') AND DATE(h.gfh_tglawal) <= CURRENT_DATE AND DATE(h.gfh_tglakhir) >= CURRENT_DATE AND h.gfh_recordid IS NULL)
        ")->fetchColumn();

        $cntInactive = (int)$pg->query("
            SELECT
                (SELECT COUNT(*) FROM tbtr_cashback_hdr h WHERE h.cbh_kodeigr='2H' AND (h.cbh_namapromosi ILIKE '%KUPON%' OR h.cbh_namapromosi ILIKE '%VOUCHER%' OR h.cbh_namapromosi ILIKE '%VOCER%' OR h.cbh_mekanisme ILIKE '%KUPON%' OR h.cbh_mekanisme ILIKE '%VOUCHER%') AND (DATE(h.cbh_tglakhir) < CURRENT_DATE OR DATE(h.cbh_tglawal) > CURRENT_DATE OR h.cbh_recordid IS NOT NULL))
              + (SELECT COUNT(*) FROM tbtr_gift_hdr h WHERE h.gfh_kodeigr='2H' AND (h.gfh_namapromosi ILIKE '%KUPON%' OR h.gfh_namapromosi ILIKE '%VOUCHER%' OR h.gfh_namapromosi ILIKE '%VOCER%' OR h.gfh_mekanisme ILIKE '%KUPON%' OR h.gfh_mekanisme ILIKE '%VOUCHER%') AND (DATE(h.gfh_tglakhir) < CURRENT_DATE OR DATE(h.gfh_tglawal) > CURRENT_DATE OR h.gfh_recordid IS NOT NULL))
        ")->fetchColumn();

        return [
            'status'       => $status,
            'total'        => $total,
            'page'         => $page,
            'limit'        => $limit,
            'total_pages'  => max(1, (int)ceil($total / $limit)),
            'cnt_active'   => $cntActive,
            'cnt_inactive' => $cntInactive,
            'items'        => $items,
        ];
    }

    /**
     * Daftar Member yang Mendapat / Menggunakan Vocer (kupon_klikigr, tbtr_penukarankupon, tbtr_perolehanikupon)
     */
    public static function getMemberVouchers(string $scope, string $start, string $end, string $q = '', int $page = 1, int $limit = 30): array {
        $pg = self::pg();
        $scopeSql = self::memberScopeSql($scope, 'c');
        $q = trim($q);
        $like = '%' . $q . '%';
        $page = max(1, $page);
        $limit = max(10, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $baseSql = "
            WITH promo_names AS (
                SELECT TRIM(cbh_kodepromosi) AS kode, TRIM(cbh_namapromosi) AS nama, COALESCE(cbh_cashback,0)::numeric AS nilai FROM tbtr_cashback_hdr WHERE cbh_kodeigr='2H'
                UNION ALL
                SELECT TRIM(gfh_kodepromosi) AS kode, TRIM(gfh_namapromosi) AS nama, COALESCE(gfh_rphhadiah,0)::numeric AS nilai FROM tbtr_gift_hdr WHERE gfh_kodeigr='2H'
            ),
            raw_mv AS (
                SELECT
                    'KUPON_KLIK' AS sumber,
                    k.create_dt AS tgl_dt,
                    TO_CHAR(k.create_dt, 'YYYY-MM-DD HH24:MI') AS tgl_str,
                    TRIM(k.kode_member) AS kode_member,
                    TRIM(k.kode_promosi) AS kode_voucher,
                    COALESCE(pn.nama, TRIM(k.nama_kupon), TRIM(k.kode_promosi)) AS nama_voucher,
                    COALESCE(k.nilai_kupon, pn.nilai, 0)::numeric AS nilai_voucher,
                    TRIM(k.kode_kupon) AS kode_kupon,
                    1::bigint AS qty,
                    COALESCE(NULLIF(TRIM(k.no_pb), ''), TRIM(k.no_trans), '-') AS no_ref,
                    COALESCE(UPPER(TRIM(k.status)), 'REDEEM') AS status_voucher
                FROM kupon_klikigr k
                LEFT JOIN promo_names pn ON pn.kode = TRIM(k.kode_promosi)
                WHERE k.kode_igr = '2H'
                  AND k.create_dt >= :s::date
                  AND k.create_dt < :e::date + INTERVAL '1 day'

                UNION ALL

                SELECT
                    'PENUKARAN_KUPON' AS sumber,
                    p.kpn_create_dt AS tgl_dt,
                    TO_CHAR(p.kpn_create_dt, 'YYYY-MM-DD HH24:MI') AS tgl_str,
                    TRIM(p.kpn_kodemember) AS kode_member,
                    TRIM(p.kpn_kdpromosi) AS kode_voucher,
                    COALESCE(pn.nama, TRIM(p.kpn_kdpromosi)) AS nama_voucher,
                    COALESCE(pn.nilai, 0)::numeric AS nilai_voucher,
                    TRIM(p.kpn_kdkupon) AS kode_kupon,
                    1::bigint AS qty,
                    COALESCE(TRIM(p.kpn_notrans), '-') AS no_ref,
                    'TUKAR KASIR' AS status_voucher
                FROM tbtr_penukarankupon p
                LEFT JOIN promo_names pn ON pn.kode = TRIM(p.kpn_kdpromosi)
                WHERE p.kpn_kodeigr = '2H'
                  AND p.kpn_create_dt >= :s::date
                  AND p.kpn_create_dt < :e::date + INTERVAL '1 day'

                UNION ALL

                SELECT
                    'PEROLEHAN_IKUPON' AS sumber,
                    i.ik_create_dt AS tgl_dt,
                    TO_CHAR(i.ik_create_dt, 'YYYY-MM-DD HH24:MI') AS tgl_str,
                    TRIM(i.ik_kodemember) AS kode_member,
                    TRIM(i.ik_kodepromosi) AS kode_voucher,
                    COALESCE(NULLIF(TRIM(i.ik_namapromosi),''), pn.nama, TRIM(i.ik_kodepromosi)) AS nama_voucher,
                    COALESCE(pn.nilai, 0)::numeric AS nilai_voucher,
                    COALESCE(TRIM(i.ik_couponid), '-') AS kode_kupon,
                    COALESCE(i.ik_qty, 1)::bigint AS qty,
                    COALESCE(TRIM(i.ik_invoicenum), '-') AS no_ref,
                    'DAPAT I-KUPON' AS status_voucher
                FROM tbtr_perolehanikupon i
                LEFT JOIN promo_names pn ON pn.kode = TRIM(i.ik_kodepromosi)
                WHERE i.ik_kodeigr = '2H'
                  AND i.ik_create_dt >= :s::date
                  AND i.ik_create_dt < :e::date + INTERVAL '1 day'
            ),
            joined_mv AS (
                SELECT
                    r.*,
                    TRIM(COALESCE(c.cus_namamember, r.kode_member)) AS nama_member,
                    TRIM(COALESCE(NULLIF(TRIM(c.cus_hpmember), ''), NULLIF(TRIM(c.cus_tlpmember), ''), '')) AS no_hp,
                    TRIM(COALESCE(c.cus_nosalesman, '')) AS mr
                FROM raw_mv r
                INNER JOIN tbmaster_customer c ON TRIM(c.cus_kodemember) = r.kode_member
                WHERE {$scopeSql}
                  AND (:q = '' OR r.kode_member ILIKE :like OR c.cus_namamember ILIKE :like OR r.kode_voucher ILIKE :like OR r.nama_voucher ILIKE :like OR r.kode_kupon ILIKE :like OR r.no_ref ILIKE :like)
            )
        ";

        $stCnt = $pg->prepare($baseSql . " SELECT COUNT(*) AS total, COUNT(DISTINCT kode_member) AS uniq_member FROM joined_mv");
        $stCnt->execute([':s' => $start, ':e' => $end, ':q' => $q, ':like' => $like]);
        $cntRow = $stCnt->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'uniq_member' => 0];
        $total = (int)$cntRow['total'];

        $st = $pg->prepare($baseSql . " SELECT * FROM joined_mv ORDER BY tgl_dt DESC LIMIT :lim OFFSET :off");
        $st->bindValue(':s', $start);
        $st->bindValue(':e', $end);
        $st->bindValue(':q', $q);
        $st->bindValue(':like', $like);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        $items = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($items as &$it) {
            $it['wa_number'] = tmFormatWaNumber($it['no_hp'] ?? '');
        }
        unset($it);

        return [
            'total'       => $total,
            'uniq_member' => (int)$cntRow['uniq_member'],
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => max(1, (int)ceil($total / $limit)),
            'items'       => $items,
        ];
    }

    /**
     * Riwayat Poin Detail (Perolehan + Penukaran + Status Sync Server MyPoin)
     */
    public static function getPointHistory(string $scope, string $start, string $end, string $type = 'all', string $q = '', int $page = 1, int $limit = 30): array {
        $pg = self::pg();
        $scopeSql = self::memberScopeSql($scope, 'c');
        $q = trim($q);
        $like = '%' . $q . '%';
        $page = max(1, $page);
        $limit = max(10, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $typeFilter = "";
        if ($type === 'earn') {
            $typeFilter = "AND r.tipe = 'PEROLEHAN'";
        } elseif ($type === 'redeem') {
            $typeFilter = "AND r.tipe = 'PENUKARAN'";
        } elseif ($type === 'failed') {
            $typeFilter = "AND r.sync_status = 'GAGAL'";
        }

        $baseSql = "
            WITH raw_pts AS (
                SELECT
                    'PEROLEHAN' AS tipe,
                    p.por_create_dt AS tgl_dt,
                    TO_CHAR(p.por_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS tgl_proses,
                    TO_CHAR(COALESCE(p.por_tglpb, p.por_create_dt), 'YYYY-MM-DD') AS tgl_pb,
                    TRIM(p.por_kodemember) AS kode_member,
                    TRIM(COALESCE(p.por_kodemypoin, '')) AS kode_mypoin,
                    TRIM(p.por_kodetransaksi) AS kode_transaksi,
                    TRIM(COALESCE(p.por_kodepromosi, '-')) AS kode_promo,
                    TRIM(COALESCE(p.por_deskripsi, 'Perolehan Poin')) AS deskripsi,
                    COALESCE(p.por_perolehanpoint, 0)::bigint AS poin_masuk,
                    0::bigint AS poin_keluar,
                    CASE WHEN COALESCE(p.por_flagupdate, '') = 'Y' THEN 'SUKSES' ELSE 'GAGAL' END AS sync_status,
                    COALESCE(l.log_response, '') AS server_response
                FROM tbtr_perolehanmypoin p
                LEFT JOIN mypoin_log_temp l ON l.log_trx_id = TRIM(p.por_kodepromosi) || '|' || TRIM(p.por_kodetransaksi)
                WHERE p.por_kodeigr = '2H'
                  AND p.por_create_dt >= :s::date
                  AND p.por_create_dt < :e::date + INTERVAL '1 day'

                UNION ALL

                SELECT
                    'PENUKARAN' AS tipe,
                    t.pot_create_dt AS tgl_dt,
                    TO_CHAR(t.pot_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS tgl_proses,
                    TO_CHAR(t.pot_create_dt, 'YYYY-MM-DD') AS tgl_pb,
                    TRIM(t.pot_kodemember) AS kode_member,
                    TRIM(COALESCE(t.pot_kodemypoin, '')) AS kode_mypoin,
                    TRIM(t.pot_kodetransaksi) AS kode_transaksi,
                    'REDEEM' AS kode_promo,
                    'Penukaran Poin' || CASE WHEN COALESCE(TRIM(t.pot_invoicemypoin),'') <> '' THEN ' (Inv: ' || TRIM(t.pot_invoicemypoin) || ')' ELSE '' END AS deskripsi,
                    0::bigint AS poin_masuk,
                    COALESCE(t.pot_penukaranpoint, 0)::bigint AS poin_keluar,
                    'SUKSES' AS sync_status,
                    '' AS server_response
                FROM tbtr_penukaranmypoin t
                WHERE t.pot_kodeigr = '2H'
                  AND t.pot_create_dt >= :s::date
                  AND t.pot_create_dt < :e::date + INTERVAL '1 day'
            ),
            joined_pts AS (
                SELECT
                    r.*,
                    TRIM(COALESCE(c.cus_namamember, r.kode_member)) AS nama_member,
                    TRIM(COALESCE(NULLIF(TRIM(c.cus_hpmember), ''), NULLIF(TRIM(c.cus_tlpmember), ''), r.kode_mypoin)) AS no_hp,
                    TRIM(COALESCE(c.cus_nosalesman, '')) AS mr
                FROM raw_pts r
                INNER JOIN tbmaster_customer c ON TRIM(c.cus_kodemember) = r.kode_member
                WHERE {$scopeSql}
                  {$typeFilter}
                  AND (:q = '' OR r.kode_member ILIKE :like OR c.cus_namamember ILIKE :like OR r.kode_transaksi ILIKE :like OR r.kode_promo ILIKE :like OR r.kode_mypoin ILIKE :like OR r.deskripsi ILIKE :like)
            )
        ";

        $stCnt = $pg->prepare($baseSql . "
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(poin_masuk), 0) AS sum_masuk,
                COALESCE(SUM(poin_keluar), 0) AS sum_keluar,
                COUNT(*) FILTER (WHERE sync_status = 'GAGAL') AS cnt_gagal
            FROM joined_pts
        ");
        $stCnt->execute([':s' => $start, ':e' => $end, ':q' => $q, ':like' => $like]);
        $cntRow = $stCnt->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'sum_masuk' => 0, 'sum_keluar' => 0, 'cnt_gagal' => 0];
        $total = (int)$cntRow['total'];

        $st = $pg->prepare($baseSql . " SELECT * FROM joined_pts ORDER BY tgl_dt DESC LIMIT :lim OFFSET :off");
        $st->bindValue(':s', $start);
        $st->bindValue(':e', $end);
        $st->bindValue(':q', $q);
        $st->bindValue(':like', $like);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        $items = $st->fetchAll(PDO::FETCH_ASSOC);

        return [
            'total'       => $total,
            'sum_masuk'   => (int)$cntRow['sum_masuk'],
            'sum_keluar'  => (int)$cntRow['sum_keluar'],
            'cnt_gagal'   => (int)$cntRow['cnt_gagal'],
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => max(1, (int)ceil($total / $limit)),
            'items'       => $items,
        ];
    }

    /**
     * Ringkasan Poin per Member Merah SPI (Total Diperoleh, Ditukar, Estimasi Saldo, Gagal Sync)
     */
    public static function getMemberPointsSummary(string $scope, string $q = '', string $sort = 'saldo_desc', int $page = 1, int $limit = 30): array {
        $pg = self::pg();
        $scopeSql = self::memberScopeSql($scope, 'c');
        $q = trim($q);
        $like = '%' . $q . '%';
        $page = max(1, $page);
        $limit = max(10, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $orderSql = match ($sort) {
            'dapat_desc' => 'total_dapat DESC, nama_member ASC',
            'tukar_desc' => 'total_tukar DESC, nama_member ASC',
            'gagal_desc' => 'poin_gagal DESC, total_dapat DESC',
            'nama_asc'   => 'nama_member ASC',
            default      => 'estimasi_saldo DESC, total_dapat DESC',
        };

        $baseSql = "
            WITH per AS (
                SELECT
                    TRIM(por_kodemember) AS kd,
                    SUM(COALESCE(por_perolehanpoint, 0))::bigint AS total_dapat,
                    SUM(CASE WHEN COALESCE(por_flagupdate, '') <> 'Y' THEN COALESCE(por_perolehanpoint, 0) ELSE 0 END)::bigint AS poin_gagal,
                    COUNT(*) AS jml_trx_dapat,
                    MAX(por_create_dt) AS last_dapat,
                    MAX(TRIM(COALESCE(por_kodemypoin, ''))) AS kode_mypoin
                FROM tbtr_perolehanmypoin
                WHERE por_kodeigr = '2H'
                GROUP BY 1
            ),
            pen AS (
                SELECT
                    TRIM(pot_kodemember) AS kd,
                    SUM(COALESCE(pot_penukaranpoint, 0))::bigint AS total_tukar,
                    COUNT(*) AS jml_trx_tukar,
                    MAX(pot_create_dt) AS last_tukar
                FROM tbtr_penukaranmypoin
                WHERE pot_kodeigr = '2H'
                GROUP BY 1
            ),
            akm AS (
                SELECT
                    TRIM(akp_kodemember) AS kd,
                    SUM(COALESCE(akp_nominal, 0))::numeric AS total_belanja_akm,
                    COUNT(*) AS jml_trx_akm
                FROM tbtr_akumulasimypoin
                GROUP BY 1
            ),
            all_mp AS (
                SELECT
                    TRIM(c.cus_kodemember) AS kode_member,
                    TRIM(COALESCE(c.cus_namamember, '')) AS nama_member,
                    TRIM(COALESCE(NULLIF(TRIM(c.cus_hpmember), ''), NULLIF(TRIM(c.cus_tlpmember), ''), COALESCE(per.kode_mypoin, ''), '')) AS no_hp,
                    TRIM(COALESCE(c.cus_nosalesman, '')) AS mr,
                    COALESCE(per.kode_mypoin, '') AS kode_mypoin,
                    COALESCE(per.total_dapat, 0) AS total_dapat,
                    COALESCE(pen.total_tukar, 0) AS total_tukar,
                    (COALESCE(per.total_dapat, 0) - COALESCE(pen.total_tukar, 0)) AS estimasi_saldo,
                    COALESCE(per.poin_gagal, 0) AS poin_gagal,
                    COALESCE(per.jml_trx_dapat, 0) AS jml_trx_dapat,
                    COALESCE(pen.jml_trx_tukar, 0) AS jml_trx_tukar,
                    COALESCE(akm.total_belanja_akm, 0) AS total_belanja_akm,
                    TO_CHAR(GREATEST(per.last_dapat, pen.last_tukar), 'YYYY-MM-DD HH24:MI') AS last_poin_dt
                FROM tbmaster_customer c
                LEFT JOIN per ON per.kd = TRIM(c.cus_kodemember)
                LEFT JOIN pen ON pen.kd = TRIM(c.cus_kodemember)
                LEFT JOIN akm ON akm.kd = TRIM(c.cus_kodemember)
                WHERE {$scopeSql}
                  AND (COALESCE(per.total_dapat, 0) > 0 OR COALESCE(pen.total_tukar, 0) > 0)
                  AND (:q = '' OR c.cus_kodemember ILIKE :like OR c.cus_namamember ILIKE :like OR c.cus_hpmember ILIKE :like OR per.kode_mypoin ILIKE :like)
            )
        ";

        $stCnt = $pg->prepare($baseSql . "
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(total_dapat), 0) AS sum_dapat,
                COALESCE(SUM(total_tukar), 0) AS sum_tukar,
                COALESCE(SUM(estimasi_saldo), 0) AS sum_saldo,
                COALESCE(SUM(poin_gagal), 0) AS sum_gagal
            FROM all_mp
        ");
        $stCnt->execute([':q' => $q, ':like' => $like]);
        $cntRow = $stCnt->fetch(PDO::FETCH_ASSOC) ?: [];
        $total = (int)($cntRow['total'] ?? 0);

        $st = $pg->prepare($baseSql . " SELECT * FROM all_mp ORDER BY {$orderSql} LIMIT :lim OFFSET :off");
        $st->bindValue(':q', $q);
        $st->bindValue(':like', $like);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        $items = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($items as &$it) {
            $it['wa_number'] = tmFormatWaNumber($it['no_hp'] ?? '');
        }
        unset($it);

        return [
            'total'       => $total,
            'sum_dapat'   => (int)($cntRow['sum_dapat'] ?? 0),
            'sum_tukar'   => (int)($cntRow['sum_tukar'] ?? 0),
            'sum_saldo'   => (int)($cntRow['sum_saldo'] ?? 0),
            'sum_gagal'   => (int)($cntRow['sum_gagal'] ?? 0),
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => max(1, (int)ceil($total / $limit)),
            'items'       => $items,
        ];
    }

    /**
     * Detail Poin Lengkap 1 Member (Ringkasan + Perolehan + Penukaran + Akumulasi + Log Server MyPoin)
     */
    public static function getMemberPointDetail(string $memberCode): array {
        $pg = self::pg();
        $code = strtoupper(trim($memberCode));

        $stM = $pg->prepare("
            SELECT
                TRIM(cus_kodemember) AS kode_member,
                TRIM(COALESCE(cus_namamember, '')) AS nama_member,
                TRIM(COALESCE(NULLIF(TRIM(cus_hpmember), ''), NULLIF(TRIM(cus_tlpmember), ''), '')) AS no_hp,
                TRIM(COALESCE(cus_nosalesman, '')) AS mr
            FROM tbmaster_customer
            WHERE TRIM(cus_kodemember) = :c AND cus_kodeigr = '2H'
            LIMIT 1
        ");
        $stM->execute([':c' => $code]);
        $member = $stM->fetch(PDO::FETCH_ASSOC) ?: ['kode_member' => $code, 'nama_member' => $code, 'no_hp' => '', 'mr' => ''];

        $stSum = $pg->prepare("
            SELECT
                (SELECT COALESCE(SUM(por_perolehanpoint),0) FROM tbtr_perolehanmypoin WHERE por_kodeigr='2H' AND TRIM(por_kodemember)=:c) AS total_dapat,
                (SELECT COALESCE(SUM(por_perolehanpoint),0) FROM tbtr_perolehanmypoin WHERE por_kodeigr='2H' AND TRIM(por_kodemember)=:c AND COALESCE(por_flagupdate,'')<>'Y') AS poin_gagal,
                (SELECT COALESCE(SUM(pot_penukaranpoint),0) FROM tbtr_penukaranmypoin WHERE pot_kodeigr='2H' AND TRIM(pot_kodemember)=:c) AS total_tukar,
                (SELECT COALESCE(SUM(akp_nominal),0) FROM tbtr_akumulasimypoin WHERE TRIM(akp_kodemember)=:c) AS total_belanja_akm
        ");
        $stSum->execute([':c' => $code]);
        $sum = $stSum->fetch(PDO::FETCH_ASSOC) ?: ['total_dapat' => 0, 'poin_gagal' => 0, 'total_tukar' => 0, 'total_belanja_akm' => 0];
        $sum['estimasi_saldo'] = (int)$sum['total_dapat'] - (int)$sum['total_tukar'];

        $stEarn = $pg->prepare("
            SELECT
                TO_CHAR(p.por_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS tgl_proses,
                TO_CHAR(COALESCE(p.por_tglpb, p.por_create_dt), 'YYYY-MM-DD') AS tgl_pb,
                TRIM(p.por_kodetransaksi) AS kode_transaksi,
                TRIM(COALESCE(p.por_kodepromosi, '-')) AS kode_promo,
                TRIM(COALESCE(p.por_deskripsi, '')) AS deskripsi,
                COALESCE(p.por_perolehanpoint, 0) AS poin,
                COALESCE(p.por_flagupdate, '') AS flag_update,
                TRIM(COALESCE(p.por_kodemypoin, '')) AS kode_mypoin,
                COALESCE(l.log_response, '') AS server_response
            FROM tbtr_perolehanmypoin p
            LEFT JOIN mypoin_log_temp l ON l.log_trx_id = TRIM(p.por_kodepromosi) || '|' || TRIM(p.por_kodetransaksi)
            WHERE p.por_kodeigr = '2H' AND TRIM(p.por_kodemember) = :c
            ORDER BY p.por_create_dt DESC
            LIMIT 50
        ");
        $stEarn->execute([':c' => $code]);
        $perolehan = $stEarn->fetchAll(PDO::FETCH_ASSOC);

        $stRedeem = $pg->prepare("
            SELECT
                TO_CHAR(pot_create_dt, 'YYYY-MM-DD HH24:MI:SS') AS tgl_tukar,
                TRIM(pot_kodetransaksi) AS kode_transaksi,
                TRIM(COALESCE(pot_invoicemypoin, '-')) AS invoice_mypoin,
                COALESCE(pot_penukaranpoint, 0) AS poin_tukar,
                COALESCE(pot_redeempoint, 0) AS redeem_point,
                TRIM(COALESCE(pot_kodemypoin, '')) AS kode_mypoin
            FROM tbtr_penukaranmypoin
            WHERE pot_kodeigr = '2H' AND TRIM(pot_kodemember) = :c
            ORDER BY pot_create_dt DESC
            LIMIT 50
        ");
        $stRedeem->execute([':c' => $code]);
        $penukaran = $stRedeem->fetchAll(PDO::FETCH_ASSOC);

        $stAkm = $pg->prepare("
            SELECT
                TO_CHAR(akp_tgltransaksi, 'YYYY-MM-DD') AS tgl_transaksi,
                TO_CHAR(akp_tglpb, 'YYYY-MM-DD') AS tgl_pb,
                TRIM(akp_kodetransaksi) AS kode_transaksi,
                COALESCE(akp_nominal, 0) AS nominal,
                COALESCE(akp_nominalnonpromo, 0) AS nominal_nonpromo
            FROM tbtr_akumulasimypoin
            WHERE TRIM(akp_kodemember) = :c
            ORDER BY akp_tgltransaksi DESC, akp_create_dt DESC
            LIMIT 30
        ");
        $stAkm->execute([':c' => $code]);
        $akumulasi = $stAkm->fetchAll(PDO::FETCH_ASSOC);

        return [
            'member'    => $member,
            'summary'   => $sum,
            'perolehan' => $perolehan,
            'penukaran' => $penukaran,
            'akumulasi' => $akumulasi,
        ];
    }
}
