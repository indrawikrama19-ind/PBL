<?php
// Mengarah langsung ke aplikasi jadi PBL.exe
$exePath = __DIR__ . "\\desktop-app\\PBL\\PBL\\bin\\Debug\\net8.0-windows\\PBL.exe";

if (file_exists($exePath)) {
    // Pindah direktori kerja ke folder exe supaya fuzzy_mamdani.py dan dll terbaca normal
    $exeDir = dirname($exePath);
    $command = 'start "" /D "' . $exeDir . '" "' . $exePath . '"';
    
    pclose(popen($command, "r"));
    echo "Berhasil! Aplikasi penilaian langsung terbuka.";
} else {
    echo "Gagal: File PBL.exe tidak ditemukan di: " . $exePath;
}
?>