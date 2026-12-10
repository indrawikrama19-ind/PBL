<?php
session_start();
/** @var mysqli|false $conn */
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_sistem_pkl";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "dospem_industri") {
    header("Location: ../login.php");
    exit;
}

$sessionUser    = $_SESSION["user"];
$perusahaanId   = (int)($sessionUser["perusahaan_id"] ?? 0);
$namaPembimbing = $sessionUser["nama"] ?? "Pembimbing Industri";
$namaPerusahaan = $sessionUser["nama_perusahaan"] ?? "Perusahaan Mitra";
$inisial        = $sessionUser["inisial"] ?? "PI";

$mahasiswaBinaan = [];
if ($perusahaanId > 0) {
    $qMhs = mysqli_query($conn, "
        SELECT
            p.pengajuan_id,
            p.nim,
            p.nama_lengkap,
            p.prodi,
            p.divisi_penempatan,
            p.lokasi_penempatan,
            n.nilai_instansi,
            n.grade,
            (SELECT COUNT(*) FROM logbook_harian lh WHERE lh.pengajuan_id = p.pengajuan_id AND lh.status_verifikasi = 'pending') AS logbook_pending,
            (SELECT COUNT(*) FROM logbook_bimbingan lb WHERE lb.pengajuan_id = p.pengajuan_id AND lb.status_validasi = 'Menunggu') AS bimbingan_menunggu,
            (SELECT COUNT(*) FROM logbook_bimbingan lb WHERE lb.pengajuan_id = p.pengajuan_id AND lb.status_validasi = 'Tervalidasi') AS bimbingan_valid
        FROM pengajuan_pkl p
        LEFT JOIN penilaian_pkl n ON n.pengajuan_id = p.pengajuan_id
        WHERE p.perusahaan_id = $perusahaanId
        ORDER BY p.pengajuan_id ASC
    ");
    if ($qMhs) {
        while ($row = mysqli_fetch_assoc($qMhs)) {
            $mahasiswaBinaan[] = $row;
        }
    }
}

$totalMahasiswa         = count($mahasiswaBinaan);
$totalLogbookPending    = 0;
$totalBimbinganMenunggu = 0;
$totalDinilai           = 0;

foreach ($mahasiswaBinaan as $m) {
    $totalLogbookPending    += (int)$m["logbook_pending"];
    $totalBimbinganMenunggu += (int)$m["bimbingan_menunggu"];
    if ($m["nilai_instansi"] !== null && $m["nilai_instansi"] !== "") {
        $totalDinilai++;
    }
}

$totalSertifikatTerbit = 0;
if ($perusahaanId > 0) {
    $qCert = mysqli_query($conn, "
        SELECT COUNT(*) AS jml
        FROM sertifikat_pkl s
        JOIN pengajuan_pkl p ON p.pengajuan_id = s.pengajuan_id
        WHERE p.perusahaan_id = $perusahaanId AND s.status_sertifikat = 'issued'
    ");
    if ($qCert && ($c = mysqli_fetch_assoc($qCert))) {
        $totalSertifikatTerbit = (int)$c["jml"];
    }
}

$statistik = [
    [
        "label"   => "Mahasiswa binaan",
        "nilai"   => (string)$totalMahasiswa,
        "catatan" => "Terdaftar di " . $namaPerusahaan,
        "ikon"    => "♙"
    ],
    [
        "label"   => "Logbook menunggu",
        "nilai"   => (string)$totalLogbookPending,
        "catatan" => "Perlu diverifikasi",
        "ikon"    => "▤"
    ],
    [
        "label"   => "Bimbingan menunggu",
        "nilai"   => (string)$totalBimbinganMenunggu,
        "catatan" => "Perlu divalidasi",
        "ikon"    => "▢"
    ],
    [
        "label"   => "Sertifikat terbit",
        "nilai"   => $totalSertifikatTerbit . " / " . $totalMahasiswa,
        "catatan" => "Dinilai: " . $totalDinilai . " mahasiswa",
        "ikon"    => "♧"
    ]
];

$prioritas = [
    [
        "ikon"      => "▤",
        "judul"     => $totalLogbookPending . " logbook perlu diperiksa",
        "deskripsi" => "Catatan harian mahasiswa menunggu verifikasi.",
        "aksi"      => "Periksa logbook",
        "url"       => "verifikasi_logbook.php"
    ],
    [
        "ikon"      => "▢",
        "judul"     => $totalBimbinganMenunggu . " bimbingan menunggu",
        "deskripsi" => "Validasi agar rekap bimbingan diperbarui.",
        "aksi"      => "Tinjau bimbingan",
        "url"       => "validasi_bimbingan.php"
    ],
    [
        "ikon"      => "ⓘ",
        "judul"     => "Pemantauan lapangan",
        "deskripsi" => "Periksa progres, kehadiran, dan kendala mahasiswa.",
        "aksi"      => "Tindak lanjuti",
        "url"       => "pengawasan_lapangan.php"
    ]
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Industri | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="industri.css">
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
            <a class="menu-link active" href="dashboard_dospem_industri.php">
                <span class="menu-icon">📊</span>
                <span>Ringkasan</span>
            </a>

            <a class="menu-link" href="verifikasi_logbook.php">
                <span class="menu-icon">✅</span>
                <span>Verifikasi Logbook</span>
            </a>

            <a class="menu-link" href="penilaian_industri.php">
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
            <div class="avatar avatar-dark"><?= e($inisial) ?></div>
            <div class="profile-copy">
                <strong><?= e($namaPembimbing) ?></strong>
                <span>Pembimbing industri</span>
                <small><?= e($namaPerusahaan) ?></small>
            </div>
        <a href="../logout.php" class=".logout-button" title="Logout">
            <span>Logout</span>
        </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-area">

        <header class="topbar">
            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Ringkasan</strong>
            </div>

            <label class="search-box">
                <span>⌕</span>
                <input type="search" placeholder="Cari mahasiswa, mitra, atau kegiatan...">
                <kbd>/</kbd>
            </label>

            <div class="top-actions">
                <button class="notification" type="button">♧<i></i></button>
                <div class="user-menu">
                    <span class="avatar avatar-dark"><?= e($inisial) ?></span>
                    <span class="user-copy">
                        <strong><?= e($namaPembimbing) ?></strong>
                        <small>Pembimbing industri</small>
                    </span>
                </div>
            </div>
        </header>

        <div class="content">

            <section class="welcome-banner">
                <div>
                    <h1>Selamat datang, <?= e($namaPembimbing) ?>!</h1>
                    <p>Berikut ringkasan pendampingan PKL di <?= e($namaPerusahaan) ?>.</p>
                </div>

                <a class="button button-white" href="pengawasan_lapangan.php">
                    <span>↗</span>
                    Lihat pengawasan
                </a>
            </section>

            <section class="stats-grid">
                <?php foreach ($statistik as $item): ?>
                    <article class="stat-card">
                        <div class="stat-top">
                            <span><?= e($item["label"]) ?></span>
                            <span class="stat-icon"><?= e($item["ikon"]) ?></span>
                        </div>
                        <strong class="stat-number"><?= e($item["nilai"]) ?></strong>
                        <span class="stat-note"><?= e($item["catatan"]) ?></span>
                    </article>
                <?php endforeach; ?>
            </section>

            <section class="panel priority-panel">
                <div class="section-heading">
                    <div>
                        <h2>Prioritas tindakan</h2>
                        <p>Selesaikan pemeriksaan yang membutuhkan perhatian Anda.</p>
                    </div>
                    <span class="priority-count">3 prioritas</span>
                </div>

                <div class="priority-grid">
                    <?php foreach ($prioritas as $item): ?>
                        <article class="priority-item">
                            <span class="priority-icon"><?= e($item["ikon"]) ?></span>
                            <h3><?= e($item["judul"]) ?></h3>
                            <p><?= e($item["deskripsi"]) ?></p>
                            <a href="<?= e($item["url"]) ?>">
                                <?= e($item["aksi"]) ?>
                                <span>→</span>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="panel students-panel">
                <div class="section-heading students-heading">
                    <div>
                        <h2>Mahasiswa PKL binaan</h2>
                        <p>Mahasiswa yang ditempatkan di <?= e($namaPerusahaan) ?>.</p>
                    </div>
                    <a class="text-link" href="pengawasan_lapangan.php">
                        Lihat pengawasan <span>→</span>
                    </a>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Penempatan</th>
                                <th>Logbook pending</th>
                                <th>Bimbingan industri</th>
                                <th>Nilai instansi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (empty($mahasiswaBinaan)): ?>
                            <tr>
                                <td colspan="6">Belum ada mahasiswa binaan di perusahaan ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($mahasiswaBinaan as $m): ?>
                                <?php
                                $partsM = preg_split('/\s+/', trim($m["nama_lengkap"] ?? ""));
                                $mIni = strtoupper(substr($partsM[0] ?? "M", 0, 1) . (isset($partsM[1]) ? substr($partsM[1], 0, 1) : ""));
                                $bVal = (int)$m["bimbingan_valid"];
                                ?>
                                <tr>
                                    <td>
                                        <div class="student-cell">
                                            <span class="avatar avatar-blue"><?= e($mIni) ?></span>
                                            <span>
                                                <strong><?= e($m["nama_lengkap"]) ?></strong>
                                                <small><?= e($m["nim"]) ?> · <?= e($m["prodi"]) ?></small>
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        <strong class="placement"><?= e($m["divisi_penempatan"] ?: "Umum") ?></strong>
                                        <small class="sub-cell"><?= e($m["lokasi_penempatan"] ?: $namaPerusahaan) ?></small>
                                    </td>

                                    <td>
                                        <strong class="meeting-count"><?= (int)$m["logbook_pending"] ?> catatan</strong>
                                        <small class="sub-cell">Menunggu verifikasi</small>
                                    </td>

                                    <td>
                                        <strong class="meeting-count"><?= $bVal ?> / 10 kali</strong>
                                        <small class="sub-cell <?= $bVal >= 10 ? "green-text" : "amber-text" ?>">
                                            <?= $bVal >= 10 ? "Memenuhi" : "Belum memenuhi" ?>
                                        </small>
                                    </td>

                                    <td>
                                        <span class="status-pill <?= ($m["nilai_instansi"] !== null && $m["nilai_instansi"] !== "") ? "success" : "warning" ?>">
                                            <?= ($m["nilai_instansi"] !== null && $m["nilai_instansi"] !== "")
                                                ? e($m["nilai_instansi"]) . " (" . e($m["grade"]) . ")"
                                                : "Belum dinilai" ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a class="detail-link" href="penilaian_industri.php?pengajuan_id=<?= (int)$m["pengajuan_id"] ?>">
                                            Nilai →
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <span class="footer-check">✓</span>
                    <span>Data tersinkronisasi langsung dengan database SIMPKL.</span>
                    <a href="sertifikat_pkl.php">Lihat sertifikat <b>→</b></a>
                </div>
            </section>

            <footer class="page-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>
    </main>

</div>

</body>
</html>