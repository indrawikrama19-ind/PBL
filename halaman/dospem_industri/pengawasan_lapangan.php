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
    $nim         = trim($_POST["nim"] ?? "");
    $tindakan    = trim($_POST["tindakan"] ?? "");
    $penanggung  = trim($_POST["penanggung_jawab"] ?? $namaPembimbing);
    $tenggat     = trim($_POST["tenggat"] ?? "");
    $statusTl    = trim($_POST["status"] ?? "Dalam penanganan");

    $qP = mysqli_query($conn, "SELECT pengajuan_id FROM pengajuan_pkl WHERE nim = '" . mysqli_real_escape_string($conn, $nim) . "' AND perusahaan_id = $perusahaanId LIMIT 1");
    $pRow = $qP ? mysqli_fetch_assoc($qP) : null;

    if (!$pRow || $tindakan === "") {
        $pesanError = "Data pengawasan atau tindakan pembimbing tidak valid.";
    } else {
        $pengajuanId = (int)$pRow["pengajuan_id"];
        $cek = mysqli_query($conn, "SELECT pengawasan_id FROM pengawasan_lapangan WHERE pengajuan_id = $pengajuanId LIMIT 1");
        if ($cek && ($wRow = mysqli_fetch_assoc($cek))) {
            $wId = (int)$wRow["pengawasan_id"];
            $stmt = mysqli_prepare($conn, "UPDATE pengawasan_lapangan SET tindakan_pembimbing = ?, penanggung_jawab = ?, tenggat = ?, status_tindak_lanjut = ? WHERE pengawasan_id = ?");
            mysqli_stmt_bind_param($stmt, "ssssi", $tindakan, $penanggung, $tenggat, $statusTl, $wId);
            mysqli_stmt_execute($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO pengawasan_lapangan (pengajuan_id, tindakan_pembimbing, penanggung_jawab, tenggat, status_tindak_lanjut) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "issss", $pengajuanId, $tindakan, $penanggung, $tenggat, $statusTl);
            mysqli_stmt_execute($stmt);
        }
        $pesanSukses = "Tindak lanjut pengawasan lapangan berhasil disimpan ke database.";
    }
}

$mahasiswa = [];
if ($perusahaanId > 0) {
    $sql = "
        SELECT
            p.pengajuan_id,
            p.nama_lengkap,
            p.nim,
            p.divisi_penempatan,
            p.lokasi_penempatan,
            w.kehadiran_persen,
            w.progres_persen,
            w.kendala,
            w.tindakan_pembimbing,
            w.status_tindak_lanjut,
            w.updated_at
        FROM pengajuan_pkl p
        LEFT JOIN pengawasan_lapangan w ON w.pengajuan_id = p.pengajuan_id
        WHERE p.perusahaan_id = $perusahaanId
        ORDER BY p.pengajuan_id ASC
    ";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $parts = preg_split('/\s+/', trim($row["nama_lengkap"] ?? ""));
            $mIni  = strtoupper(substr($parts[0] ?? "M", 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ""));
            $statusLabel = $row["status_tindak_lanjut"] ?: "Sesuai rencana";
            $jenis = (stripos($statusLabel, "kendala") !== false || $statusLabel === "Dalam penanganan" || $statusLabel === "Menunggu koordinasi") ? "warning" : "success";

            $mahasiswa[] = [
                "inisial"   => $mIni,
                "nama"      => $row["nama_lengkap"],
                "nim"       => $row["nim"],
                "divisi"    => $row["divisi_penempatan"] ?: "Penempatan PKL",
                "lokasi"    => $row["lokasi_penempatan"] ?: $namaPerusahaan,
                "tanggal"   => $row["updated_at"] ? substr($row["updated_at"], 0, 10) : date("Y-m-d"),
                "progres"   => (int)($row["progres_persen"] ?? 0),
                "status"    => $statusLabel,
                "jenis"     => $jenis,
                "kehadiran" => (int)($row["kehadiran_persen"] ?? 100),
                "catatan"   => $row["kendala"] ?: ($row["tindakan_pembimbing"] ?: "Pemantauan berjalan normal.")
            ];
        }
    }
}

$totalMhs     = count($mahasiswa);
$kendalaCount = count(array_filter($mahasiswa, fn($m) => $m["jenis"] === "warning"));
$avgKehadiran = $totalMhs > 0 ? round(array_sum(array_column($mahasiswa, "kehadiran")) / $totalMhs, 1) : 0;
$avgProgres   = $totalMhs > 0 ? round(array_sum(array_column($mahasiswa, "progres")) / $totalMhs) : 0;

$divisiUnik = array_unique(array_column($mahasiswa, "divisi"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengawasan Lapangan | SIMPKL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="industri.css">
    <link rel="stylesheet" href="pengawasan.css">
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

            <a class="menu-link" href="validasi_bimbingan.php">
                <span class="menu-icon">💬</span>
                <span>Validasi Bimbingan</span>
            </a>

            <a class="menu-link" href="sertifikat_pkl.php">
                <span class="menu-icon">📓</span>
                <span>Sertifikat PKL</span>
            </a>

            <a class="menu-link active" href="pengawasan_lapangan.php">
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

    <!-- MAIN AREA -->
    <main class="main-area">

        <header class="topbar">
            <div class="breadcrumb">
                <span>SIMPKL</span>
                <b>›</b>
                <strong>Pengawasan Lapangan</strong>
            </div>

            <label class="search-box">
                <span>⌕</span>
                <input type="search" placeholder="Cari mahasiswa, mitra, atau kegiatan...">
                <kbd>/</kbd>
            </label>

            <div class="top-actions">
                <button class="notification" type="button">♧ <i></i></button>
                <div class="user-menu">
                    <span class="avatar avatar-dark"><?= e($inisial) ?></span>
                    <span class="user-copy">
                        <strong><?= e($namaPembimbing) ?></strong>
                        <small>Pembimbing industri</small>
                    </span>
                </div>
            </div>
        </header>

        <div class="content supervision-content">

            <div class="supervision-heading">
                <div>
                    <h1>Pengawasan Lapangan</h1>
                    <p>Pantau perkembangan, kehadiran, dan permasalahan mahasiswa di <?= e($namaPerusahaan) ?>.</p>
                </div>

                <button class="export-button" id="exportReport" type="button">
                    ⇩ &nbsp; Unduh laporan
                </button>
            </div>

            <?php if ($pesanSukses !== ""): ?>
                <div class="panel" style="padding:12px 15px;margin-bottom:14px;background:#e9f7ef;">
                    <strong><?= e($pesanSukses) ?></strong>
                </div>
            <?php endif; ?>

            <?php if ($pesanError !== ""): ?>
                <div class="panel" style="padding:12px 15px;margin-bottom:14px;background:#fff0ed;">
                    <strong><?= e($pesanError) ?></strong>
                </div>
            <?php endif; ?>

            <section class="stats-grid supervision-stats">
                <article class="stat-card">
                    <div class="stat-top">
                        <span>Mahasiswa binaan</span>
                        <span class="stat-icon">♙</span>
                    </div>
                    <strong class="stat-number"><?= $totalMhs ?></strong>
                    <span class="stat-note">Di <?= e($namaPerusahaan) ?></span>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Rata-rata kehadiran</span>
                        <span class="stat-icon">▤</span>
                    </div>
                    <strong class="stat-number"><?= $avgKehadiran ?>%</strong>
                    <span class="stat-note">Seluruh mahasiswa binaan</span>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Rata-rata progres</span>
                        <span class="stat-icon">⌁</span>
                    </div>
                    <strong class="stat-number"><?= $avgProgres ?>%</strong>
                    <span class="stat-note">Capaian kerja lapangan</span>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Perlu tindak lanjut</span>
                        <span class="stat-icon warning-icon">ⓘ</span>
                    </div>
                    <strong class="stat-number"><?= $kendalaCount ?></strong>
                    <span class="stat-note">Mahasiswa dengan catatan tindak lanjut</span>
                </article>
            </section>

            <section class="panel monitoring-panel">
                <div class="section-heading monitoring-heading">
                    <div>
                        <h2>Pemantauan mahasiswa</h2>
                        <p>Perusahaan: <?= e($namaPerusahaan) ?></p>
                    </div>
                    <span class="monitoring-date">Data real-time dari database</span>
                </div>

                <div class="monitoring-filters">
                    <label class="monitor-search">
                        <span>⌕</span>
                        <input id="searchMonitoring" type="search" placeholder="Cari nama atau NIM mahasiswa...">
                    </label>

                    <select id="filterDivision">
                        <option value="">Semua divisi</option>
                        <?php foreach ($divisiUnik as $div): ?>
                            <option value="<?= e($div) ?>"><?= e($div) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select id="filterCondition">
                        <option value="">Semua kondisi</option>
                        <option value="success">Sesuai rencana</option>
                        <option value="warning">Perlu tindak lanjut</option>
                    </select>
                </div>

                <div class="table-wrap">
                    <table class="monitoring-table">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Divisi / lokasi</th>
                                <th>Kehadiran</th>
                                <th>Progres kerja</th>
                                <th>Kondisi</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>

                        <tbody id="monitoringRows">
                        <?php if (empty($mahasiswa)): ?>
                            <tr>
                                <td colspan="6">Belum ada data mahasiswa binaan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($mahasiswa as $m): ?>
                                <tr
                                    data-name="<?= e(strtolower($m["nama"])) ?>"
                                    data-nim="<?= e($m["nim"]) ?>"
                                    data-division="<?= e($m["divisi"]) ?>"
                                    data-condition="<?= e($m["jenis"]) ?>"
                                    data-activity="<?= e($m["catatan"]) ?>"
                                    data-attendance="<?= (int)$m["kehadiran"] ?>"
                                    data-period="<?= e($m["tanggal"]) ?>"
                                >
                                    <td>
                                        <div class="student-cell">
                                            <span class="avatar avatar-blue"><?= e($m["inisial"]) ?></span>
                                            <span>
                                                <strong><?= e($m["nama"]) ?></strong>
                                                <small><?= e($m["nim"]) ?></small>
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        <strong class="placement"><?= e($m["divisi"]) ?></strong>
                                        <small class="sub-cell"><?= e($m["lokasi"]) ?></small>
                                    </td>

                                    <td>
                                        <strong class="attendance-value"><?= (int)$m["kehadiran"] ?>%</strong>
                                        <small class="sub-cell">s.d. <?= e($m["tanggal"]) ?></small>
                                    </td>

                                    <td>
                                        <div class="progress-label"><?= (int)$m["progres"] ?>% selesai</div>
                                        <div class="progress-track">
                                            <span style="width:<?= (int)$m["progres"] ?>%"></span>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="status-pill <?= e($m["jenis"]) ?>">
                                            <?= e($m["status"]) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <button
                                            type="button"
                                            class="detail-link detail-button"
                                            data-nim="<?= e($m["nim"]) ?>">
                                            Tindak lanjuti →
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <footer class="page-footer">
                © SIMPKL · Sistem Informasi Manajemen PKL
                <span>Politeknik Negeri Jakarta © 2026</span>
            </footer>

        </div>

    </main>

</div>

<!-- MODAL DETAIL PENGAWASAN -->
<div class="supervision-modal" id="supervisionModal">
    <div class="modal-backdrop" id="modalBackdrop"></div>

    <div class="modal-container">
        <section class="modal-card inspection-card">
            <div class="modal-heading">
                <div>
                    <h2>Tinjauan lapangan · <span id="detailStudentName">-</span></h2>
                    <p id="detailDivision">-</p>
                </div>
                <button class="close-modal" type="button">×</button>
            </div>

            <div class="inspection-meta">
                <span class="issue-tag">Pengawasan</span>
                <small id="detailPeriod">-</small>
            </div>

            <div class="inspection-item">
                <span class="inspection-icon blue">▤</span>
                <div>
                    <strong>Catatan & kendala</strong>
                    <p id="detailActivity">-</p>
                </div>
            </div>

            <div class="inspection-item">
                <span class="inspection-icon gray">▧</span>
                <div>
                    <strong>Catatan kehadiran</strong>
                    <p>Kehadiran tercatat <strong id="detailAttendance">0%</strong>.</p>
                </div>
            </div>

            <div class="inspection-bottom">
                <span id="detailNim">-</span>
                <button type="button" class="text-action close-text">Keluar →</button>
            </div>
        </section>

        <section class="modal-card followup-card">
            <div class="modal-heading">
                <div>
                    <h2>Rencana tindak lanjut</h2>
                    <p>Simpan tindak lanjut ke tabel pengawasan_lapangan.</p>
                </div>
            </div>

            <form method="post" action="" id="followupForm">
                <input type="hidden" id="followupNim" name="nim">

                <div class="form-group">
                    <label>Tindakan pembimbing *</label>
                    <textarea id="actionDescription" name="tindakan" rows="4" required></textarea>
                </div>

                <div class="followup-grid">
                    <div class="form-group">
                        <label>Penanggung jawab</label>
                        <select name="penanggung_jawab" id="responsible">
                            <option value="<?= e($namaPembimbing) ?>"><?= e($namaPembimbing) ?></option>
                            <option value="Tim Lapangan">Tim Lapangan</option>
                            <option value="Mahasiswa">Mahasiswa</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tenggat</label>
                        <input type="date" id="deadline" name="tenggat" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Status tindak lanjut</label>
                    <select name="status" id="followupStatus">
                        <option value="Sesuai rencana">Sesuai rencana</option>
                        <option value="Dalam penanganan">Dalam penanganan</option>
                        <option value="Menunggu koordinasi">Menunggu koordinasi</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>

                <div class="followup-footer">
                    <button type="submit" class="save-followup">▣ &nbsp; Simpan tindak lanjut</button>
                </div>
            </form>
        </section>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const modal = document.getElementById("supervisionModal");
    const rows = document.querySelectorAll("#monitoringRows tr[data-nim]");

    function bukaDetail(nim) {
        const row = Array.from(rows).find(r => r.dataset.nim === nim);
        if (!row) return;

        const nama = row.querySelector("td strong")?.textContent.trim() || nim;
        const divisi = row.dataset.division || "";
        const catatan = row.dataset.activity || "";
        const kehadiran = row.dataset.attendance || "0";
        const periode = row.dataset.period || "";

        document.getElementById("detailStudentName").textContent = nama;
        document.getElementById("detailDivision").textContent = divisi;
        document.getElementById("detailPeriod").textContent = periode;
        document.getElementById("detailActivity").textContent = catatan;
        document.getElementById("detailAttendance").textContent = kehadiran + "%";
        document.getElementById("detailNim").textContent = "NIM · " + nim;
        document.getElementById("followupNim").value = nim;

        modal.classList.add("show");
        document.body.style.overflow = "hidden";
    }

    document.querySelectorAll(".detail-button").forEach(btn => {
        btn.addEventListener("click", () => bukaDetail(btn.dataset.nim));
    });

    function tutupModal() {
        modal.classList.remove("show");
        document.body.style.overflow = "";
    }

    document.querySelector(".close-modal")?.addEventListener("click", tutupModal);
    document.querySelector(".close-text")?.addEventListener("click", tutupModal);
    document.getElementById("modalBackdrop")?.addEventListener("click", tutupModal);

    const search = document.getElementById("searchMonitoring");
    const division = document.getElementById("filterDivision");
    const condition = document.getElementById("filterCondition");

    function filterTable() {
        const kw = (search?.value || "").toLowerCase();
        const dv = division?.value || "";
        const cd = condition?.value || "";

        rows.forEach(row => {
            const matchKw = (row.dataset.name || "").includes(kw) || (row.dataset.nim || "").includes(kw);
            const matchDv = !dv || row.dataset.division === dv;
            const matchCd = !cd || row.dataset.condition === cd;
            row.style.display = (matchKw && matchDv && matchCd) ? "" : "none";
        });
    }

    search?.addEventListener("input", filterTable);
    division?.addEventListener("change", filterTable);
    condition?.addEventListener("change", filterTable);

    document.getElementById("exportReport")?.addEventListener("click", function () {
        const csv = [
            ["Nama", "NIM", "Divisi", "Kehadiran", "Progres", "Kondisi"],
            ...Array.from(rows).map(row => [
                row.cells[0]?.innerText.replace(/\n/g, " ").trim() || "",
                row.dataset.nim || "",
                row.dataset.division || "",
                row.cells[2]?.innerText.replace(/\n/g, " ").trim() || "",
                row.cells[3]?.innerText.replace(/\n/g, " ").trim() || "",
                row.cells[4]?.innerText.trim() || ""
            ])
        ];
        const content = "\uFEFF" + csv.map(r => r.map(v => '"' + String(v).replace(/"/g, '""') + '"').join(",")).join("\n");
        const blob = new Blob([content], { type: "text/csv;charset=utf-8;" });
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = "laporan_pengawasan_pkl.csv";
        a.click();
        URL.revokeObjectURL(url);
    });
});
</script>

</body>
</html>
