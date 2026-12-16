
<aside class="sidebar">
    <a class="brand" href="index.php">
        <img src="assets/logo.jpg" alt="Logo">
        <span>
            <b>Lost &amp; Found</b>
            <small>UNINDRA PGRI</small>
        </span>
    </a>

    <div class="nav-label">
        MENU UTAMA
    </div>

    <nav class="nav">

        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>

            <a class="<?= ($active ?? '') === 'dashboard' ? 'active' : '' ?>"
               href="dashboard_admin.php">
                <span>▦</span>
                Dashboard
            </a>

            <a class="<?= ($active ?? '') === 'barang' ? 'active' : '' ?>"
               href="barang.php">
                <span>▣</span>
                Data Barang
            </a>

            <a class="<?= ($active ?? '') === 'klaim' ? 'active' : '' ?>"
               href="verifikasi.php">
                <span>✓</span>
                Verifikasi Klaim
            </a>

            <a class="<?= ($active ?? '') === 'tambah_mahasiswa' ? 'active' : '' ?>"
               href="daftar.php">
                <span>＋</span>
                Tambah Mahasiswa
            </a>

        <?php else: ?>

            <a class="<?= ($active ?? '') === 'dashboard' ? 'active' : '' ?>"
               href="dashboard_user.php">
                <span>▦</span>
                Dashboard
            </a>

            <a class="<?= ($active ?? '') === 'laporan' ? 'active' : '' ?>"
               href="laporan.php">
                <span>＋</span>
                Buat Laporan
            </a>

            <a class="<?= ($active ?? '') === 'barang' ? 'active' : '' ?>"
               href="barang.php">
                <span>▣</span>
                Daftar Barang
            </a>

            <a class="<?= ($active ?? '') === 'klaim' ? 'active' : '' ?>"
               href="klaim.php">
                <span>✓</span>
                Pengajuan Klaim
            </a>

            <a class="<?= ($active ?? '') === 'profil' ? 'active' : '' ?>"
               href="profil.php">
                <span>♙</span>
                Profil Saya
            </a>

        <?php endif; ?>

    </nav>

    <div class="side-bottom">
        Sistem Informasi Barang Hilang &amp; Temuan
        <br>
        © <?= date('Y') ?> UNINDRA PGRI
    </div>
</aside>
