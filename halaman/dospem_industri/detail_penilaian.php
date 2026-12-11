
<?php
session_start();

/* =========================================
   CEK LOGIN
========================================= */

if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "") !== "dospem_industri"
) {
    header("Location: ../login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$user = $_SESSION["user"];

$namaPembimbing = $user["nama"] ?? "Rudi Hartono";
$namaPerusahaan = $user["nama_perusahaan"] ?? "PT Solusi Digital Nusantara";
$inisial = $user["inisial"] ?? "RH";

/* =========================================
   DATA DUMMY MAHASISWA
========================================= */

$dataDummy = [

    1 => [
        "nama" => "Nadia Prameswari",
        "nim" => "2307411021",
        "prodi" => "Teknik Informatika",
        "angkatan" => "2023",
        "divisi" => "Software Development",
        "lokasi" => "Depok, Jawa Barat",
        "kegiatan" => "Integrasi halaman dasbor",
        "tanggal" => "5 November 2026",
        "nilai_instansi" => 88,
        "nilai_dospem" => 90,
        "nilai_seminar" => 87,
        "nilai_akhir" => 88.50,
        "grade" => "A"
    ],

    2 => [
        "nama" => "Dimas Saputra",
        "nim" => "2307411015",
        "prodi" => "Teknik Informatika",
        "angkatan" => "2023",
        "divisi" => "Quality Assurance",
        "lokasi" => "Depok, Jawa Barat",
        "kegiatan" => "Pengujian layanan autentikasi",
        "tanggal" => "5 November 2026",
        "nilai_instansi" => 85,
        "nilai_dospem" => 86,
        "nilai_seminar" => 84,
        "nilai_akhir" => 85,
        "grade" => "A"
    ],

    3 => [
        "nama" => "Salsabila Zahra",
        "nim" => "2307411042",
        "prodi" => "Teknik Informatika",
        "angkatan" => "2023",
        "divisi" => "Software Testing",
        "lokasi" => "Depok, Jawa Barat",
        "kegiatan" => "Uji regresi modul pengguna",
        "tanggal" => "4 November 2026",
        "nilai_instansi" => 90,
        "nilai_dospem" => 88,
        "nilai_seminar" => 89,
        "nilai_akhir" => 89,
        "grade" => "A"
    ],

    4 => [
        "nama" => "Fajar Maulana",
        "nim" => "2307411019",
        "prodi" => "Teknik Informatika",
        "angkatan" => "2023",
        "divisi" => "Data Management",
        "lokasi" => "Depok, Jawa Barat",
        "kegiatan" => "Pembersihan data transaksi",
        "tanggal" => "4 November 2026",
        "nilai_instansi" => 78,
        "nilai_dospem" => 82,
        "nilai_seminar" => 80,
        "nilai_akhir" => 80,
        "grade" => "B"
    ],

    5 => [
        "nama" => "Nadia Prameswari",
        "nim" => "2307411021",
        "prodi" => "Teknik Informatika",
        "angkatan" => "2023",
        "divisi" => "Software Development",
        "lokasi" => "Depok, Jawa Barat",
        "kegiatan" => "Penyempurnaan komponen tabel",
        "tanggal" => "4 November 2026",
        "nilai_instansi" => 88,
        "nilai_dospem" => 90,
        "nilai_seminar" => 87,
        "nilai_akhir" => 88.50,
        "grade" => "A"
    ],

    6 => [
        "nama" => "Dimas Saputra",
        "nim" => "2307411015",
        "prodi" => "Teknik Informatika",
        "angkatan" => "2023",
        "divisi" => "Quality Assurance",
        "lokasi" => "Depok, Jawa Barat",
        "kegiatan" => "Dokumentasi layanan pengguna",
        "tanggal" => "3 November 2026",
        "nilai_instansi" => 85,
        "nilai_dospem" => 86,
        "nilai_seminar" => 84,
        "nilai_akhir" => 85,
        "grade" => "A"
    ]
];

/* =========================================
   PILIH DATA MAHASISWA
========================================= */

$pengajuanId = (int)($_GET["pengajuan_id"] ?? 3);

if (!isset($dataDummy[$pengajuanId])) {
    $pengajuanId = 3;
}

$mahasiswa = $dataDummy[$pengajuanId];

/* =========================================
   DATA SIMULASI SESSION
========================================= */

if (!isset($_SESSION["dummy_penilaian"])) {
    $_SESSION["dummy_penilaian"] = [];
}

if (!isset($_SESSION["dummy_riwayat"])) {
    $_SESSION["dummy_riwayat"] = [];
}

if (!isset($_SESSION["dummy_penilaian"][$pengajuanId])) {
    $_SESSION["dummy_penilaian"][$pengajuanId] = [
        "nilai_instansi" => $mahasiswa["nilai_instansi"]
    ];
}

if (!isset($_SESSION["dummy_riwayat"][$pengajuanId])) {
    $_SESSION["dummy_riwayat"][$pengajuanId] = [
        [
            "aksi" => "Penilaian awal",
            "nilai" => $mahasiswa["nilai_instansi"],
            "catatan" => "Mahasiswa menunjukkan kinerja yang baik selama pelaksanaan PKL.",
            "tanggal" => "5 November 2026, 10:30"
        ]
    ];
}

/* =========================================
   SIMULASI SIMPAN NILAI
========================================= */

$pesan = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nilaiInput = trim($_POST["nilai_instansi"] ?? "");
    $catatan = trim($_POST["catatan"] ?? "");

    if ($nilaiInput === "" || !is_numeric($nilaiInput)) {
        $error = "Nilai wajib diisi dengan angka.";

    } elseif ((float)$nilaiInput < 0 || (float)$nilaiInput > 100) {
        $error = "Nilai harus berada di antara 0 sampai 100.";

    } else {

        $nilaiBaru = (float)$nilaiInput;

        $_SESSION["dummy_penilaian"][$pengajuanId] = [
            "nilai_instansi" => $nilaiBaru
        ];

        array_unshift(
            $_SESSION["dummy_riwayat"][$pengajuanId],
            [
                "aksi" => "Penilaian diperbarui",
                "nilai" => $nilaiBaru,
                "catatan" => $catatan !== ""
                    ? $catatan
                    : "Tidak ada catatan tambahan.",
                "tanggal" => date("d M Y, H:i")
            ]
        );

        header(
            "Location: detail_penilaian.php?pengajuan_id=" .
            $pengajuanId . "&saved=1"
        );
        exit;
    }
}

if (isset($_GET["saved"])) {
    $pesan = "Penilaian berhasil disimpan (simulasi).";
}

/* =========================================
   AMBIL NILAI DAN RIWAYAT
========================================= */

$nilaiInstansi =
    $_SESSION["dummy_penilaian"][$pengajuanId]["nilai_instansi"];

$riwayatPenilaian =
    $_SESSION["dummy_riwayat"][$pengajuanId];

$nilaiAkhir = $mahasiswa["nilai_akhir"];
$grade = $mahasiswa["grade"];

$nilaiRataRata = (
    $nilaiInstansi +
    $mahasiswa["nilai_dospem"] +
    $mahasiswa["nilai_seminar"]
) / 3;

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Penilaian | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="industri.css">
    <link rel="stylesheet" href="detail_penilaian.css">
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
                <span class="menu-icon">📊</span>
                <span>Ringkasan</span>
            </a>

            <a class="menu-link" href="verifikasi_logbook.php">
                <span class="menu-icon">✅</span>
                <span>Verifikasi Logbook</span>
            </a>

            <a class="menu-link active" href="penilaian_industri.php">
                <span class="menu-icon">📈</span>
                <span>Penilaian Industri</span>
            </a>

            <a class="menu-link" href="validasi_bimbingan.php">
                <span class="menu-icon">💬</span>
                <span>Validasi Bimbingan</span>
            </a>

            <a class="menu-link" href="sertifikat_pkl.php">
                <span class="menu-icon">📓</span>
                <span>Sertifikat PKL</span>
            </a>

            <a class="menu-link" href="pengawasan_lapangan.php">
                <span class="menu-icon">📋</span>
                <span>Pengawasan Lapangan</span>
            </a>

        </nav>

        <div class="guide-card">
            <div class="guide-icon">▣</div>
            <strong>Panduan pembimbing</strong>
            <p>Kelola pendampingan PKL dengan lebih mudah.</p>
            <a href="panduan_pembimbing.php">Buka panduan →</a>
        </div>

        <a class="help-link" href="pusat_bantuan.php">
            <span>◷</span>
            Pusat bantuan
            <span class="help-arrow">›</span>
        </a>

        <div class="sidebar-profile">

            <div class="avatar avatar-dark">
                <?= e($inisial) ?>
            </div>

            <div class="profile-copy">
                <strong><?= e($namaPembimbing) ?></strong>
                <span>Pembimbing industri</span>
                <small><?= e($namaPerusahaan) ?></small>
            </div>

            <a href="../logout.php" class="logout-button">Logout</a>

        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-area">

        <header class="topbar">

            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <a href="penilaian_industri.php">Penilaian Industri</a>
                <b>›</b>
                <strong>Detail Penilaian</strong>
            </div>

            <div class="top-actions">
                <div class="user-menu">

                    <span class="avatar avatar-dark">
                        <?= e($inisial) ?>
                    </span>

                    <span class="user-copy">
                        <strong><?= e($namaPembimbing) ?></strong>
                        <small>Pembimbing industri</small>
                    </span>

                </div>
            </div>

        </header>

        <div class="content detail-assessment-content">

            <!-- PAGE HEADING -->
            <div class="detail-page-heading">

                <div>

                    <a href="penilaian_industri.php" class="back-link">
                        ← Kembali ke Penilaian Industri
                    </a>

                    <h1>Detail Penilaian Mahasiswa</h1>

                    <p>
                        Informasi lengkap nilai dan riwayat penilaian PKL.
                    </p>

                </div>

            </div>

            <?php if ($pesan): ?>
                <div class="detail-alert success-alert">
                    <?= e($pesan) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="detail-alert error-alert">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <!-- IDENTITAS MAHASISWA -->
            <section class="detail-card">

                <div class="detail-card-heading">

                    <div>
                        <h2>Identitas mahasiswa</h2>
                        <p>Informasi mahasiswa peserta PKL.</p>
                    </div>

                </div>

                <div class="student-detail-grid">

                    <div>
                        <span>Nama mahasiswa</span>
                        <strong><?= e($mahasiswa["nama"]) ?></strong>
                    </div>

                    <div>
                        <span>NIM</span>
                        <strong><?= e($mahasiswa["nim"]) ?></strong>
                    </div>

                    <div>
                        <span>Program studi</span>
                        <strong><?= e($mahasiswa["prodi"]) ?></strong>
                    </div>

                    <div>
                        <span>Angkatan</span>
                        <strong><?= e($mahasiswa["angkatan"]) ?></strong>
                    </div>

                    <div>
                        <span>Divisi penempatan</span>
                        <strong><?= e($mahasiswa["divisi"]) ?></strong>
                    </div>

                    <div>
                        <span>Perusahaan</span>
                        <strong><?= e($namaPerusahaan) ?></strong>
                    </div>

                </div>

            </section>

            <!-- RINCIAN NILAI -->
            <section class="detail-card">

                <div class="detail-card-heading">

                    <div>
                        <h2>Rincian nilai</h2>
                        <p>Rekap nilai dari seluruh komponen penilaian.</p>
                    </div>

                    <span class="grade-badge">
                        Grade <?= e($grade) ?>
                    </span>

                </div>

                <div class="score-detail-grid">

                    <div class="score-detail-item">
                        <span>Nilai instansi</span>
                        <strong><?= e($nilaiInstansi) ?></strong>
                    </div>

                    <div class="score-detail-item">
                        <span>Nilai dosen pembimbing</span>
                        <strong><?= e($mahasiswa["nilai_dospem"]) ?></strong>
                    </div>

                    <div class="score-detail-item">
                        <span>Nilai ujian seminar</span>
                        <strong><?= e($mahasiswa["nilai_seminar"]) ?></strong>
                    </div>

                    <div class="score-detail-item final-score">
                        <span>Nilai akhir</span>
                        <strong><?= e($nilaiAkhir) ?></strong>
                    </div>

                </div>

            </section>

            <!-- INFORMASI AKTIVITAS -->
            <section class="detail-card">

                <div class="detail-card-heading">
                    <div>
                        <h2>Aktivitas mahasiswa</h2>
                        <p>Informasi aktivitas terakhir dalam logbook.</p>
                    </div>
                </div>

                <div class="student-detail-grid">

                    <div>
                        <span>Tanggal aktivitas</span>
                        <strong><?= e($mahasiswa["tanggal"]) ?></strong>
                    </div>

                    <div>
                        <span>Aktivitas terakhir</span>
                        <strong><?= e($mahasiswa["kegiatan"]) ?></strong>
                    </div>

                    <div>
                        <span>Lokasi PKL</span>
                        <strong><?= e($mahasiswa["lokasi"]) ?></strong>
                    </div>

                </div>

            </section>

            <!-- FORM NILAI -->
            <section class="detail-card">

                <div class="detail-card-heading">

                    <div>
                        <h2>Input / Perbarui penilaian industri</h2>
                        <p>
                            Masukkan nilai yang diberikan oleh pihak industri.
                        </p>
                    </div>

                </div>

                <form method="POST" class="assessment-form">

                    <label for="nilai_instansi">
                        Nilai instansi (0–100)
                    </label>

                    <input
                        type="number"
                        name="nilai_instansi"
                        id="nilai_instansi"
                        min="0"
                        max="100"
                        step="0.01"
                        value="<?= e($nilaiInstansi) ?>"
                        placeholder="Masukkan nilai instansi"
                        required
                    >

                    <label for="catatan">
                        Catatan evaluasi
                    </label>

                    <textarea
                        name="catatan"
                        id="catatan"
                        rows="4"
                        placeholder="Tuliskan catatan atau evaluasi mahasiswa..."
                    ></textarea>

                    <button type="submit" class="save-assessment-button">
                        Simpan Penilaian
                    </button>

                </form>

            </section>

            <!-- RIWAYAT -->
            <section class="detail-card">

                <div class="detail-card-heading">

                    <div>
                        <h2>Riwayat penilaian</h2>
                        <p>
                            Catatan setiap penyimpanan dan pembaruan nilai.
                        </p>
                    </div>

                    <span class="history-count">
                        <?= count($riwayatPenilaian) ?> aktivitas
                    </span>

                </div>

                <?php if (empty($riwayatPenilaian)): ?>

                    <div class="history-empty">
                        <strong>Belum ada riwayat penilaian.</strong>
                        <p>
                            Riwayat akan muncul setelah penilaian disimpan.
                        </p>
                    </div>

                <?php else: ?>

                    <div class="history-list">

                        <?php foreach ($riwayatPenilaian as $r): ?>

                            <article class="history-item">

                                <div class="history-marker"></div>

                                <div class="history-content">

                                    <div class="history-top">

                                        <strong>
                                            <?= e($r["aksi"]) ?>
                                        </strong>

                                        <time>
                                            <?= e($r["tanggal"]) ?>
                                        </time>

                                    </div>

                                    <p>
                                        Penilai:
                                        <?= e($namaPembimbing) ?>
                                    </p>

                                    <div class="history-scores">

                                        <span>
                                            Instansi:
                                            <strong>
                                                <?= e($r["nilai"]) ?>
                                            </strong>
                                        </span>

                                    </div>

                                    <div class="history-note">

                                        <strong>Catatan evaluasi</strong>

                                        <p>
                                            <?= nl2br(e($r["catatan"])) ?>
                                        </p>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

            <footer class="page-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>

    </main>

</div>

</body>
</html>
