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

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$pesanSukses = "";
$pesanError  = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $postId   = (int)($_POST["logbook_id"] ?? 0);
    $aksi     = $_POST["aksi"] ?? "";
    $feedback = trim($_POST["feedback"] ?? "");

    if ($postId <= 0 || $perusahaanId <= 0) {
        $pesanError = "Data logbook tidak valid.";
    } elseif ($aksi === "revisi" && $feedback === "") {
        $pesanError = "Tuliskan masukan atau alasan revisi terlebih dahulu.";
    } else {
        $statusBaru = ($aksi === "setujui") ? "disetujui" : "revisi";
        $stmt = mysqli_prepare($conn, "
            UPDATE logbook_harian lh
            JOIN pengajuan_pkl p ON p.pengajuan_id = lh.pengajuan_id
            SET lh.status_verifikasi = ?, lh.catatan_industri = ?
            WHERE lh.logbook_harian_id = ? AND p.perusahaan_id = ?
        ");
        mysqli_stmt_bind_param($stmt, "ssii", $statusBaru, $feedback, $postId, $perusahaanId);
        if (mysqli_stmt_execute($stmt)) {
            $pesanSukses = $statusBaru === "disetujui"
                ? "Logbook berhasil disetujui dan disimpan ke database."
                : "Catatan revisi berhasil dikirim dan disimpan ke database.";
            $id = $postId;
        } else {
            $pesanError = "Gagal memperbarui status logbook.";
        }
    }
}

$logbook = null;
if ($id > 0 && $perusahaanId > 0) {
    $q = mysqli_query($conn, "
        SELECT
            lh.*,
            p.nama_lengkap,
            p.nim,
            p.prodi,
            p.divisi_penempatan,
            p.lokasi_penempatan
        FROM logbook_harian lh
        JOIN pengajuan_pkl p ON p.pengajuan_id = lh.pengajuan_id
        WHERE lh.logbook_harian_id = $id AND p.perusahaan_id = $perusahaanId
        LIMIT 1
    ");
    if ($q) {
        $logbook = mysqli_fetch_assoc($q);
    }
}

if (!$logbook && $perusahaanId > 0) {
    $qFallback = mysqli_query($conn, "
        SELECT
            lh.*,
            p.nama_lengkap,
            p.nim,
            p.prodi,
            p.divisi_penempatan,
            p.lokasi_penempatan
        FROM logbook_harian lh
        JOIN pengajuan_pkl p ON p.pengajuan_id = lh.pengajuan_id
        WHERE p.perusahaan_id = $perusahaanId
        ORDER BY lh.logbook_harian_id ASC
        LIMIT 1
    ");
    if ($qFallback) {
        $logbook = mysqli_fetch_assoc($qFallback);
    }
}

if (!$logbook) {
    die("Data logbook tidak ditemukan.");
}

$statusDb = $logbook["status_verifikasi"] ?? "pending";
if ($statusDb === "disetujui") {
    $statusLabel = "Disetujui";
    $statusClass = "approved";
} elseif ($statusDb === "revisi") {
    $statusLabel = "Perlu revisi";
    $statusClass = "revision";
} else {
    $statusLabel = "Menunggu verifikasi";
    $statusClass = "waiting";
}

$parts = preg_split('/\s+/', trim($logbook["nama_lengkap"] ?? ""));
$mhsInisial = strtoupper(
    substr($parts[0] ?? "M", 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : "")
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeriksaan Logbook | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="industri.css">
    <link rel="stylesheet" href="logbook.css">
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

            <a class="menu-link active" href="verifikasi_logbook.php">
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

        <a class="help-link" href="pusat_bantuan.phpS">
            <span>◷</span> Pusat bantuan <span class="help-arrow">›</span>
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

    <!-- MAIN -->
    <main class="main-area">

        <header class="topbar">
            <div class="breadcrumb">
                <span>SIMPKL</span><b>›</b>
                <a href="verifikasi_logbook.php">Verifikasi Logbook</a>
                <b>›</b><strong>Pemeriksaan</strong>
            </div>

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

        <div class="content detail-content">

            <div class="detail-page-heading">
                <div>
                    <h1>Pemeriksaan logbook</h1>
                    <p>Tinjau rincian kegiatan dan berikan keputusan verifikasi.</p>
                </div>

                <a href="verifikasi_logbook.php" class="back-button">
                    <span>←</span> Kembali ke daftar
                </a>
            </div>

            <?php if ($pesanSukses !== ""): ?>
                <div class="result-box" style="background:#e9f7ef;margin-bottom:14px;">
                    <strong>Berhasil</strong>
                    <p><?= e($pesanSukses) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($pesanError !== ""): ?>
                <div class="result-box issue-box" style="background:#fff0ed;margin-bottom:14px;">
                    <strong>Perhatian</strong>
                    <p><?= e($pesanError) ?></p>
                </div>
            <?php endif; ?>

            <section class="detail-student-banner">
                <div class="detail-student-info">
                    <span class="avatar avatar-blue"><?= e($mhsInisial) ?></span>
                    <div>
                        <strong><?= e($logbook["nama_lengkap"]) ?></strong>
                        <small><?= e($logbook["nim"]) ?></small>
                    </div>
                </div>

                <div class="detail-program">
                    <small>PROGRAM STUDI</small>
                    <strong><?= e($logbook["prodi"] ?: "D4 Teknik Informatika") ?></strong>
                </div>

                <div class="detail-date">
                    <small>TANGGAL KEGIATAN</small>
                    <strong><?= e($logbook["tanggal"]) ?></strong>
                </div>

                <span class="log-status <?= e($statusClass) ?>">
                    <?= e($statusLabel) ?>
                </span>
            </section>

            <div class="detail-layout">

                <div class="detail-main-column">
                    <section class="detail-card activity-card">
                        <div class="detail-card-heading">
                            <div>
                                <h2><?= e($logbook["kegiatan_harian"]) ?></h2>
                                <p>Catatan harian · <?= e($logbook["tanggal"]) ?></p>
                            </div>
                        </div>

                        <div class="activity-meta">
                            <span>⌖ <?= e($logbook["lokasi_penempatan"] ?: $namaPerusahaan) ?></span>
                            <span>◈ <?= e($logbook["divisi_penempatan"] ?: "Penempatan PKL") ?></span>
                        </div>

                        <div class="result-box" style="margin-top:14px;">
                            <strong>Uraian kegiatan</strong>
                            <p><?= nl2br(e($logbook["kegiatan_harian"])) ?></p>
                        </div>

                        <div class="result-box issue-box">
                            <strong>Catatan pembimbing industri saat ini</strong>
                            <p><?= e($logbook["catatan_industri"] ?: "Belum ada catatan pembimbing.") ?></p>
                        </div>
                    </section>

                    <section class="detail-card evidence-card">
                        <div class="detail-card-heading">
                            <div>
                                <h2>Bukti kegiatan</h2>
                                <p>Lampiran berkas dari mahasiswa</p>
                            </div>
                        </div>

                        <?php if (!empty($logbook["file_lampiran"])): ?>
                            <div class="file-row">
                                <span>▤</span>
                                <span>
                                    <strong><?= e($logbook["file_lampiran"]) ?></strong>
                                    <small>Lampiran logbook</small>
                                </span>
                                <a href="../uploads/<?= rawurlencode($logbook["file_lampiran"]) ?>" target="_blank">Buka</a>
                            </div>
                        <?php else: ?>
                            <p style="margin-top:10px;color:#8c9aaa;font-size:10px;">Tidak ada file lampiran pada catatan ini.</p>
                        <?php endif; ?>
                    </section>
                </div>

                <aside class="detail-side-column">
                    <section class="detail-card decision-card">
                        <h2>Keputusan pembimbing</h2>
                        <p>Simpan keputusan pemeriksaan logbook ini ke database.</p>

                        <form method="post" action="" id="decisionForm">
                            <input type="hidden" name="logbook_id" value="<?= (int)$logbook["logbook_harian_id"] ?>">
                            <input type="hidden" name="aksi" id="aksiInput" value="setujui">

                            <label class="feedback-label" for="feedback">
                                Masukan pembimbing industri
                            </label>

                            <textarea
                                id="feedback"
                                name="feedback"
                                placeholder="Tuliskan catatan, apresiasi, atau alasan revisi..."
                            ><?= e($logbook["catatan_industri"] ?? "") ?></textarea>

                            <label class="confirm-check">
                                <input type="checkbox" id="confirmRead">
                                <span>Saya telah memeriksa uraian aktivitas dan bukti kegiatan.</span>
                            </label>

                            <button type="submit" class="approve-button" id="approveButton">
                                ✓ Setujui logbook
                            </button>

                            <button type="submit" class="revision-button" id="revisionButton">
                                ↶ Minta revisi
                            </button>

                            <p class="decision-note">
                                Dicatat atas nama <?= e($namaPembimbing) ?> (<?= e($namaPerusahaan) ?>).
                            </p>
                        </form>
                    </section>
                </aside>

            </div>

            <footer class="page-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>
    </main>
</div>

<script>
const confirmRead = document.getElementById("confirmRead");
const feedback = document.getElementById("feedback");
const aksiInput = document.getElementById("aksiInput");

document.getElementById("approveButton").addEventListener("click", function (e) {
    aksiInput.value = "setujui";
    if (!confirmRead.checked) {
        e.preventDefault();
        alert("Centang konfirmasi pemeriksaan terlebih dahulu.");
    }
});

document.getElementById("revisionButton").addEventListener("click", function (e) {
    aksiInput.value = "revisi";
    if (!feedback.value.trim()) {
        e.preventDefault();
        alert("Tuliskan masukan atau alasan revisi terlebih dahulu.");
        feedback.focus();
    }
});
</script>

</body>
</html>