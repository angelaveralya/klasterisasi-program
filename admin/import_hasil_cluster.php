<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// ========================================
// 1. PEMERIKSAAN HAK AKSES ADMIN
// ========================================
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// ========================================
// 2. PENGATURAN
// ========================================
$tahun_awal = 2024;
$tahun_akhir = 2025;

$pesan = "";
$jenis_pesan = "";

function aman($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// ========================================
// 3. PROSES MEMBACA CSV
// ========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['periksa'])
) {
    unset($_SESSION['preview_cluster']);

    if (
        !isset($_FILES['file_cluster']) ||
        $_FILES['file_cluster']['error'] !== UPLOAD_ERR_OK
    ) {
        $pesan = "Silakan pilih file CSV yang valid.";
        $jenis_pesan = "error";

    } else {

        $file = $_FILES['file_cluster']['tmp_name'];

        $ekstensi = strtolower(
            pathinfo(
                $_FILES['file_cluster']['name'],
                PATHINFO_EXTENSION
            )
        );

        if ($ekstensi !== 'csv') {

            $pesan = "File harus menggunakan format CSV.";
            $jenis_pesan = "error";

        } else {

            $handle = fopen($file, "r");

            if (!$handle) {

                $pesan = "File CSV tidak dapat dibaca.";
                $jenis_pesan = "error";

            } else {

                $header = fgetcsv($handle);

                if ($header !== false && isset($header[0])) {
                    $header[0] = preg_replace(
                        '/^\xEF\xBB\xBF/',
                        '',
                        $header[0]
                    );
                }

                $header_benar = [
                    'id_polsek',
                    'nama_polsek',
                    'cluster'
                ];

                $data = [];
                $id_ditemukan = [];

                if ($header !== $header_benar) {

                    $pesan = "Format header CSV tidak sesuai.";
                    $jenis_pesan = "error";

                } else {

                    while (($baris = fgetcsv($handle)) !== false) {

                        if (count($baris) !== 3) {
                            $pesan = "Ada baris CSV dengan jumlah kolom tidak sesuai.";
                            $jenis_pesan = "error";
                            break;
                        }

                        $id = trim($baris[0]);
                        $nama = trim($baris[1]);
                        $cluster = trim($baris[2]);

                        if (
                            !ctype_digit($id) ||
                            !ctype_digit($cluster) ||
                            $nama === '' ||
                            !in_array((int)$cluster, [1, 2, 3], true)
                        ) {
                            $pesan = "Ditemukan data CSV yang tidak valid.";
                            $jenis_pesan = "error";
                            break;
                        }

                        $id = (int)$id;
                        $cluster = (int)$cluster;

                        if (isset($id_ditemukan[$id])) {
                            $pesan = "Ditemukan ID Polsek duplikat: " . $id;
                            $jenis_pesan = "error";
                            break;
                        }

                        $id_ditemukan[$id] = true;

                        $data[] = [
                            'id_polsek' => $id,
                            'nama_polsek' => $nama,
                            'cluster' => $cluster
                        ];
                    }
                }

                fclose($handle);

                // ========================================
                // 4. VALIDASI JUMLAH DATA
                // ========================================
                if ($jenis_pesan !== "error") {

                    if (count($data) !== 12) {

                        $pesan = "Jumlah data harus tepat 12 Polsek. Data ditemukan: " . count($data);
                        $jenis_pesan = "error";

                    } else {

                        // ========================================
                        // 5. VALIDASI KECOCOKAN DATABASE
                        // ========================================
                        $hasil_polsek = mysqli_query(
                            $conn,
                            "SELECT id_polsek, nama_polsek FROM polsek"
                        );

                        $database_polsek = [];

                        while ($row = mysqli_fetch_assoc($hasil_polsek)) {
                            $database_polsek[(int)$row['id_polsek']] =
                                trim($row['nama_polsek']);
                        }

                        $valid = true;

                        foreach ($data as $item) {

                            $id = $item['id_polsek'];
                            $nama = $item['nama_polsek'];

                            if (
                                !isset($database_polsek[$id]) ||
                                strcasecmp($database_polsek[$id], $nama) !== 0
                            ) {
                                $valid = false;
                                break;
                            }
                        }

                        if (!$valid || count($database_polsek) !== 12) {

                            $pesan = "ID atau nama Polsek tidak cocok dengan database.";
                            $jenis_pesan = "error";

                        } else {

                            $_SESSION['preview_cluster'] = $data;

                            $pesan = "Pemeriksaan berhasil. Seluruh 12 data Polsek valid.";
                            $jenis_pesan = "success";
                        }
                    }
                }
            }
        }
    }
}

// ========================================
// 6. PROSES MENYIMPAN KE DATABASE
// ========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['simpan'])
) {

    if (
        !isset($_SESSION['preview_cluster']) ||
        count($_SESSION['preview_cluster']) !== 12
    ) {

        $pesan = "Data pratinjau tidak ditemukan. Silakan periksa ulang CSV.";
        $jenis_pesan = "error";

    } else {

        $data = $_SESSION['preview_cluster'];

        try {

            mysqli_begin_transaction($conn);

            $sql = "INSERT INTO hasil_klasterisasi
                    (id_polsek, tahun_awal, tahun_akhir, klaster, kategori_risiko)
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    klaster = VALUES(klaster),
                    kategori_risiko = VALUES(kategori_risiko)";

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                throw new Exception("Gagal menyiapkan query database.");
            }

            // ========================================
            // 6.1 MENGELOMPOKKAN ID POLSEK
            // BERDASARKAN HASIL CSV
            // ========================================
            $clusterById = [];

            foreach ($data as $item) {
                $clusterById[$item['id_polsek']] = $item['cluster'];
            }

            // ========================================
            // 6.2 MENGAMBIL JUMLAH PERKARA
            // DARI DATABASE
            // ========================================
            $queryProfil = mysqli_query($conn, "
                SELECT id_polsek, perkara_2024, perkara_2025
                FROM view_fitur_kmeans
            ");

            if (!$queryProfil) {
                throw new Exception("Gagal mengambil profil perkara dari database.");
            }

            $profilRisiko = [
                1 => ['total' => 0, 'jumlah' => 0],
                2 => ['total' => 0, 'jumlah' => 0],
                3 => ['total' => 0, 'jumlah' => 0]
            ];

            while ($row = mysqli_fetch_assoc($queryProfil)) {

                $id = (int)$row['id_polsek'];

                if (!isset($clusterById[$id])) {
                    continue;
                }

                $cluster = $clusterById[$id];

                $rataPerkara = (
                    (float)$row['perkara_2024'] +
                    (float)$row['perkara_2025']
                ) / 2;

                $profilRisiko[$cluster]['total'] += $rataPerkara;
                $profilRisiko[$cluster]['jumlah']++;
            }

            // ========================================
            // 6.3 MENGHITUNG RATA-RATA SETIAP CLUSTER
            // ========================================
            $rataRataCluster = [];

            foreach ($profilRisiko as $cluster => $profil) {

                if ($profil['jumlah'] === 0) {
                    throw new Exception("Cluster $cluster tidak memiliki anggota.");
                }

                $rataRataCluster[$cluster] =
                    $profil['total'] / $profil['jumlah'];
            }

            // ========================================
            // 6.4 MENGURUTKAN CLUSTER BERDASARKAN
            // RATA-RATA JUMLAH PERKARA
            // ========================================
            asort($rataRataCluster);

            // ========================================
            // 6.5 MENENTUKAN KATEGORI RISIKO
            // ========================================
            $daftarKategori = [
                'Risiko Rendah',
                'Risiko Sedang',
                'Risiko Tinggi'
            ];

            $kategoriRisiko = [];
            $urutan = 0;

            foreach ($rataRataCluster as $cluster => $rata) {

                $kategoriRisiko[$cluster] = $daftarKategori[$urutan];
                $urutan++;
            }

            // ========================================
            // 6.6 MENYIMPAN HASIL KE DATABASE
            // ========================================
            foreach ($data as $item) {

                $id = (int)$item['id_polsek'];
                $cluster = (int)$item['cluster'];
                $kategori = $kategoriRisiko[$cluster];

                mysqli_stmt_bind_param(
                    $stmt,
                    "iiiis",
                    $id,
                    $tahun_awal,
                    $tahun_akhir,
                    $cluster,
                    $kategori
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Gagal menyimpan hasil klasterisasi.");
                }
            }

            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            unset($_SESSION['preview_cluster']);

            $pesan = "Berhasil menyimpan 12 hasil klasterisasi periode 2024–2025.";
            $jenis_pesan = "success";

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            $pesan = "Import gagal. Transaksi dibatalkan. Periksa kembali database.";
            $jenis_pesan = "error";
        }
    }
}

// ========================================
// 7. MENGAMBIL DATA PRATINJAU
// ========================================
$preview = $_SESSION['preview_cluster'] ?? [];

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Import Hasil Klasterisasi | Admin</title>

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

/* PANEL */
.card {
    background: #ffffff;
    padding: 25px;
    margin-bottom: 22px;
    border: 1px solid #dce5f0;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(25,55,90,0.035);
}

.card h2 {
    margin-bottom: 10px;
    color: #173d68;
    font-size: 18px;
}

.card p {
    line-height: 1.6;
    color: #718096;
    font-size: 13px;
    margin-bottom: 18px;
}

/* INFORMASI FORMAT */
.format-box {
    background: #f3f7fc;
    border-left: 4px solid #347dcc;
    padding: 15px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.format-box strong {
    display: block;
    color: #244b75;
    font-size: 13px;
    margin-bottom: 7px;
}

.format-box code {
    display: block;
    color: #52647a;
    font-size: 12px;
    overflow-wrap: anywhere;
}

/* FORM */
.form-upload label {
    display: block;
    font-weight: bold;
    font-size: 13px;
    color: #344b65;
    margin-bottom: 10px;
}

.form-upload input[type="file"] {
    width: 100%;
    padding: 14px;
    border: 1px solid #cbd8e8;
    border-radius: 8px;
    margin-bottom: 18px;
    background: #fff;
    font-size: 13px;
}

/* TOMBOL */
.btn {
    background: #347dcc;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 12px 20px;
    cursor: pointer;
    font-weight: bold;
    font-size: 13px;
    transition: 0.2s;
}

.btn:hover {
    background: #2465a9;
}

.btn-save {
    background: #16865b;
}

.btn-save:hover {
    background: #106b48;
}

/* PESAN */
.message {
    padding: 13px 15px;
    border-radius: 7px;
    margin: 15px 0;
    font-size: 13px;
    line-height: 1.5;
}

.success {
    background: #e5f8ef;
    color: #087448;
}

.error {
    background: #fff0f0;
    color: #d93030;
}

/* TABEL */
.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    min-width: 600px;
}

th {
    background: #193f6b;
    color: white;
    padding: 13px;
    font-size: 12px;
    text-align: center;
}

td {
    border: 1px solid #e2eaf3;
    padding: 12px;
    text-align: center;
    font-size: 13px;
    color: #52647a;
}

tr:nth-child(even) {
    background: #f5f8fc;
}

/* PERINGATAN */
.warning {
    background: #fff8e8;
    border-left: 4px solid #e6a23c;
    color: #946200 !important;
    padding: 13px;
    border-radius: 6px;
    margin: 20px 0;
    font-size: 12px !important;
}

/* LABEL CLUSTER */
.cluster-badge {
    display: inline-block;
    background: #e8f1fc;
    color: #2865a2;
    border-radius: 20px;
    padding: 6px 12px;
    font-weight: bold;
    font-size: 12px;
}

/* RESPONSIVE */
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
        align-items: flex-start;
        flex-direction: column;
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
            <h1>Import Hasil K-Means</h1>

            <p class="description">
                Unggah hasil pengelompokan K-Means dari Google Colab
                ke dalam database sistem.
            </p>
        </div>

        <div class="admin-label">
            Administrator
        </div>

    </header>

    <!-- FORM IMPORT -->
    <section class="card">

        <h2>Import Hasil Klasterisasi</h2>

        <p>
            Silakan unggah file CSV hasil pengolahan K-Means.
            Periode penelitian yang digunakan adalah tahun 2024–2025.
        </p>

        <div class="format-box">

            <strong>Format CSV yang harus digunakan</strong>

            <code>id_polsek,nama_polsek,cluster</code>

            <p style="margin: 8px 0 0;">
                File harus berisi tepat 12 Polsek dengan nomor cluster 1, 2, atau 3.
            </p>

        </div>

        <?php if ($pesan !== ""): ?>

            <div class="message <?= aman($jenis_pesan) ?>">
                <?= aman($pesan) ?>
            </div>

        <?php endif; ?>

        <form
            method="POST"
            enctype="multipart/form-data"
            class="form-upload"
        >

            <label>File Hasil Cluster (CSV)</label>

            <input
                type="file"
                name="file_cluster"
                accept=".csv"
                required
            >

            <button type="submit" name="periksa" class="btn">
                Periksa File CSV
            </button>

        </form>

    </section>

    <!-- PRATINJAU -->
    <?php if (!empty($preview)): ?>

    <section class="card">

        <h2>Pratinjau Hasil Klasterisasi</h2>

        <p>
            Ditemukan 12 data Polsek yang valid.
            Periksa kembali keanggotaan cluster sebelum menyimpan.
        </p>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Polsek</th>
                        <th>Nama Polsek</th>
                        <th>Cluster</th>
                        <th>Periode</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($preview as $i => $item): ?>

                    <tr>
                        <td><?= $i + 1 ?></td>

                        <td>
                            <?= aman($item['id_polsek']) ?>
                        </td>

                        <td>
                            <?= aman($item['nama_polsek']) ?>
                        </td>

                        <td>
                            <span class="cluster-badge">
                                Cluster <?= aman($item['cluster']) ?>
                            </span>
                        </td>

                        <td>2024–2025</td>
                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <p class="warning">
            Perhatian: hasil untuk periode 2024–2025 yang sudah ada
            akan diperbarui berdasarkan file ini.
            Pastikan seluruh keanggotaan cluster sudah benar sebelum menyimpan.
        </p>

        <form
            method="POST"
            onsubmit="return confirm('Simpan 12 hasil klasterisasi ke database?');"
        >

            <button
                type="submit"
                name="simpan"
                class="btn btn-save"
            >
                Konfirmasi dan Simpan ke Database
            </button>

        </form>

    </section>

    <?php endif; ?>

</main>

</body>
</html>