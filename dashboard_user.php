
<?php
require_once 'config.php';
wajibRole('user');

$user_id = $_SESSION['id'];

$stmtProfil = mysqli_prepare(
    $conn,
    "SELECT 
        p.nama_lengkap,
        l.npm,
        p.jurusan,
        p.kelas
    FROM profil p
    JOIN login l ON l.id = p.user_id
    WHERE p.user_id = ?
    LIMIT 1"
);

if (!$stmtProfil) {
    die('Query profil gagal: ' . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmtProfil, "i", $user_id);
mysqli_stmt_execute($stmtProfil);

$resultProfil = mysqli_stmt_get_result($stmtProfil);
$profil = mysqli_fetch_assoc($resultProfil);

$nama = $profil['nama_lengkap'] ?? 'Mahasiswa';

// Memperbarui nama di session
$_SESSION['nama'] = $nama;

// Menghitung jumlah barang hilang
$queryHilang = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM barang
     WHERE status = 'Hilang'"
);
$hilang = (int) mysqli_fetch_assoc($queryHilang)['total'];

// Menghitung jumlah barang ditemukan
$queryTemuan = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM barang
     WHERE status = 'Ditemukan'"
);
$temuan = (int) mysqli_fetch_assoc($queryTemuan)['total'];

// Menghitung jumlah klaim milik user
$stmtKlaim = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM klaim
     WHERE user_id = ?"
);
mysqli_stmt_bind_param($stmtKlaim, "i", $user_id);
mysqli_stmt_execute($stmtKlaim);

$klaim = (int) mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtKlaim)
)['total'];

// Mengambil 4 barang terbaru
$res = mysqli_query(
    $conn,
    "SELECT *
     FROM barang
     ORDER BY id DESC
     LIMIT 4"
);
?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard User</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php
$active = 'dashboard';
require 'sidebar.php';
?>

<main class="main">

    <?php require 'topbar.php'; ?>

    <!-- Bagian Sambutan -->
    <section class="welcome">

        <div>
            <div class="eyebrow">
                DASHBOARD PENGGUNA
            </div>

            <h1>
                Halo, <?= e($nama) ?> 👋
            </h1>

            <p>
                Selamat datang di layanan Lost &amp; Found UNINDRA.
                Mari bantu menemukan dan mengembalikan barang.
            </p>

            <p style="margin-top:17px">
                <a class="btn" href="laporan.php">
                    ＋ Buat Laporan
                </a>
            </p>
        </div>

        <div class="welcome-art">
            🎒
        </div>

    </section>

    <!-- Statistik -->
    <section class="stats">

        <div class="stat">
            <div class="symbol">🔎</div>
            <small>Barang Hilang</small>
            <strong><?= $hilang ?></strong>
            <p>Terdata dalam sistem</p>
        </div>

        <div class="stat">
            <div class="symbol">📦</div>
            <small>Barang Ditemukan</small>
            <strong><?= $temuan ?></strong>
            <p>Terdata dalam sistem</p>
        </div>

        <div class="stat">
            <div class="symbol">📋</div>
            <small>Klaim Saya</small>
            <strong><?= $klaim ?></strong>
            <p>Pengajuan klaim</p>
        </div>

        <div class="stat">
            <div class="symbol">🤝</div>
            <small>Komunitas</small>
            <strong>UNINDRA</strong>
            <p>Bersama saling membantu</p>
        </div>

    </section>

    <!-- Barang Terbaru -->
    <div class="section-head">

        <div>
            <h2>Barang Terbaru</h2>
            <p>Informasi barang yang baru dilaporkan.</p>
        </div>

        <a class="btn light" href="barang.php">
            Lihat semua
        </a>

    </div>

 
<!-- Daftar Barang -->
<section class="cards">

    <?php if ($res && mysqli_num_rows($res) > 0): ?>

        <?php while ($b = mysqli_fetch_assoc($res)): ?>

            <article
                class="item"
                onclick="window.location.href='detail_barang.php?id=<?= (int)$b['id'] ?>'"
                style="cursor:pointer;"
            >

                <div class="item-img">

                    <?php if (
                        !empty($b['foto']) &&
                        file_exists(__DIR__ . '/uploads/' . $b['foto'])
                    ): ?>

                        <img
                            src="<?= e(fotoBarang($b['foto'])) ?>"
                            alt="<?= e($b['nama_barang']) ?>"
                        >

                    <?php else: ?>

                        📦

                    <?php endif; ?>

                </div>

                <div class="item-body">

                    <span class="pill <?= $b['status'] === 'Ditemukan' ? 'found' : '' ?>">
                        <?= e($b['status']) ?>
                    </span>

                    <h3>
                        <a
                            href="detail_barang.php?id=<?= (int)$b['id'] ?>"
                            style="color:inherit;text-decoration:none;"
                        >
                            <?= e($b['nama_barang']) ?>
                        </a>
                    </h3>

                    <p>
                        ⌖ <?= e($b['lokasi']) ?>
                    </p>

                    <p>
                        ◷ <?= e(rupiahTanggal($b['tanggal_lapor'])) ?>
                    </p>

                </div>

            </article>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty" style="grid-column:1/-1">
            Belum ada laporan barang.
            Jadilah yang pertama membuat laporan.
        </div>

    <?php endif; ?>

</section>
    <footer class="footer">
        © <?= date('Y') ?> Lost &amp; Found UNINDRA PGRI
    </footer>

</main>

</body>
</html>
