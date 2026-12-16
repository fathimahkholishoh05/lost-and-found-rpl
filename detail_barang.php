
<?php
require_once __DIR__ . '/config.php';
wajibLogin();

$id = (int)($_GET['id'] ?? 0);

$st = mysqli_prepare(
    $conn,
    "SELECT
        b.*,
        p.nama_lengkap AS nama_pelapor,

        (
            SELECT COUNT(*)
            FROM klaim k
            WHERE k.barang_id = b.id
            AND k.status = 'Disetujui'
        ) AS sudah_diklaim

    FROM barang b
    LEFT JOIN profil p ON b.pelapor_id = p.user_id
    WHERE b.id = ?
    LIMIT 1"
);

if (!$st) {
    die('Query gagal: ' . e(mysqli_error($conn)));
}

mysqli_stmt_bind_param($st, 'i', $id);
mysqli_stmt_execute($st);

$result = mysqli_stmt_get_result($st);
$barang = mysqli_fetch_assoc($result);

mysqli_stmt_close($st);

$active = 'barang';

$sudahDiklaim = $barang && (int)$barang['sudah_diklaim'] > 0;
$isUser = ($_SESSION['role'] ?? '') === 'user';
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Barang</title>
    <link rel="stylesheet" href="style.css?v=2">

    <style>
        .detail-container {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
            align-items: flex-start;
        }

        .detail-photo {
            width: 220px;
            height: 240px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #ddd;
        }

        .detail-info {
            flex: 1;
            min-width: 220px;
        }

        .detail-info p {
            margin: 12px 0;
        }

        .detail-action {
            margin-top: 25px;
            padding: 18px;
            background: #edf2ff;
            border-radius: 10px;
        }

        .detail-action h3 {
            margin-bottom: 8px;
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <?php require_once __DIR__ . '/topbar.php'; ?>

    <a href="barang.php" class="btn light">← Kembali</a>

    <div class="section-head">
        <div>
            <h2>Detail Barang</h2>
        </div>
    </div>

    <?php if ($barang): ?>

        <div class="panel">

            <div class="detail-container">

                <div>
                    <?php
                    $pathFoto = __DIR__ . '/uploads/' . ($barang['foto'] ?? '');
                    ?>

                    <?php if (!empty($barang['foto']) && is_file($pathFoto)): ?>

                        <img
                            src="uploads/<?= e($barang['foto']) ?>"
                            class="detail-photo"
                            alt="Foto <?= e($barang['nama_barang']) ?>"
                        >

                    <?php else: ?>

                        <div class="detail-photo"
                             style="display:grid;place-items:center;font-size:65px;">
                            📦
                        </div>

                    <?php endif; ?>
                </div>

                <div class="detail-info">

                    <h2><?= e($barang['nama_barang']) ?></h2>

                    <p>
                        <strong>Status:</strong>

                        <span class="pill <?= in_array($barang['status'], ['Ditemukan', 'Sudah Ditemukan'], true) ? 'found' : '' ?>">
                            <?= e($barang['status']) ?>
                        </span>

                        <?php if ($sudahDiklaim && $barang['status'] === 'Ditemukan'): ?>

                            <span class="pill approved">
                                Sudah Diklaim
                            </span>

                        <?php endif; ?>
                    </p>

                    <p>
                        <strong>Dilaporkan Oleh:</strong>
                        <?= e($barang['nama_pelapor'] ?? 'Pengguna tidak diketahui') ?>
                    </p>

                    <p>
                        <strong>Tanggal Kejadian:</strong>
                        <?= e(rupiahTanggal($barang['tanggal_lapor'])) ?>
                    </p>

                    <p>
                        <strong>Lokasi:</strong>
                        <?= e($barang['lokasi']) ?>
                    </p>

                    <p>
                        <strong>Deskripsi:</strong>
                        <?= nl2br(e($barang['deskripsi'] ?: '-')) ?>
                    </p>

                </div>

            </div>

            <?php if ($isUser): ?>

                <div class="detail-action">

                    <?php if ($barang['status'] === 'Sudah Ditemukan'): ?>

                        <h3>Barang Sudah Ditemukan</h3>

                        <p>
                            Laporan kehilangan ini sudah berhasil
                            dihubungkan dengan barang yang ditemukan.
                            Proses pencarian telah selesai.
                        </p>

                    <?php elseif ($sudahDiklaim): ?>

                        <h3>Barang Sudah Diklaim</h3>

                        <p>
                            Barang ini sudah memiliki klaim yang disetujui
                            oleh admin sehingga tidak dapat diklaim kembali.
                        </p>

                    <?php elseif ($barang['status'] === 'Ditemukan'): ?>

                        <h3>Apakah ini barang Anda?</h3>

                        <p>
                            Silakan ajukan klaim jika barang ini
                            benar-benar milik Anda.
                        </p>

                        <a
                            href="klaim.php?barang=<?= (int)$barang['id'] ?>"
                            class="btn"
                        >
                            Ajukan Klaim
                        </a>

                    <?php else: ?>

                        <h3>Menemukan barang ini?</h3>

                        <p>
                            Bantu pemilik menemukan barangnya dengan
                            membuat laporan penemuan.
                        </p>

                        <a href="laporan.php" class="btn">
                            Laporkan Barang
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

            <?php if ($isAdmin): ?>

                <div style="margin-top:20px;display:flex;gap:8px;flex-wrap:wrap;">

                    <a
                        href="edit_barang.php?id=<?= (int)$barang['id'] ?>"
                        class="btn"
                    >
                        Edit Barang
                    </a>

                    <a href="verifikasi.php" class="btn light">
                        Verifikasi Klaim
                    </a>

                </div>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="panel">
            <div class="empty">
                Data barang tidak ditemukan.
            </div>
        </div>

    <?php endif; ?>

</main>

</body>
</html>
