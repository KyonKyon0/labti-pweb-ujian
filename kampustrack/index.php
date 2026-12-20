<?php
require_once __DIR__ . '/auth/cek_session.php';
require_once __DIR__ . '/config/koneksi.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id_mk = (int) ($_POST['id_mk'] ?? 0);
        $judul = trim($_POST['judul_tugas'] ?? '');
        $desk = trim($_POST['deskripsi'] ?? '');
        $deadline = $_POST['deadline'] ?? '';
        $prio = in_array($_POST['prioritas'] ?? '', ['Tinggi', 'Sedang', 'Rendah'], true) ? $_POST['prioritas'] : 'Sedang';
        $status = in_array($_POST['status'] ?? '', ['Belum', 'Proses', 'Selesai'], true) ? $_POST['status'] : 'Belum';

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, 'INSERT INTO tugas (id_mk, judul_tugas, deskripsi, deadline, prioritas, status) VALUES (?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'isssss', $id_mk, $judul, $desk, $deadline, $prio, $status);
            $_SESSION['flash'] = mysqli_stmt_execute($stmt) ? ['success', 'Tugas ditambahkan.'] : ['error', 'Gagal menambah tugas.'];
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, 'UPDATE tugas SET id_mk=?, judul_tugas=?, deskripsi=?, deadline=?, prioritas=?, status=? WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'isssssi', $id_mk, $judul, $desk, $deadline, $prio, $status, $id);
            $_SESSION['flash'] = mysqli_stmt_execute($stmt) ? ['success', 'Tugas diperbarui.'] : ['error', 'Gagal memperbarui tugas.'];
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, 'DELETE FROM tugas WHERE id=?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        $_SESSION['flash'] = mysqli_stmt_execute($stmt) ? ['success', 'Tugas dihapus.'] : ['error', 'Gagal menghapus tugas.'];
    }
    header('Location: index.php');
    exit;
}

$matkulList = mysqli_fetch_all(mysqli_query($conn, 'SELECT id, kode_mk, nama_mk FROM mata_kuliah ORDER BY kode_mk'), MYSQLI_ASSOC);
$tugasList = mysqli_fetch_all(mysqli_query($conn, 'SELECT t.*, mk.kode_mk, mk.nama_mk, mk.warna_label FROM tugas t JOIN mata_kuliah mk ON mk.id = t.id_mk ORDER BY t.deadline ASC'), MYSQLI_ASSOC);

$selesai = count(array_filter($tugasList, fn($t) => $t['status'] === 'Selesai'));
$proses  = count(array_filter($tugasList, fn($t) => $t['status'] === 'Proses'));
$tinggi  = count(array_filter($tugasList, fn($t) => $t['prioritas'] === 'Tinggi' && $t['status'] !== 'Selesai'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Tugas — KampusTrack</title>
    <link rel="stylesheet" href="assets/style.css?v=4">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">KampusTrack</a>
        <div class="nav-links">
            <a href="index.php" class="active">Tugas</a>
            <a href="matkul.php">Mata Kuliah</a>
            <a href="informasi.php">Informasi</a>
        </div>
        <div class="nav-user">
            <span><?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="auth/logout.php" class="btn btn-logout btn-sm">Logout</a>
        </div>
    </nav>

    <main class="container">
        <div class="page-header">
            <h1>Dashboard Tugas</h1>
            <button type="button" class="btn btn-confirm" data-open-modal="modalTugas" data-title="Tambah Tugas"
                onclick="tugas_aksi.value='tambah'; tugas_id.value='';" <?= empty($matkulList) ? 'disabled' : '' ?>>Tambah</button>
        </div>

        <section class="stats-grid">
            <div class="stat-card"><div class="stat-label">Total Tugas</div><div class="stat-value"><?= count($tugasList) ?></div></div>
            <div class="stat-card"><div class="stat-label">Prioritas Tinggi</div><div class="stat-value"><?= $tinggi ?></div></div>
            <div class="stat-card"><div class="stat-label">Sedang Proses</div><div class="stat-value"><?= $proses ?></div></div>
            <div class="stat-card"><div class="stat-label">Selesai</div><div class="stat-value"><?= $selesai ?></div></div>
        </section>

        <?php if ($flash): ?><div class="alert alert-<?= $flash[0] ?>"><?= htmlspecialchars($flash[1]) ?></div><?php endif; ?>

        <div class="card">
            <table>
                <thead>
                    <tr><th>Mata Kuliah</th><th>Tugas</th><th>Deadline</th><th>Prioritas</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (!$tugasList): ?>
                        <tr><td colspan="6" class="empty-state">Belum ada tugas. Klik <strong>Tambah</strong>.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($tugasList as $t): ?>
                        <tr>
                            <td>
                                <span class="badge" style="background: <?= htmlspecialchars($t['warna_label']) ?>"><?= htmlspecialchars($t['kode_mk']) ?></span>
                                <div class="td-desc"><?= htmlspecialchars($t['nama_mk']) ?></div>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($t['judul_tugas']) ?></strong>
                                <?php if ($t['deskripsi']): ?><div class="td-desc"><?= nl2br(htmlspecialchars($t['deskripsi'])) ?></div><?php endif; ?>
                            </td>
                            <td><?= date('d M Y', strtotime($t['deadline'])) ?></td>
                            <td><span class="badge prio-<?= strtolower($t['prioritas']) ?>"><?= $t['prioritas'] ?></span></td>
                            <td><span class="badge status-<?= strtolower($t['status']) ?>"><?= $t['status'] ?></span></td>
                            <td>
                                <div class="td-actions">
                                    <button type="button" class="btn btn-edit btn-sm" data-edit-modal="modalTugas" data-title="Edit Tugas"
                                        data-field-aksi="edit" data-field-id="<?= $t['id'] ?>" data-field-id_mk="<?= $t['id_mk'] ?>"
                                        data-field-judul_tugas="<?= htmlspecialchars($t['judul_tugas']) ?>"
                                        data-field-deskripsi="<?= htmlspecialchars($t['deskripsi']) ?>"
                                        data-field-deadline="<?= $t['deadline'] ?>" data-field-prioritas="<?= $t['prioritas'] ?>"
                                        data-field-status="<?= $t['status'] ?>">Edit</button>
                                    <form method="POST" class="inline-form" data-confirm="Hapus tugas ini?">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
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

    <div class="modal" id="modalTugas">
        <div class="modal-content">
            <div class="modal-header"><h2 data-modal-title>Tambah Tugas</h2><button type="button" class="modal-close" data-close-modal>&times;</button></div>
            <form method="POST" class="form-stack">
                <input type="hidden" name="aksi" id="tugas_aksi" value="tambah">
                <input type="hidden" name="id" id="tugas_id">
                <div class="form-group">
                    <label>Mata Kuliah</label>
                    <select name="id_mk" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($matkulList as $mk): ?>
                            <option value="<?= $mk['id'] ?>"><?= htmlspecialchars($mk['kode_mk'] . ' — ' . $mk['nama_mk']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Judul Tugas</label><input type="text" name="judul_tugas" required></div>
                <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" rows="2"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>Deadline</label><input type="date" name="deadline" required></div>
                    <div class="form-group"><label>Prioritas</label><select name="prioritas"><option>Tinggi</option><option selected>Sedang</option><option>Rendah</option></select></div>
                </div>
                <div class="form-group"><label>Status</label><select name="status"><option selected>Belum</option><option>Proses</option><option>Selesai</option></select></div>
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
