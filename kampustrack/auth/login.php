<?php
session_start();
if (!empty($_SESSION['user_id'])) { header('Location: ../index.php'); exit; }

$SKIP_AUTO_CONNECT = true;
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$username = '';
$selected = $activeProfile;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected = $_POST['db_profile'] ?? array_key_first($DB_PROFILES);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    [$conn, $dbError] = connect_db($selected, $DB_PROFILES);
    if (!$conn) {
        $error = $dbError;
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id, username, password_hash, nama_lengkap FROM users WHERE username = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['db_profile'] = $selected;
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            header('Location: ../index.php');
            exit;
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — KampusTrack</title>
    <link rel="stylesheet" href="../assets/style.css?v=4">
</head>
<body class="login-page">
    <div class="login-card">
        <h1>KampusTrack</h1>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="POST" class="form-stack">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Server</label>
                <select name="db_profile">
                    <?php foreach ($DB_PROFILES as $key => $cfg): ?>
                        <option value="<?= $key ?>" <?= $selected === $key ? 'selected' : '' ?>><?= htmlspecialchars($cfg['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-confirm">Masuk</button>
        </form>
    </div>
</body>
</html>
