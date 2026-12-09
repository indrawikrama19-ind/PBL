<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_sistem_pkl";

$conn = mysqli_connect($host, $user, $pass, $db);
$db_connected = (bool)$conn;

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function cek_login($role_wajib = null) {
    if (!isset($_SESSION['user'])) {
        header("Location: ../login.php");
        exit;
    }
    if ($role_wajib !== null && $_SESSION['user']['role'] !== $role_wajib) {
        header("Location: ../login.php");
        exit;
    }
}
?>