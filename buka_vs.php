<?php
$exePath = __DIR__ . '\desktop-app\PBL\PBL\bin\Debug\net8.0-windows\PBL.exe';

if (file_exists($exePath)) {
    // Pindah working directory dulu agar fuzzy_mamdani.py & koneksi.vb terbaca normal
    $workingDir = dirname($exePath);
    pclose(popen('start "" /D "' . $workingDir . '" "' . $exePath . '"', 'r'));
    echo "Berhasil menjalankan aplikasi.";
} else {
    echo "File tidak ditemukan di: " . $exePath;
}