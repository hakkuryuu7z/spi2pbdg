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
}

$ORB_BRANCH_INFO      = orb_get_branch_info();
$ORB_BRANCH_NAME      = $ORB_BRANCH_INFO['singkatan'];
$ORB_BRANCH_FULL_NAME = $ORB_BRANCH_INFO['nama'];
$ORB_BRANCH_CODE      = $ORB_BRANCH_INFO['kodeigr'];
