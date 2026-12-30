<?php
/**
 * misi-spi-baru/helper_misi_cms.php
 *
 * Ambil daftar bukti misi (upload member + status ACC) dari CMS (cms.stokpoin.com/misi/approval)
 * lewat HTTP request biasa (cURL + cookie jar), tanpa Puppeteer.
 * Endpoint datanya: GET /misi/approval/datatable (DataTables server-side, JSON).
 *
 * Kredensial dibaca dari $_ENV (.env):
 *   ADMINPANEL_LOGIN_URL, ADMINPANEL_USER, ADMINPANEL_PASS
 * Opsional override akun khusus menu Misi > Approval:
 *   MISI_CMS_USER, MISI_CMS_PASS
 */
require_once __DIR__ . '/_misi_helper.php';
misiMuatEnv();

const MISI_CMS_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0 Safari/537.36';

function misiCmsHost(): string
{
    $u = trim((string) ($_ENV['ADMINPANEL_LOGIN_URL'] ?? ''));
    if ($u === '') {
        $u = 'https://cms.stokpoin.com/login';
    }
    $scheme = parse_url($u, PHP_URL_SCHEME) ?: 'https';
    $host = parse_url($u, PHP_URL_HOST) ?: 'cms.stokpoin.com';
    $port = parse_url($u, PHP_URL_PORT);
    return $scheme . '://' . $host . ($port ? ':' . $port : '');
}

/**
 * Resolve URL relatif terhadap URL dasar.
 */
function misiCmsResolveUrl(string $baseUrl, string $relative): string
{
    if ($relative === '' || preg_match('#^https?://#i', $relative)) {
        return $relative !== '' ? $relative : $baseUrl;
    }
    $p = parse_url($baseUrl);
    $origin = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . (!empty($p['port']) ? ':' . $p['port'] : '');
    if ($relative[0] === '/') {
        return $origin . $relative;
    }
    $dir = isset($p['path']) ? rtrim(dirname($p['path']), '/') : '';
    return $origin . $dir . '/' . ltrim($relative, '/');
}

/**
 * Ekstrak hidden input, CSRF token, action URL, dan nama field username dari halaman login CMS.
 */
function misiCmsParseFormLogin(string $html, string $loginUrl): array
{
    $action = $loginUrl;
    if (preg_match('/<form\b[^>]*\baction=["\']([^"\']*)["\']/i', $html, $m)) {
        $action = misiCmsResolveUrl($loginUrl, html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
    }

    $hidden = [];
    $userField = null;
    $passField = 'password';

    if (preg_match_all('/<input\b[^>]*>/i', $html, $inputs)) {
        foreach ($inputs[0] as $tag) {
            if (!preg_match('/\bname=["\']([^"\']+)["\']/i', $tag, $nm)) {
                continue;
            }
            $name = html_entity_decode($nm[1], ENT_QUOTES, 'UTF-8');
            $type = 'text';
            if (preg_match('/\btype=["\']([^"\']+)["\']/i', $tag, $tp)) {
                $type = strtolower($tp[1]);
            }
            $val = '';
            if (preg_match('/\bvalue=["\']([^"\']*)["\']/i', $tag, $vl)) {
                $val = html_entity_decode($vl[1], ENT_QUOTES, 'UTF-8');
            }

            if ($type === 'hidden') {
                $hidden[$name] = $val;
            } elseif ($type === 'password') {
                $passField = $name;
            } elseif (in_array($type, ['text', 'email'], true) && $userField === null) {
                $userField = $name;
            }
        }
    }

    if (!isset($hidden['_token']) && preg_match('/<meta\b[^>]*name=["\']csrf-token["\'][^>]*content=["\']([^"\']+)["\']/i', $html, $cm)) {
        $hidden['_token'] = html_entity_decode($cm[1], ENT_QUOTES, 'UTF-8');
    }

    return [
        'action'     => $action,
        'hidden'     => $hidden,
        'user_field' => $userField,
        'pass_field' => $passField,
    ];
}

/**
 * Login cURL + cookie jar ke ADMINPANEL_LOGIN_URL.
 * Return ['sukses' => true, 'cookie_file' => ...] / ['sukses' => false, 'pesan' => ...].
 */
function koordinatCmsLogin(): array
{
    misiMuatEnv();

    $loginUrl = trim((string) ($_ENV['ADMINPANEL_LOGIN_URL'] ?? ''));
    $user     = trim((string) ($_ENV['ADMINPANEL_USER'] ?? ''));
    $pass     = (string) ($_ENV['ADMINPANEL_PASS'] ?? '');

    if ($loginUrl === '' || $user === '' || $pass === '') {
        return [
            'sukses' => false,
            'pesan'  => 'Kredensial CMS belum dikonfigurasi di .env (ADMINPANEL_LOGIN_URL, ADMINPANEL_USER, ADMINPANEL_PASS).',
        ];
    }

    $cookieFile = @tempnam(sys_get_temp_dir(), 'misi_cms_');
    if ($cookieFile === false) {
        return ['sukses' => false, 'pesan' => 'Gagal membuat file cookie sementara di sys_get_temp_dir().'];
    }

    // 1) GET halaman login untuk ambil cookie sesi & token CSRF
    $ch = curl_init($loginUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_ENCODING       => '',
        CURLOPT_USERAGENT      => MISI_CMS_UA,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $html = curl_exec($ch);
    $err  = curl_error($ch);
    $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $eff  = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    if ($html === false) {
        koordinatCmsTutupSesi($cookieFile);
        return ['sukses' => false, 'pesan' => 'Gagal membuka halaman login CMS: ' . $err];
    }
    if ($kode >= 400) {
        koordinatCmsTutupSesi($cookieFile);
        return ['sukses' => false, 'pesan' => 'Halaman login CMS mengembalikan HTTP ' . $kode . '.'];
    }

    // 2) Submit form login
    $form = misiCmsParseFormLogin($html, $eff !== '' ? $eff : $loginUrl);
    $userField = $form['user_field'] ?: (strpos($user, '@') !== false ? 'email' : 'username');
    $postFields = $form['hidden'];
    $postFields[$userField] = $user;
    $postFields[$form['pass_field']] = $pass;

    $ch = curl_init($form['action']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($postFields),
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_ENCODING       => '',
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/x-www-form-urlencoded',
            'Referer: ' . ($eff !== '' ? $eff : $loginUrl),
            'Origin: ' . misiCmsHost(),
        ],
        CURLOPT_USERAGENT      => MISI_CMS_UA,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $akhir = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    if ($resp === false) {
        koordinatCmsTutupSesi($cookieFile);
        return ['sukses' => false, 'pesan' => 'Gagal mengirim login ke CMS: ' . $err];
    }
    if ($kode >= 400 || stripos($akhir, '/login') !== false || stripos($resp, 'name="password"') !== false) {
        koordinatCmsTutupSesi($cookieFile);
        return ['sukses' => false, 'pesan' => 'Login ke CMS ditolak (HTTP ' . $kode . '). Periksa ADMINPANEL_USER / ADMINPANEL_PASS di .env.'];
    }

    return ['sukses' => true, 'cookie_file' => $cookieFile];
}

/**
 * Hapus file cookie sesi CMS.
 */
function koordinatCmsTutupSesi(?string $cookieFile): void
{
    if ($cookieFile && is_file($cookieFile)) {
        @unlink($cookieFile);
    }
}

/** Login ke CMS (akun MISI_CMS_* kalau diisi, kalau tidak ADMINPANEL_*). Return ['sukses'=>bool, 'cookie_file'=>..] / ['sukses'=>false,'pesan'=>..]. */
function misiCmsLogin(): array
{
    misiMuatEnv();
    $u = $_ENV['MISI_CMS_USER'] ?? null;
    $p = $_ENV['MISI_CMS_PASS'] ?? null;
    if (!$u || !$p) {
        return koordinatCmsLogin();
    }

    $lamaU = $_ENV['ADMINPANEL_USER'] ?? null;
    $lamaP = $_ENV['ADMINPANEL_PASS'] ?? null;
    $_ENV['ADMINPANEL_USER'] = $u;
    $_ENV['ADMINPANEL_PASS'] = $p;
    try {
        return koordinatCmsLogin();
    } finally {
        if ($lamaU === null) {
            unset($_ENV['ADMINPANEL_USER']);
        } else {
            $_ENV['ADMINPANEL_USER'] = $lamaU;
        }
        if ($lamaP === null) {
            unset($_ENV['ADMINPANEL_PASS']);
        } else {
            $_ENV['ADMINPANEL_PASS'] = $lamaP;
        }
    }
}

/** GET JSON dgn pesan galat yang jelas. Return ['ok'=>true,'json'=>array] / ['ok'=>false,'pesan'=>..]. */
function misiCmsGetJson(string $cookieFile, string $url, string $referer): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/javascript, */*; q=0.01',
            'X-Requested-With: XMLHttpRequest',
            'Referer: ' . $referer,
        ],
        CURLOPT_ENCODING       => '', // terima gzip/br otomatis
        CURLOPT_USERAGENT      => MISI_CMS_UA,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $body  = curl_exec($ch);
    $err   = curl_error($ch);
    $kode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $akhir = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'pesan' => 'Gagal terhubung ke CMS: ' . $err];
    }
    $json = json_decode($body, true);
    if (!is_array($json)) {
        if (stripos($akhir, '/login') !== false || stripos($body, 'name="password"') !== false) {
            return ['ok' => false, 'pesan' => 'Sesi CMS ditolak / akun tidak punya akses menu Misi > Approval (HTTP ' . $kode . '). Isi MISI_CMS_USER & MISI_CMS_PASS di .env bila perlu.'];
        }
        return ['ok' => false, 'pesan' => 'Respons CMS bukan JSON (HTTP ' . $kode . ').'];
    }
    return ['ok' => true, 'json' => $json];
}

/** Satu halaman datanya /misi/approval/datatable (parameter persis seperti yg dikirim browser). */
function misiCmsAmbilHalaman(string $cookieFile, int $start, int $length): array
{
    $host = misiCmsHost();
    $kolom = ['kode_member', 'namacab', 'title', 'img', 'start_date', 'end_date', 'action'];
    $columns = [];
    foreach ($kolom as $nama) {
        $columns[] = [
            'data'       => $nama,
            'name'       => $nama,
            'searchable' => 'true',
            'orderable'  => 'true',
            'search'     => ['value' => '', 'regex' => 'false'],
        ];
    }
    $params = [
        'draw'       => 1,
        'columns'    => $columns,
        'start'      => $start,
        'length'     => $length,
        'search'     => ['value' => '', 'regex' => 'false'],
        'judul'      => '',
        'start_date' => '',
        'end_date'   => '',
        'cabang'     => '',
        'status'     => '',
        '_'          => (int) round(microtime(true) * 1000),
    ];
    return misiCmsGetJson($cookieFile, $host . '/misi/approval/datatable?' . http_build_query($params), $host . '/misi/approval');
}

/** Status ringkas dari baris CMS: diterima | menunggu | ditolak | lainnya. */
function misiCmsStatus(array $r): string
{
    $teks = strtolower(trim((string) ($r['statusmisi'] ?? '')));
    if ((int) ($r['status_misi'] ?? 0) === 1 || $teks === 'diterima') {
        return 'diterima';
    }
    if (strpos($teks, 'tolak') !== false) {
        return 'ditolak';
    }
    if ($teks === '-' || $teks === '' || strpos($teks, 'menunggu') !== false) {
        return 'menunggu';
    }
    return 'lainnya';
}

/**
 * Semua bukti misi yg start_date-nya jatuh di [$awal, $akhirEks) (aturan sama dgn daftar misi di dashboard).
 * Satu member + satu misi bisa punya >1 baris (upload ulang) -> diambil yg id-nya terbesar (terbaru), jumlahnya dicatat.
 * Return ['sukses'=>true,'total_cms'=>int,'diperiksa'=>int,'rows'=>[...]] / ['sukses'=>false,'pesan'=>..]
 */
function misiCmsAmbilBulan(string $cookieFile, string $awal, string $akhirEks): array
{
    $per = 200;
    $maksHalaman = 30; // batas pengaman: 6.000 baris
    $start = 0;
    $total = null;
    $diperiksa = 0;
    $unik = [];

    for ($h = 0; $h < $maksHalaman; $h++) {
        $res = misiCmsAmbilHalaman($cookieFile, $start, $per);
        if (!$res['ok']) {
            return ['sukses' => false, 'pesan' => $res['pesan']];
        }
        $j = $res['json'];
        if (!isset($j['data']) || !is_array($j['data'])) {
            return ['sukses' => false, 'pesan' => 'Format respons CMS berubah (kunci "data" tidak ada).'];
        }
        $total = (int) ($j['recordsFiltered'] ?? $j['recordsTotal'] ?? count($j['data']));

        foreach ($j['data'] as $r) {
            $diperiksa++;
            $tglAwal = substr((string) ($r['start_date'] ?? ''), 0, 10);
            if ($tglAwal < $awal || $tglAwal >= $akhirEks) {
                continue;
            }
            $kode = strtoupper(trim((string) ($r['kode_member'] ?? '')));
            $idMisi = (int) ($r['idmisi'] ?? 0);
            if ($kode === '' || !$idMisi) {
                continue;
            }

            $id = (int) ($r['id'] ?? 0);
            $k = $kode . '|' . $idMisi;
            if (isset($unik[$k])) {
                $unik[$k]['jumlah_upload']++;
                if ($id <= $unik[$k]['id']) {
                    continue; // simpan yg terbaru saja
                }
                $jml = $unik[$k]['jumlah_upload'];
            } else {
                $jml = 1;
            }
            $unik[$k] = [
                'id'            => $id,
                'kode_member'   => $kode,
                'nama_member'   => trim((string) ($r['namamember'] ?? '')),
                'id_misi'       => $idMisi,
                'kode_misi'     => trim((string) ($r['kodemision'] ?? '')),
                'judul'         => trim((string) ($r['title'] ?? '')),
                'start_date'    => $tglAwal,
                'end_date'      => substr((string) ($r['end_date'] ?? ''), 0, 10),
                'status'        => misiCmsStatus($r),
                'status_teks'   => trim((string) ($r['statusmisi'] ?? '')),
                'tgl_approve'   => $r['tglapprove'] ?? null,
                'approve_oleh'  => $r['approveby'] ?? null,
                'foto'          => (string) ($r['imgexp'] ?? ''),
                'jumlah_upload' => $jml,
            ];
        }

        $start += $per;
        if ($start >= $total || !$j['data']) {
            break;
        }
    }

    return [
        'sukses'    => true,
        'total_cms' => (int) $total,
        'diperiksa' => $diperiksa,
        'rows'      => array_values($unik),
    ];
}
