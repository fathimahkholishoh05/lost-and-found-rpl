
<?php
require_once __DIR__ . '/config.php';
wajibRole('user');

$error = '';
$ok = '';

$uid = (int) $_SESSION['id'];
$barangId = (int) ($_GET['barang'] ?? $_POST['barang_id'] ?? 0);
$barang = null;
$sudahKlaim = false;
$sudahDiklaim = false;

// Mengambil data barang
if ($barangId > 0) {
    $st = mysqli_prepare(
        $conn,
        "SELECT b.*,
            EXISTS (
                SELECT 1 FROM klaim k
                WHERE k.barang_id = b.id
                AND k.status = 'Disetujui'
            ) AS sudah_diklaim
         FROM barang b
         WHERE b.id = ? AND b.status = 'Ditemukan'"
    );

    if ($st) {
        mysqli_stmt_bind_param($st, 'i', $barangId);
        mysqli_stmt_execute($st);

        $result = mysqli_stmt_get_result($st);
        $barang = mysqli_fetch_assoc($result);

        mysqli_stmt_close($st);
    }
}

// Mengecek apakah barang sudah diklaim orang lain
if ($barang) {
    $sudahDiklaim = (bool) $barang['sudah_diklaim'];

    // Mengecek apakah pengguna sudah pernah mengklaim
    $cek = mysqli_prepare(
        $conn,
        "SELECT id FROM klaim
         WHERE barang_id = ? AND user_id = ?
         LIMIT 1"
    );

    if ($cek) {
        mysqli_stmt_bind_param($cek, 'ii', $barangId, $uid);
        mysqli_stmt_execute($cek);

        $resultCek = mysqli_stmt_get_result($cek);
        $sudahKlaim = mysqli_num_rows($resultCek) > 0;

        mysqli_stmt_close($cek);
    }
}

// Proses pengajuan klaim
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $barang) {

    if ($sudahDiklaim) {
        $error = 'Maaf, barang ini sudah diklaim oleh pengguna lain.';

    } elseif ($sudahKlaim) {
        $error = 'Kamu sudah pernah mengajukan klaim untuk barang ini.';

    } else {
        $bukti = trim($_POST['bukti'] ?? '');

        if ($bukti === '') {
            $error = 'Jelaskan ciri khusus atau bukti kepemilikan barang.';

        } else {
            // Transaksi untuk mencegah pengajuan ganda
            mysqli_begin_transaction($conn);

            try {
                // Kunci data barang selama proses pengajuan
                $lock = mysqli_prepare(
                    $conn,
                    "SELECT id FROM barang
                     WHERE id = ? AND status = 'Ditemukan'
                     FOR UPDATE"
                );

                mysqli_stmt_bind_param($lock, 'i', $barangId);
                mysqli_stmt_execute($lock);

                $barangAktif = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($lock)
                );

                mysqli_stmt_close($lock);

                if (!$barangAktif) {
                    throw new Exception('Barang sudah tidak tersedia untuk diklaim.');
                }

                // Periksa klaim yang sudah disetujui
                $cekApproved = mysqli_prepare(
                    $conn,
                    "SELECT id FROM klaim
                     WHERE barang_id = ?
                     AND status = 'Disetujui'
                     LIMIT 1"
                );

                mysqli_stmt_bind_param($cekApproved, 'i', $barangId);
                mysqli_stmt_execute($cekApproved);

                $approved = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($cekApproved)
                );

                mysqli_stmt_close($cekApproved);

                if ($approved) {
                    throw new Exception('Maaf, barang ini sudah diklaim oleh pengguna lain.');
                }

                // Periksa klaim pengguna
                $cekUser = mysqli_prepare(
                    $conn,
                    "SELECT id FROM klaim
                     WHERE barang_id = ? AND user_id = ?
                     LIMIT 1"
                );

                mysqli_stmt_bind_param($cekUser, 'ii', $barangId, $uid);
                mysqli_stmt_execute($cekUser);

                $pernahKlaim = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($cekUser)
                );

                mysqli_stmt_close($cekUser);

                if ($pernahKlaim) {
                    throw new Exception('Kamu sudah pernah mengajukan klaim untuk barang ini.');
                }

                // Simpan pengajuan klaim
                $ins = mysqli_prepare(
                    $conn,
                    "INSERT INTO klaim (barang_id, user_id, bukti, status)
                     VALUES (?, ?, ?, 'Menunggu')"
                );

                mysqli_stmt_bind_param($ins, 'iis', $barangId, $uid, $bukti);

                if (!mysqli_stmt_execute($ins)) {
                    throw new Exception('Pengajuan klaim gagal disimpan.');
                }

                mysqli_stmt_close($ins);

                mysqli_commit($conn);

                $ok = 'Pengajuan klaim berhasil dikirim dan menunggu verifikasi admin.';
                $sudahKlaim = true;

            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = $e->getMessage();
            }
        }
    }
}

$active = 'klaim';
?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajukan Klaim</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>

<body>

    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="main">

        <?php require_once __DIR__ . '/topbar.php'; ?>

        <div class="welcome">
            <div>
                <div class="eyebrow">PENGEMBALIAN BARANG</div>
                <h1>Pengajuan Klaim</h1>
                <p>
                    Berikan informasi yang dapat membuktikan kepemilikan barang.
                </p>
            </div>

            <div class="welcome-art">🤝</div>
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
                </div>
            <?php endif; ?>

            <?php if ($barang): ?>

                <h3><?= e($barang['nama_barang']) ?></h3>

                <p class="muted">
                    Lokasi ditemukan:
                    <?= e($barang['lokasi']) ?>
                    ·
                    <?= e(rupiahTanggal($barang['tanggal_lapor'])) ?>
                </p>

                <?php if ($sudahDiklaim): ?>

                    <div class="empty">
                        Barang ini sudah diklaim oleh pengguna lain.
                        Pengajuan klaim baru tidak dapat dilakukan.
                    </div>

                <?php elseif ($sudahKlaim): ?>

                    <div class="empty">
                        Kamu sudah pernah mengajukan klaim untuk barang ini.
                        Silakan pantau status pengajuan pada tabel di bawah.
                    </div>

                <?php else: ?>

                    <form method="post">

                        <input
                            type="hidden"
                            name="barang_id"
                            value="<?= $barangId ?>"
                        >

                        <div class="field">
                            <label>
                                Jelaskan bukti kepemilikan / ciri khusus *
                            </label>

                            <textarea
                                name="bukti"
                                required
                                placeholder="Contoh: sebutkan isi dompet, merek, warna, tanda khusus, atau informasi yang hanya diketahui pemilik..."
                            ></textarea>
                        </div>

                        <p style="margin-top: 15px">
                            <button class="btn" type="submit">
                                Kirim Pengajuan
                            </button>
                        </p>

                    </form>

                <?php endif; ?>

            <?php else: ?>

                <div class="empty">
                    Barang tidak ditemukan atau sudah tidak tersedia untuk diklaim.

                    <a
                        href="barang.php"
                        style="color: #315fae; font-weight: 900"
                    >
                        Kembali ke Daftar Barang
                    </a>
                </div>

            <?php endif; ?>

        </div>

        <div class="section-head">
            <div>
                <h2>Status Klaim Saya</h2>
            </div>
        </div>

        <div class="panel table-wrap">

            <table class="table">

                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                        <th>Catatan Admin</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $my = mysqli_prepare(
                        $conn,
                        "SELECT k.*, b.nama_barang
                         FROM klaim k
                         JOIN barang b ON b.id = k.barang_id
                         WHERE k.user_id = ?
                         ORDER BY k.id DESC"
                    );

                    if ($my):
                        mysqli_stmt_bind_param($my, 'i', $uid);
                        mysqli_stmt_execute($my);

                        $resultMy = mysqli_stmt_get_result($my);

                        if (mysqli_num_rows($resultMy) > 0):

                            while ($k = mysqli_fetch_assoc($resultMy)):
                    ?>

                                <tr>
                                    <td>
                                        <?= e($k['nama_barang']) ?>
                                    </td>

                                    <td>
                                        <?= e(rupiahTanggal($k['created_at'])) ?>
                                    </td>

                                    <td>
                                        <span class="pill <?= strtolower($k['status']) === 'disetujui'
                                            ? 'approved'
                                            : (strtolower($k['status']) === 'ditolak'
                                                ? 'rejected'
                                                : 'pending') ?>">
                                            <?= e($k['status']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= e($k['catatan'] ?? '-') ?>
                                    </td>
                                </tr>

                    <?php
                            endwhile;

                        else:
                    ?>

                            <tr>
                                <td colspan="4">
                                    Belum ada pengajuan klaim.
                                </td>
                            </tr>

                    <?php
                        endif;

                        mysqli_stmt_close($my);

                    else:
                    ?>

                        <tr>
                            <td colspan="4">
                                Data klaim tidak dapat ditampilkan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </main>

</body>
</html>
