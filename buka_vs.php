<?php
// Otomatis menyesuaikan folder tempat file buka_vs.php berada
$exePath = __DIR__ . '\desktop-app\PBL\PBL\bin\Debug\PBL.exe';

if (file_exists($exePath)) {
    pclose(popen('start "" "' . $exePath . '"', 'r'));
    echo "Berhasil menjalankan aplikasi.";
} else {
    echo "File tidak ditemukan di: " . $exePath;
}