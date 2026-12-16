<?php
mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect("localhost", "root", "", "lost_found");
if (!$conn) {
    http_response_code(500);
    die("Koneksi database gagal. Pastikan MySQL XAMPP aktif dan database lost_found sudah diimpor.");
}
mysqli_set_charset($conn, "utf8mb4");
