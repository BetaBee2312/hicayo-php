<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode request tidak valid.');
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrfToken) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
}

$gameId = filter_input(INPUT_POST, 'id_permainan', FILTER_VALIDATE_INT);
if (!$gameId || $gameId < 1) {
    header('Location: index.php?delete_error=1');
    exit;
}

try {
    $conn->begin_transaction();

    // Pastikan permainan masih ada dan kunci row selama proses penghapusan.
    $check = $conn->prepare(
        'SELECT id_permainan FROM tb_permainan WHERE id_permainan = ? FOR UPDATE'
    );
    $check->bind_param('i', $gameId);
    $check->execute();
    $exists = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$exists) {
        $conn->rollback();
        header('Location: index.php?delete_error=1');
        exit;
    }

    // Hapus data turunan terlebih dahulu agar tetap aman meski FK cascade tidak aktif.
    $history = $conn->prepare(
        'DELETE FROM tb_riwayat_hadiah WHERE id_permainan = ?'
    );
    $history->bind_param('i', $gameId);
    $history->execute();
    $history->close();

    $gifts = $conn->prepare(
        'DELETE FROM tb_hadiah WHERE id_permainan = ?'
    );
    $gifts->bind_param('i', $gameId);
    $gifts->execute();
    $gifts->close();

    $game = $conn->prepare(
        'DELETE FROM tb_permainan WHERE id_permainan = ?'
    );
    $game->bind_param('i', $gameId);
    $game->execute();

    if ($game->affected_rows !== 1) {
        throw new RuntimeException('Permainan gagal dihapus.');
    }
    $game->close();

    $conn->commit();
    header('Location: index.php?deleted=1');
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Gagal menghapus permainan ' . $gameId . ': ' . $e->getMessage());
    header('Location: index.php?delete_error=1');
    exit;
}
