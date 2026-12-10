<?php
// Koneksi database MathLearn (XAMPP)
$host = "localhost";
$username = "root";
$password = "";
$database = "db_mathlearn";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    http_response_code(500);
    exit("Koneksi database gagal. Periksa Apache/MySQL, nama database, username, dan password MySQL.");
}

mysqli_set_charset($conn, "utf8mb4");
