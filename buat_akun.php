
<?php
require_once 'config/database.php';

$akun = [
    [
        'nama' => 'Administrator',
        'username' => 'admin',
        'password' => 'Admin@12345',
        'role' => 'admin'
    ],
    [
        'nama' => 'Pengguna',
        'username' => 'user',
        'password' => 'User@12345',
        'role' => 'user'
    ]
];

foreach ($akun as $data) {
    $cek = db_prepare($conn, "SELECT id_user FROM users WHERE username = ?");
    db_bind_param($cek, "s", $data['username']);
    db_execute($cek);
    db_stmt_store_result($cek);

    if (db_stmt_num_rows($cek) == 0) {
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);

        $stmt = db_prepare(
            $conn,
            "INSERT INTO users (nama, username, password, role)
             VALUES (?, ?, ?, ?)"
        );

        db_bind_param(
            $stmt,
            "ssss",
            $data['nama'],
            $data['username'],
            $hash,
            $data['role']
        );

        db_execute($stmt);
        echo "Akun " . $data['username'] . " berhasil dibuat.<br>";
    } else {
        echo "Akun " . $data['username'] . " sudah tersedia.<br>";
    }
}

echo "<br>Selesai membuat akun.";
?>
