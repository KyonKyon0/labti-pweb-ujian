<?php
require_once __DIR__ . '/auth/cek_session.php';
require_once __DIR__ . '/config/koneksi.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id_mk = (int) ($_POST['id_mk'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $isi = trim($_POST['isi'] ?? '');
        $tanggal_dibuat = trim($_POST['tanggal_dibuat'] ?? date('Y-m-d'));

        if ($id_mk <= 0 || $judul === '' || $isi === '') {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Mata kuliah, judul, dan isi catatan wajib diisi.'];
        } elseif ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, 'INSERT INTO catatan (id_mk, judul, isi, tanggal_dibuat) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'isss', $id_mk, $judul, $isi, $tanggal_dibuat);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Catatan berhasil ditambahkan.'];
            } else {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menambah catatan: ' . mysqli_error($conn)];
            }
            mysqli_stmt_close($stmt);
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, 'UPDATE catatan SET id_mk = ?, judul = ?, isi = ?, tanggal_dibuat = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'isssi', $id_mk, $judul, $isi, $tanggal_dibuat, $id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Catatan berhasil diperbarui.'];
            } else {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal memperbarui catatan: ' . mysqli_error($conn)];
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, 'DELETE FROM catatan WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Catatan berhasil dihapus.'];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menghapus catatan.'];
        }
        mysqli_stmt_close($stmt);
    }

    header('Location: catatan.php');
    exit;
}

$mkResult = mysqli_query($conn, 'SELECT id, kode_mk, nama_mk, warna_label FROM mata_kuliah ORDER BY kode_mk ASC');
$matkulList = $mkResult ? mysqli_fetch_all($mkResult, MYSQLI_ASSOC) : [];

$catatanResult = mysqli_query($conn, 'SELECT c.id, c.id_mk, c.judul, c.isi, c.tanggal_dibuat,
                                             mk.kode_mk, mk.nama_mk, mk.warna_label
                                      FROM catatan c
                                      INNER JOIN mata_kuliah mk ON mk.id = c.id_mk
                                      ORDER BY c.tanggal_dibuat DESC, c.id DESC');
$catatanList = $catatanResult ? mysqli_fetch_all($catatanResult, MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catatan Kuliah — KampusTrack</title>
    <link rel="stylesheet" href="assets/style.css?v=2">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">KampusTrack</a>
        <div class="nav-links">
            <a href="index.php">Tugas</a>
            <a href="matkul.php">Mata Kuliah</a>
            <a href="catatan.php" class="active">Catatan</a>
        </div>
        <div class="nav-user">
            <span><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></span>
            <a href="auth/logout.php" class="btn btn-logout">Logout</a>
        </div>
    </nav>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>Catatan Kuliah</h1>
            </div>
            <button
                type="button"
                class="btn btn-confirm"
                data-open-modal="modalCatatan"
                data-title="Tambah Catatan"
                onclick="document.getElementById('catatan_aksi').value='tambah'; document.getElementById('catatan_id').value='';"
                <?= empty($matkulList) ? 'disabled title="Tambahkan mata kuliah terlebih dahulu"' : '' ?>
            >+ Tambah Catatan</button>
        </div>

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
                            <th>Judul &amp; Isi Catatan</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($catatanList)): ?>
                            <tr>
                                <td colspan="4" class="empty-state">
                                    <?= empty($matkulList)
                                        ? 'Tambahkan data di halaman <strong>Mata Kuliah</strong> terlebih dahulu.'
                                        : 'Belum ada catatan. Klik <strong>+ Tambah Catatan</strong> untuk menambahkan.' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($catatanList as $c): ?>
                                <tr>
                                    <td>
                                        <span class="badge" style="background-color: <?= htmlspecialchars($c['warna_label'], ENT_QUOTES, 'UTF-8') ?>;">
                                            <?= htmlspecialchars($c['kode_mk'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <div class="td-desc"><?= htmlspecialchars($c['nama_mk'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($c['judul'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <div class="td-desc"><?= nl2br(htmlspecialchars($c['isi'], ENT_QUOTES, 'UTF-8')) ?></div>
                                    </td>
                                    <td style="white-space: nowrap;"><?= htmlspecialchars(date('d M Y', strtotime($c['tanggal_dibuat'])), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <div class="td-actions">
                                            <button
                                                type="button"
                                                class="btn btn-edit btn-sm"
                                                data-edit-modal="modalCatatan"
                                                data-title="Edit Catatan"
                                                data-field-aksi="edit"
                                                data-field-id="<?= (int) $c['id'] ?>"
                                                data-field-id_mk="<?= (int) $c['id_mk'] ?>"
                                                data-field-judul="<?= htmlspecialchars($c['judul'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-field-isi="<?= htmlspecialchars($c['isi'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-field-tanggal_dibuat="<?= htmlspecialchars($c['tanggal_dibuat'], ENT_QUOTES, 'UTF-8') ?>"
                                            >Edit</button>
                                            <form
                                                method="POST"
                                                action="catatan.php"
                                                class="inline-form"
                                                data-confirm="Yakin ingin menghapus catatan '<?= htmlspecialchars($c['judul'], ENT_QUOTES, 'UTF-8') ?>'?"
                                            >
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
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

    <div class="modal" id="modalCatatan">
        <div class="modal-content">
            <div class="modal-header">
                <h2 data-modal-title>Tambah Catatan</h2>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>
            <form method="POST" action="catatan.php" class="form-stack">
                <input type="hidden" name="aksi" id="catatan_aksi" value="tambah">
                <input type="hidden" name="id" id="catatan_id" value="">

                <div class="form-row">
                    <div class="form-group">
                        <label for="c_id_mk">Mata Kuliah</label>
                        <select id="c_id_mk" name="id_mk" required>
                            <option value="">-- Pilih Mata Kuliah --</option>
                            <?php foreach ($matkulList as $mk): ?>
                                <option value="<?= (int) $mk['id'] ?>">
                                    <?= htmlspecialchars($mk['kode_mk'] . ' — ' . $mk['nama_mk'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tanggal_dibuat">Tanggal</label>
                        <input type="date" id="tanggal_dibuat" name="tanggal_dibuat" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="judul">Judul Catatan</label>
                    <input type="text" id="judul" name="judul" maxlength="150" placeholder="Contoh: Ringkasan Normalisasi 3NF" required>
                </div>

                <div class="form-group">
                    <label for="isi">Isi Catatan</label>
                    <textarea id="isi" name="isi" rows="5" placeholder="Tulis poin-poin penting perkuliahan..." required></textarea>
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
