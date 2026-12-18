<?php
session_start();
require 'config.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


$games = [];
$migrationReady = true;

try {
    $result = $conn->query("
        SELECT
            p.id_permainan,
            p.judul,
            p.nama_cabang,
            p.slug,
            p.status,
            p.created_at,
            COUNT(h.no) AS jumlah_jenis_hadiah,
            COALESCE(SUM(h.qty), 0) AS total_stok
        FROM tb_permainan p
        LEFT JOIN tb_hadiah h ON h.id_permainan = p.id_permainan
        GROUP BY
            p.id_permainan,
            p.judul,
            p.nama_cabang,
            p.slug,
            p.status,
            p.created_at
        ORDER BY p.created_at DESC, p.id_permainan DESC
    ");

    while ($row = $result->fetch_assoc()) {
        $games[] = $row;
    }
} catch (mysqli_sql_exception $e) {
    $migrationReady = false;
    error_log('Dashboard multi-cabang belum siap: ' . $e->getMessage());
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hi! Cayo | Kelola Permainan</title>
    <style>
        :root {
            font-family: Arial, Helvetica, sans-serif;
            color: #212529;
            background: #fff;
            font-synthesis: none;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #fff;
            color: #212529;
            font-size: 15px;
            line-height: 1.5;
        }

        button,
        input,
        select {
            font: inherit;
        }

        .container {
            width: min(1116px, calc(100% - 32px));
            margin: 26px auto 64px;
        }

        .site-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
        }

        .brand {
            color: #212529;
            font-size: 21px;
            font-weight: 700;
            letter-spacing: .2px;
        }

        .brand small {
            display: block;
            margin-top: 1px;
            color: #6c757d;
            font-size: 11px;
            font-weight: 400;
            letter-spacing: .7px;
        }

        .site-label {
            color: #6c757d;
            font-size: 13px;
        }

        .panel {
            overflow: hidden;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            background: #fff;
        }

        .panel-heading {
            padding: 8px 16px;
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            line-height: 1.5;
        }

        .panel-heading.primary {
            background: #0d6efd;
        }

        .panel-heading.info {
            background: #0dcaf0;
        }

        .panel-body {
            padding: 16px;
        }

        .field {
            min-width: 0;
            margin-bottom: 12px;
        }

        .field label {
            display: block;
            margin-bottom: 3px;
            color: #343a40;
            font-size: 14px;
        }

        .form-control {
            display: block;
            width: 100%;
            min-width: 0;
            height: 39px;
            padding: 7px 12px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            background: #fff;
            color: #212529;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .form-control::placeholder {
            color: #6c757d;
            opacity: 1;
        }

        .form-control:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, .15);
        }

        .identity-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 17px 0 9px;
        }

        .section-title h2 {
            margin: 0;
            font-size: 17px;
            font-weight: 600;
        }

        .section-title p {
            margin: 1px 0 0;
            color: #6c757d;
            font-size: 12px;
        }

        .gift-list {
            display: grid;
            gap: 8px;
        }

        .gift-row {
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) 120px minmax(140px, 1fr) 38px;
            gap: 8px;
            align-items: center;
        }

        .gift-row .form-control {
            height: 38px;
        }

        .btn {
            display: inline-flex;
            min-height: 38px;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 7px 13px;
            border: 1px solid transparent;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            font-weight: 400;
            line-height: 1.4;
            white-space: nowrap;
            transition: background-color .15s ease, border-color .15s ease;
        }

        .btn-primary {
            border-color: #0d6efd;
            background: #0d6efd;
            color: #fff;
        }

        .btn-primary:hover {
            border-color: #0a58ca;
            background: #0b5ed7;
        }

        .btn-secondary {
            border-color: #6c757d;
            background: #6c757d;
            color: #fff;
        }

        .btn-secondary:hover {
            border-color: #565e64;
            background: #5c636a;
        }

        .btn-warning {
            border-color: #ffc107;
            background: #ffc107;
            color: #212529;
        }

        .btn-warning:hover {
            background: #ffca2c;
        }

        .btn-danger {
            border-color: #dc3545;
            background: #dc3545;
            color: #fff;
        }

        .btn-danger:hover {
            background: #bb2d3b;
        }

        .btn-sm {
            min-height: 32px;
            padding: 5px 10px;
            font-size: 13px;
        }

        .btn-remove {
            width: 38px;
            height: 38px;
            min-height: 38px;
            padding: 0;
            font-size: 20px;
        }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }

        .game-list {
            overflow: hidden;
            border: 1px solid #dee2e6;
            border-radius: 6px;
        }

        .game-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
        }

        .game-item:last-child {
            border-bottom: 0;
        }

        .game-name {
            margin: 0;
            color: #0d6efd;
            font-size: 15px;
            font-weight: 500;
        }

        .game-name a {
            color: inherit;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .game-name a:hover {
            color: #0a58ca;
        }

        .game-branch {
            margin-top: 2px;
            color: #6c757d;
            font-size: 13px;
        }

        .game-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 13px;
            margin-top: 6px;
            color: #6c757d;
            font-size: 12px;
        }

        .game-actions {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            gap: 6px;
        }

        .delete-form {
            display: inline-flex;
            margin: 0;
        }

        .status {
            display: inline-block;
            margin-bottom: 4px;
            padding: 2px 7px;
            border-radius: 4px;
            background: #d1e7dd;
            color: #0f5132;
            font-size: 11px;
            font-weight: 600;
        }

        .status.inactive {
            background: #e9ecef;
            color: #495057;
        }

        .empty {
            padding: 24px 15px;
            color: #6c757d;
            text-align: center;
        }

        .notice {
            margin-bottom: 20px;
            padding: 13px 15px;
            border: 1px solid #ffecb5;
            border-radius: 6px;
            background: #fff3cd;
            color: #664d03;
        }

        @media (max-width: 700px) {
            .container {
                width: min(100% - 22px, 1116px);
                margin-top: 16px;
            }

            .panel-body {
                padding: 13px;
            }

            .gift-row {
                grid-template-columns: minmax(0, 1fr) 86px 38px;
            }

            .gift-row select {
                grid-column: 1 / 3;
                grid-row: 2;
            }

            .gift-row .btn-remove {
                grid-column: 3;
                grid-row: 1 / 3;
                height: 84px;
            }

            .game-item {
                align-items: flex-start;
            }

            .game-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .game-actions .btn {
                width: 100%;
            }

            .game-actions .delete-form {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .identity-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .site-label {
                display: none;
            }

            .panel-heading {
                font-size: 18px;
            }

            .game-item {
                flex-direction: column;
                gap: 10px;
            }

            .game-actions {
                width: 100%;
                flex-direction: row;
            }

            .game-actions .btn {
                width: auto;
            }

            .game-meta {
                gap: 8px;
            }
        }
    </style>
</head>
<body>
    <main class="container">
        <header class="site-heading">
            <div class="brand">
                HI! CAYO
                <small>CLAW MACHINE MANAGER</small>
            </div>
            <div class="site-label">Pengelolaan permainan multi-cabang</div>
        </header>

        <?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
            <div class="notice" style="border-color:#badbcc;background:#d1e7dd;color:#0f5132;">
                Permainan beserta daftar hadiah dan riwayatnya berhasil dihapus.
            </div>
        <?php elseif (isset($_GET['delete_error'])): ?>
            <div class="notice">
                Permainan tidak dapat dihapus. Silakan muat ulang halaman dan coba lagi.
            </div>
        <?php endif; ?>

        <?php if (!$migrationReady): ?>
            <div class="notice">
                Database multi-cabang belum disiapkan. Backup database, lalu jalankan
                <strong>database-multi-cabang.sql</strong> melalui phpMyAdmin. Setelah itu muat ulang halaman ini.
            </div>
        <?php else: ?>
            <section class="panel">
                <div class="panel-heading primary">Buat Permainan Baru</div>
                <div class="panel-body">
                    <form action="save_game.php" method="POST">
                        <div class="identity-grid">
                            <div class="field">
                                <label for="judul">Judul Permainan</label>
                                <input
                                    class="form-control"
                                    id="judul"
                                    name="judul"
                                    maxlength="120"
                                    placeholder="Contoh: Hi! Cayo"
                                    required
                                >
                            </div>

                            <div class="field">
                                <label for="nama_cabang">Nama Cabang</label>
                                <input
                                    class="form-control"
                                    id="nama_cabang"
                                    name="nama_cabang"
                                    maxlength="160"
                                    placeholder="Contoh: Yomart Cibaduyut"
                                    required
                                >
                            </div>
                        </div>

                        <div class="section-title">
                            <div>
                                <h2>Daftar Hadiah</h2>
                                <p>Masukkan nama hadiah, jumlah stok, dan kategorinya.</p>
                            </div>
                        </div>

                        <div id="giftList" class="gift-list">
                            <div class="gift-row">
                                <input
                                    class="form-control"
                                    name="hadiah[0][nama_hadiah]"
                                    maxlength="255"
                                    placeholder="Nama Hadiah"
                                    required
                                >
                                <input
                                    class="form-control"
                                    name="hadiah[0][qty]"
                                    type="number"
                                    min="0"
                                    value="1"
                                    aria-label="Jumlah stok"
                                    required
                                >
                                <select class="form-control" name="hadiah[0][kategori]" aria-label="Kategori hadiah">
                                    <option value="umum">Hadiah Umum</option>
                                    <option value="utama">Hadiah Utama</option>
                                </select>
                                <button class="btn btn-danger btn-remove" type="button" onclick="removeGift(this)" aria-label="Hapus hadiah">&times;</button>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button class="btn btn-secondary" type="button" onclick="addGift()">+ Tambah Hadiah</button>
                            <button class="btn btn-primary" type="submit">Buat Permainan</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="panel">
                <div class="panel-heading info">Daftar Permainan</div>
                <div class="panel-body">
                    <?php if (!$games): ?>
                        <div class="empty">Belum ada permainan. Buat konfigurasi cabang pertama melalui formulir di atas.</div>
                    <?php else: ?>
                        <div class="game-list">
                            <?php foreach ($games as $game): ?>
                                <article class="game-item">
                                    <div class="game-info">
                                        <div class="game-name">
                                            <a href="game.php?id=<?= (int) $game['id_permainan'] ?>"><?= e($game['judul']) ?></a>
                                        </div>
                                        <div class="game-branch"><?= e($game['nama_cabang']) ?></div>
                                        <div class="game-meta">
                                            <span><?= (int) $game['jumlah_jenis_hadiah'] ?> jenis hadiah</span>
                                            <span><?= (int) $game['total_stok'] ?> total stok</span>
                                            <span><?= e($game['slug']) ?></span>
                                        </div>
                                    </div>

                                    <div class="game-actions">
                                        <span class="status <?= $game['status'] === 'aktif' ? '' : 'inactive' ?>">
                                            <?= $game['status'] === 'aktif' ? 'AKTIF' : 'NONAKTIF' ?>
                                        </span>
                                        <a class="btn btn-warning btn-sm" href="game.php?id=<?= (int) $game['id_permainan'] ?>#editModal">Atur Hadiah</a>
                                        <a class="btn btn-primary btn-sm" href="game.php?id=<?= (int) $game['id_permainan'] ?>">Mainkan</a>
                                        <form class="delete-form" action="delete_game.php" method="POST" onsubmit="return confirm('Hapus permainan ini? Seluruh daftar hadiah dan riwayatnya juga akan dihapus. Tindakan ini tidak bisa dibatalkan.');">
                                            <input type="hidden" name="id_permainan" value="<?= (int) $game['id_permainan'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <script>
        let giftIndex = 1;

        function addGift() {
            const row = document.createElement('div');
            row.className = 'gift-row';
            row.innerHTML =
                '<input class="form-control" name="hadiah[' + giftIndex + '][nama_hadiah]" maxlength="255" placeholder="Nama Hadiah" required>' +
                '<input class="form-control" name="hadiah[' + giftIndex + '][qty]" type="number" min="0" value="1" aria-label="Jumlah stok" required>' +
                '<select class="form-control" name="hadiah[' + giftIndex + '][kategori]" aria-label="Kategori hadiah"><option value="umum">Hadiah Umum</option><option value="utama">Hadiah Utama</option></select>' +
                '<button class="btn btn-danger btn-remove" type="button" onclick="removeGift(this)" aria-label="Hapus hadiah">&times;</button>';

            document.getElementById('giftList').appendChild(row);
            giftIndex++;
        }

        function removeGift(button) {
            const rows = document.querySelectorAll('#giftList .gift-row');

            if (rows.length <= 1) {
                rows[0].querySelector('input').value = '';
                rows[0].querySelectorAll('input')[1].value = '1';
                rows[0].querySelector('select').value = 'umum';
                return;
            }

            button.closest('.gift-row').remove();
        }
    </script>
</body>
</html>
