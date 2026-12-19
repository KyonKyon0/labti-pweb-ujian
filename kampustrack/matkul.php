<?php
require_once __DIR__ . '/auth/cek_session.php';
require_once __DIR__ . '/config/koneksi.php';

// Pilihan warna solid sederhana (Nama => Kode Warna)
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
        $kode_mk = trim($_POST['kode_mk'] ?? '');
        $nama_mk = trim($_POST['nama_mk'] ?? '');
        $dosen = trim($_POST['dosen'] ?? '');
        $warna_label = $_POST['warna_label'] ?? '#2563EB';

        // Pastikan warna yang dipilih ada di daftar pilihan
        if (!in_array($warna_label, $pilihanWarna, true)) {
            $warna_label = '#2563EB';
        }

        if ($kode_mk === '' || $nama_mk === '' || $dosen === '') {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Semua field mata kuliah wajib diisi.'];
        } elseif ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, 'INSERT INTO mata_kuliah (kode_mk, nama_mk, dosen, warna_label) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'ssss', $kode_mk, $nama_mk, $dosen, $warna_label);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Mata kuliah berhasil ditambahkan.'];
            } else {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menambah mata kuliah: ' . mysqli_error($conn)];
            }
            mysqli_stmt_close($stmt);
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, 'UPDATE mata_kuliah SET kode_mk = ?, nama_mk = ?, dosen = ?, warna_label = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'ssssi', $kode_mk, $nama_mk, $dosen, $warna_label, $id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Mata kuliah berhasil diperbarui.'];
            } else {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal memperbarui mata kuliah: ' . mysqli_error($conn)];
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($conn, 'DELETE FROM mata_kuliah WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Mata kuliah (beserta tugas & catatan terkait) berhasil dihapus.'];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menghapus mata kuliah.'];
        }
        mysqli_stmt_close($stmt);
    }

    header('Location: matkul.php');
    exit;
}

$sql = 'SELECT mk.id, mk.kode_mk, mk.nama_mk, mk.dosen, mk.warna_label,
               (SELECT COUNT(*) FROM tugas t WHERE t.id_mk = mk.id) AS total_tugas,
               (SELECT COUNT(*) FROM catatan c WHERE c.id_mk = mk.id) AS total_catatan
        FROM mata_kuliah mk
        ORDER BY mk.kode_mk ASC';
$result = mysqli_query($conn, $sql);
$rows = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mata Kuliah — KampusTrack</title>
    <link rel="stylesheet" href="assets/style.css?v=2">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">KampusTrack</a>
        <div class="nav-links">
            <a href="index.php">Tugas</a>
            <a href="matkul.php" class="active">Mata Kuliah</a>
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
                <h1>Mata Kuliah</h1>
            </div>
            <button
                type="button"
                class="btn btn-confirm"
                data-open-modal="modalMatkul"
                data-title="Tambah Mata Kuliah"
                onclick="document.getElementById('mk_aksi').value='tambah'; document.getElementById('mk_id').value='';"
            >+ Tambah Mata Kuliah</button>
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
                            <th>No</th>
                            <th>Kode</th>
                            <th>Mata Kuliah</th>
                            <th>Dosen</th>
                            <th>Tugas / Catatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="6" class="empty-state">Belum ada mata kuliah. Klik tombol <strong>+ Tambah Mata Kuliah</strong> untuk memulai.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $i => $mk): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td>
                                        <span class="badge" style="background-color: <?= htmlspecialchars($mk['warna_label'], ENT_QUOTES, 'UTF-8') ?>;">
                                            <?= htmlspecialchars($mk['kode_mk'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><strong><?= htmlspecialchars($mk['nama_mk'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars($mk['dosen'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) $mk['total_tugas'] ?> tugas / <?= (int) $mk['total_catatan'] ?> catatan</td>
                                    <td>
                                        <div class="td-actions">
                                            <button
                                                type="button"
                                                class="btn btn-edit btn-sm"
                                                data-edit-modal="modalMatkul"
                                                data-title="Edit Mata Kuliah"
                                                data-field-aksi="edit"
                                                data-field-id="<?= (int) $mk['id'] ?>"
                                                data-field-kode_mk="<?= htmlspecialchars($mk['kode_mk'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-field-nama_mk="<?= htmlspecialchars($mk['nama_mk'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-field-dosen="<?= htmlspecialchars($mk['dosen'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-field-warna_label="<?= htmlspecialchars(strtoupper($mk['warna_label']), ENT_QUOTES, 'UTF-8') ?>"
                                            >Edit</button>
                                            <form
                                                method="POST"
                                                action="matkul.php"
                                                class="inline-form"
                                                data-confirm="Hapus mata kuliah '<?= htmlspecialchars($mk['nama_mk'], ENT_QUOTES, 'UTF-8') ?>'? Semua tugas & catatan terkait juga akan terhapus."
                                            >
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int) $mk['id'] ?>">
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

    <div class="modal" id="modalMatkul">
        <div class="modal-content">
            <div class="modal-header">
                <h2 data-modal-title>Tambah Mata Kuliah</h2>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>
            <form method="POST" action="matkul.php" class="form-stack">
                <input type="hidden" name="aksi" id="mk_aksi" value="tambah">
                <input type="hidden" name="id" id="mk_id" value="">

                <div class="form-row">
                    <div class="form-group">
                        <label for="kode_mk">Kode MK</label>
                        <input type="text" id="kode_mk" name="kode_mk" maxlength="20" placeholder="Contoh: IF301" required>
                    </div>
                    <div class="form-group">
                        <label for="warna_label">Warna Label</label>
                        <select id="warna_label" name="warna_label" required>
                            <?php foreach ($pilihanWarna as $nama => $kode): ?>
                                <option value="<?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="nama_mk">Nama Mata Kuliah</label>
                    <input type="text" id="nama_mk" name="nama_mk" maxlength="100" placeholder="Contoh: Pemrograman Web" required>
                </div>

                <div class="form-group">
                    <label for="dosen">Dosen Pengampu</label>
                    <input type="text" id="dosen" name="dosen" maxlength="100" placeholder="Contoh: Budi Santoso, M.Kom" required>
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
