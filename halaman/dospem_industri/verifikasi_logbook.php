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

$logbooks = [];
$daftarMahasiswa = [];

if ($perusahaanId > 0) {
    $sql = "
        SELECT
            lh.logbook_harian_id AS id,
            lh.tanggal,
            lh.kegiatan_harian,
            lh.catatan_industri,
            lh.status_verifikasi,
            p.nama_lengkap,
            p.nim,
            p.prodi
        FROM logbook_harian lh
        JOIN pengajuan_pkl p ON p.pengajuan_id = lh.pengajuan_id
        WHERE p.perusahaan_id = $perusahaanId
        ORDER BY lh.tanggal DESC, lh.logbook_harian_id DESC
    ";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $statusDb = $row["status_verifikasi"] ?? "pending";
            if ($statusDb === "disetujui") {
                $statusLabel = "Disetujui";
                $statusClass = "approved";
            } elseif ($statusDb === "revisi") {
                $statusLabel = "Perlu revisi";
                $statusClass = "revision";
            } else {
                $statusLabel = "Menunggu";
                $statusClass = "waiting";
            }

            $parts = preg_split('/\s+/', trim($row["nama_lengkap"] ?? ""));
            $mhsInisial = strtoupper(
                substr($parts[0] ?? "M", 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : "")
            );

            $logbooks[] = [
                "id"           => (int)$row["id"],
                "inisial"      => $mhsInisial,
                "nama"         => $row["nama_lengkap"],
                "nim"          => $row["nim"],
                "tanggal"      => $row["tanggal"],
                "kegiatan"     => $row["kegiatan_harian"],
                "deskripsi"    => $row["catatan_industri"] ?: ($row["prodi"] ?: "Catatan harian PKL"),
                "status"       => $statusLabel,
                "status_class" => $statusClass
            ];

            $daftarMahasiswa[$row["nama_lengkap"]] = true;
        }
    }
}

$total           = count($logbooks);
$menunggu        = count(array_filter($logbooks, fn($item) => $item["status"] === "Menunggu"));
$disetujui       = count(array_filter($logbooks, fn($item) => $item["status"] === "Disetujui"));
$revisi          = count(array_filter($logbooks, fn($item) => $item["status"] === "Perlu revisi"));
$persenDisetujui = $total > 0 ? round(($disetujui / $total) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Logbook | SIMPKL</title>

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

        <a class="help-link" href="pusat_bantuan.php">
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
                <strong>Verifikasi Logbook</strong>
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

        <div class="content logbook-content">

            <section class="logbook-title">
                <div>
                    <h1>Verifikasi Logbook</h1>
                    <p>Periksa aktivitas harian, berikan masukan, dan verifikasi catatan mahasiswa di <?= e($namaPerusahaan) ?>.</p>
                </div>

                <button class="export-button" type="button" onclick="window.print()">
                    <span>⇩</span> Ekspor rekap
                </button>
            </section>

            <section class="logbook-stats">
                <article class="log-stat">
                    <div class="log-stat-heading">
                        <span>Seluruh catatan</span>
                        <span class="mini-icon blue">▤</span>
                    </div>
                    <strong><?= $total ?></strong>
                    <small>Logbook mahasiswa binaan</small>
                </article>

                <article class="log-stat">
                    <div class="log-stat-heading">
                        <span>Menunggu verifikasi</span>
                        <span class="mini-icon orange">◷</span>
                    </div>
                    <strong><?= $menunggu ?></strong>
                    <small>Perlu pemeriksaan pembimbing</small>
                </article>

                <article class="log-stat">
                    <div class="log-stat-heading">
                        <span>Disetujui</span>
                        <span class="mini-icon blue">◎</span>
                    </div>
                    <strong><?= $disetujui ?></strong>
                    <small><?= $persenDisetujui ?>% dari seluruh catatan</small>
                </article>

                <article class="log-stat">
                    <div class="log-stat-heading">
                        <span>Perlu revisi</span>
                        <span class="mini-icon orange">▱</span>
                    </div>
                    <strong><?= $revisi ?></strong>
                    <small>Menunggu perbaikan mahasiswa</small>
                </article>
            </section>

            <section class="logbook-panel">

                <div class="logbook-panel-heading">
                    <div>
                        <h2>Catatan harian mahasiswa</h2>
                        <p>Formulir F4 · Logbook kegiatan PKL</p>
                    </div>
                </div>

                <div class="log-tabs">
                    <button class="log-tab active" data-filter="Semua">
                        Semua (<?= $total ?>)
                    </button>
                    <button class="log-tab" data-filter="Menunggu">
                        Menunggu (<?= $menunggu ?>)
                    </button>
                    <button class="log-tab" data-filter="Disetujui">
                        Disetujui (<?= $disetujui ?>)
                    </button>
                    <button class="log-tab" data-filter="Perlu revisi">
                        Perlu revisi (<?= $revisi ?>)
                    </button>
                </div>

                <div class="log-filters">
                    <label class="log-search">
                        <span>⌕</span>
                        <input type="search" id="searchLogbook" placeholder="Cari nama, NIM, atau kegiatan...">
                    </label>

                    <select id="studentFilter">
                        <option value="">Semua mahasiswa</option>
                        <?php foreach (array_keys($daftarMahasiswa) as $mhsNama): ?>
                            <option value="<?= e($mhsNama) ?>"><?= e($mhsNama) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button class="apply-filter" type="button" id="resetFilter">↻ Reset</button>
                </div>

                <div class="log-table-wrap">
                    <table class="log-table" id="logbookTable">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Tanggal catatan</th>
                                <th>Aktivitas harian</th>
                                <th>Status</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (empty($logbooks)): ?>
                            <tr>
                                <td colspan="5" class="empty-log">Belum ada data logbook untuk perusahaan ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logbooks as $item): ?>
                                <tr
                                    data-status="<?= e($item["status"]) ?>"
                                    data-name="<?= e($item["nama"]) ?>"
                                >
                                    <td>
                                        <div class="log-student">
                                            <span class="avatar avatar-blue"><?= e($item["inisial"]) ?></span>
                                            <span>
                                                <strong><?= e($item["nama"]) ?></strong>
                                                <small><?= e($item["nim"]) ?></small>
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        <strong><?= e($item["tanggal"]) ?></strong>
                                        <small class="table-muted">Logbook harian</small>
                                    </td>

                                    <td>
                                        <strong><?= e($item["kegiatan"]) ?></strong>
                                        <small class="table-muted"><?= e($item["deskripsi"]) ?></small>
                                    </td>

                                    <td>
                                        <span class="log-status <?= e($item["status_class"]) ?>">
                                            <?= e($item["status"]) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a class="log-action" href="detail_logbook.php?id=<?= (int)$item["id"] ?>">
                                            <?= $item["status"] === "Menunggu" ? "Periksa" : "Lihat detail" ?>
                                            <span>→</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="empty-log" id="emptyLog" hidden>
                        Tidak ada catatan logbook yang sesuai dengan pencarian.
                    </div>
                </div>

                <div class="log-table-footer">
                    <span id="rowCount">Menampilkan <?= $total ?> catatan</span>
                </div>

            </section>

            <footer class="page-footer">
                © 2026 SIMPKL · Politeknik Negeri Jakarta
            </footer>

        </div>
    </main>
</div>

<script>
const tabs = document.querySelectorAll(".log-tab");
const rows = document.querySelectorAll("#logbookTable tbody tr[data-status]");
const searchInput = document.getElementById("searchLogbook");
const studentFilter = document.getElementById("studentFilter");
const emptyLog = document.getElementById("emptyLog");
const rowCount = document.getElementById("rowCount");

let activeStatus = "Semua";

function filterLogbooks() {
    const keyword = searchInput.value.toLowerCase().trim();
    const selectedStudent = studentFilter.value;
    let visible = 0;

    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        const status = row.dataset.status;
        const name = row.dataset.name;

        const matchesKeyword = text.includes(keyword);
        const matchesStatus = activeStatus === "Semua" || status === activeStatus;
        const matchesStudent = selectedStudent === "" || name === selectedStudent;

        const show = matchesKeyword && matchesStatus && matchesStudent;
        row.hidden = !show;

        if (show) visible++;
    });

    if (emptyLog) emptyLog.hidden = visible !== 0;
    if (rowCount) rowCount.textContent = "Menampilkan " + visible + " dari " + rows.length + " catatan";
}

tabs.forEach(tab => {
    tab.addEventListener("click", () => {
        tabs.forEach(item => item.classList.remove("active"));
        tab.classList.add("active");
        activeStatus = tab.dataset.filter;
        filterLogbooks();
    });
});

if (searchInput) searchInput.addEventListener("input", filterLogbooks);
if (studentFilter) studentFilter.addEventListener("change", filterLogbooks);

const resetBtn = document.getElementById("resetFilter");
if (resetBtn) {
    resetBtn.addEventListener("click", () => {
        searchInput.value = "";
        studentFilter.value = "";
        activeStatus = "Semua";

        tabs.forEach(item => item.classList.remove("active"));
        if (tabs[0]) tabs[0].classList.add("active");

        filterLogbooks();
    });
}
</script>

</body>
</html>