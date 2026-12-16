
<?php
require_once __DIR__ . '/config.php';
wajibRole('admin');

$error = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama_lengkap'] ?? '');
    $npm = trim($_POST['npm'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if (
        $nama === '' || $npm === '' || $email === '' ||
        $jurusan === '' || $kelas === '' ||
        $password === '' || $konfirmasi === ''
    ) {
        $error = 'Semua kolom wajib diisi.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';

    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sesuai.';

    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';

    } else {

        $cek = mysqli_prepare(
            $conn,
            "SELECT id FROM login WHERE npm = ? OR email = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($cek, 'ss', $npm, $email);
        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {
            $error = 'NPM atau email sudah terdaftar.';

        } else {

            mysqli_begin_transaction($conn);

            try {

                $hash = password_hash($password, PASSWORD_DEFAULT);

                // Membuat akun mahasiswa
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO login (npm, email, password, role)
                     VALUES (?, ?, ?, 'user')"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'sss',
                    $npm,
                    $email,
                    $hash
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Gagal menyimpan akun.');
                }

                $user_id = mysqli_insert_id($conn);

                // Menyimpan profil mahasiswa
                $stmtProfil = mysqli_prepare(
                    $conn,
                    "INSERT INTO profil
                    (user_id, nama_lengkap, jurusan, kelas)
                    VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmtProfil,
                    'isss',
                    $user_id,
                    $nama,
                    $jurusan,
                    $kelas
                );

                if (!mysqli_stmt_execute($stmtProfil)) {
                    throw new Exception('Gagal menyimpan profil.');
                }

                mysqli_commit($conn);

                header('Location: daftar.php?berhasil=1');
                exit;

            } catch (Exception $e) {

                mysqli_rollback($conn);
                $error = 'Pembuatan akun gagal. Silakan coba kembali.';

            }
        }

        mysqli_stmt_close($cek);
    }
}

if (isset($_GET['berhasil'])) {
    $ok = 'Akun mahasiswa berhasil dibuat.';
}

$active = 'tambah_mahasiswa';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Mahasiswa</title>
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

            <h2>Tambah Akun Mahasiswa</h2>
            <p>Lengkapi data mahasiswa untuk membuat akun.</p>

            <?php if ($error): ?>
                <div class="alert error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($ok): ?>
                <div class="alert ok">
                    <?= e($ok) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="field">
                    <label>Nama Lengkap</label>
                    <input
                        type="text"
                        name="nama_lengkap"
                        value="<?= e($_POST['nama_lengkap'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>NPM</label>
                    <input
                        type="text"
                        name="npm"
                        value="<?= e($_POST['npm'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>Email</label>
                    <input
                        type="email"
                        name="email"
                        value="<?= e($_POST['email'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>Jurusan</label>
                    <input
                        type="text"
                        name="jurusan"
                        value="<?= e($_POST['jurusan'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>Kelas</label>
                    <input
                        type="text"
                        name="kelas"
                        value="<?= e($_POST['kelas'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>Password</label>
                    <input
                        type="password"
                        name="password"
                        required
                    >
                </div>

                <div class="field">
                    <label>Konfirmasi Password</label>
                    <input
                        type="password"
                        name="konfirmasi_password"
                        required
                    >
                </div>

                <button type="submit" class="btn">
                    Buat Akun Mahasiswa
                </button>

            </form>

            <div class="auth-links">
                <a href="dashboard_admin.php">
                    ← Kembali ke Dashboard Admin
                </a>
            </div>

        </div>

    </div>

</div>

</body>
</html>
