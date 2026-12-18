<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

$gameId = filter_input(INPUT_GET, 'id_permainan', FILTER_VALIDATE_INT);
if (!$gameId || $gameId < 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID permainan tidak valid.']);
    exit;
}

try {
    // Endpoint ini hanya preview peluang. Klaim sebenarnya diproses di claim-hadiah.php,
    // yang menerapkan batas 3 hadiah utama dan 5 hadiah umum wajib.
    $stmt = $conn->prepare("
        SELECT no, nama_hadiah, kategori
        FROM tb_hadiah
        WHERE id_permainan = ? AND qty > 0
        ORDER BY RAND()
        LIMIT 1
    ");
    $stmt->bind_param('i', $gameId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        echo json_encode(['success' => false, 'message' => 'Stok hadiah cabang ini sudah habis.']);
        exit;
    }

    echo json_encode(['success' => true, 'data' => $row]);
} catch (Throwable $e) {
    error_log('Gagal mengambil hadiah: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan saat mengambil hadiah.']);
}
