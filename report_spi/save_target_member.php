<?php
// report_spi/save_target_member.php
header('Content-Type: application/json');

$bulan = $_POST['bulan'] ?? '';
$target = $_POST['target'] ?? 0;

if (empty($bulan)) {
    echo json_encode(['status' => 'error', 'message' => 'Bulan tidak boleh kosong']);
    exit;
}

$targetFile = 'target_member.json';
$targets = [];

// Buka JSON lama kalau ada
if (file_exists($targetFile)) {
    $jsonTarget = file_get_contents($targetFile);
    $targets = json_decode($jsonTarget, true) ?: [];
}

// Tambah/Update data target di bulan tersebut
$targets[$bulan] = (int)$target;

// Simpan kembali ke file JSON
if (file_put_contents($targetFile, json_encode($targets, JSON_PRETTY_PRINT))) {
    echo json_encode(['status' => 'success', 'message' => 'Target berhasil disimpan!']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan target. Cek permission folder.']);
}
