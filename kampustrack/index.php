<?php
require_once __DIR__ . '/auth/cek_session.php';
require_once __DIR__ . '/config/koneksi.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id_mk = (int) ($_POST['id_mk'] ?? 0);
        $judul_tugas = trim($_POST['judul_tugas'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $deadline = trim($_POST['deadline'] ?? '');
        $prioritas = $_POST['prioritas'] ?? 'Sedang';
        $status = $_POST['status'] ?? 'Belum';

        $validPrioritas = ['Tinggi', 'Sedang', 'Rendah'];
        $validStatus = ['Belum', 'Proses', 'Selesai'];

        if (!in_array($prioritas, $validPrioritas, true)) $prioritas = 'Sedang';
        if (!in_array($status, $validStatus, true)) $status = 'Belum';

        if ($id_mk <= 0 || $judul_tugas === '' || $deadline === '') {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Mata kuliah, judul tugas, dan deadline wajib diisi.'];
        } elseif ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, 'INSERT INTO tugas (id_mk, judul_tugas, deskripsi, deadline, prioritas, status) VALUES (?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'isssss', $id_mk, $judul_tugas, $deskripsi, $deadline, $prioritas, $status);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Tugas berhasil ditambahkan.'];
            } else {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menambah tugas: ' . mysqli_error($conn)];
            }
            mysqli_stmt_close($stmt);
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, 'UPDATE tugas SET id_mk = ?, judul_tugas = ?, deskripsi = ?, deadline = ?, prioritas = ?, status = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'isssssi', $id_mk, $judul_tugas, $deskripsi, $deadline, $prioritas, $status, $id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Tugas berhasil diperbarui.'];
            } else {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal memperbarui tugas: ' . mysqli_error($conn)];
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, 'DELETE FROM tugas WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Tugas berhasil dihapus.'];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menghapus tugas.'];
        }
        mysqli_stmt_close($stmt);
    }

    header('Location: index.php');
    exit;
}

$mkResult = mysqli_query($conn, 'SELECT id, kode_mk, nama_mk, warna_label FROM mata_kuliah ORDER BY kode_mk ASC');
$matkulList = $mkResult ? mysqli_fetch_all($mkResult, MYSQLI_ASSOC) : [];

$tugasResult = mysqli_query($conn, 'SELECT t.id, t.id_mk, t.judul_tugas, t.deskripsi, t.deadline, t.prioritas, t.status,
                                           mk.kode_mk, mk.nama_mk, mk.warna_label
                                    FROM tugas t
                                    INNER JOIN mata_kuliah mk ON mk.id = t.id_mk
                                    ORDER BY t.deadline ASC, t.id DESC');
$tugasList = $tugasResult ? mysqli_fetch_all($tugasResult, MYSQLI_ASSOC) : [];

$totalTugas = count($tugasList);
$totalSelesai = 0;
$totalProses = 0;
$totalTinggi = 0;
foreach ($tugasList as $item) {
    if ($item['status'] === 'Selesai') $totalSelesai++;
    if ($item['status'] === 'Proses') $totalProses++;
    if ($item['prioritas'] === 'Tinggi' && $item['status'] !== 'Selesai') $totalTinggi++;
}

$prioClass = ['Tinggi' => 'prio-tinggi', 'Sedang' => 'prio-sedang', 'Rendah' => 'prio-rendah'];
$statusClass = ['Belum' => 'status-belum', 'Proses' => 'status-proses', 'Selesai' => 'status-selesai'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Tugas — KampusTrack</title>
    <link rel="stylesheet" href="assets/style.css?v=2">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">KampusTrack</a>
        <div class="nav-links">
            <a href="index.php" class="active">Tugas</a>
            <a href="matkul.php">Mata Kuliah</a>
            <a href="catatan.php">Catatan</a>
        </div>
        <div class="nav-user">
            <span><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></span>
            <a href="auth/logout.php" class="btn btn-logout">Logout</a>
        </div>
    </nav>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>Dashboard Tugas</h1>
            </div>
            <button
                type="button"
                class="btn btn-confirm"
                data-open-modal="modalTugas"
                data-title="Tambah Tugas"
                onclick="document.getElementById('tugas_aksi').value='tambah'; document.getElementById('tugas_id').value='';"
                <?= empty($matkulList) ? 'disabled title="Tambahkan mata kuliah terlebih dahulu"' : '' ?>
            >+ Tambah Tugas</button>
        </div>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Tugas</div>
                <div class="stat-value"><?= $totalTugas ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Prioritas Tinggi</div>
                <div class="stat-value"><?= $totalTinggi ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Sedang Proses</div>
                <div class="stat-value"><?= $totalProses ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Selesai</div>
                <div class="stat-value"><?= $totalSelesai ?></div>
            </div>
        </section>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
                <?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Mata Kuliah</th>
                            <th>Tugas</th>
                            <th>Deadline</th>
                            <th>Prioritas</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tugasList)): ?>
                            <tr>
                                <td colspan="6" class="empty-state">
                                    <?= empty($matkulList)
                                        ? 'Tambahkan data di halaman <strong>Mata Kuliah</strong> terlebih dahulu.'
                                        : 'Belum ada tugas. Klik <strong>+ Tambah Tugas</strong> untuk menambahkan.' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tugasList as $t): ?>
                                <tr>
                                    <td>
                                        <span class="badge" style="background-color: <?= htmlspecialchars($t['warna_label'], ENT_QUOTES, 'UTF-8') ?>;">
                                            <?= htmlspecialchars($t['kode_mk'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <div class="td-desc"><?= htmlspecialchars($t['nama_mk'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($t['judul_tugas'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if ($t['deskripsi'] !== ''): ?>
                                            <div class="td-desc"><?= nl2br(htmlspecialchars($t['deskripsi'], ENT_QUOTES, 'UTF-8')) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="white-space: nowrap;"><?= htmlspecialchars(date('d M Y', strtotime($t['deadline'])), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge <?= $prioClass[$t['prioritas']] ?? 'prio-sedang' ?>">
                                            <?= htmlspecialchars($t['prioritas'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $statusClass[$t['status']] ?? 'status-belum' ?>">
                                            <?= htmlspecialchars($t['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="td-actions">
                                            <button
                                                type="button"
                                                class="btn btn-edit btn-sm"
                                                data-edit-modal="modalTugas"
                                                data-title="Edit Tugas"
                                                data-field-aksi="edit"
                                                data-field-id="<?= (int) $t['id'] ?>"
                                                data-field-id_mk="<?= (int) $t['id_mk'] ?>"
                                                data-field-judul_tugas="<?= htmlspecialchars($t['judul_tugas'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-field-deskripsi="<?= htmlspecialchars($t['deskripsi'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-field-deadline="<?= htmlspecialchars($t['deadline'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-field-prioritas="<?= htmlspecialchars($t['prioritas'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-field-status="<?= htmlspecialchars($t['status'], ENT_QUOTES, 'UTF-8') ?>"
                                            >Edit</button>
                                            <form
                                                method="POST"
                                                action="index.php"
                                                class="inline-form"
                                                data-confirm="Yakin ingin menghapus tugas '<?= htmlspecialchars($t['judul_tugas'], ENT_QUOTES, 'UTF-8') ?>'?"
                                            >
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div class="modal" id="modalTugas">
        <div class="modal-content">
            <div class="modal-header">
                <h2 data-modal-title>Tambah Tugas</h2>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>
            <form method="POST" action="index.php" class="form-stack">
                <input type="hidden" name="aksi" id="tugas_aksi" value="tambah">
                <input type="hidden" name="id" id="tugas_id" value="">

                <div class="form-group">
                    <label for="id_mk">Mata Kuliah</label>
                    <select id="id_mk" name="id_mk" required>
                        <option value="">-- Pilih Mata Kuliah --</option>
                        <?php foreach ($matkulList as $mk): ?>
                            <option value="<?= (int) $mk['id'] ?>">
                                <?= htmlspecialchars($mk['kode_mk'] . ' — ' . $mk['nama_mk'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="judul_tugas">Judul Tugas</label>
                    <input type="text" id="judul_tugas" name="judul_tugas" maxlength="150" placeholder="Contoh: Laporan Praktikum Pertemuan 5" required>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Detail singkat tugas (opsional)"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="deadline">Deadline</label>
                        <input type="date" id="deadline" name="deadline" required>
                    </div>
                    <div class="form-group">
                        <label for="prioritas">Prioritas</label>
                        <select id="prioritas" name="prioritas" required>
                            <option value="Tinggi">Tinggi</option>
                            <option value="Sedang" selected>Sedang</option>
                            <option value="Rendah">Rendah</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="Belum" selected>Belum</option>
                        <option value="Proses">Proses</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-confirm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/app.js"></script>
</body>
</html>
