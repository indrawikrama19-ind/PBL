<?php
require_once __DIR__ . '/koneksi.php';

if ($conn) {
    echo "KONEKSI DATABASE BERHASIL!<br>";
    echo "Database aktif: ";

    $result = mysqli_query($conn, "SELECT DATABASE()");
    echo mysqli_fetch_row($result)[0];
}
?>
