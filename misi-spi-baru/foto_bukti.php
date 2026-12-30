<?php
/**
 * Misi SPI (khusus admin) -- proxy foto bukti misi dari img.stokpoin.com.
 * GET: u = URL foto (hanya https://img.stokpoin.com/misi/... yang diterima).
 * Dilewatkan lewat server supaya foto tampil di dashboard tanpa bergantung izin hotlink/CSP.
 */
require_once __DIR__ . '/_misi_helper.php';
ecMulaiSesi(true);
ecWajibAdmin(null, false); // validasi admin + melepas kunci sesi

$u = trim((string) ($_GET['u'] ?? ''));
$p = parse_url($u);
if (
    !$p
    || ($p['scheme'] ?? '') !== 'https'
    || ($p['host'] ?? '') !== 'img.stokpoin.com'
    || isset($p['user'])
    || isset($p['port'])
    || strpos($p['path'] ?? '', '/misi/') !== 0
    || strpos($p['path'], '..') !== false
) {
    http_response_code(400);
    exit('URL foto tidak valid.');
}

$ch = curl_init($u);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_MAXFILESIZE    => 15 * 1024 * 1024,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => ['Accept: image/*,*/*;q=0.8', 'Referer: https://cms.stokpoin.com/'],
    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0 Safari/537.36',
]);
$body = curl_exec($ch);
$kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$tipe = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$err  = curl_error($ch);
curl_close($ch);

if ($body === false || $kode !== 200 || stripos($tipe, 'image/') !== 0) {
    http_response_code(502);
    exit('Gagal mengambil foto (HTTP ' . $kode . ($err ? ', ' . $err : '') . ').');
}

header('Content-Type: ' . $tipe);
header('Content-Length: ' . strlen($body));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
echo $body;
