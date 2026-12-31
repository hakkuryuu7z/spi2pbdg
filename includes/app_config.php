<?php
/**
 * Central Application Configuration & First-Time Setup Helper
 * Reads/writes .env (gitignored) and generates connection/index.php dynamically.
 */

if (!function_exists('app_env_path')) {
    function app_env_path(): string
    {
        return dirname(__DIR__) . '/.env';
    }

    function app_connection_path(): string
    {
        return dirname(__DIR__) . '/connection/index.php';
    }

    function app_env_load(bool $force = false): array
    {
        static $cache = null;
        if ($cache !== null && !$force) {
            return $cache;
        }

        $cache = [];
        $file = app_env_path();
        if (!is_file($file) || !is_readable($file)) {
            return $cache;
        }

        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return $cache;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#') {
                continue;
            }
            if (stripos($trimmed, 'export ') === 0) {
                $trimmed = trim(substr($trimmed, 7));
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            $len = strlen($val);
            if ($len >= 2) {
                $q = $val[0];
                if (($q === '"' || $q === "'") && $val[$len - 1] === $q) {
                    $val = substr($val, 1, -1);
                }
            }
            if ($key !== '') {
                $cache[$key] = $val;
            }
        }

        return $cache;
    }

    function app_env_get(string $key, string $default = ''): string
    {
        $env = app_env_load();
        if (array_key_exists($key, $env)) {
            return (string) $env[$key];
        }
        $sys = getenv($key);
        if ($sys !== false && $sys !== '') {
            return (string) $sys;
        }
        return $default;
    }

    function app_env_format_value(string $val): string
    {
        $val = str_replace(["\r", "\n"], '', $val);
        if ($val === '') {
            return '';
        }
        // Always single-quote values containing $, spaces, #, quotes, or special characters
        if (preg_match('/[\s#\$"\'\\\\]/', $val)) {
            return "'" . str_replace("'", "\\'", $val) . "'";
        }
        return $val;
    }

    /**
     * Atomically update or append key=value pairs in root .env without losing existing keys.
     */
    function app_env_save(array $updates): bool
    {
        $path = app_env_path();
        $lines = [];
        if (is_file($path) && is_readable($path)) {
            $raw = @file($path, FILE_IGNORE_NEW_LINES);
            if (is_array($raw)) {
                $lines = $raw;
            }
        }

        $handled = [];
        $newLines = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '' && $trimmed[0] !== '#' && strpos($trimmed, '=') !== false) {
                $pos = strpos($trimmed, '=');
                $k = trim(substr($trimmed, 0, $pos));
                if (array_key_exists($k, $updates)) {
                    $newLines[] = $k . '=' . app_env_format_value((string) $updates[$k]);
                    $handled[$k] = true;
                    continue;
                }
            }
            $newLines[] = $line;
        }

        $toAppend = [];
        foreach ($updates as $k => $v) {
            if (!isset($handled[$k])) {
                $toAppend[] = $k . '=' . app_env_format_value((string) $v);
            }
        }

        if (!empty($toAppend)) {
            if (!empty($newLines) && trim((string) end($newLines)) !== '') {
                $newLines[] = '';
            }
            foreach ($toAppend as $appendLine) {
                $newLines[] = $appendLine;
            }
        }

        $content = implode("\n", $newLines) . "\n";
        $tmpPath = $path . '.tmp.' . getmypid() . '.' . mt_rand(1000, 9999);
        $fp = @fopen($tmpPath, 'wb');
        if (!$fp) {
            return false;
        }
        @flock($fp, LOCK_EX);
        $ok = fwrite($fp, $content) !== false;
        fflush($fp);
        @flock($fp, LOCK_UN);
        fclose($fp);

        if (!$ok) {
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

        app_env_load(true);
        return true;
    }

    /**
     * Returns true when initial setup has completed:
     * connection/index.php exists AND admin credentials are configured in .env.
     */
    function app_is_setup_complete(): bool
    {
        if (!is_file(app_connection_path())) {
            return false;
        }
        $user = trim(app_env_get('WHITELIST_ADMIN_USER', ''));
        $hash = trim(app_env_get('WHITELIST_ADMIN_PASS_HASH', ''));
        $plain = app_env_get('WHITELIST_ADMIN_PASS', '');
        return $user !== '' && ($hash !== '' || $plain !== '');
    }

    function app_root_url(string $targetPage): string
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

    function app_require_setup_or_redirect(bool $jsonResponse = false): void
    {
        if (app_is_setup_complete()) {
            return;
        }

        $currentScript = strtolower(basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
        if ($currentScript === 'setup.php' || $currentScript === 'api_setup.php') {
            return;
        }

        if ($jsonResponse) {
            if (!headers_sent()) {
                http_response_code(503);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'success' => false,
                'setup_required' => true,
                'message' => 'Aplikasi belum dikonfigurasi. Silakan selesaikan First-Time Setup di setup.php.',
                'setup_url' => app_root_url('setup.php'),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit();
        }

        if (!headers_sent()) {
            header('Location: ' . app_root_url('setup.php'), true, 302);
        }
        exit();
    }

    /**
     * Parse existing connection/index.php variables without executing pg_connect.
     */
    function app_parse_connection_file(): array
    {
        $res = ['host' => '', 'port' => '5432', 'dbname' => '', 'user' => '', 'pass' => ''];
        $path = app_connection_path();
        if (!is_file($path) || !is_readable($path)) {
            return $res;
        }
        $src = @file_get_contents($path);
        if (!is_string($src) || $src === '') {
            return $res;
        }
        $map = [
            'host'   => 'host',
            'port'   => 'port',
            'dbname' => 'dbname',
            'dbuser' => 'user',
            'dbpass' => 'pass',
        ];
        foreach ($map as $phpVar => $outKey) {
            if (preg_match('/\$' . $phpVar . '\s*=\s*([\'"])((?:\\\\.|(?!\1).)*)\1\s*;/', $src, $m)) {
                $res[$outKey] = stripslashes($m[2]);
            }
        }
        return $res;
    }

    /**
     * Get DB config for 'prod' or 'simulasi' from .env (with fallback to connection/index.php for prod).
     */
    function app_get_db_config(string $mode = 'prod'): array
    {
        $mode = strtolower(trim($mode)) === 'simulasi' ? 'simulasi' : 'prod';

        if ($mode === 'simulasi') {
            return [
                'mode'   => 'simulasi',
                'label'  => 'SIMULASI',
                'host'   => app_env_get('DB_SIM_HOST', ''),
                'port'   => app_env_get('DB_SIM_PORT', '5432') ?: '5432',
                'dbname' => app_env_get('DB_SIM_NAME', ''),
                'user'   => app_env_get('DB_SIM_USER', ''),
                'pass'   => app_env_get('DB_SIM_PASS', ''),
            ];
        }

        $fallback = app_parse_connection_file();
        return [
            'mode'   => 'prod',
            'label'  => 'PROD',
            'host'   => app_env_get('DB_PROD_HOST', $fallback['host']),
            'port'   => app_env_get('DB_PROD_PORT', $fallback['port'] ?: '5432') ?: '5432',
            'dbname' => app_env_get('DB_PROD_NAME', $fallback['dbname']),
            'user'   => app_env_get('DB_PROD_USER', $fallback['user']),
            'pass'   => app_env_get('DB_PROD_PASS', $fallback['pass']),
        ];
    }

    /**
     * Generate connection/index.php atomically so all existing modules work without edits.
     */
    function app_generate_connection_file(array $db): bool
    {
        $path = app_connection_path();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $host   = (string) ($db['host'] ?? '');
        $port   = (string) ($db['port'] ?? '5432');
        $dbname = (string) ($db['dbname'] ?? '');
        $user   = (string) ($db['user'] ?? '');
        $pass   = (string) ($db['pass'] ?? '');

        $php = "<?php\n"
            . "// Auto-generated by First-Time Setup Wizard (setup.php)\n"
            . "// File ini di-ignore oleh Git agar aman untuk deployment multi-cabang.\n\n"
            . '$host = ' . var_export($host, true) . ";\n"
            . '$port = ' . var_export($port !== '' ? $port : '5432', true) . ";\n"
            . '$dbname = ' . var_export($dbname, true) . ";\n"
            . '$dbuser = ' . var_export($user, true) . ";\n"
            . '$dbpass = ' . var_export($pass, true) . ";\n\n"
            . '$conn_string = "host={$host} port={$port} dbname={$dbname} user={$dbuser} password={$dbpass}";' . "\n"
            . '$conn = @pg_connect($conn_string);' . "\n\n"
            . "if (!\$conn) {\n"
            . "    echo \"Failed to connect to PostgreSQL.\\n\";\n"
            . "    exit;\n"
            . "}\n\n"
            . "@pg_query(\$conn, \"SET statement_timeout = '15s'\");\n";

        $tmpPath = $path . '.tmp.' . getmypid() . '.' . mt_rand(1000, 9999);
        $fp = @fopen($tmpPath, 'wb');
        if (!$fp) {
            return false;
        }
        @flock($fp, LOCK_EX);
        $ok = fwrite($fp, $php) !== false;
        fflush($fp);
        @flock($fp, LOCK_UN);
        fclose($fp);

        if (!$ok) {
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

        return true;
    }

    /**
     * Normalize Indonesian WhatsApp number for wa.me links (08... -> 628...).
     */
    function app_normalize_wa_number(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw);
        if (!is_string($digits) || $digits === '') {
            return '';
        }
        if (strpos($digits, '0') === 0) {
            return '62' . substr($digits, 1);
        }
        return $digits;
    }
}
