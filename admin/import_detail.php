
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

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (empty($_SESSION['detail_token'])) {
    $_SESSION['detail_token'] = bin2hex(random_bytes(32));
}

$token = $_SESSION['detail_token'];
$pesan = '';
$error = '';
$preview = $_SESSION['detail_preview'] ?? null;

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* =====================================================
   MEMBACA FILE CSV
===================================================== */

function bacaCSV($file, $jenis) {
    $handle = fopen($file, 'r');

    if (!$handle) {
        throw new Exception('File CSV tidak dapat dibaca.');
    }

    $first = fgets($handle);
    rewind($handle);

    $delimiter = substr_count($first, ';') >
                 substr_count($first, ',') ? ';' : ',';

    $header = fgetcsv($handle, 0, $delimiter);

    if (!$header) {
        fclose($handle);
        throw new Exception('File CSV kosong.');
    }

    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

    $expected = $jenis === 'jenis'
        ? ['nama_polsek', 'tahun', 'nama_jenis', 'jumlah_perkara']
        : ['nama_polsek', 'tahun', 'rentang_waktu', 'jumlah_perkara'];

    if ($header !== $expected) {
        fclose($handle);
        throw new Exception('Susunan kolom CSV tidak sesuai.');
    }

    $rows = [];
    $seen = [];

    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {

        if (count($row) !== 4) {
            fclose($handle);
            throw new Exception('Ada baris dengan jumlah kolom tidak sesuai.');
        }

        $nama = trim($row[0]);
        $tahun = trim($row[1]);
        $kategori = trim($row[2]);
        $jumlah = trim($row[3]);

        if (
            $nama === '' ||
            !in_array($tahun, ['2024', '2025'], true) ||
            $kategori === '' ||
            !ctype_digit($jumlah)
        ) {
            fclose($handle);
            throw new Exception('Terdapat data kosong atau tidak valid.');
        }

        $key = strtolower($nama) . '|' . $tahun . '|' . strtolower($kategori);

        if (isset($seen[$key])) {
            fclose($handle);
            throw new Exception('Terdapat kategori duplikat: ' . $kategori);
        }

        $seen[$key] = true;

        $rows[] = [
            'nama_polsek' => $nama,
            'tahun' => (int)$tahun,
            'kategori' => $kategori,
            'jumlah_perkara' => (int)$jumlah
        ];
    }

    fclose($handle);

    if (empty($rows)) {
        throw new Exception('Tidak ditemukan data pada CSV.');
    }

    return $rows;
}

/* =====================================================
   VALIDASI TOTAL DATA DENGAN DATABASE
===================================================== */

function validasiTotal($conn, $rows) {
    $totals = [];

    foreach ($rows as $row) {
        $namaKunci = strtolower(trim($row['nama_polsek']));
        $key = $namaKunci . '|' . $row['tahun'];

        if (!isset($totals[$key])) {
            $totals[$key] = [
                'nama' => $row['nama_polsek'],
                'tahun' => $row['tahun'],
                'total' => 0
            ];
        }

        $totals[$key]['total'] += $row['jumlah_perkara'];
    }

    if (count($totals) !== 24) {
        throw new Exception(
            'Data harus mencakup 12 Polsek untuk tahun 2024 dan 2025.'
        );
    }

    foreach ($totals as $item) {
        $nama = $item['nama'];
        $tahun = $item['tahun'];
        $total = $item['total'];

        $stmt = mysqli_prepare($conn, "
            SELECT j.jumlah_perkara
            FROM jumlah_perkara j
            JOIN polsek p ON p.id_polsek = j.id_polsek
            WHERE LOWER(TRIM(p.nama_polsek)) = LOWER(TRIM(?))
            AND j.tahun = ?
        ");

        mysqli_stmt_bind_param($stmt, 'si', $nama, $tahun);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$data) {
            throw new Exception(
                "Data jumlah perkara tidak ditemukan untuk $nama tahun $tahun."
            );
        }

        if ((int)$data['jumlah_perkara'] !== $total) {
            throw new Exception(
                "Total tidak cocok untuk $nama tahun $tahun. " .
                "CSV: $total, database: " . $data['jumlah_perkara']
            );
        }
    }

    return $totals;
}

/* =====================================================
   TAHAP 1: UNGGAH DAN PERIKSA KEDUA CSV
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {

    // Hapus pratinjau sebelumnya agar tidak bisa dikonfirmasi
    // jika unggahan terbaru ternyata tidak valid.
    unset($_SESSION['detail_preview']);
    $preview = null;

    if (!hash_equals($token, $_POST['token'] ?? '')) {

        $error = 'Permintaan tidak valid. Muat ulang halaman.';

    } elseif (
        !isset($_FILES['file_jenis'], $_FILES['file_waktu']) ||
        $_FILES['file_jenis']['error'] !== UPLOAD_ERR_OK ||
        $_FILES['file_waktu']['error'] !== UPLOAD_ERR_OK
    ) {

        $error = 'Pastikan kedua file CSV berhasil dipilih.';

    } elseif (
        $_FILES['file_jenis']['size'] > 5 * 1024 * 1024 ||
        $_FILES['file_waktu']['size'] > 5 * 1024 * 1024
    ) {

        $error = 'Ukuran setiap file maksimal 5 MB.';

    } else {

        try {
            $jenis = bacaCSV(
                $_FILES['file_jenis']['tmp_name'],
                'jenis'
            );

            $waktu = bacaCSV(
                $_FILES['file_waktu']['tmp_name'],
                'waktu'
            );

            if (count($jenis) !== 498) {
                throw new Exception(
                    'Jumlah data Jenis Kejahatan harus 498 baris.'
                );
            }

            if (count($waktu) !== 168) {
                throw new Exception(
                    'Jumlah data Waktu Kejadian harus 168 baris.'
                );
            }

            validasiTotal($conn, $jenis);
            validasiTotal($conn, $waktu);

            $_SESSION['detail_preview'] = [
                'jenis' => $jenis,
                'waktu' => $waktu
            ];

            $preview = $_SESSION['detail_preview'];

            $pesan = 'Kedua file lolos pemeriksaan total perkara.';

        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

/* =====================================================
   TAHAP 2: KONFIRMASI DAN SIMPAN KE DATABASE
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {

    if (!hash_equals($token, $_POST['token'] ?? '')) {

        $error = 'Permintaan tidak valid.';

    } elseif (empty($_SESSION['detail_preview'])) {

        $error = 'Pratinjau tidak ditemukan. Unggah kembali kedua file.';

    } else {

        $preview = $_SESSION['detail_preview'];
        $transaksiDimulai = false;

        try {
            // Periksa kembali total sebelum penyimpanan
            validasiTotal($conn, $preview['jenis']);
            validasiTotal($conn, $preview['waktu']);

            // Ambil daftar Polsek dari database
            $lookup = mysqli_query(
                $conn,
                "SELECT id_polsek, nama_polsek FROM polsek"
            );

            $map = [];

            while ($p = mysqli_fetch_assoc($lookup)) {
                $namaKunci = strtolower(trim($p['nama_polsek']));
                $map[$namaKunci] = (int)$p['id_polsek'];
            }

            if (count($map) !== 12) {
                throw new Exception(
                    'Database harus memiliki 12 data Polsek.'
                );
            }

            // Mulai transaksi database
            mysqli_begin_transaction($conn);
            $transaksiDimulai = true;

            // Hapus data detail lama
            mysqli_query(
                $conn,
                "DELETE FROM detail_jenis_kejahatan"
            );

            mysqli_query(
                $conn,
                "DELETE FROM detail_waktu_kejadian"
            );

            // Simpan Jenis Kejahatan
            $stmtJenis = mysqli_prepare($conn, "
                INSERT INTO detail_jenis_kejahatan
                (id_polsek, tahun, nama_jenis, jumlah_perkara)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($preview['jenis'] as $r) {
                $namaKunci = strtolower(trim($r['nama_polsek']));
                $id = $map[$namaKunci] ?? 0;

                $tahun = $r['tahun'];
                $kategori = $r['kategori'];
                $jumlah = $r['jumlah_perkara'];

                if (!$id) {
                    throw new Exception(
                        'Nama Polsek tidak ditemukan: ' . $r['nama_polsek']
                    );
                }

                mysqli_stmt_bind_param(
                    $stmtJenis,
                    'iisi',
                    $id,
                    $tahun,
                    $kategori,
                    $jumlah
                );

                mysqli_stmt_execute($stmtJenis);
            }

            mysqli_stmt_close($stmtJenis);

            // Simpan Waktu Kejadian
            $stmtWaktu = mysqli_prepare($conn, "
                INSERT INTO detail_waktu_kejadian
                (id_polsek, tahun, rentang_waktu, jumlah_perkara)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($preview['waktu'] as $r) {
                $namaKunci = strtolower(trim($r['nama_polsek']));
                $id = $map[$namaKunci] ?? 0;

                $tahun = $r['tahun'];
                $kategori = $r['kategori'];
                $jumlah = $r['jumlah_perkara'];

                if (!$id) {
                    throw new Exception(
                        'Nama Polsek tidak ditemukan: ' . $r['nama_polsek']
                    );
                }

                mysqli_stmt_bind_param(
                    $stmtWaktu,
                    'iisi',
                    $id,
                    $tahun,
                    $kategori,
                    $jumlah
                );

                mysqli_stmt_execute($stmtWaktu);
            }

            mysqli_stmt_close($stmtWaktu);

            // Simpan seluruh perubahan
            mysqli_commit($conn);
            $transaksiDimulai = false;

            unset($_SESSION['detail_preview']);

            $preview = null;

            $pesan = 'Berhasil menyimpan 498 data jenis kejahatan dan 168 data waktu kejadian.';

        } catch (Throwable $e) {

            if ($transaksiDimulai) {
                mysqli_rollback($conn);
            }

            $error = 'Import gagal: ' . $e->getMessage();
        }
    }
}

// Statistik data detail
$total_jenis = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM detail_jenis_kejahatan"
    )
)['total'] ?? 0;

$total_waktu = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM detail_waktu_kejadian"
    )
)['total'] ?? 0;

?>

<!DOCTYPE html>
<html lang="id">

<head>
<link rel="stylesheet" href="sidebar.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Import Detail Kejahatan | Admin</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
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

.file-group {
    margin-bottom: 20px;
}

.file-group label {
    display: block;
    font-weight: bold;
    font-size: 13px;
    margin-bottom: 9px;
    color: #344b65;
}

.file-input {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd6e3;
    border-radius: 7px;
    background: white;
    font-size: 13px;
}

.btn {
    display: inline-block;
    margin-top: 10px;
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

.table-wrap {
    overflow-x: auto;
    margin-top: 12px;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 520px;
}

th, td {
    padding: 12px;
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

.preview-count {
    display: inline-block;
    background: #edf4fc;
    color: #245b9b;
    border-radius: 7px;
    padding: 8px 12px;
    font-size: 13px;
    margin: 5px 5px 15px 0;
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
            <h2>Import Detail Kejahatan</h2>
            <p class="description">
                Kelola data jenis kejahatan dan waktu kejadian dari seluruh Polsek.
            </p>
        </div>

        <div class="admin-label">Administrator</div>
    </div>

    <section class="stats">

        <div class="stat-card">
            <p>Total Data Jenis Kejahatan</p>
            <h3><?= number_format($total_jenis, 0, ',', '.') ?></h3>
        </div>

        <div class="stat-card">
            <p>Total Data Waktu Kejadian</p>
            <h3><?= number_format($total_waktu, 0, ',', '.') ?></h3>
        </div>

    </section>

    <section class="panel">

        <h3>Unggah File Detail Kejahatan</h3>

        <p class="panel-description">
            Unggah kedua file CSV hasil pengolahan dataset penelitian.
            Sistem akan memeriksa jumlah baris dan kesesuaian total perkara
            sebelum data dapat disimpan.
        </p>

        <?php if ($pesan): ?>
            <div class="alert success"><?= e($pesan) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert danger"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="instructions">
            <strong>Ketentuan file CSV:</strong><br>
            1. File Jenis Kejahatan harus berisi tepat 498 baris data.<br>
            2. File Waktu Kejadian harus berisi tepat 168 baris data.<br>
            3. Kedua file harus mencakup 12 Polsek pada tahun 2024 dan 2025.<br>
            4. Total setiap Polsek dan tahun harus sesuai dengan data jumlah perkara.<br>
            5. Ukuran setiap file maksimal 5 MB.
        </div>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="token"
                value="<?= e($token) ?>"
            >

            <div class="file-group">
                <label>File Jenis Kejahatan (498 baris)</label>

                <input
                    class="file-input"
                    type="file"
                    name="file_jenis"
                    accept=".csv,text/csv"
                    required
                >
            </div>

            <div class="file-group">
                <label>File Waktu Kejadian (168 baris)</label>

                <input
                    class="file-input"
                    type="file"
                    name="file_waktu"
                    accept=".csv,text/csv"
                    required
                >
            </div>

            <button type="submit" name="upload" class="btn">
                Periksa Kedua File
            </button>

        </form>

    </section>

    <?php if ($preview): ?>

    <section class="panel">

        <h3>Hasil Pemeriksaan dan Pratinjau</h3>

        <p class="panel-description">
            Kedua file berhasil melewati pemeriksaan. Periksa ringkasan
            dan contoh data berikut sebelum melakukan konfirmasi.
        </p>

        <div>
            <span class="preview-count">
                Jenis Kejahatan: <?= count($preview['jenis']) ?> baris
            </span>

            <span class="preview-count">
                Waktu Kejadian: <?= count($preview['waktu']) ?> baris
            </span>
        </div>

        <h3>Pratinjau Jenis Kejahatan</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Polsek</th>
                        <th>Tahun</th>
                        <th>Jenis Kejahatan</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach (array_slice($preview['jenis'], 0, 10) as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($r['nama_polsek']) ?></td>
                        <td><?= e($r['tahun']) ?></td>
                        <td><?= e($r['kategori']) ?></td>
                        <td>
                            <?= number_format($r['jumlah_perkara'], 0, ',', '.') ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3>Pratinjau Waktu Kejadian</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Polsek</th>
                        <th>Tahun</th>
                        <th>Rentang Waktu</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach (array_slice($preview['waktu'], 0, 10) as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($r['nama_polsek']) ?></td>
                        <td><?= e($r['tahun']) ?></td>
                        <td><?= e($r['kategori']) ?></td>
                        <td>
                            <?= number_format($r['jumlah_perkara'], 0, ',', '.') ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="warning">
            <strong>Perhatian:</strong>
            Konfirmasi import akan mengganti seluruh data yang saat ini
            tersimpan pada tabel detail jenis kejahatan dan detail waktu
            kejadian. Pastikan file yang diperiksa merupakan dataset penelitian
            yang benar.
        </div>

        <form
            method="POST"
            onsubmit="return confirm('Yakin menyimpan kedua file ke database? Seluruh data detail lama akan diganti.');"
        >

            <input
                type="hidden"
                name="token"
                value="<?= e($token) ?>"
            >

            <button type="submit" name="confirm" class="btn btn-confirm">
                Konfirmasi Import ke Database
            </button>

        </form>

    </section>

    <?php endif; ?>

</main>

</body>
</html>
