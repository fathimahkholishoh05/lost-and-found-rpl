
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';
wajibRole('user');

$error = '';
$ok = '';

$pelapor_id = $_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama_barang'] ?? '');
    $status = $_POST['status'] ?? '';
    $lokasi = trim($_POST['lokasi'] ?? '');
    $tanggal = $_POST['tanggal'] ?? '';
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $foto = '';

    if (
        $nama === '' ||
        !in_array($status, ['Hilang', 'Ditemukan'], true) ||
        $lokasi === '' ||
        $tanggal === ''
    ) {
        $error = 'Lengkapi semua kolom wajib.';

    } elseif ($tanggal > date('Y-m-d')) {
        $error = 'Tanggal kejadian tidak boleh melebihi hari ini.';

    } else {

        // Proses upload foto
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Terjadi kesalahan saat mengunggah foto.';

            } else {

                $ext = strtolower(
                    pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION)
                );

                $allowed = ['jpg', 'jpeg', 'png', 'webp'];

                if (
                    !in_array($ext, $allowed, true) ||
                    $_FILES['foto']['size'] > 4 * 1024 * 1024
                ) {
                    $error = 'Foto harus JPG, PNG, atau WEBP dan maksimal 4 MB.';

                } else {

                    if (!is_dir(__DIR__ . '/uploads')) {
                        mkdir(__DIR__ . '/uploads', 0755, true);
                    }

                    $foto = 'barang_' . bin2hex(random_bytes(8)) . '.' . $ext;

                    if (!move_uploaded_file(
                        $_FILES['foto']['tmp_name'],
                        __DIR__ . '/uploads/' . $foto
                    )) {
                        $error = 'Gagal mengunggah foto.';
                    }
                }
            }
        }

        // Simpan laporan ke database
        if (!$error) {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO barang
                (
                    nama_barang,
                    status,
                    lokasi,
                    tanggal_lapor,
                    deskripsi,
                    foto,
                    pelapor_id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$stmt) {
                $error = 'Query gagal: ' . mysqli_error($conn);

            } else {

                mysqli_stmt_bind_param(
                    $stmt,
                    'ssssssi',
                    $nama,
                    $status,
                    $lokasi,
                    $tanggal,
                    $deskripsi,
                    $foto,
                    $pelapor_id
                );

                if (mysqli_stmt_execute($stmt)) {
                    $ok = 'Laporan berhasil dikirim.';
                } else {
                    $error = 'Gagal menyimpan laporan: ' .
                        mysqli_stmt_error($stmt);
                }

                mysqli_stmt_close($stmt);

                // Hapus foto jika penyimpanan database gagal
                if ($error && $foto !== '' && file_exists(__DIR__ . '/uploads/' . $foto)) {
                    unlink(__DIR__ . '/uploads/' . $foto);
                }
            }
        }
    }
}

$active = 'laporan';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Laporan</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <?php require_once __DIR__ . '/topbar.php'; ?>

    <div class="welcome">
        <div>
            <div class="eyebrow">FORMULIR PELAPORAN</div>
            <h1>Laporkan Barang</h1>
            <p>Isi informasi barang hilang atau barang yang ditemukan.</p>
        </div>

        <div class="welcome-art">📝</div>
    </div>

    <div class="panel">

        <?php if ($error): ?>
            <div class="alert error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($ok): ?>
            <div class="alert ok">
                <?= e($ok) ?>
                <a href="dashboard_user.php">
                    <b>Lihat dashboard</b>
                </a>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">

            <div class="form-grid">

                <div class="field">
                    <label>Nama barang *</label>
                    <input
                        name="nama_barang"
                        required
                        placeholder="Contoh: Dompet hitam"
                        value="<?= e($_POST['nama_barang'] ?? '') ?>"
                    >
                </div>

                <div class="field">
                    <label>Jenis laporan *</label>
                    <select name="status" required>
                        <option value="">Pilih jenis laporan</option>
                        <option value="Hilang"
                            <?= ($_POST['status'] ?? '') === 'Hilang' ? 'selected' : '' ?>>
                            Hilang
                        </option>
                        <option value="Ditemukan"
                            <?= ($_POST['status'] ?? '') === 'Ditemukan' ? 'selected' : '' ?>>
                            Ditemukan
                        </option>
                    </select>
                </div>

                <div class="field">
                    <label>Lokasi kejadian *</label>
                    <input
                        name="lokasi"
                        required
                        placeholder="Gedung / ruangan / area"
                        value="<?= e($_POST['lokasi'] ?? '') ?>"
                    >
                </div>

                <div class="field">
                    <label>Tanggal kejadian *</label>
                    <input
                        type="date"
                        name="tanggal"
                        required
                        max="<?= date('Y-m-d') ?>"
                        value="<?= e($_POST['tanggal'] ?? '') ?>"
                    >
                </div>

                <div class="field">
                    <label>Foto barang (maks. 4 MB)</label>
                    <input
                        type="file"
                        name="foto"
                        accept=".jpg,.jpeg,.png,.webp"
                    >
                </div>

                <div class="field full">
                    <label>Deskripsi / ciri-ciri barang</label>
                    <textarea
                        name="deskripsi"
                        placeholder="Jelaskan warna, merek, ciri khusus, dan informasi lain..."
                    ><?= e($_POST['deskripsi'] ?? '') ?></textarea>
                </div>

            </div>

            <p style="margin-top:18px">
                <button class="btn" type="submit">
                    Kirim Laporan
                </button>

                <a class="btn light" href="dashboard_user.php">
                    Batal
                </a>
            </p>

        </form>

    </div>

</main>

</body>
</html>
