
<?php
$halamanAktif = basename($_SERVER['PHP_SELF']);

$menuPengolahan = [
    'proses_klasterisasi.php',
    'import_hasil_cluster.php',
    'hasil_klasterisasi.php'
];

$pengolahanAktif = in_array($halamanAktif, $menuPengolahan);
?>

<aside class="sidebar-admin">

    <div class="sidebar-menu-title">MENU UTAMA</div>

    <nav class="sidebar-nav">

        <a href="dashboard.php"
           class="<?= $halamanAktif == 'dashboard.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">▦</span>
            Dashboard
        </a>

        <a href="data_polsek.php"
           class="<?= $halamanAktif == 'data_polsek.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">⌖</span>
            Data Polsek
        </a>

        <a href="input_data.php"
           class="<?= $halamanAktif == 'input_data.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">＋</span>
            Input Data Kejahatan
        </a>

        <a href="import_excel.php"
           class="<?= $halamanAktif == 'import_excel.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">⇧</span>
            Import Data Perkara
        </a>

        <a href="import_detail.php"
           class="<?= $halamanAktif == 'import_detail.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">▤</span>
            Import Data Detail
        </a>

        <button type="button"
                class="sidebar-group-toggle <?= $pengolahanAktif ? 'open' : '' ?>"
                id="togglePengolahanData"
                aria-expanded="<?= $pengolahanAktif ? 'true' : 'false' ?>"
                aria-controls="submenuPengolahanData">

            <span>
                <span class="sidebar-icon">◈</span>
                PENGOLAHAN DATA
            </span>

            <span class="sidebar-arrow">⌃</span>
        </button>

        <div id="submenuPengolahanData"
             class="sidebar-submenu <?= $pengolahanAktif ? 'show' : '' ?>">

            <a href="proses_klasterisasi.php"
               class="<?= $halamanAktif == 'proses_klasterisasi.php' ? 'active' : '' ?>">
                <span class="sidebar-icon">⚙</span>
                Proses Klasterisasi
            </a>

            <a href="import_hasil_cluster.php"
               class="<?= $halamanAktif == 'import_hasil_cluster.php' ? 'active' : '' ?>">
                <span class="sidebar-icon">⇩</span>
                Import Hasil K-Means
            </a>

            <a href="hasil_klasterisasi.php"
               class="<?= $halamanAktif == 'hasil_klasterisasi.php' ? 'active' : '' ?>">
                <span class="sidebar-icon">▧</span>
                Hasil Klasterisasi
            </a>

        </div>

        <a href="manajemen_user.php"
           class="<?= $halamanAktif == 'manajemen_user.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">♙</span>
            Manajemen Pengguna
        </a>

    </nav>

    <div class="sidebar-logout">
        <a href="../logout.php">
            <span class="sidebar-icon">↪</span>
            Logout
        </a>
    </div>

</aside>

<script>
(function () {
    const tombol = document.getElementById('togglePengolahanData');
    const submenu = document.getElementById('submenuPengolahanData');

    if (!tombol || !submenu) return;

    tombol.addEventListener('click', function () {
        const terbuka = submenu.classList.toggle('show');

        tombol.classList.toggle('open', terbuka);
        tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
    });
})();
</script>
