
<?php
require_once __DIR__ . '/config.php';
wajibLogin();

$active = 'barang';

$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

// Mengambil data barang, nama pelapor, jumlah klaim,
// dan status apakah barang sudah diklaim
$sql = "
    SELECT
        b.*,
        p.nama_lengkap AS nama_pelapor,

        (
            SELECT COUNT(*)
            FROM klaim k
            WHERE k.barang_id = b.id
        ) AS total_klaim,

        (
            SELECT COUNT(*)
            FROM klaim k
            WHERE k.barang_id = b.id
            AND k.status = 'Disetujui'
        ) AS sudah_diklaim

    FROM barang b
    LEFT JOIN profil p ON b.pelapor_id = p.user_id

    WHERE (
        b.nama_barang LIKE ?
        OR b.lokasi LIKE ?
    )
";

$like = '%' . $search . '%';

$statusValid = ['Hilang', 'Ditemukan', 'Sudah Ditemukan'];

if (in_array($status, $statusValid, true)) {
    $sql .= " AND b.status = ?";
}

$sql .= " ORDER BY b.id DESC";

$st = mysqli_prepare($conn, $sql);

if (!$st) {
    die('Query gagal: ' . e(mysqli_error($conn)));
}

if (in_array($status, $statusValid, true)) {
    mysqli_stmt_bind_param($st, 'sss', $like, $like, $status);
} else {
    mysqli_stmt_bind_param($st, 'ss', $like, $like);
}

mysqli_stmt_execute($st);
$rows = mysqli_stmt_get_result($st);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Barang</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>

<body>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <?php require_once __DIR__ . '/topbar.php'; ?>

    <div class="welcome">
        <div>
            <div class="eyebrow">DATA BARANG</div>
            <h1>Daftar Barang</h1>
            <p>Telusuri laporan kehilangan dan penemuan barang.</p>
        </div>

        <div class="welcome-art">🧳</div>
    </div>

    <!-- Notifikasi Edit -->
<?php if (isset($_GET['edit'])): ?>

    <?php if ($_GET['edit'] === 'berhasil'): ?>

        <div class="alert ok">
            Data barang berhasil diperbarui.
        </div>

    <?php elseif ($_GET['edit'] === 'gagal'): ?>

        <div class="alert error">
            Data barang gagal diperbarui atau tidak ditemukan.
        </div>

    <?php endif; ?>


<!-- Notifikasi Hapus -->
<?php if (isset($_GET['hapus'])): ?>

    <?php if ($_GET['hapus'] === 'berhasil'): ?>

        <div class="alert ok">
            Barang berhasil dihapus.
        </div>

    <?php elseif ($_GET['hapus'] === 'memiliki_klaim'): ?>

        <div class="alert error">
            Barang tidak dapat dihapus karena masih memiliki pengajuan klaim yang belum diselesaikan.
        </div>

    <?php elseif ($_GET['hapus'] === 'gagal'): ?>

        <div class="alert error">
            Barang gagal dihapus atau tidak ditemukan.
        </div>

    <?php endif; ?>

<?php endif; ?>

    <?php endif; ?>

    <!-- Pencarian dan Filter -->
    <div class="panel">

        <form method="get" style="display:flex;gap:9px;flex-wrap:wrap">

            <input
                type="text"
                name="q"
                value="<?= e($search) ?>"
                placeholder="Cari nama barang atau lokasi..."
                style="flex:1;min-width:180px;padding:10px"
            >

            <select name="status" style="padding:10px">

                <option value="">Semua status</option>

                <option value="Hilang"
                    <?= $status === 'Hilang' ? 'selected' : '' ?>>
                    Hilang
                </option>

                <option value="Ditemukan"
                    <?= $status === 'Ditemukan' ? 'selected' : '' ?>>
                    Ditemukan
                </option>

                <option value="Sudah Ditemukan"
                    <?= $status === 'Sudah Ditemukan' ? 'selected' : '' ?>>
                    Sudah Ditemukan
                </option>

            </select>

            <button class="btn" type="submit">Cari</button>

            <a href="barang.php" class="btn light">Reset</a>

        </form>

    </div>

    <!-- Daftar Barang -->
    <section class="cards">

        <?php if ($rows && mysqli_num_rows($rows) > 0): ?>

            <?php while ($b = mysqli_fetch_assoc($rows)): ?>

                <?php
                $pathFoto = __DIR__ . '/uploads/' . ($b['foto'] ?? '');
                $adaFoto = !empty($b['foto']) && is_file($pathFoto);

                $sudahDiklaim = (int)$b['sudah_diklaim'] > 0;
                $totalKlaim = (int)$b['total_klaim'];
                ?>

                <article
                    class="item"
                    onclick="window.location.href='detail_barang.php?id=<?= (int)$b['id'] ?>'"
                    style="cursor:pointer;"
                >

                    <!-- Foto Barang -->
                    <div class="item-img">

                        <?php if ($adaFoto): ?>

                            <img
                                src="uploads/<?= e($b['foto']) ?>"
                                alt="Foto <?= e($b['nama_barang']) ?>"
                            >

                        <?php else: ?>

                            📦

                        <?php endif; ?>

                    </div>

                    <!-- Informasi Barang -->
                    <div class="item-body">

                        <div style="display:flex;gap:7px;flex-wrap:wrap;">

                            <span class="pill <?= in_array($b['status'], ['Ditemukan', 'Sudah Ditemukan'], true) ? 'found' : '' ?>">
                                <?= e($b['status']) ?>
                            </span>

                            <?php if ($sudahDiklaim && $b['status'] === 'Ditemukan'): ?>

                                <span class="pill approved">
                                    Sudah Diklaim
                                </span>

                            <?php endif; ?>

                        </div>

                        <h3>
                            <?= e($b['nama_barang']) ?>
                        </h3>

                        <p>
                            Lokasi: <?= e($b['lokasi']) ?>
                        </p>

                        <p>
                            Tanggal: <?= e($b['tanggal_lapor']) ?>
                        </p>

                        <p>
                            Pelapor: <?= e($b['nama_pelapor'] ?? 'Pengguna tidak diketahui') ?>
                        </p>

                        <p>
                            <?= e($b['deskripsi'] ?? '-') ?>
                        </p>

                        <!-- Tombol Klaim Mahasiswa -->
                        <?php if (
                            $b['status'] === 'Ditemukan' &&
                            !$sudahDiklaim &&
                            ($_SESSION['role'] ?? '') === 'user'
                        ): ?>

                            <a
                                href="klaim.php?barang=<?= (int)$b['id'] ?>"
                                class="btn"
                                onclick="event.stopPropagation();"
                            >
                                Klaim Barang
                            </a>

                        <?php elseif (
                            $sudahDiklaim &&
                            $b['status'] === 'Ditemukan' &&
                            ($_SESSION['role'] ?? '') === 'user'
                        ): ?>

                            <span class="muted">
                                Barang sudah diklaim.
                            </span>

                        <?php elseif (
                            $b['status'] === 'Sudah Ditemukan' &&
                            ($_SESSION['role'] ?? '') === 'user'
                        ): ?>

                            <span class="muted">
                                Laporan kehilangan sudah ditemukan.
                            </span>

                        <?php endif; ?>

                        <!-- Tombol Admin -->
                        <?php if ($isAdmin): ?>

                            <div
                                style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;"
                                onclick="event.stopPropagation();"
                            >

                                <a
                                    href="edit_barang.php?id=<?= (int)$b['id'] ?>"
                                    class="btn"
                                >
                                    Edit
                                </a>

                                <?php if ($totalKlaim === 0 || $sudahDiklaim): ?>

                                    <form
                                        action="hapus_barang.php"
                                        method="post"
                                        onsubmit="return confirm('Yakin ingin menghapus barang ini?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$b['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn danger"
                                        >
                                            Hapus
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty" style="grid-column:1/-1">
                Data barang tidak ditemukan.
            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
