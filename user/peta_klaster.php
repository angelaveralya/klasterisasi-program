
<?php
require_once __DIR__ . '/../config/bootstrap.php';
session_start();

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'user') {
    header('Location: ../login.php');
    exit;
}

require_once '../config/database.php';

/* PERIODE KLASTERISASI */
$tahunAwal = 2024;
$tahunAkhir = 2025;

/* AMBIL DATA POLSEK DAN JUMLAH PERKARA */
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
    SELECT id_polsek, klaster
    FROM hasil_klasterisasi
    WHERE tahun_awal = $tahunAwal
      AND tahun_akhir = $tahunAkhir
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

/* SIAPKAN DATA JAVASCRIPT */
$dataPolsekJS = array_values($polsek);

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

<title>Peta Klaster | Sistem Klasterisasi</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="sidebar.css">

<link rel="stylesheet"
href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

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

/* AREA UTAMA */
.main {
    margin-left: 255px;
    width: calc(100% - 255px);
    min-width: 0;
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

/* PANEL PETA */
.map-panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px;
    box-shadow: 0 4px 14px rgba(30,60,100,.04);
}

.panel-heading {
    margin-bottom: 17px;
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
    line-height: 1.6;
}

/* PETA */
#map {
    width: 100%;
    height: 570px;
    border: 1px solid var(--border);
    border-radius: 10px;
    z-index: 1;
}

/* LEGENDA */
.legend {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    margin-top: 18px;
    padding: 14px;
    background: #f7f9fc;
    border-radius: 9px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #52647b;
    font-size: 11px;
    font-weight: 600;
}

.legend-color {
    width: 15px;
    height: 15px;
    border-radius: 4px;
}

.cluster-1-color {
    background: #D99A24;
}

.cluster-2-color {
    background: #D9535D;
}

.cluster-3-color {
    background: #239B78;
}

.cluster-0-color {
    background: #cccccc;
}

/* CATATAN */
.info-note {
    margin-top: 17px;
    padding: 13px 15px;
    background: #eff5fc;
    border-radius: 8px;
    color: #526b88;
    font-size: 11px;
    line-height: 1.8;
}

/* STATUS PETA */
.map-status {
    display: none;
    padding: 20px;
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

/* RESPONSIVE */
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

    .map-panel {
        padding: 14px;
    }

    #map {
        height: 420px;
    }

    .legend {
        gap: 12px;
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
            <h1>Peta Persebaran Klaster</h1>
            <p>
                Pemetaan hasil pengelompokan daerah berdasarkan data kriminalitas
                Polrestabes Makassar periode 2024–2025.
            </p>
        </div>

        <div class="user-info">
            <div class="user-avatar">👤</div>
            <span><?= $namaUser ?></span>
        </div>
    </header>

    <!-- PANEL PETA -->
    <section class="map-panel">

        <div class="panel-heading">
            <h2>Peta Wilayah Klasterisasi Polsek</h2>
            <p>
                Klik wilayah pada peta untuk melihat informasi jumlah perkara
                dan keanggotaan klasternya.
            </p>
        </div>

        <div id="map"></div>

        <div id="mapStatus" class="map-status">
            Memuat data peta...
        </div>

        <!-- LEGENDA -->
        <div class="legend">

            <div class="legend-item">
                <span class="legend-color cluster-1-color"></span>
                Klaster 1
            </div>

            <div class="legend-item">
                <span class="legend-color cluster-2-color"></span>
                Klaster 2
            </div>

            <div class="legend-item">
                <span class="legend-color cluster-3-color"></span>
                Klaster 3
            </div>

            <div class="legend-item">
                <span class="legend-color cluster-0-color"></span>
                Belum diproses
            </div>

        </div>

        <div class="info-note">
            <strong>Catatan:</strong>
            Warna pada peta menunjukkan keanggotaan klaster hasil algoritma
            K-Means. Nomor klaster merupakan identitas kelompok, bukan
            urutan tingkat risiko kejahatan.
        </div>

    </section>

    <div class="footer">
        Sistem Klasterisasi Daerah Rawan Kejahatan
        &copy; <?= date('Y') ?> Polrestabes Makassar
    </div>

</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
/* DATA POLSEK DARI DATABASE */
const dataPolsek = <?= $dataJSON ?: '[]' ?>;

/* WARNA KLASTER */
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

/* ESCAPE HTML */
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

/* SIAPKAN DATA BERDASARKAN NAMA POLSEK */
const clusterByName = {};

dataPolsek.forEach(p => {
    clusterByName[p.nama.trim().toLowerCase()] = p;
});

/* INISIALISASI PETA */
const map = L.map('map').setView([-5.15, 119.43], 11);

/* PETA DASAR */
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

/* STATUS PETA */
const mapStatus = document.getElementById('mapStatus');

mapStatus.style.display = 'block';

/* MEMUAT GEOJSON */
fetch('../data/peta_12_polsek.geojson')
.then(response => {

    if (!response.ok) {
        throw new Error('File GeoJSON tidak ditemukan.');
    }

    return response.json();

})
.then(data => {

    const geoLayer = L.geoJSON(data, {

        /* WARNA WILAYAH BERDASARKAN KLASTER */
        style: function(feature) {

            const namaWilayah = String(
                feature.properties.WADMKC || ''
            ).trim().toLowerCase();

            const p = clusterByName[namaWilayah];

            const cluster = p ? p.klaster : 0;

            return {
                color: '#ffffff',
                weight: 2,
                fillColor: warnaCluster[cluster] || warnaCluster[0],
                fillOpacity: 0.78
            };
        },

        /* INFORMASI SAAT WILAYAH DIKLIK */
        onEachFeature: function(feature, layer) {

            const namaWilayah = String(
                feature.properties.WADMKC || ''
            ).trim();

            const p = clusterByName[namaWilayah.toLowerCase()];

            let informasi = `
                <div style="font-family:Arial,sans-serif;min-width:190px;">
                    <h3 style="color:#173b65;margin-bottom:9px;">
                        ${escapeHTML(namaWilayah)}
                    </h3>
            `;

            if (p) {

                const cluster = p.klaster;

                informasi += `
                    <p><strong>Nama Polsek:</strong> ${escapeHTML(p.nama)}</p>
                    <p><strong>Klaster:</strong>
                        ${cluster > 0 ? 'Klaster ' + cluster : 'Belum diproses'}
                    </p>
                    <hr style="margin:8px 0;border:0;border-top:1px solid #ddd;">
                    <p><strong>Perkara 2024:</strong> ${formatAngka(p['2024'])}</p>
                    <p><strong>Perkara 2025:</strong> ${formatAngka(p['2025'])}</p>
                    <p><strong>Total Perkara:</strong>
                        ${formatAngka(p['2024'] + p['2025'])}
                    </p>
                `;

            } else {

                informasi += `
                    <p>Data Polsek belum ditemukan untuk wilayah ini.</p>
                `;

            }

            informasi += '</div>';

            layer.bindPopup(informasi);

            /* EFEK HOVER */
            layer.on('mouseover', function() {
                layer.setStyle({
                    weight: 3,
                    color: '#263b55',
                    fillOpacity: 0.9
                });
            });

            layer.on('mouseout', function() {
                geoLayer.resetStyle(layer);
            });

        }

    }).addTo(map);

    /* SESUAIKAN ZOOM DENGAN WILAYAH */
    if (geoLayer.getLayers().length > 0) {
        map.fitBounds(geoLayer.getBounds());
    }

    mapStatus.style.display = 'none';

})
.catch(error => {

    console.error('Kesalahan peta:', error);

    mapStatus.style.display = 'block';

    mapStatus.innerHTML = `
        Peta gagal dimuat. Periksa keberadaan file
        <strong>peta_12_polsek.geojson</strong>
        dan koneksi internet.
    `;

});
</script>

</body>
</html>
