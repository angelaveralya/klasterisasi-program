
<?php
require_once __DIR__ . '/../config/bootstrap.php';
session_start();

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'user') {
    header('Location: ../login.php');
    exit;
}

require_once '../config/database.php';

$tahunAwal = 2024;
$tahunAkhir = 2025;

/* MENGAMBIL DATA HASIL KLASTERISASI */
$query = db_query($conn, "
    SELECT
        p.id_polsek,
        p.nama_polsek,
        h.klaster,
        h.kategori_risiko,
        h.tanggal_proses,
        COALESCE(j24.jumlah_perkara, 0) AS perkara_2024,
        COALESCE(j25.jumlah_perkara, 0) AS perkara_2025
    FROM hasil_klasterisasi h
    INNER JOIN polsek p
        ON h.id_polsek = p.id_polsek
    LEFT JOIN jumlah_perkara j24
        ON p.id_polsek = j24.id_polsek
        AND j24.tahun = 2024
    LEFT JOIN jumlah_perkara j25
        ON p.id_polsek = j25.id_polsek
        AND j25.tahun = 2025
    WHERE h.tahun_awal = $tahunAwal
      AND h.tahun_akhir = $tahunAkhir
    ORDER BY h.klaster ASC, p.nama_polsek ASC
");

if (!$query) {
    die("Gagal mengambil hasil klasterisasi: " . db_error($conn));
}

$dataHasil = [];
while ($row = db_fetch_assoc($query)) {
    $row['perkara_2024'] = (int)$row['perkara_2024'];
    $row['perkara_2025'] = (int)$row['perkara_2025'];
    $row['klaster'] = (int)$row['klaster'];
    $row['total_perkara'] = $row['perkara_2024'] + $row['perkara_2025'];
    $dataHasil[] = $row;
}

$totalData = count($dataHasil);

$namaUser = htmlspecialchars(
    $_SESSION['nama'] ?? 'Pengguna',
    ENT_QUOTES,
    'UTF-8'
);

function formatAngka($angka) {
    return number_format((int)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Hasil Klasterisasi | Sistem Klasterisasi</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="sidebar.css">

<style>
:root {
    --navy: #173b65;
    --background: #f3f6fb;
    --text: #263b55;
    --muted: #718096;
    --border: #e2e9f2;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', Arial, sans-serif;
    background: var(--background);
    color: var(--text);
}

.main {
    margin-left: 255px;
    width: calc(100% - 255px);
    min-height: 100vh;
    padding: 28px;
}

/* HEADER */
.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 20px 24px;
    margin-bottom: 22px;
    box-shadow: 0 4px 15px rgba(30,60,100,.04);
}

.topbar h1 {
    color: var(--navy);
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 6px;
}

.topbar p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.6;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #eff5fc;
    padding: 9px 14px;
    border-radius: 9px;
    color: var(--navy);
    font-size: 12px;
    font-weight: 600;
}

.user-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #d6e8fb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
}

/* PANEL TABEL */
.content-panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px;
    box-shadow: 0 4px 14px rgba(30,60,100,.04);
}

.panel-heading {
    margin-bottom: 18px;
}

.panel-heading h2 {
    color: var(--navy);
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 6px;
}

.panel-heading p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
}

/* INFORMASI PERIODE */
.period-label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 12px;
    background: #eff5fc;
    color: #315d89;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 18px;
}

/* TABEL */
.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 750px;
    border-collapse: collapse;
}

thead {
    background: #f3f6fb;
}

th {
    color: #52647b;
    font-size: 10px;
    font-weight: 700;
    text-align: left;
    padding: 15px 13px;
    border-bottom: 1px solid var(--border);
    white-space: nowrap;
}

td {
    color: #42546a;
    font-size: 11px;
    padding: 15px 13px;
    border-bottom: 1px solid #edf1f6;
    white-space: nowrap;
}

tbody tr:hover {
    background: #f8fafd;
}

tbody tr:last-child td {
    border-bottom: none;
}

.number {
    color: #8190a3;
    width: 45px;
}

.polsek-name {
    color: #263b55;
    font-weight: 700;
}

.cluster-badge {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 700;
}

.cluster-1 {
    background: #fff2d8;
    color: #a56d0c;
}

.cluster-2 {
    background: #fde8e9;
    color: #bd3f4a;
}

.cluster-3 {
    background: #e0f4ec;
    color: #197b5c;
}

.cluster-unknown {
    background: #eeeeee;
    color: #777777;
}

.total {
    color: var(--navy);
    font-weight: 700;
}

/* KETERANGAN */
.info-note {
    margin-top: 20px;
    padding: 14px 16px;
    background: #eff5fc;
    border-radius: 8px;
    color: #526b88;
    font-size: 11px;
    line-height: 1.8;
}

.empty-state {
    padding: 35px 15px;
    text-align: center;
    color: #8190a3;
    font-size: 12px;
}

.footer {
    text-align: center;
    padding: 20px 5px;
    color: #91a0b3;
    font-size: 10px;
}

@media(max-width: 700px) {
    .main {
        margin-left: 0;
        width: 100%;
        padding: 16px;
    }

    .topbar {
        padding: 17px;
    }

    .topbar h1 {
        font-size: 20px;
    }

    .content-panel {
        padding: 14px;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <header class="topbar">
        <div>
            <h1>Hasil Klasterisasi</h1>
            <p>
                Daftar keanggotaan wilayah Polsek berdasarkan pengelompokan
                menggunakan algoritma K-Means.
            </p>
        </div>

        <div class="user-info">
            <div class="user-avatar">👤</div>
            <span><?= $namaUser ?></span>
        </div>
    </header>

    <section class="content-panel">

        <div class="panel-heading">
            <h2>Tabel Keanggotaan Klaster</h2>
            <p>
                Tabel berikut menyajikan hasil pengelompokan setiap Polsek
                beserta jumlah perkara pada tahun 2024 dan 2025.
            </p>
        </div>

        <div class="period-label">
            📅 Periode Pengolahan: 2024–2025
        </div>

        <?php if ($totalData > 0): ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Polsek</th>
                        <th>Klaster</th>
                        <th>Perkara 2024</th>
                        <th>Perkara 2025</th>
                        <th>Total Perkara</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($dataHasil as $index => $row): ?>

                    <?php
                        $clusterClass = 'cluster-unknown';

                        if ($row['klaster'] === 1) {
                            $clusterClass = 'cluster-1';
                        } elseif ($row['klaster'] === 2) {
                            $clusterClass = 'cluster-2';
                        } elseif ($row['klaster'] === 3) {
                            $clusterClass = 'cluster-3';
                        }
                    ?>

                    <tr>
                        <td class="number"><?= $index + 1 ?></td>

                        <td class="polsek-name">
                            <?= htmlspecialchars($row['nama_polsek']) ?>
                        </td>

                        <td>
                            <span class="cluster-badge <?= $clusterClass ?>">
                                Klaster <?= $row['klaster'] ?>
                            </span>
                        </td>

                        <td><?= formatAngka($row['perkara_2024']) ?></td>

                        <td><?= formatAngka($row['perkara_2025']) ?></td>

                        <td class="total">
                            <?= formatAngka($row['total_perkara']) ?>
                        </td>
                    </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php else: ?>

        <div class="empty-state">
            <h3>Data hasil klasterisasi belum tersedia</h3>
            <p>
                Belum ditemukan hasil pengelompokan untuk periode 2024–2025.
                Silakan hubungi administrator.
            </p>
        </div>

        <?php endif; ?>

        <div class="info-note">
            <strong>Keterangan:</strong>
            Nomor klaster menunjukkan kelompok yang dihasilkan oleh algoritma
            K-Means. Penentuan karakteristik setiap kelompok dijelaskan pada
            halaman Detail Klaster. Nomor klaster tidak secara otomatis
            menunjukkan tingkat risiko kejahatan.
        </div>

    </section>

    <div class="footer">
        Sistem Klasterisasi Daerah Rawan Kejahatan
        &copy; <?= date('Y') ?> Polrestabes Makassar
    </div>

</main>

</body>
</html>
