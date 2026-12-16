
<?php

require_once __DIR__ . '/koneksi.php';

$email = 'admin@gmail.com';
$password = password_hash('admin123', PASSWORD_DEFAULT);

// Periksa apakah akun admin sudah tersedia
$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM login WHERE email = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_fetch_assoc($result)) {

    echo "Akun admin@gmail.com sudah ada. Silakan login menggunakan akun tersebut.";

} else {

    // Membuat akun admin
    $ins = mysqli_prepare(
        $conn,
        "INSERT INTO login (npm, email, password, role)
         VALUES (NULL, ?, ?, 'admin')"
    );

    mysqli_stmt_bind_param(
        $ins,
        'ss',
        $email,
        $password
    );

    if (mysqli_stmt_execute($ins)) {

        echo "Akun admin berhasil dibuat.<br>";
        echo "Email: admin@gmail.com<br>";
        echo "Password: admin123<br><br>";
        echo "Silakan hapus file buat_admin.php setelah selesai.";

    } else {

        echo "Gagal membuat akun admin: " . e(mysqli_error($conn));

    }

}

?>
