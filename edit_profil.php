
<?php
require_once __DIR__ . '/config.php';

wajibRole('user');

$user_id = $_SESSION['id'];
$pesan = '';
$jenis_pesan = 'ok';

// Proses ketika tombol Simpan ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $no_telepon = trim($_POST['no_telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if (
        $nama === '' ||
        $email === '' ||
        $jurusan === '' ||
        $kelas === ''
    ) {
        $pesan = 'Nama, email, jurusan, dan kelas wajib diisi.';
        $jenis_pesan = 'error';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
        $jenis_pesan = 'error';

    } else {

        // Periksa apakah email sudah digunakan akun lain
        $stmtCek = mysqli_prepare(
            $conn,
            "SELECT id FROM login WHERE email = ? AND id != ?"
        );

        mysqli_stmt_bind_param($stmtCek, "si", $email, $user_id);
        mysqli_stmt_execute($stmtCek);

        $hasilCek = mysqli_stmt_get_result($stmtCek);

        if (mysqli_num_rows($hasilCek) > 0) {
            $pesan = 'Email sudah digunakan oleh akun lain.';
            $jenis_pesan = 'error';

        } else {

            mysqli_begin_transaction($conn);

            try {
                // Update email pada tabel login
                $stmtLogin = mysqli_prepare(
                    $conn,
                    "UPDATE login SET email = ? WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmtLogin,
                    "si",
                    $email,
                    $user_id
                );

                if (!mysqli_stmt_execute($stmtLogin)) {
                    throw new Exception(mysqli_stmt_error($stmtLogin));
                }

                // Update data pada tabel profil
                $stmtProfil = mysqli_prepare(
                    $conn,
                    "UPDATE profil
                     SET nama_lengkap = ?,
                         jurusan = ?,
                         kelas = ?,
                         no_telepon = ?,
                         alamat = ?
                     WHERE user_id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmtProfil,
                    "sssssi",
                    $nama,
                    $jurusan,
                    $kelas,
                    $no_telepon,
                    $alamat,
                    $user_id
                );

                if (!mysqli_stmt_execute($stmtProfil)) {
                    throw new Exception(mysqli_stmt_error($stmtProfil));
                }

                mysqli_commit($conn);

                // Perbarui nama di session
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;

                header('Location: profil.php?updated=1');
                exit;

            } catch (Exception $e) {
                mysqli_rollback($conn);

                $pesan = 'Gagal memperbarui profil. ' . $e->getMessage();
                $jenis_pesan = 'error';
            }
        }
    }
}

// Ambil data profil terbaru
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
                <p>Kelola informasi data diri akun kamu.</p>
            </div>
        </section>

        <section class="panel">

            <h2>Informasi Pribadi</h2>
            <p>Pastikan data diri kamu sudah sesuai.</p>

            <?php if ($pesan !== ''): ?>
                <div class="alert <?= e($jenis_pesan) ?>">
                    <?= e($pesan) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="edit_profil.php">

                <div class="form-grid">

                    <div class="field">
                        <label>NPM</label>
                        <input
                            type="text"
                            value="<?= e($profil['npm']) ?>"
                            readonly
                        >
                    </div>

                    <div class="field">
                        <label>Nama Lengkap *</label>
                        <input
                            type="text"
                            name="nama_lengkap"
                            value="<?= e($profil['nama_lengkap']) ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Email *</label>
                        <input
                            type="email"
                            name="email"
                            value="<?= e($profil['email']) ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Jurusan *</label>
                        <input
                            type="text"
                            name="jurusan"
                            value="<?= e($profil['jurusan']) ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Kelas *</label>
                        <input
                            type="text"
                            name="kelas"
                            value="<?= e($profil['kelas']) ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Nomor Telepon</label>
                        <input
                            type="text"
                            name="no_telepon"
                            value="<?= e($profil['no_telepon']) ?>"
                            placeholder="Masukkan nomor telepon"
                        >
                    </div>

                    <div class="field">
                        <label>Alamat</label>
                        <textarea
                            name="alamat"
                            rows="4"
                            placeholder="Masukkan alamat lengkap"
                        ><?= e($profil['alamat']) ?></textarea>
                    </div>

                </div>

                <button type="submit" class="btn">
                    Simpan Perubahan
                </button>

            </form>

        </section>

    </main>

</body>
</html>
                