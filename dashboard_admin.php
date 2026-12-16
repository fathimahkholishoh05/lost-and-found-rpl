
<?php

require_once __DIR__ . '/config.php';
wajibRole('admin');

$active = 'dashboard';

// Menghitung jumlah barang berdasarkan status
$counts = [];

foreach (['Hilang', 'Ditemukan'] as $s) {

    $st = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM barang WHERE status = ?"
    );

    mysqli_stmt_bind_param($st, 's', $s);
    mysqli_stmt_execute($st);

    $result = mysqli_stmt_get_result($st);
    $counts[$s] = (int) (
        mysqli_fetch_assoc($result)['total'] ?? 0
    );

    mysqli_stmt_close($st);
}

// Menghitung seluruh pengajuan klaim
$resultKlaim = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM klaim"
);

$totalKlaim = (int) (
    mysqli_fetch_assoc($resultKlaim)['total'] ?? 0
);

// Menghitung klaim yang menunggu verifikasi
$resultPending = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM klaim
     WHERE status = 'Menunggu'"
);

$pending = (int) (
    mysqli_fetch_assoc($resultPending)['total'] ?? 0
);

// Mengambil enam laporan barang terbaru beserta nama pelapor
$latest = mysqli_query(
    $conn,
    "SELECT
        b.*,
        p.nama_lengkap AS nama_pelapor
     FROM barang b
     LEFT JOIN profil p ON b.pelapor_id = p.user_id
     ORDER BY b.id DESC
     LIMIT 6"
);

?>

<!doctype html>
<html lang="id">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Dashboard Admin</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <?php require_once __DIR__ . '/topbar.php'; ?>

    <section class="welcome">

        <div>

            <div class="eyebrow">
                ADMINISTRATOR
            </div>

            <h1>Dashboard Admin</h1>

            <p>
                Pantau laporan barang dan kelola proses klaim Lost &amp; Found UNINDRA.
            </p>

        </div>

        <div class="welcome-art">
            📊
        </div>

    </section>

    <section class="stats">

        <div class="stat">

            <div class="symbol">🔎</div>

            <small>Total Barang Hilang</small>

            <strong><?= $counts['Hilang'] ?></strong>

            <p>Laporan kehilangan</p>

        </div>

        <div class="stat">

            <div class="symbol">📦</div>

            <small>Total Barang Ditemukan</small>

            <strong><?= $counts['Ditemukan'] ?></strong>

            <p>Laporan penemuan</p>

        </div>

        <div class="stat">

            <div class="symbol">📨</div>

            <small>Total Pengajuan Klaim</small>

            <strong><?= $totalKlaim ?></strong>

            <p>Seluruh pengajuan</p>

        </div>

        <div class="stat">

            <div class="symbol">⏳</div>

            <small>Menunggu Verifikasi</small>

            <strong><?= $pending ?></strong>

            <p>Perlu ditindaklanjuti</p>

        </div>

    </section>

    <div class="section-head">

        <div>

            <h2>Laporan Barang Terbaru</h2>

            <p>Data terbaru yang masuk ke sistem.</p>

        </div>

        <a class="btn light" href="barang.php">
            Kelola barang
        </a>

    </div>

    <div class="panel table-wrap">

        <table class="table">

            <thead>

                <tr>
                    <th>Nama Barang</th>
                    <th>Status</th>
                    <th>Lokasi</th>
                    <th>Tanggal</th>
                    <th>Pelapor</th>
                </tr>

            </thead>

            <tbody>

                <?php if ($latest && mysqli_num_rows($latest) > 0): ?>

                    <?php while ($b = mysqli_fetch_assoc($latest)): ?>

                        <tr>

                            <td>
                                <?= e($b['nama_barang']) ?>
                            </td>

                            <td>

                                <span class="pill <?= $b['status'] === 'Ditemukan' ? 'found' : '' ?>">
                                    <?= e($b['status']) ?>
                                </span>

                            </td>

                            <td>
                                <?= e($b['lokasi']) ?>
                            </td>

                            <td>
                                <?= e(rupiahTanggal($b['tanggal_lapor'])) ?>
                            </td>

                            <td>
                                <?= e($b['nama_pelapor'] ?? 'Tidak diketahui') ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="5">
                            Belum ada data barang.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="section-head">

        <div>

            <h2>Perlu Tindakan</h2>

            <p>Periksa klaim yang menunggu verifikasi.</p>

        </div>

        <a class="btn" href="verifikasi.php">
            Buka verifikasi
        </a>

    </div>

</main>

</body>
</html>
