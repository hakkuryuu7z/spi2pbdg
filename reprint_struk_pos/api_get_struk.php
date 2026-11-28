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

$params = [$tanggalMulai, $tanggalSelesai];
$conditions = ["sig_transactiondate BETWEEN $1 AND $2"];

if ($idkasir !== '') {
    $params[] = '%' . $idkasir . '%';
    $conditions[] = 'COALESCE(sig_cashierid, \'\') ILIKE $' . count($params);
}

if ($kasa !== '') {
    $params[] = '%' . $kasa . '%';
    $conditions[] = 'COALESCE(sig_cashierstation, \'\') ILIKE $' . count($params);
}

if ($struk !== '') {
    $params[] = '%' . $struk . '%';
    $conditions[] = 'COALESCE(sig_transactionno, \'\') ILIKE $' . count($params);
}

if ($notrans !== '') {
    $params[] = '%' . $notrans . '%';
    $idx = count($params);
    $conditions[] = "(COALESCE(sig_invoice, '') ILIKE \${$idx} OR COALESCE(sig_struk, '') ILIKE \${$idx})";
}

if ($kodemember !== '') {
    $params[] = '%' . $kodemember . '%';
    $conditions[] = 'COALESCE(sig_kodemember, \'\') ILIKE $' . count($params);
}

$sql = "
SELECT
    to_char(sig_transactiondate, 'dd-mm-yyyy') AS tanggal_display,
    to_char(sig_transactiondate, 'yyyy-mm-dd') AS tanggal_iso,
    sig_cashierid,
    sig_cashierstation,
    substr(sig_transactionno, 9, 5) AS no_trx,
    sig_transactionno,
    sig_invoice,
    sig_kodemember,
    COALESCE(sig_total, 0) AS sig_total,
    sig_struk::TEXT AS sig_struk
FROM tbmaster_struk_igr
WHERE " . implode(' AND ', $conditions) . "
ORDER BY sig_transactiondate DESC, sig_transactionno DESC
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

pg_close($conn);

echo json_encode([
    'status' => 'success',
    'count' => count($rows),
    'store' => $store,
    'data' => $rows
]);
