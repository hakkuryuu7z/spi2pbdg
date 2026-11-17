<?php
// report_spi/save_desain.php

header('Content-Type: text/html; charset=utf-8');

// Pastikan request menggunakan metode POST dan data JSON tersedia
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['data_json'])) {

    // Tangkap data
    $json_data = $_POST['data_json'];

    // Validasi data adalah JSON valid
    $decoded = json_decode($json_data);
    if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Format JSON tidak valid']);
            exit;
        }
        echo "<script>alert('Format data tidak valid!'); window.history.back();</script>";
        exit;
    }

    // Nama file penyimpan konfigurasi slide
    $file_json = 'template_presentasi.json';

    // Coba simpan ke file
    if (file_put_contents($file_json, $json_data) !== false) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Desain slide presentasi berhasil disimpan!']);
            exit;
        }
        // Redirect sukses kembali ke tab editor
        echo "<script>alert('Desain slide presentasi berhasil disimpan!'); window.location.href='../report.php#editor';</script>";
    } else {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan konfigurasi! Periksa permission folder.']);
            exit;
        }
        echo "<script>alert('Gagal menyimpan konfigurasi! Periksa permission folder report_spi.'); window.history.back();</script>";
    }
} else {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Akses ditolak atau data tidak ditemukan.']);
        exit;
    }
    echo "<script>alert('Akses ditolak.'); window.history.back();</script>";
}

