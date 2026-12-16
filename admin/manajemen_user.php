
<?php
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

$admin_id = (int)$_SESSION['id_user'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function angka($value) {
    return number_format((int)$value, 0, ',', '.');
}

// ========================================
// 2. TOKEN KEAMANAN FORM
// ========================================
if (empty($_SESSION['csrf_user'])) {
    $_SESSION['csrf_user'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_user'];

$pesan = '';
$jenis_pesan = '';

// ========================================
// 3. PROSES TAMBAH DAN HAPUS AKUN
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrf, $token)) {

        $pesan = 'Permintaan tidak valid. Silakan muat ulang halaman.';
        $jenis_pesan = 'error';

    } else {

        $aksi = $_POST['aksi'] ?? '';

        // --------------------------------
        // TAMBAH PENGGUNA
        // --------------------------------
        if ($aksi === 'tambah') {

            $nama = trim($_POST['nama'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'user';

            if (
                $nama === '' ||
                $username === '' ||
                $password === '' ||
                !in_array($role, ['admin', 'user'], true)
            ) {

                $pesan = 'Semua kolom wajib diisi dengan benar.';
                $jenis_pesan = 'error';

            } elseif (strlen($username) < 3) {

                $pesan = 'Username minimal terdiri dari 3 karakter.';
                $jenis_pesan = 'error';

            } elseif (strlen($password) < 8) {

                $pesan = 'Password minimal terdiri dari 8 karakter.';
                $jenis_pesan = 'error';

            } else {

                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = mysqli_prepare($conn, "
                    INSERT INTO users (nama, username, password, role)
                    VALUES (?, ?, ?, ?)
                ");

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssss",
                        $nama,
                        $username,
                        $password_hash,
                        $role
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        $pesan = 'Akun pengguna berhasil ditambahkan.';
                        $jenis_pesan = 'success';

                    } else {

                        if (mysqli_errno($conn) == 1062) {
                            $pesan = 'Username sudah digunakan. Silakan gunakan username lain.';
                        } else {
                            $pesan = 'Akun gagal ditambahkan. Periksa kembali data.';
                        }

                        $jenis_pesan = 'error';
                    }

                    mysqli_stmt_close($stmt);

                } else {

                    $pesan = 'Gagal menyiapkan proses penyimpanan.';
                    $jenis_pesan = 'error';
                }
            }
        }

        // --------------------------------
        // HAPUS PENGGUNA
        // --------------------------------
        elseif ($aksi === 'hapus') {

            $id_hapus = (int)($_POST['id_user'] ?? 0);

            if ($id_hapus <= 0) {

                $pesan = 'ID pengguna tidak valid.';
                $jenis_pesan = 'error';

            } elseif ($id_hapus === $admin_id) {

                $pesan = 'Akun yang sedang digunakan tidak dapat dihapus.';
                $jenis_pesan = 'error';

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM users WHERE id_user = ?"
                );

                if ($stmt) {

                    mysqli_stmt_bind_param($stmt, "i", $id_hapus);

                    if (mysqli_stmt_execute($stmt)) {

                        if (mysqli_stmt_affected_rows($stmt) > 0) {
                            $pesan = 'Akun pengguna berhasil dihapus.';
                            $jenis_pesan = 'success';
                        } else {
                            $pesan = 'Akun pengguna tidak ditemukan.';
                            $jenis_pesan = 'error';
                        }

                    } else {

                        $pesan = 'Akun gagal dihapus.';
                        $jenis_pesan = 'error';
                    }

                    mysqli_stmt_close($stmt);

                } else {

                    $pesan = 'Gagal menyiapkan proses penghapusan.';
                    $jenis_pesan = 'error';
                }
            }
        }
    }
}

// ========================================
// 4. MENGAMBIL STATISTIK PENGGUNA
// ========================================
$q_total = mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM users
");

$q_admin = mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM users WHERE role = 'admin'
");

$q_user = mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM users WHERE role = 'user'
");

$total_pengguna = (int)mysqli_fetch_assoc($q_total)['total'];
$total_admin = (int)mysqli_fetch_assoc($q_admin)['total'];
$total_user = (int)mysqli_fetch_assoc($q_user)['total'];

// ========================================
// 5. DAFTAR PENGGUNA
// ========================================
$daftar_user = mysqli_query($conn, "
    SELECT id_user, nama, username, role, created_at
    FROM users
    ORDER BY id_user DESC
");

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manajemen Pengguna | Admin</title>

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

.main {
    margin-left: 255px;
    min-height: 100vh;
    padding: 30px;
}

/* HEADER */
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

/* STATISTIK */
.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 22px;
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
    margin-bottom: 12px;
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
    margin-bottom: 20px;
    line-height: 1.6;
}

/* FORM */
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
    color: #344b65;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd6e3;
    border-radius: 7px;
    background: white;
    font-size: 14px;
    outline: none;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #3478c7;
}

.form-note {
    color: #8794a5;
    font-size: 11px;
    margin-top: 7px;
}

/* TOMBOL */
.btn {
    margin-top: 20px;
    background: #3478c7;
    color: white;
    padding: 12px 22px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-weight: bold;
    font-size: 13px;
}

.btn:hover {
    background: #245b9b;
}

.btn-delete {
    background: #fff0f0;
    color: #c03939;
    border: 1px solid #f1caca;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 12px;
    cursor: pointer;
}

.btn-delete:hover {
    background: #fbdede;
}

/* PESAN */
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

.error {
    background: #fdecec;
    color: #bd3e3e;
}

/* TABEL */
.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

th {
    background: #193f6b;
    color: white;
    padding: 13px;
    text-align: center;
    font-size: 12px;
}

td {
    border-bottom: 1px solid #edf0f5;
    padding: 13px;
    font-size: 13px;
    color: #52647a;
    text-align: center;
}

td:nth-child(2),
td:nth-child(3) {
    text-align: left;
}

tr:hover td {
    background: #f7faff;
}

/* ROLE */
.role-admin {
    display: inline-block;
    background: #e8f1fc;
    color: #2865a2;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.role-user {
    display: inline-block;
    background: #e7f7ef;
    color: #16764b;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.akun-saya {
    color: #8794a5;
    font-size: 11px;
    display: block;
    margin-top: 5px;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #8794a5;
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
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .stats,
    .form-grid {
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
            <h1>Manajemen Pengguna</h1>

            <p class="description">
                Kelola akun administrator dan pengguna sistem.
            </p>
        </div>

        <div class="admin-label">
            Administrator
        </div>

    </header>

    <!-- PESAN -->
    <?php if ($pesan !== ''): ?>

        <div class="alert <?= e($jenis_pesan) ?>">
            <?= e($pesan) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTIK -->
    <section class="stats">

        <div class="stat-card">
            <p>Total Pengguna</p>
            <h2><?= angka($total_pengguna) ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Administrator</p>
            <h2><?= angka($total_admin) ?></h2>
        </div>

        <div class="stat-card">
            <p>Total User</p>
            <h2><?= angka($total_user) ?></h2>
        </div>

    </section>

    <!-- FORM TAMBAH PENGGUNA -->
    <section class="panel">

        <h2>Tambah Akun Pengguna</h2>

        <p class="panel-description">
            Masukkan informasi akun baru yang akan diberikan akses
            ke dalam sistem.
        </p>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="aksi" value="tambah">

            <div class="form-grid">

                <div class="form-group">
                    <label>Nama Lengkap</label>

                    <input
                        type="text"
                        name="nama"
                        placeholder="Masukkan nama lengkap"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Username</label>

                    <input
                        type="text"
                        name="username"
                        placeholder="Masukkan username"
                        minlength="3"
                        maxlength="50"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        required
                    >

                    <p class="form-note">
                        Password akan disimpan dalam bentuk hash.
                    </p>
                </div>

                <div class="form-group">
                    <label>Hak Akses</label>

                    <select name="role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

            </div>

            <button type="submit" class="btn">
                + Tambahkan Pengguna
            </button>

        </form>

    </section>

    <!-- DAFTAR PENGGUNA -->
    <section class="panel">

        <h2>Daftar Akun Pengguna</h2>

        <p class="panel-description">
            Seluruh akun yang terdaftar dan memiliki akses ke sistem.
        </p>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Hak Akses</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($daftar_user) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($user = mysqli_fetch_assoc($daftar_user)): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <?= e($user['nama']) ?>

                                    <?php if ((int)$user['id_user'] === $admin_id): ?>
                                        <span class="akun-saya">Akun yang sedang digunakan</span>
                                    <?php endif; ?>
                                </td>

                                <td><?= e($user['username']) ?></td>

                                <td>
                                    <?php if ($user['role'] === 'admin'): ?>

                                        <span class="role-admin">Admin</span>

                                    <?php else: ?>

                                        <span class="role-user">User</span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= e(date(
                                        'd-m-Y',
                                        strtotime($user['created_at'])
                                    )) ?>
                                </td>

                                <td>

                                    <?php if ((int)$user['id_user'] !== $admin_id): ?>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($csrf) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="aksi"
                                                value="hapus"
                                            >

                                            <input
                                                type="hidden"
                                                name="id_user"
                                                value="<?= (int)$user['id_user'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-delete"
                                            >
                                                Hapus
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="akun-saya">Tidak dapat dihapus</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada akun pengguna.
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
