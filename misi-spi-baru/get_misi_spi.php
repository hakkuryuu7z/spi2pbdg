<?php
/**
 * Misi SPI (khusus admin) -- member yang mengikuti misi promo SPI pada satu bulan.
 * GET: bulan (YYYY-MM, default bulan ini).
 *
 * Alur:
 *  1. Daftar misi bulan itu dari tbtr_gift_hdr (gfh_namapromosi mengandung "MISI", gfh_tglawal jatuh di bulan tsb).
 *  2. Peserta dari promo_klikigr (kode_promo = kode promosi misi), digabung tbmaster_customer untuk nama, kelurahan, & MR.
 *  3. Stok barang hadiah/misi per PLU dari tbtr_gift_dtl + tbmaster_prodmast + tbmaster_stock (lokasi '01').
 *  4. Target bulanan per misi dari target_misi.json (diisi oleh user MOD).
 */
require_once __DIR__ . '/_misi_helper.php';
ecMulaiSesi();
header('Content-Type: application/json; charset=utf-8');
ecWajibAdmin();

$bulan = trim((string) ($_GET['bulan'] ?? ''));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
    $bulan = date('Y-m');
}
$awal = $bulan . '-01';
$akhirEks = (new DateTimeImmutable($awal))->modify('+1 month')->format('Y-m-d');

/** Literal array PostgreSQL untuk parameter text[]. */
function misiLiteralArray(array $v): string
{
    return '{' . implode(',', array_map(fn($k) => '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $k) . '"', $v)) . '}';
}

try {
    $cm = koneksi_remote_member_pdo();
    $cm->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1) Daftar misi bulan ini
    $st = $cm->prepare("SELECT TRIM(gfh_kodepromosi) AS kode, TRIM(gfh_namapromosi) AS nama,
                               TRIM(COALESCE(gfh_kodeperjanjian,'')) AS perjanjian,
                               CAST(gfh_tglawal AS date) AS tgl_awal, CAST(gfh_tglakhir AS date) AS tgl_akhir
                        FROM tbtr_gift_hdr
                        WHERE CAST(gfh_tglawal AS date) >= CAST(:a AS date)
                          AND CAST(gfh_tglawal AS date) <  CAST(:b AS date)
                          AND UPPER(gfh_namapromosi) LIKE '%MISI%'
                        ORDER BY gfh_tglawal, gfh_kodepromosi");
    $st->execute([':a' => $awal, ':b' => $akhirEks]);
    $misi = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ($r['kode'] === '' || isset($misi[$r['kode']])) {
            continue; // satu kode promosi bisa punya beberapa baris header
        }
        $misi[$r['kode']] = [
            'kode'          => $r['kode'],
            'nama'          => $r['nama'],
            'perjanjian'    => $r['perjanjian'],
            'tgl_awal'      => $r['tgl_awal'],
            'tgl_akhir'     => $r['tgl_akhir'],
            'jumlah_member' => 0,
        ];
    }
    if (!$misi) {
        echo json_encode([
            'success'       => true,
            'bulan'         => $bulan,
            'kolom_tanggal' => null,
            'stok_error'    => null,
            'lokasi_stok'   => '01',
            'misi'          => [],
            'rows'          => [],
            'ringkasan'     => ['member_unik' => 0, 'partisipasi' => 0, 'misi' => 0],
        ]);
        exit();
    }

    // Kolom tanggal pada promo_klikigr: ambil kolom bertipe tanggal yang pertama
    $kolomTgl = null;
    $st = $cm->query("SELECT column_name FROM information_schema.columns
                      WHERE table_name = 'promo_klikigr' AND data_type IN ('date','timestamp without time zone','timestamp with time zone')
                      ORDER BY ordinal_position");
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $c) {
        if (preg_match('/^[a-z0-9_]+$/i', $c)) {
            $kolomTgl = $c;
            break;
        }
    }
    $selTgl = $kolomTgl
        ? "MIN(CAST(pk.\"$kolomTgl\" AS date)) AS tgl_pertama, MAX(CAST(pk.\"$kolomTgl\" AS date)) AS tgl_terakhir"
        : "NULL AS tgl_pertama, NULL AS tgl_terakhir";

    // 2) Peserta per member per misi
    $sql = "SELECT UPPER(TRIM(pk.kode_member)) AS kode, TRIM(pk.kode_promo) AS kode_promo,
                   COUNT(*) AS jumlah,
                   STRING_AGG(DISTINCT SUBSTR(pk.no_pb,1,7), ', ') AS no_pb,
                   $selTgl
            FROM promo_klikigr pk
            WHERE TRIM(pk.kode_promo) = ANY(CAST(:k AS text[]))
            GROUP BY UPPER(TRIM(pk.kode_member)), TRIM(pk.kode_promo)";
    $st = $cm->prepare($sql);
    $st->execute([':k' => misiLiteralArray(array_keys($misi))]);
    $peserta = $st->fetchAll(PDO::FETCH_ASSOC);

    // 3) Nama & MR member (hanya member cabang ini)
    $kodeMember = array_values(array_unique(array_column($peserta, 'kode')));
    $master = [];
    $filterIgr = defined('KODEIGR_CABANG') ? " AND cus_kodeigr = '" . str_replace("'", "''", KODEIGR_CABANG) . "'" : '';
    foreach (array_chunk($kodeMember, 500) as $potong) {
        $st = $cm->prepare("SELECT UPPER(TRIM(cus_kodemember)) AS kode, cus_namamember AS nama, COALESCE(" . mrSqlNama('') . ",'') AS mr,
                                   TRIM(COALESCE(cus_alamatmember8,'')) AS kelurahan
                            FROM tbmaster_customer
                            WHERE UPPER(TRIM(cus_kodemember)) = ANY(CAST(:k AS text[]))" . $filterIgr);
        $st->execute([':k' => misiLiteralArray($potong)]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $master[$r['kode']] = $r;
        }
    }

    // 4) Susun: satu baris per member
    $rows = [];
    $partisipasi = 0;
    foreach ($peserta as $p) {
        $m = $master[$p['kode']] ?? null;
        if (!$m) {
            continue; // bukan member cabang ini
        }
        $k = $p['kode'];
        if (!isset($rows[$k])) {
            $rows[$k] = [
                'kode'      => $k,
                'nama'      => trim((string) $m['nama']),
                'mr'        => $m['mr'],
                'kelurahan' => $m['kelurahan'],
                'misi'      => [],
            ];
        }
        $rows[$k]['misi'][] = [
            'kode'         => $p['kode_promo'],
            'nama'         => $misi[$p['kode_promo']]['nama'] ?? $p['kode_promo'],
            'jumlah'       => (int) $p['jumlah'],
            'no_pb'        => (string) $p['no_pb'],
            'tgl_pertama'  => $p['tgl_pertama'],
            'tgl_terakhir' => $p['tgl_terakhir'],
        ];
        $misi[$p['kode_promo']]['jumlah_member']++;
        $partisipasi++;
    }
    foreach ($rows as &$r) {
        usort($r['misi'], fn($a, $b) => strcmp($a['kode'], $b['kode']));
    }
    unset($r);
    $rows = array_values($rows);
    usort($rows, fn($a, $b) => [count($b['misi']), $a['nama']] <=> [count($a['misi']), $b['nama']]);
} catch (Throwable $e) {
    ecKeluar(['success' => false, 'message' => 'Gagal memuat Misi SPI: ' . $e->getMessage()], 500);
}

// Stok barang per misi: barang (PLU) misi dari tbtr_gift_dtl, stoknya dari tbmaster_stock (saldo akhir, pcs).
// Lokasi stok yang dihitung: MISI_LOKASI_STOK ('01' = barang baik).
// PLU dinormalkan ke 6 digit pertama + '0' (satuan terkecil), karena stok disimpan per PLU satuan terkecil.
const MISI_LOKASI_STOK = '01';
$stokErr = null;
foreach ($misi as &$mm) {
    $mm['stok'] = null;
    $mm['stok_plu'] = [];
}
unset($mm);
try {
    $igrStok = defined('KODEIGR_CABANG') ? " AND TRIM(st_kodeigr) = '" . str_replace("'", "''", KODEIGR_CABANG) . "'" : '';
    $st = $cm->prepare("WITH plu AS (
                            SELECT DISTINCT TRIM(gfd_kodepromosi) AS kode_promo, LEFT(TRIM(gfd_prdcd), 6) || '0' AS plu
                            FROM tbtr_gift_dtl
                            WHERE TRIM(gfd_kodepromosi) = ANY(CAST(:k AS text[])) AND TRIM(COALESCE(gfd_prdcd,'')) <> ''
                        )
                        SELECT pl.kode_promo, pl.plu,
                               (SELECT TRIM(prd_deskripsipendek) FROM tbmaster_prodmast WHERE TRIM(prd_prdcd) = pl.plu LIMIT 1) AS nama,
                               (SELECT COALESCE(SUM(st_saldoakhir), 0) FROM tbmaster_stock
                                 WHERE TRIM(st_prdcd) = pl.plu AND TRIM(st_lokasi) = '" . MISI_LOKASI_STOK . "'" . $igrStok . ") AS stok
                        FROM plu pl
                        ORDER BY pl.kode_promo, pl.plu");
    $st->execute([':k' => misiLiteralArray(array_keys($misi))]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (!isset($misi[$r['kode_promo']])) {
            continue;
        }
        $stok = (float) $r['stok'];
        $misi[$r['kode_promo']]['stok'] = ($misi[$r['kode_promo']]['stok'] ?? 0) + $stok;
        $misi[$r['kode_promo']]['stok_plu'][] = ['plu' => $r['plu'], 'nama' => (string) $r['nama'], 'stok' => $stok];
    }
} catch (Throwable $e) {
    $stokErr = $e->getMessage();
}

echo json_encode([
    'success'       => true,
    'bulan'         => $bulan,
    'kolom_tanggal' => $kolomTgl,
    'stok_error'    => $stokErr,
    'lokasi_stok'   => MISI_LOKASI_STOK,
    'misi'          => array_values($misi),
    'rows'          => $rows,
    'ringkasan'     => ['member_unik' => count($rows), 'partisipasi' => $partisipasi, 'misi' => count($misi)],
], JSON_INVALID_UTF8_SUBSTITUTE);
