<?php
/*
 * LEGACY reward endpoint.
 * Aturan resmi streak sekarang disimpan per permainan di tb_permainan
 * dan diproses oleh claim-hadiah.php. File ini dipertahankan untuk kompatibilitas,
 * tetapi tidak boleh lagi mengecualikan voucher atau memakai batas streak utama lama.
 */
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

$gameId = filter_input(INPUT_POST, 'id_permainan', FILTER_VALIDATE_INT);
if (!$gameId || $gameId < 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID permainan tidak valid. Gunakan endpoint claim-hadiah.php.']);
    exit;
}

http_response_code(410);
echo json_encode([
    'success' => false,
    'message' => 'Endpoint lama dinonaktifkan. Gunakan claim-hadiah.php untuk klaim yang menerapkan batas streak.'
]);
