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

$pesanSukses = "";
$pesanError  = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pengajuanId   = (int)($_POST["pengajuan_id"] ?? 0);
    $nilaiInstansi = is_numeric($_POST["nilai_instansi"] ?? "") ? (float)$_POST["nilai_instansi"] : null;

    if ($pengajuanId <= 0 || $nilaiInstansi === null || $nilaiInstansi < 0 || $nilaiInstansi > 100) {
        $pesanError = "Pilih mahasiswa dan masukkan nilai instansi antara 0 sampai 100.";
    } else {
        $grade = $nilaiInstansi >= 85 ? "A" : ($nilaiInstansi >= 75 ? "B" : ($nilaiInstansi >= 60 ? "C" : "D"));

        $cek = mysqli_query($conn, "SELECT nilai_id, nilai_dospem, nilai_ujian_seminar FROM penilaian_pkl WHERE pengajuan_id = $pengajuanId LIMIT 1");
        if ($cek && ($existing = mysqli_fetch_assoc($cek))) {
            $dospem   = (float)($existing["nilai_dospem"] ?? $nilaiInstansi);
            $seminar  = (float)($existing["nilai_ujian_seminar"] ?? $nilaiInstansi);
            $akhir    = round(($nilaiInstansi + $dospem + $seminar) / 3, 2);
            $nilaiId  = (int)$existing["nilai_id"];
            $stmt = mysqli_prepare($conn, "UPDATE penilaian_pkl SET nilai_instansi = ?, nilai_akhir = ?, grade = ? WHERE nilai_id = ?");
            mysqli_stmt_bind_param($stmt, "ddsi", $nilaiInstansi, $akhir, $grade, $nilaiId);
            mysqli_stmt_execute($stmt);
        } else {
            $akhir = round($nilaiInstansi, 2);
            $stmt = mysqli_prepare($conn, "INSERT INTO penilaian_pkl (pengajuan_id, nilai_instansi, nilai_akhir, grade) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "idds", $pengajuanId, $nilaiInstansi, $akhir, $grade);
            mysqli_stmt_execute($stmt);
        }
        $pesanSukses = "Nilai instansi berhasil disimpan ke database.";
    }
}

$daftarBinaan = [];
if ($perusahaanId > 0) {
    $qB = mysqli_query($conn, "
        SELECT p.pengajuan_id, p.nama_lengkap, p.nim, p.divisi_penempatan, n.nilai_instansi, n.grade
        FROM pengajuan_pkl p
        LEFT JOIN penilaian_pkl n ON n.pengajuan_id = p.pengajuan_id
        WHERE p.perusahaan_id = $perusahaanId
        ORDER BY p.pengajuan_id ASC
    ");
    if ($qB) {
        while ($b = mysqli_fetch_assoc($qB)) {
            $daftarBinaan[] = $b;
        }
    }
}

$mahasiswa = [];
if ($perusahaanId > 0) {
    $sql = "
        SELECT
            lh.logbook_harian_id,
            lh.tanggal,
            lh.kegiatan_harian,
            lh.status_verifikasi,
            p.pengajuan_id,
            p.nama_lengkap,
            p.nim,
            n.nilai_instansi
        FROM logbook_harian lh
        JOIN pengajuan_pkl p ON p.pengajuan_id = lh.pengajuan_id
        LEFT JOIN penilaian_pkl n ON n.pengajuan_id = p.pengajuan_id
        WHERE p.perusahaan_id = $perusahaanId
        ORDER BY lh.tanggal DESC, lh.logbook_harian_id DESC
    ";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $stDb = $row["status_verifikasi"] ?? "pending";
            if ($stDb === "disetujui") {
                $statusLabel = "Disetujui";
            } elseif ($stDb === "revisi") {
                $statusLabel = "Perlu revisi";
            } else {
                $statusLabel = "Menunggu";
            }

            $parts = preg_split('/\s+/', trim($row["nama_lengkap"] ?? ""));
            $mIni  = strtoupper(substr($parts[0] ?? "M", 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ""));

            $mahasiswa[] = [
                "pengajuan_id" => (int)$row["pengajuan_id"],
                "nama"         => $row["nama_lengkap"],
                "inisial"      => $mIni,
                "nim"          => $row["nim"],
                "tanggal"      => $row["tanggal"],
                "kegiatan"     => $row["kegiatan_harian"],
                "deskripsi"    => "Catatan logbook mahasiswa binaan",
                "status"       => $statusLabel,
                "nilai"        => ($row["nilai_instansi"] !== null && $row["nilai_instansi"] !== "") ? $row["nilai_instansi"] : "-"
            ];
        }
    }
}

$totalCatatan   = count($mahasiswa);
$sudahDinilai   = count(array_filter($daftarBinaan, fn($x) => $x["nilai_instansi"] !== null && $x["nilai_instansi"] !== ""));
$totalBinaan    = count($daftarBinaan);
$selectedPengajuan = isset($_GET["pengajuan_id"]) ? (int)$_GET["pengajuan_id"] : ($daftarBinaan[0]["pengajuan_id"] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian Industri | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="industri.css">
    <link rel="stylesheet" href="penilaian.css">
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

            <a class="menu-link active" href="penilaian_industri.php">
                <span class="menu-icon">▧</span>
                <span>Penilaian Industri</span>
            </a>

            <a class="menu-link" href="validasi_bimbingan.php">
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
            <div class="avatar avatar-dark"><?= e($inisial) ?></div>
            <div class="profile-copy">
                <strong><?= e($namaPembimbing) ?></strong>
                <span>Pembimbing industri</span>
                <small><?= e($namaPerusahaan) ?></small>
            </div>
            <a href="../logout.php" class="more-button" title="Keluar">⎋</a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-area">

        <header class="topbar">
            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Penilaian Industri</strong>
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

        <div class="content assessment-content">

            <section class="assessment-heading">
                <div>
                    <h1>Penilaian Industri</h1>
                    <p>Formulir penilaian dan rekap nilai performa mahasiswa selama pelaksanaan PKL.</p>
                </div>

                <span class="assessment-badge"><?= $sudahDinilai ?> / <?= $totalBinaan ?> dinilai</span>
            </section>

            <?php if ($pesanSukses !== ""): ?>
                <div class="assessment-card" style="background:#e9f7ef;">
                    <strong>Berhasil</strong>
                    <p><?= e($pesanSukses) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($pesanError !== ""): ?>
                <div class="assessment-card" style="background:#fff0ed;">
                    <strong>Perhatian</strong>
                    <p><?= e($pesanError) ?></p>
                </div>
            <?php endif; ?>

            <section class="assessment-card final-score-card">
                <div class="card-title-row">
                    <div>
                        <h2>Input nilai instansi</h2>
                        <p>Simpan nilai pembimbing industri ke tabel penilaian_pkl</p>
                    </div>
                    <strong class="score-progress"><?= $sudahDinilai ?> dari <?= $totalBinaan ?></strong>
                </div>

                <form method="post" action="" class="score-actions" style="flex-wrap:wrap;">
                    <select name="pengajuan_id" required style="height:31px;padding:0 8px;border:1px solid #e3eaf1;border-radius:5px;font-size:10px;">
                        <?php foreach ($daftarBinaan as $b): ?>
                            <option value="<?= (int)$b["pengajuan_id"] ?>" <?= $selectedPengajuan === (int)$b["pengajuan_id"] ? "selected" : "" ?>>
                                <?= e($b["nama_lengkap"]) ?> (<?= e($b["nim"]) ?>) — Nilai: <?= e($b["nilai_instansi"] ?? "-") ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        name="nilai_instansi"
                        placeholder="Nilai (0-100)"
                        required
                        style="height:31px;width:110px;padding:0 8px;border:1px solid #e3eaf1;border-radius:5px;font-size:10px;"
                    >

                    <button type="submit" class="input-score-button">
                        <span>✎</span> Simpan Nilai
                    </button>
                </form>
            </section>

            <section class="assessment-card assessor-card">
                <h2>Penilai industri</h2>
                <div class="assessor-information">
                    <strong><?= e($namaPembimbing) ?></strong>
                    <p>Pembimbing Industri</p>
                    <p><?= e($namaPerusahaan) ?></p>
                </div>
            </section>

            <section class="assessment-card student-assessment-card">
                <div class="table-heading">
                    <div>
                        <h2>Catatan nilai mahasiswa</h2>
                    </div>
                </div>

                <div class="assessment-filters">
                    <label class="assessment-search">
                        <span>⌕</span>
                        <input type="search" id="studentSearch" placeholder="Cari nama, NIM, atau kegiatan...">
                    </label>

                    <select id="statusFilter">
                        <option value="Semua">Semua status</option>
                        <option value="Menunggu">Menunggu</option>
                        <option value="Disetujui">Disetujui</option>
                        <option value="Perlu revisi">Perlu revisi</option>
                    </select>

                    <button type="button" class="apply-assessment-filter" id="resetFilter">
                        ☷ Terapkan
                    </button>
                </div>

                <div class="assessment-table-wrap">
                    <table class="assessment-table">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Tanggal catatan</th>
                                <th>Aktivitas harian</th>
                                <th>Status</th>
                                <th>Nilai instansi</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>

                        <tbody id="assessmentTableBody">
                        <?php if (empty($mahasiswa)): ?>
                            <tr>
                                <td colspan="6" class="empty-assessment">Belum ada data catatan mahasiswa.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($mahasiswa as $m): ?>
                                <tr class="assessment-row" data-status="<?= e($m["status"]) ?>">
                                    <td>
                                        <div class="assessment-student">
                                            <span class="avatar avatar-blue"><?= e($m["inisial"]) ?></span>
                                            <span>
                                                <strong><?= e($m["nama"]) ?></strong>
                                                <small><?= e($m["nim"]) ?></small>
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        <strong class="table-date"><?= e($m["tanggal"]) ?></strong>
                                        <small class="table-subtext">Logbook harian</small>
                                    </td>

                                    <td>
                                        <strong class="activity-name"><?= e($m["kegiatan"]) ?></strong>
                                        <small class="table-subtext"><?= e($m["deskripsi"]) ?></small>
                                    </td>

                                    <td>
                                        <span class="assessment-status <?= $m["status"] === "Disetujui" ? "status-approved" : ($m["status"] === "Perlu revisi" ? "status-revision" : "status-waiting") ?>">
                                            <?= e($m["status"]) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <strong class="table-score"><?= e($m["nilai"]) ?></strong>
                                    </td>

                                    <td>
                                        <a class="assessment-action" href="penilaian_industri.php?pengajuan_id=<?= (int)$m["pengajuan_id"] ?>">
                                            Input nilai <span>→</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>

                    <div id="emptyAssessment" class="empty-assessment" hidden>
                        Tidak ada catatan mahasiswa yang sesuai dengan pencarian.
                    </div>
                </div>

                <div class="assessment-table-footer">
                    <span id="tableCount">Menampilkan <?= $totalCatatan ?> catatan</span>
                </div>
            </section>

            <footer class="assessment-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>
    </main>
</div>

<script>
const searchInput = document.getElementById("studentSearch");
const statusFilter = document.getElementById("statusFilter");
const rows = document.querySelectorAll(".assessment-row");
const emptyMessage = document.getElementById("emptyAssessment");
const tableCount = document.getElementById("tableCount");

function filterAssessment() {
    const keyword = searchInput.value.toLowerCase().trim();
    const selectedStatus = statusFilter.value;
    let visibleCount = 0;

    rows.forEach(row => {
        const rowText = row.innerText.toLowerCase();
        const rowStatus = row.dataset.status;

        const matchesKeyword = rowText.includes(keyword);
        const matchesStatus = selectedStatus === "Semua" || rowStatus === selectedStatus;
        const visible = matchesKeyword && matchesStatus;

        row.hidden = !visible;
        if (visible) visibleCount++;
    });

    if (emptyMessage) emptyMessage.hidden = visibleCount !== 0;
    if (tableCount) tableCount.textContent = `Menampilkan ${visibleCount} dari ${rows.length} catatan`;
}

if (searchInput) searchInput.addEventListener("input", filterAssessment);
if (statusFilter) statusFilter.addEventListener("change", filterAssessment);

const resetBtn = document.getElementById("resetFilter");
if (resetBtn) resetBtn.addEventListener("click", filterAssessment);
</script>

</body>
</html>