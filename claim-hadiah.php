<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode request tidak valid.']);
    exit;
}

$gameId = filter_input(INPUT_POST, 'id_permainan', FILTER_VALIDATE_INT);
if (!$gameId || $gameId < 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID permainan tidak valid.']);
    exit;
}

$transactionStarted = false;

try {
    $conn->begin_transaction();
    $transactionStarted = true;

    // Kunci permainan agar klaim bersamaan mengikuti urutan streak.
    $gameStmt = $conn->prepare("
        SELECT utama_beruntun, sisa_non_utama_wajib
        FROM tb_permainan
        WHERE id_permainan = ? AND status = 'aktif'
        FOR UPDATE
    ");
    $gameStmt->bind_param('i', $gameId);
    $gameStmt->execute();
    $game = $gameStmt->get_result()->fetch_assoc();
    $gameStmt->close();

    if (!$game) {
        $conn->rollback();
        $transactionStarted = false;
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Permainan tidak ditemukan atau sedang nonaktif.']);
        exit;
    }

    $utamaBeruntun = max(0, (int) $game['utama_beruntun']);
    $sisaNonUtamaWajib = max(0, (int) $game['sisa_non_utama_wajib']);

    // Setelah 3 hadiah utama berturut-turut, 5 klaim berikutnya hanya boleh hadiah umum.
    $sql = "
        SELECT no, nama_hadiah, kategori
        FROM tb_hadiah
        WHERE id_permainan = ? AND qty > 0
    ";
    if ($sisaNonUtamaWajib > 0) {
        $sql .= " AND kategori = 'umum'";
    }
    $sql .= " FOR UPDATE";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $gameId);
    $stmt->execute();
    $result = $stmt->get_result();

    $pool = [];
    $totalWeight = 0;

    while ($row = $result->fetch_assoc()) {
        // Pertahankan bobot lama: voucher 5, utama lain 3, umum 1.
        $isVoucher = stripos($row['nama_hadiah'], 'voucher') !== false;
        $weight = $isVoucher ? 5 : (($row['kategori'] === 'utama') ? 3 : 1);
        $pool[] = ['row' => $row, 'weight' => $weight];
        $totalWeight += $weight;
    }
    $stmt->close();

    if (!$pool) {
        $conn->rollback();
        $transactionStarted = false;

        if ($sisaNonUtamaWajib > 0) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => "Stok hadiah umum habis. Masih ada {$sisaNonUtamaWajib} klaim hadiah umum yang wajib diberikan sebelum hadiah utama dibuka kembali."
            ]);
        } else {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Stok hadiah cabang ini sudah habis.']);
        }
        exit;
    }

    $ticket = random_int(1, $totalWeight);
    $selected = null;

    foreach ($pool as $candidate) {
        $ticket -= $candidate['weight'];
        if ($ticket <= 0) {
            $selected = $candidate['row'];
            break;
        }
    }

    if (!$selected) {
        throw new RuntimeException('Gagal memilih hadiah.');
    }

    $rewardNo = (int) $selected['no'];

    $updateStock = $conn->prepare("
        UPDATE tb_hadiah
        SET qty = qty - 1
        WHERE no = ? AND id_permainan = ? AND qty > 0
    ");
    $updateStock->bind_param('ii', $rewardNo, $gameId);
    $updateStock->execute();

    if ($updateStock->affected_rows !== 1) {
        throw new RuntimeException('Stok berubah saat proses klaim.');
    }
    $updateStock->close();

    $history = $conn->prepare("
        INSERT INTO tb_riwayat_hadiah (id_permainan, id_hadiah, nama_hadiah, kategori)
        VALUES (?, ?, ?, ?)
    ");
    $history->bind_param('iiss', $gameId, $rewardNo, $selected['nama_hadiah'], $selected['kategori']);
    $history->execute();
    $history->close();

    // Semua kategori utama dihitung, termasuk voucher yang berkategori utama.
    if ($sisaNonUtamaWajib > 0) {
        $utamaBeruntun = 0;
        $sisaNonUtamaWajib--;
    } elseif ($selected['kategori'] === 'utama') {
        $utamaBeruntun++;
        if ($utamaBeruntun >= 3) {
            $utamaBeruntun = 0;
            $sisaNonUtamaWajib = 5;
        }
    } else {
        $utamaBeruntun = 0;
    }

    $stateUpdate = $conn->prepare("
        UPDATE tb_permainan
        SET utama_beruntun = ?, sisa_non_utama_wajib = ?
        WHERE id_permainan = ?
    ");
    $stateUpdate->bind_param('iii', $utamaBeruntun, $sisaNonUtamaWajib, $gameId);
    $stateUpdate->execute();
    $stateUpdate->close();

    $conn->commit();
    $transactionStarted = false;

    echo json_encode([
        'success' => true,
        'data' => [
            'no' => $rewardNo,
            'nama_hadiah' => $selected['nama_hadiah'],
            'kategori' => $selected['kategori']
        ],
        'streak' => [
            'utama_beruntun' => $utamaBeruntun,
            'sisa_non_utama_wajib' => $sisaNonUtamaWajib
        ]
    ]);
} catch (Throwable $e) {
    if ($transactionStarted) {
        $conn->rollback();
    }

    error_log('Klaim hadiah gagal: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Hadiah gagal diklaim. Coba sekali lagi.']);
}
