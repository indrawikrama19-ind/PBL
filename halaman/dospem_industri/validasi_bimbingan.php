
<?php
$pertemuan = [
    [
        "id" => 1,
        "tanggal" => "10 Agu 2026",
        "judul" => "Orientasi dan rencana kerja PKL",
        "deskripsi" => "Membahas pengenalan lingkungan kerja dan rencana kegiatan selama PKL.",
        "metode" => "Luring",
        "durasi" => "60 menit",
        "status" => "Tervalidasi",
        "waktu" => "09.00–10.00 WIB",
        "catatan" => "Mahasiswa telah memahami lingkungan kerja dan tugas yang akan dilaksanakan."
    ],
    [
        "id" => 2,
        "tanggal" => "24 Agu 2026",
        "judul" => "Pengenalan alur pengembangan",
        "deskripsi" => "Mempelajari alur kerja tim dan proses pengembangan aplikasi.",
        "metode" => "Daring",
        "durasi" => "60 menit",
        "status" => "Tervalidasi",
        "waktu" => "13.00–14.00 WIB",
        "catatan" => "Mahasiswa memahami alur pengembangan dan pembagian tugas."
    ],
    [
        "id" => 3,
        "tanggal" => "31 Agu 2026",
        "judul" => "Tinjauan rancangan antarmuka",
        "deskripsi" => "Mendiskusikan rancangan tampilan dan struktur antarmuka aplikasi.",
        "metode" => "Luring",
        "durasi" => "60 menit",
        "status" => "Tervalidasi",
        "waktu" => "10.00–11.00 WIB",
        "catatan" => "Rancangan antarmuka telah ditinjau bersama pembimbing."
    ],
    [
        "id" => 4,
        "tanggal" => "7 Sep 2026",
        "judul" => "Evaluasi komponen navigasi",
        "deskripsi" => "Mengevaluasi struktur navigasi dan konsistensi tampilan.",
        "metode" => "Luring",
        "durasi" => "60 menit",
        "status" => "Tervalidasi",
        "waktu" => "09.00–10.00 WIB",
        "catatan" => "Navigasi sudah berjalan dengan baik dan sesuai rancangan."
    ],
    [
        "id" => 5,
        "tanggal" => "14 Sep 2026",
        "judul" => "Ulasan implementasi formulir",
        "deskripsi" => "Meninjau implementasi formulir dan validasi input.",
        "metode" => "Daring",
        "durasi" => "60 menit",
        "status" => "Tervalidasi",
        "waktu" => "13.00–14.00 WIB",
        "catatan" => "Formulir sudah dapat digunakan dan validasi input berjalan."
    ],
    [
        "id" => 6,
        "tanggal" => "28 Sep 2026",
        "judul" => "Evaluasi kemajuan kegiatan PKL",
        "deskripsi" => "Membahas perkembangan pekerjaan dan kendala yang dihadapi.",
        "metode" => "Luring",
        "durasi" => "60 menit",
        "status" => "Tervalidasi",
        "waktu" => "10.00–11.00 WIB",
        "catatan" => "Progres pekerjaan sesuai dengan rencana yang telah ditentukan."
    ],
    [
        "id" => 7,
        "tanggal" => "12 Okt 2026",
        "judul" => "Pembahasan integrasi layanan",
        "deskripsi" => "Membahas integrasi API dengan komponen aplikasi.",
        "metode" => "Luring",
        "durasi" => "60 menit",
        "status" => "Tervalidasi",
        "waktu" => "09.00–10.00 WIB",
        "catatan" => "Integrasi layanan berjalan dengan baik dan perlu pengujian lanjutan."
    ],
    [
        "id" => 8,
        "tanggal" => "19 Okt 2026",
        "judul" => "Tinjauan hasil uji komponen",
        "deskripsi" => "Meninjau hasil pengujian dan memperbaiki komponen aplikasi.",
        "metode" => "Daring",
        "durasi" => "60 menit",
        "status" => "Tervalidasi",
        "waktu" => "13.00–14.00 WIB",
        "catatan" => "Hasil pengujian telah diperiksa dan beberapa perbaikan telah dilakukan."
    ],
    [
        "id" => 9,
        "tanggal" => "26 Okt 2026",
        "judul" => "Penyempurnaan tabel dan filter",
        "deskripsi" => "Menyempurnakan tampilan tabel dan fungsi filter data.",
        "metode" => "Luring",
        "durasi" => "60 menit",
        "status" => "Menunggu",
        "waktu" => "09.00–10.00 WIB",
        "catatan" => "Mahasiswa melaporkan penyempurnaan tabel dan filter. Menunggu pemeriksaan pembimbing."
    ],
    [
        "id" => 10,
        "tanggal" => "2 Nov 2026",
        "judul" => "Evaluasi dasbor responsif",
        "deskripsi" => "Meninjau hasil pengembangan dasbor dan tampilan responsif.",
        "metode" => "Luring",
        "durasi" => "60 menit",
        "status" => "Menunggu",
        "waktu" => "10.00–11.00 WIB",
        "catatan" => "Mahasiswa mempresentasikan hasil pengembangan dasbor. Menunggu validasi pembimbing."
    ]
];

$selectedId = isset($_GET["id"]) ? (int)$_GET["id"] : 10;
$selectedMeeting = null;

foreach ($pertemuan as $meeting) {
    if ($meeting["id"] === $selectedId) {
        $selectedMeeting = $meeting;
        break;
    }
}

if (!$selectedMeeting) {
    $selectedMeeting = $pertemuan[count($pertemuan) - 1];
}

$totalPertemuan = 10;
$totalTervalidasi = count(array_filter(
    $pertemuan,
    fn($item) => $item["status"] === "Tervalidasi"
));
$totalMenunggu = count(array_filter(
    $pertemuan,
    fn($item) => $item["status"] === "Menunggu"
));

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Bimbingan | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="industri.css">
    <link rel="stylesheet" href="validasi.css">
</head>

<body>
<div class="app-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <a class="brand" href="dashboard_dospem_industri.php">
            <span class="brand-name">simpkl<span>.</span></span>
            <span class="brand-caption">POLITEKNIK NEGERI JAKARTA</span>
        </a>

        <div class="period">
            <span class="side-eyebrow">PERIODE AKTIF</span>
            <strong>2026 / 2027 - Ganjil</strong>
        </div>

        <div class="side-eyebrow menu-heading">MENU INDUSTRI</div>

        <nav class="side-menu">
            <a class="menu-link" href="dashboard_dospem_industri.php">
                <span class="menu-icon">▦</span>
                <span>Ringkasan</span>
            </a>

            <a class="menu-link" href="verifikasi_logbook.php">
                <span class="menu-icon">▤</span>
                <span>Verifikasi Logbook</span>
            </a>

            <a class="menu-link" href="penilaian_industri.php">
                <span class="menu-icon">▧</span>
                <span>Penilaian Industri</span>
            </a>

            <a class="menu-link active" href="validasi_bimbingan.php">
                <span class="menu-icon">▢</span>
                <span>Validasi Bimbingan</span>
            </a>

            <a class="menu-link" href="sertifikat_pkl.php">
                <span class="menu-icon">♧</span>
                <span>Sertifikat PKL</span>
            </a>

            <a class="menu-link" href="pengawasan_lapangan.php">
                <span class="menu-icon">◎</span>
                <span>Pengawasan Lapangan</span>
            </a>
        </nav>

        <div class="guide-card">
            <div class="guide-icon">▣</div>
            <strong>Panduan pembimbing</strong>
            <p>Kelola pendampingan PKL dengan lebih mudah.</p>
            <a href="#">Buka panduan →</a>
        </div>

        <a class="help-link" href="#">
            <span>◷</span> Pusat bantuan <span class="help-arrow">›</span>
        </a>

        <div class="sidebar-profile">
            <div class="avatar avatar-dark">BS</div>
            <div class="profile-copy">
                <strong>Budi Santoso</strong>
                <span>Pembimbing industri</span>
                <small>PT Solusi Digital Nusantara</small>
            </div>
            <button class="more-button" type="button">···</button>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-area">

        <header class="topbar">
            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Validasi Bimbingan</strong>
            </div>

            <label class="search-box">
                <span>⌕</span>
                <input type="search" placeholder="Cari mahasiswa, mitra, atau kegiatan...">
                <kbd>/</kbd>
            </label>

            <div class="top-actions">
                <button class="notification" type="button">♧<i></i></button>
                <button class="user-menu" type="button">
                    <span class="avatar avatar-dark">BS</span>
                    <span class="user-copy">
                        <strong>Budi Santoso</strong>
                        <small>Pembimbing industri</small>
                    </span>
                    <span class="chevron">⌄</span>
                </button>
            </div>
        </header>

        <div class="content validation-content">

            <!-- HEADING -->
            <section class="validation-heading">
                <div>
                    <h1>Rekap bimbingan Nadia</h1>
                    <p>Tinjau riwayat dan validasi pertemuan bersama pembimbing industri.</p>
                </div>

                <a href="dashboard_dospem_industri.php" class="back-summary">
                    <span>←</span> Kembali ke rekap
                </a>
            </section>

            <!-- STUDENT SUMMARY -->
            <section class="student-summary-card">
                <div class="summary-student">
                    <span class="avatar avatar-blue">NP</span>
                    <div>
                        <strong>Nadia Prameswari</strong>
                        <small>2307411021</small>
                    </div>
                </div>

                <div class="summary-placement">
                    <small>PENEMPATAN PKL</small>
                    <strong>Pengembangan Produk · Kantor Jakarta</strong>
                    <span>3 Agustus–12 November 2026</span>
                </div>

                <div class="summary-count">
                    <small>BIMBINGAN INDUSTRI</small>
                    <strong>8 / 10 kali</strong>
                    <span>2 pertemuan menunggu validasi</span>
                </div>
            </section>

            <!-- NOTICE -->
            <section class="validation-notice">
                <span class="notice-icon">ⓘ</span>
                <div>
                    <strong>Masih kurang 2 pertemuan tervalidasi</strong>
                    <p>
                        Nadia telah mengikuti 10 pertemuan. Saat ini 8 pertemuan sudah
                        divalidasi dan 2 masih menunggu. Kuota terpenuhi setelah minimal
                        10 pertemuan industri tervalidasi.
                    </p>
                </div>
            </section>

            <!-- MAIN TWO COLUMN -->
            <div class="validation-layout">

                <!-- MEETING HISTORY -->
                <section class="validation-history-card">
                    <div class="history-heading">
                        <div>
                            <h2>Riwayat bimbingan industri</h2>
                            <p>10 pertemuan dengan Pembimbing Budi Santoso</p>
                        </div>

                        <button type="button" class="history-export" onclick="window.print()">
                            Unduh rekap
                        </button>
                    </div>

                    <div class="history-table-wrap">
                        <table class="validation-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Topik bimbingan</th>
                                    <th>Metode</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($pertemuan as $meeting): ?>
                                    <tr class="<?= $meeting["id"] === $selectedMeeting["id"] ? "selected-meeting" : "" ?>">
                                        <td>
                                            <?= e($meeting["tanggal"]) ?>
                                        </td>

                                        <td>
                                            <strong><?= e($meeting["judul"]) ?></strong>
                                            <small><?= e($meeting["durasi"]) ?> · <?= e($meeting["deskripsi"]) ?></small>
                                        </td>

                                        <td><?= e($meeting["metode"]) ?></td>

                                        <td>
                                            <span class="meeting-status <?= $meeting["status"] === "Tervalidasi" ? "meeting-approved" : "meeting-waiting" ?>">
                                                <?= e($meeting["status"]) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <a
                                                class="meeting-detail-link"
                                                href="validasi_bimbingan.php?id=<?= $meeting["id"] ?>"
                                                title="Lihat detail pertemuan"
                                            >›</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="history-footnote">
                        Menampilkan <?= $totalPertemuan ?> dari 10 pertemuan bimbingan
                    </div>
                </section>

                <!-- VALIDATION PANEL -->
                <aside class="validation-side">

                    <section class="validation-form-card">
                        <div class="validation-form-heading">
                            <h2>Validasi pertemuan</h2>
                            <span class="meeting-status <?= $selectedMeeting["status"] === "Tervalidasi" ? "meeting-approved" : "meeting-waiting" ?>">
                                <?= e($selectedMeeting["status"]) ?>
                            </span>
                        </div>

                        <h3>Evaluasi <?= e($selectedMeeting["judul"]) ?></h3>

                        <div class="meeting-meta">
                            <span>◷ <?= e($selectedMeeting["tanggal"]) ?> · <?= e($selectedMeeting["waktu"]) ?></span>
                            <span>⌖ <?= e($selectedMeeting["metode"]) ?> · Durasi <?= e($selectedMeeting["durasi"]) ?></span>
                        </div>

                        <div class="validation-section">
                            <strong>Catatan mahasiswa</strong>
                            <p><?= e($selectedMeeting["deskripsi"]) ?></p>
                        </div>

                        <div class="validation-section">
                            <strong>Hasil dan tindak lanjut</strong>
                            <p><?= e($selectedMeeting["catatan"]) ?></p>
                        </div>

                        <div class="validation-section">
                            <strong>Bukti kegiatan</strong>
                            <div class="meeting-attachment">
                                <span>▤</span>
                                <div>
                                    <strong>Catatan-bimbingan-<?= e($selectedMeeting["id"]) ?>.pdf</strong>
                                    <small>PDF · 320 KB</small>
                                </div>
                                <button type="button" id="attachmentButton">↗</button>
                            </div>
                        </div>

                        <form id="validationForm">
                            <label for="validationNote" class="validation-label">
                                Catatan validasi pembimbing *
                            </label>

                            <textarea
                                id="validationNote"
                                placeholder="Pertemuan terlaksana sesuai jadwal. Tindak lanjut dapat disesuaikan dengan progres kegiatan pada logbook berikutnya."
                            ></textarea>

                            <label class="validation-confirm">
                                <input type="checkbox" id="confirmMeeting">
                                <span>Saya mengonfirmasi pertemuan industri ini benar telah dilakukan.</span>
                            </label>

                            <button
                                type="button"
                                class="validate-button"
                                id="validateButton"
                                <?= $selectedMeeting["status"] === "Tervalidasi" ? "disabled" : "" ?>
                            >
                                ✓ Validasi pertemuan
                            </button>

                            <button
                                type="button"
                                class="reject-button"
                                id="rejectButton"
                                <?= $selectedMeeting["status"] === "Tervalidasi" ? "disabled" : "" ?>
                            >
                                × Tolak pertemuan
                            </button>

                            <p class="validation-disclaimer">
                                Catatan wajib diisi jika terdapat penolakan.
                                Perubahan yang dilakukan belum tersimpan ke database.
                            </p>
                        </form>
                    </section>

                    <section class="validation-info-card">
                        <span>ⓘ</span>
                        <div>
                            <strong>Informasi validasi</strong>
                            <p>
                                Validasi pertemuan digunakan untuk memastikan kegiatan
                                bimbingan industri benar-benar terlaksana. Pertemuan yang
                                disetujui akan dihitung dalam rekap bimbingan mahasiswa.
                            </p>
                        </div>
                    </section>

                </aside>
            </div>

            <footer class="validation-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>
    </main>
</div>

<script>
const confirmMeeting = document.getElementById("confirmMeeting");
const validationNote = document.getElementById("validationNote");
const validateButton = document.getElementById("validateButton");
const rejectButton = document.getElementById("rejectButton");

validateButton.addEventListener("click", function () {
    if (!confirmMeeting.checked) {
        alert("Centang konfirmasi bahwa pertemuan benar-benar telah dilakukan.");
        return;
    }

    alert("Ini masih simulasi. Validasi pertemuan belum disimpan ke database.");
});

rejectButton.addEventListener("click", function () {
    if (!validationNote.value.trim()) {
        alert("Tuliskan alasan penolakan terlebih dahulu.");
        validationNote.focus();
        return;
    }

    alert("Ini masih simulasi. Penolakan pertemuan belum disimpan ke database.");
});

document.getElementById("attachmentButton").addEventListener("click", function () {
    alert("Lampiran ini masih berupa contoh dan belum terhubung ke file sebenarnya.");
});
</script>

</body>
</html>
