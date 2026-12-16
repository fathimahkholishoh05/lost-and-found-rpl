
<?php
require_once __DIR__ . '/config.php';

wajibRole('user');

$user_id = $_SESSION['id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        l.npm,
        l.email,
        p.nama_lengkap,
        p.jurusan,
        p.kelas,
        p.no_telepon,
        p.alamat
     FROM login l
     JOIN profil p ON l.id = p.user_id
     WHERE l.id = ?
     LIMIT 1"
);

if (!$stmt) {
    die('Query profil gagal: ' . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$profil = mysqli_fetch_assoc($result);

if (!$profil) {
    die('Data profil tidak ditemukan.');
}

$active = 'profil';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="main">

        <?php require_once __DIR__ . '/topbar.php'; ?>

        <section class="section-head">
            <div>
                <div class="eyebrow">AKUN PENGGUNA</div>
                <h1>Profil Saya</h1>
                <p>Informasi data diri akun kamu.</p>
            </div>
        </section>

        <section class="panel">

            <div class="section-head">
                <div>
                    <h2>Informasi Pribadi</h2>
                    <p>Berikut adalah informasi akun kamu.</p>
                </div>

                <a href="edit_profil.php" class="btn">
                    ✎ Edit Profil
                </a>
            </div>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert ok">
                    Profil berhasil diperbarui.
                </div>
            <?php endif; ?>

            <div class="form-grid">

                <div class="field">
                    <label>Nama Lengkap</label>
                    <input type="text"
                        value="<?= e($profil['nama_lengkap']) ?>"
                        readonly>
                </div>

                <div class="field">
                    <label>NPM</label>
                    <input type="text"
                        value="<?= e($profil['npm']) ?>"
                        readonly>
                </div>

                <div class="field">
                    <label>Email</label>
                    <input type="text"
                        value="<?= e($profil['email']) ?>"
                        readonly>
                </div>

                <div class="field">
                    <label>Jurusan</label>
                    <input type="text"
                        value="<?= e($profil['jurusan']) ?>"
                        readonly>
                </div>

                <div class="field">
                    <label>Kelas</label>
                    <input type="text"
                        value="<?= e($profil['kelas']) ?>"
                        readonly>
                </div>

                <div class="field">
                    <label>Nomor Telepon</label>
                    <input type="text"
                        value="<?= e($profil['no_telepon'] ?: '-') ?>"
                        readonly>
                </div>

                <div class="field">
                    <label>Alamat</label>
                    <textarea rows="4" readonly><?= e($profil['alamat'] ?: '-') ?></textarea>
                </div>

            </div>

        </section>

    </main>

</body>
</html>
