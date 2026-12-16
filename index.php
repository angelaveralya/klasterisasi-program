
<?php
/*
|--------------------------------------------------------------------------
| BERANDA PUBLIK SISTEM KLASTERISASI
|--------------------------------------------------------------------------
*/

require_once 'config/database.php';

$tahunAwal = 2024;
$tahunAkhir = 2025;

/* DATA RINGKASAN */
$totalPolsek = 0;
$totalPerkara = 0;
$totalCluster = 0;
$dataPeta = [];

/* MENGAMBIL DATA POLSEK, PERKARA, DAN HASIL KLASTER */
$query = mysqli_query($conn, "
    SELECT
        p.id_polsek,
        p.nama_polsek,
        COALESCE(j24.jumlah_perkara, 0) AS perkara_2024,
        COALESCE(j25.jumlah_perkara, 0) AS perkara_2025,
        h.klaster
    FROM polsek p
    LEFT JOIN jumlah_perkara j24
        ON p.id_polsek = j24.id_polsek
        AND j24.tahun = 2024
    LEFT JOIN jumlah_perkara j25
        ON p.id_polsek = j25.id_polsek
        AND j25.tahun = 2025
    LEFT JOIN hasil_klasterisasi h
        ON p.id_polsek = h.id_polsek
        AND h.tahun_awal = 2024
        AND h.tahun_akhir = 2025
    ORDER BY p.nama_polsek
");

if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {

        $row['id_polsek'] = (int)$row['id_polsek'];
        $row['perkara_2024'] = (int)$row['perkara_2024'];
        $row['perkara_2025'] = (int)$row['perkara_2025'];
        $row['klaster'] = $row['klaster'] !== null
            ? (int)$row['klaster']
            : 0;

        $totalPolsek++;
        $totalPerkara += $row['perkara_2024'] + $row['perkara_2025'];

        $dataPeta[] = $row;
    }
}

/* JUMLAH KLASTER YANG SUDAH TERSIMPAN */
$clusterUnik = [];

foreach ($dataPeta as $item) {
    if ($item['klaster'] > 0) {
        $clusterUnik[$item['klaster']] = true;
    }
}

$totalCluster = count($clusterUnik);

/* DATA UNTUK JAVASCRIPT */
$dataJSON = json_encode(
    $dataPeta,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sistem Klasterisasi Daerah Rawan Kejahatan | Polrestabes Makassar</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet"
href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
:root {
    --navy: #142d50;
    --blue: #3478c7;
    --blue-light: #eaf2fc;
    --text: #263b55;
    --muted: #74849a;
    --border: #e3eaf2;
    --background: #f5f8fc;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: 'Inter', Arial, sans-serif;
    background: white;
    color: var(--text);
}

a {
    text-decoration: none;
}

/* NAVBAR */
.navbar {
    width: 100%;
    background: white;
    border-bottom: 1px solid var(--border);
    position: sticky;
    top: 0;
    z-index: 1000;
}

.nav-container {
    max-width: 1180px;
    margin: auto;
    padding: 15px 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
}

.brand-icon {
    width: 43px;
    height: 43px;
    border-radius: 11px;
    background: linear-gradient(135deg, #173b65, #3478c7);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.brand-text h2 {
    color: var(--navy);
    font-size: 14px;
    font-weight: 800;
    line-height: 1.4;
}

.brand-text p {
    color: var(--muted);
    font-size: 10px;
}

.nav-menu {
    display: flex;
    align-items: center;
    gap: 27px;
}

.nav-menu a {
    color: #586b83;
    font-size: 12px;
    font-weight: 600;
    transition: .2s;
}

.nav-menu a:hover {
    color: var(--blue);
}

.login-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 19px;
    border-radius: 8px;
    background: var(--navy);
    color: white;
    font-size: 12px;
    font-weight: 700;
    transition: .2s;
}

.login-button:hover {
    background: var(--blue);
    transform: translateY(-1px);
}

/* HERO */
.hero {
    background:
        radial-gradient(circle at 85% 20%, rgba(90,151,219,.25), transparent 30%),
        linear-gradient(120deg, #102b4d, #1d4b7c 65%, #28649e);
    color: white;
    overflow: hidden;
}

.hero-container {
    max-width: 1180px;
    margin: auto;
    padding: 82px 25px 88px;
    display: grid;
    grid-template-columns: 1.2fr .8fr;
    align-items: center;
    gap: 55px;
}

.hero-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border: 1px solid rgba(255,255,255,.25);
    border-radius: 30px;
    background: rgba(255,255,255,.09);
    color: #dcecff;
    font-size: 10px;
    font-weight: 600;
    margin-bottom: 22px;
}

.hero h1 {
    font-size: clamp(30px, 4vw, 46px);
    line-height: 1.2;
    letter-spacing: -1.3px;
    font-weight: 800;
    max-width: 680px;
    margin-bottom: 20px;
}

.hero h1 span {
    color: #8dc3ff;
}

.hero-description {
    color: #d4e3f5;
    font-size: 13px;
    line-height: 1.9;
    max-width: 590px;
    margin-bottom: 28px;
}

.hero-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.hero-login {
    background: white;
    color: var(--navy);
    padding: 14px 22px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 800;
    transition: .2s;
}

.hero-login:hover {
    background: #e7f1fd;
    transform: translateY(-2px);
}

.hero-secondary {
    color: white;
    padding: 13px 18px;
    border: 1px solid rgba(255,255,255,.35);
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
}

.hero-secondary:hover {
    background: rgba(255,255,255,.1);
}

/* ILUSTRASI HERO */
.hero-visual {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}

.visual-card {
    width: 100%;
    max-width: 390px;
    background: rgba(255,255,255,.10);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 17px;
    padding: 25px;
    backdrop-filter: blur(8px);
    box-shadow: 0 20px 50px rgba(0,0,0,.15);
}

.visual-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
}

.visual-heading h3 {
    font-size: 13px;
}

.visual-heading span {
    font-size: 9px;
    color: #d5e6fa;
}


/* GAMBAR PETA INDONESIA - MAKASSAR */
.visual-map {
    width: 100%;
    aspect-ratio: 3 / 2;
    height: auto;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
    border-radius: 11px;
    background: #ffffff;
    border: 1px solid rgba(255,255,255,.18);
}

.visual-map .map-symbol {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center;
}

/* MEMPERBAIKI UKURAN GAMBAR PETA */
.visual-map .map-symbol img {
    display: block;
    width: 100%;
    height: 100%;
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    object-position: center;
}


#miniMap {
    width: 100%;
    height: 100%;
    background: #eaf2fc;
}

.mini-map-label {
    position: absolute;
    z-index: 500;
    left: 10px;
    top: 10px;
    background: rgba(20,45,80,.88);
    color: white;
    padding: 6px 9px;
    border-radius: 6px;
    font-size: 9px;
    font-weight: 700;
}

.mini-map-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-top: 12px;
}

.mini-map-legend span {
    display: flex;
    align-items: center;
    gap: 5px;
    color: #e7f1fc;
    font-size: 9px;
}

.mini-map-legend i {
    width: 9px;
    height: 9px;
    border-radius: 3px;
    display: inline-block;
}

.visual-stat-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 9px;
    margin-top: 17px;
}

.visual-stat {
    background: rgba(255,255,255,.11);
    padding: 13px 9px;
    border-radius: 8px;
}

.visual-stat strong {
    display: block;
    font-size: 19px;
    margin-bottom: 4px;
}

.visual-stat span {
    font-size: 9px;
    color: #d6e6f8;
}

/* SECTION UMUM */
.section {
    max-width: 1180px;
    margin: auto;
    padding: 65px 25px;
}

.section-heading {
    text-align: center;
    max-width: 650px;
    margin: 0 auto 35px;
}

.section-heading .eyebrow {
    color: var(--blue);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.3px;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.section-heading h2 {
    color: var(--navy);
    font-size: 27px;
    margin-bottom: 12px;
    font-weight: 800;
}

.section-heading p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.8;
}

/* STATISTIK */
.statistics {
    background: #f6f9fd;
    border-bottom: 1px solid var(--border);
}


.stats-container {
    max-width: 1180px;
    margin: auto;
    padding: 25px 25px 20px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    transform: none;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 11px;
    padding: 22px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 5px 18px rgba(30,60,100,.04);
}

.stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
    background: var(--blue-light);
}

.stat-card:nth-child(2) .stat-icon {
    background: #e3f4ec;
}

.stat-card:nth-child(3) .stat-icon {
    background: #fff1da;
}

.stat-card h3 {
    color: var(--navy);
    font-size: 23px;
    margin-bottom: 4px;
}

.stat-card p {
    color: var(--muted);
    font-size: 10px;
}

/* TENTANG */
.about-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.about-card {
    background: #f7f9fc;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 25px;
}

.about-card h3 {
    color: var(--navy);
    font-size: 15px;
    margin-bottom: 12px;
}

.about-card p {
    color: #667990;
    font-size: 11px;
    line-height: 1.9;
}

.about-icon {
    width: 43px;
    height: 43px;
    border-radius: 10px;
    background: #e3eefb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-bottom: 15px;
}

/* PETA */
.map-section {
    background: #f6f9fd;
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
}

.map-panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 18px;
    box-shadow: 0 5px 20px rgba(30,60,100,.04);
}

#map {
    width: 100%;
    height: 470px;
    border-radius: 9px;
    z-index: 1;
}

.map-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    margin-top: 17px;
    padding: 12px;
    background: #f7f9fc;
    border-radius: 8px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 10px;
    color: #586b83;
    font-weight: 600;
}

.legend-dot {
    width: 13px;
    height: 13px;
    border-radius: 4px;
}

.map-note {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.7;
    margin-top: 13px;
}

.map-status {
    padding: 14px;
    text-align: center;
    color: var(--muted);
    font-size: 11px;
}

/* METODE */
.method-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 17px;
}

.method-card {
    border: 1px solid var(--border);
    border-radius: 11px;
    padding: 22px;
    background: white;
}

.method-number {
    width: 35px;
    height: 35px;
    background: var(--blue-light);
    color: var(--blue);
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 13px;
    margin-bottom: 15px;
}

.method-card h3 {
    color: var(--navy);
    font-size: 13px;
    margin-bottom: 9px;
}

.method-card p {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.8;
}

/* CTA */
.cta {
    background: linear-gradient(110deg, #142d50, #28649e);
    color: white;
    text-align: center;
    padding: 55px 25px;
}

.cta h2 {
    font-size: 25px;
    margin-bottom: 12px;
}

.cta p {
    color: #d4e3f5;
    font-size: 11px;
    line-height: 1.8;
    margin-bottom: 22px;
}

.cta a {
    display: inline-block;
    background: white;
    color: var(--navy);
    padding: 13px 23px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
}

/* FOOTER */
.footer {
    background: #102642;
    color: #d5e2f1;
    padding: 28px 25px;
}

.footer-container {
    max-width: 1180px;
    margin: auto;
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
}

.footer strong {
    font-size: 12px;
}

.footer p {
    color: #9eb3cc;
    font-size: 10px;
    line-height: 1.8;
    margin-top: 5px;
}

/* RESPONSIVE */
@media(max-width: 850px) {
    .hero-container {
        grid-template-columns: 1fr;
        gap: 35px;
        padding-top: 60px;
    }

    .hero-visual {
        justify-content: flex-start;
    }

    .visual-card {
        max-width: 450px;
    }

    .nav-menu {
        gap: 14px;
    }
}

@media(max-width: 650px) {
    .nav-container {
        padding: 12px 16px;
    }

    .nav-menu {
        display: none;
    }

    .brand-text h2 {
        font-size: 12px;
    }

    .login-button {
        padding: 10px 13px;
        font-size: 10px;
    }

    .hero-container {
        padding: 52px 20px 60px;
    }

    .hero h1 {
        font-size: 31px;
    }

    .hero-description {
        font-size: 11px;
    }

    .stats-container {
        grid-template-columns: 1fr;
        padding: 20px;
        gap: 10px;
    }

    .section {
        padding: 48px 20px;
    }

    .section-heading h2 {
        font-size: 22px;
    }

    .about-grid,
    .method-grid {
        grid-template-columns: 1fr;
    }

    #map {
        height: 380px;
    }

    .map-panel {
        padding: 10px;
    }

    .footer-container {
        flex-direction: column;
    }
}
</style>
</head>

<body>

<!-- NAVIGASI -->
<nav class="navbar">
    <div class="nav-container">

        <a href="index.php" class="brand">
            <div class="brand-icon">📊</div>
            <div class="brand-text">
                <h2>Sistem Klasterisasi</h2>
                <p>Kriminalitas Polrestabes Makassar</p>
            </div>
        </a>

        <div class="nav-menu">
            <a href="#beranda">Beranda</a>
            <a href="#tentang">Tentang</a>
            <a href="#peta">Peta Klaster</a>
            <a href="#metode">Metode</a>
        </div>

        <a href="login.php" class="login-button">
            <span>🔐</span> Login
        </a>

    </div>
</nav>

<!-- HERO -->
<section class="hero" id="beranda">

    <div class="hero-container">

        <div class="hero-content">

            <div class="hero-label">
                <span>●</span>
                SISTEM INFORMASI KLASTERISASI
            </div>

            <h1>
                Pemetaan Daerah Rawan Kejahatan
                <span>Polrestabes Makassar</span>
            </h1>

            <p class="hero-description">
                Sistem informasi yang menerapkan algoritma K-Means untuk
                mengelompokkan wilayah Polsek berdasarkan pola kriminalitas.
                Hasil pengelompokan disajikan melalui visualisasi peta dan
                informasi karakteristik setiap klaster.
            </p>

            <div class="hero-actions">
                <a href="login.php" class="hero-login">
                    Masuk ke Sistem →
                </a>

                <a href="#tentang" class="hero-secondary">
                    Pelajari Sistem
                </a>
            </div>

        </div>

        <div class="hero-visual">

            <div class="visual-card">

                <div class="visual-heading">
                    <h3>Ringkasan Sistem</h3>
                    <span>Periode 2024–2025</span>
                </div>

              <div class="visual-map">
    <div class="map-symbol" style="width:100%; height:100%;">
        <img
            src="assets/peta-indonesia-makassar.png"
            alt="Peta Indonesia dengan fokus pencarian Kota Makassar dan 12 Polsek"
        >
    </div>
</div>

<div class="mini-map-legend">
    <span><i style="background:#D99A24"></i> Klaster 1</span>
    <span><i style="background:#D9535D"></i> Klaster 2</span>
    <span><i style="background:#239B78"></i> Klaster 3</span>
</div>

                <div class="visual-stat-grid">

                    <div class="visual-stat">
                        <strong><?= number_format($totalPolsek, 0, ',', '.') ?></strong>
                        <span>Wilayah Polsek</span>
                    </div>

                    <div class="visual-stat">
                        <strong><?= number_format($totalCluster, 0, ',', '.') ?></strong>
                        <span>Klaster</span>
                    </div>

                    <div class="visual-stat">
                        <strong>K-Means</strong>
                        <span>Algoritma</span>
                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- STATISTIK -->
<section class="statistics">

    <div class="stats-container">

        <div class="stat-card">
            <div class="stat-icon">🏢</div>
            <div>
                <h3><?= number_format($totalPolsek, 0, ',', '.') ?></h3>
                <p>Jumlah Wilayah Polsek</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📁</div>
            <div>
                <h3><?= number_format($totalPerkara, 0, ',', '.') ?></h3>
                <p>Total Perkara Tahun 2024–2025</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div>
                <h3><?= number_format($totalCluster, 0, ',', '.') ?></h3>
                <p>Jumlah Klaster Tersimpan</p>
            </div>
        </div>

    </div>

</section>

<!-- TENTANG SISTEM -->
<section class="section" id="tentang">

    <div class="section-heading">
        <div class="eyebrow">Tentang Sistem</div>
        <h2>Mengenal Sistem Klasterisasi</h2>
        <p>
            Sistem ini dikembangkan untuk membantu penyajian informasi
            pengelompokan wilayah berdasarkan data kriminalitas di wilayah
            hukum Polrestabes Makassar.
        </p>
    </div>

    <div class="about-grid">

        <div class="about-card">
            <div class="about-icon">🎯</div>
            <h3>Tujuan Penelitian</h3>
            <p>
                Mengelompokkan wilayah Polsek berdasarkan pola kriminalitas
                sehingga karakteristik masing-masing kelompok dapat
                diketahui dan dianalisis.
            </p>
        </div>

        <div class="about-card">
            <div class="about-icon">🧠</div>
            <h3>Algoritma K-Means</h3>
            <p>
                K-Means merupakan metode clustering yang digunakan untuk
                mengelompokkan data ke dalam sejumlah kelompok berdasarkan
                kedekatan karakteristik data.
            </p>
        </div>

    </div>

</section>

<!-- PETA KLASTER -->
<section class="map-section" id="peta">

    <div class="section">

        <div class="section-heading">
            <div class="eyebrow">Visualisasi Wilayah</div>
            <h2>Peta Persebaran Klaster</h2>
            <p>
                Peta berikut memberikan gambaran persebaran keanggotaan
                klaster pada wilayah Polsek di Kota Makassar.
                Klik wilayah untuk melihat informasi dasarnya.
            </p>
        </div>

        <div class="map-panel">

            <div id="map"></div>

            <div id="mapStatus" class="map-status">
                Memuat peta wilayah...
            </div>

            <div class="map-legend">

                <div class="legend-item">
                    <span class="legend-dot" style="background:#D99A24"></span>
                    Klaster 1
                </div>

                <div class="legend-item">
                    <span class="legend-dot" style="background:#D9535D"></span>
                    Klaster 2
                </div>

                <div class="legend-item">
                    <span class="legend-dot" style="background:#239B78"></span>
                    Klaster 3
                </div>

                <div class="legend-item">
                    <span class="legend-dot" style="background:#cccccc"></span>
                    Belum diproses
                </div>

            </div>

            <p class="map-note">
                Catatan: Nomor klaster merupakan identitas kelompok hasil
                algoritma K-Means dan tidak secara otomatis menunjukkan
                urutan tingkat risiko kejahatan.
            </p>

        </div>

    </div>

</section>

<!-- METODE -->
<section class="section" id="metode">

    <div class="section-heading">
        <div class="eyebrow">Metodologi</div>
        <h2>Tahapan Pengelompokan Data</h2>
        <p>
            Proses penelitian menggunakan algoritma K-Means melalui
            beberapa tahapan pengolahan data.
        </p>
    </div>

    <div class="method-grid">

        <div class="method-card">
            <div class="method-number">01</div>
            <h3>Pengumpulan Data</h3>
            <p>
                Mengumpulkan data kriminalitas wilayah Polsek periode
                2024–2025 sebagai bahan pengolahan penelitian.
            </p>
        </div>

        <div class="method-card">
            <div class="method-number">02</div>
            <h3>Pengolahan Data</h3>
            <p>
                Melakukan persiapan data, pembentukan variabel penelitian,
                dan standardisasi sebelum proses clustering.
            </p>
        </div>

        <div class="method-card">
            <div class="method-number">03</div>
            <h3>Pengelompokan K-Means</h3>
            <p>
                Mengelompokkan wilayah Polsek berdasarkan kemiripan
                karakteristik data dan menganalisis hasil klaster.
            </p>
        </div>

    </div>

</section>

<!-- CTA LOGIN -->
<section class="cta">

    <h2>Mulai Mengakses Sistem</h2>

    <p>
        Silakan masuk menggunakan akun yang telah diberikan untuk
        mengakses dashboard dan fitur pengolahan sistem.
    </p>

    <a href="login.php">Login ke Sistem →</a>

</section>

<!-- FOOTER -->
<footer class="footer">

    <div class="footer-container">

        <div>
            <strong>Sistem Klasterisasi Daerah Rawan Kejahatan</strong>
            <p>Wilayah Hukum Polrestabes Makassar</p>
        </div>

        <div>
            <p>
                Sistem Informasi | Algoritma K-Means<br>
                &copy; <?= date('Y') ?> 
            </p>
        </div>

    </div>

</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
/* DATA DARI DATABASE */
const dataPolsek = <?= $dataJSON ?: '[]' ?>;

/* WARNA KLASTER */
const warnaCluster = {
    1: '#D99A24',
    2: '#D9535D',
    3: '#239B78',
    0: '#cccccc'
};

/* FORMAT ANGKA */
function formatAngka(value) {
    return Number(value || 0).toLocaleString('id-ID');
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

/* DATA BERDASARKAN NAMA POLSEK */
const clusterByName = {};

dataPolsek.forEach(item => {
    clusterByName[item.nama_polsek.trim().toLowerCase()] = item;
});

/* INISIALISASI PETA */
const map = L.map('map').setView([-5.15, 119.43], 11);

/* PETA DASAR */
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

/* STATUS */
const mapStatus = document.getElementById('mapStatus');

/* MEMUAT GEOJSON */
fetch('data/peta_12_polsek.geojson')
.then(response => {

    if (!response.ok) {
        throw new Error('File GeoJSON tidak ditemukan.');
    }

    return response.json();

})
.then(data => {

    const geoLayer = L.geoJSON(data, {

        style: function(feature) {

            const namaWilayah = String(
                feature.properties.NAMOBJ || ''
            ).trim().toLowerCase();

            const item = clusterByName[namaWilayah];
            const cluster = item ? item.klaster : 0;

            return {
                color: '#ffffff',
                weight: 2,
                fillColor: warnaCluster[cluster] || warnaCluster[0],
                fillOpacity: 0.78
            };
        },

        onEachFeature: function(feature, layer) {

            const namaWilayah = String(
                feature.properties.NAMOBJ || ''
            ).trim();

            const item = clusterByName[namaWilayah.toLowerCase()];

            let popup = `
                <div style="font-family:Arial,sans-serif;min-width:190px;">
                    <h3 style="color:#173b65;margin-bottom:8px;">
                        ${escapeHTML(namaWilayah)}
                    </h3>
            `;

            if (item) {

                popup += `
                    <p><strong>Polsek:</strong> ${escapeHTML(item.nama_polsek)}</p>
                    <p><strong>Klaster:</strong>
                        ${item.klaster > 0 ? 'Klaster ' + item.klaster : 'Belum diproses'}
                    </p>
                    <hr style="margin:8px 0;border:0;border-top:1px solid #ddd;">
                    <p><strong>Perkara 2024:</strong> ${formatAngka(item.perkara_2024)}</p>
                    <p><strong>Perkara 2025:</strong> ${formatAngka(item.perkara_2025)}</p>
                    <p><strong>Total:</strong>
                        ${formatAngka(item.perkara_2024 + item.perkara_2025)}
                    </p>
                `;

            } else {

                popup += '<p>Data Polsek belum ditemukan.</p>';

            }

            popup += '</div>';

            layer.bindPopup(popup);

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

    mapStatus.style.display = 'none';

})
.catch(error => {

    console.error('Kesalahan peta:', error);

    mapStatus.innerHTML =
        'Peta belum dapat dimuat. Periksa file GeoJSON dan koneksi internet.';

});
/* MINI MAP PADA KARTU RINGKASAN */
const miniMap = L.map('miniMap', {
    zoomControl: false,
    attributionControl: false,
    scrollWheelZoom: false,
    dragging: false,
    doubleClickZoom: false,
    boxZoom: false,
    keyboard: false,
    touchZoom: false
}).setView([-5.15, 119.43], 11);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
}).addTo(miniMap);

fetch('data/peta_12_polsek.geojson')
.then(response => {
    if (!response.ok) {
        throw new Error('GeoJSON tidak ditemukan');
    }
    return response.json();
})
.then(data => {

    const miniLayer = L.geoJSON(data, {

        style: function(feature) {

            const nama = String(
                feature.properties.NAMOBJ || ''
            ).trim().toLowerCase();

            const item = clusterByName[nama];
            const cluster = item ? item.klaster : 0;

            return {
                color: '#ffffff',
                weight: 1.2,
                fillColor: warnaCluster[cluster] || '#cccccc',
                fillOpacity: 0.85
            };
        }

    }).addTo(miniMap);

    if (miniLayer.getLayers().length > 0) {
        miniMap.fitBounds(miniLayer.getBounds(), {
            padding: [5, 5]
        });
    }

    setTimeout(() => miniMap.invalidateSize(), 200);

})
.catch(error => {
    console.error('Mini map gagal dimuat:', error);
});
</script>

</body>
</html>
