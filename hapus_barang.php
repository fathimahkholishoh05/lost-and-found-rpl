
<?php

require_once 'config.php';
wajibRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: barang.php');
    exit;
}

$barangId = (int)($_POST['id'] ?? 0);

if ($barangId <= 0) {
    header('Location: barang.php?hapus=gagal');
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Ambil data barang dan kunci selama proses penghapusan
    $st = mysqli_prepare(
        $conn,
        "SELECT foto FROM barang WHERE id = ? FOR UPDATE"
    );

    mysqli_stmt_bind_param($st, 'i', $barangId);
    mysqli_stmt_execute($st);

    $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    if (!$barang) {
        throw new Exception('Barang tidak ditemukan.');
    }

    // Hitung seluruh klaim dan klaim yang disetujui
    $st = mysqli_prepare(
        $conn,
        "SELECT
            COUNT(*) AS total_klaim,
            SUM(status = 'Disetujui') AS klaim_disetujui
         FROM klaim
         WHERE barang_id = ?"
    );

    mysqli_stmt_bind_param($st, 'i', $barangId);
    mysqli_stmt_execute($st);

    $dataKlaim = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    $totalKlaim = (int)$dataKlaim['total_klaim'];
    $klaimDisetujui = (int)$dataKlaim['klaim_disetujui'];

    // Barang dengan klaim yang belum memiliki persetujuan
    // tidak boleh dihapus
    if ($totalKlaim > 0 && $klaimDisetujui === 0) {
    mysqli_rollback($conn);
    header('Location: barang.php?hapus=memiliki_klaim');
    exit;
}

    // Cari laporan kehilangan yang terhubung dengan klaim disetujui
    $st = mysqli_prepare(
        $conn,
        "SELECT barang_hilang_id
         FROM klaim
         WHERE barang_id = ?
         AND status = 'Disetujui'
         AND barang_hilang_id IS NOT NULL
         LIMIT 1
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($st, 'i', $barangId);
    mysqli_stmt_execute($st);

    $klaim = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    // Jika ada laporan kehilangan yang terhubung,
    // kembalikan statusnya menjadi Hilang
    if ($klaim && !empty($klaim['barang_hilang_id'])) {
        $barangHilangId = (int)$klaim['barang_hilang_id'];

        $st = mysqli_prepare(
            $conn,
            "UPDATE barang
             SET status = 'Hilang'
             WHERE id = ?
             AND status = 'Sudah Ditemukan'"
        );

        mysqli_stmt_bind_param($st, 'i', $barangHilangId);

        if (!mysqli_stmt_execute($st)) {
            throw new Exception('Gagal memperbarui status laporan kehilangan.');
        }
    }

    // Hapus barang
    $st = mysqli_prepare(
        $conn,
        "DELETE FROM barang WHERE id = ?"
    );

    mysqli_stmt_bind_param($st, 'i', $barangId);

    if (!mysqli_stmt_execute($st)) {
        throw new Exception('Gagal menghapus barang.');
    }

    mysqli_commit($conn);

    // Hapus foto jika tersimpan di folder uploads
    $foto = $barang['foto'] ?? '';

    if ($foto !== '') {
        $namaFoto = basename($foto);
        $pathFoto = __DIR__ . '/uploads/' . $namaFoto;

        if (is_file($pathFoto)) {
            unlink($pathFoto);
        }
    }

    header('Location: barang.php?hapus=berhasil');
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);

    header('Location: barang.php?hapus=gagal');
    exit;
}
