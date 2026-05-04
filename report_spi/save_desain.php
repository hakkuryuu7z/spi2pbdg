<?php
// report_spi/save_desain.php

// Pastikan request menggunakan metode POST dan data JSON tersedia
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['data_json'])) {

    // Tangkap data
    $json_data = $_POST['data_json'];

    // Nama file penyimpan konfigurasi slide
    $file_json = 'template_presentasi.json';

    // Coba simpan ke file
    if (file_put_contents($file_json, $json_data)) {
        // Redirect sukses kembali ke dashboard utama (naik 1 folder ../)
        echo "<script>alert('Desain slide presentasi berhasil disimpan!'); window.location.href='../report.php';</script>";
    } else {
        // Redirect gagal
        echo "<script>alert('Gagal menyimpan konfigurasi! Periksa permission folder report_spi.'); window.history.back();</script>";
    }
} else {
    // Jika diakses manual tanpa form
    echo "<script>alert('Akses ditolak.'); window.history.back();</script>";
}
