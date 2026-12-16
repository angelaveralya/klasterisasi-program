
<?php
require_once __DIR__ . '/../config/bootstrap.php';
session_start();

require_once __DIR__ . '/../config/database.php';

// Pemeriksaan hak akses admin
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

$nama_admin = htmlspecialchars($_SESSION['nama'] ?? 'Administrator');

// Mengambil seluruh data Polsek
$query = db_query($conn, "
    SELECT
        p.id_polsek,
        p.kode_polsek,
        p.nama_polsek,
        COALESCE(SUM(
            CASE WHEN j.tahun = 2024
            THEN j.jumlah_perkara ELSE 0 END
        ), 0) AS perkara_2024,
        COALESCE(SUM(
            CASE WHEN j.tahun = 2025
            THEN j.jumlah_perkara ELSE 0 END
        ), 0) AS perkara_2025
    FROM polsek p
    LEFT JOIN jumlah_perkara j
        ON p.id_polsek = j.id_polsek
    GROUP BY
        p.id_polsek,
        p.kode_polsek,
        p.nama_polsek
    ORDER BY p.id_polsek ASC
");

if (!$query) {
    die("Gagal mengambil data Polsek: " . db_error($conn));
}

$total_polsek = db_num_rows($query);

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

<title>Data Polsek | Dashboard Admin</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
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
    border-bottom: 1px solid rgba(255,255,255,.15);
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
    transition: .2s;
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
    border-top: 1px solid rgba(255,255,255,.15);
    padding-top: 20px;
}

.logout a {
    color: #ffd4d4;
}

/* MAIN */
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

/* STATISTIK */
.stat-card {
    background: white;
    border: 1px solid #e4eaf2;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px rgba(25,55,90,.035);
}

.stat-label {
    color: #78879a;
    font-size: 13px;
    margin-bottom: 12px;
}

.stat-number {
    color: #193e68;
    font-size: 28px;
    font-weight: bold;
}

/* TABEL */
.table-panel {
    background: white;
    border: 1px solid #e4eaf2;
    border-radius: 12px;
    padding: 22px;
    box-shadow: 0 3px 12px rgba(25,55,90,.035);
}

.table-panel h3 {
    color: #193e68;
    font-size: 17px;
    margin-bottom: 8px;
}

.description {
    color: #8794a5;
    font-size: 13px;
    margin-bottom: 18px;
    line-height: 1.5;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th {
    background: #193f6b;
    color: white;
    text-align: left;
    padding: 14px;
    font-size: 12px;
}

td {
    border-bottom: 1px solid #edf0f5;
    padding: 14px;
    font-size: 13px;
    color: #52647a;
}

tr:hover td {
    background: #f7faff;
}

.number {
    text-align: center;
}

.badge {
    display: inline-block;
    background: #e8f1fc;
    color: #2865a2;
    padding: 5px 10px;
    border-radius: 20px;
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

@media(max-width: 700px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
    }

    .content {
        padding: 18px;
    }

    .topbar {
        padding: 0 18px;
    }
}
</style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
<?php include __DIR__ . '/sidebar.php'; ?>

    <!-- KONTEN -->
    <main class="main">

        <header class="topbar">
            <h3>Data Polsek</h3>

            <div class="admin-info">
                <div class="avatar">A</div>
                <span><?= $nama_admin ?></span>
            </div>
        </header>

        <section class="content">

            <div class="welcome">
                <h1>Data Wilayah Polsek</h1>
                <p>
                    Informasi wilayah Kepolisian Sektor yang menjadi
                    objek penelitian klasterisasi daerah rawan kejahatan.
                </p>
            </div>

            <div class="stat-card">
                <div class="stat-label">Total Wilayah Polsek</div>
                <div class="stat-number">
                    <?= angka($total_polsek) ?>
                </div>
            </div>

            <div class="table-panel">

                <h3>Daftar Data Polsek</h3>

                <p class="description">
                    Data wilayah diambil langsung dari database sistem.
                    Jumlah perkara menampilkan data tahun 2024 dan 2025.
                </p>

                <div class="table-wrap">

                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Kode Polsek</th>
                                <th>Nama Polsek</th>
                                <th class="number">Perkara 2024</th>
                                <th class="number">Perkara 2025</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($total_polsek > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($row = db_fetch_assoc($query)): ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <span class="badge">
                                            <?= htmlspecialchars($row['kode_polsek']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['nama_polsek']) ?>
                                    </td>

                                    <td class="number">
                                        <?= angka($row['perkara_2024']) ?>
                                    </td>

                                    <td class="number">
                                        <?= angka($row['perkara_2025']) ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="empty">
                                    Belum terdapat data Polsek.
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

</body>
</html>
