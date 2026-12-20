<?php
require_once __DIR__ . '/auth/cek_session.php';
require_once __DIR__ . '/config/koneksi.php';

// Daftar 5 warna solid sederhana (Nama => Kode Hex)
$pilihanWarna = [
    'Biru'   => '#2563EB',
    'Hijau'  => '#16A34A',
    'Ungu'   => '#7C3AED',
    'Oranye' => '#D97706',
    'Merah'  => '#DC2626',
];

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah' || $aksi === 'edit') {
        $kode = trim($_POST['kode_mk'] ?? '');
        $nama = trim($_POST['nama_mk'] ?? '');
        $dosen = trim($_POST['dosen'] ?? '');
        $warna = in_array($_POST['warna_label'] ?? '', $pilihanWarna, true) ? $_POST['warna_label'] : '#2563EB';

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, 'INSERT INTO mata_kuliah (kode_mk, nama_mk, dosen, warna_label) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'ssss', $kode, $nama, $dosen, $warna);
            $_SESSION['flash'] = mysqli_stmt_execute($stmt) ? ['success', 'Mata kuliah ditambahkan.'] : ['error', 'Gagal menambah mata kuliah.'];
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, 'UPDATE mata_kuliah SET kode_mk=?, nama_mk=?, dosen=?, warna_label=? WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'ssssi', $kode, $nama, $dosen, $warna, $id);
            $_SESSION['flash'] = mysqli_stmt_execute($stmt) ? ['success', 'Mata kuliah diperbarui.'] : ['error', 'Gagal memperbarui mata kuliah.'];
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, 'DELETE FROM mata_kuliah WHERE id=?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        $_SESSION['flash'] = mysqli_stmt_execute($stmt) ? ['success', 'Mata kuliah dihapus.'] : ['error', 'Gagal menghapus mata kuliah.'];
    }
    header('Location: matkul.php');
    exit;
}

$sql = 'SELECT mk.*,
        (SELECT COUNT(*) FROM tugas t WHERE t.id_mk = mk.id) AS total_tugas
        FROM mata_kuliah mk ORDER BY mk.kode_mk';
$rows = mysqli_fetch_all(mysqli_query($conn, $sql), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mata Kuliah — KampusTrack</title>
    <link rel="stylesheet" href="assets/style.css?v=4">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">KampusTrack</a>
        <div class="nav-links">
            <a href="index.php">Tugas</a>
            <a href="matkul.php" class="active">Mata Kuliah</a>
            <a href="informasi.php">Informasi</a>
        </div>
        <div class="nav-user">
            <span><?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="auth/logout.php" class="btn btn-logout btn-sm">Logout</a>
        </div>
    </nav>

    <main class="container">
        <div class="page-header">
            <h1>Mata Kuliah</h1>
            <button type="button" class="btn btn-confirm" data-open-modal="modalMatkul" data-title="Tambah Mata Kuliah"
                onclick="mk_aksi.value='tambah'; mk_id.value='';">Tambah</button>
        </div>

        <?php if ($flash): ?><div class="alert alert-<?= $flash[0] ?>"><?= htmlspecialchars($flash[1]) ?></div><?php endif; ?>

        <div class="card">
            <table>
                <thead>
                    <tr><th>No</th><th>Kode</th><th>Mata Kuliah</th><th>Dosen</th><th>Total Tugas</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="6" class="empty-state">Belum ada mata kuliah. Klik <strong>Tambah</strong>.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $i => $mk): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><span class="badge" style="background: <?= htmlspecialchars($mk['warna_label']) ?>"><?= htmlspecialchars($mk['kode_mk']) ?></span></td>
                            <td><strong><?= htmlspecialchars($mk['nama_mk']) ?></strong></td>
                            <td><?= htmlspecialchars($mk['dosen']) ?></td>
                            <td><?= $mk['total_tugas'] ?> tugas</td>
                            <td>
                                <div class="td-actions">
                                    <button type="button" class="btn btn-edit btn-sm" data-edit-modal="modalMatkul" data-title="Edit Mata Kuliah"
                                        data-field-aksi="edit" data-field-id="<?= $mk['id'] ?>"
                                        data-field-kode_mk="<?= htmlspecialchars($mk['kode_mk']) ?>"
                                        data-field-nama_mk="<?= htmlspecialchars($mk['nama_mk']) ?>"
                                        data-field-dosen="<?= htmlspecialchars($mk['dosen']) ?>"
                                        data-field-warna_label="<?= htmlspecialchars(strtoupper($mk['warna_label'])) ?>">Edit</button>
                                    <form method="POST" class="inline-form" data-confirm="Hapus mata kuliah ini beserta tugas terkait?">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?= $mk['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <div class="modal" id="modalMatkul">
        <div class="modal-content">
            <div class="modal-header"><h2 data-modal-title>Tambah Mata Kuliah</h2><button type="button" class="modal-close" data-close-modal>&times;</button></div>
            <form method="POST" class="form-stack">
                <input type="hidden" name="aksi" id="mk_aksi" value="tambah">
                <input type="hidden" name="id" id="mk_id">
                <div class="form-row">
                    <div class="form-group"><label>Kode MK</label><input type="text" name="kode_mk" placeholder="IF301" required></div>
                    <div class="form-group">
                        <label>Warna Label</label>
                        <select name="warna_label">
                            <?php foreach ($pilihanWarna as $nama => $kode): ?>
                                <option value="<?= $kode ?>"><?= $nama ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Nama Mata Kuliah</label><input type="text" name="nama_mk" required></div>
                <div class="form-group"><label>Dosen Pengampu</label><input type="text" name="dosen" required></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-confirm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    <script src="assets/app.js?v=4"></script>
</body>
</html>
