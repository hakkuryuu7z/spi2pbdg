<?php
/**
 * Helper adapter untuk modul Monitoring Misi SPI di proyek spi2pbdg.
 * Menyediakan:
 *  - Loader .env sederhana ke $_ENV
 *  - Koneksi PDO PostgreSQL (koneksi_remote_member_pdo) & konstanta KODEIGR_CABANG
 *  - Query MR (mrSqlNama) dari tbmaster_customer
 *  - Session & guard admin (ecMulaiSesi, ecWajibAdmin, ecKeluar)
 */

if (!defined('KODEIGR_CABANG')) {
    define('KODEIGR_CABANG', '2P');
}

/**
 * Muat variabel dari file .env ke $_ENV (tanpa menimpa nilai yang sudah ada).
 */
function misiMuatEnv(?string $path = null): void
{
    static $sudah = false;
    if ($sudah && $path === null) {
        return;
    }
    $sudah = true;

    $kandidat = $path !== null
        ? [$path]
        : [dirname(__DIR__) . '/.env', __DIR__ . '/.env'];

    foreach ($kandidat as $file) {
        if (!is_file($file) || !is_readable($file)) {
            continue;
        }
        $baris = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($baris)) {
            continue;
        }
        foreach ($baris as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (stripos($line, 'export ') === 0) {
                $line = trim(substr($line, 7));
            }
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($line, 0, $pos));
            $val = trim(substr($line, $pos + 1));
            if ($key === '') {
                continue;
            }
            $len = strlen($val);
            if ($len >= 2) {
                $q = $val[0];
                if (($q === '"' || $q === "'") && $val[$len - 1] === $q) {
                    $val = substr($val, 1, -1);
                } else {
                    $hashPos = strpos($val, ' #');
                    if ($hashPos !== false) {
                        $val = rtrim(substr($val, 0, $hashPos));
                    }
                }
            }
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
            }
            if (getenv($key) === false) {
                @putenv($key . '=' . $val);
            }
        }
    }
}

/**
 * Mulai PHP session bila belum aktif.
 */
function ecMulaiSesi(bool $readAndClose = false): void
{
    if (session_status() === PHP_SESSION_NONE) {
        if ($readAndClose) {
            session_start(['read_and_close' => true]);
        } else {
            session_start();
        }
    }
}

/**
 * Keluar dengan response JSON dan HTTP status code.
 */
function ecKeluar(array $data, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

/**
 * Ambil IP pengunjung (konsisten dengan api_akses_all.php).
 */
function misiGetClientIp(): string
{
    $headers = [
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR',
    ];
    foreach ($headers as $key) {
        if (!empty($_SERVER[$key])) {
            $parts = explode(',', (string) $_SERVER[$key]);
            return trim($parts[0]);
        }
    }
    return 'UNKNOWN';
}

/**
 * Daftar IP whitelist dari api_akses_all.php.
 */
function misiIpDiizinkan(string $ip): bool
{
    $allowedIps = [
        '172.26.15.1',
        '172.26.15.2',
        '172.26.3.3',
        '172.26.11.6',
        '172.26.11.11',
        '172.26.11.12',
        '100.95.22.11',
        '172.26.15.3',
        '172.26.15.4',
        '172.26.15.5',
        '172.26.15.6',
        '192.168.152.2',
        '172.26.15.19',
        '192.168.173.30',
        '100.90.67.47',
        '192.168.164.12',
        '100.106.176.100',
        '192.168.195.70',
        '172.26.24.21',
        '172.26.19.20',
        '100.79.188.34',
        '172.26.6.21',
        '100.91.197.89',
        '172.26.34.7',
    ];
    return in_array($ip, $allowedIps, true);
}

/**
 * Validasi akses admin (kompatibel dengan sistem IP whitelist / role spi2pbdg dan is_logged_in).
 * Juga melepas kunci session agar request paralel tidak saling menunggu.
 */
function ecWajibAdmin($conn = null, bool $jsonResponse = true): void
{
    ecMulaiSesi();

    $role = strtolower(trim((string) ($_SESSION['role'] ?? '')));
    $isLoggedIn = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
    $hasNonRestrictedRole = $role !== '' && !in_array($role, ['checker', 'mr'], true);
    $ipAllowed = misiIpDiizinkan(misiGetClientIp());

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    if (in_array($role, ['checker', 'mr'], true)) {
        if ($jsonResponse) {
            ecKeluar(['success' => false, 'message' => 'Akses ditolak. Fitur ini khusus Admin.'], 403);
        }
        http_response_code(403);
        exit('Akses ditolak.');
    }

    if (!$isLoggedIn && !$hasNonRestrictedRole && !$ipAllowed) {
        if ($jsonResponse) {
            ecKeluar(['success' => false, 'message' => 'Sesi tidak valid atau IP tidak diizinkan.'], 401);
        }
        http_response_code(401);
        exit('Sesi tidak valid.');
    }
}

/**
 * Koneksi PDO PostgreSQL menggunakan konfigurasi dari connection/index.php.
 */
function koneksi_remote_member_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = null;
    $port = null;
    $dbname = null;
    $dbuser = null;
    $dbpass = null;
    require dirname(__DIR__) . '/connection/index.php';

    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbname);
    $pdo = new PDO($dsn, $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

/**
 * Ekspresi SQL untuk mengambil nama/kode MR dari tbmaster_customer.
 */
function mrSqlNama(string $alias = ''): string
{
    $p = $alias !== '' ? rtrim($alias, '.') . '.' : '';
    return "COALESCE(NULLIF(TRIM({$p}cus_pic_member), ''), NULLIF(TRIM({$p}cus_nosalesman), ''))";
}
