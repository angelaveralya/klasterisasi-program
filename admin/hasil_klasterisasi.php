
<?php
require_once __DIR__ . '/../config/bootstrap.php';
session_start();

require_once __DIR__ . '/../config/database.php';

// ========================================
// 1. PEMERIKSAAN HAK AKSES
// ========================================
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

// ========================================
// 2. PENGATURAN PERIODE
// ========================================
$tahun_awal = 2024;
$tahun_akhir = 2025;

$nama_admin = htmlspecialchars(
    $_SESSION['nama'] ?? 'Administrator',
    ENT_QUOTES,
    'UTF-8'
);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function angka($value) {
    return number_format((int)$value, 0, ',', '.');
}

// ========================================
// 3. MENGAMBIL DATA HASIL KLASTERISASI
// ========================================
$query = db_query($conn, "
    SELECT
        h.id_polsek,
        h.klaster,
        h.kategori_risiko,
        p.nama_polsek,

        COALESCE(SUM(
            CASE
                WHEN j.tahun = 2024 THEN j.jumlah_perkara
                ELSE 0
            END
        ), 0) AS perkara_2024,

        COALESCE(SUM(
            CASE
                WHEN j.tahun = 2025 THEN j.jumlah_perkara
                ELSE 0
            END
        ), 0) AS perkara_2025

    FROM hasil_klasterisasi h

    INNER JOIN polsek p
        ON p.id_polsek = h.id_polsek

    LEFT JOIN jumlah_perkara j
        ON j.id_polsek = h.id_polsek
        AND j.tahun BETWEEN 2024 AND 2025

    WHERE h.tahun_awal = 2024
      AND h.tahun_akhir = 2025

    GROUP BY
        h.id_polsek,
        h.klaster,
        h.kategori_risiko,
        p.nama_polsek

    ORDER BY
        h.klaster ASC,
        p.nama_polsek ASC
");

if (!$query) {
    die("Gagal mengambil data hasil klasterisasi: " . e(db_error($conn)));
}

// ========================================
// 4. MENYIAPKAN DATA DAN STATISTIK
// ========================================
$daftar_hasil = [];

$total_polsek = 0;
$total_cluster = [];
$total_perkara_2024 = 0;
$total_perkara_2025 = 0;

while ($row = db_fetch_assoc($query)) {

    $daftar_hasil[] = $row;

    $total_polsek++;

    $cluster = (int)$row['klaster'];

    if (!isset($total_cluster[$cluster])) {
        $total_cluster[$cluster] = 0;
    }

    $total_cluster[$cluster]++;

    $total_perkara_2024 += (int)$row['perkara_2024'];
    $total_perkara_2025 += (int)$row['perkara_2025'];
}

$jumlah_cluster = count($total_cluster);

// ========================================
// 5. INFORMASI STATUS DATA
// ========================================
$data_tersedia = ($total_polsek > 0);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Hasil Klasterisasi | Admin</title>

<link rel="stylesheet" href="sidebar.css">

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

/* KONTEN UTAMA */
.main {
    margin-left: 255px;
    min-height: 100vh;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.topbar h1 {
    color: #193e68;
    font-size: 25px;
    margin-bottom: 8px;
}

.description {
    color: #718096;
    font-size: 14px;
    line-height: 1.6;
}

.admin-label {
    background: white;
    padding: 10px 16px;
    border-radius: 8px;
    color: #3478c7;
    font-size: 13px;
    border: 1px solid #dce5ef;
}

/* INFORMASI PERIODE */
.period-info {
    background: #eaf2fc;
    border-left: 4px solid #347dcc;
    border-radius: 8px;
    padding: 15px 18px;
    margin-bottom: 22px;
    color: #31577e;
    font-size: 13px;
    line-height: 1.6;
}

/* STATISTIK */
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

.stat-card p {
    color: #78879a;
    font-size: 13px;
    margin-bottom: 13px;
}

.stat-card h2 {
    color: #193e68;
    font-size: 27px;
}

/* PANEL */
.panel {
    background: white;
    border: 1px solid #e4eaf2;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px rgba(25,55,90,0.035);
}

.panel h2 {
    color: #193e68;
    font-size: 17px;
    margin-bottom: 8px;
}

.panel-description {
    color: #8794a5;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 20px;
}

/* DISTRIBUSI CLUSTER */
.cluster-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.cluster-card {
    border: 1px solid #e3eaf3;
    background: #f9fbfe;
    border-radius: 10px;
    padding: 20px;
}

.cluster-card h3 {
    color: #244b75;
    font-size: 15px;
    margin-bottom: 13px;
}

.cluster-number {
    font-size: 26px;
    font-weight: bold;
    color: #193e68;
    margin-bottom: 7px;
}

.cluster-card p {
    font-size: 12px;
    color: #8794a5;
}

.progress {
    height: 8px;
    background: #e5ebf3;
    border-radius: 20px;
    overflow: hidden;
    margin-top: 15px;
}

.progress-bar {
    height: 100%;
    background: #347dcc;
    border-radius: 20px;
}

/* TABEL */
.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #193f6b;
    color: white;
    padding: 14px 12px;
    font-size: 12px;
    text-align: center;
    white-space: nowrap;
}

td {
    border-bottom: 1px solid #edf0f5;
    padding: 13px 12px;
    font-size: 13px;
    color: #52647a;
    text-align: center;
}

td:nth-child(3) {
    text-align: left;
}

tr:hover td {
    background: #f7faff;
}

/* BADGE */
.cluster-badge {
    display: inline-block;
    background: #e8f1fc;
    color: #2865a2;
    border-radius: 20px;
    padding: 6px 12px;
    font-size: 11px;
    font-weight: bold;
}

.status-badge {
    display: inline-block;
    background: #f0f2f5;
    color: #65758a;
    border-radius: 20px;
    padding: 6px 10px;
    font-size: 11px;
}

/* KOSONG */
.empty {
    text-align: center;
    padding: 35px 20px;
    color: #8794a5;
    font-size: 13px;
}

.empty strong {
    display: block;
    color: #193e68;
    font-size: 16px;
    margin-bottom: 9px;
}

/* KETERANGAN */
.note {
    background: #f3f7fc;
    border-radius: 8px;
    padding: 16px;
    color: #687d94;
    font-size: 12px;
    line-height: 1.7;
}

.footer {
    text-align: center;
    padding: 22px;
    color: #98a4b3;
    font-size: 12px;
}

/* RESPONSIVE */
@media (max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 900px) {
    .main {
        padding: 20px;
    }
}

@media (max-width: 700px) {
    .main {
        margin-left: 0;
        padding: 18px;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .cluster-grid {
        grid-template-columns: 1fr;
    }
}
</style>

</head>

<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <!-- HEADER -->
    <header class="topbar">

        <div>
            <h1>Hasil Klasterisasi</h1>

            <p class="description">
                Informasi hasil pengelompokan wilayah Polsek
                menggunakan algoritma K-Means.
            </p>
        </div>

        <div class="admin-label">
            Administrator
        </div>

    </header>

    <!-- PERIODE -->
    <div class="period-info">

        <strong>Periode Penelitian: 2024–2025</strong><br>

        Metode pengelompokan: K-Means Clustering |
        Jumlah cluster: 3

    </div>

    <?php if ($data_tersedia): ?>

        <!-- STATISTIK -->
        <section class="stats">

            <div class="stat-card">
                <p>Total Polsek Dikelompokkan</p>
                <h2><?= angka($total_polsek) ?></h2>
            </div>

            <div class="stat-card">
                <p>Jumlah Cluster</p>
                <h2><?= angka($jumlah_cluster) ?></h2>
            </div>

            <div class="stat-card">
                <p>Total Perkara Tahun 2024</p>
                <h2><?= angka($total_perkara_2024) ?></h2>
            </div>

            <div class="stat-card">
                <p>Total Perkara Tahun 2025</p>
                <h2><?= angka($total_perkara_2025) ?></h2>
            </div>

        </section>

        <!-- DISTRIBUSI CLUSTER -->
        <section class="panel">

            <h2>Distribusi Anggota Cluster</h2>

            <p class="panel-description">
                Jumlah wilayah Polsek yang termasuk dalam setiap kelompok.
            </p>

            <div class="cluster-grid">

                <?php for ($i = 1; $i <= 3; $i++): ?>

                    <?php
                    $jumlah = $total_cluster[$i] ?? 0;

                    $persen = ($total_polsek > 0)
                        ? ($jumlah / $total_polsek) * 100
                        : 0;
                    ?>

                    <div class="cluster-card">

                        <h3>Cluster <?= $i ?></h3>

                        <div class="cluster-number">
                            <?= angka($jumlah) ?>
                        </div>

                        <p>
                            Polsek (<?= number_format($persen, 1) ?>%)
                        </p>

                        <div class="progress">

                            <div
                                class="progress-bar"
                                style="width: <?= $persen ?>%">
                            </div>

                        </div>

                    </div>

                <?php endfor; ?>

            </div>

        </section>

        <!-- TABEL HASIL -->
        <section class="panel">

            <h2>Daftar Hasil Klasterisasi Polsek</h2>

            <p class="panel-description">
                Keanggotaan setiap Polsek berdasarkan hasil K-Means
                yang tersimpan dalam database.
            </p>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>ID Polsek</th>
                            <th>Nama Polsek</th>
                            <th>Perkara 2024</th>
                            <th>Perkara 2025</th>
                            <th>Hasil Cluster</th>
                            <th>Kategori Risiko</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($daftar_hasil as $index => $row): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= angka($row['id_polsek']) ?>
                                </td>

                                <td>
                                    <?= e($row['nama_polsek']) ?>
                                </td>

                                <td>
                                    <?= angka($row['perkara_2024']) ?>
                                </td>

                                <td>
                                    <?= angka($row['perkara_2025']) ?>
                                </td>

                                <td>
                                    <span class="cluster-badge">
                                        Cluster <?= angka($row['klaster']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status-badge">
                                        <?= e($row['kategori_risiko']) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- KETERANGAN -->
        <section class="panel">

            <h2>Keterangan Hasil</h2>

            <div class="note">

                <strong>Informasi:</strong>

                <p>
                    Hasil klasterisasi menunjukkan pengelompokan 12 wilayah
                    Polsek ke dalam tiga cluster berdasarkan hasil pengolahan
                    algoritma K-Means.
                </p>

                <p style="margin-top: 8px;">
                    Nomor cluster merupakan identitas kelompok hasil
                    pengelompokan. Penafsiran karakteristik setiap cluster
                    dilakukan berdasarkan profil data masing-masing kelompok.
                </p>

                <p style="margin-top: 8px;">
                    Kategori risiko belum ditetapkan secara otomatis oleh
                    halaman ini dan ditampilkan sesuai nilai yang tersimpan
                    di database.
                </p>

            </div>

        </section>

    <?php else: ?>

        <!-- JIKA BELUM ADA HASIL -->
        <section class="panel">

            <div class="empty">

                <strong>Belum Ada Hasil Klasterisasi</strong>

                Hasil K-Means belum ditemukan untuk periode 2024–2025.

                <p style="margin-top: 12px;">
                    Silakan lakukan import hasil K-Means terlebih dahulu
                    melalui menu Pengolahan Data.
                </p>

            </div>

        </section>

    <?php endif; ?>

</main>

<footer class="footer">
    Sistem Informasi Klasterisasi Daerah Rawan Kejahatan
    &copy; <?= date('Y') ?> Polrestabes Makassar
</footer>

</body>
</html>
