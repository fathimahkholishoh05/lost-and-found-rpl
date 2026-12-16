<header class="topbar">
    <div class="crumb">

        Lost &amp; Found /

        <?= e(ucfirst($active ?? 'Dashboard')) ?>

    </div>
    <div class="user-chip">

        <span class="avatar">

            <?= e(strtoupper(substr(namaPengguna(), 0, 1))) ?>

        </span>

        <?= e(namaPengguna()) ?>
        <a
            href="logout.php"
            style="color: #315fae; margin-left: 7px"
        >

            Keluar ↗
        </a>
    </div>
</header>
