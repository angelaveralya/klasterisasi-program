
<?php
$halamanAktif = basename($_SERVER['PHP_SELF']);

$menuUser = [
    [
        'nama' => 'Dashboard',
        'file' => 'dashboard.php',
        'ikon' => '🏠'
    ],
    [
        'nama' => 'Peta Klaster',
        'file' => 'peta_klaster.php',
        'ikon' => '🗺️'
    ],
    [
        'nama' => 'Hasil Klasterisasi',
        'file' => 'hasil_klasterisasi.php',
        'ikon' => '📋'
    ],
    [
        'nama' => 'Detail Klaster',
        'file' => 'detail_klaster.php',
        'ikon' => '📊'
    ]
];
?>

<aside class="sidebar-user">

    <div class="user-brand">
        <div class="user-brand-icon">📊</div>

        <h2>
            Sistem Klasterisasi
            <span>Kriminalitas</span>
        </h2>

        <p>Polrestabes Makassar</p>
    </div>

    <div class="user-menu-title">MENU UTAMA</div>

    <nav class="user-nav">

        <?php foreach ($menuUser as $menu): ?>

            <a
                href="<?= htmlspecialchars($menu['file']) ?>"
                class="<?= $halamanAktif === $menu['file'] ? 'active' : '' ?>"
            >
                <span class="user-menu-icon">
                    <?= $menu['ikon'] ?>
                </span>

                <span>
                    <?= htmlspecialchars($menu['nama']) ?>
                </span>
            </a>

        <?php endforeach; ?>

    </nav>

    <div class="user-logout">
        <a href="../logout.php">
            <span class="user-menu-icon">🚪</span>
            <span>Logout</span>
        </a>
    </div>

</aside>
