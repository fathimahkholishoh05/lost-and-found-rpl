
<?php
require_once __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $identitas = trim($_POST['identitas'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identitas === '' || $password === '') {

        $error = 'NPM/email dan password wajib diisi.';

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                l.id,
                l.npm,
                l.email,
                l.password,
                l.role,
                p.nama_lengkap
            FROM login l
            LEFT JOIN profil p ON l.id = p.user_id
            WHERE l.npm = ? OR l.email = ?
            LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $stmt,
            'ss',
            $identitas,
            $identitas
        );

        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($hasil);

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['id'] = $user['id'];
            $_SESSION['npm'] = $user['npm'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['nama'] = $user['nama_lengkap'] ?? 'Admin';
            $_SESSION['role'] = $user['role'];
            $_SESSION['email_npm'] = $user['npm'] ?? $user['email'];

            if ($user['role'] === 'admin') {
                header('Location: dashboard_admin.php');
            } else {
                header('Location: dashboard_user.php');
            }

            exit;

        } else {

            $error = 'NPM/email atau password salah.';

        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Lost & Found</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="auth">

    <div class="auth-cover">
        <h1>Lost & Found</h1>
        <h3>Universitas Indraprasta PGRI</h3>

        <p class="slogan">
            Temukan kembali barang yang berarti.
        </p>
    </div>

    <div class="auth-side">

        <div class="auth-form">

            <h2>Selamat Datang!</h2>
            <p>Silakan login untuk melanjutkan.</p>

            <?php if ($error): ?>
                <div class="alert error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="field">
                    <label>NPM atau Email</label>

                    <input
                        type="text"
                        name="identitas"
                        placeholder="Masukkan NPM atau email"
                        value="<?= e($_POST['identitas'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>Password</label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="btn">
                    Login
                </button>

            </form>

        </div>

    </div>

</div>

</body>
</html>
