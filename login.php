
<?php
require_once __DIR__ . '/config/bootstrap.php';
session_start();
require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db_prepare(
        $conn,
        "SELECT id_user, nama, username, password, role
         FROM users WHERE username = ?"
    );

    if ($stmt) {
        db_bind_param($stmt, "s", $username);
        db_execute($stmt);

        $result = db_stmt_get_result($stmt);
        $user = db_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: user/dashboard.php');
            }
            exit;
        } else {
            $error = 'Username atau password salah!';
        }

        db_stmt_close($stmt);
    } else {
        $error = 'Terjadi kesalahan. Silakan coba kembali.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Klasterisasi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            color: #1e293b;
        }

        .login-wrapper {
            width: 100%;
            max-width: 1000px;
            min-height: 570px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: #ffffff;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(15, 35, 75, 0.12);
        }

        /* BAGIAN KIRI */
        .login-info {
            background: linear-gradient(145deg, #102b55, #164e91);
            color: white;
            padding: 55px 45px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .login-info::before {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 50%;
            right: -130px;
            top: 80px;
        }

        .login-info::after {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            border: 1px solid rgba(255,255,255,0.10);
            border-radius: 50%;
            right: -80px;
            top: 120px;
        }

        .brand {
            position: relative;
            z-index: 1;
        }

        .brand-icon {
            width: 52px;
            height: 52px;
            background: rgba(255,255,255,0.14);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin-bottom: 24px;
        }

        .brand h1 {
            font-size: 27px;
            line-height: 1.4;
            font-weight: 800;
            margin-bottom: 15px;
        }

        .brand p {
            font-size: 13px;
            line-height: 1.8;
            color: #dbeafe;
            max-width: 350px;
        }

        .info-bottom {
            position: relative;
            z-index: 1;
        }

        .info-bottom .line {
            width: 45px;
            height: 4px;
            background: #60a5fa;
            border-radius: 5px;
            margin-bottom: 17px;
        }

        .info-bottom p {
            color: #dbeafe;
            font-size: 12px;
            line-height: 1.8;
        }

        /* BAGIAN KANAN */
        .login-form-area {
            padding: 55px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-heading {
            margin-bottom: 32px;
        }

        .form-heading h2 {
            font-size: 25px;
            color: #142f56;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .form-heading p {
            font-size: 13px;
            color: #64748b;
            line-height: 1.7;
        }

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 9px;
        }

        .input-box {
            position: relative;
        }

        .input-box input {
            width: 100%;
            height: 49px;
            border: 1px solid #dbe3ee;
            border-radius: 9px;
            padding: 0 15px;
            font-size: 13px;
            font-family: inherit;
            outline: none;
            background: #f8fafc;
            color: #1e293b;
            transition: 0.2s;
        }

        .input-box input:focus {
            border-color: #2563eb;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.10);
        }

        .password-input {
            padding-right: 65px !important;
        }

        .show-password {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: #2563eb;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }

        .error-message {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 12px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .btn-login {
            width: 100%;
            height: 49px;
            border: none;
            border-radius: 9px;
            background: linear-gradient(135deg, #1d4ed8, #2563eb);
            color: white;
            font-size: 14px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            margin-top: 7px;
            transition: 0.2s;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #1e40af, #1d4ed8);
            box-shadow: 0 7px 18px rgba(37,99,235,0.23);
            transform: translateY(-1px);
        }

        .form-footer {
            text-align: center;
            margin-top: 30px;
            color: #94a3b8;
            font-size: 11px;
            line-height: 1.7;
        }

        @media (max-width: 700px) {
            body {
                padding: 15px;
            }

            .login-wrapper {
                grid-template-columns: 1fr;
                max-width: 430px;
            }

            .login-info {
                min-height: 220px;
                padding: 30px;
            }

            .brand-icon {
                margin-bottom: 15px;
            }

            .brand h1 {
                font-size: 21px;
            }

            .info-bottom {
                margin-top: 30px;
            }

            .login-form-area {
                padding: 35px 28px;
            }
        }
    </style>
</head>

<body>

<div class="login-wrapper">

    <div class="login-info">
        <div class="brand">
            <div class="brand-icon">📊</div>

            <h1>Sistem Klasterisasi<br>Daerah Rawan Kejahatan</h1>

            <p>
                Sistem informasi untuk mengelompokkan wilayah
                berdasarkan karakteristik data kriminalitas
                menggunakan algoritma K-Means.
            </p>
        </div>

        <div class="info-bottom">
            <div class="line"></div>
            <p>
                SISTEM INFORMASI<br>
                Polrestabes Makassar
            </p>
        </div>
    </div>

    <div class="login-form-area">

        <div class="form-heading">
            <h2>Selamat Datang!</h2>
            <p>Silakan masuk menggunakan akun yang telah terdaftar untuk melanjutkan.</p>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">
                <label for="username">Username</label>
                <div class="input-box">
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Masukkan username"
                        autocomplete="username"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-box">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="password-input"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="show-password"
                        onclick="togglePassword()"
                    >
                        Lihat
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login">
                Masuk ke Sistem →
            </button>

        </form>

        <div class="form-footer">
            Sistem Klasterisasi Daerah Rawan Kejahatan<br>
            © <?= date('Y') ?> Polrestabes Makassar
        </div>

    </div>

</div>

<script>
function togglePassword() {
    const password = document.getElementById('password');
    const button = document.querySelector('.show-password');

    if (password.type === 'password') {
        password.type = 'text';
        button.textContent = 'Sembunyikan';
    } else {
        password.type = 'password';
        button.textContent = 'Lihat';
    }
}
</script>

</body>
</html>
