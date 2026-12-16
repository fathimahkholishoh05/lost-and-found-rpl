
<?php
require_once __DIR__ . '/config.php';
wajibRole('admin');

$notice = '';
$error = '';

// Proses keputusan admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');
    $barangHilangId = (int)($_POST['barang_hilang_id'] ?? 0);

    if ($id <= 0 || !in_array($status, ['Disetujui', 'Ditolak'], true)) {
        $error = 'Data pengajuan tidak valid.';

    } else {

        mysqli_begin_transaction($conn);

        try {

            // Mengambil dan mengunci klaim
            $st = mysqli_prepare(
                $conn,
                "SELECT barang_id, user_id
                 FROM klaim
                 WHERE id = ? AND status = 'Menunggu'
                 FOR UPDATE"
            );

            if (!$st) {
                throw new Exception('Gagal mengambil data klaim.');
            }

            mysqli_stmt_bind_param($st, 'i', $id);
            mysqli_stmt_execute($st);

            $klaim = mysqli_fetch_assoc(
                mysqli_stmt_get_result($st)
            );

            mysqli_stmt_close($st);

            if (!$klaim) {
                throw new Exception(
                    'Klaim tidak ditemukan atau sudah diproses.'
                );
            }

            $barangId = (int)$klaim['barang_id'];
            $userId = (int)$klaim['user_id'];

            // Mengunci barang yang ditemukan
            $st = mysqli_prepare(
                $conn,
                "SELECT id, status
                 FROM barang
                 WHERE id = ?
                 FOR UPDATE"
            );

            if (!$st) {
                throw new Exception('Gagal mengambil data barang.');
            }

            mysqli_stmt_bind_param($st, 'i', $barangId);
            mysqli_stmt_execute($st);

            $barang = mysqli_fetch_assoc(
                mysqli_stmt_get_result($st)
            );

            mysqli_stmt_close($st);

            if (!$barang || $barang['status'] !== 'Ditemukan') {
                throw new Exception(
                    'Barang tidak tersedia untuk diproses.'
                );
            }

            $barangHilangId = null;

            if ($status === 'Disetujui') {

                // Memastikan belum ada klaim lain yang disetujui
                $st = mysqli_prepare(
                    $conn,
                    "SELECT id
                     FROM klaim
                     WHERE barang_id = ?
                     AND status = 'Disetujui'
                     LIMIT 1"
                );

                mysqli_stmt_bind_param($st, 'i', $barangId);
                mysqli_stmt_execute($st);

                $klaimDisetujui = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($st)
                );

                mysqli_stmt_close($st);

                if ($klaimDisetujui) {
                    throw new Exception(
                        'Barang ini sudah memiliki klaim yang disetujui.'
                    );
                }

                // Jika admin memilih laporan kehilangan
                if (!empty($_POST['barang_hilang_id'])) {

                    $barangHilangId = (int)$_POST['barang_hilang_id'];

                    // Pastikan laporan kehilangan milik pemohon
                    // dan masih berstatus Hilang
                    $st = mysqli_prepare(
                        $conn,
                        "SELECT id
                         FROM barang
                         WHERE id = ?
                         AND pelapor_id = ?
                         AND status = 'Hilang'
                         FOR UPDATE"
                    );

                    if (!$st) {
                        throw new Exception(
                            'Gagal memeriksa laporan kehilangan.'
                        );
                    }

                    mysqli_stmt_bind_param(
                        $st,
                        'ii',
                        $barangHilangId,
                        $userId
                    );

                    mysqli_stmt_execute($st);

                    $barangHilang = mysqli_fetch_assoc(
                        mysqli_stmt_get_result($st)
                    );

                    mysqli_stmt_close($st);

                    if (!$barangHilang) {
                        throw new Exception(
                            'Laporan kehilangan tidak valid atau sudah diproses.'
                        );
                    }

                } else {
                    $barangHilangId = null;
                }
            }

            // Memperbarui status klaim dan hubungan laporan kehilangan
            $st = mysqli_prepare(
                $conn,
                "UPDATE klaim
                 SET status = ?,
                     catatan = ?,
                     barang_hilang_id = ?,
                     updated_at = NOW()
                 WHERE id = ? AND status = 'Menunggu'"
            );

            if (!$st) {
                throw new Exception('Gagal menyiapkan pembaruan klaim.');
            }

            mysqli_stmt_bind_param(
                $st,
                'ssii',
                $status,
                $catatan,
                $barangHilangId,
                $id
            );

            mysqli_stmt_execute($st);

            if (mysqli_stmt_affected_rows($st) <= 0) {
                throw new Exception('Gagal memperbarui status klaim.');
            }

            mysqli_stmt_close($st);

            // Mengubah laporan kehilangan menjadi Sudah Ditemukan
            if ($status === 'Disetujui' && $barangHilangId !== null) {

                $st = mysqli_prepare(
                    $conn,
                    "UPDATE barang
                     SET status = 'Sudah Ditemukan'
                     WHERE id = ?
                     AND pelapor_id = ?
                     AND status = 'Hilang'"
                );

                if (!$st) {
                    throw new Exception(
                        'Gagal memperbarui laporan kehilangan.'
                    );
                }

                mysqli_stmt_bind_param(
                    $st,
                    'ii',
                    $barangHilangId,
                    $userId
                );

                mysqli_stmt_execute($st);

                if (mysqli_stmt_affected_rows($st) <= 0) {
                    throw new Exception(
                        'Status laporan kehilangan gagal diperbarui.'
                    );
                }

                mysqli_stmt_close($st);
            }

            mysqli_commit($conn);

            $notice = $status === 'Disetujui'
                ? 'Klaim berhasil disetujui dan laporan kehilangan berhasil diperbarui.'
                : 'Klaim berhasil ditolak.';

        } catch (Throwable $e) {

            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

$active = 'klaim';

// Mengambil data klaim beserta informasi pemohon
$rows = mysqli_query(
    $conn,
    "SELECT
        k.*,
        b.nama_barang,
        p.nama_lengkap,
        l.npm,
        l.email
     FROM klaim k
     JOIN barang b ON b.id = k.barang_id
     JOIN login l ON l.id = k.user_id
     LEFT JOIN profil p ON p.user_id = l.id
     ORDER BY
        (k.status = 'Menunggu') DESC,
        k.id DESC"
);

// Mengambil seluruh laporan kehilangan yang masih aktif
$daftarHilang = [];

$hasilHilang = mysqli_query(
    $conn,
    "SELECT
        b.id,
        b.pelapor_id,
        b.nama_barang,
        b.lokasi,
        b.tanggal_lapor
     FROM barang b
     WHERE b.status = 'Hilang'
     ORDER BY b.id DESC"
);

if ($hasilHilang) {
    while ($item = mysqli_fetch_assoc($hasilHilang)) {
        $daftarHilang[] = $item;
    }
}
?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Klaim</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <?php require_once __DIR__ . '/topbar.php'; ?>

    <div class="welcome">

        <div>
            <div class="eyebrow">
                PENGELOLAAN ADMIN
            </div>

            <h1>Verifikasi Klaim</h1>

            <p>
                Periksa bukti kepemilikan sebelum menyetujui pengembalian barang.
            </p>
        </div>

        <div class="welcome-art">
            🛡️
        </div>

    </div>

    <?php if ($notice): ?>
        <div class="alert ok">
            <?= e($notice) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="panel table-wrap">

        <table class="table">

            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Pemohon</th>
                    <th>Bukti kepemilikan</th>
                    <th>Status</th>
                    <th>Keputusan admin</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($rows && mysqli_num_rows($rows) > 0): ?>

                    <?php while ($k = mysqli_fetch_assoc($rows)): ?>

                        <tr>

                            <td>
                                <?= e($k['nama_barang']) ?>
                            </td>

                            <td>
                                <?= e($k['nama_lengkap'] ?? 'Nama tidak tersedia') ?>
                                <br>
                                <small class="muted">
                                    NPM: <?= e($k['npm'] ?? '-') ?>
                                </small>
                            </td>

                            <td style="white-space: normal; min-width: 190px">
                                <?= e($k['bukti']) ?>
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

                                <?php if ($k['status'] === 'Menunggu'): ?>

                                    <form
                                        method="post"
                                        style="display:grid;gap:8px;min-width:220px"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$k['id'] ?>"
                                        >

                                        <input
                                            name="catatan"
                                            placeholder="Catatan (opsional)"
                                            style="padding:7px;border:1px solid #dfe4ed;border-radius:6px"
                                        >

                                        <label>
                                            <small class="muted">
                                                Hubungkan dengan laporan kehilangan:
                                            </small>
                                        </label>

                                        <select
                                            name="barang_hilang_id"
                                            style="padding:8px;border:1px solid #dfe4ed;border-radius:6px"
                                        >

                                            <option value="">
                                                Tidak ada / Tidak dihubungkan
                                            </option>

                                            <?php foreach ($daftarHilang as $hilang): ?>

                                                <?php if ((int)$hilang['pelapor_id'] === (int)$k['user_id']): ?>

                                                    <option value="<?= (int)$hilang['id'] ?>">
                                                        <?= e($hilang['nama_barang']) ?>
                                                        - <?= e($hilang['lokasi']) ?>
                                                        (<?= e($hilang['tanggal_lapor']) ?>)
                                                    </option>

                                                <?php endif; ?>

                                            <?php endforeach; ?>

                                        </select>

                                        <button
                                            type="submit"
                                            class="btn success"
                                            name="status"
                                            value="Disetujui"
                                        >
                                            Setujui
                                        </button>

                                        <button
                                            type="submit"
                                            class="btn danger"
                                            name="status"
                                            value="Ditolak"
                                        >
                                            Tolak
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <?= e($k['catatan'] ?: '-') ?>

                                    <?php if (!empty($k['barang_hilang_id'])): ?>
                                        <br>
                                        <small class="muted">
                                            Laporan kehilangan #<?= (int)$k['barang_hilang_id'] ?>
                                            telah dihubungkan.
                                        </small>
                                    <?php endif; ?>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">
                            Belum ada pengajuan klaim.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>
