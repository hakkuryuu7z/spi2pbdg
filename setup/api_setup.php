<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}
require_once __DIR__ . '/../includes/app_config.php';
require_once __DIR__ . '/../includes/whitelist_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function setup_json(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

$isSetupComplete = app_is_setup_complete();
if ($isSetupComplete) {
    whitelist_require_admin_auth(true);
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method !== 'POST') {
    setup_json(['success' => false, 'message' => 'Method tidak diizinkan. Gunakan POST.'], 405);
}

$raw = file_get_contents('php://input');
$input = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
if (!is_array($input)) {
    $input = $_POST;
}

$action = strtolower(trim((string) ($input['action'] ?? '')));

function setup_test_pg(string $host, string $port, string $dbname, string $user, string $pass, bool $readBranch = false): array
{
    if (!function_exists('pg_connect')) {
        return ['ok' => false, 'message' => 'Ekstensi PHP pgsql (pg_connect) tidak aktif di server ini.'];
    }
    if ($host === '' || $dbname === '' || $user === '') {
        return ['ok' => false, 'message' => 'Host, Nama Database, dan Username wajib diisi.'];
    }

    $portClean = $port !== '' ? $port : '5432';
    $esc = static function (string $v): string {
        return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $v) . "'";
    };
    $connStr = sprintf(
        'host=%s port=%s dbname=%s user=%s password=%s connect_timeout=5',
        $esc($host),
        $esc($portClean),
        $esc($dbname),
        $esc($user),
        $esc($pass)
    );

    $errMsg = '';
    set_error_handler(static function ($severity, $message) use (&$errMsg): bool {
        $errMsg = $message;
        return true;
    });
    $conn = pg_connect($connStr, PGSQL_CONNECT_FORCE_NEW);
    restore_error_handler();

    if (!$conn) {
        $detail = $errMsg !== '' ? ' (' . trim(preg_replace('/^pg_connect\(\):\s*/i', '', $errMsg)) . ')' : '';
        return ['ok' => false, 'message' => 'Gagal terhubung ke PostgreSQL' . $detail];
    }

    $branch = null;
    if ($readBranch) {
        $res = @pg_query($conn, "SELECT prs_kodeigr, prs_singkatancabang, prs_namacabang FROM tbmaster_perusahaan LIMIT 1");
        if ($res) {
            $row = @pg_fetch_assoc($res);
            if ($row) {
                $branch = [
                    'kodeigr'   => trim((string) ($row['prs_kodeigr'] ?? '')),
                    'singkatan' => trim((string) ($row['prs_singkatancabang'] ?? '')),
                    'nama'      => trim((string) ($row['prs_namacabang'] ?? '')),
                ];
            }
            @pg_free_result($res);
        }
    }

    @pg_close($conn);
    return ['ok' => true, 'branch' => $branch];
}

if ($action === 'test_db') {
    $mode = strtolower(trim((string) ($input['mode'] ?? 'prod'))) === 'simulasi' ? 'simulasi' : 'prod';
    $host = trim((string) ($input['host'] ?? ''));
    $port = trim((string) ($input['port'] ?? '5432')) ?: '5432';
    $dbname = trim((string) ($input['dbname'] ?? ''));
    $user = trim((string) ($input['user'] ?? ''));
    $pass = (string) ($input['pass'] ?? '');

    // Saat mode edit (sudah setup), jika password dikosongkan gunakan password yang tersimpan
    if ($isSetupComplete && $pass === '') {
        $existing = app_get_db_config($mode);
        $pass = $existing['pass'];
    }

    $result = setup_test_pg($host, $port, $dbname, $user, $pass, $mode === 'prod');
    if (!$result['ok']) {
        setup_json(['success' => false, 'message' => $result['message']], 400);
    }

    setup_json([
        'success' => true,
        'message' => 'Koneksi PostgreSQL ' . strtoupper($mode) . ' berhasil!',
        'branch'  => $result['branch'],
    ]);
}

if ($action === 'save') {
    $existingProd = app_get_db_config('prod');
    $existingSim  = app_get_db_config('simulasi');

    $prodHost = trim((string) ($input['prod_host'] ?? ''));
    $prodPort = trim((string) ($input['prod_port'] ?? '5432')) ?: '5432';
    $prodName = trim((string) ($input['prod_name'] ?? ''));
    $prodUser = trim((string) ($input['prod_user'] ?? ''));
    $prodPass = (string) ($input['prod_pass'] ?? '');
    if ($isSetupComplete && $prodPass === '') {
        $prodPass = $existingProd['pass'];
    }

    if ($prodHost === '' || $prodName === '' || $prodUser === '') {
        setup_json(['success' => false, 'message' => 'Host, Nama Database, dan Username DB PROD wajib diisi.'], 422);
    }

    // Validasi koneksi DB PROD sebelum menulis file
    $skipTest = !empty($input['skip_db_test']);
    $branchDetected = null;
    if (!$skipTest) {
        $test = setup_test_pg($prodHost, $prodPort, $prodName, $prodUser, $prodPass, true);
        if (!$test['ok']) {
            setup_json(['success' => false, 'message' => 'Koneksi DB PROD gagal: ' . $test['message']], 400);
        }
        $branchDetected = $test['branch'];
    }

    // Simulasi DB (opsional)
    $simHost = trim((string) ($input['sim_host'] ?? ''));
    $simPort = trim((string) ($input['sim_port'] ?? '5432')) ?: '5432';
    $simName = trim((string) ($input['sim_name'] ?? ''));
    $simUser = trim((string) ($input['sim_user'] ?? ''));
    $simPass = (string) ($input['sim_pass'] ?? '');
    if ($isSetupComplete && $simHost !== '' && $simPass === '') {
        $simPass = $existingSim['pass'];
    }

    // WA EDP & CMS opsional
    $waNumber = app_normalize_wa_number(trim((string) ($input['edp_wa_number'] ?? '')));
    $cmsUrl   = trim((string) ($input['cms_login_url'] ?? ''));
    $cmsUser  = trim((string) ($input['cms_user'] ?? ''));
    $cmsPass  = (string) ($input['cms_pass'] ?? '');

    // Admin EDP credentials
    $adminUser = trim((string) ($input['admin_user'] ?? ''));
    $adminPass = (string) ($input['admin_pass'] ?? '');
    if ($adminUser === '') {
        setup_json(['success' => false, 'message' => 'Username Admin EDP wajib diisi.'], 422);
    }
    if (!$isSetupComplete && strlen($adminPass) < 4) {
        setup_json(['success' => false, 'message' => 'Password Admin EDP wajib diisi minimal 4 karakter.'], 422);
    }
    if ($isSetupComplete && $adminPass !== '' && strlen($adminPass) < 4) {
        setup_json(['success' => false, 'message' => 'Password baru Admin EDP minimal 4 karakter.'], 422);
    }

    // 1. Generate connection/index.php
    $connOk = app_generate_connection_file([
        'host'   => $prodHost,
        'port'   => $prodPort,
        'dbname' => $prodName,
        'user'   => $prodUser,
        'pass'   => $prodPass,
    ]);
    if (!$connOk) {
        setup_json(['success' => false, 'message' => 'Gagal menulis connection/index.php. Periksa izin tulis folder project.'], 500);
    }

    // 2. Update .env atomically
    $envUpdates = [
        'DB_PROD_HOST'         => $prodHost,
        'DB_PROD_PORT'         => $prodPort,
        'DB_PROD_NAME'         => $prodName,
        'DB_PROD_USER'         => $prodUser,
        'DB_PROD_PASS'         => $prodPass,
        'DB_SIM_HOST'          => $simHost,
        'DB_SIM_PORT'          => $simPort,
        'DB_SIM_NAME'          => $simName,
        'DB_SIM_USER'          => $simUser,
        'DB_SIM_PASS'          => $simPass,
        'EDP_WA_NUMBER'        => $waNumber,
        'WHITELIST_ADMIN_USER' => $adminUser,
    ];

    if ($adminPass !== '') {
        $envUpdates['WHITELIST_ADMIN_PASS_HASH'] = password_hash($adminPass, PASSWORD_BCRYPT);
        $envUpdates['WHITELIST_ADMIN_PASS'] = '';
    }

    if ($cmsUrl !== '' || $cmsUser !== '') {
        $envUpdates['ADMINPANEL_LOGIN_URL'] = $cmsUrl;
        $envUpdates['ADMINPANEL_USER'] = $cmsUser;
        if ($cmsPass !== '') {
            $envUpdates['ADMINPANEL_PASS'] = $cmsPass;
        }
    }

    if (!app_env_save($envUpdates)) {
        setup_json(['success' => false, 'message' => 'Gagal menyimpan file .env. Periksa izin tulis folder project.'], 500);
    }

    // 3. Inisialisasi config/whitelist.json jika belum ada (fresh clone) atau saat diminta
    $whitelistFile = whitelist_storage_path();
    $currentIp = whitelist_get_client_ip();
    $includeMyIp = !isset($input['include_my_ip']) || !empty($input['include_my_ip']);
    $extraIpsRaw = (string) ($input['extra_ips'] ?? '');

    if (!is_file($whitelistFile) || !$isSetupComplete) {
        $now = date('c');
        $entries = [
            [
                'ip'         => '127.0.0.1',
                'label'      => 'Localhost Server (IPv4)',
                'edp'        => true,
                'active'     => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'ip'         => '::1',
                'label'      => 'Localhost Server (IPv6)',
                'edp'        => true,
                'active'     => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        $added = ['127.0.0.1' => true, '::1' => true];
        if ($includeMyIp && whitelist_validate_ip($currentIp) && !isset($added[$currentIp])) {
            $entries[] = [
                'ip'         => $currentIp,
                'label'      => 'PC Setup EDP',
                'edp'        => true,
                'active'     => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $added[$currentIp] = true;
        }

        if (trim($extraIpsRaw) !== '') {
            $lines = preg_split('/[\r\n,;]+/', $extraIpsRaw);
            foreach ($lines as $rawLine) {
                $parts = explode('|', trim($rawLine), 2);
                $ipCandidate = whitelist_normalize_ip($parts[0]);
                $ipLabel = isset($parts[1]) ? trim($parts[1]) : 'PC Cabang';
                if (whitelist_validate_ip($ipCandidate) && !isset($added[$ipCandidate])) {
                    $entries[] = [
                        'ip'         => $ipCandidate,
                        'label'      => $ipLabel !== '' ? $ipLabel : 'PC Cabang',
                        'edp'        => false,
                        'active'     => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $added[$ipCandidate] = true;
                }
            }
        }

        whitelist_save($entries, $currentIp);
    }

    // Bersihkan cache identitas cabang agar langsung refresh dari DB baru
    unset($_SESSION['orb_branch_info']);
    whitelist_admin_login($adminUser);

    setup_json([
        'success'      => true,
        'message'      => $isSetupComplete
            ? 'Pengaturan sistem & koneksi DB berhasil diperbarui.'
            : 'Setup awal cabang berhasil! Sistem siap digunakan.',
        'branch'       => $branchDetected,
        'redirect_url' => app_root_url('index.php'),
    ]);
}

setup_json(['success' => false, 'message' => 'Aksi tidak dikenali.'], 400);
