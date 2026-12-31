<?php
/**
 * Central IP Whitelist Helper & Gatekeeper
 * Single source of truth: config/whitelist.json
 */
require_once __DIR__ . '/app_config.php';

if (!function_exists('whitelist_storage_path')) {
    function whitelist_storage_path(): string
    {
        return dirname(__DIR__) . '/config/whitelist.json';
    }

    function whitelist_normalize_ip(string $ip): string
    {
        $ip = trim($ip);
        if (stripos($ip, '::ffff:') === 0) {
            $mapped = substr($ip, 7);
            if (filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                return $mapped;
            }
        }
        return $ip;
    }

    function whitelist_validate_ip(string $ip): bool
    {
        $ip = whitelist_normalize_ip($ip);
        return $ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    function whitelist_get_client_ip(): string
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
                $candidate = whitelist_normalize_ip($parts[0]);
                if ($candidate !== '') {
                    return $candidate;
                }
            }
        }

        return 'UNKNOWN';
    }

    function whitelist_default_data(): array
    {
        $now = date('c');
        return [
            'updated_at' => $now,
            'updated_by_ip' => 'fallback',
            'entries' => [
                [
                    'ip' => '127.0.0.1',
                    'label' => 'Localhost Server (IPv4)',
                    'edp' => true,
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'ip' => '::1',
                    'label' => 'Localhost Server (IPv6)',
                    'edp' => true,
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
        ];
    }

    function whitelist_load(bool $forceReload = false): array
    {
        static $cache = null;
        if ($cache !== null && !$forceReload) {
            return $cache;
        }

        $path = whitelist_storage_path();
        if (!is_file($path) || !is_readable($path)) {
            $cache = whitelist_default_data();
            return $cache;
        }

        $fp = @fopen($path, 'rb');
        if (!$fp) {
            $cache = whitelist_default_data();
            return $cache;
        }

        @flock($fp, LOCK_SH);
        $raw = stream_get_contents($fp);
        @flock($fp, LOCK_UN);
        @fclose($fp);

        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded) || !isset($decoded['entries']) || !is_array($decoded['entries'])) {
            $cache = whitelist_default_data();
            return $cache;
        }

        $seen = [];
        $cleanEntries = [];
        foreach ($decoded['entries'] as $row) {
            if (!is_array($row) || empty($row['ip'])) {
                continue;
            }
            $ip = whitelist_normalize_ip((string) $row['ip']);
            if ($ip === '' || isset($seen[$ip])) {
                continue;
            }
            $seen[$ip] = true;
            $cleanEntries[] = [
                'ip' => $ip,
                'label' => trim((string) ($row['label'] ?? '')),
                'edp' => !empty($row['edp']),
                'active' => array_key_exists('active', $row) ? (bool) $row['active'] : true,
                'created_at' => (string) ($row['created_at'] ?? ($decoded['updated_at'] ?? date('c'))),
                'updated_at' => (string) ($row['updated_at'] ?? ($decoded['updated_at'] ?? date('c'))),
            ];
        }

        $cache = [
            'updated_at' => (string) ($decoded['updated_at'] ?? date('c')),
            'updated_by_ip' => (string) ($decoded['updated_by_ip'] ?? ''),
            'entries' => $cleanEntries,
        ];

        return $cache;
    }

    function whitelist_save(array $entries, string $actorIp = ''): bool
    {
        $path = whitelist_storage_path();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $now = date('c');
        $seen = [];
        $cleanEntries = [];
        foreach ($entries as $row) {
            if (!is_array($row) || empty($row['ip'])) {
                continue;
            }
            $ip = whitelist_normalize_ip((string) $row['ip']);
            if (!whitelist_validate_ip($ip) || isset($seen[$ip])) {
                continue;
            }
            $seen[$ip] = true;
            $cleanEntries[] = [
                'ip' => $ip,
                'label' => trim((string) ($row['label'] ?? '')),
                'edp' => !empty($row['edp']),
                'active' => array_key_exists('active', $row) ? (bool) $row['active'] : true,
                'created_at' => (string) ($row['created_at'] ?? $now),
                'updated_at' => (string) ($row['updated_at'] ?? $now),
            ];
        }

        $payload = [
            'updated_at' => $now,
            'updated_by_ip' => $actorIp !== '' ? $actorIp : whitelist_get_client_ip(),
            'entries' => $cleanEntries,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        if ($json === false) {
            return false;
        }

        $tmpPath = $path . '.tmp.' . getmypid() . '.' . mt_rand(1000, 9999);
        $fp = @fopen($tmpPath, 'wb');
        if (!$fp) {
            return false;
        }

        @flock($fp, LOCK_EX);
        $written = fwrite($fp, $json);
        fflush($fp);
        @flock($fp, LOCK_UN);
        fclose($fp);

        if ($written === false) {
            @unlink($tmpPath);
            return false;
        }

        if (!@rename($tmpPath, $path)) {
            if (!@copy($tmpPath, $path)) {
                @unlink($tmpPath);
                return false;
            }
            @unlink($tmpPath);
        }

        // Refresh static cache in this request
        whitelist_load(true);
        return true;
    }

    function whitelist_find_entry(string $ip, bool $forceReload = false): ?array
    {
        $target = whitelist_normalize_ip($ip);
        if ($target === '') {
            return null;
        }

        $data = whitelist_load($forceReload);
        foreach ($data['entries'] as $entry) {
            if ($entry['ip'] === $target) {
                return $entry;
            }
        }
        return null;
    }

    /**
     * Check whether an IP is allowed for the given scope.
     * - 'general': entry exists and active === true
     * - 'edp':     entry exists and active === true and edp === true
     */
    function whitelist_is_ip_allowed(string $ip, string $scope = 'general'): bool
    {
        $entry = whitelist_find_entry($ip);
        if ($entry === null || !$entry['active']) {
            return false;
        }

        if ($scope === 'edp') {
            return !empty($entry['edp']);
        }

        return true;
    }

    /**
     * Compute a safe redirect URL to a root-level page (e.g. akses_halaman.php)
     * even when called from a subdirectory.
     */
    function whitelist_root_url(string $targetPage): string
    {
        $rootDir = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
        if ($docRoot !== '' && stripos($rootDir, $docRoot) === 0) {
            $base = '/' . trim(substr($rootDir, strlen($docRoot)), '/');
            $prefix = ($base === '/') ? '' : $base;
            return $prefix . '/' . ltrim($targetPage, '/');
        }
        return ltrim($targetPage, '/');
    }

    /**
     * Unified gatekeeper for pages and JSON APIs.
     */
    function whitelist_guard(string $scope = 'general', bool $allowLoggedInRole = true, bool $jsonResponse = false): void
    {
        app_require_setup_or_redirect($jsonResponse);

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $visitorIp = whitelist_get_client_ip();
        $role = strtolower(trim((string) ($_SESSION['role'] ?? '')));
        $isLoggedIn = $role !== '';

        if ($scope === 'edp') {
            $isRestrictedRole = in_array($role, ['checker', 'mr'], true);
            $isAllowed = !$isRestrictedRole && whitelist_is_ip_allowed($visitorIp, 'edp');
        } else {
            $isIpAllowed = whitelist_is_ip_allowed($visitorIp, 'general');
            $isAllowed = $isIpAllowed || ($allowLoggedInRole && $isLoggedIn);
        }

        if ($isAllowed) {
            return;
        }

        if ($jsonResponse) {
            if (!headers_sent()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'success' => false,
                'message' => $scope === 'edp'
                    ? 'Akses ditolak. Fitur ini khusus IP Whitelist OPR EDP.'
                    : 'Akses ditolak. IP Anda belum terdaftar di whitelist.',
                'ip' => $visitorIp,
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (!headers_sent()) {
            header('Location: ' . whitelist_root_url('akses_halaman.php'), true, 302);
        }
        exit();
    }

    /**
     * Muat variabel dari file .env root (delegasi ke includes/app_config.php).
     */
    function whitelist_load_env(): array
    {
        return app_env_load();
    }

    /**
     * Verifikasi kredensial admin khusus halaman Pengaturan Whitelist.
     * Kredensial dibaca sepenuhnya dari .env (WHITELIST_ADMIN_USER & WHITELIST_ADMIN_PASS_HASH / WHITELIST_ADMIN_PASS).
     */
    function whitelist_admin_verify(string $username, string $password): bool
    {
        $env = whitelist_load_env();
        $expectedUser = trim((string) ($env['WHITELIST_ADMIN_USER'] ?? getenv('WHITELIST_ADMIN_USER') ?: ''));
        $passwordHash = trim((string) ($env['WHITELIST_ADMIN_PASS_HASH'] ?? getenv('WHITELIST_ADMIN_PASS_HASH') ?: ''));
        $plainPass = (string) ($env['WHITELIST_ADMIN_PASS'] ?? getenv('WHITELIST_ADMIN_PASS') ?: '');

        if ($expectedUser === '' || ($passwordHash === '' && $plainPass === '')) {
            return false;
        }
        if (strcasecmp(trim($username), $expectedUser) !== 0) {
            return false;
        }
        if ($passwordHash !== '') {
            return password_verify($password, $passwordHash);
        }
        return hash_equals($plainPass, $password);
    }

    function whitelist_is_admin_authenticated(): bool
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        return !empty($_SESSION['whitelist_admin_auth']) && $_SESSION['whitelist_admin_auth'] === true;
    }

    function whitelist_admin_login(string $username = 'EDP'): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
            $_SESSION['whitelist_admin_auth'] = true;
            $_SESSION['whitelist_admin_user'] = strtoupper(trim($username));
            $_SESSION['whitelist_admin_at'] = time();
        }
    }

    function whitelist_admin_logout(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        unset(
            $_SESSION['whitelist_admin_auth'],
            $_SESSION['whitelist_admin_user'],
            $_SESSION['whitelist_admin_at']
        );
    }

    function whitelist_require_admin_auth(bool $jsonResponse = false): void
    {
        if (whitelist_is_admin_authenticated()) {
            return;
        }
        if ($jsonResponse) {
            if (!headers_sent()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'success' => false,
                'message' => 'Sesi admin whitelist belum login. Silakan login terlebih dahulu.',
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
        if (!headers_sent()) {
            header('Location: ' . whitelist_root_url('pengaturan_whitelist.php'), true, 302);
        }
        exit();
    }
}
