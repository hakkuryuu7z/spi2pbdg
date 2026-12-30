<?php
/**
 * Misi SPI (khusus admin) -- status upload bukti misi + ACC dari CMS (cms.stokpoin.com/misi/approval).
 * GET: bulan (YYYY-MM, default bulan ini), segar=1 (abaikan cache 60 detik).
 *
 * Hanya bulan yang dibuka: bukti dengan start_date misi di bulan itu.
 * Return: bulan, total_cms, diperiksa, rows[] (satu baris per member x misi, versi terbaru),
 *         ringkasan {upload, diterima, menunggu, ditolak, lainnya}, misi_cms[] (id_misi, kode_misi, judul, jumlah).
 * Sengaja endpoint terpisah dari get_misi_spi.php: tabel utama tetap cepat & tidak ikut gagal kalau CMS bermasalah.
 */
require_once __DIR__ . '/_misi_helper.php';
require_once __DIR__ . '/helper_misi_cms.php';
ecMulaiSesi();
header('Content-Type: application/json; charset=utf-8');
ecWajibAdmin();
set_time_limit(90);

$bulan = trim((string) ($_GET['bulan'] ?? ''));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
    $bulan = date('Y-m');
}
$awal = $bulan . '-01';
$akhirEks = (new DateTimeImmutable($awal))->modify('+1 month')->format('Y-m-d');

// Cache singkat (60 dtk) supaya ganti filter/muat ulang tidak login ke CMS terus-menerus
$cacheFile = sys_get_temp_dir() . '/misi_cms_' . $bulan . '.json';
if (empty($_GET['segar']) && is_file($cacheFile) && (time() - filemtime($cacheFile)) < 60) {
    $isi = @file_get_contents($cacheFile);
    if ($isi !== false && json_decode($isi, true)) {
        echo $isi;
        exit();
    }
}

$sesi = misiCmsLogin();
if (!$sesi['sukses']) {
    ecKeluar(['success' => false, 'message' => $sesi['pesan']], 502);
}
$cookieFile = $sesi['cookie_file'];

$hasil = misiCmsAmbilBulan($cookieFile, $awal, $akhirEks);
koordinatCmsTutupSesi($cookieFile);
if (!$hasil['sukses']) {
    ecKeluar(['success' => false, 'message' => $hasil['pesan']], 502);
}

$ringkasan = ['upload' => 0, 'diterima' => 0, 'menunggu' => 0, 'ditolak' => 0, 'lainnya' => 0];
$misiCms = [];
foreach ($hasil['rows'] as $r) {
    $ringkasan['upload']++;
    $ringkasan[$r['status']]++;
    $m = $r['id_misi'];
    if (!isset($misiCms[$m])) {
        $misiCms[$m] = ['id_misi' => $m, 'kode_misi' => $r['kode_misi'], 'judul' => $r['judul'], 'jumlah' => 0];
    }
    $misiCms[$m]['jumlah']++;
}

$out = json_encode([
    'success'   => true,
    'bulan'     => $bulan,
    'total_cms' => $hasil['total_cms'],
    'diperiksa' => $hasil['diperiksa'],
    'rows'      => $hasil['rows'],
    'ringkasan' => $ringkasan,
    'misi_cms'  => array_values($misiCms),
], JSON_INVALID_UTF8_SUBSTITUTE);
@file_put_contents($cacheFile, $out);
echo $out;
