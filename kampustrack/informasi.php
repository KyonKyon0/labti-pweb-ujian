<?php
require_once __DIR__ . '/auth/cek_session.php';

$tautan = [
    [
        'nama' => 'Repository GitHub',
        'url'  => 'https://github.com/KyonKyon0/labti-pweb-ujian',
    ],
    [
        'nama' => 'Google Drive',
        'url'  => 'https://drive.google.com/',
    ],
    [
        'nama' => 'Tencent Cloud MySql (Default)',
        'url'  => 'http://129.226.82.190/phpmyadmin/',
    ],
    [
        'nama' => 'ODC Cloud MySql',
        'url'  => 'https://mysql-odc.oscartambunan.my.id/',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi — KampusTrack</title>
    <link rel="stylesheet" href="assets/style.css?v=4">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">KampusTrack</a>
        <div class="nav-links">
            <a href="index.php">Tugas</a>
            <a href="matkul.php">Mata Kuliah</a>
            <a href="informasi.php" class="active">Informasi</a>
        </div>
        <div class="nav-user">
            <span><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></span>
            <a href="auth/logout.php" class="btn btn-logout">Logout</a>
        </div>
    </nav>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>Informasi</h1>
            </div>
        </div>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Layanan</th>
                            <th>Tautan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tautan as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><strong><?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <a
                                        href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn btn-edit btn-sm"
                                    >Buka</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
