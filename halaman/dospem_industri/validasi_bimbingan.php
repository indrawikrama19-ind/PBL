<?php
session_start();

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

// Deteksi nama kolom primary key di logbook_bimbingan secara otomatis
$pkCol = "logbook_bimbingan_id";
$qCols = mysqli_query($conn, "SHOW COLUMNS FROM logbook_bimbingan");
if ($qCols && ($firstCol = mysqli_fetch_assoc($qCols))) {
    $pkCol = $firstCol["Field"];
}

$pesanSukses = "";
$pesanError  = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $bimbinganId = (int)($_POST["bimbingan_id"] ?? 0);
    $aksi        = $_POST["aksi"] ?? "";
    $catatan     = trim($_POST["catatan_validasi"] ?? "");

    if ($bimbinganId <= 0 || $perusahaanId <= 0) {
        $pesanError = "Data bimbingan tidak valid.";
    } elseif ($aksi === "tolak" && $catatan === "") {
        $pesanError = "Tuliskan alasan penolakan terlebih dahulu.";
    } else {
        $statusBaru = ($aksi === "validasi") ? "Tervalidasi" : "Ditolak";
        $stmt = mysqli_prepare($conn, "
            UPDATE logbook_bimbingan lb
            JOIN pengajuan_pkl p ON p.pengajuan_id = lb.pengajuan_id
            SET lb.status_validasi = ?, lb.catatan_validasi = ?
            WHERE lb.`$pkCol` = ? AND p.perusahaan_id = ?
        ");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssii", $statusBaru, $catatan, $bimbinganId, $perusahaanId);
            if (mysqli_stmt_execute($stmt)) {
                $pesanSukses = $statusBaru === "Tervalidasi"
                    ? "Pertemuan bimbingan berhasil divalidasi."
                    : "Pertemuan bimbingan ditolak dan catatan tersimpan.";
            } else {
                $pesanError = "Gagal memperbarui status bimbingan.";
            }
        }
    }
}

$pertemuan = [];
$mahasiswaInfo = [
    "nama_lengkap" => "Mahasiswa Binaan",
    "nim"          => "-",
    "divisi"       => "Penempatan PKL",
    "lokasi"       => $namaPerusahaan,
    "inisial"      => "MB"
];

if ($perusahaanId > 0) {
    $qMhs = mysqli_query($conn, "
        SELECT pengajuan_id, nama_lengkap, nim, divisi_penempatan, lokasi_penempatan
        FROM pengajuan_pkl
        WHERE perusahaan_id = $perusahaanId
        ORDER BY pengajuan_id ASC
        LIMIT 1
    ");
    if ($qMhs && ($m = mysqli_fetch_assoc($qMhs))) {
        $partsMhs = preg_split('/\s+/', trim($m["nama_lengkap"] ?? ""));
        $mhsInisial = strtoupper(
            substr($partsMhs[0] ?? "M", 0, 1) . (isset($partsMhs[1]) ? substr($partsMhs[1], 0, 1) : "")
        );
        $mahasiswaInfo = [
            "nama_lengkap" => $m["nama_lengkap"],
            "nim"          => $m["nim"],
            "divisi"       => $m["divisi_penempatan"] ?: "Penempatan PKL",
            "lokasi"       => $m["lokasi_penempatan"] ?: $namaPerusahaan,
            "inisial"      => $mhsInisial
        ];

        $qBim = mysqli_query($conn, "
            SELECT *
            FROM logbook_bimbingan
            WHERE pengajuan_id = " . (int)$m["pengajuan_id"] . "
            ORDER BY `$pkCol` ASC
        ");
        if ($qBim) {
            $noUrut = 1;
            while ($row = mysqli_fetch_assoc($qBim)) {
                $idRow = (int)($row[$pkCol] ?? $noUrut);
                $topik = $row["topik_bimbingan"] ?? $row["materi_bimbingan"] ?? $row["judul"] ?? ("Pertemuan bimbingan #" . $noUrut);
                $catatanMhs = $row["catatan_bimbingan"] ?? $row["catatan_mahasiswa"] ?? $row["deskripsi"] ?? "Catatan bimbingan mahasiswa.";
                $pertemuan[] = [
                    "id"        => $idRow,
                    "tanggal"   => $row["tanggal"] ?? "-",
                    "judul"     => $topik,
                    "deskripsi" => $catatanMhs,
                    "metode"    => $row["metode"] ?? "Luring",
                    "durasi"    => $row["durasi"] ?? "60 menit",
                    "status"    => $row["status_validasi"] ?? "Menunggu",
                    "waktu"     => $row["waktu"] ?? "09.00–10.00 WIB",
                    "catatan"   => $row["catatan_validasi"] ?? "Menunggu pemeriksaan pembimbing industri."
                ];
                $noUrut++;
            }
        }
    }
}

$selectedId = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$selectedMeeting = null;

foreach ($pertemuan as $meeting) {
    if ($meeting["id"] === $selectedId) {
        $selectedMeeting = $meeting;
        break;
    }
}

if (!$selectedMeeting && !empty($pertemuan)) {
    $selectedMeeting = $pertemuan[count($pertemuan) - 1];
}

$totalPertemuan   = count($pertemuan);
$totalTervalidasi = count(array_filter($pertemuan, fn($item) => $item["status"] === "Tervalidasi"));
$totalMenunggu    = count(array_filter($pertemuan, fn($item) => $item["status"] === "Menunggu"));
$kuotaMinimal     = 10;
$sisaKurang       = max(0, $kuotaMinimal - $totalTervalidasi);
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

            <a class="menu-link active" href="validasi_bimbingan.php">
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
            <a href="panduan_bimbingan.php">Buka panduan →</a>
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
                <div class="user-menu">
                    <span class="avatar avatar-dark"><?= e($inisial) ?></span>
                    <span class="user-copy">
                        <strong><?= e($namaPembimbing) ?></strong>
                        <small>Pembimbing industri</small>
                    </span>
                </div>
            </div>
        </header>

        <div class="content validation-content">

            <section class="validation-heading">
                <div>
                    <h1>Rekap bimbingan <?= e($mahasiswaInfo["nama_lengkap"]) ?></h1>
                    <p>Tinjau riwayat dan validasi pertemuan bersama pembimbing industri.</p>
                </div>

                <a href="dashboard_dospem_industri.php" class="back-summary">
                    <span>←</span> Kembali ke rekap
                </a>
            </section>

            <?php if ($pesanSukses !== ""): ?>
                <div class="validation-notice" style="background:#e9f7ef;border-color:#b8e2c8;">
                    <span class="notice-icon" style="color:#398b63;">✓</span>
                    <div>
                        <strong style="color:#2b6f4e;">Berhasil</strong>
                        <p style="color:#367a59;"><?= e($pesanSukses) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($pesanError !== ""): ?>
                <div class="validation-notice" style="background:#fff0ed;border-color:#f2c7bf;">
                    <span class="notice-icon" style="color:#b85a4d;">!</span>
                    <div>
                        <strong style="color:#9e473b;">Perhatian</strong>
                        <p style="color:#a65549;"><?= e($pesanError) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <section class="student-summary-card">
                <div class="summary-student">
                    <span class="avatar avatar-blue"><?= e($mahasiswaInfo["inisial"]) ?></span>
                    <div>
                        <strong><?= e($mahasiswaInfo["nama_lengkap"]) ?></strong>
                        <small><?= e($mahasiswaInfo["nim"]) ?></small>
                    </div>
                </div>

                <div class="summary-placement">
                    <small>PENEMPATAN PKL</small>
                    <strong><?= e($mahasiswaInfo["divisi"]) ?> · <?= e($mahasiswaInfo["lokasi"]) ?></strong>
                    <span><?= e($namaPerusahaan) ?></span>
                </div>

                <div class="summary-count">
                    <small>BIMBINGAN INDUSTRI</small>
                    <strong><?= $totalTervalidasi ?> / <?= $kuotaMinimal ?> kali</strong>
                    <span><?= $totalMenunggu ?> pertemuan menunggu validasi</span>
                </div>
            </section>

            <section class="validation-notice">
                <span class="notice-icon">ⓘ</span>
                <div>
                    <strong>
                        <?= $sisaKurang > 0 ? "Masih kurang $sisaKurang pertemuan tervalidasi" : "Kuota bimbingan minimal terpenuhi" ?>
                    </strong>
                    <p>
                        Tercatat <?= $totalPertemuan ?> pertemuan. Saat ini <?= $totalTervalidasi ?> pertemuan sudah
                        divalidasi dan <?= $totalMenunggu ?> masih menunggu. Kuota terpenuhi setelah minimal
                        <?= $kuotaMinimal ?> pertemuan industri tervalidasi.
                    </p>
                </div>
            </section>

            <div class="validation-layout">

                <section class="validation-history-card">
                    <div class="history-heading">
                        <div>
                            <h2>Riwayat bimbingan industri</h2>
                            <p><?= $totalPertemuan ?> pertemuan bersama <?= e($namaPembimbing) ?></p>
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
                            <?php if (empty($pertemuan)): ?>
                                <tr>
                                    <td colspan="5">Belum ada data pertemuan bimbingan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pertemuan as $meeting): ?>
                                    <tr class="<?= ($selectedMeeting && $meeting["id"] === $selectedMeeting["id"]) ? "selected-meeting" : "" ?>">
                                        <td><?= e($meeting["tanggal"]) ?></td>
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
                                                href="validasi_bimbingan.php?id=<?= (int)$meeting["id"] ?>"
                                                title="Lihat detail pertemuan"
                                            >›</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="history-footnote">
                        Menampilkan <?= $totalPertemuan ?> pertemuan bimbingan
                    </div>
                </section>

                <aside class="validation-side">
                    <?php if ($selectedMeeting): ?>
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
                            <strong>Catatan validasi tersimpan</strong>
                            <p><?= e($selectedMeeting["catatan"]) ?></p>
                        </div>

                        <form method="post" action="validasi_bimbingan.php?id=<?= (int)$selectedMeeting["id"] ?>" id="validationForm">
                            <input type="hidden" name="bimbingan_id" value="<?= (int)$selectedMeeting["id"] ?>">
                            <input type="hidden" name="aksi" id="aksiInput" value="validasi">

                            <label for="validationNote" class="validation-label">
                                Catatan validasi pembimbing *
                            </label>

                            <textarea
                                id="validationNote"
                                name="catatan_validasi"
                                placeholder="Tuliskan catatan validasi atau alasan penolakan..."
                            ><?= e($selectedMeeting["catatan"]) ?></textarea>

                            <label class="validation-confirm">
                                <input type="checkbox" id="confirmMeeting">
                                <span>Saya mengonfirmasi pertemuan industri ini benar telah dilakukan.</span>
                            </label>

                            <button type="submit" class="validate-button" id="validateButton">
                                ✓ Validasi pertemuan
                            </button>

                            <button type="submit" class="reject-button" id="rejectButton">
                                × Tolak pertemuan
                            </button>

                            <p class="validation-disclaimer">
                                Catatan wajib diisi jika terdapat penolakan. Perubahan langsung tersimpan ke database.
                            </p>
                        </form>
                    </section>
                    <?php endif; ?>

                    <section class="validation-info-card">
                        <span>ⓘ</span>
                        <div>
                            <strong>Informasi validasi</strong>
                            <p>
                                Validasi pertemuan digunakan untuk memastikan kegiatan bimbingan industri
                                benar-benar terlaksana dan dihitung dalam rekap mahasiswa.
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
const aksiInput = document.getElementById("aksiInput");
const validateButton = document.getElementById("validateButton");
const rejectButton = document.getElementById("rejectButton");

if (validateButton) {
    validateButton.addEventListener("click", function (e) {
        aksiInput.value = "validasi";
        if (!confirmMeeting.checked) {
            e.preventDefault();
            alert("Centang konfirmasi bahwa pertemuan benar-benar telah dilakukan.");
        }
    });
}

if (rejectButton) {
    rejectButton.addEventListener("click", function (e) {
        aksiInput.value = "tolak";
        if (!validationNote.value.trim()) {
            e.preventDefault();
            alert("Tuliskan alasan penolakan terlebih dahulu.");
            validationNote.focus();
        }
    });
}
</script>

</body>
</html>