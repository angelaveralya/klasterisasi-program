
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

$namaUser = htmlspecialchars(
    $_SESSION['nama'] ?? 'Pengguna',
    ENT_QUOTES,
    'UTF-8'
);

function angka($nilai, $desimal = 2) {
    return number_format((float)$nilai, $desimal, ',', '.');
}

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| 1. AMBIL DATA KEANGGOTAAN KLASTER DAN VOLUME PERKARA
|--------------------------------------------------------------------------
*/

$queryPolsek = db_query($conn, "
    SELECT
        p.id_polsek,
        p.nama_polsek,
        h.klaster,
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
    ORDER BY h.klaster, p.nama_polsek
");

if (!$queryPolsek) {
    die("Gagal mengambil data Polsek: " . db_error($conn));
}

$polsek = [];
$clusterMembers = [];

while ($row = db_fetch_assoc($queryPolsek)) {
    $id = (int)$row['id_polsek'];
    $cluster = (int)$row['klaster'];

    $perkara2024 = (int)$row['perkara_2024'];
    $perkara2025 = (int)$row['perkara_2025'];

    $total = $perkara2024 + $perkara2025;
    $selisih = $perkara2025 - $perkara2024;

    $persentasePerubahan = $perkara2024 > 0
        ? ($selisih / $perkara2024) * 100
        : 0;

    $polsek[$id] = [
        'id' => $id,
        'nama' => $row['nama_polsek'],
        'klaster' => $cluster,
        '2024' => $perkara2024,
        '2025' => $perkara2025,
        'total' => $total,
        'selisih' => $selisih,
        'perubahan' => $persentasePerubahan,
        'jenis' => [],
        'waktu' => []
    ];

    if (!isset($clusterMembers[$cluster])) {
        $clusterMembers[$cluster] = [];
    }

    $clusterMembers[$cluster][] = $id;
}

ksort($clusterMembers);

/*
|--------------------------------------------------------------------------
| 2. AMBIL DETAIL JENIS KEJAHATAN
|--------------------------------------------------------------------------
*/

$queryJenis = db_query($conn, "
    SELECT
        id_polsek,
        LOWER(TRIM(nama_jenis)) AS nama_jenis,
        SUM(jumlah_perkara) AS jumlah
    FROM detail_jenis_kejahatan
    WHERE tahun BETWEEN 2024 AND 2025
    GROUP BY id_polsek, LOWER(TRIM(nama_jenis))
");

if (!$queryJenis) {
    die("Gagal mengambil detail jenis kejahatan: " . db_error($conn));
}

$totalJenisGlobal = [];

while ($row = db_fetch_assoc($queryJenis)) {
    $id = (int)$row['id_polsek'];
    $jenis = trim($row['nama_jenis']);
    $jumlah = (int)$row['jumlah'];

    if (!isset($polsek[$id])) {
        continue;
    }

    $polsek[$id]['jenis'][$jenis] = $jumlah;

    if (!isset($totalJenisGlobal[$jenis])) {
        $totalJenisGlobal[$jenis] = 0;
    }

    $totalJenisGlobal[$jenis] += $jumlah;
}

/*
|--------------------------------------------------------------------------
| 3. MENENTUKAN LIMA JENIS KEJAHATAN TERBANYAK
|--------------------------------------------------------------------------
*/

arsort($totalJenisGlobal);

$jenisUtama = array_slice(
    array_keys($totalJenisGlobal),
    0,
    5
);

/*
|--------------------------------------------------------------------------
| 4. AMBIL DETAIL WAKTU KEJADIAN
|--------------------------------------------------------------------------
*/

$queryWaktu = db_query($conn, "
    SELECT
        id_polsek,
        LOWER(TRIM(rentang_waktu)) AS rentang_waktu,
        SUM(jumlah_perkara) AS jumlah
    FROM detail_waktu_kejadian
    WHERE tahun BETWEEN 2024 AND 2025
    GROUP BY id_polsek, LOWER(TRIM(rentang_waktu))
");

if (!$queryWaktu) {
    die("Gagal mengambil detail waktu kejadian: " . db_error($conn));
}

$daftarWaktu = [];

while ($row = db_fetch_assoc($queryWaktu)) {
    $id = (int)$row['id_polsek'];
    $waktu = trim($row['rentang_waktu']);
    $jumlah = (int)$row['jumlah'];

    if (!isset($polsek[$id])) {
        continue;
    }

    $polsek[$id]['waktu'][$waktu] = $jumlah;

    if (!in_array($waktu, $daftarWaktu, true)) {
        $daftarWaktu[] = $waktu;
    }
}

/*
|--------------------------------------------------------------------------
| 5. SUSUN PROFIL RATA-RATA SETIAP KLASTER
|--------------------------------------------------------------------------
*/

$profil = [];

foreach ($clusterMembers as $cluster => $anggota) {

    $jumlahAnggota = count($anggota);

    $profil[$cluster] = [
        'jumlah_anggota' => $jumlahAnggota,
        'anggota' => [],
        'rata_2024' => 0,
        'rata_2025' => 0,
        'rata_total' => 0,
        'rata_selisih' => 0,
        'rata_perubahan' => 0,
        'komposisi' => [],
        'waktu' => []
    ];

    foreach ($jenisUtama as $jenis) {
        $profil[$cluster]['komposisi'][$jenis] = 0;
    }

    $profil[$cluster]['komposisi']['lainnya'] = 0;

    foreach ($daftarWaktu as $waktu) {
        $profil[$cluster]['waktu'][$waktu] = 0;
    }

    foreach ($anggota as $id) {

        $item = $polsek[$id];

        $profil[$cluster]['anggota'][] = $item['nama'];

        $profil[$cluster]['rata_2024'] += $item['2024'];
        $profil[$cluster]['rata_2025'] += $item['2025'];
        $profil[$cluster]['rata_total'] += $item['total'];
        $profil[$cluster]['rata_selisih'] += $item['selisih'];
        $profil[$cluster]['rata_perubahan'] += $item['perubahan'];

        /*
         * Komposisi jenis kejahatan dihitung sebagai persentase
         * dari total perkara masing-masing Polsek.
         */
        if ($item['total'] > 0) {

            $jumlahLainnya = 0;

            foreach ($item['jenis'] as $jenis => $jumlah) {

                if (in_array($jenis, $jenisUtama, true)) {
                    $persentase = ($jumlah / $item['total']) * 100;

                    $profil[$cluster]['komposisi'][$jenis] +=
                        $persentase / $jumlahAnggota;
                } else {
                    $jumlahLainnya += $jumlah;
                }
            }

            $profil[$cluster]['komposisi']['lainnya'] +=
                (($jumlahLainnya / $item['total']) * 100) / $jumlahAnggota;

            /*
             * Distribusi waktu kejadian.
             */
            foreach ($daftarWaktu as $waktu) {
                $jumlahWaktu = $item['waktu'][$waktu] ?? 0;

                $persentaseWaktu = (
                    $jumlahWaktu / $item['total']
                ) * 100;

                $profil[$cluster]['waktu'][$waktu] +=
                    $persentaseWaktu / $jumlahAnggota;
            }
        }
    }

    /*
     * Menghitung nilai rata-rata volume dan perubahan.
     */
    if ($jumlahAnggota > 0) {
        $profil[$cluster]['rata_2024'] /= $jumlahAnggota;
        $profil[$cluster]['rata_2025'] /= $jumlahAnggota;
        $profil[$cluster]['rata_total'] /= $jumlahAnggota;
        $profil[$cluster]['rata_selisih'] /= $jumlahAnggota;
        $profil[$cluster]['rata_perubahan'] /= $jumlahAnggota;
    }
}

/*
|--------------------------------------------------------------------------
| 6. WARNA KLASTER
|--------------------------------------------------------------------------
*/

$warnaCluster = [
    1 => ['bg' => '#fff2d8', 'text' => '#a56d0c'],
    2 => ['bg' => '#fde8e9', 'text' => '#bd3f4a'],
    3 => ['bg' => '#e0f4ec', 'text' => '#197b5c']
];

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Detail Klaster | Sistem Klasterisasi</title>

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

/* PENGANTAR */
.intro-panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 19px 21px;
    margin-bottom: 20px;
    box-shadow: 0 4px 14px rgba(30,60,100,.03);
}

.intro-panel h2 {
    color: var(--navy);
    font-size: 15px;
    margin-bottom: 8px;
}

.intro-panel p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.8;
}

/* KARTU KLASTER */
.cluster-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    margin-bottom: 20px;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(30,60,100,.04);
}

.cluster-header {
    padding: 19px 22px;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.cluster-title {
    display: flex;
    align-items: center;
    gap: 11px;
}

.cluster-number {
    width: 39px;
    height: 39px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    font-weight: 800;
}

.cluster-title h2 {
    font-size: 15px;
    color: var(--navy);
    margin-bottom: 4px;
}

.cluster-title p {
    font-size: 10px;
    color: var(--muted);
}

.member-count {
    padding: 8px 12px;
    border-radius: 7px;
    font-size: 10px;
    font-weight: 700;
    background: #f1f5fa;
    color: #52647b;
}

.cluster-body {
    padding: 21px 22px;
}

/* ANGGOTA */
.section-title {
    font-size: 12px;
    color: var(--navy);
    font-weight: 700;
    margin-bottom: 12px;
}

.member-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 22px;
}

.member-tag {
    background: #f1f5fa;
    border: 1px solid #e5ebf3;
    padding: 8px 11px;
    border-radius: 7px;
    color: #52647b;
    font-size: 10px;
    font-weight: 600;
}

/* STATISTIK VOLUME */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 23px;
}

.stat-box {
    background: #f7f9fc;
    border: 1px solid #edf1f6;
    border-radius: 9px;
    padding: 14px;
}

.stat-label {
    color: var(--muted);
    font-size: 10px;
    margin-bottom: 9px;
}

.stat-value {
    color: var(--navy);
    font-size: 18px;
    font-weight: 800;
}

.stat-unit {
    font-size: 9px;
    color: var(--muted);
    margin-top: 5px;
}

/* TABEL PROFIL */
.profile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.profile-box {
    border: 1px solid var(--border);
    border-radius: 9px;
    overflow: hidden;
}

.profile-box h3 {
    font-size: 11px;
    color: var(--navy);
    padding: 13px 14px;
    background: #f7f9fc;
    border-bottom: 1px solid var(--border);
}

.profile-table {
    width: 100%;
    border-collapse: collapse;
}

.profile-table th,
.profile-table td {
    padding: 10px 12px;
    text-align: left;
    font-size: 10px;
    border-bottom: 1px solid #edf1f6;
}

.profile-table th {
    color: #718096;
    font-weight: 600;
}

.profile-table td {
    color: #42546a;
}

.profile-table td:last-child,
.profile-table th:last-child {
    text-align: right;
    font-weight: 700;
}

.profile-table tr:last-child td {
    border-bottom: none;
}

/* KETERANGAN */
.note {
    margin-top: 16px;
    padding: 13px 15px;
    background: #eff5fc;
    border-radius: 8px;
    color: #526b88;
    font-size: 10px;
    line-height: 1.8;
}

.empty-state {
    background: white;
    padding: 40px 20px;
    border: 1px solid var(--border);
    border-radius: 12px;
    text-align: center;
    color: var(--muted);
    font-size: 12px;
}

.footer {
    text-align: center;
    padding: 20px 5px;
    color: #91a0b3;
    font-size: 10px;
}

/* RESPONSIVE */
@media(max-width: 1000px) {
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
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

    .cluster-body {
        padding: 15px;
    }

    .profile-grid {
        grid-template-columns: 1fr;
    }

    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .stat-value {
        font-size: 16px;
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
            <h1>Detail Karakteristik Klaster</h1>
            <p>
                Gambaran karakteristik setiap kelompok wilayah berdasarkan
                hasil pengolahan algoritma K-Means.
            </p>
        </div>

        <div class="user-info">
            <div class="user-avatar">👤</div>
            <span><?= $namaUser ?></span>
        </div>
    </header>

    <!-- PENJELASAN -->
    <section class="intro-panel">
        <h2>Profil Hasil Pengelompokan</h2>
        <p>
            Halaman ini menyajikan karakteristik kelompok Polsek berdasarkan
            volume perkara, perubahan jumlah perkara, komposisi jenis
            kejahatan, dan distribusi waktu kejadian pada periode 2024–2025.
            Nilai profil merupakan rata-rata persentase atau jumlah dari
            Polsek yang menjadi anggota masing-masing klaster.
        </p>
    </section>

    <?php if (count($profil) > 0): ?>

        <?php foreach ($profil as $cluster => $data): ?>

            <?php
                $warna = $warnaCluster[$cluster] ?? [
                    'bg' => '#eeeeee',
                    'text' => '#777777'
                ];
            ?>

            <section class="cluster-card">

                <div class="cluster-header">

                    <div class="cluster-title">

                        <div class="cluster-number"
                             style="background:<?= $warna['bg'] ?>;
                                    color:<?= $warna['text'] ?>;">
                            <?= $cluster ?>
                        </div>

                        <div>
                            <h2>Karakteristik Klaster <?= $cluster ?></h2>
                            <p>Profil kelompok wilayah Polsek</p>
                        </div>

                    </div>

                    <div class="member-count">
                        <?= $data['jumlah_anggota'] ?> Polsek
                    </div>

                </div>

                <div class="cluster-body">

                    <!-- ANGGOTA KLASTER -->
                    <h3 class="section-title">Anggota Wilayah</h3>

                    <div class="member-list">
                        <?php foreach ($data['anggota'] as $anggota): ?>
                            <span class="member-tag">
                                <?= aman($anggota) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>

                    <!-- VOLUME DAN PERUBAHAN -->
                    <h3 class="section-title">
                        Volume dan Perubahan Jumlah Perkara
                    </h3>

                    <div class="stats-grid">

                        <div class="stat-box">
                            <div class="stat-label">Rata-rata Perkara 2024</div>
                            <div class="stat-value">
                                <?= angka($data['rata_2024'], 2) ?>
                            </div>
                            <div class="stat-unit">Perkara per Polsek</div>
                        </div>

                        <div class="stat-box">
                            <div class="stat-label">Rata-rata Perkara 2025</div>
                            <div class="stat-value">
                                <?= angka($data['rata_2025'], 2) ?>
                            </div>
                            <div class="stat-unit">Perkara per Polsek</div>
                        </div>

                        <div class="stat-box">
                            <div class="stat-label">Rata-rata Selisih</div>
                            <div class="stat-value">
                                <?= angka($data['rata_selisih'], 2) ?>
                            </div>
                            <div class="stat-unit">2025 dikurangi 2024</div>
                        </div>

                        <div class="stat-box">
                            <div class="stat-label">Rata-rata Perubahan</div>
                            <div class="stat-value">
                                <?= angka($data['rata_perubahan'], 2) ?>%
                            </div>
                            <div class="stat-unit">Persentase perubahan</div>
                        </div>

                    </div>

                    <!-- KOMPOSISI DAN WAKTU -->
                    <div class="profile-grid">

                        <div class="profile-box">

                            <h3>Komposisi Jenis Kejahatan</h3>

                            <table class="profile-table">
                                <thead>
                                    <tr>
                                        <th>Jenis Kejahatan</th>
                                        <th>Rata-rata (%)</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($jenisUtama as $jenis): ?>
                                        <tr>
                                            <td><?= aman(ucwords($jenis)) ?></td>
                                            <td>
                                                <?= angka($data['komposisi'][$jenis] ?? 0) ?>%
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <tr>
                                        <td><strong>Lainnya</strong></td>
                                        <td>
                                            <?= angka($data['komposisi']['lainnya'] ?? 0) ?>%
                                        </td>
                                    </tr>

                                </tbody>
                            </table>

                        </div>

                        <div class="profile-box">

                            <h3>Distribusi Waktu Kejadian</h3>

                            <table class="profile-table">
                                <thead>
                                    <tr>
                                        <th>Rentang Waktu</th>
                                        <th>Rata-rata (%)</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($daftarWaktu as $waktu): ?>
                                        <tr>
                                            <td><?= aman(ucwords($waktu)) ?></td>
                                            <td>
                                                <?= angka($data['waktu'][$waktu] ?? 0) ?>%
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                </tbody>
                            </table>

                        </div>

                    </div>

                    <div class="note">
                        <strong>Catatan interpretasi:</strong>
                        Nilai pada bagian ini merupakan rata-rata karakteristik
                        anggota klaster. Nomor klaster adalah label kelompok
                        yang dihasilkan algoritma K-Means, bukan urutan tingkat
                        risiko. Interpretasi kelompok perlu mempertimbangkan
                        seluruh variabel dan hasil evaluasi Silhouette Score.
                    </div>

                </div>

            </section>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">
            <h3>Profil klaster belum tersedia</h3>
            <p>
                Belum ditemukan hasil klasterisasi untuk periode 2024–2025.
                Silakan hubungi administrator.
            </p>
        </div>

    <?php endif; ?>

    <div class="footer">
        Sistem Klasterisasi Daerah Rawan Kejahatan
        &copy; <?= date('Y') ?> Polrestabes Makassar
    </div>

</main>

</body>
</html>
