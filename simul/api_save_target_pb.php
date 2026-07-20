<?php
// File: simul/api_save_target_pb.php
header("Content-Type: application/json");

$target_pb = isset($_POST['target_pb']) ? (int)$_POST['target_pb'] : 0;

// Simpan file JSON-nya satu folder dengan api_table_getmember.php
$fileTargetPb = 'target_pb_harian.json';

$data = [
    'target_pb' => $target_pb,
    'last_updated' => date('Y-m-d H:i:s')
];

if (file_put_contents($fileTargetPb, json_encode($data))) {
    echo json_encode(["status" => "success", "message" => "Target PB Harian berhasil diupdate!"]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Gagal menyimpan data."]);
}
