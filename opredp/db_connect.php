<?php
/**
 * Helper koneksi database untuk modul Monitoring Operasi EDP (PROD / SIMULASI)
 * serta pembacaan periode aktif dari TBMASTER_PERUSAHAAN.
 */

function getOprEdpDbConfig($mode = null)
{
    if ($mode === null) {
        $mode = isset($_REQUEST['db']) ? strtolower(trim($_REQUEST['db'])) : 'prod';
    }

    $configs = [
        'prod' => [
            'mode'   => 'prod',
            'label'  => 'PROD',
            'host'   => '172.31.147.216',
            'port'   => '5432',
            'dbname' => 'spibdg2p',
            'user'   => 'edp',
            'pass'   => '3dp1grVIEW',
        ],
        'simulasi' => [
            'mode'   => 'simulasi',
            'label'  => 'SIMULASI',
            'host'   => '172.31.147.181',
            'port'   => '5432',
            'dbname' => 'simspibdg2p',
            'user'   => 'simspibdg2p',
            'pass'   => 'simspibdg2p',
        ],
    ];

    return isset($configs[$mode]) ? $configs[$mode] : $configs['prod'];
}

function getOprEdpConnection(&$configOut = null)
{
    $cfg = getOprEdpDbConfig();
    $configOut = $cfg;

    $connStr = sprintf(
        "host=%s port=%s dbname=%s user=%s password=%s connect_timeout=5",
        $cfg['host'],
        $cfg['port'],
        $cfg['dbname'],
        $cfg['user'],
        $cfg['pass']
    );

    $conn = @pg_connect($connStr);
    if (!$conn) {
        throw new Exception("Gagal konek ke DB {$cfg['label']} ({$cfg['host']}/{$cfg['dbname']})");
    }

    return $conn;
}

function getActivePerusahaanInfo($conn)
{
    $sql = "
        SELECT 
            PRS_KODEIGR,
            PRS_PERIODETERAKHIR,
            PRS_BULANBERJALAN,
            PRS_TAHUNBERJALAN,
            PRS_FMFLCS,
            PRS_NILAIPPN
        FROM TBMASTER_PERUSAHAAN
        LIMIT 1
    ";

    $result = @pg_query($conn, $sql);
    if (!$result) {
        throw new Exception("Gagal membaca TBMASTER_PERUSAHAAN: " . pg_last_error($conn));
    }

    $row = pg_fetch_assoc($result);
    if (!$row) {
        throw new Exception("Data TBMASTER_PERUSAHAAN kosong");
    }

    $bulanRaw = isset($row['prs_bulanberjalan']) ? trim((string)$row['prs_bulanberjalan']) : '';
    $tahunRaw = isset($row['prs_tahunberjalan']) ? trim((string)$row['prs_tahunberjalan']) : '';

    $bulanInt = (int)$bulanRaw;
    $tahunInt = (int)$tahunRaw;

    if ($bulanInt < 1 || $bulanInt > 12) {
        $bulanInt = (int)date('m');
    }
    if ($tahunInt < 2000 || $tahunInt > 2100) {
        $tahunInt = (int)date('Y');
    }

    $bulanPad = str_pad((string)$bulanInt, 2, '0', STR_PAD_LEFT);
    $tahunStr = (string)$tahunInt;

    $monthStart = "{$tahunStr}-{$bulanPad}-01";
    $dtStart = new DateTime($monthStart);
    $monthEnd = $dtStart->format('Y-m-t');
    $dtNext = clone $dtStart;
    $dtNext->modify('+1 month');
    $nextMonthStart = $dtNext->format('Y-m-d');

    $namaBulanId = [
        1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
        5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
        9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER'
    ];

    $fmflcsRaw = isset($row['prs_fmflcs']) ? trim((string)$row['prs_fmflcs']) : '';

    return [
        'kodeigr'          => isset($row['prs_kodeigr']) ? trim((string)$row['prs_kodeigr']) : '2P',
        'periode_terakhir' => isset($row['prs_periodeterakhir']) ? $row['prs_periodeterakhir'] : null,
        'bulan'            => $bulanPad,
        'tahun'            => $tahunStr,
        'fmflcs'           => $fmflcsRaw,
        'nilaippn'         => isset($row['prs_nilaippn']) ? $row['prs_nilaippn'] : null,
        'month_start'      => $monthStart,
        'month_end'        => $monthEnd,
        'next_month_start' => $nextMonthStart,
        'mmyy'             => $bulanPad . substr($tahunStr, -2),
        'yyyymm'           => $tahunStr . $bulanPad,
        'period_label'     => $namaBulanId[$bulanInt] . ' ' . $tahunStr,
    ];
}
