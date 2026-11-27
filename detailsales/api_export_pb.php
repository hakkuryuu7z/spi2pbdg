<?php
// detailsales/api_export_pb.php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . "/../connection/index.php";

$action = isset($_GET['action']) ? $_GET['action'] : '';
$tgl_mulai = isset($_GET['tanggal_mulai']) && !empty($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : null;
$tgl_selesai = isset($_GET['tanggal_selesai']) && !empty($_GET['tanggal_selesai']) ? $_GET['tanggal_selesai'] : null;

if (!$tgl_mulai || !$tgl_selesai) {
    if ($action === 'download') {
        die("Parameter tanggal_mulai dan tanggal_selesai wajib diisi.");
    }
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Parameter tanggal_mulai dan tanggal_selesai wajib diisi.'
    ]);
    pg_close($conn);
    exit;
}

// -------------------------------------------------------------
// 1. QUERY DETAIL TRANSAKSI PB
// -------------------------------------------------------------
$sql_detail = "
    SELECT
        TO_CHAR(h.obi_tglpb, 'YYYY-MM-DD') AS tgl_pb,
        h.obi_nopb,
        h.obi_notrans,
        h.obi_kdmember,
        c.cus_namamember,
        h.obi_kdekspedisi,
        CASE
            WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'ADT'
            ELSE 'COD'
        END AS tipe_pb,
        CASE
            WHEN h.obi_recid IS NULL THEN 'Siap Send HH'
            WHEN h.obi_recid = '1' THEN 'Siap Picking'
            WHEN h.obi_recid = '2' THEN 'Siap Packing'
            WHEN h.obi_recid = '3' THEN 'Siap Draft Struk'
            WHEN h.obi_recid = '4' THEN 'Konfirmasi Pembayaran'
            WHEN h.obi_recid = '5' THEN 'Siap Struk'
            WHEN h.obi_recid = '6' THEN 'Selesai Struk'
            WHEN h.obi_recid LIKE 'B%' THEN 'Transaksi Batal'
            ELSE h.obi_recid
        END AS status,
        h.obi_recid,
        GREATEST(COALESCE(h.obi_ekspedisi, 0), COALESCE(k.ongkir, 0)) AS ongkir,
        CASE 
            WHEN spi.dsp_totaldsp IS NULL THEN COALESCE(k.total_bayar, 0)
            ELSE spi.dsp_totaldsp
        END AS totalbayar
    FROM tbtr_obi_h h
    LEFT JOIN tbmaster_customer c ON h.obi_kdmember = c.cus_kodemember
    LEFT JOIN (
        SELECT 
            no_pb, 
            MAX(ongkir) AS ongkir, 
            MAX(pot_ongkir) AS pot_ongkir, 
            SUM(total) AS total_bayar
        FROM payment_klikigr
        GROUP BY no_pb
    ) k ON h.obi_nopb = k.no_pb
    LEFT JOIN tbtr_dsp_spi spi ON spi.dsp_nopb = h.obi_nopb
    WHERE (h.obi_tglpb::date BETWEEN $1 AND $2)
    ORDER BY h.obi_tglpb ASC, h.obi_notrans ASC, h.obi_nopb ASC;
";

$res_detail = pg_query_params($conn, $sql_detail, [$tgl_mulai, $tgl_selesai]);

if (!$res_detail) {
    if ($action === 'download') {
        die("Query Detail Gagal: " . pg_last_error($conn));
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Query Detail Gagal: ' . pg_last_error($conn)
    ]);
    pg_close($conn);
    exit;
}

$rows = pg_fetch_all($res_detail) ?: [];

// -------------------------------------------------------------
// 2. QUERY REKAPAN HARIAN (PER TANGGAL)
// -------------------------------------------------------------
$sql_daily = "
    WITH BaseData AS (
        SELECT
            TO_CHAR(h.obi_tglpb, 'YYYY-MM-DD') AS tgl_pb,
            h.obi_nopb,
            h.obi_recid,
            CASE
                WHEN h.obi_kdekspedisi = 'Ambil di Stock Point Indogrosir' THEN 'ADT'
                ELSE 'COD'
            END AS tipe_pb,
            CASE 
                WHEN spi.dsp_totaldsp IS NULL THEN COALESCE(k.total_bayar, 0)
                ELSE spi.dsp_totaldsp
            END AS totalbayar
        FROM tbtr_obi_h h
        LEFT JOIN (
            SELECT 
                no_pb, 
                SUM(total) AS total_bayar
            FROM payment_klikigr
            GROUP BY no_pb
        ) k ON h.obi_nopb = k.no_pb
        LEFT JOIN tbtr_dsp_spi spi ON spi.dsp_nopb = h.obi_nopb
        WHERE (h.obi_tglpb::date BETWEEN $1 AND $2)
    )
    SELECT
        tgl_pb,
        COUNT(*) AS pb_masuk,
        SUM(totalbayar) AS rph_pb_masuk,
        
        COUNT(CASE WHEN obi_recid LIKE 'B%' THEN 1 END) AS batal,
        COALESCE(SUM(CASE WHEN obi_recid LIKE 'B%' THEN totalbayar ELSE 0 END), 0) AS rph_batal,
        
        COUNT(CASE WHEN tipe_pb = 'ADT' THEN 1 END) AS adt,
        COALESCE(SUM(CASE WHEN tipe_pb = 'ADT' THEN totalbayar ELSE 0 END), 0) AS rph_adt,
        
        COUNT(CASE WHEN tipe_pb = 'COD' THEN 1 END) AS cod,
        COALESCE(SUM(CASE WHEN tipe_pb = 'COD' THEN totalbayar ELSE 0 END), 0) AS rph_cod
    FROM BaseData
    GROUP BY tgl_pb
    ORDER BY tgl_pb ASC;
";

$res_daily = pg_query_params($conn, $sql_daily, [$tgl_mulai, $tgl_selesai]);
$daily_rows = pg_fetch_all($res_daily) ?: [];

// Kalkulasi statistik keseluruhan
$total_pb_masuk = count($rows);
$count_batal = 0;
$rupiah_batal = 0;

$count_adt = 0;
$rupiah_adt = 0;
$count_adt_aktif = 0;
$rupiah_adt_aktif = 0;

$count_kirim = 0;
$rupiah_kirim = 0;
$count_kirim_aktif = 0;
$rupiah_kirim_aktif = 0;

$total_rupiah = 0;
$total_rupiah_aktif = 0;

$detailList = [];

foreach ($rows as $index => $r) {
    $tb = (float)($r['totalbayar'] ?? 0);
    $ongkir = (float)($r['ongkir'] ?? 0);
    $is_batal = (isset($r['obi_recid']) && strpos($r['obi_recid'], 'B') === 0);

    $total_rupiah += $tb;

    if ($is_batal) {
        $count_batal++;
        $rupiah_batal += $tb;
    } else {
        $total_rupiah_aktif += $tb;
    }

    if ($r['tipe_pb'] === 'ADT') {
        $count_adt++;
        $rupiah_adt += $tb;
        if (!$is_batal) {
            $count_adt_aktif++;
            $rupiah_adt_aktif += $tb;
        }
    } else {
        $count_kirim++;
        $rupiah_kirim += $tb;
        if (!$is_batal) {
            $count_kirim_aktif++;
            $rupiah_kirim_aktif += $tb;
        }
    }

    $detailList[] = [
        'no' => $index + 1,
        'tgl_pb' => $r['tgl_pb'] ?: '-',
        'obi_nopb' => $r['obi_nopb'] ?: '-',
        'obi_notrans' => $r['obi_notrans'] ?: '-',
        'obi_kdmember' => $r['obi_kdmember'] ?: '-',
        'cus_namamember' => $r['cus_namamember'] ?: '-',
        'tipe_pb' => $r['tipe_pb'],
        'ekspedisi' => $r['obi_kdekspedisi'] ?: '-',
        'status' => $r['status'] ?: '-',
        'ongkir' => $ongkir,
        'totalbayar' => $tb
    ];
}

pg_close($conn);

// -------------------------------------------------------------
// ACTION = DOWNLOAD: GENERATE EXCEL VIA SIMPLEXLSXGEN
// -------------------------------------------------------------
if ($action === 'download') {
    require_once __DIR__ . "/../lib/SimpleXLSXGen.php";
    $xlsxClass = '\Shuchkin\SimpleXLSXGen';

    $hdrStyle = 'bgcolor="#1F4E79" color="#FFFFFF" border="thin"';
    $subhdrStyle = 'bgcolor="#2E4053" color="#FFFFFF" border="thin"';
    $cellBorder = 'border="thin"';
    $totalBg = 'bgcolor="#D4EFDF" border="thin"';

    // -------------------------------------------------------------
    // SHEET 1: REKAPAN PER TANGGAL (Sesuai mockup user)
    // -------------------------------------------------------------
    $hdrDate = 'bgcolor="#BDC3C7" color="#1A252F" border="thin"';
    $hdrGroup1 = 'bgcolor="#F8CBAD" color="#78281F" border="thin"'; // Peach / Orange
    $hdrGroup2 = 'bgcolor="#FADBD8" color="#641E16" border="thin"'; // Soft Pink / Rose

    $sheet1 = [
        ['<style font-size="14" bgcolor="#1B365D" color="#FFFFFF" height="30"><center><b>REKAPAN TRANSAKSI PB PER TANGGAL</b></center></style>', '', '', '', '', '', '', '', '', '', '', ''],
        ['<style bgcolor="#F2F4F7" color="#555555" font-size="10"><center><b>Periode Transaksi: ' . $tgl_mulai . ' s/d ' . $tgl_selesai . '  |  Waktu Export: ' . date('d/m/Y H:i') . ' WIB</b></center></style>', '', '', '', '', '', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '', '', '', '', '', ''],
        [
            '<style ' . $hdrDate . '><center><b>TGL</b></center></style>',
            '<style ' . $hdrGroup1 . '><center><b>PB MASUK</b></center></style>',
            '<style ' . $hdrGroup1 . '><center><b>RPH</b></center></style>',
            '<style ' . $hdrGroup1 . '><center><b>BATAL</b></center></style>',
            '<style ' . $hdrGroup1 . '><center><b>RPH</b></center></style>',
            '<style ' . $hdrGroup1 . '><center><b>RASIO</b></center></style>',
            '<style ' . $hdrGroup2 . '><center><b>ADT</b></center></style>',
            '<style ' . $hdrGroup2 . '><center><b>RPH</b></center></style>',
            '<style ' . $hdrGroup2 . '><center><b>RASIO</b></center></style>',
            '<style ' . $hdrGroup2 . '><center><b>COD</b></center></style>',
            '<style ' . $hdrGroup2 . '><center><b>RPH</b></center></style>',
            '<style ' . $hdrGroup2 . '><center><b>RASIO</b></center></style>'
        ]
    ];

    $sum_pb = 0;
    $sum_rph = 0;
    $sum_batal = 0;
    $sum_rph_batal = 0;
    $sum_adt = 0;
    $sum_rph_adt = 0;
    $sum_cod = 0;
    $sum_rph_cod = 0;

    foreach ($daily_rows as $idx => $dr) {
        $pb = (int)$dr['pb_masuk'];
        $rph = (float)$dr['rph_pb_masuk'];
        $batal = (int)$dr['batal'];
        $rph_batal = (float)$dr['rph_batal'];
        $adt = (int)$dr['adt'];
        $rph_adt = (float)$dr['rph_adt'];
        $cod = (int)$dr['cod'];
        $rph_cod = (float)$dr['rph_cod'];

        $sum_pb += $pb;
        $sum_rph += $rph;
        $sum_batal += $batal;
        $sum_rph_batal += $rph_batal;
        $sum_adt += $adt;
        $sum_rph_adt += $rph_adt;
        $sum_cod += $cod;
        $sum_rph_cod += $rph_cod;

        $rasio_batal = $pb > 0 ? ($batal / $pb) : 0;
        $rasio_adt = $pb > 0 ? ($adt / $pb) : 0;
        $rasio_cod = $pb > 0 ? ($cod / $pb) : 0;

        $rowBg = ($idx % 2 === 1) ? ' bgcolor="#F8F9F9"' : '';
        $cSt = 'border="thin"' . $rowBg;

        $sheet1[] = [
            '<style ' . $cSt . ' nf="yyyy-mm-dd"><center>' . $dr['tgl_pb'] . '</center></style>',
            '<style ' . $cSt . ' nf="#,##0"><right>' . $pb . '</right></style>',
            '<style ' . $cSt . ' nf="&quot;Rp &quot;#,##0"><right>' . $rph . '</right></style>',
            '<style ' . $cSt . ($batal > 0 ? ' color="#C0392B"' : '') . ' nf="#,##0"><right>' . $batal . '</right></style>',
            '<style ' . $cSt . ($batal > 0 ? ' color="#C0392B"' : '') . ' nf="&quot;Rp &quot;#,##0"><right>' . $rph_batal . '</right></style>',
            '<style ' . $cSt . ($rasio_batal > 0 ? ' color="#C0392B"' : '') . ' nf="0.0%"><center>' . $rasio_batal . '</center></style>',
            '<style ' . $cSt . ' nf="#,##0"><right>' . $adt . '</right></style>',
            '<style ' . $cSt . ' nf="&quot;Rp &quot;#,##0"><right>' . $rph_adt . '</right></style>',
            '<style ' . $cSt . ' nf="0.0%"><center>' . $rasio_adt . '</center></style>',
            '<style ' . $cSt . ' nf="#,##0"><right>' . $cod . '</right></style>',
            '<style ' . $cSt . ' nf="&quot;Rp &quot;#,##0"><right>' . $rph_cod . '</right></style>',
            '<style ' . $cSt . ' nf="0.0%"><center>' . $rasio_cod . '</center></style>'
        ];
    }

    $tot_rasio_batal = $sum_pb > 0 ? ($sum_batal / $sum_pb) : 0;
    $tot_rasio_adt = $sum_pb > 0 ? ($sum_adt / $sum_pb) : 0;
    $tot_rasio_cod = $sum_pb > 0 ? ($sum_cod / $sum_pb) : 0;

    $sheet1[] = [
        '<style ' . $totalBg . '><center><b>TOTAL</b></center></style>',
        '<style ' . $totalBg . ' nf="#,##0"><right><b>' . $sum_pb . '</b></right></style>',
        '<style ' . $totalBg . ' nf="&quot;Rp &quot;#,##0"><right><b>' . $sum_rph . '</b></right></style>',
        '<style ' . $totalBg . ' nf="#,##0"><right><b>' . $sum_batal . '</b></right></style>',
        '<style ' . $totalBg . ' nf="&quot;Rp &quot;#,##0"><right><b>' . $sum_rph_batal . '</b></right></style>',
        '<style ' . $totalBg . ' nf="0.0%"><center><b>' . $tot_rasio_batal . '</b></center></style>',
        '<style ' . $totalBg . ' nf="#,##0"><right><b>' . $sum_adt . '</b></right></style>',
        '<style ' . $totalBg . ' nf="&quot;Rp &quot;#,##0"><right><b>' . $sum_rph_adt . '</b></right></style>',
        '<style ' . $totalBg . ' nf="0.0%"><center><b>' . $tot_rasio_adt . '</b></center></style>',
        '<style ' . $totalBg . ' nf="#,##0"><right><b>' . $sum_cod . '</b></right></style>',
        '<style ' . $totalBg . ' nf="&quot;Rp &quot;#,##0"><right><b>' . $sum_rph_cod . '</b></right></style>',
        '<style ' . $totalBg . ' nf="0.0%"><center><b>' . $tot_rasio_cod . '</b></center></style>'
    ];

    // -------------------------------------------------------------
    // SHEET 2: RINGKASAN TOTAL (Rekapitulasi Total KPI)
    // -------------------------------------------------------------
    $sheet2 = [
        ['<style font-size="14" bgcolor="#1B365D" color="#FFFFFF" height="30"><center><b>RINGKASAN PENJUALAN & TRANSAKSI PB</b></center></style>', '', '', '', ''],
        ['<style bgcolor="#F2F4F7" color="#555555" font-size="10"><center><b>Periode Transaksi: ' . $tgl_mulai . ' s/d ' . $tgl_selesai . '  |  Waktu Export: ' . date('d/m/Y H:i') . ' WIB</b></center></style>', '', '', '', ''],
        ['', '', '', '', ''],
        ['<style font-size="11" bgcolor="#EAECEE" color="#1A5276"><b>  1. REKAPITULASI TRANSAKSI MASUK</b></style>', '', '', '', ''],
        [
            '<style ' . $hdrStyle . '><center><b>No</b></center></style>',
            '<style ' . $hdrStyle . '><center><b>Kategori Transaksi</b></center></style>',
            '<style ' . $hdrStyle . '><center><b>Jumlah PB</b></center></style>',
            '<style ' . $hdrStyle . '><center><b>Total Rupiah (Rp)</b></center></style>',
            '<style ' . $hdrStyle . '><center><b>Keterangan</b></center></style>'
        ],
        [
            '<style ' . $cellBorder . '><center>1</center></style>',
            '<style ' . $cellBorder . '>Total PB Masuk</style>',
            '<style ' . $cellBorder . ' nf="#,##0"><right>' . $total_pb_masuk . '</right></style>',
            '<style ' . $cellBorder . ' nf="&quot;Rp &quot;#,##0"><right>' . $total_rupiah . '</right></style>',
            '<style ' . $cellBorder . '>Total keseluruhan transaksi PB masuk</style>'
        ],
        [
            '<style ' . $cellBorder . '><center>2</center></style>',
            '<style ' . $cellBorder . ' color="#C0392B">Transaksi Batal</style>',
            '<style ' . $cellBorder . ' color="#C0392B" nf="#,##0"><right>' . $count_batal . '</right></style>',
            '<style ' . $cellBorder . ' color="#C0392B" nf="&quot;Rp &quot;#,##0"><right>' . $rupiah_batal . '</right></style>',
            '<style ' . $cellBorder . ' color="#7F8C8D">PB dengan status Batal</style>'
        ],
        [
            '<style ' . $cellBorder . '><center>3</center></style>',
            '<style ' . $cellBorder . '>PB ADT (Ambil di Toko)</style>',
            '<style ' . $cellBorder . ' nf="#,##0"><right>' . $count_adt . '</right></style>',
            '<style ' . $cellBorder . ' nf="&quot;Rp &quot;#,##0"><right>' . $rupiah_adt . '</right></style>',
            '<style ' . $cellBorder . '>Ambil di Stock Point Indogrosir</style>'
        ],
        [
            '<style ' . $cellBorder . '><center>4</center></style>',
            '<style ' . $cellBorder . '>PB Kirim (Ekspedisi / COD)</style>',
            '<style ' . $cellBorder . ' nf="#,##0"><right>' . $count_kirim . '</right></style>',
            '<style ' . $cellBorder . ' nf="&quot;Rp &quot;#,##0"><right>' . $rupiah_kirim . '</right></style>',
            '<style ' . $cellBorder . '>Pengiriman melalui Ekspedisi / Kurir</style>'
        ],
        ['', '', '', '', ''],
        ['<style font-size="11" bgcolor="#EAECEE" color="#1A5276"><b>  2. RINCIAN SALES BERSIH (NON-BATAL)</b></style>', '', '', '', ''],
        [
            '<style ' . $subhdrStyle . '><center><b>No</b></center></style>',
            '<style ' . $subhdrStyle . '><center><b>Kategori Transaksi</b></center></style>',
            '<style ' . $subhdrStyle . '><center><b>Jumlah PB</b></center></style>',
            '<style ' . $subhdrStyle . '><center><b>Total Rupiah (Rp)</b></center></style>',
            '<style ' . $subhdrStyle . '><center><b>Keterangan</b></center></style>'
        ],
        [
            '<style ' . $cellBorder . '><center>1</center></style>',
            '<style ' . $cellBorder . '>PB ADT (Aktif)</style>',
            '<style ' . $cellBorder . ' nf="#,##0"><right>' . $count_adt_aktif . '</right></style>',
            '<style ' . $cellBorder . ' nf="&quot;Rp &quot;#,##0"><right>' . $rupiah_adt_aktif . '</right></style>',
            '<style ' . $cellBorder . '>Rupiah bersih ADT yang diproses</style>'
        ],
        [
            '<style ' . $cellBorder . '><center>2</center></style>',
            '<style ' . $cellBorder . '>PB Kirim (Aktif)</style>',
            '<style ' . $cellBorder . ' nf="#,##0"><right>' . $count_kirim_aktif . '</right></style>',
            '<style ' . $cellBorder . ' nf="&quot;Rp &quot;#,##0"><right>' . $rupiah_kirim_aktif . '</right></style>',
            '<style ' . $cellBorder . '>Rupiah bersih Kirim yang diproses</style>'
        ],
        [
            '<style ' . $totalBg . '><center><b>#</b></center></style>',
            '<style ' . $totalBg . '><b>GRAND TOTAL SALES PB (AKTIF)</b></style>',
            '<style ' . $totalBg . ' nf="#,##0"><right><b>' . ($total_pb_masuk - $count_batal) . '</b></right></style>',
            '<style ' . $totalBg . ' nf="&quot;Rp &quot;#,##0"><right><b>' . $total_rupiah_aktif . '</b></right></style>',
            '<style ' . $totalBg . '><b>Total sales bersih (sesuai dashboard)</b></style>'
        ]
    ];

    // -------------------------------------------------------------
    // SHEET 3: DETAIL PB
    // -------------------------------------------------------------
    $hdrDtl = 'bgcolor="#1F4E79" color="#FFFFFF" border="thin"';
    $sheet3 = [
        ['<style font-size="14" bgcolor="#1B365D" color="#FFFFFF" height="30"><center><b>DETAIL TRANSAKSI PEMESANAN BARANG (PB)</b></center></style>', '', '', '', '', '', '', '', '', '', ''],
        ['<style bgcolor="#F2F4F7" color="#555555" font-size="10"><center><b>Periode Transaksi: ' . $tgl_mulai . ' s/d ' . $tgl_selesai . '</b></center></style>', '', '', '', '', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '', '', '', '', ''],
        [
            '<style ' . $hdrDtl . '><center><b>No</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>Tanggal PB</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>No. PB</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>No. Transaksi</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>Kode Member</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>Nama Member</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>Tipe PB</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>Ekspedisi</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>Status</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>Ongkir (Rp)</b></center></style>',
            '<style ' . $hdrDtl . '><center><b>Total Rupiah (Rp)</b></center></style>'
        ]
    ];

    $grandTotalOngkir = 0;
    $grandTotalDetailBayar = 0;

    foreach ($rows as $idx => $r) {
        $tb = (float)($r['totalbayar'] ?? 0);
        $ongkir = (float)($r['ongkir'] ?? 0);
        $grandTotalDetailBayar += $tb;
        $grandTotalOngkir += $ongkir;

        $is_batal = (isset($r['obi_recid']) && strpos($r['obi_recid'], 'B') === 0);
        $rowBg = ($idx % 2 === 1) ? ' bgcolor="#F8F9F9"' : '';
        if ($is_batal) {
            $rowBg = ' bgcolor="#FDEDEC"';
        }

        $cSt = 'border="thin"' . $rowBg;

        $sheet3[] = [
            '<style ' . $cSt . '><center>' . ($idx + 1) . '</center></style>',
            '<style ' . $cSt . ' nf="yyyy-mm-dd"><center>' . ($r['tgl_pb'] ?: '-') . '</center></style>',
            '<style ' . $cSt . '><center><b>' . ($r['obi_nopb'] ?: '-') . '</b></center></style>',
            '<style ' . $cSt . '><center>' . ($r['obi_notrans'] ?: '-') . '</center></style>',
            '<style ' . $cSt . '><center>' . ($r['obi_kdmember'] ?: '-') . '</center></style>',
            '<style ' . $cSt . '>' . ($r['cus_namamember'] ?: '-') . '</style>',
            '<style ' . $cSt . '><center>' . $r['tipe_pb'] . '</center></style>',
            '<style ' . $cSt . '>' . ($r['obi_kdekspedisi'] ?: '-') . '</style>',
            '<style ' . $cSt . '><center>' . ($r['status'] ?: '-') . '</center></style>',
            '<style ' . $cSt . ' nf="&quot;Rp &quot;#,##0"><right>' . $ongkir . '</right></style>',
            '<style ' . $cSt . ' nf="&quot;Rp &quot;#,##0"><right><b>' . $tb . '</b></right></style>'
        ];
    }

    $lastRowIdx = count($sheet3) + 1;
    $sheet3[] = [
        '<style ' . $totalBg . '><center><b>TOTAL KESELURUHAN</b></center></style>',
        '<style ' . $totalBg . '></style>',
        '<style ' . $totalBg . '></style>',
        '<style ' . $totalBg . '></style>',
        '<style ' . $totalBg . '></style>',
        '<style ' . $totalBg . '></style>',
        '<style ' . $totalBg . '></style>',
        '<style ' . $totalBg . '></style>',
        '<style ' . $totalBg . '><center><b>' . $total_pb_masuk . ' Transaksi</b></center></style>',
        '<style ' . $totalBg . ' nf="&quot;Rp &quot;#,##0"><right><b>' . $grandTotalOngkir . '</b></right></style>',
        '<style ' . $totalBg . ' nf="&quot;Rp &quot;#,##0"><right><b>' . $grandTotalDetailBayar . '</b></right></style>'
    ];

    $xlsx = new $xlsxClass();

    // ==========================================
    // 1. TAMBAH SHEET 1: REKAPAN PER TANGGAL
    // ==========================================
    $xlsx->addSheet($sheet1, 'Rekapan Per Tanggal');
    $xlsx->mergeCells('A1:L1');
    $xlsx->mergeCells('A2:L2');
    $xlsx->autoFilter('A4:L4');

    $xlsx->setColWidth(1, 14); // TGL
    $xlsx->setColWidth(2, 14); // PB MASUK
    $xlsx->setColWidth(3, 22); // RPH
    $xlsx->setColWidth(4, 12); // BATAL
    $xlsx->setColWidth(5, 20); // RPH
    $xlsx->setColWidth(6, 12); // RASIO BATAL
    $xlsx->setColWidth(7, 12); // ADT
    $xlsx->setColWidth(8, 20); // RPH
    $xlsx->setColWidth(9, 12); // RASIO ADT
    $xlsx->setColWidth(10, 12); // COD
    $xlsx->setColWidth(11, 22); // RPH
    $xlsx->setColWidth(12, 12); // RASIO COD

    // ==========================================
    // 2. TAMBAH SHEET 2: RINGKASAN TOTAL
    // ==========================================
    $xlsx->addSheet($sheet2, 'Ringkasan Total');
    $xlsx->mergeCells('A1:E1');
    $xlsx->mergeCells('A2:E2');
    $xlsx->mergeCells('A4:E4');
    $xlsx->mergeCells('A11:E11');
    $xlsx->setColWidth(1, 6);   // No
    $xlsx->setColWidth(2, 35);  // Kategori
    $xlsx->setColWidth(3, 16);  // Jumlah PB
    $xlsx->setColWidth(4, 25);  // Total Rupiah
    $xlsx->setColWidth(5, 45);  // Keterangan

    // ==========================================
    // 3. TAMBAH SHEET 3: DETAIL PB
    // ==========================================
    $xlsx->addSheet($sheet3, 'Detail PB');
    $xlsx->mergeCells('A1:K1');
    $xlsx->mergeCells('A2:K2');
    $xlsx->mergeCells('A' . $lastRowIdx . ':H' . $lastRowIdx);
    $xlsx->autoFilter('A4:K4');

    $xlsx->setColWidth(1, 6);   // No
    $xlsx->setColWidth(2, 14);  // Tgl PB
    $xlsx->setColWidth(3, 28);  // No. PB
    $xlsx->setColWidth(4, 14);  // No. Trans
    $xlsx->setColWidth(5, 14);  // Kd Member
    $xlsx->setColWidth(6, 32);  // Nama Member
    $xlsx->setColWidth(7, 10);  // Tipe
    $xlsx->setColWidth(8, 30);  // Ekspedisi
    $xlsx->setColWidth(9, 22);  // Status
    $xlsx->setColWidth(10, 16); // Ongkir
    $xlsx->setColWidth(11, 22); // Total Rupiah

    $filename = ($tgl_mulai === $tgl_selesai)
        ? "Rekap_PB_{$tgl_mulai}.xlsx"
        : "Rekap_PB_{$tgl_mulai}_sd_{$tgl_selesai}.xlsx";

    $xlsx->downloadAs($filename);
    exit;
}

// Fallback JSON mode
header("Content-Type: application/json");
echo json_encode([
    'status' => 'success',
    'periode' => [
        'tanggal_mulai' => $tgl_mulai,
        'tanggal_selesai' => $tgl_selesai
    ],
    'summary' => [
        'total_pb_masuk' => $total_pb_masuk,
        'transaksi_batal' => $count_batal,
        'rupiah_batal' => $rupiah_batal,
        'pb_adt' => $count_adt,
        'rupiah_pb_adt' => $rupiah_adt,
        'pb_adt_aktif' => $count_adt_aktif,
        'rupiah_pb_adt_aktif' => $rupiah_adt_aktif,
        'pb_kirim' => $count_kirim,
        'rupiah_pb_kirim' => $rupiah_kirim,
        'pb_kirim_aktif' => $count_kirim_aktif,
        'rupiah_pb_kirim_aktif' => $rupiah_kirim_aktif,
        'total_rupiah' => $total_rupiah,
        'total_sales_aktif' => $total_rupiah_aktif
    ],
    'daily_rekap' => $daily_rows,
    'details' => $detailList
]);
