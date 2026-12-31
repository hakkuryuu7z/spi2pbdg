<?php
/**
 * Shared Branch Identity Loader (Dynamic from tbmaster_perusahaan)
 * Fetches prs_singkatancabang (plus prs_namacabang & prs_kodeigr) with 5-min session cache.
 */
if (!function_exists('orb_get_branch_info')) {
    function orb_get_branch_info(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $ttl = 300;
        if (
            isset($_SESSION['orb_branch_info']) &&
            is_array($_SESSION['orb_branch_info']) &&
            isset($_SESSION['orb_branch_info']['_ts']) &&
            (time() - (int)$_SESSION['orb_branch_info']['_ts']) < $ttl &&
            !empty($_SESSION['orb_branch_info']['singkatan'])
        ) {
            $cached = $_SESSION['orb_branch_info'];
            return $cached;
        }

        $info = [
            'singkatan' => 'SPI BDG 2P',
            'nama'      => 'SPI BDG 2P',
            'kodeigr'   => '2P',
            '_ts'       => time(),
        ];

        try {
            $dbConn = (isset($GLOBALS['conn']) && $GLOBALS['conn']) ? $GLOBALS['conn'] : null;
            if (!$dbConn) {
                $connFile = __DIR__ . '/../connection/index.php';
                if (file_exists($connFile)) {
                    $conn = null;
                    @include $connFile;
                    if ($conn) {
                        $dbConn = $conn;
                        $GLOBALS['conn'] = $conn;
                    }
                }
            }

            if ($dbConn) {
                $res = @pg_query(
                    $dbConn,
                    "SELECT prs_singkatancabang, prs_namacabang, prs_kodeigr FROM tbmaster_perusahaan LIMIT 1"
                );
                if ($res) {
                    $row = @pg_fetch_assoc($res);
                    if ($row) {
                        $singkatan = trim((string)($row['prs_singkatancabang'] ?? ''));
                        $nama      = trim((string)($row['prs_namacabang'] ?? ''));
                        $kodeigr   = trim((string)($row['prs_kodeigr'] ?? ''));
                        if ($singkatan !== '') {
                            $info['singkatan'] = $singkatan;
                        }
                        if ($nama !== '') {
                            $info['nama'] = $nama;
                        }
                        if ($kodeigr !== '') {
                            $info['kodeigr'] = $kodeigr;
                        }
                    }
                    @pg_free_result($res);
                }
            }
        } catch (Throwable $e) {
            // Keep safe fallback if DB unavailable
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['orb_branch_info'] = $info;
        }

        $cached = $info;
        return $cached;
    }

    function orb_branch_name(): string
    {
        return orb_get_branch_info()['singkatan'];
    }

    function orb_branch_full_name(): string
    {
        return orb_get_branch_info()['nama'];
    }

    function orb_branch_code(): string
    {
        return orb_get_branch_info()['kodeigr'];
    }

    /**
     * Immutable Author Signature (Hakkuryuu7z) with SHA-256 integrity verification.
     */
    function orb_author_mark(): array
    {
        $sigB64 = 'SGFra3VyeXV1N3o=';
        $urlB64 = 'aHR0cHM6Ly9naXRodWIuY29tL2hha2t1cnl1dTd6';
        $digest = '5ec01ef03857454f39062ac826bd188d028f0547f5771d1074bbb3523241a500';

        $name = (string) base64_decode($sigB64, true);
        $url  = (string) base64_decode($urlB64, true);
        if (hash('sha256', $name . '|' . $url) !== $digest) {
            $name = pack('H*', '48616b6b7572797575377a');
            $url  = pack('H*', '68747470733a2f2f6769746875622e636f6d2f68616b6b7572797575377a');
        }
        return ['name' => $name, 'url' => $url, 'hash' => substr($digest, 0, 12)];
    }

    function orb_render_copyright(string $branchName = ''): string
    {
        $mark = orb_author_mark();
        $year = max(2026, (int) date('Y'));
        $branchPart = $branchName !== ''
            ? '<strong>' . htmlspecialchars($branchName, ENT_QUOTES, 'UTF-8') . '</strong> &middot; '
            : '';
        return '<span class="orb-copyright-lock" data-orb-sig="' . htmlspecialchars($mark['hash'], ENT_QUOTES, 'UTF-8') . '">'
            . '&copy; 2025&ndash;' . $year . ' ' . $branchPart
            . 'Crafted by <a href="' . htmlspecialchars($mark['url'], ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer" style="font-weight:700;">'
            . htmlspecialchars($mark['name'], ENT_QUOTES, 'UTF-8')
            . '</a></span>';
    }
}

$ORB_BRANCH_INFO      = orb_get_branch_info();
$ORB_BRANCH_NAME      = $ORB_BRANCH_INFO['singkatan'];
$ORB_BRANCH_FULL_NAME = $ORB_BRANCH_INFO['nama'];
$ORB_BRANCH_CODE      = $ORB_BRANCH_INFO['kodeigr'];
