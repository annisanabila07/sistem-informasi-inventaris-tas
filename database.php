<?php

$host = "localhost";
$user = "root";
$pass = "ISI_PASSWORD_MYSQL";
$database = "inventaris_tas";

$conn = new mysqli($host, $user, $pass, $database);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>