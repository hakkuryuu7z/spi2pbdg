<?php
header('Content-Type: application/json; charset=UTF-8');
require_once '../connection/index.php';

/**
 * Normalize literal newline sequences stored in sig_struk for clean display.
 */
function formatStruk(?string $struk): string
{
    if ($struk === null) {
        return '';
    }
    $decoded = htmlspecialchars_decode($struk, ENT_QUOTES);
    $normalized = str_replace(["\\r\\n", "\\n", "\r\n", "\r"], "\n", $decoded);
    return trim($normalized, "\r\n");
}

function isValidIsoDate(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

$tanggalMulai = isset($_GET['tanggalMulai']) && trim($_GET['tanggalMulai']) !== ''
    ? trim($_GET['tanggalMulai'])
    : date('Y-m-d');
$tanggalSelesai = isset($_GET['tanggalSelesai']) && trim($_GET['tanggalSelesai']) !== ''
    ? trim($_GET['tanggalSelesai'])
    : date('Y-m-d');

if (!isValidIsoDate($tanggalMulai) || !isValidIsoDate($tanggalSelesai)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD.'
    ]);
    pg_close($conn);
    exit;
}

if ($tanggalMulai > $tanggalSelesai) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.'
    ]);
    pg_close($conn);
    exit;
}

$idkasir = trim($_GET['idkasir'] ?? '');
$kasa = trim($_GET['kasa'] ?? '');
$struk = trim($_GET['struk'] ?? '');
$notrans = trim($_GET['notrans'] ?? '');
$kodemember = trim($_GET['kodemember'] ?? '');
$ekspedisi = trim($_GET['ekspedisi'] ?? '');
$tipebayar = trim($_GET['tipebayar'] ?? '');

$params = [$tanggalMulai, $tanggalSelesai];
$conditions = ["s.sig_create_dt BETWEEN $1 AND $2"];

if ($idkasir !== '') {
    $params[] = '%' . $idkasir . '%';
    $conditions[] = 'COALESCE(s.sig_cashierid, \'\') ILIKE $' . count($params);
}

if ($kasa !== '') {
    $params[] = '%' . $kasa . '%';
    $conditions[] = 'COALESCE(s.sig_cashierstation, \'\') ILIKE $' . count($params);
}

if ($struk !== '') {
    $params[] = '%' . $struk . '%';
    $conditions[] = 'COALESCE(s.sig_transactionno, \'\') ILIKE $' . count($params);
}

if ($notrans !== '') {
    $params[] = '%' . $notrans . '%';
    $idx = count($params);
    $conditions[] = "(COALESCE(s.sig_invoice, '') ILIKE \${$idx} OR COALESCE(s.sig_struk, '') ILIKE \${$idx} OR COALESCE(obi.obi_nopb, '') ILIKE \${$idx})";
}

if ($kodemember !== '') {
    $params[] = '%' . $kodemember . '%';
    $conditions[] = 'COALESCE(s.sig_kodemember, \'\') ILIKE $' . count($params);
}

if ($ekspedisi !== '') {
    if (strtoupper($ekspedisi) === 'IPP') {
        $conditions[] = "(COALESCE(TRIM(obi.obi_kdekspedisi), '') <> '' AND COALESCE(TRIM(obi.obi_kdekspedisi), '') <> 'Ambil di Stock Point Indogrosir')";
    } else {
        $params[] = '%' . $ekspedisi . '%';
        $conditions[] = 'COALESCE(obi.obi_kdekspedisi, \'\') ILIKE $' . count($params);
    }
}

if ($tipebayar !== '') {
    if (strtoupper($tipebayar) === 'VA') {
        $conditions[] = "COALESCE(TRIM(obi.obi_tipebayar), '') ILIKE 'VA%'";
    } else {
        $params[] = $tipebayar;
        $conditions[] = 'COALESCE(TRIM(obi.obi_tipebayar), \'\') ILIKE $' . count($params);
    }
}

$sql = "
SELECT
    to_char(COALESCE(obi.obi_tglstruk, s.sig_create_dt::timestamp), 'dd-mm-yyyy') AS tanggal_display,
    to_char(obi.obi_tglstruk, 'HH24:MI:SS') AS jam_struk,
    to_char(s.sig_create_dt, 'yyyy-mm-dd') AS tanggal_iso,
    s.sig_cashierid,
    s.sig_cashierstation,
    substr(s.sig_transactionno, 9, 5) AS no_trx,
    s.sig_transactionno,
    s.sig_invoice,
    s.sig_kodemember,
    COALESCE(s.sig_total, 0) AS sig_total,
    s.sig_struk::TEXT AS sig_struk,
    obi.obi_nopb,
    to_char(obi.obi_tglpb, 'dd-mm-yyyy') AS tgl_pb_display,
    obi.obi_kdekspedisi,
    obi.obi_tipebayar
FROM tbmaster_struk_igr s
LEFT JOIN LATERAL (
    SELECT
        o.obi_nopb,
        o.obi_tglpb,
        o.obi_tglstruk,
        o.obi_kdekspedisi,
        o.obi_tipebayar
    FROM tbtr_obi_h o
    WHERE COALESCE(s.sig_invoice, '') <> ''
      AND o.obi_nopb LIKE s.sig_invoice || '%'
    ORDER BY o.obi_tglpb DESC NULLS LAST
    LIMIT 1
) obi ON true
WHERE " . implode(' AND ', $conditions) . "
ORDER BY s.sig_create_dt DESC, obi.obi_tglstruk DESC NULLS LAST, s.sig_transactionno DESC
LIMIT 500
";

$result = pg_query_params($conn, $sql, $params);
if (!$result) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal mengambil data struk: ' . pg_last_error($conn)
    ]);
    pg_close($conn);
    exit;
}

$rows = [];
while ($row = pg_fetch_assoc($result)) {
    $row['sig_struk_formatted'] = formatStruk($row['sig_struk']);
    unset($row['sig_struk']);
    $rows[] = $row;
}

$store = [
    'nama' => 'SPI MAJALENGKA',
    'alamat1' => '',
    'alamat2' => '',
    'npwp' => ''
];

$storeRes = @pg_query($conn, "SELECT prs_namacabang, prs_alamat1, prs_alamat2, prs_npwp FROM tbmaster_perusahaan LIMIT 1");
if ($storeRes && $storeRow = pg_fetch_assoc($storeRes)) {
    $store = [
        'nama' => trim($storeRow['prs_namacabang'] ?? 'SPI MAJALENGKA'),
        'alamat1' => trim($storeRow['prs_alamat1'] ?? ''),
        'alamat2' => trim($storeRow['prs_alamat2'] ?? ''),
        'npwp' => trim($storeRow['prs_npwp'] ?? '')
    ];
}

$tipebayarOptions = [];
$tipebayarRes = @pg_query($conn, "
    SELECT DISTINCT TRIM(obi_tipebayar) AS tipebayar
    FROM tbtr_obi_h
    WHERE COALESCE(TRIM(obi_tipebayar), '') <> ''
    ORDER BY tipebayar ASC
");
if ($tipebayarRes) {
    while ($tbRow = pg_fetch_assoc($tipebayarRes)) {
        $tipebayarOptions[] = $tbRow['tipebayar'];
    }
}

pg_close($conn);

echo json_encode([
    'status' => 'success',
    'count' => count($rows),
    'store' => $store,
    'tipebayar_options' => $tipebayarOptions,
    'data' => $rows
]);
