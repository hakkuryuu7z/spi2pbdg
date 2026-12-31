<?php
require_once __DIR__ . '/../includes/whitelist_helper.php';

whitelist_require_admin_auth(true);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function wl_json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

function wl_build_summary(array $entries): array
{
    $total = count($entries);
    $active = 0;
    $edp = 0;
    $inactive = 0;
    foreach ($entries as $e) {
        if (!empty($e['active'])) {
            $active++;
            if (!empty($e['edp'])) {
                $edp++;
            }
        } else {
            $inactive++;
        }
    }
    return [
        'total' => $total,
        'active' => $active,
        'edp' => $edp,
        'general_only' => $active - $edp,
        'inactive' => $inactive,
    ];
}

$currentIp = whitelist_get_client_ip();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$input = [];
if ($method === 'POST') {
    $rawBody = file_get_contents('php://input');
    $decoded = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
    if (is_array($decoded)) {
        $input = $decoded;
    } else {
        $input = $_POST;
    }
}

$action = strtolower(trim((string) ($input['action'] ?? $_GET['action'] ?? 'list')));

if ($action === 'list') {
    $data = whitelist_load(true);
    wl_json_response([
        'success' => true,
        'current_ip' => $currentIp,
        'updated_at' => $data['updated_at'],
        'updated_by_ip' => $data['updated_by_ip'],
        'summary' => wl_build_summary($data['entries']),
        'entries' => $data['entries'],
    ]);
}

if ($method !== 'POST') {
    wl_json_response(['success' => false, 'message' => 'Method tidak diizinkan. Gunakan POST.'], 405);
}

$data = whitelist_load(true);
$entries = $data['entries'];
$now = date('c');

if ($action === 'add') {
    $ip = whitelist_normalize_ip((string) ($input['ip'] ?? ''));
    $label = trim((string) ($input['label'] ?? ''));
    $edp = !empty($input['edp']);
    $active = array_key_exists('active', $input) ? (bool) $input['active'] : true;

    if (!whitelist_validate_ip($ip)) {
        wl_json_response(['success' => false, 'message' => 'Format alamat IP tidak valid (harus IPv4 atau IPv6).'], 422);
    }

    if (mb_strlen($label) > 100) {
        $label = mb_substr($label, 0, 100);
    }

    foreach ($entries as $entry) {
        if ($entry['ip'] === $ip) {
            wl_json_response(['success' => false, 'message' => "IP {$ip} sudah terdaftar di whitelist."], 409);
        }
    }

    if (!$active) {
        $edp = false;
    }

    array_unshift($entries, [
        'ip' => $ip,
        'label' => $label !== '' ? $label : 'Perangkat Baru',
        'edp' => $edp,
        'active' => $active,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    if (!whitelist_save($entries, $currentIp)) {
        wl_json_response(['success' => false, 'message' => 'Gagal menyimpan ke config/whitelist.json. Periksa izin tulis folder config.'], 500);
    }

    $fresh = whitelist_load(true);
    wl_json_response([
        'success' => true,
        'message' => "IP {$ip} berhasil ditambahkan ke whitelist.",
        'current_ip' => $currentIp,
        'updated_at' => $fresh['updated_at'],
        'summary' => wl_build_summary($fresh['entries']),
        'entries' => $fresh['entries'],
    ]);
}

if ($action === 'update') {
    $originalIp = whitelist_normalize_ip((string) ($input['original_ip'] ?? $input['ip'] ?? ''));
    $newIp = whitelist_normalize_ip((string) ($input['ip'] ?? $originalIp));
    $label = trim((string) ($input['label'] ?? ''));
    $edp = !empty($input['edp']);
    $active = array_key_exists('active', $input) ? (bool) $input['active'] : true;

    if (!whitelist_validate_ip($originalIp) || !whitelist_validate_ip($newIp)) {
        wl_json_response(['success' => false, 'message' => 'Format alamat IP tidak valid.'], 422);
    }

    if (mb_strlen($label) > 100) {
        $label = mb_substr($label, 0, 100);
    }

    // Self-lockout guard
    if ($originalIp === $currentIp) {
        if ($newIp !== $currentIp) {
            wl_json_response(['success' => false, 'message' => 'Tidak dapat mengubah alamat IP perangkat Anda sendiri (proteksi self-lockout).'], 400);
        }
        if (!$active || !$edp) {
            wl_json_response(['success' => false, 'message' => 'Tidak dapat menonaktifkan atau mencabut akses EDP untuk IP perangkat Anda sendiri.'], 400);
        }
    }

    // Duplicate check if IP changed
    if ($newIp !== $originalIp) {
        foreach ($entries as $entry) {
            if ($entry['ip'] === $newIp) {
                wl_json_response(['success' => false, 'message' => "IP {$newIp} sudah terdaftar di whitelist."], 409);
            }
        }
    }

    $found = false;
    foreach ($entries as &$entry) {
        if ($entry['ip'] === $originalIp) {
            $entry['ip'] = $newIp;
            $entry['label'] = $label !== '' ? $label : $entry['label'];
            $entry['active'] = $active;
            $entry['edp'] = $active ? $edp : false;
            $entry['updated_at'] = $now;
            $found = true;
            break;
        }
    }
    unset($entry);

    if (!$found) {
        wl_json_response(['success' => false, 'message' => "IP {$originalIp} tidak ditemukan."], 404);
    }

    if (!whitelist_save($entries, $currentIp)) {
        wl_json_response(['success' => false, 'message' => 'Gagal menyimpan perubahan whitelist.'], 500);
    }

    $fresh = whitelist_load(true);
    wl_json_response([
        'success' => true,
        'message' => "Pengaturan IP {$newIp} berhasil diperbarui.",
        'current_ip' => $currentIp,
        'updated_at' => $fresh['updated_at'],
        'summary' => wl_build_summary($fresh['entries']),
        'entries' => $fresh['entries'],
    ]);
}

if ($action === 'toggle') {
    $ip = whitelist_normalize_ip((string) ($input['ip'] ?? ''));
    $field = strtolower(trim((string) ($input['field'] ?? '')));
    $value = !empty($input['value']);

    if (!whitelist_validate_ip($ip) || !in_array($field, ['active', 'edp'], true)) {
        wl_json_response(['success' => false, 'message' => 'Parameter toggle tidak valid.'], 422);
    }

    if ($ip === $currentIp && !$value) {
        $reason = $field === 'active'
            ? 'Tidak dapat menonaktifkan IP perangkat Anda sendiri.'
            : 'Tidak dapat mencabut akses OPR EDP dari IP perangkat Anda sendiri.';
        wl_json_response(['success' => false, 'message' => $reason], 400);
    }

    $found = false;
    foreach ($entries as &$entry) {
        if ($entry['ip'] === $ip) {
            if ($field === 'active') {
                $entry['active'] = $value;
                if (!$value) {
                    $entry['edp'] = false;
                }
            } else {
                $entry['edp'] = $value;
                if ($value) {
                    $entry['active'] = true;
                }
            }
            $entry['updated_at'] = $now;
            $found = true;
            break;
        }
    }
    unset($entry);

    if (!$found) {
        wl_json_response(['success' => false, 'message' => "IP {$ip} tidak ditemukan."], 404);
    }

    if (!whitelist_save($entries, $currentIp)) {
        wl_json_response(['success' => false, 'message' => 'Gagal menyimpan perubahan status IP.'], 500);
    }

    $fresh = whitelist_load(true);
    wl_json_response([
        'success' => true,
        'message' => $field === 'active'
            ? ("IP {$ip} " . ($value ? 'diaktifkan.' : 'dinonaktifkan.'))
            : ("Akses OPR EDP untuk {$ip} " . ($value ? 'diaktifkan.' : 'dicabut.')),
        'current_ip' => $currentIp,
        'updated_at' => $fresh['updated_at'],
        'summary' => wl_build_summary($fresh['entries']),
        'entries' => $fresh['entries'],
    ]);
}

if ($action === 'delete') {
    $ip = whitelist_normalize_ip((string) ($input['ip'] ?? ''));
    if (!whitelist_validate_ip($ip)) {
        wl_json_response(['success' => false, 'message' => 'Format alamat IP tidak valid.'], 422);
    }

    if ($ip === $currentIp) {
        wl_json_response(['success' => false, 'message' => 'Tidak dapat menghapus IP perangkat Anda sendiri (proteksi self-lockout).'], 400);
    }

    $beforeCount = count($entries);
    $entries = array_values(array_filter($entries, static function (array $e) use ($ip): bool {
        return $e['ip'] !== $ip;
    }));

    if (count($entries) === $beforeCount) {
        wl_json_response(['success' => false, 'message' => "IP {$ip} tidak ditemukan."], 404);
    }

    if (!whitelist_save($entries, $currentIp)) {
        wl_json_response(['success' => false, 'message' => 'Gagal menghapus IP dari whitelist.'], 500);
    }

    $fresh = whitelist_load(true);
    wl_json_response([
        'success' => true,
        'message' => "IP {$ip} berhasil dihapus dari whitelist.",
        'current_ip' => $currentIp,
        'updated_at' => $fresh['updated_at'],
        'summary' => wl_build_summary($fresh['entries']),
        'entries' => $fresh['entries'],
    ]);
}

wl_json_response(['success' => false, 'message' => 'Aksi tidak dikenali.'], 400);
