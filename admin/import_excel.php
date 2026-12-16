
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

require_once '../config/database.php';

$pesan = '';
$error = '';

$preview = $_SESSION['import_preview'] ?? [];

if (empty($_SESSION['import_token'])) {
    $_SESSION['import_token'] = bin2hex(random_bytes(32));
}

$token = $_SESSION['import_token'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// TAHAP 1: Upload dan periksa CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_csv'])) {

    if (!hash_equals($token, $_POST['token'] ?? '')) {
        $error = 'Permintaan tidak valid. Muat ulang halaman.';

    } elseif (
        !isset($_FILES['file_csv']) ||
        $_FILES['file_csv']['error'] !== UPLOAD_ERR_OK
    ) {
        $error = 'File CSV gagal diunggah.';

    } elseif ($_FILES['file_csv']['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran file maksimal 2 MB.';

    } else {
        $handle = fopen($_FILES['file_csv']['tmp_name'], 'r');

        if (!$handle) {
            $error = 'File tidak dapat dibaca.';

        } else {
            $firstLine = fgets($handle);
            rewind($handle);

            // Mengenali pemisah koma atau titik koma
            $delimiter = substr_count($firstLine, ';') >
                         substr_count($firstLine, ',') ? ';' : ',';

            $header = fgetcsv($handle, 0, $delimiter);

            if ($header) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }

            $expected = ['nama_polsek', 'tahun', 'jumlah_perkara'];

            if ($header !== $expected) {
                $error = 'Format kolom CSV tidak sesuai.';

            } else {
                $rows = [];
                $seen = [];
                $invalid = false;
                $line = 1;

                while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                    $line++;

                    if (count($row) !== 3) {
                        $invalid = true;
                        break;
                    }

                    $nama = trim($row[0]);
                    $tahun = trim($row[1]);
                    $jumlah = trim($row[2]);

                    if (
                        $nama === '' ||
                        !in_array($tahun, ['2024', '2025'], true) ||
                        !ctype_digit($jumlah)
                    ) {
                        $invalid = true;
                        break;
                    }

                    $key = $nama . '-' . $tahun;

                    if (isset($seen[$key])) {
                        $invalid = true;
                        break;
                    }

                    $seen[$key] = true;

                    $rows[] = [
                        'nama_polsek' => $nama,
                        'tahun' => (int)$tahun,
                        'jumlah_perkara' => (int)$jumlah
                    ];
                }

                if ($invalid) {
                    $error = 'Ada data tidak valid atau duplikat pada baris ' . $line . '.';

                } elseif (count($rows) !== 24) {
                    $error = 'Jumlah data harus tepat 24 baris. Ditemukan ' . count($rows) . ' baris.';

                } else {
                    // Pastikan seluruh kombinasi Polsek dan tahun tersedia
                    $expectedKeys = [];

                    $polsekQuery = mysqli_query(
                        $conn,
                        "SELECT nama_polsek FROM polsek"
                    );

                    $namaPolsekDB = [];

                    while ($p = mysqli_fetch_assoc($polsekQuery)) {
                        $namaPolsekDB[] = $p['nama_polsek'];
                    }

                    foreach ($namaPolsekDB as $nama) {
                        foreach ([2024, 2025] as $tahun) {
                            $expectedKeys[] = $nama . '-' . $tahun;
                        }
                    }

                    foreach ($expectedKeys as $key) {
                        if (!isset($seen[$key])) {
                            $invalid = true;
                            break;
                        }
                    }

                    if ($invalid || count($expectedKeys) !== 24) {
                        $error = 'Nama Polsek atau kombinasi tahun tidak cocok dengan database.';

                    } else {
                        $_SESSION['import_preview'] = $rows;
                        $preview = $rows;
                        $pesan = 'Pemeriksaan berhasil. Periksa data sebelum mengimpor.';
                    }
                }
            }

            fclose($handle);
        }
    }
}

// TAHAP 2: Konfirmasi dan simpan ke database
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_import'])) {

    if (!hash_equals($token, $_POST['token'] ?? '')) {
        $error = 'Permintaan tidak valid. Muat ulang halaman.';

    } elseif (empty($_SESSION['import_preview'])) {
        $error = 'Tidak ada data pratinjau. Unggah CSV kembali.';

    } else {
        $rows = $_SESSION['import_preview'];

        $lookup = mysqli_query(
            $conn,
            "SELECT id_polsek, nama_polsek FROM polsek"
        );

        $map = [];

        while ($p = mysqli_fetch_assoc($lookup)) {
            $map[$p['nama_polsek']] = (int)$p['id_polsek'];
        }

        mysqli_begin_transaction($conn);

        try {
            $stmt = mysqli_prepare($conn, "
                INSERT INTO jumlah_perkara
                    (id_polsek, tahun, jumlah_perkara)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    jumlah_perkara = VALUES(jumlah_perkara)
            ");

            foreach ($rows as $r) {
                if (!isset($map[$r['nama_polsek']])) {
                    throw new Exception('Nama Polsek tidak ditemukan.');
                }

                $id = $map[$r['nama_polsek']];
                $tahun = $r['tahun'];
                $jumlah = $r['jumlah_perkara'];

                mysqli_stmt_bind_param(
                    $stmt,
                    'iii',
                    $id,
                    $tahun,
                    $jumlah
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Gagal menyimpan data.');
                }
            }

            mysqli_stmt_close($stmt);
            mysqli_commit($conn);

            unset($_SESSION['import_preview']);

            $preview = [];
            $pesan = 'Berhasil mengimpor 24 data jumlah perkara.';

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = 'Import gagal: ' . $e->getMessage();
        }
    }
}

// Statistik data
$total_data = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM jumlah_perkara")
)['total'] ?? 0;

$total_polsek = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM polsek")
)['total'] ?? 0;

?>

<!DOCTYPE html>
<html lang="id">
<head>
<link rel="stylesheet" href="sidebar.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Import Data Perkara | Admin</title>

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

.sidebar {
    width: 245px;
    height: 100vh;
    background: #173c68;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 16px;
    overflow-y: auto;
}

.brand {
    font-size: 19px;
    font-weight: bold;
    padding: 5px 12px 30px;
    line-height: 1.5;
}

.brand small {
    display: block;
    font-size: 11px;
    font-weight: normal;
    color: #c5d7ed;
}

.menu-title {
    font-size: 11px;
    color: #a9bfd9;
    margin: 15px 12px 10px;
    text-transform: uppercase;
}

.sidebar a {
    display: block;
    color: #e5edf7;
    text-decoration: none;
    padding: 12px;
    border-radius: 7px;
    font-size: 13px;
    margin-bottom: 5px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #3478c7;
    color: white;
}

.main {
    margin-left: 245px;
    padding: 30px;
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

.description {
    color: #718096;
    font-size: 14px;
    margin-top: 7px;
    line-height: 1.5;
}

.admin-label {
    background: white;
    padding: 10px 15px;
    border-radius: 8px;
    color: #3478c7;
    font-size: 13px;
    border: 1px solid #dce5ef;
}

.stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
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
    line-height: 1.6;
}

.alert {
    padding: 13px 15px;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 13px;
    line-height: 1.5;
}

.success {
    background: #e7f7ef;
    color: #16764b;
}

.danger {
    background: #fdecec;
    color: #bd3e3e;
}

.file-input {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd6e3;
    border-radius: 7px;
    background: #fff;
    font-size: 13px;
}

.btn {
    display: inline-block;
    margin-top: 17px;
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    background: #3478c7;
    color: white;
    cursor: pointer;
    font-size: 13px;
    font-weight: bold;
}

.btn:hover {
    background: #245b9b;
}

.btn-confirm {
    background: #138a75;
}

.btn-confirm:hover {
    background: #0d6d5c;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 520px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #e6edf5;
    text-align: center;
    font-size: 13px;
}

th {
    background: #173c68;
    color: white;
}

tr:hover td {
    background: #f5f8fc;
}

.warning {
    background: #fff8e7;
    color: #936719;
    border: 1px solid #f3e1b4;
    padding: 13px 15px;
    border-radius: 7px;
    font-size: 13px;
    line-height: 1.6;
    margin-top: 18px;
}

.instructions {
    background: #f3f7fc;
    border: 1px solid #dce5ef;
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.8;
}

.instructions strong {
    color: #173c68;
}

.empty {
    color: #718096;
    padding: 20px;
}

@media (max-width: 900px) {
    .sidebar {
        width: 190px;
    }

    .main {
        margin-left: 190px;
        padding: 20px;
    }
}

@media (max-width: 650px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }

    .stats {
        grid-template-columns: 1fr;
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

    <div class="topbar">
        <div>
            <h2>Import Data Perkara</h2>
            <p class="description">
                Impor data jumlah perkara dari file CSV ke database sistem.
            </p>
        </div>

        <div class="admin-label">Administrator</div>
    </div>

    <section class="stats">

        <div class="stat-card">
            <p>Total Data Perkara Tersimpan</p>
            <h3><?= number_format($total_data, 0, ',', '.') ?></h3>
        </div>

        <div class="stat-card">
            <p>Total Polsek Terdaftar</p>
            <h3><?= number_format($total_polsek, 0, ',', '.') ?></h3>
        </div>

    </section>

    <section class="panel">

        <h3>Unggah File CSV</h3>

        <p class="panel-description">
            Pilih file CSV yang berisi data jumlah perkara dari seluruh Polsek.
            Sistem akan memeriksa data terlebih dahulu sebelum menyimpannya.
        </p>

        <?php if ($pesan): ?>
            <div class="alert success">
                <?= e($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="instructions">
            <strong>Ketentuan file CSV:</strong><br>
            1. File harus memiliki tiga kolom: nama_polsek, tahun, jumlah_perkara.<br>
            2. Data harus mencakup 12 Polsek untuk tahun 2024 dan 2025.<br>
            3. Jumlah data harus tepat 24 baris, tidak termasuk header.<br>
            4. Ukuran file maksimal 2 MB.<br>
            5. Gunakan nama Polsek yang sama dengan data pada database.
        </div>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="token"
                value="<?= e($token) ?>"
            >

            <input
                class="file-input"
                type="file"
                name="file_csv"
                accept=".csv,text/csv"
                required
            >

            <button
                type="submit"
                name="upload_csv"
                class="btn"
            >
                Periksa dan Tampilkan Pratinjau
            </button>

        </form>

    </section>

    <?php if (!empty($preview)): ?>

    <section class="panel">

        <h3>Pratinjau Data Import</h3>

        <p class="panel-description">
            Sistem menemukan <?= count($preview) ?> baris data yang telah lolos pemeriksaan.
            Periksa kembali sebelum melakukan konfirmasi import.
        </p>

        <div class="table-wrap">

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

                    <?php foreach ($preview as $i => $r): ?>

                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($r['nama_polsek']) ?></td>
                        <td><?= e($r['tahun']) ?></td>
                        <td>
                            <?= number_format(
                                $r['jumlah_perkara'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </td>
                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <div class="warning">
            <strong>Perhatian:</strong>
            Data dengan kombinasi Polsek dan tahun yang sama akan diperbarui
            apabila sebelumnya sudah tersimpan di database.
            Pastikan seluruh data sudah benar sebelum melanjutkan.
        </div>

        <form
            method="POST"
            onsubmit="return confirm('Apakah kamu yakin ingin mengimpor 24 data ini ke database?');"
        >

            <input
                type="hidden"
                name="token"
                value="<?= e($token) ?>"
            >

            <button
                type="submit"
                name="confirm_import"
                class="btn btn-confirm"
            >
                Konfirmasi Import ke Database
            </button>

        </form>

    </section>

    <?php endif; ?>

</main>

</body>
</html>
