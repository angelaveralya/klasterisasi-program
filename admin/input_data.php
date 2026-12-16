
<?php
session_start();

if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$pesan = '';
$error = '';

$id_polsek_pilih = '';
$tahun_pilih = '';
$jumlah_pilih = '';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Proses penyimpanan data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_polsek_pilih = (int)($_POST['id_polsek'] ?? 0);
    $tahun_pilih = (int)($_POST['tahun'] ?? 0);
    $jumlah_pilih = $_POST['jumlah_perkara'] ?? '';

    $jumlah = filter_var($jumlah_pilih, FILTER_VALIDATE_INT);

    if (
        $id_polsek_pilih <= 0 ||
        !in_array($tahun_pilih, [2024, 2025, 2026], true) ||
        $jumlah === false ||
        $jumlah < 0
    ) {
        $error = 'Periksa kembali data yang dimasukkan.';
    } else {

        // Pastikan Polsek tersedia
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_polsek FROM polsek WHERE id_polsek = ?"
        );

        mysqli_stmt_bind_param($cek, "i", $id_polsek_pilih);
        mysqli_stmt_execute($cek);
        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) === 0) {

            $error = 'Polsek yang dipilih tidak ditemukan.';

        } else {

            $stmt = mysqli_prepare($conn, "
                INSERT INTO jumlah_perkara
                    (id_polsek, tahun, jumlah_perkara)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    jumlah_perkara = VALUES(jumlah_perkara)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "iii",
                $id_polsek_pilih,
                $tahun_pilih,
                $jumlah
            );

            if (mysqli_stmt_execute($stmt)) {

                $pesan = 'Data jumlah perkara berhasil disimpan.';

                $id_polsek_pilih = '';
                $tahun_pilih = '';
                $jumlah_pilih = '';

            } else {

                $error = 'Data gagal disimpan. Silakan periksa kembali.';
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cek);
    }
}

// Daftar Polsek
$daftar_polsek = mysqli_query(
    $conn,
    "SELECT id_polsek, kode_polsek, nama_polsek
     FROM polsek
     ORDER BY nama_polsek"
);

// Data perkara tersimpan
$data = mysqli_query($conn, "
    SELECT
        p.nama_polsek,
        j.tahun,
        j.jumlah_perkara
    FROM jumlah_perkara j
    JOIN polsek p ON j.id_polsek = p.id_polsek
    ORDER BY j.tahun DESC, p.nama_polsek ASC
");

// Statistik
$total_data = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM jumlah_perkara")
)['total'] ?? 0;

$total_2024 = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM jumlah_perkara WHERE tahun = 2024")
)['total'] ?? 0;

$total_2025 = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM jumlah_perkara WHERE tahun = 2025")
)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Input Data Kejahatan | Admin</title>

<link rel="stylesheet" href="sidebar.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fa;
    color: #263b53;
}

.main {
    margin-left: 255px;
    padding: 30px;
    min-height: 100vh;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.topbar h2 {
    color: #173c68;
    font-size: 23px;
}

.admin-label {
    background: white;
    padding: 10px 15px;
    border-radius: 8px;
    color: #3478c7;
    font-size: 13px;
    border: 1px solid #dce5ef;
}

.description {
    color: #718096;
    font-size: 14px;
    margin-top: 7px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 22px;
}

.stat-card,
.panel {
    background: white;
    border: 1px solid #dce5ef;
    border-radius: 12px;
    padding: 22px;
}

.stat-card p {
    color: #718096;
    font-size: 13px;
    margin-bottom: 10px;
}

.stat-card h3 {
    color: #173c68;
    font-size: 27px;
}

.panel {
    margin-bottom: 22px;
}

.panel h3 {
    color: #173c68;
    margin-bottom: 8px;
    font-size: 18px;
}

.panel-description {
    color: #718096;
    font-size: 13px;
    margin-bottom: 20px;
    line-height: 1.5;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
    color: #344b65;
}

.form-group select,
.form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd6e3;
    border-radius: 7px;
    outline: none;
    background: white;
    font-size: 14px;
}

.form-group select:focus,
.form-group input:focus {
    border-color: #3478c7;
}

.btn {
    margin-top: 20px;
    background: #3478c7;
    color: white;
    padding: 12px 22px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-weight: bold;
}

.btn:hover {
    background: #245b9b;
}

.alert {
    padding: 12px 15px;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 13px;
}

.success {
    background: #e7f7ef;
    color: #16764b;
}

.danger {
    background: #fdecec;
    color: #bd3e3e;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 500px;
}

th, td {
    padding: 13px 14px;
    border-bottom: 1px solid #e6edf5;
    text-align: left;
    font-size: 13px;
}

th {
    background: #173c68;
    color: white;
}

tr:hover td {
    background: #f5f8fc;
}

td:nth-child(1),
td:nth-child(3),
td:nth-child(4) {
    text-align: center;
}

.empty {
    text-align: center;
    color: #718096;
    padding: 25px;
}

@media (max-width: 900px) {
    .main {
        padding: 20px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {
    .main {
        margin-left: 0;
        padding: 18px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        gap: 12px;
        flex-direction: column;
    }
}
</style>

</head>

<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <div class="topbar">

        <div>
            <h2>Input Data Kejahatan</h2>

            <p class="description">
                Kelola jumlah perkara berdasarkan wilayah Polsek dan tahun.
            </p>
        </div>

        <div class="admin-label">Administrator</div>

    </div>

    <!-- STATISTIK -->
    <section class="stats">

        <div class="stat-card">
            <p>Total Data Tersimpan</p>
            <h3><?= number_format($total_data, 0, ',', '.') ?></h3>
        </div>

        <div class="stat-card">
            <p>Data Tahun 2024</p>
            <h3><?= number_format($total_2024, 0, ',', '.') ?></h3>
        </div>

        <div class="stat-card">
            <p>Data Tahun 2025</p>
            <h3><?= number_format($total_2025, 0, ',', '.') ?></h3>
        </div>

    </section>

    <!-- FORM INPUT -->
    <section class="panel">

        <h3>Form Input Jumlah Perkara</h3>

        <p class="panel-description">
            Masukkan data jumlah perkara sesuai Polsek dan tahun.
            Jika data pada Polsek dan tahun yang sama sudah tersedia,
            data sebelumnya akan diperbarui.
        </p>

        <?php if ($pesan): ?>
            <div class="alert success"><?= e($pesan) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Nama Polsek</label>

                    <select name="id_polsek" required>
                        <option value="">-- Pilih Polsek --</option>

                        <?php while ($p = mysqli_fetch_assoc($daftar_polsek)): ?>

                            <option
                                value="<?= (int)$p['id_polsek'] ?>"
                                <?= ((string)$id_polsek_pilih === (string)$p['id_polsek']) ? 'selected' : '' ?>
                            >
                                <?= e($p['nama_polsek']) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Tahun</label>

                    <select name="tahun" required>
                        <option value="">-- Pilih Tahun --</option>

                        <?php foreach ([2024, 2025, 2026] as $th): ?>

                            <option
                                value="<?= $th ?>"
                                <?= ((string)$tahun_pilih === (string)$th) ? 'selected' : '' ?>
                            >
                                <?= $th ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Jumlah Perkara</label>

                    <input
                        type="number"
                        name="jumlah_perkara"
                        min="0"
                        step="1"
                        value="<?= e($jumlah_pilih) ?>"
                        placeholder="Masukkan jumlah perkara"
                        required
                    >
                </div>

            </div>

            <button type="submit" class="btn">
                Simpan Data
            </button>

        </form>

    </section>

    <!-- TABEL DATA -->
    <section class="panel">

        <h3>Data Perkara Tersimpan</h3>

        <p class="panel-description">
            Daftar jumlah perkara yang telah dimasukkan ke dalam database.
        </p>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Polsek</th>
                        <th>Tahun</th>
                        <th>Jumlah Perkara</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($data) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($data)): ?>

                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= e($row['nama_polsek']) ?></td>
                                <td><?= e($row['tahun']) ?></td>
                                <td>
                                    <?= number_format(
                                        $row['jumlah_perkara'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty">
                                Belum ada data perkara tersimpan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
