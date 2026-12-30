<?php
declare(strict_types=1);

/**
 * KONFIGURASI MODUL TELEMARKETING MEMBER SPI — GUDANGMR (CABANG 2H)
 * Menggunakan koneksi PostgreSQL existing dari config_shared/config.php (READ-ONLY)
 * serta storage operasional terpisah (SQLite PDO / optional writable PostgreSQL).
 */

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

require_once dirname(__DIR__, 2) . '/config_shared/config.php';

define('TM_BRANCH_CODE', '2H');
define('TM_STORAGE_DIR', dirname(__DIR__) . '/storage');
define('TM_CACHE_DIR', TM_STORAGE_DIR . '/cache');
define('TM_SQLITE_FILE', TM_STORAGE_DIR . '/telemarketing.sqlite');

// Pastikan folder storage & cache tersedia
foreach ([TM_STORAGE_DIR, TM_CACHE_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Proteksi folder storage dari akses HTTP langsung
$htaccessPath = TM_STORAGE_DIR . '/.htaccess';
if (!file_exists($htaccessPath)) {
    @file_put_contents($htaccessPath, "Deny from all\n");
}

/**
 * Daftar status kontak standar operasional Telemarketing SPI
 */
function tmContactStatuses(): array {
    return [
        'berhasil_dihubungi'     => ['label' => 'Berhasil Dihubungi', 'group' => 'reached', 'badge' => 'success'],
        'berminat_belanja'       => ['label' => 'Berminat Belanja', 'group' => 'reached', 'badge' => 'primary'],
        'sudah_order'            => ['label' => 'Sudah Order', 'group' => 'reached', 'badge' => 'emerald'],
        'minta_hubungi_kembali'  => ['label' => 'Meminta Dihubungi Kembali', 'group' => 'reached', 'badge' => 'info'],
        'keluhan'                => ['label' => 'Keluhan / Kendala', 'group' => 'reached', 'badge' => 'danger'],
        'tidak_berminat'         => ['label' => 'Tidak Berminat', 'group' => 'reached', 'badge' => 'secondary'],
        'tidak_diangkat'         => ['label' => 'Tidak Diangkat', 'group' => 'unreached', 'badge' => 'warning'],
        'nomor_tidak_aktif'      => ['label' => 'Nomor Tidak Aktif / Salah', 'group' => 'unreached', 'badge' => 'dark'],
        'lainnya'                => ['label' => 'Lainnya', 'group' => 'reached', 'badge' => 'secondary'],
    ];
}

function tmComplaintStatuses(): array {
    return [
        'baru'             => ['label' => 'Baru', 'badge' => 'danger'],
        'dalam_proses'     => ['label' => 'Dalam Proses', 'badge' => 'primary'],
        'menunggu_bagian'  => ['label' => 'Menunggu Bagian Terkait', 'badge' => 'warning'],
        'selesai'          => ['label' => 'Selesai', 'badge' => 'success'],
        'ditutup'          => ['label' => 'Ditutup', 'badge' => 'secondary'],
    ];
}

function tmComplaintCategories(): array {
    return [
        'Ketersediaan Stok / Barang Kosong',
        'Harga / Promo / Cashback',
        'Pengiriman / Jadwal COD / Ongkir',
        'Kualitas / Barang Rusak / Retur',
        'Pembayaran / Limit / Struk',
        'Aplikasi Klik Indogrosir / PB Online',
        'Pelayanan Gudang / Kasir / ADT',
        'Lainnya',
    ];
}

function tmRelatedDepts(): array {
    return [
        'Member Relation (MR)',
        'Gudang / Logistik / Picking',
        'Pengiriman / Ekspedisi COD',
        'Merchandising (MD) / Promo',
        'Kasir / Finance / Admin',
        'EDP / IT Support',
        'Store Manager / Spv SPI',
    ];
}

/**
 * Ambil identitas petugas aktif dari session existing GudangMR atau fallback aman
 */
function tmCurrentAgent(): string {
    $candidates = [
        $_SESSION['tm_agent_name'] ?? null,
        $_SESSION['username'] ?? null,
        $_SESSION['nama_user'] ?? null,
        $_SESSION['user'] ?? null,
        $_SESSION['userid'] ?? null,
    ];
    foreach ($candidates as $c) {
        if (is_string($c) && trim($c) !== '') {
            return trim($c);
        }
    }
    return 'Telemarketing SPI';
}

/**
 * Resolve rentang tanggal dari filter periode (today, week, month, custom)
 */
function tmResolvePeriod(string $preset, ?string $start = null, ?string $end = null): array {
    $today = date('Y-m-d');
    $preset = strtolower(trim($preset));

    if ($preset === 'today') {
        $d1 = $today;
        $d2 = $today;
        $label = 'Hari Ini (' . date('d M Y') . ')';
    } elseif ($preset === 'week') {
        $d1 = date('Y-m-d', strtotime('monday this week'));
        if ($d1 > $today) {
            $d1 = date('Y-m-d', strtotime('-6 days'));
        }
        $d2 = $today;
        $label = 'Minggu Ini (' . date('d M', strtotime($d1)) . ' - ' . date('d M Y', strtotime($d2)) . ')';
    } elseif ($preset === 'custom' && $start && $end && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
        $d1 = $start <= $end ? $start : $end;
        $d2 = $start <= $end ? $end : $start;
        // Batasi maksimal rentang 180 hari untuk menjaga performa database besar
        $diffDays = (int)((strtotime($d2) - strtotime($d1)) / 86400);
        if ($diffDays > 180) {
            $d1 = date('Y-m-d', strtotime($d2 . ' -180 days'));
        }
        $label = 'Custom (' . date('d M Y', strtotime($d1)) . ' - ' . date('d M Y', strtotime($d2)) . ')';
    } else {
        $preset = 'month';
        $d1 = date('Y-m-01');
        $d2 = $today;
        $label = 'Bulan Ini (' . date('d M', strtotime($d1)) . ' - ' . date('d M Y', strtotime($d2)) . ')';
    }

    $days = max(1, (int)((strtotime($d2) - strtotime($d1)) / 86400) + 1);
    $prevEnd = date('Y-m-d', strtotime($d1 . ' -1 day'));
    $prevStart = date('Y-m-d', strtotime($prevEnd . ' -' . ($days - 1) . ' days'));

    return [
        'preset'     => $preset,
        'start'      => $d1,
        'end'        => $d2,
        'days'       => $days,
        'prev_start' => $prevStart,
        'prev_end'   => $prevEnd,
        'label'      => $label,
    ];
}

/**
 * Normalisasi nomor telepon Indonesia untuk link WhatsApp (wa.me)
 */
function tmFormatWaNumber(?string $phone): string {
    $digits = preg_replace('/[^0-9]/', '', (string)$phone);
    if ($digits === '' || $digits === '0') return '';
    if (str_starts_with($digits, '0')) {
        return '62' . substr($digits, 1);
    }
    if (str_starts_with($digits, '8')) {
        return '62' . $digits;
    }
    return $digits;
}

/**
 * File cache ringan untuk agregasi berat PostgreSQL (TTL default 90 detik)
 */
function tmCacheGet(string $key, int $ttl = 90) {
    $file = TM_CACHE_DIR . '/' . md5($key) . '.json';
    if (!file_exists($file)) return null;
    if ((time() - filemtime($file)) > $ttl) return null;
    $raw = @file_get_contents($file);
    if ($raw === false) return null;
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function tmCacheSet(string $key, array $data): void {
    $file = TM_CACHE_DIR . '/' . md5($key) . '.json';
    @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function tmJsonResponse(array $payload, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
