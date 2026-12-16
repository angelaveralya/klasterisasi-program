
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Pemeriksaan hak akses
if (!isset($_SESSION['id_user']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$nama_admin = htmlspecialchars($_SESSION['nama'] ?? 'Administrator');

// Periode penelitian
$tahun_awal = 2024;
$tahun_akhir = 2025;

// =====================================
// MENGAMBIL RINGKASAN DATABASE
// =====================================

// Jumlah Polsek
$q_polsek = mysqli_query($conn, "SELECT COUNT(*) AS total FROM polsek");
$total_polsek = (int) mysqli_fetch_assoc($q_polsek)['total'];

// Total data perkara periode 2024-2025
$q_perkara = mysqli_query($conn, "
    SELECT
        COUNT(*) AS jumlah_data,
        COALESCE(SUM(jumlah_perkara), 0) AS total_perkara
    FROM jumlah_perkara
    WHERE tahun BETWEEN 2024 AND 2025
");

$data_perkara = mysqli_fetch_assoc($q_perkara);
$total_data = (int) $data_perkara['jumlah_data'];
$total_perkara = (int) $data_perkara['total_perkara'];

// Jumlah hasil klasterisasi
$q_hasil = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM hasil_klasterisasi
    WHERE tahun_awal = 2024 AND tahun_akhir = 2025
");

$total_hasil = (int) mysqli_fetch_assoc($q_hasil)['total'];

// Jumlah cluster
$q_cluster = mysqli_query($conn, "
    SELECT COUNT(DISTINCT klaster) AS total
    FROM hasil_klasterisasi
    WHERE tahun_awal = 2024 AND tahun_akhir = 2025
");

$total_cluster = (int) mysqli_fetch_assoc($q_cluster)['total'];

// Ringkasan anggota setiap cluster
$q_ringkasan = mysqli_query($conn, "
    SELECT
        klaster,
        COUNT(*) AS jumlah
    FROM hasil_klasterisasi
    WHERE tahun_awal = 2024 AND tahun_akhir = 2025
    GROUP BY klaster
    ORDER BY klaster
");

// Daftar hasil klasterisasi
$q_daftar = mysqli_query($conn, "
    SELECT
        p.nama_polsek,
        h.klaster,
        h.kategori_risiko
    FROM hasil_klasterisasi h
    JOIN polsek p ON p.id_polsek = h.id_polsek
    WHERE h.tahun_awal = 2024
      AND h.tahun_akhir = 2025
    ORDER BY h.klaster, p.nama_polsek
");

function angka($nilai) {
    return number_format((int)$nilai, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<link rel="stylesheet" href="sidebar.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Admin | Klasterisasi Kejahatan</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f3f6fb;
    color: #24364b;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 255px;
    background: #173b65;
    color: white;
    padding: 25px 16px;
    flex-shrink: 0;
}

.brand {
    padding: 5px 12px 28px;
    border-bottom: 1px solid rgba(255,255,255,0.15);
    margin-bottom: 25px;
}

.brand h2 {
    font-size: 20px;
    margin-bottom: 7px;
}

.brand p {
    color: #c4d5e8;
    font-size: 12px;
    line-height: 1.5;
}

.menu-title {
    color: #a9c1dc;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1px;
    padding: 0 12px;
    margin: 20px 0 10px;
}

/* TOMBOL DROPDOWN PENGOLAHAN DATA */
.menu-group-toggle {
    width: 100%;
    border: 0;
    background: transparent;
    color: #a9c1dc;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px;
    margin: 14px 0 5px;
    border-radius: 8px;
    font-family: inherit;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1px;
    text-align: left;
    cursor: pointer;
    transition: 0.2s;
}

.menu-group-toggle:hover,
.menu-group-toggle.open {
    background: #234d7b;
    color: #ffffff;
}

.menu-group-toggle .arrow {
    font-size: 15px;
    transition: transform 0.2s;
}

.menu-group-toggle.open .arrow {
    transform: rotate(180deg);
}

/* SUBMENU */
.menu-submenu {
    display: none;
    padding-left: 12px;
    margin-bottom: 8px;
}

.menu-submenu.show {
    display: block;
}

.menu-submenu a {
    font-size: 13px;
    padding: 10px 12px;
    border-left: 2px solid rgba(196, 213, 232, 0.35);
    border-radius: 0 8px 8px 0;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #e6eef8;
    text-decoration: none;
    padding: 12px;
    margin-bottom: 5px;
    border-radius: 8px;
    font-size: 14px;
    transition: 0.2s;
}

.menu a:hover,
.menu a.active {
    background: #2d5c91;
    color: white;
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 17px;
}

.logout {
    margin-top: 30px;
    border-top: 1px solid rgba(255,255,255,0.15);
    padding-top: 20px;
}

.logout a {
    color: #ffd4d4;
}

/* KONTEN */
.main {
    flex: 1;
    min-width: 0;
}

.topbar {
    height: 75px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 30px;
    border-bottom: 1px solid #e3eaf2;
}

.topbar h3 {
    font-size: 17px;
    color: #193e68;
}

.admin-info {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
}

.avatar {
    width: 37px;
    height: 37px;
    border-radius: 50%;
    background: #dceafb;
    color: #1c4d80;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.content {
    padding: 30px;
    max-width: 1500px;
    margin: auto;
}

.welcome {
    margin-bottom: 25px;
}

.welcome h1 {
    color: #193e68;
    font-size: 25px;
    margin-bottom: 9px;
}

.welcome p {
    color: #718096;
    font-size: 14px;
    line-height: 1.6;
}

/* KARTU STATISTIK */
.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border: 1px solid #e4eaf2;
    border-radius: 12px;
    padding: 22px;
    box-shadow: 0 3px 12px rgba(25,55,90,0.035);
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
}

.stat-label {
    color: #78879a;
    font-size: 13px;
}

.stat-icon {
    width: 40px;
    height: 40px;
    background: #e9f2ff;
    color: #347dcc;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 19px;
}

.stat-number {
    color: #193e68;
    font-size: 27px;
    font-weight: bold;
    margin-bottom: 6px;
}

.stat-note {
    font-size: 12px;
    color: #8a98a9;
}

/* PANEL */
.panel-grid {
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    gap: 20px;
    margin-bottom: 25px;
}

.panel {
    background: white;
    border: 1px solid #e4eaf2;
    border-radius: 12px;
    padding: 22px;
    box-shadow: 0 3px 12px rgba(25,55,90,0.035);
}

.panel h3 {
    color: #193e68;
    font-size: 16px;
    margin-bottom: 7px;
}

.panel-desc {
    color: #8794a5;
    font-size: 12px;
    margin-bottom: 22px;
}

/* CLUSTER */
.cluster-item {
    margin-bottom: 19px;
}

.cluster-info {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    margin-bottom: 8px;
}

.cluster-info strong {
    color: #294b70;
}

.progress {
    height: 9px;
    background: #edf1f6;
    border-radius: 20px;
    overflow: hidden;
}

.progress-bar {
    height: 100%;
    background: #347dcc;
    border-radius: 20px;
}

/* INFORMASI */
.info-box {
    background: #f3f7fc;
    border-radius: 9px;
    padding: 15px;
    margin-bottom: 12px;
}

.info-box strong {
    display: block;
    color: #244b75;
    font-size: 14px;
    margin-bottom: 6px;
}

.info-box p {
    color: #78879a;
    font-size: 12px;
    line-height: 1.5;
}

/* TABEL */
.table-panel {
    background: white;
    border: 1px solid #e4eaf2;
    border-radius: 12px;
    padding: 22px;
    overflow: hidden;
}

.table-panel h3 {
    color: #193e68;
    font-size: 16px;
    margin-bottom: 7px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 18px;
    min-width: 550px;
}

th {
    background: #193f6b;
    color: white;
    text-align: left;
    padding: 13px;
    font-size: 12px;
}

td {
    border-bottom: 1px solid #edf0f5;
    padding: 13px;
    font-size: 13px;
    color: #52647a;
}

tr:hover td {
    background: #f7faff;
}

.badge {
    display: inline-block;
    background: #e8f1fc;
    color: #2865a2;
    border-radius: 20px;
    padding: 5px 10px;
    font-size: 11px;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #8794a5;
}

.footer {
    text-align: center;
    padding: 25px;
    color: #98a4b3;
    font-size: 12px;
}

/* RESPONSIVE */
@media (max-width: 1050px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .panel-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
    }

    .content {
        padding: 18px;
    }

    .topbar {
        padding: 0 18px;
    }
}

@media (max-width: 420px) {
    .stats {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
<?php include __DIR__ . '/sidebar.php'; ?>

    <!-- KONTEN UTAMA -->
    <main class="main">

        <header class="topbar">

            <h3>Dashboard Admin</h3>

            <div class="admin-info">
                <div class="avatar">A</div>
                <span><?= $nama_admin ?></span>
            </div>

        </header>

        <section class="content">

            <div class="welcome">

                <h1>Selamat Datang, <?= $nama_admin ?>!</h1>

                <p>
                    Ringkasan informasi pengelolaan data kriminalitas
                    dan hasil klasterisasi wilayah Polrestabes Makassar.
                </p>

            </div>

            <!-- STATISTIK -->
            <div class="stats">

                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-label">Total Wilayah Polsek</span>
                        <span class="stat-icon">⌖</span>
                    </div>

                    <div class="stat-number"><?= angka($total_polsek) ?></div>
                    <div class="stat-note">Wilayah penelitian</div>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-label">Total Perkara</span>
                        <span class="stat-icon">▤</span>
                    </div>

                    <div class="stat-number"><?= angka($total_perkara) ?></div>
                    <div class="stat-note">Akumulasi tahun 2024–2025</div>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-label">Data Perkara</span>
                        <span class="stat-icon">▦</span>
                    </div>

                    <div class="stat-number"><?= angka($total_data) ?></div>
                    <div class="stat-note">Catatan Polsek dan tahun</div>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <span class="stat-label">Hasil Klasterisasi</span>
                        <span class="stat-icon">◈</span>
                    </div>

                    <div class="stat-number"><?= angka($total_hasil) ?></div>
                    <div class="stat-note"><?= angka($total_cluster) ?> kelompok cluster</div>

                </div>

            </div>

            <!-- RINGKASAN CLUSTER -->
            <div class="panel-grid">

                <div class="panel">

                    <h3>Ringkasan Hasil Klasterisasi</h3>

                    <p class="panel-desc">
                        Distribusi anggota Polsek berdasarkan hasil K-Means periode 2024–2025.
                    </p>

                    <?php if ($total_hasil > 0): ?>

                        <?php while ($cluster = mysqli_fetch_assoc($q_ringkasan)): ?>

                            <?php
                            $jumlah = (int)$cluster['jumlah'];
                            $persen = ($total_hasil > 0)
                                ? ($jumlah / $total_hasil) * 100
                                : 0;
                            ?>

                            <div class="cluster-item">

                                <div class="cluster-info">
                                    <strong>Cluster <?= angka($cluster['klaster']) ?></strong>
                                    <span><?= angka($jumlah) ?> Polsek (<?= number_format($persen, 1) ?>%)</span>
                                </div>

                                <div class="progress">
                                    <div class="progress-bar"
                                         style="width: <?= $persen ?>%">
                                    </div>
                                </div>

                            </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <p class="empty">Belum ada hasil klasterisasi.</p>

                    <?php endif; ?>

                </div>

                <div class="panel">

                    <h3>Informasi Penelitian</h3>

                    <p class="panel-desc">
                        Informasi umum sistem klasterisasi.
                    </p>

                    <div class="info-box">
                        <strong>Metode Penelitian</strong>
                        <p>Algoritma K-Means Clustering.</p>
                    </div>

                    <div class="info-box">
                        <strong>Evaluasi Cluster</strong>
                        <p>Silhouette Score untuk menilai kualitas pengelompokan.</p>
                    </div>

                    <div class="info-box">
                        <strong>Periode Data</strong>
                        <p>Data kriminalitas tahun 2024–2025.</p>
                    </div>

                    <div class="info-box">
                        <strong>Objek Penelitian</strong>
                        <p>12 wilayah Kepolisian Sektor (Polsek) di wilayah hukum Polrestabes Makassar.</p>
                    </div>

                </div>

            </div>

            <!-- TABEL HASIL -->
            <div class="table-panel">

                <h3>Data Hasil Klasterisasi Polsek</h3>

                <p class="panel-desc">
                    Daftar anggota cluster yang tersimpan di database.
                </p>

                <div class="table-wrap">

                    <table>

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Polsek</th>
                                <th>Cluster</th>
                                <th>Kategori Risiko</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (mysqli_num_rows($q_daftar) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($q_daftar)): ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($row['nama_polsek']) ?>
                                    </td>

                                    <td>
                                        <span class="badge">
                                            Cluster <?= angka($row['klaster']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['kategori_risiko']) ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="empty">
                                    Belum ada data hasil klasterisasi.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

        <footer class="footer">
            Sistem Informasi Klasterisasi Daerah Rawan Kejahatan
            &copy; <?= date('Y') ?> Polrestabes Makassar
        </footer>

    </main>

</div>

<!-- JAVASCRIPT DROPDOWN -->
<script>
function togglePengolahanData() {
    const submenu = document.getElementById('submenuPengolahanData');
    const tombol = document.getElementById('togglePengolahanData');

    const terbuka = submenu.classList.toggle('show');

    tombol.classList.toggle('open', terbuka);
    tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
}
</script>

</body>
</html>
