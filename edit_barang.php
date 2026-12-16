
<?php
require_once __DIR__ . '/config.php';
wajibRole('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: barang.php');
    exit;
}

$error = '';
$active = 'barang';

// Mengambil data barang
$st = mysqli_prepare(
    $conn,
    "SELECT
        b.*,
        (
            SELECT COUNT(*)
            FROM klaim k
            WHERE k.barang_id = b.id
            AND k.status = 'Disetujui'
        ) AS sudah_diklaim
     FROM barang b
     WHERE b.id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($st, 'i', $id);
mysqli_stmt_execute($st);

$barang = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
mysqli_stmt_close($st);

if (!$barang) {
    header('Location: barang.php?edit=gagal');
    exit;
}

// Barang yang sudah diklaim atau sudah ditemukan
// tidak boleh diubah statusnya agar data tetap konsisten.
$statusTerkunci = (int)$barang['sudah_diklaim'] > 0
    || $barang['status'] === 'Sudah Ditemukan';

// Nilai awal form
$namaBarang = $barang['nama_barang'];
$statusBarang = $barang['status'];
$kategori = $barang['kategori'] ?? '';
$lokasi = $barang['lokasi'];
$tanggal = $barang['tanggal_lapor'];
$deskripsi = $barang['deskripsi'] ?? '';

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $namaBarang = trim($_POST['nama_barang'] ?? '');
    $statusBarang = $statusTerkunci
        ? $barang['status']
        : ($_POST['status'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $tanggal = $_POST['tanggal_lapor'] ?? '';
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    $fotoLama = $barang['foto'] ?? '';
    $fotoBaru = $fotoLama;
    $fileFotoBaru = false;

    // Validasi input
    if (
        $namaBarang === '' ||
        $lokasi === '' ||
        $tanggal === ''
    ) {
        $error = 'Nama barang, lokasi, dan tanggal wajib diisi.';

    } elseif (
        !in_array(
            $statusBarang,
            ['Hilang', 'Ditemukan', 'Sudah Ditemukan'],
            true
        )
    ) {
        $error = 'Status barang tidak valid.';

    } else {

        // Validasi tanggal
        $tanggalObj = DateTime::createFromFormat('!Y-m-d', $tanggal);

        if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $tanggal) {
            $error = 'Format tanggal tidak valid.';
        }
    }

    // Proses foto baru jika diunggah
    if (
        !$error &&
        isset($_FILES['foto']) &&
        $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Foto gagal diunggah. Silakan coba kembali.';

        } elseif ($_FILES['foto']['size'] > 4 * 1024 * 1024) {
            $error = 'Ukuran foto maksimal 4 MB.';

        } else {

            $tmpFoto = $_FILES['foto']['tmp_name'];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmpFoto);
            finfo_close($finfo);

            $daftarMime = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($daftarMime[$mime])) {
                $error = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';

            } else {

                $folderUpload = __DIR__ . '/uploads/';

                if (!is_dir($folderUpload)) {
                    mkdir($folderUpload, 0755, true);
                }

                $namaFile = bin2hex(random_bytes(16))
                    . '.' . $daftarMime[$mime];

                if (move_uploaded_file(
                    $tmpFoto,
                    $folderUpload . $namaFile
                )) {
                    $fotoBaru = $namaFile;
                    $fileFotoBaru = true;

                } else {
                    $error = 'Foto gagal disimpan.';
                }
            }
        }
    }

    // Simpan perubahan
    if (!$error) {

        $st = mysqli_prepare(
            $conn,
            "UPDATE barang
             SET nama_barang = ?,
                 status = ?,
                 kategori = ?,
                 lokasi = ?,
                 tanggal_lapor = ?,
                 deskripsi = ?,
                 foto = ?
             WHERE id = ?"
        );

        if (!$st) {
            $error = 'Terjadi kesalahan saat menyiapkan data.';
        } else {

            $kategoriDB = $kategori !== '' ? $kategori : null;
            $deskripsiDB = $deskripsi !== '' ? $deskripsi : null;

            mysqli_stmt_bind_param(
                $st,
                'sssssssi',
                $namaBarang,
                $statusBarang,
                $kategoriDB,
                $lokasi,
                $tanggal,
                $deskripsiDB,
                $fotoBaru,
                $id
            );

            if (mysqli_stmt_execute($st)) {

                mysqli_stmt_close($st);

                // Hapus foto lama setelah update berhasil
                if (
                    $fileFotoBaru &&
                    $fotoLama !== ''
                ) {
                    $pathFotoLama = __DIR__ . '/uploads/' . basename($fotoLama);

                    if (is_file($pathFotoLama)) {
                        unlink($pathFotoLama);
                    }
                }

                header('Location: barang.php?edit=berhasil');
                exit;

            } else {

                mysqli_stmt_close($st);

                // Hapus foto baru jika update gagal
                if ($fileFotoBaru) {
                    $pathFotoBaru = __DIR__ . '/uploads/' . $fotoBaru;

                    if (is_file($pathFotoBaru)) {
                        unlink($pathFotoBaru);
                    }
                }

                $error = 'Data barang gagal diperbarui.';
            }
        }
    }

    // Jika validasi gagal, hapus foto baru yang sempat diunggah
    if ($error && $fileFotoBaru) {
        $pathFotoBaru = __DIR__ . '/uploads/' . $fotoBaru;

        if (is_file($pathFotoBaru)) {
            unlink($pathFotoBaru);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Barang</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>

<body>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <?php require_once __DIR__ . '/topbar.php'; ?>

    <div class="welcome">
        <div>
            <div class="eyebrow">MANAJEMEN DATA</div>
            <h1>Edit Barang</h1>
            <p>Perbarui informasi laporan barang.</p>
        </div>

        <div class="welcome-art">📝</div>
    </div>

    <div class="panel">

        <?php if ($error): ?>
            <div class="alert error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($statusTerkunci): ?>
            <div class="alert ok">
                Status barang dikunci karena barang sudah diklaim
                atau laporan kehilangan sudah diselesaikan.
                Informasi lainnya tetap bisa diedit.
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">

            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="field">
                <label>Nama Barang *</label>
                <input
                    type="text"
                    name="nama_barang"
                    value="<?= e($namaBarang) ?>"
                    maxlength="150"
                    required
                >
            </div>

            <div class="field">
                <label>Status Barang *</label>

                <select name="status" <?= $statusTerkunci ? 'disabled' : '' ?>>

                    <option value="Hilang"
                        <?= $statusBarang === 'Hilang' ? 'selected' : '' ?>>
                        Hilang
                    </option>

                    <option value="Ditemukan"
                        <?= $statusBarang === 'Ditemukan' ? 'selected' : '' ?>>
                        Ditemukan
                    </option>

                    <option value="Sudah Ditemukan"
                        <?= $statusBarang === 'Sudah Ditemukan' ? 'selected' : '' ?>>
                        Sudah Ditemukan
                    </option>

                </select>
            </div>

            <div class="field">
                <label>Kategori</label>
                <input
                    type="text"
                    name="kategori"
                    value="<?= e($kategori) ?>"
                    maxlength="100"
                    placeholder="Contoh: Elektronik, Aksesori, Dokumen"
                >
            </div>

            <div class="field">
                <label>Lokasi *</label>
                <input
                    type="text"
                    name="lokasi"
                    value="<?= e($lokasi) ?>"
                    maxlength="200"
                    required
                >
            </div>

            <div class="field">
                <label>Tanggal Laporan *</label>
                <input
                    type="date"
                    name="tanggal_lapor"
                    value="<?= e($tanggal) ?>"
                    required
                >
            </div>

            <div class="field">
                <label>Deskripsi</label>
                <textarea
                    name="deskripsi"
                    rows="4"
                    placeholder="Masukkan deskripsi barang..."
                ><?= e($deskripsi) ?></textarea>
            </div>

            <div class="field">
                <label>Foto Barang</label>

                <?php
                $pathFoto = __DIR__ . '/uploads/' . ($barang['foto'] ?? '');
                ?>

                <?php if (!empty($barang['foto']) && is_file($pathFoto)): ?>

                    <div style="margin-bottom:12px;">
                        <img
                            src="uploads/<?= e($barang['foto']) ?>"
                            alt="Foto barang"
                            style="width:180px;height:160px;object-fit:cover;border-radius:10px;"
                        >
                    </div>

                <?php endif; ?>

                <input
                    type="file"
                    name="foto"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <small class="muted">
                    Kosongkan jika tidak ingin mengganti foto.
                    Maksimal 4 MB.
                </small>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px;">

                <button type="submit" class="btn">
                    Simpan Perubahan
                </button>

                <a href="barang.php" class="btn light">
                    Batal
                </a>

            </div>

        </form>

    </div>

</main>

</body>
</html>
