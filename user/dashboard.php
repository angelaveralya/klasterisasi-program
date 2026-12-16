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

/* AMBIL DATA POLSEK */
$polsek = [];

$queryPolsek = db_query($conn, "
    SELECT
        p.id_polsek,
        p.nama_polsek,
        COALESCE(SUM(CASE WHEN j.tahun = 2024
            THEN j.jumlah_perkara ELSE 0 END), 0) AS perkara_2024,
        COALESCE(SUM(CASE WHEN j.tahun = 2025
            THEN j.jumlah_perkara ELSE 0 END), 0) AS perkara_2025
    FROM polsek p
    LEFT JOIN jumlah_perkara j
        ON p.id_polsek = j.id_polsek
    GROUP BY p.id_polsek, p.nama_polsek
    ORDER BY p.nama_polsek
");

if (!$queryPolsek) {
    die("Gagal mengambil data Polsek: " . db_error($conn));
}

while ($row = db_fetch_assoc($queryPolsek)) {
    $polsek[(int)$row['id_polsek']] = [
        'id' => (int)$row['id_polsek'],
        'nama' => $row['nama_polsek'],
        '2024' => (int)$row['perkara_2024'],
        '2025' => (int)$row['perkara_2025'],
        'klaster' => 0
    ];
}

/* AMBIL HASIL KLASTERISASI */
$queryCluster = db_query($conn, "
    SELECT
        h.id_polsek,
        h.klaster,
        h.kategori_risiko,
        h.tanggal_proses
    FROM hasil_klasterisasi h
    WHERE h.tahun_awal = $tahunAwal
      AND h.tahun_akhir = $tahunAkhir
");

if (!$queryCluster) {
    die("Gagal mengambil hasil klasterisasi: " . db_error($conn));
}

while ($row = db_fetch_assoc($queryCluster)) {
    $id = (int)$row['id_polsek'];

    if (isset($polsek[$id])) {
        $polsek[$id]['klaster'] = (int)$row['klaster'];
    }
}

/* HITUNG RINGKASAN */
$totalPolsek = count($polsek);
$total2024 = 0;
$total2025 = 0;
$totalCluster = [];
$totalAnggota = [];

foreach ($polsek as $p) {
    $total2024 += $p['2024'];
    $total2025 += $p['2025'];

    if ($p['klaster'] > 0) {
        $totalCluster[$p['klaster']] = true;

        if (!isset($totalAnggota[$p['klaster']])) {
            $totalAnggota[$p['klaster']] = 0;
        }

        $totalAnggota[$p['klaster']]++;
    }
}

ksort($totalAnggota);

$totalPerkara = $total2024 + $total2025;
$jumlahCluster = count($totalCluster);

/* SIAPKAN DATA JAVASCRIPT */
$dataPolsekJS = [];

foreach ($polsek as $p) {
    $dataPolsekJS[] = [
        'id' => $p['id'],
        'nama' => $p['nama'],
        '2024' => $p['2024'],
        '2025' => $p['2025'],
        'klaster' => $p['klaster']
    ];
}

$dataJSON = json_encode(
    $dataPolsekJS,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);

$namaUser = htmlspecialchars(
    $_SESSION['nama'] ?? 'Pengguna',
    ENT_QUOTES,
    'UTF-8'
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Pengguna | Sistem Klasterisasi</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- SIDEBAR -->
<link rel="stylesheet" href="sidebar.css">

<!-- LEAFLET -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
:root {
    --navy: #173b65;
    --navy-dark: #102b4b;
    --blue: #2876c7;
    --blue-light: #eaf3fc;
    --background: #f3f6fb;
    --text: #263b55;
    --muted: #718096;
    --border: #e2e9f2;
    --white: #ffffff;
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

/* AREA UTAMA */
.main {
    display: block;
    margin-left: 255px;
    width: calc(100% - 255px);
    min-width: 0;
    min-height: 100vh;
    padding: 28px;
    box-sizing: border-box;
}

/* HEADER */
.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 20px 24px;
    margin-bottom: 23px;
    box-shadow: 0 4px 15px rgba(30,60,100,.04);
}

.topbar h1 {
    color: var(--navy);
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 5px;
}

.topbar p {
    color: var(--muted);
    font-size: 12px;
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

/* FILTER */
.filter-bar {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-group label {
    font-size: 12px;
    color: #60738b;
    font-weight: 600;
}

.filter-group select {
    padding: 10px 13px;
    border: 1px solid #d7e1ed;
    border-radius: 8px;
    background: white;
    color: var(--navy);
    font-family: inherit;
    font-size: 12px;
    outline: none;
}

/* KARTU RINGKASAN */
.cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}

.card {
    min-width: 0;
    min-height: 120px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    border-radius: 13px;
    box-shadow: 0 5px 15px rgba(30,60,100,.07);
    transition: .2s;
}

.card:hover {
    transform: translateY(-3px);
}

.card:nth-child(1) {
    background: linear-gradient(135deg,#2463a6,#3d91e8);
}

.card:nth-child(2) {
    background: linear-gradient(135deg,#138a75,#20b486);
}

.card:nth-child(3) {
    background: linear-gradient(135deg,#d99524,#f2b544);
}

.card:nth-child(4) {
    background: linear-gradient(135deg,#7650b5,#9568d9);
}

.card-icon {
    width: 49px;
    height: 49px;
    flex-shrink: 0;
    border-radius: 12px;
    background: rgba(255,255,255,.19);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.card h2 {
    font-size: 25px;
    font-weight: 800;
    color: white;
    margin-bottom: 5px;
    overflow-wrap: anywhere;
}

.card p {
    font-size: 11px;
    color: rgba(255,255,255,.9);
    line-height: 1.5;
}

/* PANEL */
.content-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
    gap: 17px;
    margin-bottom: 20px;
}

.panel {
    min-width: 0;
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 21px;
    box-shadow: 0 4px 14px rgba(30,60,100,.04);
}

.panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 17px;
}

.panel-heading h3 {
    color: var(--navy);
    font-size: 15px;
    font-weight: 700;
}

.panel-subtitle {
    color: var(--muted);
    font-size: 11px;
    margin-top: 5px;
}

/* PETA */
#map {
    width: 100%;
    height: 350px;
    border-radius: 9px;
    border: 1px solid var(--border);
    z-index: 1;
}

.legend {
    display: flex;
    flex-wrap: wrap;
    gap: 13px;
    margin-top: 14px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #60738b;
    font-size: 11px;
}

.dot {
    width: 12px;
    height: 12px;
    display: inline-block;
    border-radius: 50%;
}

/* GRAFIK */
.chart-area {
    width: 100%;
    height: 350px;
    position: relative;
}

/* TABEL */
.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 560px;
    border-collapse: collapse;
    font-size: 12px;
}

th {
    padding: 13px 11px;
    text-align: center;
    color: white;
    background: var(--navy);
    font-weight: 600;
    white-space: nowrap;
}

td {
    padding: 12px 11px;
    text-align: center;
    border-bottom: 1px solid var(--border);
    color: #465b75;
}

tbody tr:nth-child(even) {
    background: #f5f8fc;
}

tbody tr:hover {
    background: #eaf3fc;
}

.cluster-badge {
    display: inline-block;
    min-width: 65px;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.cluster-1 {
    background: #fff0ce;
    color: #96620d;
}

.cluster-2 {
    background: #ffe0e2;
    color: #ad3740;
}

.cluster-3 {
    background: #d9f2e9;
    color: #147657;
}

.cluster-0 {
    background: #edf0f4;
    color: #697789;
}

.info-note {
    margin-top: 14px;
    padding: 12px 14px;
    border-radius: 8px;
    background: #eff5fc;
    color: #526b88;
    font-size: 11px;
    line-height: 1.7;
}

/* DETAIL KLASTER */
.cluster-tabs {
    display: flex;
    gap: 8px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

.cluster-tabs button {
    flex: 1;
    min-width: 80px;
    padding: 10px;
    border: 1px solid #dce5ef;
    background: #f3f6fa;
    border-radius: 8px;
    color: #52647b;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
}

.cluster-tabs button.active {
    background: var(--navy);
    border-color: var(--navy);
    color: white;
}

.detail-box {
    background: #f5f8fc;
    border: 1px solid #e1e9f2;
    padding: 17px;
    border-radius: 9px;
    font-size: 12px;
    line-height: 2;
    color: #52647b;
}

.detail-box strong {
    color: var(--navy);
}

.member-list {
    margin-top: 10px;
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

.member-chip {
    background: #e3edf9;
    color: #234f7d;
    border-radius: 20px;
    padding: 7px 10px;
    font-size: 10px;
    font-weight: 600;
}

.empty-message {
    padding: 25px;
    text-align: center;
    color: #8190a3;
    font-size: 12px;
}

.footer {
    text-align: center;
    padding: 18px 5px;
    color: #91a0b3;
    font-size: 10px;
}

/* RESPONSIVE */
@media(max-width: 1150px) {
    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .content-grid {
        grid-template-columns: 1fr;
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

    .filter-bar {
        justify-content: flex-start;
    }

    .cards {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .card {
        padding: 14px 11px;
        min-height: 100px;
        gap: 9px;
    }

    .card-icon {
        width: 37px;
        height: 37px;
        font-size: 19px;
    }

    .card h2 {
        font-size: 20px;
    }

    .card p {
        font-size: 10px;
    }

    .panel {
        padding: 15px;
    }

    #map,
    .chart-area {
        height: 280px;
    }
}

@media(max-width: 380px) {
    .cards {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR BERSAMA -->
<?php include __DIR__ . '/sidebar.php'; ?>

<!-- KONTEN UTAMA -->
<main class="main" id="dashboard">

    <header class="topbar">
        <div>
            <h1>Dashboard Pengguna</h1>
            <p>Informasi hasil klasterisasi daerah rawan kejahatan Polrestabes Makassar</p>
        </div>

        <div class="user-info">
            <div class="user-avatar">👤</div>
            <span><?= $namaUser ?></span>
        </div>
    </header>

    <!-- FILTER -->
    <div class="filter-bar">

        <div class="filter-group">
            <label for="periode">Periode:</label>
            <select id="periode">
                <option value="gabungan">2024 – 2025</option>
                <option value="2024">2024</option>
                <option value="2025">2025</option>
            </select>
        </div>

        <div class="filter-group">
            <label for="filterPolsek">Polsek:</label>
            <select id="filterPolsek">
                <option value="semua">Semua Polsek</option>

                <?php foreach ($polsek as $p): ?>
                    <option value="<?= $p['id'] ?>">
                        <?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

    </div>

    <!-- KARTU RINGKASAN -->
    <section class="cards">

        <div class="card">
            <div class="card-icon">👥</div>
            <div>
                <h2 id="totalPolsek"><?= number_format($totalPolsek, 0, ',', '.') ?></h2>
                <p>Jumlah Polsek</p>
            </div>
        </div>

        <div class="card">
            <div class="card-icon">📁</div>
            <div>
                <h2 id="totalPerkara"><?= number_format($totalPerkara, 0, ',', '.') ?></h2>
                <p>Total Perkara</p>
            </div>
        </div>

        <div class="card">
            <div class="card-icon">📊</div>
            <div>
                <h2 id="jumlahCluster"><?= $jumlahCluster ?></h2>
                <p>Jumlah Klaster</p>
            </div>
        </div>

        <div class="card">
            <div class="card-icon">🧩</div>
            <div>
                <h2 id="anggotaCluster">
                    <?= implode(' | ', array_values($totalAnggota)) ?: '0' ?>
                </h2>
                <p>Anggota K1 | K2 | K3</p>
            </div>
        </div>

    </section>

    <!-- PETA DAN GRAFIK -->
    <section class="content-grid">

        <div class="panel" id="peta">

            <div class="panel-heading">
                <div>
                    <h3>Peta Persebaran Klaster</h3>
                    <p class="panel-subtitle">Persebaran hasil pengelompokan Polsek</p>
                </div>
            </div>

            <div id="map"></div>

            <div class="legend">
                <span class="legend-item">
                    <i class="dot" style="background:#D99A24"></i>
                    Klaster 1
                </span>

                <span class="legend-item">
                    <i class="dot" style="background:#D9535D"></i>
                    Klaster 2
                </span>

                <span class="legend-item">
                    <i class="dot" style="background:#239B78"></i>
                    Klaster 3
                </span>

                <span class="legend-item">
                    <i class="dot" style="background:#cccccc"></i>
                    Belum diproses
                </span>
            </div>

        </div>

        <div class="panel">

            <div class="panel-heading">
                <div>
                    <h3>Perbandingan Jumlah Perkara</h3>
                    <p class="panel-subtitle">Jumlah perkara berdasarkan keanggotaan klaster</p>
                </div>
            </div>

            <div class="chart-area">
                <canvas id="crimeChart"></canvas>
            </div>

        </div>

    </section>

    <!-- TABEL DAN DETAIL -->
    <section class="content-grid">

        <div class="panel" id="hasil">

            <div class="panel-heading">
                <div>
                    <h3>Hasil Klasterisasi Polsek</h3>
                    <p class="panel-subtitle">Keanggotaan berdasarkan periode 2024–2025</p>
                </div>
            </div>

            <div class="table-wrap">

                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Polsek</th>
                            <th>Perkara 2024</th>
                            <th>Perkara 2025</th>
                            <th>Klaster</th>
                        </tr>
                    </thead>

                    <tbody id="tableBody">

                    <?php if (count($polsek) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($polsek as $p): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td><?= number_format($p['2024'], 0, ',', '.') ?></td>

                                <td><?= number_format($p['2025'], 0, ',', '.') ?></td>

                                <td>
                                    <?php if ($p['klaster'] > 0): ?>
                                        <span class="cluster-badge cluster-<?= $p['klaster'] ?>">
                                            K<?= $p['klaster'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="cluster-badge cluster-0">
                                            Belum diproses
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">Data Polsek belum tersedia.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

            <div class="info-note">
                Catatan: Keanggotaan klaster ditampilkan berdasarkan hasil yang tersimpan
                pada database untuk periode 2024–2025.
            </div>

        </div>

        <div class="panel" id="detail">

            <div class="panel-heading">
                <div>
                    <h3>Detail Karakteristik Klaster</h3>
                    <p class="panel-subtitle">Pilih klaster untuk melihat anggotanya</p>
                </div>
            </div>

            <div class="cluster-tabs">
                <button class="active" onclick="showCluster(1,this)">Klaster 1</button>
                <button onclick="showCluster(2,this)">Klaster 2</button>
                <button onclick="showCluster(3,this)">Klaster 3</button>
            </div>

            <div class="detail-box" id="clusterDetail">
                Pilih salah satu klaster untuk melihat informasi anggotanya.
            </div>

            <div class="info-note">
                Nomor klaster merupakan identitas hasil pengelompokan K-Means,
                bukan urutan tingkat risiko kejahatan.
            </div>

        </div>

    </section>

    <div class="footer">
        Sistem Klasterisasi Daerah Rawan Kejahatan
        &copy; <?= date('Y') ?> Polrestabes Makassar
    </div>

</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
/* DATA DARI DATABASE */
const dataPolsek = <?= $dataJSON ?: '[]' ?>;

const warnaCluster = {
    1: '#D99A24',
    2: '#D9535D',
    3: '#239B78',
    0: '#cccccc'
};

/* FORMAT ANGKA */
function formatAngka(angka) {
    return Number(angka || 0).toLocaleString('id-ID');
}

/* FILTER DATA */
const periodeSelect = document.getElementById('periode');
const filterPolsek = document.getElementById('filterPolsek');

function dataTerpilih() {
    const id = filterPolsek.value;

    return dataPolsek.filter(p => {
        return id === 'semua' || String(p.id) === id;
    });
}

function nilaiPerkara(p) {
    if (periodeSelect.value === '2024') {
        return p['2024'];
    }

    if (periodeSelect.value === '2025') {
        return p['2025'];
    }

    return p['2024'] + p['2025'];
}

/* PERBARUI KARTU RINGKASAN */
function updateCards() {
    const data = dataTerpilih();

    let total = 0;
    const anggota = {};

    data.forEach(p => {
        total += nilaiPerkara(p);

        if (p.klaster > 0) {
            anggota[p.klaster] = (anggota[p.klaster] || 0) + 1;
        }
    });

    document.getElementById('totalPolsek').textContent =
        formatAngka(data.length);

    document.getElementById('totalPerkara').textContent =
        formatAngka(total);

    const jumlahCluster = Object.keys(anggota).length;

    document.getElementById('jumlahCluster').textContent =
        jumlahCluster;

    document.getElementById('anggotaCluster').textContent =
        [1, 2, 3].map(k => anggota[k] || 0).join(' | ');
}

/* GRAFIK PERBANDINGAN */
const chart = new Chart(
    document.getElementById('crimeChart'),
    {
        type: 'bar',

        data: {
            labels: ['Klaster 1', 'Klaster 2', 'Klaster 3'],

            datasets: [
                {
                    label: '2024',
                    data: [0, 0, 0],
                    backgroundColor: '#3D91E8',
                    borderRadius: 6
                },
                {
                    label: '2025',
                    data: [0, 0, 0],
                    backgroundColor: '#20B486',
                    borderRadius: 6
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom'
                }
            },

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    }
);

function updateChart() {
    const data = dataTerpilih();

    const jumlah2024 = [0, 0, 0];
    const jumlah2025 = [0, 0, 0];

    data.forEach(p => {
        if (p.klaster >= 1 && p.klaster <= 3) {
            const index = p.klaster - 1;

            jumlah2024[index] += p['2024'];
            jumlah2025[index] += p['2025'];
        }
    });

    chart.data.datasets[0].data = jumlah2024;
    chart.data.datasets[1].data = jumlah2025;

    chart.update();
}

/* TABEL DINAMIS */
function updateTable() {
    const data = dataTerpilih();
    const tbody = document.getElementById('tableBody');

    if (data.length === 0) {
        tbody.innerHTML =
            '<tr><td colspan="5">Data tidak ditemukan.</td></tr>';
        return;
    }

    tbody.innerHTML = data.map((p, index) => {
        let badge = '';

        if (p.klaster > 0) {
            badge = `<span class="cluster-badge cluster-${p.klaster}">
                        K${p.klaster}
                     </span>`;
        } else {
            badge = '<span class="cluster-badge cluster-0">Belum diproses</span>';
        }

        return `
            <tr>
                <td>${index + 1}</td>
                <td>${escapeHTML(p.nama)}</td>
                <td>${formatAngka(p['2024'])}</td>
                <td>${formatAngka(p['2025'])}</td>
                <td>${badge}</td>
            </tr>
        `;
    }).join('');
}

function escapeHTML(value) {
    return String(value).replace(/[&<>"']/g, function(char) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];
    });
}

/* DETAIL KLASTER */
function showCluster(number, button) {
    document.querySelectorAll('.cluster-tabs button')
        .forEach(btn => btn.classList.remove('active'));

    button.classList.add('active');

    const members = dataPolsek.filter(p => p.klaster === number);

    const total2024 = members.reduce((sum, p) => sum + p['2024'], 0);
    const total2025 = members.reduce((sum, p) => sum + p['2025'], 0);

    const total = periodeSelect.value === '2024'
        ? total2024
        : periodeSelect.value === '2025'
            ? total2025
            : total2024 + total2025;

    let daftarAnggota = '';

    if (members.length > 0) {
        daftarAnggota = members.map(p =>
            `<span class="member-chip">${escapeHTML(p.nama)}</span>`
        ).join('');
    } else {
        daftarAnggota = '<span>Belum ada anggota klaster.</span>';
    }

    document.getElementById('clusterDetail').innerHTML = `
        <strong>Nama:</strong> Klaster ${number}<br>
        <strong>Jumlah anggota:</strong> ${members.length} Polsek<br>
        <strong>Total perkara:</strong> ${formatAngka(total)}<br>
        <strong>Anggota Polsek:</strong>
        <div class="member-list">${daftarAnggota}</div>
    `;
}

/* PETA LEAFLET */
const map = L.map('map').setView([-5.15, 119.43], 11);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
}).addTo(map);

let geoLayer = null;

/* NORMALISASI NAMA WILAYAH */
function normalisasiNama(nama) {
    return String(nama || '')
        .toLowerCase()
        .trim()
        .replace(/^polsek\s+/i, '')
        .replace(/[^a-z0-9]/g, '');
}

/* DATA POLSEK BERDASARKAN NAMA */
const clusterByName = {};

dataPolsek.forEach(p => {
    const namaNormal = normalisasiNama(p.nama);
    clusterByName[namaNormal] = p;
});

/* MEMUAT PETA GEOJSON */
fetch('../data/peta_12_polsek.geojson')
.then(response => {

    if (!response.ok) {
        throw new Error('File GeoJSON tidak ditemukan.');
    }

    return response.json();

})
.then(data => {

    geoLayer = L.geoJSON(data, {

        /* WARNA WILAYAH BERDASARKAN KLASTER */
        style: function(feature) {

            const nama = normalisasiNama(
                feature.properties.WADMKC
            );

            const p = clusterByName[nama];
            const cluster = p ? p.klaster : 0;

            return {
                color: '#ffffff',
                weight: 2,
                fillColor: warnaCluster[cluster] || warnaCluster[0],
                fillOpacity: 0.75
            };
        },

        /* INFORMASI POPUP */
        onEachFeature: function(feature, layer) {

            const nama = String(
                feature.properties.WADMKC || ''
            ).trim();

            const namaNormal = normalisasiNama(nama);
            const p = clusterByName[namaNormal];

            let informasi = `
                <div style="font-family:Arial,sans-serif;min-width:190px;">
                    <h3 style="color:#173b65;margin-bottom:8px;">
                        Kecamatan ${escapeHTML(nama)}
                    </h3>
            `;

            if (p) {

                informasi += `
                    <p><strong>Polsek:</strong>
                        ${escapeHTML(p.nama)}
                    </p>

                    <p><strong>Klaster:</strong>
                        ${p.klaster > 0 ? 'Klaster ' + p.klaster : 'Belum diproses'}
                    </p>

                    <hr style="margin:8px 0;border:0;border-top:1px solid #ddd;">

                    <p><strong>Perkara 2024:</strong>
                        ${formatAngka(p['2024'])}
                    </p>

                    <p><strong>Perkara 2025:</strong>
                        ${formatAngka(p['2025'])}
                    </p>

                    <p><strong>Total Perkara:</strong>
                        ${formatAngka(p['2024'] + p['2025'])}
                    </p>
                `;

            } else {

                informasi += `
                    <p>Data Polsek belum ditemukan.</p>
                `;

            }

            informasi += '</div>';

            layer.bindPopup(informasi);

            /* EFEK SAAT KURSOR DIARAHKAN */
            layer.on('mouseover', function() {
                layer.setStyle({
                    weight: 3,
                    color: '#263b55',
                    fillOpacity: 0.92
                });
            });

            layer.on('mouseout', function() {
                geoLayer.resetStyle(layer);
            });

        }

    }).addTo(map);

    if (geoLayer.getLayers().length > 0) {
        map.fitBounds(geoLayer.getBounds());
    }

})
.catch(error => {

    console.error('Kesalahan peta:', error);

    document.getElementById('map').innerHTML =
        '<div class="empty-message">Peta gagal dimuat. Periksa file GeoJSON dan koneksi internet.</div>';

});

/* FILTER PETA */
function updateMap() {

    if (!geoLayer) return;

    const selected = filterPolsek.value;

    geoLayer.eachLayer(layer => {

        const nama = normalisasiNama(
            layer.feature.properties.WADMKC
        );

        const p = clusterByName[nama];

        const cocok = selected === 'semua' ||
            (p && String(p.id) === selected);

        layer.setStyle({
            fillOpacity: cocok ? 0.75 : 0.08,
            opacity: cocok ? 1 : 0.25
        });

    });

}

/* PERBARUI SELURUH DASHBOARD */
function updateDashboard() {
    updateCards();
    updateChart();
    updateTable();
    updateMap();

    const activeTab = document.querySelector('.cluster-tabs button.active');

    if (activeTab) {
        const number = Array.from(
            document.querySelectorAll('.cluster-tabs button')
        ).indexOf(activeTab) + 1;

        showCluster(number, activeTab);
    }
}

periodeSelect.addEventListener('change', updateDashboard);
filterPolsek.addEventListener('change', updateDashboard);

/* INISIALISASI */
updateDashboard();

showCluster(
    1,
    document.querySelector('.cluster-tabs button')
);
</script>

</body>
</html>